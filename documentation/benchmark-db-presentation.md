# PostgreSQL benchmark database presentation runbook

## Scope and safety boundary

This runbook prepares the isolated `dine_n_brew_benchmark_db` database for the DBA presentation. It never uses `database/run_all.sql`, which is restricted to the real `dine_n_brew` database. The 12 actual bookings in `dine_n_brew` are not copied, changed, truncated, or used as benchmark input.

All state-changing commands below are operator commands for an approved presentation-preparation window. They have **not** been run as part of this repository change. Do not run the generator, index scripts, or database-creation command against `dine_n_brew`.

Physical replication transfers the new database, its 1,000,000 generated bookings, and its indexes from Laptop 1 to Laptop 2 through normal WAL replay. No additional replication slot, base backup, volume, or Patroni action is required.

## Script dependency map

| Script | Benchmark use | Reason |
| --- | --- | --- |
| `01_schema.sql` | Included | Creates tables, constraints, identities, and the booking-reference trigger required by the generator. |
| `02_seed_data.sql` | Included | Supplies the three package records required by the generator. |
| `03_functions.sql` | Excluded | Not used by the benchmark generator or performance queries. |
| `04_procedures.sql` | Excluded | Not used by the direct synthetic insert or performance queries. |
| `05_triggers.sql` | Excluded | Would create audit activity for every generated booking and is unnecessary for the tested queries. |
| `06_roles_and_permissions.sql` | Excluded | Alters cluster-wide roles and explicitly grants on `dine_n_brew`; it must never be used for this database. |
| `07_generate_records.sql` | Included after initialization | Retains its database, empty-bookings, and package-count guards. |
| `08_performance_before_index.sql` | Included after generation | Now also refuses to run after the three benchmark indexes exist. |
| `09_indexes.sql` | Included after before-index capture | Creates only the three benchmark indexes and analyzes tables. |
| `10_performance_after_index.sql` | Included last | Verifies the indexes and records comparable plans. |

`benchmark_init.sql` is the only benchmark initialization entrypoint. It accepts only an empty `public` schema in `dine_n_brew_benchmark_db`, then includes `01_schema.sql` and `02_seed_data.sql`. It deliberately does not include `run_all.sql` or the role, procedure, function, and audit-trigger scripts.

## Read-only preflight

Run on Laptop 1. These commands do not create a database, generate rows, or change production data.

```powershell
# The real database must remain unchanged at its approved baseline.
docker compose --env-file .env.docker exec -T db psql -X -v ON_ERROR_STOP=1 -U postgres -d dine_n_brew `
  -c "SELECT current_database(), COUNT(*) AS actual_booking_count FROM public.bookings;"

# The benchmark database must either be absent for a first run or be reviewed
# separately; do not overwrite an existing benchmark database.
docker compose --env-file .env.docker exec -T db psql -X -v ON_ERROR_STOP=1 -U postgres -d postgres `
  -c "SELECT datname, pg_size_pretty(pg_database_size(datname)) AS size FROM pg_database WHERE datname IN ('dine_n_brew','dine_n_brew_benchmark_db') ORDER BY datname;"

# Capture replication health and available capacity before generating WAL.
docker compose --env-file .env.docker exec -T db psql -X -v ON_ERROR_STOP=1 -U postgres -d postgres `
  -c "SELECT application_name, client_addr, state, sync_state, sent_lsn, write_lsn, flush_lsn, replay_lsn FROM pg_stat_replication ORDER BY application_name; SHOW max_wal_senders; SHOW max_replication_slots; SHOW max_slot_wal_keep_size;"
```

Do not proceed unless the production count is 12, the benchmark database is absent, Laptop 2 is streaming, and both laptops have sufficient free storage for the new database, index builds, and the replicated WAL. Do not assume a fixed size: measure the completed benchmark database and retain substantial headroom on **both** laptops. A practical planning minimum is at least three times the final benchmark database footprint per laptop, plus space for existing databases and WAL retained while Laptop 2 catches up.

## Controlled creation and generation

Run these commands only on Laptop 1 after the read-only gates are captured. Every command explicitly names the benchmark database; none references `dine_n_brew` except the preflight count.

```powershell
# 1. Create the separate database exactly once. This fails safely if it exists.
docker compose --env-file .env.docker exec -T db `
  createdb -U postgres -T template0 dine_n_brew_benchmark_db

# 2. Initialize only schema and packages. The script rejects any other
# database or a nonempty public schema.
docker compose --env-file .env.docker exec -T db psql -X -v ON_ERROR_STOP=1 `
  -U postgres -d dine_n_brew_benchmark_db -f /database/benchmark_init.sql

