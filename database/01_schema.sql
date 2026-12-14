
BEGIN;

CREATE TABLE admins (
    admin_id INTEGER GENERATED ALWAYS AS IDENTITY,
    username VARCHAR(50) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    failed_attempts INTEGER NOT NULL DEFAULT 0,
    failure_window_until BIGINT NOT NULL DEFAULT 0,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT pk_admins PRIMARY KEY (admin_id),
    CONSTRAINT uq_admins_username UNIQUE (username),
    CONSTRAINT chk_admins_username CHECK (LENGTH(BTRIM(username)) > 0),
    CONSTRAINT chk_admins_password_hash CHECK (LENGTH(BTRIM(password_hash)) > 0),
    CONSTRAINT chk_admins_full_name CHECK (LENGTH(BTRIM(full_name)) > 0),
    CONSTRAINT chk_admins_failed_attempts CHECK (failed_attempts >= 0),
    CONSTRAINT chk_admins_failure_window CHECK (failure_window_until >= 0)
);

CREATE TABLE packages (
    id INTEGER GENERATED ALWAYS AS IDENTITY,
    name VARCHAR(160) NOT NULL,
    description TEXT NOT NULL DEFAULT '',
    booking_purpose VARCHAR(160) NOT NULL,
    details_json JSONB NOT NULL DEFAULT '{}'::jsonb,
    base_price NUMERIC(12,2) NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT FALSE,
    is_bookable BOOLEAN NOT NULL DEFAULT FALSE,

    CONSTRAINT pk_packages PRIMARY KEY (id),
    CONSTRAINT uq_packages_name UNIQUE (name),
    CONSTRAINT chk_packages_name CHECK (LENGTH(BTRIM(name)) > 0),
    CONSTRAINT chk_packages_booking_purpose CHECK (LENGTH(BTRIM(booking_purpose)) > 0),
    CONSTRAINT chk_packages_details_json CHECK (JSONB_TYPEOF(details_json) = 'object'),
    CONSTRAINT chk_packages_base_price CHECK (base_price >= 0)
);

CREATE TABLE bookings (
    id BIGINT GENERATED ALWAYS AS IDENTITY,
    package_id INTEGER NOT NULL,
    full_name VARCHAR(160) NOT NULL,
    contact_number VARCHAR(20) NOT NULL,
    email VARCHAR(254) NOT NULL DEFAULT '',
    booking_purpose VARCHAR(160) NOT NULL,
    preferred_date DATE NOT NULL,
    preferred_time TIME NOT NULL,
    event_end_time TIME,
    event_location VARCHAR(255),
    guest_count INTEGER NOT NULL CHECK (guest_count > 0),
    special_requests TEXT NOT NULL DEFAULT '',
    status VARCHAR(20) NOT NULL DEFAULT 'Pending',
    submission_key VARCHAR(64) NOT NULL UNIQUE,
    request_hash VARCHAR(64) NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    booking_reference VARCHAR(50) NOT NULL,
    record_source VARCHAR(10) NOT NULL DEFAULT 'actual',
    handled_by INTEGER,
    is_archived BOOLEAN NOT NULL DEFAULT FALSE,
    archived_at TIMESTAMPTZ,
    archived_by INTEGER,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT pk_bookings PRIMARY KEY (id),
    CONSTRAINT fk_bookings_package
        FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE RESTRICT,
    CONSTRAINT fk_bookings_admin
        FOREIGN KEY (handled_by) REFERENCES admins(admin_id) ON DELETE SET NULL,
    CONSTRAINT fk_bookings_archived_by
        FOREIGN KEY (archived_by) REFERENCES admins(admin_id) ON DELETE SET NULL,
    CONSTRAINT uq_bookings_reference UNIQUE (booking_reference),
    CONSTRAINT uq_bookings_submission_key UNIQUE (submission_key),
    CONSTRAINT chk_bookings_full_name CHECK (LENGTH(BTRIM(full_name)) >= 2),
    CONSTRAINT chk_bookings_contact CHECK (LENGTH(BTRIM(contact_number)) > 0),
    CONSTRAINT chk_bookings_actual_email CHECK (
        record_source <> 'actual'
        OR (
            LENGTH(BTRIM(email)) BETWEEN 3 AND 254
            AND BTRIM(email) ~ '^[^@[:space:]]+@[^@[:space:]]+\.[^@[:space:]]+$'
        )
    ),
    CONSTRAINT chk_bookings_purpose CHECK (LENGTH(BTRIM(booking_purpose)) > 0),
    CONSTRAINT chk_bookings_guest_count CHECK (guest_count > 0),
    CONSTRAINT chk_bookings_status
        CHECK (status IN ('Pending', 'Confirmed', 'Rejected', 'Cancelled', 'Completed')),
    CONSTRAINT chk_bookings_submission_key
        CHECK (submission_key ~ '^[a-f0-9]{64}$'),
    CONSTRAINT chk_bookings_request_hash
        CHECK (request_hash ~ '^[a-f0-9]{64}$'),
    CONSTRAINT chk_bookings_record_source
        CHECK (record_source IN ('actual', 'generated')),
    CONSTRAINT chk_bookings_event_location
        CHECK (event_location IS NULL OR LENGTH(BTRIM(event_location)) > 0),
    CONSTRAINT chk_bookings_archive_state CHECK (
        (is_archived = FALSE AND archived_at IS NULL AND archived_by IS NULL)
        OR (is_archived = TRUE AND archived_at IS NOT NULL AND archived_by IS NOT NULL)
    )
);

