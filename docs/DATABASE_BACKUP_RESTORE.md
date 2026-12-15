# PostgreSQL backup and restore

## Public submission archive

The public, sanitized PostgreSQL 17 custom archive is [Dine-N-Brew_DBA_Final_Database.dump](../database/Dine-N-Brew_DBA_Final_Database.dump). It is tracked with Git LFS and is the only database archive in this repository.

- SHA-256: `75BDF8AE4E4B7F0A2EB4F1C16B0257D6144F058FBFC207719476DAF1C2D61C7F`
- Restored data: 1,000,012 bookings (12 sanitized actual records and 1,000,000 generated records) and 1,000,025 sanitized audit logs.
- The original archive remains outside the repository and was not modified.

The public archive replaces administrator names, usernames, password hashes, customer names, emails, contact numbers, locations, requests, booking tokens, feedback, closure descriptions, and audit JSON/reference values with deterministic synthetic values. Application administrator rows are inactive, have the placeholder password hash `!`, and cannot be used until new credentials are configured.

## Restore requirements

Restore only into an isolated PostgreSQL 17 server or empty database. PostgreSQL roles are cluster-level and are not stored in a custom database archive. Create the documented Dine N' Brew roles before restoring, then configure new application login passwords from a secret store.

```powershell
git lfs pull
docker run --rm -v "${PWD}:/project:ro" postgres:17.12 pg_restore -l /project/database/Dine-N-Brew_DBA_Final_Database.dump
```

For a restore test, create an empty database, restore the archive using a PostgreSQL superuser or object-creation role, and verify the expected counts, indexes, routines, triggers, views, constraints, and ACLs. Do not restore over an existing application database.

## High availability boundary

This logical backup contains database objects and data, not a physical replication topology, volumes, WAL history, or failover state. The repository's HA configuration and runbooks remain separate and are documented as configured, not newly live-verified.
