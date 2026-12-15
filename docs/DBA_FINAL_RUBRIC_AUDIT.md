# Dine N' Brew final DBA rubric audit

Audit date: 2026-12-15. Laptop 2 is unavailable and was not contacted. “Archive verified” means confirmed by building and test-restoring the final archive entirely in isolated PostgreSQL 17 containers on Laptop 1; it is not a claim about a live primary or HA state.

| Rubric requirement | Points | Implementation evidence | Verification result | Missing requirements | Actions taken | Final status |
| --- | ---: | --- | --- | --- | --- | --- |
| Generate 1,000,000 records | 10 | `07_generate_records.sql`; guarded baseline-preserving variant `20261215_generate_1m_from_baseline.sql`. | Final archive test restore: 1,000,012 total = 12 actual + 1,000,000 generated. | Does not reproduce unavailable Laptop 2's historical 16 actual bookings. | Built only in isolated DB. | Archive verified (10/10). |
| Query optimization | 15 | `08`/`09`/`10` scripts and three required indexes. | All three indexes restored; new plans use two Index Scans and one Index Only Scan at 2.733 ms, 2.881 ms, and 10.826 ms. | No live-primary claim. | Applied existing `09_indexes.sql` only in isolated build. | Archive verified (15/15). |
| Stored functions | 15 | `03_functions.sql`, `04_procedures.sql`, PHP callers. | Final archive restores 47 functions; corrected summary function is included. | Full role-based behavior still needs a real credentialed deployment to test. | Corrected `Rejected` summary status. | Archive/source verified (15/15). |
| Stored procedures | 15 | `04_procedures.sql`, PHP `CALL` sites. | Final archive restores 10 procedures and their ACL entries. | Full login-role behavior is not tested because passwords are intentionally absent. | No signature changes. | Archive/source verified (15/15). |
| GRANT / REVOKE | 15 | `06_roles_and_permissions.sql`, package and availability grants. | Final restore includes table/routine ACL entries; placeholder non-login roles were required before restore. | Custom dumps cannot create login/group roles or passwords. | Restoration dependency documented. | Archive verified, cluster role dependency (15/15). |
| Triggers | 15 | Reference, validation, timestamp, audit, availability triggers. | Final archive restores five booking triggers; one-million insert produced 1,000,000 additional audit rows. | No live-primary claim. | No trigger disabled. | Archive verified (15/15). |
| High availability | 15 | `compose.laptop2-standby.yaml`, `compose.manual-failover-web.override.yaml`, replication runbooks, safe standby entrypoint, Patroni preparation templates. | Manual-failover safeguards and rejoin guidance present. Laptop 2 is unavailable, so no HA behavior was exercised. | Verify only when a future authorized HA environment exists. Patroni/HAProxy remains prepared, not verified automatic failover. | No restart, promotion, reconfiguration, or failover performed. | Configured, unverified (0/15 confirmed). |

## Final archive build and restore verification

`C:\DNB-Backups\dine_n_brew_final_submission.dump` was built on Laptop 1 from `dnb_ha_latest.dump` in a disposable PostgreSQL 17 build container. The source baseline was restored to an isolated database named `dine_n_brew_benchmark_db`; no existing local database was changed. The original generator correctly refused the non-empty baseline, so the audited, guarded `20261215_generate_1m_from_baseline.sql` variant was used. It accepts only that isolated database with exactly 12 actual and zero generated rows, then inserts exactly 1,000,000 generated rows.

The final 118,289,619-byte custom archive passed `pg_restore -l` and a separate disposable PostgreSQL 17 test restore. Verified restored state: 1,000,012 bookings (12 actual, 1,000,000 generated), 1,000,025 audit logs, zero duplicate submission keys, zero duplicate booking references, zero orphaned package references, all three optimization indexes, five booking triggers, 47 functions, 10 procedures, two views, and 17 booking constraints. The booking identity sequence was current before dumping.

## Repository observations

- Backup audit on 2026-12-15: all 12 discovered `.dump` archives were readable PostgreSQL 17 custom-format archives. The newest/most feature-complete candidate, `C:\DNB-Backups\dnb_ha_latest.dump` (94,930 bytes), was restored into an isolated disposable PostgreSQL 17 container. It has 12 total/actual bookings, 0 generated bookings, and 25 audit rows; its booking table has the five expected application triggers but only the primary/unique/confirmed-date indexes. It is valid but is **not** a submission candidate. The other discovered archives are 46–94 KB and predate or match that small-data state; none is plausibly a one-million-row archive. `C:\DNB-Backups\dnb_before_1m_import.dump` was not present.
- Do not submit, rename, or overwrite any existing archive. The only acceptable final archive is a fresh export from Laptop 2 after its counts and index catalog are verified.
- `.gitignore` excludes `.env`, `/backups/`, and `*.dump`; tracked-secret review still requires `git log`/remote review before submission.
- `benchmark-before-index.txt`, `benchmark-after-index.txt`, and three compose overrides are currently untracked; deliberately not added or removed by this audit.
- The expected performance-index names are `idx_bookings_source_status_date`, `idx_bookings_source_package_date`, and `idx_bookings_source_date_status`.
- The old Laptop 1 documentation contains historical baselines such as 12 bookings. These are not evidence for the current promoted-primary state; use the current count commands below.

## Read-only primary verification (Laptop 2)

Run interactively as a privileged database user against the confirmed primary; do not paste passwords into PowerShell history.

```sql
BEGIN READ ONLY;
SELECT current_database(), current_user, pg_is_in_recovery();
SELECT COUNT(*) total, COUNT(*) FILTER (WHERE record_source='actual') actual, COUNT(*) FILTER (WHERE record_source='generated') generated FROM public.bookings;
SELECT COUNT(*) AS audit_logs FROM public.audit_logs;
SELECT indexname, indexdef FROM pg_indexes WHERE schemaname='public' AND tablename='bookings' AND indexname IN ('idx_bookings_source_status_date','idx_bookings_source_package_date','idx_bookings_source_date_status');
SELECT conrelid::regclass AS table_name, conname, contype FROM pg_constraint WHERE conrelid IN ('public.bookings'::regclass, 'public.audit_logs'::regclass) ORDER BY 1,2;
SELECT submission_key, COUNT(*) FROM public.bookings GROUP BY submission_key HAVING COUNT(*) > 1;
SELECT tgrelid::regclass, tgname, tgenabled FROM pg_trigger WHERE NOT tgisinternal AND tgrelid IN ('public.bookings'::regclass, 'public.booking_unavailable_dates'::regclass) ORDER BY 1,2;
SELECT routine_name, routine_type, specific_name FROM information_schema.routines WHERE routine_schema='public' ORDER BY routine_type, routine_name;
SELECT rolname, rolcanlogin FROM pg_roles WHERE rolname IN ('dnb_app','dnb_admin_app','dnb_public','dnb_admin','dnb_owner','dnb_routine_owner') ORDER BY rolname;
COMMIT;
```

Run the documented benchmark query shapes with `EXPLAIN (ANALYZE, BUFFERS)` only after confirming the target is writable `dine_n_brew`; do not rerun record generation. Compare their measured execution times with the timestamped benchmark artifacts rather than claiming an improvement without fresh plans.