-- Pending requests do not reserve a date. A single active, actual confirmed
-- booking does; this also serializes simultaneous confirmation attempts.
CREATE UNIQUE INDEX uq_bookings_active_confirmed_date
    ON bookings (preferred_date)
    WHERE record_source = 'actual'
      AND is_archived = FALSE
      AND status = 'Confirmed';

CREATE OR REPLACE FUNCTION fn_generate_booking_reference()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    NEW.booking_reference := 'DNB-' || NEW.id::TEXT;
    RETURN NEW;
END;
$$;

CREATE TRIGGER trg_generate_booking_reference
BEFORE INSERT ON bookings
FOR EACH ROW
EXECUTE FUNCTION fn_generate_booking_reference();

CREATE TABLE feedback (
    feedback_id BIGINT GENERATED ALWAYS AS IDENTITY,
    customer_name VARCHAR(160) NOT NULL,
    customer_email VARCHAR(254),
    feedback_type VARCHAR(32) NOT NULL,
    rating SMALLINT NOT NULL,
    message TEXT NOT NULL,
    booking_id BIGINT,
    package_id INTEGER,
    submitted_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_archived BOOLEAN NOT NULL DEFAULT FALSE,
    archived_at TIMESTAMPTZ,
    archived_by INTEGER,

    CONSTRAINT pk_feedback PRIMARY KEY (feedback_id),
    CONSTRAINT fk_feedback_booking
        FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE SET NULL,
    CONSTRAINT fk_feedback_package
        FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE RESTRICT,
    CONSTRAINT fk_feedback_archived_by
        FOREIGN KEY (archived_by) REFERENCES admins(admin_id) ON DELETE SET NULL,
    CONSTRAINT chk_feedback_customer_name CHECK (LENGTH(BTRIM(customer_name)) BETWEEN 2 AND 160),
    CONSTRAINT chk_feedback_customer_email CHECK (
        customer_email IS NULL OR LENGTH(BTRIM(customer_email)) BETWEEN 3 AND 254
    ),
    CONSTRAINT chk_feedback_type CHECK (
        feedback_type IN ('user_experience', 'party_package_experience')
    ),
    CONSTRAINT chk_feedback_package_type CHECK (
        (feedback_type = 'user_experience' AND package_id IS NULL)
        OR (feedback_type = 'party_package_experience' AND package_id IS NOT NULL)
    ),
    CONSTRAINT chk_feedback_rating CHECK (rating BETWEEN 1 AND 5),
    CONSTRAINT chk_feedback_message CHECK (LENGTH(BTRIM(message)) BETWEEN 0 AND 3000),
    CONSTRAINT chk_feedback_archive_state CHECK (
        (is_archived = FALSE AND archived_at IS NULL AND archived_by IS NULL)
        OR (is_archived = TRUE AND archived_at IS NOT NULL AND archived_by IS NOT NULL)
    )
);

CREATE TABLE audit_logs (
    audit_id BIGINT GENERATED ALWAYS AS IDENTITY,
    booking_id BIGINT,
    feedback_id BIGINT,
    booking_reference VARCHAR(50) NOT NULL,
    admin_id INTEGER,
    actor_type VARCHAR(20) NOT NULL,
    action VARCHAR(20) NOT NULL,
    old_values JSONB,
    new_values JSONB,
    action_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT pk_audit_logs PRIMARY KEY (audit_id),
    CONSTRAINT fk_audit_logs_booking
        FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE SET NULL,
    CONSTRAINT fk_audit_logs_feedback
        FOREIGN KEY (feedback_id) REFERENCES feedback(feedback_id) ON DELETE SET NULL,
    CONSTRAINT fk_audit_logs_admin
        FOREIGN KEY (admin_id) REFERENCES admins(admin_id) ON DELETE SET NULL,
    CONSTRAINT chk_audit_logs_reference
        CHECK (LENGTH(BTRIM(booking_reference)) > 0),
    CONSTRAINT chk_audit_logs_actor_type
        CHECK (actor_type IN ('customer', 'admin', 'system')),
    CONSTRAINT chk_audit_logs_action
        CHECK (action IN ('INSERT', 'UPDATE', 'DELETE')),
    CONSTRAINT chk_audit_logs_old_values
        CHECK (old_values IS NULL OR JSONB_TYPEOF(old_values) = 'object'),
    CONSTRAINT chk_audit_logs_new_values
        CHECK (new_values IS NULL OR JSONB_TYPEOF(new_values) = 'object')
);

COMMIT;
