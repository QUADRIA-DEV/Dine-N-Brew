# PostgreSQL backup and restore

## Public submission backups

The public, sanitized PostgreSQL 17 backups are tracked with Git LFS:

- [Dine-N-Brew_DBA_Final_Database.dump](../database/Dine-N-Brew_DBA_Final_Database.dump): custom format; SHA-256 `75BDF8AE4E4B7F0A2EB4F1C16B0257D6144F058FBFC207719476DAF1C2D61C7F`.
- [Dine-N-Brew_DBA_Final_Database.sql](../database/Dine-N-Brew_DBA_Final_Database.sql): complete plain SQL export created with `pg_dump --format=plain --create --no-owner`; SHA-256 `DDE70026AC7CDDF498A0487D3C7672A2EC24AF7A8E4FB99DE4855029BF13853F`.
- Restored data: 1,000,012 bookings (12 sanitized actual records and 1,000,000 generated records) and 1,000,025 sanitized audit logs.
- The original archive remains outside the repository and was not modified.

The public archive replaces administrator names, usernames, password hashes, customer names, emails, contact numbers, locations, requests, booking tokens, feedback, closure descriptions, and audit JSON/reference values with deterministic synthetic values. Application administrator rows are inactive, have the placeholder password hash `!`, and cannot be used until new credentials are configured.

## Restore requirements

Restore only into an isolated PostgreSQL 17 server or empty database. PostgreSQL roles are cluster-level and are not stored in a custom database archive. Create the documented Dine N' Brew roles before restoring, then configure new application login passwords from a secret store.

```powershell
git lfs pull
docker run --rm -v "${PWD}:/project:ro" postgres:17.12 pg_restore -l /project/database/Dine-N-Brew_DBA_Final_Database.dump
docker run --rm -v "${PWD}:/project:ro" postgres:17.12 psql -X -U postgres -d postgres -v ON_ERROR_STOP=1 -f /project/database/Dine-N-Brew_DBA_Final_Database.sql
```

The plain SQL export uses `CREATE DATABASE`; run it against `postgres` on an isolated server. For either format, create the documented cluster-level roles first, restore with a PostgreSQL superuser or object-creation role, and verify the expected counts, indexes, routines, triggers, views, constraints, and ACLs. Do not restore over an existing application database.

## High availability boundary

This logical backup contains database objects and data, not a physical replication topology, volumes, WAL history, or failover state. The repository's HA configuration and runbooks remain separate and are documented as configured, not newly live-verified.
