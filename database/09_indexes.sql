BEGIN;

DO $$
BEGIN
    IF CURRENT_DATABASE()
       <> 'dine_n_brew_benchmark_db' THEN

        RAISE EXCEPTION
            'Index creation blocked. Expected benchmark database, found: %',
            CURRENT_DATABASE();

    END IF;
END;
$$;


CREATE INDEX IF NOT EXISTS
    idx_bookings_source_status_date
ON public.bookings
USING BTREE (
    record_source,
    status,
    preferred_date,
    preferred_time,
    id
);



CREATE INDEX IF NOT EXISTS
    idx_bookings_source_package_date
ON public.bookings
USING BTREE (
    record_source,
    package_id,
    preferred_date,
    preferred_time,
    id
);

CREATE INDEX IF NOT EXISTS
    idx_bookings_source_date_status
ON public.bookings
USING BTREE (
    record_source,
    preferred_date,
    status
);


ANALYZE public.bookings;
ANALYZE public.packages;

COMMIT;

