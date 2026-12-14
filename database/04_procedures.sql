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
    ) LANGUAGE plpgsql SECURITY DEFINER
SET search_path = public,
    pg_temp AS $$
DECLARE v_package_available BOOLEAN;
v_existing_hash VARCHAR(64);
BEGIN IF p_full_name IS NULL
OR LENGTH(BTRIM(p_full_name)) < 2 THEN RAISE EXCEPTION 'Customer name must contain at least 2 characters.';
END IF;
IF p_contact_number IS NULL
OR LENGTH(BTRIM(p_contact_number)) = 0 THEN RAISE EXCEPTION 'Contact number is required.';
END IF;
IF p_email IS NULL OR LENGTH(BTRIM(p_email)) = 0 THEN
    RAISE EXCEPTION 'Email address is required to submit a booking request.';
END IF;
IF LENGTH(BTRIM(p_email)) > 254
OR BTRIM(p_email) !~ '^[^@[:space:]]+@[^@[:space:]]+\.[^@[:space:]]+$' THEN
    RAISE EXCEPTION 'Please enter a valid email address.';
END IF;
IF p_booking_purpose IS NULL
OR LENGTH(BTRIM(p_booking_purpose)) = 0 THEN RAISE EXCEPTION 'Booking purpose is required.';
END IF;
IF p_preferred_date IS NULL
OR p_preferred_time IS NULL THEN RAISE EXCEPTION 'Event date and start time are required.';
END IF;
IF p_guest_count IS NULL
OR p_guest_count <= 0 THEN RAISE EXCEPTION 'Guest count must be greater than zero.';
END IF;
IF p_event_location IS NOT NULL
AND LENGTH(BTRIM(p_event_location)) = 0 THEN RAISE EXCEPTION 'Event location cannot be blank.';
END IF;
IF p_submission_key IS NULL
OR p_submission_key !~ '^[a-f0-9]{64}$' THEN RAISE EXCEPTION 'Invalid submission key.';
END IF;
IF p_request_hash IS NULL
OR p_request_hash !~ '^[a-f0-9]{64}$' THEN RAISE EXCEPTION 'Invalid request hash.';
END IF;
SELECT EXISTS (
        SELECT 1
        FROM packages
        WHERE id = p_package_id
            AND is_active = TRUE
            AND is_bookable = TRUE
    ) INTO v_package_available;
IF NOT v_package_available THEN RAISE EXCEPTION 'Selected package is not available for booking.';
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
        BTRIM(p_email),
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
    ) ON CONFLICT (submission_key) DO NOTHING
RETURNING id INTO p_booking_id;
IF p_booking_id IS NULL THEN
SELECT b.id,
    b.request_hash INTO p_booking_id,
    v_existing_hash
FROM bookings AS b
WHERE b.submission_key = p_submission_key;
IF NOT FOUND THEN RAISE EXCEPTION 'Booking submission could not be resolved.';
END IF;
IF v_existing_hash <> p_request_hash THEN RAISE EXCEPTION 'Submission key was already used for different data.';
END IF;
END IF;
END;
$$;
CREATE OR REPLACE PROCEDURE sp_update_booking_status(
        IN p_booking_id BIGINT,
        IN p_new_status VARCHAR(20),
        IN p_admin_id INTEGER
    ) LANGUAGE plpgsql SECURITY DEFINER
SET search_path = public,
    pg_temp AS $$
DECLARE v_current_status VARCHAR(20);
v_preferred_date DATE;
v_admin_active BOOLEAN;
BEGIN
SELECT is_active INTO v_admin_active
FROM admins
WHERE admin_id = p_admin_id;
IF NOT FOUND
OR v_admin_active IS DISTINCT
FROM TRUE THEN RAISE EXCEPTION 'An active administrator account is required.';
END IF;
IF p_new_status IS NULL
OR p_new_status NOT IN (
    'Confirmed',
    'Rejected',
    'Cancelled',
    'Completed'
) THEN RAISE EXCEPTION 'Invalid booking status.';
END IF;
-- Serialize confirmation decisions for a date before locking the target row.
-- The partial unique index remains the final concurrency-safe guard.
SELECT preferred_date INTO v_preferred_date
FROM bookings
WHERE id = p_booking_id
    AND record_source = 'actual' AND is_archived = FALSE;
