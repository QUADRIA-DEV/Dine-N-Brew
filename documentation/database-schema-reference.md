# Dine-N-Brew database schema reference

This reference reflects `database/01_schema.sql` and is intended for QA ERD and schema-diagram work. Times are stored as PostgreSQL `TIMESTAMPTZ` unless noted.

| Table | Description | Primary key |
| --- | --- | --- |
| `admins` | Administrator accounts and login lockout state. | `admin_id` (`INTEGER` identity) |
| `packages` | Bookable service packages. | `id` (`INTEGER` identity) |
| `bookings` | Customer booking submissions, including soft-archive state. | `id` (`BIGINT` identity) |
| `feedback` | User-experience and party-package-experience feedback, including soft-archive state. | `feedback_id` (`BIGINT` identity) |
| `audit_logs` | Booking and feedback administrative audit events. | `audit_id` (`BIGINT` identity) |

## Columns

| Table | Columns (type) |
| --- | --- |
| `admins` | `admin_id INTEGER`, `username VARCHAR(50)`, `password_hash VARCHAR(255)`, `full_name VARCHAR(150)`, `is_active BOOLEAN`, `failed_attempts INTEGER`, `failure_window_until BIGINT`, `created_at TIMESTAMPTZ` |
| `packages` | `id INTEGER`, `name VARCHAR(160)`, `description TEXT`, `booking_purpose VARCHAR(160)`, `details_json JSONB`, `base_price NUMERIC(12,2)`, `is_active BOOLEAN`, `is_bookable BOOLEAN` |
| `bookings` | `id BIGINT`, `package_id INTEGER`, `full_name VARCHAR(160)`, `contact_number VARCHAR(20)`, `email VARCHAR(254)`, `booking_purpose VARCHAR(160)`, `preferred_date DATE`, `preferred_time TIME`, `event_end_time TIME`, `event_location VARCHAR(255)`, `guest_count INTEGER`, `special_requests TEXT`, `status VARCHAR(20)`, `submission_key VARCHAR(64)`, `request_hash VARCHAR(64)`, `created_at TIMESTAMPTZ`, `booking_reference VARCHAR(50)`, `record_source VARCHAR(10)`, `handled_by INTEGER`, `is_archived BOOLEAN`, `archived_at TIMESTAMPTZ`, `archived_by INTEGER`, `updated_at TIMESTAMPTZ` |
| `feedback` | `feedback_id BIGINT`, `customer_name VARCHAR(160)`, `customer_email VARCHAR(254)`, `feedback_type VARCHAR(32)`, `rating SMALLINT`, `message TEXT`, `booking_id BIGINT`, `package_id INTEGER`, `submitted_at TIMESTAMPTZ`, `is_archived BOOLEAN`, `archived_at TIMESTAMPTZ`, `archived_by INTEGER` |
| `audit_logs` | `audit_id BIGINT`, `booking_id BIGINT`, `feedback_id BIGINT`, `booking_reference VARCHAR(50)`, `admin_id INTEGER`, `actor_type VARCHAR(20)`, `action VARCHAR(20)`, `old_values JSONB`, `new_values JSONB`, `action_at TIMESTAMPTZ` |

All columns are `NOT NULL` where required by `01_schema.sql`; optional relationship columns are nullable. Notable unique values are `admins.username`, `packages.name`, and `bookings.submission_key` / `booking_reference`. The schema also enforces nonblank text, valid booking status/source, JSON object values, nonnegative price, feedback rating `1–5`, and a consistent feedback archive state. `feedback_type` is either `user_experience` or `party_package_experience`; only party package experience feedback may and must link to a package.

## Relationships and cardinalities

| Parent | Child | Relationship |
| --- | --- | --- |
| `packages.id` | `bookings.package_id` | One package to many bookings; booking requires one package. |
| `admins.admin_id` | `bookings.handled_by` | One admin to many handled bookings; optional on a booking. |
| `admins.admin_id` | `bookings.archived_by` | One admin to many archived bookings; optional until archived. |
| `bookings.id` | `feedback.booking_id` | One booking to many feedback records; optional on feedback. |
| `packages.id` | `feedback.package_id` | One package to many party package experience feedback records; required only for that category. |
| `admins.admin_id` | `feedback.archived_by` | One admin to many archived feedback records; optional until archived. |
| `bookings.id` | `audit_logs.booking_id` | One booking to many audit logs; optional for audit events. |
| `feedback.feedback_id` | `audit_logs.feedback_id` | One feedback record to many audit logs; optional for booking events. |
| `admins.admin_id` | `audit_logs.admin_id` | One admin to many audit logs; optional for customer/system actions. |

`bookings.archived_by`, `feedback.booking_id`, `feedback.archived_by`, and `audit_logs.feedback_id` use `ON DELETE SET NULL`, preserving historical records when their related row is removed. Deleting an eligible archived rejected booking sets existing audit-log `booking_id` values to null while preserving their booking reference and change metadata.

## Existing Docker database update (one time)

> This historical, manual migration note is superseded for current team
> databases. Use [`database/upgrades/20261214_compatibility_and_permissions.sql`](../database/upgrades/20261214_compatibility_and_permissions.sql)
> through `psql` as documented in [`database/upgrades/README.md`](../database/upgrades/README.md).
> The versioned script is idempotent, preserves all rows, and also reapplies
> procedures, triggers, ownership, and application-role grants. Keep the
> commands below only for diagnosing a database that predates this repository's
> supported upgrade path.

