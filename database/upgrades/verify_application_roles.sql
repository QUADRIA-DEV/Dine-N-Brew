\set ON_ERROR_STOP on

-- Run as postgres (or another superuser) after the upgrade. Every write below is
-- rolled back. SET SESSION AUTHORIZATION exercises the real login roles,
-- including their inherited group permissions.

BEGIN;
SET SESSION AUTHORIZATION dnb_app;

-- Public package retrieval and booking-form package loading.
SELECT id AS package_id
FROM public.packages
WHERE is_active = TRUE AND is_bookable = TRUE
ORDER BY id
LIMIT 1 \gset
SELECT id, name, description, booking_purpose
FROM public.packages
WHERE is_active = TRUE AND is_bookable = TRUE;
SELECT pg_has_role('dnb_app', 'dnb_public', 'member') AS public_membership,
       has_column_privilege(current_user, 'public.packages', 'id', 'SELECT') AS can_read_packages;

-- Booking submission: creates a valid row and its audit record, then rolls it
-- back so verification never changes production data.
CALL public.sp_create_booking(
    :package_id, 'Role verification', '+639000000000', 'role-verification@example.test',
    'Permission verification', CURRENT_DATE + 30, TIME '10:00', NULL, NULL,
    1, 'Transaction will be rolled back.', repeat('a', 64), repeat('b', 64), NULL
);
-- Website Experience Feedback accepts an empty optional comment and resolves
-- the booking solely from the invitation token.
CALL public.sp_submit_feedback_from_invitation(
    repeat('a', 64)::VARCHAR,
    'user_experience'::VARCHAR,
    5::SMALLINT,
    ''::TEXT,
    NULL::BIGINT
);
ROLLBACK;
RESET SESSION AUTHORIZATION;

BEGIN;
SET SESSION AUTHORIZATION dnb_admin_app;

-- Admin login: auth.php's exact read/update shape (no row is changed).
SELECT admin_id, username, password_hash, failed_attempts, failure_window_until
FROM public.admins WHERE FALSE;
UPDATE public.admins SET failed_attempts = failed_attempts WHERE FALSE;
SELECT pg_has_role('dnb_admin_app', 'dnb_admin', 'member') AS admin_membership,
       has_column_privilege(current_user, 'public.admins', 'admin_id', 'SELECT')
           AND has_column_privilege(current_user, 'public.admins', 'username', 'SELECT')
           AND has_column_privilege(current_user, 'public.admins', 'password_hash', 'SELECT')
           AND has_column_privilege(current_user, 'public.admins', 'is_active', 'SELECT')
           AND has_column_privilege(current_user, 'public.admins', 'failed_attempts', 'SELECT')
           AND has_column_privilege(current_user, 'public.admins', 'failure_window_until', 'SELECT')
           AS admin_can_read_credentials,
       has_column_privilege(current_user, 'public.admins', 'failed_attempts', 'UPDATE') AS admin_can_update_failures,
       has_column_privilege(current_user, 'public.admins', 'failure_window_until', 'UPDATE') AS admin_can_reset_lockout;

-- Booking Management, Feedback Management, and Audit Logs read paths.
SELECT b.id, b.status, p.name
FROM public.bookings AS b JOIN public.packages AS p ON p.id = b.package_id
WHERE FALSE;
SELECT f.feedback_id, f.customer_name, p.name
FROM public.feedback AS f LEFT JOIN public.packages AS p ON p.id = f.package_id
WHERE FALSE;
SELECT audit_id, booking_reference, action_at
FROM public.audit_logs WHERE FALSE;

-- Procedure permissions used by Booking and Feedback Management.
SELECT has_function_privilege(current_user,
    'public.sp_update_booking_status(bigint,character varying,integer)'::regprocedure, 'EXECUTE') AS can_update_status,
       has_function_privilege(current_user,
    'public.sp_update_booking(bigint,integer,character varying,character varying,character varying,integer,character varying,date,time without time zone,time without time zone,character varying,integer,text)'::regprocedure, 'EXECUTE') AS can_edit_booking,
       has_function_privilege(current_user,
    'public.sp_archive_feedback(bigint,integer)'::regprocedure, 'EXECUTE') AS can_archive_feedback;
ROLLBACK;
RESET SESSION AUTHORIZATION;
