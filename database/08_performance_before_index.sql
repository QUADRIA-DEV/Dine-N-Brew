DO $$
BEGIN
    IF CURRENT_DATABASE()
       <> 'dine_n_brew_benchmark_db' THEN
        RAISE EXCEPTION
            'Benchmark blocked: incorrect database (%).',
            CURRENT_DATABASE();
    END IF;

    IF (
        SELECT COUNT(*)
        FROM bookings
        WHERE record_source = 'generated'
    ) <> 1000000 THEN
        RAISE EXCEPTION
            'Expected 1,000,000 generated bookings.';
    END IF;

    IF EXISTS (
        SELECT 1
        FROM pg_indexes
        WHERE schemaname = 'public'
          AND tablename = 'bookings'
          AND indexname IN (
              'idx_bookings_source_status_date',
              'idx_bookings_source_package_date',
              'idx_bookings_source_date_status'
          )
    ) THEN
        RAISE EXCEPTION
            'Before-index benchmark blocked: optimization indexes already exist.';
    END IF;
END;
$$;


ANALYZE bookings;
ANALYZE packages;


EXPLAIN (ANALYZE, BUFFERS, VERBOSE)
SELECT
    b.id,
    b.booking_reference,
    b.preferred_date,
    b.preferred_time,
    b.status
FROM bookings AS b
WHERE b.record_source = 'generated'
  AND b.status = 'Pending'
  AND b.preferred_date
      BETWEEN DATE '2027-03-01'
          AND DATE '2027-03-07'
ORDER BY
    b.preferred_date,
    b.preferred_time,
    b.id
LIMIT 100;


EXPLAIN (ANALYZE, BUFFERS, VERBOSE)
SELECT
    b.id,
    b.package_id,
    b.preferred_date,
    b.preferred_time,
    b.guest_count
FROM bookings AS b
WHERE b.package_id = (
    SELECT MIN(id)
    FROM packages
)
  AND b.record_source = 'generated'
  AND b.preferred_date
      BETWEEN DATE '2027-06-01'
          AND DATE '2027-06-07'
ORDER BY
    b.preferred_date,
    b.preferred_time,
    b.id
LIMIT 100;


EXPLAIN (ANALYZE, BUFFERS, VERBOSE)
SELECT
    b.status,
    COUNT(*) AS total_bookings
FROM bookings AS b
WHERE b.record_source = 'generated'
  AND b.preferred_date
      BETWEEN DATE '2027-09-01'
          AND DATE '2027-09-07'
GROUP BY
    b.status
ORDER BY
    b.status;
