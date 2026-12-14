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

-- The two login roles inherit all application permissions from their group
-- roles. Keeping this here makes the permissions file the single source of
-- truth for fresh initialization and in-place upgrades.
ALTER ROLE dnb_app INHERIT;
ALTER ROLE dnb_admin_app INHERIT;
GRANT dnb_public TO dnb_app WITH INHERIT TRUE;
GRANT dnb_admin TO dnb_admin_app WITH INHERIT TRUE;


REVOKE CONNECT, TEMPORARY
ON DATABASE dine_n_brew
FROM PUBLIC;

GRANT CONNECT
ON DATABASE dine_n_brew
TO dnb_public, dnb_admin;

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

-- Login roles receive access only through their corresponding group role.
-- This also removes stale direct grants from earlier Docker initializations.
REVOKE ALL PRIVILEGES ON ALL TABLES IN SCHEMA public
FROM dnb_app, dnb_admin_app;


REVOKE INSERT, UPDATE, DELETE, TRUNCATE
ON admins, packages, bookings, audit_logs, feedback
FROM dnb_public, dnb_admin;


REVOKE ALL PRIVILEGES
ON ALL SEQUENCES IN SCHEMA public
FROM PUBLIC;

REVOKE ALL PRIVILEGES
ON ALL SEQUENCES IN SCHEMA public
FROM dnb_public, dnb_admin;

REVOKE ALL PRIVILEGES ON ALL SEQUENCES IN SCHEMA public
FROM dnb_app, dnb_admin_app;


REVOKE EXECUTE
ON ALL ROUTINES IN SCHEMA public
FROM PUBLIC;

REVOKE EXECUTE
ON ALL ROUTINES IN SCHEMA public
FROM dnb_public, dnb_admin;

REVOKE EXECUTE ON ALL ROUTINES IN SCHEMA public
FROM dnb_app, dnb_admin_app;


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

-- Public PHP pages intentionally query packages directly (offers.php and the
-- booking form), so the grant belongs here rather than only in Docker init.
GRANT SELECT (
    id, name, description, booking_purpose, details_json,
    is_active, is_bookable
) ON public.packages TO dnb_public;


GRANT SELECT ON public.packages, public.bookings, public.feedback
TO dnb_admin;

\ir package_management_grants.sql

-- auth.php reads these fields and changes only its lockout counters.
GRANT SELECT (
    admin_id, username, password_hash,
    is_active, failed_attempts, failure_window_until
) ON public.admins TO dnb_admin;

GRANT UPDATE (
    failed_attempts, failure_window_until
) ON public.admins TO dnb_admin;


REVOKE ALL PRIVILEGES ON public.audit_logs FROM dnb_public, dnb_admin;
GRANT SELECT ON public.audit_logs TO dnb_admin;

-- SECURITY DEFINER procedures run as this non-login role.  Archive-feedback
-- and the booking audit trigger require these write privileges.
GRANT INSERT, UPDATE ON public.feedback TO dnb_routine_owner;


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

-- The base procedure is never exposed to public pages. The invitation wrapper
-- below resolves booking identity server-side before it calls this procedure.
REVOKE EXECUTE
ON PROCEDURE public.sp_submit_feedback(VARCHAR, VARCHAR, VARCHAR, SMALLINT, TEXT, BIGINT, INTEGER, BIGINT)
FROM dnb_public, dnb_admin;

GRANT EXECUTE ON FUNCTION public.fn_check_feedback_invitation(VARCHAR, VARCHAR)
TO dnb_public;

GRANT EXECUTE ON PROCEDURE public.sp_submit_feedback_from_invitation(
    VARCHAR, VARCHAR, SMALLINT, TEXT, BIGINT
) TO dnb_public;

-- Keep procedure ownership consistent on both fresh and already-initialized
-- Docker volumes. The script must be run as postgres or another superuser.
DO $$
DECLARE
    routine RECORD;
BEGIN
    FOR routine IN
        SELECT p.oid::regprocedure AS signature
        FROM pg_proc AS p
        JOIN pg_namespace AS n ON n.oid = p.pronamespace
        WHERE n.nspname = 'public'
          AND p.prokind = 'p'
          AND p.proname IN (
              'sp_create_booking', 'sp_update_booking_status',
              'sp_update_booking', 'sp_archive_booking',
              'sp_restore_booking', 'sp_delete_booking',
              'sp_submit_feedback', 'sp_submit_feedback_from_invitation',
              'sp_archive_feedback'
          )
    LOOP
        EXECUTE format(
            'ALTER PROCEDURE %s OWNER TO dnb_routine_owner',
            routine.signature
        );
    END LOOP;
END;
$$;

ALTER FUNCTION public.fn_check_feedback_invitation(VARCHAR, VARCHAR)
OWNER TO dnb_routine_owner;
COMMIT;
