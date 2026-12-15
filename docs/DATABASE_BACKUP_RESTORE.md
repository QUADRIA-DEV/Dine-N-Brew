# Final PostgreSQL backup and restore

The required submission is one custom-format archive: `dine_n_brew_final_submission.dump`. Create it only from the confirmed writable primary. Do not use `dine_n_brew_benchmark_db`, Laptop 1's former primary, or a server for which `pg_is_in_recovery()` is true. Keep the archive outside Git and do not overwrite an existing archive.

## Current backup decision

On 2026-12-15, all 12 locally discovered `.dump` files were archive-read with PostgreSQL 17 `pg_restore -l`. The newest feature-complete candidate, `C:\DNB-Backups\dnb_ha_latest.dump`, was test-restored into a disposable PostgreSQL 17 container. Its verified contents were 12 total bookings (all actual), 0 generated bookings, 25 audit rows, and no three performance indexes. It is a readable historical backup, not the final submission. The named pre-import archive `C:\DNB-Backups\dnb_before_1m_import.dump` was not present.

The final archive was therefore built on Laptop 1 in an isolated PostgreSQL 17 database from that verified 12-booking baseline, using the guarded baseline-preserving generation script. `C:\DNB-Backups\dine_n_brew_final_submission.dump` passed archive listing and separate test restore with 1,000,012 bookings (12 actual and 1,000,000 generated) and 1,000,025 audit logs. This is the one authoritative submission archive; do not overwrite it.

## Laptop 2: create and validate

Run in PowerShell from a safe local backup folder, after confirming the host/container name and published port for the current primary. `pg_dump` and `pg_restore` can be supplied by the PostgreSQL 17 Docker image, so no password is placed in the command line.

```powershell
# Read-only identity/count gate. Expect is_standby = f and total_bookings = 1000016.
docker exec -it dnb-laptop2-new-standby psql -X -U postgres -d dine_n_brew -c "SELECT pg_is_in_recovery() AS is_standby, COUNT(*) AS total_bookings, COUNT(*) FILTER (WHERE record_source = 'actual') AS actual_bookings, COUNT(*) FILTER (WHERE record_source = 'generated') AS generated_bookings FROM public.bookings; SELECT COUNT(*) AS audit_logs FROM public.audit_logs;"

# If the target file already exists, stop. Do not overwrite it.
Test-Path C:\DNB-Backups\dine_n_brew_final_submission.dump

# Create the single custom archive only when the preceding check is correct.
docker exec dnb-laptop2-new-standby pg_dump -U postgres -d dine_n_brew -Fc -f /tmp/dine_n_brew_final_submission.dump
docker cp dnb-laptop2-new-standby:/tmp/dine_n_brew_final_submission.dump C:\DNB-Backups\dine_n_brew_final_submission.dump
docker run --rm -v C:\DNB-Backups:/backups:ro postgres:17.12 pg_restore -l /backups/dine_n_brew_final_submission.dump
```

The archive contains database objects and database-local ACLs. PostgreSQL login/group roles are cluster-wide and are not created by `pg_dump`; restore the reviewed role definitions (without passwords) before restoring into a new cluster, then set login passwords from a secret store.

## Disposable restore test

Perform this only on an isolated PostgreSQL instance, never on the live primary:

```powershell
# Replace TEST_CONTAINER with an isolated PostgreSQL 17 container.
docker exec TEST_CONTAINER createdb -U postgres dine_n_brew_restore_check
docker cp C:\DNB-Backups\dine_n_brew_final_submission.dump TEST_CONTAINER:/tmp/dine_n_brew_final_submission.dump
docker exec TEST_CONTAINER pg_restore -U postgres -d dine_n_brew_restore_check --exit-on-error /tmp/dine_n_brew_final_submission.dump
docker exec TEST_CONTAINER psql -X -U postgres -d dine_n_brew_restore_check -c "SELECT COUNT(*) AS total_bookings, COUNT(*) FILTER (WHERE record_source = 'actual') AS actual_bookings, COUNT(*) FILTER (WHERE record_source = 'generated') AS generated_bookings FROM public.bookings; SELECT COUNT(*) AS audit_logs FROM public.audit_logs; SELECT indexname FROM pg_indexes WHERE schemaname='public' AND tablename='bookings' ORDER BY indexname;"
```V


Expected restored counts are the same as the pre-dump gate: 1,000,016 total, 16 actual, 1,000,000 generated, and the observed live audit-log count. Confirm functions, procedures, triggers, constraints, and required indexes from the archive listing/catalog before accepting the test.

## Restore in pgAdmin

Create an empty database on an isolated server, right-click it in pgAdmin, choose **Restore**, choose `dine_n_brew_final_submission.dump`, set format to **Custom or tar**, and restore as a role able to create the archived objects. Do not restore over the live database. Recreate required login/group roles first; passwords must be set separately and never sourced from the archive or repository.
