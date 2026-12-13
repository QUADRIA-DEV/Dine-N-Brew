BEGIN;

DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM pg_roles
        WHERE rolname = 'dnb_public'
    ) THEN
        CREATE ROLE dnb_public NOLOGIN;
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM pg_roles
        WHERE rolname = 'dnb_admin'
    ) THEN
        CREATE ROLE dnb_admin NOLOGIN;
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM pg_roles
        WHERE rolname = 'dnb_owner'
    ) THEN
        CREATE ROLE dnb_owner NOLOGIN;
    END IF;

    IF NOT EXISTS (
    SELECT 1
    FROM pg_roles
    WHERE rolname = 'dnb_routine_owner'
) THEN
    CREATE ROLE dnb_routine_owner NOLOGIN;
END IF;

END;
$$;


REVOKE CONNECT, TEMPORARY
ON DATABASE dine_n_brew
FROM PUBLIC;

GRANT CONNECT
ON DATABASE dine_n_brew
TO dnb_public, dnb_admin;

GRANT CONNECT
ON DATABASE dine_n_brew
TO dnb_app;

GRANT USAGE
ON SCHEMA public
TO dnb_app;


REVOKE CREATE
ON SCHEMA public
FROM PUBLIC;


GRANT USAGE
ON SCHEMA public
TO dnb_public, dnb_admin;

GRANT USAGE ON SCHEMA public TO dnb_routine_owner;

GRANT SELECT ON public.admins, public.packages, public.feedback
TO dnb_routine_owner;

GRANT SELECT, INSERT, UPDATE, DELETE
ON public.bookings
TO dnb_routine_owner;

GRANT INSERT ON public.audit_logs
TO dnb_routine_owner;

GRANT USAGE, SELECT
ON ALL SEQUENCES IN SCHEMA public
TO dnb_routine_owner;


REVOKE ALL PRIVILEGES
ON ALL TABLES IN SCHEMA public
FROM PUBLIC;

REVOKE ALL PRIVILEGES
ON ALL TABLES IN SCHEMA public
FROM dnb_public, dnb_admin;


REVOKE INSERT, UPDATE, DELETE, TRUNCATE
ON admins, packages, bookings, audit_logs, feedback
FROM dnb_public, dnb_admin;


REVOKE ALL PRIVILEGES
ON ALL SEQUENCES IN SCHEMA public
FROM PUBLIC;

REVOKE ALL PRIVILEGES
ON ALL SEQUENCES IN SCHEMA public
FROM dnb_public, dnb_admin;


REVOKE EXECUTE
ON ALL ROUTINES IN SCHEMA public
FROM PUBLIC;

REVOKE EXECUTE
ON ALL ROUTINES IN SCHEMA public
FROM dnb_public, dnb_admin;


CREATE OR REPLACE VIEW public.v_public_packages
WITH (security_barrier = TRUE)
AS
SELECT
    p.id AS package_id,
    p.name AS package_name,
    p.description AS package_description,
    p.booking_purpose,
    p.details_json AS package_details,
    p.base_price AS package_price
FROM public.packages AS p
WHERE p.is_active = TRUE;

GRANT SELECT
ON public.v_public_packages
TO dnb_public;


GRANT SELECT
ON public.packages, public.bookings, public.feedback
TO dnb_admin;


GRANT EXECUTE
ON FUNCTION public.fn_get_available_packages()
TO dnb_admin;

GRANT EXECUTE
ON FUNCTION public.fn_get_bookings_by_status(VARCHAR)
TO dnb_admin;

GRANT EXECUTE
ON FUNCTION public.fn_get_booking_summary()
TO dnb_admin;

GRANT EXECUTE
ON FUNCTION public.fn_get_bookings_by_date_range(
    DATE,
    DATE
)
TO dnb_admin;


REVOKE SELECT
ON public.admins
FROM dnb_public, dnb_admin;


REVOKE ALL PRIVILEGES ON public.audit_logs FROM dnb_public, dnb_admin;
GRANT SELECT ON public.audit_logs TO dnb_admin;


ALTER DEFAULT PRIVILEGES
REVOKE EXECUTE ON ROUTINES
FROM PUBLIC;


ALTER DEFAULT PRIVILEGES
REVOKE ALL ON TABLES
FROM PUBLIC;
GRANT EXECUTE
ON PROCEDURE public.sp_create_booking(
    INTEGER,
    VARCHAR,
    VARCHAR,
    VARCHAR,
    VARCHAR,
    DATE,
    TIME,
    TIME,
    VARCHAR,
    INTEGER,
    TEXT,
    VARCHAR,
    VARCHAR,
    BIGINT
)
TO dnb_public;

GRANT EXECUTE
ON PROCEDURE public.sp_update_booking_status(
    BIGINT,
    VARCHAR,
    INTEGER
)
TO dnb_admin;

GRANT EXECUTE
ON PROCEDURE public.sp_update_booking(
    BIGINT,
    INTEGER,
    VARCHAR,
    VARCHAR,
    VARCHAR,
    INTEGER,
    VARCHAR,
    DATE,
    TIME,
    TIME,
    VARCHAR,
    INTEGER,
    TEXT
)
TO dnb_admin;

GRANT EXECUTE ON PROCEDURE public.sp_archive_booking(BIGINT, INTEGER) TO dnb_admin;
GRANT EXECUTE ON PROCEDURE public.sp_restore_booking(BIGINT, INTEGER) TO dnb_admin;

GRANT EXECUTE
ON PROCEDURE public.sp_delete_booking(
    BIGINT,
    INTEGER
)
TO dnb_admin;

GRANT EXECUTE
ON PROCEDURE public.sp_archive_feedback(BIGINT, INTEGER)
TO dnb_admin;

-- sp_submit_feedback is deliberately not granted to dnb_public until a public
-- feedback interface has its own authentication and abuse controls.
REVOKE EXECUTE
ON PROCEDURE public.sp_submit_feedback(VARCHAR, VARCHAR, VARCHAR, SMALLINT, TEXT, BIGINT, INTEGER, BIGINT)
FROM dnb_public, dnb_admin;
COMMIT;
