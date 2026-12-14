# Database upgrades

## Pending feedback compatibility review

Read-only inspection on December 14, 2026 confirmed that the application database
has `sp_submit_feedback`, owned by the non-login `dnb_routine_owner`, with public
application execution denied. Both invitation routines below are missing. The
feedback comment constraint still requires 1–3000 characters, while the UI and
current PHP allow an empty comment. Feedback deployment is therefore blocked.
No database changes were performed during the correction work.

Before separately approving deployment, review these exact contracts:

| Routine | Required contract |
| --- | --- |
| `public.fn_check_feedback_invitation(VARCHAR, VARCHAR)` | Function returning exactly one row: `eligible BOOLEAN`, `booking_status VARCHAR`, `submitted BOOLEAN`, `result_code VARCHAR`. |
| `public.sp_submit_feedback_from_invitation(VARCHAR, VARCHAR, SMALLINT, TEXT, BIGINT)` | Procedure with four input arguments and an `INOUT` feedback ID. |
| `public.sp_submit_feedback(VARCHAR, VARCHAR, VARCHAR, SMALLINT, TEXT, BIGINT, INTEGER, BIGINT)` | Existing underlying procedure; keep direct public execution denied. |

Both invitation routines must be `SECURITY DEFINER`, owned by
`dnb_routine_owner`, use `search_path = public, pg_temp`, and grant execution to
`dnb_public` inherited by `dnb_app`. The owner needs schema usage, booking/feedback
reads, feedback insertion, and relevant sequence privileges. Use the existing
ownership/grant definitions in `06_roles_and_permissions.sql`; do not grant
public direct table writes or unrestricted feedback submission.

Dependencies already present in the inspected database include booking tokens,
record source and archive state; customer/package/status fields; feedback type,
rating, message and booking/package references; and feedback archive/audit
columns. Confirm their types, constraints, routine bodies and grants again at
deployment time using catalog reads under `BEGIN READ ONLY`.

The repository routine definitions also require review before deployment:

- In `fn_check_feedback_invitation`, the `already_submitted` and
  `event_not_completed` branches append a rejection row and then append an
  eligible row. Each rejection branch must terminate so the function returns
  exactly one result. PHP currently fetches only the first row; do not depend
  on that to mask the function contract defect.
- Both invitation routines must explicitly reject a null feedback type.
- Reconcile the deployed non-empty comment constraint with the approved
  optional-comment behavior, preserving existing feedback.
- Retain the underlying procedure's advisory lock and duplicate-feedback check.

The broad upgrade below recreates multiple routines/triggers and changes schema
and permissions. Do not execute it as a routine compatibility check. Prepare a
reviewed deployment transaction and backup/rollback plan, then obtain separate
approval for all database changes. A web image rebuild does not repair this drift.

After separately approved deployment, use catalog reads to verify signatures,
owners, grants and comment constraints. Exercise invitation eligibility,
completion/archive handling, invalid tokens, ratings, empty comments and
concurrent duplicate submission only in a separately authorized isolated test
database. `verify_application_roles.sql` performs writes despite its rollback;
it can advance identity sequences and must not be run against the existing
application database under a no-write restriction.

## Existing deployment procedure — separate approval required

PostgreSQL runs `docker-entrypoint-initdb.d` only for an empty data directory.
Pulling newer code or rebuilding the web image does not update `postgres_data`.

Run the compatibility upgrade first, then the confirmed-date index upgrade,
then the automatic-rejection upgrade, from the repository root as `postgres`
(or another PostgreSQL superuser). Scripts are additive and idempotent: they do not
drop tables, truncate records, seed replacement data, or delete Docker volumes.

Back up normally, then apply the current upgrade:

```powershell
docker compose --env-file .env.docker exec -T db psql -U postgres -d dine_n_brew -f /database/upgrades/20261214_compatibility_and_permissions.sql
```

The mounted `/database` directory is read-only; this updates only the existing
database. Do not run `01_schema.sql` against an existing database or use
`docker compose down -v` as an upgrade method.

The upgrade requires existing `dnb_app` and `dnb_admin_app` login roles. Fresh
Docker initialization creates them from `DB_PASSWORD` and `DB_ADMIN_PASSWORD`.

To enforce the confirmed-booking date rule introduced after the compatibility
upgrade, first review any reported historical conflicts, then run:

```powershell
docker compose --env-file .env.docker exec -T db psql -U postgres -d dine_n_brew -f /database/upgrades/20261214_prevent_confirmed_booking_date_conflicts.sql
```

This focused upgrade creates a partial unique index for one active, actual
`Confirmed` booking per event date. It allows multiple `Pending` requests and
refuses to modify records if existing Confirmed bookings conflict.

After that index upgrade, apply the automatic-rejection routine update:

```powershell
docker compose --env-file .env.docker exec -T db psql -U postgres -d dine_n_brew -f /database/upgrades/20261214_auto_reject_pending_date_conflicts.sql
```

It changes no existing rows. On each future successful `Pending` to
`Confirmed` transition, the routine atomically changes the other active,
actual Pending bookings for that same event date to `Rejected` and preserves
their normal audit-trigger entries.

To require an email address for all future actual booking submissions while
preserving historical records, run:

```powershell
docker compose --env-file .env.docker exec -T db psql -U postgres -d dine_n_brew -f /database/upgrades/20261214_require_booking_email.sql
```

The upgrade prints the count of existing actual bookings with missing or
invalid email and leaves them unchanged. It enforces valid email through the
booking procedure and trigger for future submissions and later email edits.

After a successful upgrade, verify the public and admin application roles
without preserving any test booking:

```powershell
docker compose --env-file .env.docker exec -T db psql -U postgres -d dine_n_brew -f /database/upgrades/verify_application_roles.sql
```

The verification creates a booking and Website Experience Feedback only inside
a rolled-back transaction. It leaves no booking, feedback, or audit record.

## Administrator date availability (Issue #27)

Apply after the existing roles and compatibility upgrades:

```sh
docker compose --env-file .env.docker exec -T db psql -U postgres -d dine_n_brew -f /database/upgrades/20261215_booking_availability.sql
```

The rerunnable upgrade loads `database/availability.sql`. It creates
`booking_unavailable_dates` (one row per date, optional reason/description,
creation timestamp, administrator foreign key) and a date/source-only public
view combining closures with active actual Confirmed bookings. Public database
roles cannot read closure reasons or write restrictions. Fresh Docker database
initialization also loads this file after application roles are created.

A booking trigger rejects new actual requests, event-date changes, restorations,
and new confirmations on blocked dates. It preserves existing bookings,
unchanged historical schedules, status cancellations/rejections, and submission
key retries. Closure writes and booking checks share the existing per-date
advisory transaction lock used by confirmation decisions. The Confirmed-date
unique index remains unchanged. Applying the migration adds no closures and
changes no existing bookings. Removing a closure never removes a booking,
recurring holiday, or past-date restriction.

Deploy the migration before the PHP/JavaScript changes. Availability APIs fail
with a retryable error if the database is not upgraded; the public calendar does
not advertise dates as available when its request fails.
