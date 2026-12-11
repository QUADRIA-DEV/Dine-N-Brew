

BEGIN;


CREATE TABLE admins (
    admin_id INTEGER GENERATED ALWAYS AS IDENTITY,
    username VARCHAR(50) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMPTZ NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT pk_admins
        PRIMARY KEY (admin_id),

    CONSTRAINT uq_admins_username
        UNIQUE (username),

    CONSTRAINT chk_admins_username
        CHECK (LENGTH(BTRIM(username)) > 0),

    CONSTRAINT chk_admins_password_hash
        CHECK (LENGTH(BTRIM(password_hash)) > 0),

    CONSTRAINT chk_admins_full_name
        CHECK (LENGTH(BTRIM(full_name)) > 0)
);



CREATE TABLE packages (
    id INTEGER GENERATED ALWAYS AS IDENTITY,
    name VARCHAR(160) NOT NULL,
    description TEXT NOT NULL DEFAULT '',
    booking_purpose VARCHAR(160) NOT NULL,

    details_json JSONB NOT NULL
        DEFAULT '{}'::jsonb,

    base_price NUMERIC(12,2) NOT NULL,

    is_active BOOLEAN NOT NULL DEFAULT FALSE,
    is_bookable BOOLEAN NOT NULL DEFAULT FALSE,

    CONSTRAINT pk_packages
        PRIMARY KEY (id),

    CONSTRAINT uq_packages_name
        UNIQUE (name),

    CONSTRAINT chk_packages_name
        CHECK (LENGTH(BTRIM(name)) > 0),

    CONSTRAINT chk_packages_booking_purpose
        CHECK (LENGTH(BTRIM(booking_purpose)) > 0),

    CONSTRAINT chk_packages_details_json
        CHECK (JSONB_TYPEOF(details_json) = 'object'),

    CONSTRAINT chk_packages_base_price
        CHECK (base_price >= 0)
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

    guest_count INTEGER NOT NULL,

    special_requests TEXT NOT NULL DEFAULT '',

    status VARCHAR(20) NOT NULL
        DEFAULT 'Pending',

    submission_key VARCHAR(64) NOT NULL,
    request_hash VARCHAR(64) NOT NULL,

    created_at TIMESTAMPTZ NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    booking_reference VARCHAR(50)
        GENERATED ALWAYS AS (
            'DNB-' || id::TEXT
        ) STORED,

    record_source VARCHAR(10) NOT NULL
        DEFAULT 'actual',

    handled_by INTEGER,

    updated_at TIMESTAMPTZ NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT pk_bookings
        PRIMARY KEY (id),

    CONSTRAINT fk_bookings_package
        FOREIGN KEY (package_id)
        REFERENCES packages(id)
        ON DELETE RESTRICT,

    CONSTRAINT fk_bookings_admin
        FOREIGN KEY (handled_by)
        REFERENCES admins(admin_id)
        ON DELETE SET NULL,

    CONSTRAINT uq_bookings_reference
        UNIQUE (booking_reference),

    CONSTRAINT uq_bookings_submission_key
        UNIQUE (submission_key),

    CONSTRAINT chk_bookings_full_name
        CHECK (LENGTH(BTRIM(full_name)) >= 2),

    CONSTRAINT chk_bookings_contact
        CHECK (LENGTH(BTRIM(contact_number)) > 0),

    CONSTRAINT chk_bookings_purpose
        CHECK (LENGTH(BTRIM(booking_purpose)) > 0),

    CONSTRAINT chk_bookings_guest_count
        CHECK (guest_count > 0),

    CONSTRAINT chk_bookings_status
        CHECK (
            status IN (
                'Pending',
                'Confirmed',
                'Declined',
                'Cancelled'
            )
        ),

    CONSTRAINT chk_bookings_submission_key
        CHECK (
            submission_key ~ '^[a-f0-9]{64}$'
        ),

    CONSTRAINT chk_bookings_request_hash
        CHECK (
            request_hash ~ '^[a-f0-9]{64}$'
        ),

    CONSTRAINT chk_bookings_record_source
        CHECK (
            record_source IN (
                'actual',
                'generated'
            )
        ),

    CONSTRAINT chk_bookings_event_location
        CHECK (
            event_location IS NULL
            OR LENGTH(BTRIM(event_location)) > 0
        )
);


CREATE TABLE audit_logs (
    audit_id BIGINT GENERATED ALWAYS AS IDENTITY,

    booking_id BIGINT,
    booking_reference VARCHAR(50) NOT NULL,
    admin_id INTEGER,

    actor_type VARCHAR(20) NOT NULL,
    action VARCHAR(20) NOT NULL,

    old_values JSONB,
    new_values JSONB,

    action_at TIMESTAMPTZ NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT pk_audit_logs
        PRIMARY KEY (audit_id),

    CONSTRAINT fk_audit_logs_booking
        FOREIGN KEY (booking_id)
        REFERENCES bookings(id)
        ON DELETE SET NULL,

    CONSTRAINT fk_audit_logs_admin
        FOREIGN KEY (admin_id)
        REFERENCES admins(admin_id)
        ON DELETE SET NULL,

    CONSTRAINT chk_audit_logs_reference
        CHECK (
            LENGTH(BTRIM(booking_reference)) > 0
        ),

    CONSTRAINT chk_audit_logs_actor_type
        CHECK (
            actor_type IN (
                'customer',
                'admin',
                'system'
            )
        ),

    CONSTRAINT chk_audit_logs_action
        CHECK (
            action IN (
                'INSERT',
                'UPDATE',
                'DELETE'
            )
        ),

    CONSTRAINT chk_audit_logs_old_values
        CHECK (
            old_values IS NULL
            OR JSONB_TYPEOF(old_values) = 'object'
        ),

    CONSTRAINT chk_audit_logs_new_values
        CHECK (
            new_values IS NULL
            OR JSONB_TYPEOF(new_values) = 'object'
        )
);

COMMIT;