IF NOT FOUND THEN RAISE EXCEPTION 'Booking not found.';
END IF;
PERFORM pg_advisory_xact_lock(hashtextextended(v_preferred_date::TEXT, 271828));

SELECT status, preferred_date INTO v_current_status, v_preferred_date
FROM bookings
WHERE id = p_booking_id
    AND record_source = 'actual' AND is_archived = FALSE FOR
UPDATE;
IF NOT FOUND THEN RAISE EXCEPTION 'Booking not found.';
END IF;
IF NOT (
    (
        v_current_status = 'Pending'
        AND p_new_status IN (
            'Confirmed',
            'Rejected'
        )
    )
    OR (
        v_current_status = 'Confirmed'
        AND p_new_status IN (
            'Completed',
            'Cancelled'
        )
    )
) THEN RAISE EXCEPTION 'Invalid booking status transition: % to %.',
v_current_status,
p_new_status;
END IF;
UPDATE bookings
SET status = p_new_status,
    handled_by = p_admin_id,
    updated_at = CURRENT_TIMESTAMP
WHERE id = p_booking_id;

IF p_new_status = 'Confirmed' THEN
    -- Pending requests do not reserve a date. Once this booking is confirmed,
    -- reject the other active customer requests for that same date atomically.
    UPDATE bookings
    SET status = 'Rejected',
        handled_by = p_admin_id,
        updated_at = CURRENT_TIMESTAMP
    WHERE id <> p_booking_id
      AND preferred_date = v_preferred_date
      AND status = 'Pending'
      AND record_source = 'actual'
      AND is_archived = FALSE;
END IF;
END;
$$;
CREATE OR REPLACE PROCEDURE sp_update_booking(
        IN p_booking_id BIGINT,
        IN p_admin_id INTEGER,
        IN p_full_name VARCHAR(160),
        IN p_contact_number VARCHAR(20),
        IN p_email VARCHAR(254),
        IN p_package_id INTEGER,
        IN p_booking_purpose VARCHAR(160),
        IN p_preferred_date DATE,
        IN p_preferred_time TIME,
        IN p_event_end_time TIME,
        IN p_event_location VARCHAR(255),
        IN p_guest_count INTEGER,
        IN p_special_requests TEXT
    ) LANGUAGE plpgsql SECURITY DEFINER
SET search_path = public,
    pg_temp AS $$
DECLARE v_admin_active BOOLEAN;
v_booking_status VARCHAR(20);
v_package_available BOOLEAN;
BEGIN
SELECT is_active INTO v_admin_active
FROM admins
WHERE admin_id = p_admin_id;
IF NOT FOUND
OR v_admin_active IS DISTINCT
FROM TRUE THEN RAISE EXCEPTION 'An active administrator account is required.';
END IF;
SELECT status INTO v_booking_status
FROM bookings
WHERE id = p_booking_id
    AND record_source = 'actual' AND is_archived = FALSE FOR
UPDATE;
IF NOT FOUND THEN RAISE EXCEPTION 'Booking not found.';
END IF;
IF v_booking_status <> 'Pending' THEN RAISE EXCEPTION 'Only pending bookings can be edited.';
END IF;
IF p_full_name IS NULL OR LENGTH(BTRIM(p_full_name)) NOT BETWEEN 2 AND 160 THEN RAISE EXCEPTION 'Customer name must contain 2 to 160 characters.';
END IF;
IF p_contact_number IS NULL OR LENGTH(BTRIM(p_contact_number)) = 0 THEN RAISE EXCEPTION 'Contact number is required.';
END IF;
IF p_email IS NULL OR LENGTH(BTRIM(p_email)) = 0 THEN RAISE EXCEPTION 'Email address is required to submit a booking request.';
END IF;
IF LENGTH(BTRIM(p_email)) > 254 OR BTRIM(p_email) !~ '^[^@[:space:]]+@[^@[:space:]]+\.[^@[:space:]]+$' THEN RAISE EXCEPTION 'Please enter a valid email address.';
END IF;
IF p_booking_purpose IS NULL
OR LENGTH(BTRIM(p_booking_purpose)) = 0 THEN RAISE EXCEPTION 'Booking purpose is required.';
END IF;
IF p_preferred_date IS NULL
OR p_preferred_time IS NULL THEN RAISE EXCEPTION 'Event date and start time are required.';
END IF;
IF p_guest_count IS NULL
OR p_guest_count <= 0 THEN RAISE EXCEPTION 'Guest count must be greater than zero.';
END IF;
IF p_event_location IS NOT NULL
AND LENGTH(BTRIM(p_event_location)) = 0 THEN RAISE EXCEPTION 'Event location cannot be blank.';
END IF;
SELECT EXISTS (
        SELECT 1
        FROM packages
        WHERE id = p_package_id
            AND is_active = TRUE
            AND is_bookable = TRUE
    ) INTO v_package_available;
