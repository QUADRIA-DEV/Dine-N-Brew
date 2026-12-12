BEGIN;

CREATE OR REPLACE FUNCTION
fn_get_available_packages()
RETURNS TABLE (
    package_id INTEGER,
    package_name VARCHAR(160),
    package_description TEXT,
    package_price NUMERIC(12,2),
    package_details JSONB
)
LANGUAGE sql
STABLE
AS $$
    SELECT
        p.id,
        p.name,
        p.description,
        p.base_price,
        p.details_json
    FROM packages AS p
    WHERE p.is_active = TRUE
      AND p.is_bookable = TRUE
    ORDER BY p.id;
$$;


CREATE OR REPLACE FUNCTION
fn_get_bookings_by_status(
    p_status VARCHAR(20)
)
RETURNS TABLE (
    booking_id BIGINT,
    booking_reference VARCHAR(50),
    customer_name VARCHAR(160),
    package_name VARCHAR(160),
    event_date DATE,
    event_start_time TIME,
    event_end_time TIME,
    event_location VARCHAR(255),
    guest_count INTEGER,
    booking_status VARCHAR(20),
    submitted_at TIMESTAMPTZ
)
LANGUAGE sql
STABLE
AS $$
    SELECT
        b.id,
        b.booking_reference,
        b.full_name,
        p.name,
        b.preferred_date,
        b.preferred_time,
        b.event_end_time,
        b.event_location,
        b.guest_count,
        b.status,
        b.created_at
    FROM bookings AS b
    INNER JOIN packages AS p
        ON p.id = b.package_id
    WHERE b.status = p_status
      AND b.record_source = 'actual'
    ORDER BY b.created_at DESC, b.id DESC;
$$;


CREATE OR REPLACE FUNCTION
fn_get_booking_summary()
RETURNS TABLE (
    total_bookings BIGINT,
    pending_bookings BIGINT,
    confirmed_bookings BIGINT,
    declined_bookings BIGINT,
    cancelled_bookings BIGINT
)
LANGUAGE sql
STABLE
AS $$
    SELECT
        COUNT(*) AS total_bookings,

        COUNT(*) FILTER (
            WHERE b.status = 'Pending'
        ) AS pending_bookings,

        COUNT(*) FILTER (
            WHERE b.status = 'Confirmed'
        ) AS confirmed_bookings,

        COUNT(*) FILTER (
            WHERE b.status = 'Declined'
        ) AS declined_bookings,

        COUNT(*) FILTER (
            WHERE b.status = 'Cancelled'
        ) AS cancelled_bookings

    FROM bookings AS b
    WHERE b.record_source = 'actual';
$$;


CREATE OR REPLACE FUNCTION
fn_get_bookings_by_date_range(
    p_start_date DATE,
    p_end_date DATE
)
RETURNS TABLE (
    booking_id BIGINT,
    booking_reference VARCHAR(50),
    customer_name VARCHAR(160),
    package_name VARCHAR(160),
    event_date DATE,
    event_start_time TIME,
    guest_count INTEGER,
    booking_status VARCHAR(20)
)
LANGUAGE sql
STABLE
AS $$
    SELECT
        b.id,
        b.booking_reference,
        b.full_name,
        p.name,
        b.preferred_date,
        b.preferred_time,
        b.guest_count,
        b.status
    FROM bookings AS b
    INNER JOIN packages AS p
        ON p.id = b.package_id
    WHERE b.preferred_date
        BETWEEN p_start_date AND p_end_date
      AND b.record_source = 'actual'
    ORDER BY b.preferred_date, b.preferred_time, b.id;
$$;

COMMIT;
