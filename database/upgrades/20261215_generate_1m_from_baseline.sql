\set ON_ERROR_STOP on

-- Isolated final-submission build only. This preserves a verified baseline of
-- exactly 12 actual bookings and refuses every other database/state. It is
-- derived from 07_generate_records.sql, whose empty-table guard is unsuitable
-- when legitimate bookings must remain in the final archive.
BEGIN;

DO $$
DECLARE
    v_actual_count BIGINT;
    v_generated_count BIGINT;
    v_package_count INTEGER;
BEGIN
    IF current_database() <> 'dine_n_brew_benchmark_db' THEN
        RAISE EXCEPTION 'Execution blocked. Expected isolated benchmark database, found: %', current_database();
    END IF;

    SELECT COUNT(*) FILTER (WHERE record_source = 'actual'),
           COUNT(*) FILTER (WHERE record_source = 'generated')
      INTO v_actual_count, v_generated_count
      FROM public.bookings;

    IF v_actual_count <> 12 OR v_generated_count <> 0 THEN
        RAISE EXCEPTION 'Execution blocked. Expected exactly 12 actual and 0 generated bookings; found % actual and % generated.', v_actual_count, v_generated_count;
    END IF;

    SELECT COUNT(*) INTO v_package_count FROM public.packages;
    IF v_package_count < 3 THEN
        RAISE EXCEPTION 'At least three package records are required.';
    END IF;
END;
$$;

WITH package_ids AS (
    SELECT ARRAY_AGG(id ORDER BY id) AS ids FROM public.packages
)
INSERT INTO public.bookings (
    package_id, full_name, contact_number, email, booking_purpose,
    preferred_date, preferred_time, event_end_time, event_location,
    guest_count, special_requests, status, submission_key, request_hash,
    record_source
)
SELECT
    p.ids[1 + ((g.record_no - 1) % ARRAY_LENGTH(p.ids, 1))],
    'Synthetic Customer ' || LPAD(g.record_no::TEXT, 7, '0'),
    '00000000000',
    'synthetic-' || g.record_no || '@example.invalid',
    'Synthetic Benchmark Event',
    DATE '2027-01-01' + (g.record_no % 365),
    (TIME '08:00' + ((g.record_no % 12) * INTERVAL '1 hour'))::TIME,
    (TIME '11:00' + ((g.record_no % 12) * INTERVAL '1 hour'))::TIME,
    'SYNTHETIC TEST VENUE - NOT REAL',
    1 + (g.record_no % 250),
    'SYNTHETIC TEST RECORD - NOT REAL',
    CASE WHEN g.record_no % 4 = 0 THEN 'Pending'
         WHEN g.record_no % 4 = 1 THEN 'Confirmed'
         WHEN g.record_no % 4 = 2 THEN 'Rejected'
         ELSE 'Cancelled' END,
    MD5('dnb-synthetic-submission-' || g.record_no::TEXT) || MD5('dnb-synthetic-submission-extra-' || g.record_no::TEXT),
    MD5('dnb-synthetic-request-' || g.record_no::TEXT) || MD5('dnb-synthetic-request-extra-' || g.record_no::TEXT),
    'generated'
FROM GENERATE_SERIES(1, 1000000) AS g(record_no)
CROSS JOIN package_ids AS p;

COMMIT;
