BEGIN;


CREATE OR REPLACE PROCEDURE sp_create_booking(
    IN p_package_id INTEGER,
    IN p_full_name VARCHAR(160),
    IN p_contact_number VARCHAR(20),
    IN p_email VARCHAR(254),
    IN p_booking_purpose VARCHAR(160),
    IN p_preferred_date DATE,
    IN p_preferred_time TIME,
    IN p_event_end_time TIME,
    IN p_event_location VARCHAR(255),
    IN p_guest_count INTEGER,
    IN p_special_requests TEXT,
    IN p_submission_key VARCHAR(64),
    IN p_request_hash VARCHAR(64),
    INOUT p_booking_id BIGINT
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp

AS $$
DECLARE
    v_package_available BOOLEAN;
    v_existing_hash VARCHAR(64);
BEGIN

    IF p_full_name IS NULL
       OR LENGTH(BTRIM(p_full_name)) < 2 THEN
        RAISE EXCEPTION
            'Customer name must contain at least 2 characters.';
    END IF;

    IF p_contact_number IS NULL
       OR LENGTH(BTRIM(p_contact_number)) = 0 THEN
        RAISE EXCEPTION
            'Contact number is required.';
    END IF;

    IF p_booking_purpose IS NULL
       OR LENGTH(BTRIM(p_booking_purpose)) = 0 THEN
        RAISE EXCEPTION
            'Booking purpose is required.';
    END IF;

    IF p_preferred_date IS NULL
       OR p_preferred_time IS NULL THEN
        RAISE EXCEPTION
            'Event date and start time are required.';
    END IF;

    IF p_guest_count IS NULL OR p_guest_count <= 0 THEN
        RAISE EXCEPTION
            'Guest count must be greater than zero.';
    END IF;

    IF p_event_location IS NOT NULL
       AND LENGTH(BTRIM(p_event_location)) = 0 THEN
        RAISE EXCEPTION
            'Event location cannot be blank.';
    END IF;

    IF p_submission_key IS NULL
       OR p_submission_key !~ '^[a-f0-9]{64}$' THEN
        RAISE EXCEPTION
            'Invalid submission key.';
    END IF;

    IF p_request_hash IS NULL
       OR p_request_hash !~ '^[a-f0-9]{64}$' THEN
        RAISE EXCEPTION
            'Invalid request hash.';
    END IF;


    SELECT EXISTS (
        SELECT 1
        FROM packages
        WHERE id = p_package_id
          AND is_active = TRUE
          AND is_bookable = TRUE
    )
    INTO v_package_available;

    IF NOT v_package_available THEN
        RAISE EXCEPTION
            'Selected package is not available for booking.';
    END IF;

    

    INSERT INTO bookings (
        package_id,
        full_name,
        contact_number,
        email,
        booking_purpose,
        preferred_date,
        preferred_time,
        event_end_time,
        event_location,
        guest_count,
        special_requests,
        status,
        submission_key,
        request_hash,
        record_source
    )
    VALUES (
        p_package_id,
        BTRIM(p_full_name),
        BTRIM(p_contact_number),
        COALESCE(BTRIM(p_email), ''),
        BTRIM(p_booking_purpose),
        p_preferred_date,
        p_preferred_time,
        p_event_end_time,
        p_event_location,
        p_guest_count,
        COALESCE(p_special_requests, ''),
        'Pending',
        p_submission_key,
        p_request_hash,
        'actual'
    )
    ON CONFLICT (submission_key) DO NOTHING
    RETURNING id INTO p_booking_id;

    
    IF p_booking_id IS NULL THEN
        SELECT
            b.id,
            b.request_hash
        INTO
            p_booking_id,
            v_existing_hash
        FROM bookings AS b
        WHERE b.submission_key = p_submission_key;

        IF NOT FOUND THEN
            RAISE EXCEPTION
                'Booking submission could not be resolved.';
        END IF;

        IF v_existing_hash <> p_request_hash THEN
            RAISE EXCEPTION
                'Submission key was already used for different data.';
        END IF;
    END IF;
END;
$$;


CREATE OR REPLACE PROCEDURE sp_update_booking_status(
    IN p_booking_id BIGINT,
    IN p_new_status VARCHAR(20),
    IN p_admin_id INTEGER
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_current_status VARCHAR(20);
    v_admin_active BOOLEAN;
BEGIN

    SELECT is_active
    INTO v_admin_active
    FROM admins
    WHERE admin_id = p_admin_id;

    IF NOT FOUND OR v_admin_active IS DISTINCT FROM TRUE THEN
        RAISE EXCEPTION
            'An active administrator account is required.';
    END IF;


    IF p_new_status IS NULL
   OR p_new_status NOT IN (
       'Pending',
       'Confirmed',
       'Rejected',
       'Cancelled',
       'Completed'
   ) THEN
    RAISE EXCEPTION
        'Invalid booking status.';
END IF;


    SELECT status
    INTO v_current_status
    FROM bookings
    WHERE id = p_booking_id
      AND record_source = 'actual'
    FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION
            'Booking not found.';
    END IF;

    
    IF NOT (
    (v_current_status = 'Pending'
     AND p_new_status IN (
         'Confirmed',
         'Rejected',
         'Cancelled'
     ))
    OR
    (v_current_status = 'Confirmed'
     AND p_new_status IN (
         'Completed',
         'Cancelled'
     ))
) THEN
        RAISE EXCEPTION
            'Invalid booking status transition: % to %.',
            v_current_status,
            p_new_status;
    END IF;

    UPDATE bookings
    SET
        status = p_new_status,
        handled_by = p_admin_id,
        updated_at = CURRENT_TIMESTAMP
    WHERE id = p_booking_id;
END;
$$;


CREATE OR REPLACE PROCEDURE sp_update_booking(
    IN p_booking_id BIGINT,
    IN p_admin_id INTEGER,
    IN p_package_id INTEGER,
    IN p_booking_purpose VARCHAR(160),
    IN p_preferred_date DATE,
    IN p_preferred_time TIME,
    IN p_event_end_time TIME,
    IN p_event_location VARCHAR(255),
    IN p_guest_count INTEGER,
    IN p_special_requests TEXT
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_admin_active BOOLEAN;
    v_booking_status VARCHAR(20);
    v_package_available BOOLEAN;
BEGIN

    SELECT is_active
    INTO v_admin_active
    FROM admins
    WHERE admin_id = p_admin_id;

    IF NOT FOUND OR v_admin_active IS DISTINCT FROM TRUE THEN
        RAISE EXCEPTION
            'An active administrator account is required.';
    END IF;

    
    SELECT status
    INTO v_booking_status
    FROM bookings
    WHERE id = p_booking_id
      AND record_source = 'actual'
    FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION
            'Booking not found.';
    END IF;

    IF v_booking_status <> 'Pending' THEN
        RAISE EXCEPTION
            'Only pending bookings can be edited.';
    END IF;


    IF p_booking_purpose IS NULL
       OR LENGTH(BTRIM(p_booking_purpose)) = 0 THEN
        RAISE EXCEPTION
            'Booking purpose is required.';
    END IF;

    IF p_preferred_date IS NULL
       OR p_preferred_time IS NULL THEN
        RAISE EXCEPTION
            'Event date and start time are required.';
    END IF;

    IF p_guest_count IS NULL OR p_guest_count <= 0 THEN
        RAISE EXCEPTION
            'Guest count must be greater than zero.';
    END IF;

    IF p_event_location IS NOT NULL
       AND LENGTH(BTRIM(p_event_location)) = 0 THEN
        RAISE EXCEPTION
            'Event location cannot be blank.';
    END IF;


    SELECT EXISTS (
        SELECT 1
        FROM packages
        WHERE id = p_package_id
          AND is_active = TRUE
          AND is_bookable = TRUE
    )
    INTO v_package_available;

    IF NOT v_package_available THEN
        RAISE EXCEPTION
            'Selected package is not available.';
    END IF;


    UPDATE bookings
    SET
        package_id = p_package_id,
        booking_purpose = BTRIM(p_booking_purpose),
        preferred_date = p_preferred_date,
        preferred_time = p_preferred_time,
        event_end_time = p_event_end_time,
        event_location = p_event_location,
        guest_count = p_guest_count,
        special_requests = COALESCE(
            p_special_requests, ''
        ),
        handled_by = p_admin_id,
        updated_at = CURRENT_TIMESTAMP
    WHERE id = p_booking_id;
END;
$$;


CREATE OR REPLACE PROCEDURE sp_delete_booking(
    IN p_booking_id BIGINT,
    IN p_admin_id INTEGER
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_admin_active BOOLEAN;
    v_booking_status VARCHAR(20);
BEGIN

    SELECT is_active
    INTO v_admin_active
    FROM admins
    WHERE admin_id = p_admin_id;

    IF NOT FOUND OR v_admin_active IS DISTINCT FROM TRUE THEN
        RAISE EXCEPTION
            'An active administrator account is required.';
    END IF;


    SELECT status
    INTO v_booking_status
    FROM bookings
    WHERE id = p_booking_id
      AND record_source = 'actual'
    FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION
            'Booking not found.';
    END IF;


     IF v_booking_status NOT IN (
    'Rejected',
    'Cancelled'
) THEN
    RAISE EXCEPTION
        'Only rejected or cancelled bookings can be deleted.';
END IF;


    DELETE FROM bookings
    WHERE id = p_booking_id;
END;
$$;

COMMIT;
