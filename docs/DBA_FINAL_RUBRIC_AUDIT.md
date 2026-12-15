# Dine N' Brew final DBA rubric audit

Audit date: 2026-12-15. The final archive was built and test-restored entirely in isolated PostgreSQL 17 containers on Laptop 1. Laptop 2 was not contacted; no live HA claim is made.

| Requirement | Points | Evidence | Status | Remaining issue |
| --- | ---: | --- | --- | --- |
| Generate 1,000,000 records | 10 | `07_generate_records.sql` and guarded `20261215_generate_1m_from_baseline.sql`; restored archive has 1,000,000 generated rows. | Archive verified | Baseline contains 12 actual bookings, not the unavailable Laptop 2 historical count. |
| Query optimization | 15 | `08`/`09`/`10` benchmark scripts, benchmark evidence, and three required indexes. | Archive verified | No live-primary claim. |
| Stored functions | 15 | `03_functions.sql`; final archive restores 47 functions, including corrected booking summary. | Archive/source verified | Login-role behavior requires a credentialed deployment. |
| Stored procedures | 15 | `04_procedures.sql`, PHP `CALL` sites, and 10 restored procedures. | Archive/source verified | Login-role behavior requires a credentialed deployment. |
| GRANT / REVOKE | 15 | `06_roles_and_permissions.sql`, package/availability grants, and restored ACLs. | Archive verified | PostgreSQL cluster roles and passwords are restored separately. |
| Triggers | 15 | Reference, validation, timestamp, audit, and availability triggers; five booking triggers restored. | Archive verified | No live-primary claim. |
| High availability | 15 | Manual failover Compose files, safe standby entrypoint, and HA runbooks. | Documented/configured | Laptop 2 is unavailable; automatic failover was not verified. |

## Final archive verification

The public sanitized custom archive at `database/Dine-N-Brew_DBA_Final_Database.dump` passed `pg_restore -l` and a separate disposable PostgreSQL 17 test restore. The companion plain export at `database/Dine-N-Brew_DBA_Final_Database.sql` passed a separate `psql -v ON_ERROR_STOP=1` restore. Both verified restored states contain 1,000,012 bookings (12 sanitized actual, 1,000,000 generated), 1,000,025 sanitized audit logs, zero duplicate submission keys, zero duplicate booking references, zero orphaned package references, all three optimization indexes, five booking triggers, 47 functions, 10 procedures, two views, 17 booking constraints, and 21 table ACL entries.

The public archive is a custom-format PostgreSQL 17 dump tracked with Git LFS. Its SHA-256 is `75BDF8AE4E4B7F0A2EB4F1C16B0257D6144F058FBFC207719476DAF1C2D61C7F`; the original customer-containing archive remains outside the repository.

## Submission notes

- Existing historical archives were inspected and rejected as final candidates because they did not contain one million generated rows.
- The public repository contains SQL, benchmark evidence, HA configuration, and restore documentation only.
- Before restoring the archive into a new PostgreSQL cluster, create the documented Dine N' Brew roles and set login passwords from a secure secret store.
