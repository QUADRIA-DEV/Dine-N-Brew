# Database upgrades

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
