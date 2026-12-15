\set ON_ERROR_STOP on

-- Run with psql against the writable dine_n_brew primary only.  These indexes
-- support the documented one-million-row benchmark queries.  CREATE INDEX
-- CONCURRENTLY must not be wrapped in BEGIN/COMMIT or another transaction.
SELECT current_database() = 'dine_n_brew' AS dnb_target \gset
\if :dnb_target
  CREATE INDEX CONCURRENTLY IF NOT EXISTS idx_bookings_source_status_date
    ON public.bookings USING btree
    (record_source, status, preferred_date, preferred_time, id);

  CREATE INDEX CONCURRENTLY IF NOT EXISTS idx_bookings_source_package_date
    ON public.bookings USING btree
    (record_source, package_id, preferred_date, preferred_time, id);

  CREATE INDEX CONCURRENTLY IF NOT EXISTS idx_bookings_source_date_status
    ON public.bookings USING btree
    (record_source, preferred_date, status);

  ANALYZE public.bookings;
\else
  \echo 'Blocked: connect to the writable dine_n_brew database, not a benchmark or standby.'
  \quit
\endif
