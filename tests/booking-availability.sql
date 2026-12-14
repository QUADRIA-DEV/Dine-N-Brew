\set ON_ERROR_STOP on
BEGIN;
CREATE TEMP TABLE availability_original_bookings AS SELECT * FROM public.bookings;
SELECT set_config('dnb.test_admin', (SELECT admin_id::text FROM public.admins WHERE is_active ORDER BY admin_id LIMIT 1), true);
SELECT set_config('dnb.test_package', (SELECT id::text FROM public.packages WHERE is_active AND is_bookable ORDER BY id LIMIT 1), true);
DO $$ BEGIN
    IF EXISTS (SELECT 1 FROM public.bookings WHERE preferred_date = '2090-07-13')
        OR EXISTS (SELECT 1 FROM public.booking_unavailable_dates WHERE unavailable_date = '2090-07-13') THEN
        RAISE EXCEPTION 'Test date already in use; refusing to touch it.';
    END IF;
END $$;

SET LOCAL ROLE dnb_admin_app;
INSERT INTO public.booking_unavailable_dates(unavailable_date, reason, description, created_by)
VALUES ('2090-07-13', 'Other', 'Availability integration test', current_setting('dnb.test_admin')::integer);
INSERT INTO public.booking_unavailable_dates(unavailable_date, reason, created_by)
VALUES ('2090-07-13', 'Duplicate must not overwrite', current_setting('dnb.test_admin')::integer)
ON CONFLICT (unavailable_date) DO NOTHING;
DO $$ BEGIN
    IF (SELECT count(*) FROM public.booking_unavailable_dates WHERE unavailable_date='2090-07-13') <> 1
        OR (SELECT reason FROM public.booking_unavailable_dates WHERE unavailable_date='2090-07-13') <> 'Other' THEN
        RAISE EXCEPTION 'Duplicate restriction changed the original.';
    END IF;
END $$;
RESET ROLE;
SET LOCAL ROLE dnb_app;
DO $$
DECLARE booking_id bigint;
BEGIN
    IF NOT EXISTS (SELECT 1 FROM public.v_booking_unavailable_dates WHERE date='2090-07-13' AND source='administrator') THEN
        RAISE EXCEPTION 'Public view must reflect the closure.';
    END IF;
    BEGIN
        INSERT INTO public.booking_unavailable_dates(unavailable_date, created_by)
        VALUES ('2090-07-14', current_setting('dnb.test_admin')::integer);
        RAISE EXCEPTION 'Public role wrote an availability restriction.';
    EXCEPTION WHEN insufficient_privilege THEN NULL; END;
    BEGIN
        DELETE FROM public.booking_unavailable_dates WHERE unavailable_date='2090-07-13';
        RAISE EXCEPTION 'Public role removed an availability restriction.';
    EXCEPTION WHEN insufficient_privilege THEN NULL; END;
    BEGIN
        PERFORM reason FROM public.booking_unavailable_dates;
        RAISE EXCEPTION 'Public role read private closure reasons.';
    EXCEPTION WHEN insufficient_privilege THEN NULL; END;
    BEGIN
        CALL public.sp_create_booking(current_setting('dnb.test_package')::integer, 'Availability Test', '+639171234567',
            'availability@example.com', 'Validation test', '2090-07-13', '10:00', '13:00', 'Test address', 30, '', repeat('7',64), repeat('8',64), booking_id);
        RAISE EXCEPTION 'Blocked booking was accepted.';
    EXCEPTION WHEN SQLSTATE 'P2701' THEN NULL; END;
END $$;
RESET ROLE;
DO $$ BEGIN
    IF EXISTS (SELECT 1 FROM public.bookings WHERE submission_key=repeat('7',64)) THEN RAISE EXCEPTION 'Rejected booking was persisted.'; END IF;
