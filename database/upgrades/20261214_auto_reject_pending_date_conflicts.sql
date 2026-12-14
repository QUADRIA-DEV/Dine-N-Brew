\set ON_ERROR_STOP on

-- Safe to rerun as postgres (or another superuser). This upgrade changes no
-- existing booking rows when it is applied. The procedure applies automatic
-- rejections only during future Pending-to-Confirmed transitions.
DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM pg_class AS c
        JOIN pg_namespace AS n ON n.oid = c.relnamespace
        WHERE n.nspname = 'public'
          AND c.relname = 'uq_bookings_active_confirmed_date'
          AND c.relkind = 'i'
    ) THEN
        RAISE EXCEPTION
            'Missing uq_bookings_active_confirmed_date. Apply 20261214_prevent_confirmed_booking_date_conflicts.sql first.';
    END IF;
END;
$$;

-- Reapply the canonical routine and permission definitions so the procedure
-- remains owned by dnb_routine_owner and retains its intended role grants.
\ir ../04_procedures.sql
\ir ../06_roles_and_permissions.sql
