# Database upgrades

PostgreSQL runs `docker-entrypoint-initdb.d` only for an empty data directory.
Pulling newer code or rebuilding the web image does not update `postgres_data`.

Run each upgrade once, in filename order, from the repository root as
`postgres` (or another PostgreSQL superuser). Scripts are additive and idempotent: they do not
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

After a successful upgrade, verify the public and admin application roles
without preserving any test booking:

```powershell
docker compose --env-file .env.docker exec -T db psql -U postgres -d dine_n_brew -f /database/upgrades/verify_application_roles.sql
```

The verification creates a booking and Website Experience Feedback only inside
a rolled-back transaction. It leaves no booking, feedback, or audit record.