# 3. Generate exactly 1,000,000 synthetic rows. The script has independent
# target-database, empty-bookings, and package-count checks.
docker compose --env-file .env.docker exec -T db psql -X -v ON_ERROR_STOP=1 `
  -U postgres -d dine_n_brew_benchmark_db -f /database/07_generate_records.sql
```

The generator uses only `record_source='generated'`, `.invalid` email addresses, and synthetic venue/request text. It now uses `Rejected`, which matches the current bookings status constraint; its existing safeguards remain unchanged.

## Verification and index-performance sequence

```powershell
# Laptop 1: prove the expected row count and report relation sizes.
docker compose --env-file .env.docker exec -T db psql -X -v ON_ERROR_STOP=1 `
  -U postgres -d dine_n_brew_benchmark_db `
  -c "SELECT COUNT(*) AS total_rows, COUNT(*) FILTER (WHERE record_source='generated') AS generated_rows FROM public.bookings; SELECT pg_size_pretty(pg_database_size(current_database())) AS database_size; SELECT relname, pg_size_pretty(pg_total_relation_size(oid)) AS total_size FROM pg_class WHERE relname IN ('bookings','packages') ORDER BY relname;"

# Capture the existing EXPLAIN (ANALYZE, BUFFERS) output before indexes.
docker compose --env-file .env.docker exec -T db psql -X -v ON_ERROR_STOP=1 `
  -U postgres -d dine_n_brew_benchmark_db -f /database/08_performance_before_index.sql |
  Tee-Object -FilePath .\benchmark-before-index.txt

# Create the benchmark-only indexes, then capture the comparable after plans.
docker compose --env-file .env.docker exec -T db psql -X -v ON_ERROR_STOP=1 `
  -U postgres -d dine_n_brew_benchmark_db -f /database/09_indexes.sql
docker compose --env-file .env.docker exec -T db psql -X -v ON_ERROR_STOP=1 `
  -U postgres -d dine_n_brew_benchmark_db -f /database/10_performance_after_index.sql |
  Tee-Object -FilePath .\benchmark-after-index.txt

# Prove the intended indexes exist; do not inspect or change production indexes.
docker compose --env-file .env.docker exec -T db psql -X -v ON_ERROR_STOP=1 `
  -U postgres -d dine_n_brew_benchmark_db `
  -c "SELECT indexname, indexdef FROM pg_indexes WHERE schemaname='public' AND tablename='bookings' ORDER BY indexname;"
```

The before-index script must be run before `09_indexes.sql`; it now fails if any of the three optimization indexes exists. Save the two plan files with the presentation evidence, including planning/execution time, buffer activity, and selected scan type.

## Laptop 2 replication verification

Wait for asynchronous replay before presenting results or considering manual failover. On Laptop 1:

```powershell
docker compose --env-file .env.docker exec -T db psql -X -v ON_ERROR_STOP=1 -U postgres -d postgres `
  -c "SELECT pg_current_wal_lsn() AS primary_lsn; SELECT application_name, state, sync_state, sent_lsn, write_lsn, flush_lsn, replay_lsn FROM pg_stat_replication ORDER BY application_name;"
```

On Laptop 2, before failover:

```powershell
docker exec -T dnb-laptop2-standby psql -X -v ON_ERROR_STOP=1 -U postgres -d dine_n_brew_benchmark_db `
  -c "SELECT pg_is_in_recovery(), COUNT(*) AS total_rows, COUNT(*) FILTER (WHERE record_source='generated') AS generated_rows FROM public.bookings; SELECT pg_last_wal_receive_lsn(), pg_last_wal_replay_lsn(), pg_last_xact_replay_timestamp();"
```

The pre-failover success condition is `pg_is_in_recovery() = true` and 1,000,000 generated rows after replay catches up. After an approved manual promotion, do **not** rerun initialization, generation, or index scripts. Verify the same count on Laptop 2 plus `pg_is_in_recovery() = false`; then use the existing web-switch runbook only after Laptop 1 is fenced.

## Rollback and recovery boundary

There is no automatic rollback that deletes the benchmark database. If a preflight, initialization, generation, or replication check fails, stop at that step, retain the benchmark database and evidence for diagnosis, and leave `dine_n_brew` untouched. Removing `dine_n_brew_benchmark_db` is a separately approved destructive operation and is outside this runbook.

If Laptop 2 is promoted, it becomes the only authoritative timeline. Do not start Laptop 1's old primary simply because the benchmark database exists there. Preserve both volumes, prevent split brain, and use the documented `pg_rewind` or fresh-replica process for rejoin.
