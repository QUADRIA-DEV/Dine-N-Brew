BEGIN;


CREATE OR REPLACE FUNCTION fn_validate_booking()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    IF NEW.full_name IS NULL
       OR LENGTH(BTRIM(NEW.full_name)) < 2 THEN
        RAISE EXCEPTION
            'Customer name must contain at least 2 characters.';
    END IF;

    IF NEW.contact_number IS NULL
       OR LENGTH(BTRIM(NEW.contact_number)) = 0 THEN
        RAISE EXCEPTION 'Contact number is required.';
    END IF;

    -- Preserve historical records while requiring valid email addresses for
    -- every new actual booking and for any later email correction.
    IF NEW.record_source = 'actual'
       AND (TG_OP = 'INSERT' OR NEW.email IS DISTINCT FROM OLD.email) THEN
        IF NEW.email IS NULL OR LENGTH(BTRIM(NEW.email)) = 0 THEN
            RAISE EXCEPTION 'Email address is required to submit a booking request.';
        END IF;
        IF LENGTH(BTRIM(NEW.email)) > 254
           OR BTRIM(NEW.email) !~ '^[^@[:space:]]+@[^@[:space:]]+\.[^@[:space:]]+$' THEN
            RAISE EXCEPTION 'Please enter a valid email address.';
        END IF;
    END IF;

    IF NEW.guest_count IS NULL
       OR NEW.guest_count <= 0 THEN
        RAISE EXCEPTION
            'Guest count must be greater than zero.';
    END IF;

    IF NEW.preferred_date IS NULL
       OR NEW.preferred_time IS NULL THEN
        RAISE EXCEPTION
            'Event date and start time are required.';
    END IF;

    IF NEW.event_location IS NOT NULL
       AND LENGTH(BTRIM(NEW.event_location)) = 0 THEN
        RAISE EXCEPTION
            'Event location cannot be blank.';
    END IF;

    RETURN NEW;
END;
$$;

DROP TRIGGER IF EXISTS trg_validate_booking ON bookings;
CREATE TRIGGER trg_validate_booking
BEFORE INSERT OR UPDATE ON bookings
FOR EACH ROW
EXECUTE FUNCTION fn_validate_booking();


CREATE OR REPLACE FUNCTION fn_update_booking_timestamp()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    NEW.updated_at := CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$;

DROP TRIGGER IF EXISTS trg_update_booking_timestamp ON bookings;
CREATE TRIGGER trg_update_booking_timestamp
BEFORE UPDATE ON bookings
FOR EACH ROW
EXECUTE FUNCTION fn_update_booking_timestamp();


CREATE OR REPLACE FUNCTION fn_audit_booking_changes()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
DECLARE
    v_actor_type VARCHAR(20);
    v_admin_id INTEGER;
BEGIN
    
    IF TG_OP = 'INSERT' THEN
        v_admin_id := NEW.handled_by;

        IF v_admin_id IS NOT NULL THEN
            v_actor_type := 'admin';
        ELSE
            v_actor_type := 'customer';
        END IF;

        INSERT INTO audit_logs (
            booking_id,
            booking_reference,
            admin_id,
            actor_type,
            action,
            old_values,
            new_values
        )
        VALUES (
            NEW.id,
            NEW.booking_reference,
            v_admin_id,
            v_actor_type,
            'INSERT',
            NULL,
            jsonb_build_object(
                'status', NEW.status,
                'package_id', NEW.package_id,
                'preferred_date', NEW.preferred_date,
                'preferred_time', NEW.preferred_time,
                'is_archived', NEW.is_archived,
                'archived_at', NEW.archived_at
            )
        );

        RETURN NEW;

    ELSIF TG_OP = 'UPDATE' THEN
        v_admin_id := NEW.handled_by;

        IF v_admin_id IS NOT NULL THEN
            v_actor_type := 'admin';
        ELSE
            v_actor_type := 'system';
        END IF;

        INSERT INTO audit_logs (
            booking_id,
            booking_reference,
            admin_id,
            actor_type,
            action,
            old_values,
            new_values
        )
        VALUES (
            NEW.id,
            NEW.booking_reference,
            v_admin_id,
            v_actor_type,
            'UPDATE',
            jsonb_build_object(
                'status', OLD.status,
                'package_id', OLD.package_id,
                'preferred_date', OLD.preferred_date,
                'preferred_time', OLD.preferred_time,
                'is_archived', OLD.is_archived,
                'archived_at', OLD.archived_at
            ),
            jsonb_build_object(
                'status', NEW.status,
                'package_id', NEW.package_id,
                'preferred_date', NEW.preferred_date,
                'preferred_time', NEW.preferred_time,
                'is_archived', NEW.is_archived,
                'archived_at', NEW.archived_at
            )
        );

        RETURN NEW;

    ELSIF TG_OP = 'DELETE' THEN
        v_admin_id := OLD.handled_by;

        IF v_admin_id IS NOT NULL THEN
            v_actor_type := 'admin';
        ELSE
            v_actor_type := 'system';
        END IF;

        INSERT INTO audit_logs (
            booking_id,
            booking_reference,
            admin_id,
            actor_type,
            action,
            old_values,
            new_values
        )
        VALUES (
            NULL,
            OLD.booking_reference,
            v_admin_id,
            v_actor_type,
            'DELETE',
            jsonb_build_object(
                'status', OLD.status,
                'package_id', OLD.package_id,
                'preferred_date', OLD.preferred_date,
                'preferred_time', OLD.preferred_time,
                'is_archived', OLD.is_archived,
                'archived_at', OLD.archived_at
            ),
            NULL
        );

        RETURN OLD;
    END IF;

    RETURN NULL;
END;
$$;

DROP TRIGGER IF EXISTS trg_audit_booking_changes ON bookings;
CREATE TRIGGER trg_audit_booking_changes
AFTER INSERT OR UPDATE OR DELETE ON bookings
FOR EACH ROW
EXECUTE FUNCTION fn_audit_booking_changes();

COMMIT;
