\set ON_ERROR_STOP on

\echo 'Validating isolated benchmark database...'

DO $$
BEGIN
    IF current_database() <> 'dine_n_brew_benchmark_db' THEN
        RAISE EXCEPTION
            'Benchmark initialization blocked. Expected dine_n_brew_benchmark_db, found: %',
            current_database();
    END IF;

    IF EXISTS (
        SELECT 1
        FROM pg_catalog.pg_tables
        WHERE schemaname = 'public'
    ) THEN
        RAISE EXCEPTION
            'Benchmark initialization blocked. The public schema is not empty.';
    END IF;
END;
$$;

\echo 'Creating benchmark schema only...'
\ir 01_schema.sql

\echo 'Seeding benchmark packages only...'
\ir 02_seed_data.sql

DO $$
DECLARE
    v_package_count integer;
BEGIN
    IF current_database() <> 'dine_n_brew_benchmark_db' THEN
        RAISE EXCEPTION
            'Benchmark post-initialization check blocked. Incorrect database: %',
            current_database();
    END IF;

    SELECT count(*) INTO v_package_count FROM public.packages;

    IF v_package_count < 3 THEN
        RAISE EXCEPTION
            'Benchmark initialization failed: expected at least three packages, found %.',
            v_package_count;
    END IF;

    IF EXISTS (SELECT 1 FROM public.bookings) THEN
        RAISE EXCEPTION
            'Benchmark initialization failed: bookings must be empty before generation.';
    END IF;
END;
$$;

\echo 'Benchmark initialization completed. Do not run run_all.sql in this database.'
