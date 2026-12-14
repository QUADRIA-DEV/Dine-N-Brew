\set ON_ERROR_STOP on
BEGIN;
CREATE TABLE IF NOT EXISTS public.booking_unavailable_dates (
    unavailable_date DATE PRIMARY KEY,
    reason VARCHAR(80),
    description VARCHAR(240),
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_by INTEGER NOT NULL REFERENCES public.admins(admin_id),
    CONSTRAINT unavailable_reason_length CHECK (reason IS NULL OR length(btrim(reason)) BETWEEN 1 AND 80),
    CONSTRAINT unavailable_description_length CHECK (description IS NULL OR length(btrim(description)) BETWEEN 1 AND 240)
);
REVOKE ALL ON public.booking_unavailable_dates FROM PUBLIC, dnb_public;
GRANT SELECT, INSERT, DELETE ON public.booking_unavailable_dates TO dnb_admin;
GRANT SELECT ON public.booking_unavailable_dates TO dnb_routine_owner;

CREATE OR REPLACE VIEW public.v_booking_unavailable_dates AS
SELECT unavailable_date AS date, 'administrator'::text AS source FROM public.booking_unavailable_dates
UNION
SELECT preferred_date, 'confirmed'::text FROM public.bookings
WHERE record_source = 'actual' AND is_archived = FALSE AND status = 'Confirmed';
REVOKE ALL ON public.v_booking_unavailable_dates FROM PUBLIC;
GRANT SELECT ON public.v_booking_unavailable_dates TO dnb_public, dnb_admin;

CREATE OR REPLACE FUNCTION public.fn_lock_booking_availability()
RETURNS trigger LANGUAGE plpgsql SET search_path = public, pg_temp AS $$
BEGIN
    PERFORM pg_advisory_xact_lock(hashtextextended(COALESCE(NEW.unavailable_date, OLD.unavailable_date)::text, 271828));
    IF TG_OP = 'DELETE' THEN RETURN OLD; END IF;
    RETURN NEW;
END;
$$;
DROP TRIGGER IF EXISTS trg_lock_booking_availability ON public.booking_unavailable_dates;
CREATE TRIGGER trg_lock_booking_availability BEFORE INSERT OR DELETE ON public.booking_unavailable_dates
FOR EACH ROW EXECUTE FUNCTION public.fn_lock_booking_availability();

CREATE OR REPLACE FUNCTION public.fn_enforce_booking_availability()
RETURNS trigger LANGUAGE plpgsql SECURITY DEFINER SET search_path = public, pg_temp AS $$
BEGIN
    IF NEW.record_source <> 'actual' OR NEW.is_archived THEN RETURN NEW; END IF;
    IF TG_OP = 'INSERT' THEN
        -- Let the existing procedure resolve retries without creating a second booking.
        IF EXISTS (SELECT 1 FROM public.bookings WHERE submission_key = NEW.submission_key) THEN RETURN NEW; END IF;
    ELSIF NEW.preferred_date = OLD.preferred_date AND NEW.is_archived = OLD.is_archived
        AND NOT (NEW.status = 'Confirmed' AND OLD.status <> 'Confirmed') THEN
        RETURN NEW;
    END IF;
    -- Same lock as confirmation decisions and administrator closure writes.
    PERFORM pg_advisory_xact_lock(hashtextextended(NEW.preferred_date::text, 271828));
    IF EXISTS (SELECT 1 FROM public.booking_unavailable_dates WHERE unavailable_date = NEW.preferred_date)
        OR EXISTS (SELECT 1 FROM public.bookings WHERE preferred_date = NEW.preferred_date
            AND record_source = 'actual' AND is_archived = FALSE AND status = 'Confirmed' AND id <> NEW.id) THEN
        RAISE EXCEPTION 'This date is unavailable. Please choose another date.'
            USING ERRCODE = 'P2701', CONSTRAINT = 'booking_date_available';
    END IF;
    RETURN NEW;
END;
$$;
ALTER FUNCTION public.fn_enforce_booking_availability() OWNER TO dnb_routine_owner;
REVOKE ALL ON FUNCTION public.fn_enforce_booking_availability() FROM PUBLIC;
REVOKE ALL ON FUNCTION public.fn_lock_booking_availability() FROM PUBLIC;
DROP TRIGGER IF EXISTS trg_enforce_booking_availability ON public.bookings;
CREATE TRIGGER trg_enforce_booking_availability BEFORE INSERT OR UPDATE OF preferred_date, status, is_archived ON public.bookings
FOR EACH ROW EXECUTE FUNCTION public.fn_enforce_booking_availability();
COMMIT;