IF NOT v_package_available THEN RAISE EXCEPTION 'Selected package is not available.';
END IF;
UPDATE bookings
SET full_name = BTRIM(p_full_name),
    contact_number = BTRIM(p_contact_number),
    email = BTRIM(p_email),
    package_id = p_package_id,
    booking_purpose = BTRIM(p_booking_purpose),
    preferred_date = p_preferred_date,
    preferred_time = p_preferred_time,
    event_end_time = p_event_end_time,
    event_location = p_event_location,
    guest_count = p_guest_count,
    special_requests = COALESCE(p_special_requests, ''),
    handled_by = p_admin_id,
    updated_at = CURRENT_TIMESTAMP
WHERE id = p_booking_id;
END;
$$;

CREATE OR REPLACE PROCEDURE sp_archive_booking(IN p_booking_id BIGINT, IN p_admin_id INTEGER)
LANGUAGE plpgsql SECURITY DEFINER
SET search_path = public, pg_temp AS $$
DECLARE v_admin_active BOOLEAN;
BEGIN
    SELECT is_active INTO v_admin_active FROM admins WHERE admin_id = p_admin_id;
    IF NOT FOUND OR v_admin_active IS DISTINCT FROM TRUE THEN RAISE EXCEPTION 'An active administrator account is required.'; END IF;
    UPDATE bookings SET is_archived = TRUE, archived_at = CURRENT_TIMESTAMP, archived_by = p_admin_id, handled_by = p_admin_id
    WHERE id = p_booking_id AND record_source = 'actual' AND is_archived = FALSE;
    IF NOT FOUND THEN RAISE EXCEPTION 'Active booking not found.'; END IF;
END;
$$;

CREATE OR REPLACE PROCEDURE sp_restore_booking(IN p_booking_id BIGINT, IN p_admin_id INTEGER)
LANGUAGE plpgsql SECURITY DEFINER
SET search_path = public, pg_temp AS $$
DECLARE v_admin_active BOOLEAN;
BEGIN
    SELECT is_active INTO v_admin_active FROM admins WHERE admin_id = p_admin_id;
    IF NOT FOUND OR v_admin_active IS DISTINCT FROM TRUE THEN RAISE EXCEPTION 'An active administrator account is required.'; END IF;
    UPDATE bookings SET is_archived = FALSE, archived_at = NULL, archived_by = NULL, handled_by = p_admin_id
    WHERE id = p_booking_id AND record_source = 'actual' AND is_archived = TRUE;
    IF NOT FOUND THEN RAISE EXCEPTION 'Archived booking not found.'; END IF;
END;
$$;
CREATE OR REPLACE PROCEDURE sp_delete_booking(
        IN p_booking_id BIGINT,
        IN p_admin_id INTEGER
    ) LANGUAGE plpgsql SECURITY DEFINER
SET search_path = public,
    pg_temp AS $$
DECLARE v_admin_active BOOLEAN;
v_booking_status VARCHAR(20);
BEGIN
SELECT is_active INTO v_admin_active
FROM admins
WHERE admin_id = p_admin_id;
IF NOT FOUND
OR v_admin_active IS DISTINCT
FROM TRUE THEN RAISE EXCEPTION 'An active administrator account is required.';
END IF;
SELECT status INTO v_booking_status
FROM bookings
WHERE id = p_booking_id
    AND record_source = 'actual' AND is_archived = TRUE FOR