Do **not** run `01_schema.sql` against an existing database and do not reset the Docker volume. Back up first, then connect as the database owner (the same privileged role used to initialize Docker) and run the following in `psql` against `dine_n_brew`:

```sql
BEGIN;
ALTER TABLE public.bookings ADD COLUMN is_archived BOOLEAN NOT NULL DEFAULT FALSE;
ALTER TABLE public.bookings ADD COLUMN archived_at TIMESTAMPTZ;
ALTER TABLE public.bookings ADD COLUMN archived_by INTEGER;
ALTER TABLE public.bookings ADD CONSTRAINT fk_bookings_archived_by FOREIGN KEY (archived_by) REFERENCES public.admins(admin_id) ON DELETE SET NULL;
ALTER TABLE public.bookings ADD CONSTRAINT chk_bookings_archive_state CHECK ((is_archived = FALSE AND archived_at IS NULL AND archived_by IS NULL) OR (is_archived = TRUE AND archived_at IS NOT NULL AND archived_by IS NOT NULL));
COMMIT;
```

Then reapply `database/04_procedures.sql`, `database/05_triggers.sql`, and `database/06_roles_and_permissions.sql` from `psql`, and set the new routines' owner:

```psql
\i database/04_procedures.sql
\i database/05_triggers.sql
\i database/06_roles_and_permissions.sql
ALTER PROCEDURE public.sp_archive_booking(BIGINT, INTEGER) OWNER TO dnb_routine_owner;
ALTER PROCEDURE public.sp_restore_booking(BIGINT, INTEGER) OWNER TO dnb_routine_owner;
```

For the existing Windows PostgreSQL database currently used by XAMPP, the required read/update prerequisites are the same. Run them once as the database owner, in this order: create the `feedback` table and `audit_logs.feedback_id` from the feedback block below, add the booking archive columns above, then grant the admin read access required by the Audit Logs screen:

```sql
GRANT SELECT ON public.audit_logs TO dnb_admin;
```

The current XAMPP database does not yet contain `feedback`, the booking archive columns, or the feedback audit foreign key. Applying only the PHP files cannot make those schema-dependent pages queryable; the commands above preserve existing rows and do not reset the database.

```sql
BEGIN;
CREATE TABLE public.feedback (
    feedback_id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    customer_name VARCHAR(160) NOT NULL,
    customer_email VARCHAR(254),
    feedback_type VARCHAR(32) NOT NULL,
    rating SMALLINT NOT NULL,
    message TEXT NOT NULL,
    booking_id BIGINT,
    package_id INTEGER,
    submitted_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_archived BOOLEAN NOT NULL DEFAULT FALSE,
    archived_at TIMESTAMPTZ,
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
ALTER TABLE public.audit_logs ADD COLUMN feedback_id BIGINT;
ALTER TABLE public.audit_logs ADD CONSTRAINT fk_audit_logs_feedback FOREIGN KEY (feedback_id) REFERENCES public.feedback(feedback_id) ON DELETE SET NULL;
COMMIT;
```

If the earlier feedback table update was already applied, use this one-time additive update instead of the `CREATE TABLE` block above:

```sql
BEGIN;
ALTER TABLE public.feedback ADD COLUMN feedback_type VARCHAR(32);
ALTER TABLE public.feedback ADD COLUMN package_id INTEGER;
ALTER TABLE public.feedback ADD CONSTRAINT fk_feedback_package FOREIGN KEY (package_id) REFERENCES public.packages(id) ON DELETE RESTRICT;
-- Existing feedback must be categorized before these constraints can be enabled.
-- No fabricated category is assigned by this script.
ALTER TABLE public.feedback ADD CONSTRAINT chk_feedback_type CHECK (feedback_type IN ('user_experience', 'party_package_experience')) NOT VALID;
ALTER TABLE public.feedback ADD CONSTRAINT chk_feedback_package_type CHECK ((feedback_type = 'user_experience' AND package_id IS NULL) OR (feedback_type = 'party_package_experience' AND package_id IS NOT NULL)) NOT VALID;
COMMIT;
```

After legitimate existing rows have been categorized and party-package rows linked to packages, make the category required and validate the two constraints:

```sql
ALTER TABLE public.feedback ALTER COLUMN feedback_type SET NOT NULL;
ALTER TABLE public.feedback VALIDATE CONSTRAINT chk_feedback_type;
ALTER TABLE public.feedback VALIDATE CONSTRAINT chk_feedback_package_type;
```

Then, from the repository root in the same `psql` session, run:

```psql
\i database/04_procedures.sql
\i database/06_roles_and_permissions.sql
ALTER PROCEDURE public.sp_submit_feedback(VARCHAR, VARCHAR, VARCHAR, SMALLINT, TEXT, BIGINT, INTEGER, BIGINT) OWNER TO dnb_routine_owner;
ALTER PROCEDURE public.sp_archive_feedback(BIGINT, INTEGER) OWNER TO dnb_routine_owner;
GRANT SELECT, INSERT, UPDATE ON public.feedback TO dnb_routine_owner;
GRANT INSERT ON public.audit_logs TO dnb_routine_owner;
```

Those commands only add feedback objects and reapply stored procedures/permissions; they neither insert feedback nor alter existing bookings, packages, or administrators. `sp_submit_feedback` intentionally remains ungranted to `dnb_public`.
