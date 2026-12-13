
\set ON_ERROR_STOP on

\getenv app_password DB_PASSWORD
\getenv admin_db_password DB_ADMIN_PASSWORD
\getenv admin_username ADMIN_SEED_USERNAME
\getenv admin_password ADMIN_SEED_PASSWORD


SELECT format(
    'CREATE ROLE dnb_app LOGIN PASSWORD %L',
    :'app_password'
) \gexec

SELECT format(
    'CREATE ROLE dnb_admin_app LOGIN PASSWORD %L',
    :'admin_db_password'
) \gexec


\ir /database/run_core.sql

\ir /database/06_roles_and_permissions.sql

GRANT dnb_public TO dnb_app WITH INHERIT TRUE;
GRANT dnb_admin TO dnb_admin_app WITH INHERIT TRUE;

GRANT SELECT (
    admin_id, username, password_hash,
    is_active, failed_attempts, failure_window_until
) ON public.admins TO dnb_admin;

GRANT UPDATE (
    failed_attempts, failure_window_until
) ON public.admins TO dnb_admin;

GRANT SELECT ON public.packages TO dnb_public;

DO $$
DECLARE
    routine RECORD;
BEGIN
    FOR routine IN
        SELECT p.oid::regprocedure AS signature
        FROM pg_proc p
        JOIN pg_namespace n ON n.oid = p.pronamespace
        WHERE n.nspname = 'public'
          AND p.prokind = 'p'
          AND p.proname IN (
              'sp_create_booking',
              'sp_update_booking',
              'sp_update_booking_status',
              'sp_delete_booking',
              'sp_archive_booking',
              'sp_restore_booking',
              'sp_submit_feedback',
              'sp_archive_feedback'
          )
    LOOP
        EXECUTE format(
            'ALTER PROCEDURE %s OWNER TO dnb_routine_owner',
            routine.signature
        );
    END LOOP;
END $$;

GRANT SELECT ON public.admins, public.packages, public.feedback
TO dnb_routine_owner;

GRANT SELECT, INSERT, UPDATE, DELETE
ON public.bookings TO dnb_routine_owner;

GRANT INSERT ON public.audit_logs TO dnb_routine_owner;

GRANT INSERT, UPDATE ON public.feedback TO dnb_routine_owner;

GRANT USAGE ON ALL SEQUENCES IN SCHEMA public
TO dnb_routine_owner;

CREATE EXTENSION IF NOT EXISTS pgcrypto;

INSERT INTO public.admins (
    username, password_hash, full_name
)
VALUES (
    :'admin_username',
    crypt(:'admin_password', gen_salt('bf', 12)),
    'Development Administrator'
);

\echo 'Dine-N-Brew database initialization completed.'
