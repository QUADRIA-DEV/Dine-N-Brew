# Final submission checklist

- [x] Source evidence for records, functions, procedures, roles, triggers, benchmark queries, and manual HA is in the repository.
- [x] Customer-facing booking PHP calls stored procedures for creation, updates, status changes, archive/restore/delete, and feedback.
- [x] Safe migrations added for the summary status correction and optional production performance indexes.
- [x] Existing local archives were inspected; all are historical and unsuitable. `dnb_ha_latest.dump` test-restored with 12 actual/0 generated/25 audit rows.
- [x] Built the isolated final dataset: 12 actual plus 1,000,000 generated bookings, with 1,000,025 audit rows.
- [x] Applied the summary correction and all three optimization indexes to the isolated final dataset.
- [x] Created, archive-read, and separately test-restored `C:\DNB-Backups\Dine-N-Brew_DBA_Final_Database.dump`.
- [x] Verified restored counts, integrity, required indexes, five booking triggers, 47 functions, 10 procedures, two views, and 17 booking constraints.
- [x] Published the one sanitized Git LFS archive at `database/Dine-N-Brew_DBA_Final_Database.dump`; the original customer-containing archive remains outside GitHub.
- [x] Published the matching sanitized Git LFS plain SQL export at `database/Dine-N-Brew_DBA_Final_Database.sql` and test-restored it with `psql -v ON_ERROR_STOP=1`.
- [ ] Restore cluster-level roles before restoring the archive in a new PostgreSQL cluster; set login passwords separately from a secret store.
- [ ] Do not commit `.env`, `.env.docker`, `.env.ha`, dumps, customer data, or credentials. Do not push automatically.
