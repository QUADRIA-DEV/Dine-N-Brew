\set ON_ERROR_STOP on

-- Safe to rerun as postgres (or another superuser). This upgrade changes no
-- booking rows. Historical invalid emails remain untouched; the refreshed
-- procedure and trigger require valid email for every future actual booking
-- and any later email correction.
DO $$
DECLARE
    v_invalid_actual_count BIGINT;
BEGIN
    SELECT COUNT(*) INTO v_invalid_actual_count
    FROM public.bookings
    WHERE record_source = 'actual'
      AND (
          email IS NULL
          OR LENGTH(BTRIM(email)) = 0
          OR BTRIM(email) !~ '^[^@[:space:]]+@[^@[:space:]]+\.[^@[:space:]]+$'
      );

    RAISE NOTICE 'Historical actual bookings with missing or invalid email: % (left unchanged).', v_invalid_actual_count;
END;
$$;

-- Reapply the canonical definitions. The trigger deliberately validates email
-- on INSERT and email changes, preserving status/audit operations on historical
-- records that predate this requirement. Ownership and grants are restored.
\ir ../04_procedures.sql
\ir ../05_triggers.sql
\ir ../06_roles_and_permissions.sql
