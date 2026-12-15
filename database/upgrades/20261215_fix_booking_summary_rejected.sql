\set ON_ERROR_STOP on

-- Safe, data-preserving correction.  The bookings status constraint permits
-- "Rejected", not "Declined"; the output column name is retained for PHP
-- compatibility.  Run as the routine owner or a PostgreSQL superuser.
BEGIN;

CREATE OR REPLACE FUNCTION public.fn_get_booking_summary()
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
        COUNT(*) FILTER (WHERE b.status = 'Pending') AS pending_bookings,
        COUNT(*) FILTER (WHERE b.status = 'Confirmed') AS confirmed_bookings,
        COUNT(*) FILTER (WHERE b.status = 'Rejected') AS declined_bookings,
        COUNT(*) FILTER (WHERE b.status = 'Cancelled') AS cancelled_bookings
    FROM public.bookings AS b
    WHERE b.record_source = 'actual';
$$;

COMMIT;