UPDATE;
IF NOT FOUND THEN RAISE EXCEPTION 'Booking not found.';
END IF;
IF v_booking_status <> 'Rejected' THEN RAISE EXCEPTION 'Only archived rejected bookings can be deleted.';
END IF;
UPDATE bookings SET handled_by = p_admin_id WHERE id = p_booking_id;
DELETE FROM bookings
WHERE id = p_booking_id;
END;
$$;

CREATE OR REPLACE PROCEDURE sp_submit_feedback(
        IN p_customer_name VARCHAR(160),
        IN p_customer_email VARCHAR(254),
        IN p_feedback_type VARCHAR(32),
        IN p_rating SMALLINT,
        IN p_message TEXT,
        IN p_booking_id BIGINT,
        IN p_package_id INTEGER,
        INOUT p_feedback_id BIGINT
    ) LANGUAGE plpgsql SECURITY DEFINER
SET search_path = public, pg_temp AS $$
BEGIN
    IF p_customer_name IS NULL OR LENGTH(BTRIM(p_customer_name)) NOT BETWEEN 2 AND 160 THEN
        RAISE EXCEPTION 'Customer name must contain 2 to 160 characters.';
    END IF;
    IF p_customer_email IS NOT NULL AND (LENGTH(BTRIM(p_customer_email)) NOT BETWEEN 3 AND 254
        OR BTRIM(p_customer_email) !~ '^[^@[:space:]]+@[^@[:space:]]+\.[^@[:space:]]+$') THEN
        RAISE EXCEPTION 'Email address is invalid.';
    END IF;
    IF p_feedback_type IS NULL OR p_feedback_type NOT IN ('user_experience', 'party_package_experience') THEN
        RAISE EXCEPTION 'Feedback type is invalid.';
    END IF;
    IF p_rating IS NULL OR p_rating NOT BETWEEN 1 AND 5 THEN
        RAISE EXCEPTION 'Rating must be between 1 and 5.';
    END IF;
    IF p_message IS NULL OR LENGTH(BTRIM(p_message)) NOT BETWEEN 0 AND 3000 THEN
        RAISE EXCEPTION 'Feedback comment must contain at most 3,000 characters.';
    END IF;
    IF p_booking_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM bookings WHERE id = p_booking_id) THEN
        RAISE EXCEPTION 'The related booking was not found.';
    END IF;
    IF p_feedback_type = 'party_package_experience' AND p_package_id IS NULL THEN
        RAISE EXCEPTION 'A party package is required for package experience feedback.';
    END IF;
    IF p_feedback_type = 'user_experience' AND p_package_id IS NOT NULL THEN
        RAISE EXCEPTION 'A package cannot be linked to user experience feedback.';
    END IF;
    IF p_package_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM packages WHERE id = p_package_id) THEN
        RAISE EXCEPTION 'The related package was not found.';
    END IF;

    IF p_booking_id IS NOT NULL THEN
        PERFORM pg_advisory_xact_lock(p_booking_id);
        IF EXISTS (
            SELECT 1 FROM feedback
            WHERE booking_id = p_booking_id
              AND feedback_type = p_feedback_type
        ) THEN
            RAISE EXCEPTION 'feedback_already_submitted';
        END IF;
    END IF;

    INSERT INTO feedback (customer_name, customer_email, feedback_type, rating, message, booking_id, package_id)
    VALUES (BTRIM(p_customer_name), NULLIF(BTRIM(p_customer_email), ''), p_feedback_type, p_rating, BTRIM(p_message), p_booking_id, p_package_id)
    RETURNING feedback_id INTO p_feedback_id;
END;
$$;