END $$;
SET LOCAL ROLE dnb_admin_app;
DELETE FROM public.booking_unavailable_dates WHERE unavailable_date='2090-07-13';
RESET ROLE;
SET LOCAL ROLE dnb_app;
DO $$
DECLARE booking_id bigint;
BEGIN
    CALL public.sp_create_booking(current_setting('dnb.test_package')::integer, 'Availability Test', '+639171234567',
        'availability@example.com', 'Validation test', '2090-07-13', '10:00', '13:00', 'Test address', 30, '', repeat('7',64), repeat('8',64), booking_id);
    IF booking_id IS NULL THEN RAISE EXCEPTION 'Restored date did not accept a request.'; END IF;
END $$;
RESET ROLE;
DO $$ BEGIN
    IF (SELECT status FROM public.bookings WHERE submission_key=repeat('7',64)) <> 'Pending' THEN RAISE EXCEPTION 'Pending workflow changed.'; END IF;
END $$;
SET LOCAL ROLE dnb_admin_app;
INSERT INTO public.booking_unavailable_dates(unavailable_date, created_by)
VALUES ('2090-07-13', current_setting('dnb.test_admin')::integer);
RESET ROLE;
SET LOCAL ROLE dnb_app;
DO $$
DECLARE booking_id bigint;
BEGIN
    CALL public.sp_create_booking(current_setting('dnb.test_package')::integer, 'Availability Test', '+639171234567',
        'availability@example.com', 'Validation test', '2090-07-13', '10:00', '13:00', 'Test address', 30, '', repeat('7',64), repeat('8',64), booking_id);
    IF booking_id IS NULL THEN RAISE EXCEPTION 'Retry must return the existing booking.'; END IF;
END $$;
RESET ROLE;
DO $$ BEGIN
    BEGIN
        UPDATE public.bookings SET status='Confirmed' WHERE submission_key=repeat('7',64);
        RAISE EXCEPTION 'Booking was confirmed on a closed date.';
    EXCEPTION WHEN SQLSTATE 'P2701' THEN NULL; END;
END $$;
SET LOCAL ROLE dnb_admin_app;
DELETE FROM public.booking_unavailable_dates WHERE unavailable_date='2090-07-13';
RESET ROLE;
UPDATE public.bookings SET status='Confirmed' WHERE submission_key=repeat('7',64);
SET LOCAL ROLE dnb_admin_app;
INSERT INTO public.booking_unavailable_dates(unavailable_date, created_by)
VALUES ('2090-07-13', current_setting('dnb.test_admin')::integer);
DELETE FROM public.booking_unavailable_dates WHERE unavailable_date='2090-07-13';
RESET ROLE;
SET LOCAL ROLE dnb_app;
DO $$
DECLARE booking_id bigint;
BEGIN
    IF NOT EXISTS (SELECT 1 FROM public.v_booking_unavailable_dates WHERE date='2090-07-13' AND source='confirmed') THEN
        RAISE EXCEPTION 'Restoration removed the confirmed booking restriction.';
    END IF;
    BEGIN
        CALL public.sp_create_booking(current_setting('dnb.test_package')::integer, 'Availability Test', '+639171234567',
            'availability@example.com', 'Validation test', '2090-07-13', '10:00', '13:00', 'Test address', 30, '', repeat('9',64), repeat('8',64), booking_id);
        RAISE EXCEPTION 'Confirmed date accepted a new request.';
    EXCEPTION WHEN SQLSTATE 'P2701' THEN NULL; END;
END $$;
RESET ROLE;
DO $$ BEGIN
    IF EXISTS (SELECT 1 FROM availability_original_bookings o LEFT JOIN public.bookings b ON b.id=o.id WHERE to_jsonb(b) IS DISTINCT FROM to_jsonb(o)) THEN
        RAISE EXCEPTION 'Existing bookings changed.';
    END IF;
END $$;
ROLLBACK;
\echo 'PASS: closure CRUD, duplicate protection, public permissions, blocked/restored/confirmed dates, Pending workflow, retries and unchanged existing bookings; all test rows rolled back.'
