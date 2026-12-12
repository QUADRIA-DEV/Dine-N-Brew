BEGIN;


DO $$
DECLARE
    v_database_name TEXT;
    v_package_count INTEGER;
BEGIN

    v_database_name := CURRENT_DATABASE();


    IF v_database_name <> 'dine_n_brew_benchmark_db'
    THEN
        RAISE EXCEPTION
            'Execution blocked. Expected benchmark database, found: %',
            v_database_name;
    END IF;


    IF EXISTS (
        SELECT 1
        FROM bookings
    ) THEN
        RAISE EXCEPTION
            'Execution blocked. Benchmark bookings table must be empty.';
    END IF;


    SELECT COUNT(*)
    INTO v_package_count
    FROM packages;

    IF v_package_count < 3 THEN
        RAISE EXCEPTION
            'At least three package records are required.';
    END IF;

    RAISE NOTICE
        'Benchmark database validated. Preparing synthetic records.';

END;
$$;


WITH package_ids AS (
    SELECT
        ARRAY_AGG(id ORDER BY id) AS ids
    FROM packages
)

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

SELECT

    p.ids[
        1 + ((g.record_no - 1)
        % ARRAY_LENGTH(p.ids, 1))
    ] AS package_id,

    'Synthetic Customer ' ||
    LPAD(g.record_no::TEXT, 7, '0')
        AS full_name,

    '00000000000'
        AS contact_number,

    'synthetic-' || g.record_no ||
    '@example.invalid'
        AS email,

    'Synthetic Benchmark Event'
        AS booking_purpose,

    DATE '2027-01-01'
        + (g.record_no % 365)
        AS preferred_date,

    (
        TIME '08:00'
        + ((g.record_no % 12)
        * INTERVAL '1 hour')
    )::TIME
        AS preferred_time,

    (
        TIME '11:00'
        + ((g.record_no % 12)
        * INTERVAL '1 hour')
    )::TIME
        AS event_end_time,

    'SYNTHETIC TEST VENUE - NOT REAL'
        AS event_location,

    1 + (g.record_no % 250)
        AS guest_count,

    'SYNTHETIC TEST RECORD - NOT REAL'
        AS special_requests,

    CASE
        WHEN g.record_no % 4 = 0
            THEN 'Pending'
        WHEN g.record_no % 4 = 1
            THEN 'Confirmed'
        WHEN g.record_no % 4 = 2
            THEN 'Declined'
        ELSE 'Cancelled'
    END
        AS status,

    MD5(
        'dnb-synthetic-submission-' ||
        g.record_no::TEXT
    ) ||
    MD5(
        'dnb-synthetic-submission-extra-' ||
        g.record_no::TEXT
    )
        AS submission_key,

    MD5(
        'dnb-synthetic-request-' ||
        g.record_no::TEXT
    ) ||
    MD5(
        'dnb-synthetic-request-extra-' ||
        g.record_no::TEXT
    )
        AS request_hash,

    'generated'
        AS record_source

FROM GENERATE_SERIES(1, 1000000)
    AS g(record_no)

CROSS JOIN package_ids AS p;

COMMIT;
