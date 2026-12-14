\set ON_ERROR_STOP on

-- Safe to rerun. Run with psql as postgres (or another superuser), against an
-- existing dine_n_brew database. It never drops, truncates, or seeds data.
BEGIN;

DO $$
DECLARE
    missing_roles TEXT[];
BEGIN
    SELECT array_agg(required_role) INTO missing_roles
    FROM unnest(ARRAY['dnb_app', 'dnb_admin_app']) AS required_role
    WHERE NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = required_role);
    IF missing_roles IS NOT NULL THEN
        RAISE EXCEPTION 'Missing login role(s): %. Create them with their deployment passwords before running this upgrade.', array_to_string(missing_roles, ', ');
    END IF;
END;
$$;

-- Defaults preserve existing rows. NOT VALID constraints protect new rows
-- without rejecting historical data during an in-place upgrade.
ALTER TABLE public.bookings
    ADD COLUMN IF NOT EXISTS event_end_time TIME,
    ADD COLUMN IF NOT EXISTS event_location VARCHAR(255),
    ADD COLUMN IF NOT EXISTS is_archived BOOLEAN NOT NULL DEFAULT FALSE,
    ADD COLUMN IF NOT EXISTS archived_at TIMESTAMPTZ,
    ADD COLUMN IF NOT EXISTS archived_by INTEGER,
    ADD COLUMN IF NOT EXISTS updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP;

DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'fk_bookings_archived_by') THEN
        ALTER TABLE public.bookings ADD CONSTRAINT fk_bookings_archived_by
            FOREIGN KEY (archived_by) REFERENCES public.admins(admin_id) ON DELETE SET NULL NOT VALID;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'chk_bookings_archive_state') THEN
        ALTER TABLE public.bookings ADD CONSTRAINT chk_bookings_archive_state CHECK (
            (is_archived = FALSE AND archived_at IS NULL AND archived_by IS NULL)
            OR (is_archived = TRUE AND archived_at IS NOT NULL AND archived_by IS NOT NULL)
        ) NOT VALID;
    END IF;
END;
$$;

CREATE TABLE IF NOT EXISTS public.feedback (
    feedback_id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    customer_name VARCHAR(160) NOT NULL,
    customer_email VARCHAR(254), feedback_type VARCHAR(32) NOT NULL,
    rating SMALLINT NOT NULL, message TEXT NOT NULL, booking_id BIGINT,
    package_id INTEGER, submitted_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_archived BOOLEAN NOT NULL DEFAULT FALSE, archived_at TIMESTAMPTZ,
    archived_by INTEGER,
    CONSTRAINT fk_feedback_booking FOREIGN KEY (booking_id) REFERENCES public.bookings(id) ON DELETE SET NULL,
    CONSTRAINT fk_feedback_package FOREIGN KEY (package_id) REFERENCES public.packages(id) ON DELETE RESTRICT,
    CONSTRAINT fk_feedback_archived_by FOREIGN KEY (archived_by) REFERENCES public.admins(admin_id) ON DELETE SET NULL,
    CONSTRAINT chk_feedback_customer_name CHECK (LENGTH(BTRIM(customer_name)) BETWEEN 2 AND 160),
    CONSTRAINT chk_feedback_customer_email CHECK (customer_email IS NULL OR LENGTH(BTRIM(customer_email)) BETWEEN 3 AND 254),
    CONSTRAINT chk_feedback_type CHECK (feedback_type IN ('user_experience', 'party_package_experience')),
    CONSTRAINT chk_feedback_package_type CHECK ((feedback_type = 'user_experience' AND package_id IS NULL) OR (feedback_type = 'party_package_experience' AND package_id IS NOT NULL)),
    CONSTRAINT chk_feedback_rating CHECK (rating BETWEEN 1 AND 5),
    CONSTRAINT chk_feedback_message CHECK (LENGTH(BTRIM(message)) BETWEEN 1 AND 3000),
    CONSTRAINT chk_feedback_archive_state CHECK ((is_archived = FALSE AND archived_at IS NULL AND archived_by IS NULL) OR (is_archived = TRUE AND archived_at IS NOT NULL AND archived_by IS NOT NULL))
);

-- A few pre-feedback-management databases already have a simpler feedback
-- table. Add the columns used by the current PHP pages without assigning a
-- fabricated category or package to historical feedback.
ALTER TABLE public.feedback
    ADD COLUMN IF NOT EXISTS feedback_type VARCHAR(32),
    ADD COLUMN IF NOT EXISTS package_id INTEGER,
    ADD COLUMN IF NOT EXISTS is_archived BOOLEAN NOT NULL DEFAULT FALSE,
    ADD COLUMN IF NOT EXISTS archived_at TIMESTAMPTZ,
    ADD COLUMN IF NOT EXISTS archived_by INTEGER;

-- The feedback UI makes its comment optional. Keep the column non-null while
-- allowing the empty string submitted by the validated endpoint.
ALTER TABLE public.feedback DROP CONSTRAINT IF EXISTS chk_feedback_message;
ALTER TABLE public.feedback ADD CONSTRAINT chk_feedback_message
    CHECK (LENGTH(BTRIM(message)) BETWEEN 0 AND 3000) NOT VALID;

ALTER TABLE public.audit_logs ADD COLUMN IF NOT EXISTS feedback_id BIGINT;
DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'fk_audit_logs_feedback') THEN
        ALTER TABLE public.audit_logs ADD CONSTRAINT fk_audit_logs_feedback
            FOREIGN KEY (feedback_id) REFERENCES public.feedback(feedback_id) ON DELETE SET NULL NOT VALID;
    END IF;
END;
$$;
COMMIT;

-- Recreate routines and triggers after additive schema work, then apply the
-- single source of truth for ownership and grants.
\ir ../03_functions.sql
\ir ../04_procedures.sql
\ir ../05_triggers.sql
\ir ../06_roles_and_permissions.sql