CREATE OR REPLACE FUNCTION fn_check_feedback_invitation(
    p_token VARCHAR(64),
    p_feedback_type VARCHAR(32)
)
RETURNS TABLE (
    eligible BOOLEAN,
    booking_status VARCHAR(20),
    submitted BOOLEAN,
    result_code VARCHAR(32)
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp AS $$
DECLARE
    v_booking RECORD;
    v_submitted BOOLEAN;
BEGIN
    IF p_token IS NULL OR p_token !~ '^[a-f0-9]{64}$'
       OR p_feedback_type NOT IN ('user_experience', 'party_package_experience') THEN
        RETURN QUERY SELECT FALSE, NULL::VARCHAR(20), FALSE, 'invalid_invitation'::VARCHAR(32);
        RETURN;
    END IF;

    SELECT b.id, b.status
    INTO v_booking
    FROM bookings AS b
    WHERE b.submission_key = p_token
      AND b.record_source = 'actual'
      AND b.is_archived = FALSE;

    IF NOT FOUND THEN
        RETURN QUERY SELECT FALSE, NULL::VARCHAR(20), FALSE, 'invalid_invitation'::VARCHAR(32);
        RETURN;
    END IF;

    SELECT EXISTS (
        SELECT 1 FROM feedback AS f
        WHERE f.booking_id = v_booking.id
          AND f.feedback_type = p_feedback_type
    ) INTO v_submitted;

    IF v_submitted THEN
        RETURN QUERY SELECT FALSE, v_booking.status, TRUE, 'already_submitted'::VARCHAR(32);
    ELSIF p_feedback_type = 'party_package_experience'
          AND v_booking.status <> 'Completed' THEN
        RETURN QUERY SELECT FALSE, v_booking.status, FALSE, 'event_not_completed'::VARCHAR(32);
    END IF;

    RETURN QUERY SELECT TRUE, v_booking.status, FALSE, 'eligible'::VARCHAR(32);
END;
$$;

CREATE OR REPLACE PROCEDURE sp_submit_feedback_from_invitation(
    IN p_token VARCHAR(64),
    IN p_feedback_type VARCHAR(32),
    IN p_rating SMALLINT,
    IN p_message TEXT,
    INOUT p_feedback_id BIGINT
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp AS $$
DECLARE
    v_booking RECORD;
BEGIN
    IF p_token IS NULL OR p_token !~ '^[a-f0-9]{64}$'
       OR p_feedback_type NOT IN ('user_experience', 'party_package_experience') THEN
        RAISE EXCEPTION 'invalid_invitation';
    END IF;

    SELECT b.id, b.full_name, b.email, b.package_id, b.status
    INTO v_booking
    FROM bookings AS b
    WHERE b.submission_key = p_token
      AND b.record_source = 'actual'
      AND b.is_archived = FALSE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'invalid_invitation';
    END IF;
    IF p_feedback_type = 'party_package_experience'
       AND v_booking.status <> 'Completed' THEN
        RAISE EXCEPTION 'event_not_completed';
    END IF;

    CALL sp_submit_feedback(
        v_booking.full_name,
        NULLIF(v_booking.email, ''),
        p_feedback_type,
        p_rating,
        COALESCE(p_message, ''),
        v_booking.id,
        CASE WHEN p_feedback_type = 'party_package_experience' THEN v_booking.package_id ELSE NULL END,
        p_feedback_id
    );
END;
$$;

CREATE OR REPLACE PROCEDURE sp_archive_feedback(
        IN p_feedback_id BIGINT,
        IN p_admin_id INTEGER
    ) LANGUAGE plpgsql SECURITY DEFINER
SET search_path = public, pg_temp AS $$
DECLARE
    v_admin_active BOOLEAN;
BEGIN
    SELECT is_active INTO v_admin_active FROM admins WHERE admin_id = p_admin_id;
    IF NOT FOUND OR v_admin_active IS DISTINCT FROM TRUE THEN
        RAISE EXCEPTION 'An active administrator account is required.';
    END IF;

    UPDATE feedback
    SET is_archived = TRUE, archived_at = CURRENT_TIMESTAMP, archived_by = p_admin_id
    WHERE feedback_id = p_feedback_id AND is_archived = FALSE;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'Active feedback was not found.';
    END IF;

    INSERT INTO audit_logs (feedback_id, booking_reference, admin_id, actor_type, action, old_values, new_values)
    VALUES (
        p_feedback_id, 'FEEDBACK-' || p_feedback_id::TEXT, p_admin_id, 'admin', 'UPDATE',
        jsonb_build_object('is_archived', FALSE),
        jsonb_build_object('is_archived', TRUE, 'archived_at', CURRENT_TIMESTAMP)
    );
END;
$$;
COMMIT;
