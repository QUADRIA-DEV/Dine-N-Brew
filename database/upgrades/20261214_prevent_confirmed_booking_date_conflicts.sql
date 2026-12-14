\set ON_ERROR_STOP on

-- Safe to rerun as postgres (or another superuser). This upgrade never
-- deletes or changes bookings. It refuses to add the rule while historical
-- active Confirmed bookings conflict, so staff can resolve them deliberately.
BEGIN;

DO $$
DECLARE
    conflicting_dates TEXT;
BEGIN
    SELECT string_agg(preferred_date::TEXT || ' (' || booking_count::TEXT || ')', ', ' ORDER BY preferred_date)
    INTO conflicting_dates
    FROM (
        SELECT preferred_date, COUNT(*) AS booking_count
        FROM public.bookings
        WHERE record_source = 'actual'
          AND is_archived = FALSE
          AND status = 'Confirmed'
        GROUP BY preferred_date
        HAVING COUNT(*) > 1
    ) AS conflicts;

    IF conflicting_dates IS NOT NULL THEN
        RAISE EXCEPTION
            'Cannot enforce one active Confirmed booking per date. Resolve these existing conflicts first: %',
            conflicting_dates;
    END IF;
END;
$$;

CREATE UNIQUE INDEX IF NOT EXISTS uq_bookings_active_confirmed_date
    ON public.bookings (preferred_date)
    WHERE record_source = 'actual'
      AND is_archived = FALSE
      AND status = 'Confirmed';

COMMIT;
