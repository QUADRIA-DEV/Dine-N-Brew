# PostgreSQL 17 HA preparation

## Status and safety boundary

This repository now contains a **prepared, inactive** Patroni/etcd/HAProxy design. It does not start or alter the running `db` or `db-standby` containers, either production PostgreSQL volume, records, roles, schemas, replication slot, or application configuration. `compose.yaml` declares `wal_log_hints=on` as a PostgreSQL startup parameter for both existing database services; it takes effect only during the separate, documented maintenance restart. Do not combine `compose.ha.yaml` with `compose.yaml`; both definitions would otherwise try to use the same populated data volumes.

`compose.ha.yaml` must not be started while `dine-n-brew-db-1` or `dine-n-brew-db-standby-1` is running. PostgreSQL allows only one server process per data directory. Its Patroni entrypoint also refuses an empty data directory, preventing implicit `initdb` against the real volumes.

## Tested HA component versions

The isolated HA lab that passed failover and rejoin testing used Patroni **4.1.6** and PostgreSQL **17.12 (Debian 17.12-1.pgdg13+1)**. The Patroni Dockerfile therefore installs `patroni[etcd3]==4.1.6` and uses `postgres:17.12`, rather than floating `patroni[etcd3]` and `postgres:17` tags.

`postgres:17.12` pins the PostgreSQL minor release but is still a mutable image tag. Do not replace it with a digest selected after the lab test: at production approval, record the lab's platform-specific `RepoDigest` and use that exact digest only if it is available and approved. This avoids silently substituting a different base image while preserving the tested PostgreSQL package version. The official `postgres:17.12` image reports `PG_VERSION=17.12-1.pgdg13+1`. [Official image tag details](https://hub.docker.com/_/postgres/tags?name=17.12)

## Production wal_log_hints maintenance prerequisite

The existing production clusters have data checksums disabled. `compose.yaml` therefore declares `postgres -c wal_log_hints=on` for both `db` and `db-standby`, which is persistent across Compose container recreation without writing to either data directory. PostgreSQL applies this postmaster parameter only at startup. The setting increases full-page WAL records after checkpoints; confirm adequate free disk and WAL capacity before the maintenance window.

The backup and globals backup must have passed an isolated restore test before this work proceeds. Restart the standby first, prove it has returned to asynchronous streaming, then restart the primary. This is not a failover: do not promote the standby, start Patroni/HAProxy, run `pg_basebackup`, or use `docker compose down -v`.

Expected interruption: the standby restart removes redundancy but does not interrupt the application. The primary restart temporarily makes the application database unavailable (typically seconds to a few minutes, including crash recovery); in-flight requests and transactions fail and must be retried by the user only after the application responds again.

### Scheduled maintenance procedure

Run only in an approved maintenance window from the repository root. These commands recreate the named containers but never remove their volumes.

```powershell
# Preflight: configuration and current primary/standby roles.
docker compose --env-file .env.docker config --quiet
docker compose --env-file .env.docker ps db db-standby
docker compose --env-file .env.docker exec -T db psql -X -v ON_ERROR_STOP=1 -U postgres -d dine_n_brew `
  -c "SHOW wal_log_hints; SELECT pg_is_in_recovery() AS primary_is_standby;"
docker compose --env-file .env.docker exec -T db-standby psql -X -v ON_ERROR_STOP=1 -U postgres -d dine_n_brew `
  -c "SHOW wal_log_hints; SHOW primary_slot_name; SELECT pg_is_in_recovery() AS standby_is_standby;"
docker compose --env-file .env.docker exec -T db psql -X -v ON_ERROR_STOP=1 -U postgres -d dine_n_brew `
  -c "SELECT slot_name, active, restart_lsn FROM pg_replication_slots WHERE slot_name = 'dnb_standby_slot'; SELECT application_name, state, sync_state, replay_lsn FROM pg_stat_replication;"

# Restart the standby only. The primary remains writable.
docker compose --env-file .env.docker up -d --no-deps --force-recreate db-standby
docker compose --env-file .env.docker ps db-standby
docker compose --env-file .env.docker logs --tail 100 db-standby
docker compose --env-file .env.docker exec -T db-standby psql -X -v ON_ERROR_STOP=1 -U postgres -d dine_n_brew `
  -c "SHOW wal_log_hints; SHOW primary_slot_name; SELECT pg_is_in_recovery() AS standby_is_standby, pg_last_wal_replay_lsn() AS replay_lsn;"
docker compose --env-file .env.docker exec -T db psql -X -v ON_ERROR_STOP=1 -U postgres -d dine_n_brew `
  -c "SELECT application_name, state, sync_state, replay_lsn FROM pg_stat_replication;"

# After streaming is verified, pause writes and restart only the primary.
docker compose --env-file .env.docker up -d --no-deps --force-recreate db
docker compose --env-file .env.docker ps db db-standby
docker compose --env-file .env.docker logs --tail 100 db
docker compose --env-file .env.docker exec -T db psql -X -v ON_ERROR_STOP=1 -U postgres -d dine_n_brew `
  -c "SHOW wal_log_hints; SELECT pg_is_in_recovery() AS primary_is_standby, pg_current_wal_lsn() AS current_lsn;"
docker compose --env-file .env.docker exec -T db-standby psql -X -v ON_ERROR_STOP=1 -U postgres -d dine_n_brew `
  -c "SHOW wal_log_hints; SHOW primary_slot_name; SELECT pg_is_in_recovery() AS standby_is_standby, pg_last_wal_replay_lsn() AS replay_lsn;"
docker compose --env-file .env.docker exec -T db psql -X -v ON_ERROR_STOP=1 -U postgres -d dine_n_brew `
  -c "SELECT slot_name, active, restart_lsn FROM pg_replication_slots WHERE slot_name = 'dnb_standby_slot'; SELECT application_name, state, sync_state, replay_lsn FROM pg_stat_replication;"
```

The success criteria are: `wal_log_hints = on` on both nodes; `pg_is_in_recovery() = false` on `db` and `true` on `db-standby`; `dnb_standby_slot` is active; and `pg_stat_replication.state = streaming` with `sync_state = async`.

If the standby fails its restart checks, do not restart the primary. Inspect its logs and retain the existing volume. If the primary fails to return, do not promote the standby: keep writes stopped, preserve both volumes, inspect logs, and use the verified restore plan if recovery is not straightforward. To roll back the configuration before Patroni adoption, remove only the two `command: ["postgres", "-c", "wal_log_hints=on"]` declarations, validate Compose, then recreate the standby first and primary second using the same commands. Leaving `wal_log_hints` enabled is normally the safer rollback choice because it is required for the planned `pg_rewind` recovery path.

## Planned topology

```
web (future DB_HOST=haproxy) --> HAProxy:5432 --> Patroni leader:5432
                                              |--> Patroni REST /primary:8008
Patroni primary + standby -------------------> etcd1 + etcd2 + etcd3
                                              (internal, persistent quorum)
```

HAProxy routes writes only to the Patroni node returning HTTP 200 from `/primary`; Patroni documents that endpoint as requiring both primary state and the leader lock. Each etcd member has a separate persistent volume and uses a static three-member initial cluster. The etcd configuration follows the documented requirement that every advertised peer address match the initial-cluster list and uses a unique cluster token. See [Patroni REST health checks](https://patroni.readthedocs.io/en/latest/rest_api.html) and [etcd static clustering](https://etcd.io/docs/v3.5/op-guide/clustering/).

The HA control network is internal. HAProxy is attached to `dine-n-brew_default`, the same network both Patroni nodes join, so it can reach their PostgreSQL and REST ports without joining the etcd control plane. The isolated test stack attaches HAProxy and both Patroni nodes to its own private default network. HAProxy has no host-published database port, and Patroni REST and etcd are not published.

HAProxy uses Docker's embedded DNS (`127.0.0.11`) with deferred address initialization. This lets HAProxy start while a Patroni service record is temporarily absent, then resolve and health-check it when it appears. A standalone `haproxy -c` container is not joined to either Compose network, so its inability to resolve `patroni-primary` or `patroni-standby` does not test service discovery; it tests syntax only. `init-addr ... none` prevents that expected standalone-DNS limitation from making syntax validation fail.

## Secrets and application connection strategy

Copy `.env.ha.example` to the ignored `.env.ha` only in a controlled environment. Populate it with the existing `postgres` and `dnb_replicator` passwords; do not create, rotate, or commit credentials as part of preparation. Patroni renders its configuration only into a temporary file inside each container.

At cutover, change only the `web` service runtime environment from `DB_HOST: db` to `DB_HOST: haproxy`; retain port `5432`, database name, and both existing application identities. Rebuild/recreate only `web` after HA is healthy. PDO opens a new connection for each PHP request and already uses a five-second connect timeout. During a failover existing database sessions and in-flight transactions will fail; the application must retry the complete operation only when it is safe and idempotent. Do not retry a partially completed booking blindly.

`compose.ha-web.override.yaml` is the prepared, opt-in application cutover file. It changes only `DB_HOST` and removes `web`'s legacy `db` startup dependency. It is used with `compose.yaml` only when recreating `web` with `--no-deps`; it does not start `db`, `db-standby`, Patroni, or HAProxy on its own. The current PHP code intentionally returns a temporary failure for database exceptions. A future application hardening change may retry a read-only, idempotent request once after a connection failure, but must not automatically retry booking submission, administrative writes, feedback submission, archive/delete operations, payment operations, or a transaction whose commit outcome is unknown. The booking submission key is an idempotency aid for an explicit, operator-reviewed/user-initiated retry; it is not authority for blind replay.

## Existing-data adoption and replication-slot handoff

Patroni can adopt an existing PostgreSQL cluster with a populated `PGDATA`; it records the existing system identifier in the new DCS rather than requiring `initdb`. In this Docker deployment Patroni cannot safely monitor the PostgreSQL process while it remains in the separate direct `db`/`db-standby` containers. The production conversion is therefore a **cold handoff**: both direct PostgreSQL containers are stopped during the approved window, then Patroni alone starts PostgreSQL from the same volumes. Never run direct PostgreSQL and a Patroni PostgreSQL service against the same volume simultaneously.

The production Patroni entrypoint does not set `PATRONI_ALLOW_EMPTY_BOOTSTRAP`; it refuses an empty `PGDATA`. This is the guard against unintended initialization. Before starting Patroni, operators must confirm `PG_VERSION` and the system identifier on both volumes, the DCS prefix is empty, and no log line includes `initdb`, `pg_basebackup`, `reinitialize`, or data-directory removal.

The existing active physical slot, `dnb_standby_slot`, is declared in the initial DCS configuration as a temporary permanent physical slot. Patroni can therefore preserve it while it creates its normal member slot for `patroni-standby`. Do not remove or recreate the legacy slot at handoff. After the Patroni member slot's `restart_lsn` has reached or exceeded the legacy slot's `restart_lsn`, and only after `SHOW primary_slot_name` confirms the adopted replica is no longer consuming the legacy slot, an operator may remove the temporary permanent-slot declaration through `patronictl edit-config`. Patroni then manages retirement of the legacy slot. This follows Patroni's existing-data conversion guidance; permanent slots created by Patroni are preserved across failover. [Existing-data conversion](https://github.com/patroni/patroni/blob/master/docs/existing_data.rst) · [slot settings](https://patroni.readthedocs.io/en/latest/dynamic_configuration.html)

### Mandatory preflight gates

Run these read-only checks immediately before the approved cutover. They must be captured with the successful backup/restore evidence; do not print `.env` or `.env.ha`.

```powershell
docker compose --env-file .env.docker -f compose.yaml config --quiet
docker compose -f compose.ha.yaml config --quiet --no-interpolate
docker compose --env-file .env.docker -f compose.yaml -f compose.ha-web.override.yaml config --quiet
docker compose --env-file .env.docker ps db db-standby web

docker compose --env-file .env.docker exec -T db psql -X -v ON_ERROR_STOP=1 -U postgres -d dine_n_brew `
  -c "SELECT version(), pg_is_in_recovery(), pg_current_wal_lsn(); SHOW wal_log_hints; SHOW data_checksums; SHOW full_page_writes; SHOW archive_mode;"
docker compose --env-file .env.docker exec -T db-standby psql -X -v ON_ERROR_STOP=1 -U postgres -d dine_n_brew `
  -c "SELECT version(), pg_is_in_recovery(), pg_last_wal_replay_lsn(); SHOW primary_slot_name; SHOW wal_log_hints; SHOW full_page_writes; SHOW archive_mode;"
docker compose --env-file .env.docker exec -T db psql -X -v ON_ERROR_STOP=1 -U postgres -d dine_n_brew `
  -c "SELECT slot_name, slot_type, active, restart_lsn FROM pg_replication_slots WHERE slot_name = 'dnb_standby_slot'; SELECT application_name, usename, state, sync_state, replay_lsn FROM pg_stat_replication; SELECT COUNT(*) AS booking_count FROM public.bookings;"

# Report hash type only; do not output password hashes or credentials.
docker compose --env-file .env.docker exec -T db psql -X -v ON_ERROR_STOP=1 -U postgres -d dine_n_brew `
  -c "SELECT rolname, CASE WHEN rolpassword LIKE 'SCRAM-SHA-256%' THEN 'scram' WHEN rolpassword LIKE 'md5%' THEN 'md5' WHEN rolpassword IS NULL THEN 'none' ELSE 'other' END AS password_format FROM pg_authid WHERE rolname IN ('postgres','dnb_replicator','dnb_app','dnb_admin_app') ORDER BY rolname;"

docker compose --env-file .env.docker exec -T db pg_controldata /var/lib/postgresql/data
docker compose --env-file .env.docker exec -T db-standby pg_controldata /var/lib/postgresql/data
docker volume inspect dine-n-brew_postgres_data dine-n-brew_postgres_standby_data
```

Do not proceed unless PostgreSQL is 17 on both nodes, `wal_log_hints=on` and `full_page_writes=on`, both system identifiers match, the primary is writable, the standby is in recovery, the legacy slot is active and streaming is asynchronous, the count is the approved production baseline (currently 12), and all Patroni/HBA authentication roles have SCRAM-compatible password hashes. Record whether WAL archiving is enabled. If it is not, the recovery approval must explicitly accept that a sufficiently long or active divergence can exhaust retained WAL and make `pg_rewind` unavailable. The values of `PATRONI_SUPERUSER_PASSWORD` and `PATRONI_REPLICATION_PASSWORD` in the private `.env.ha` must match the existing `postgres` and `dnb_replicator` credentials; verify this from the secret store without printing them.

### Operator-reviewed cold-handoff sequence

These state-changing commands are a runbook for a separately authorized maintenance window; they are not preparation commands and must not be run now.

```powershell
# 1. Put the application in a write-maintenance state outside Compose. Start
# only etcd and prove the fresh DCS has no previous Patroni cluster state.
docker compose -f compose.ha.yaml up -d etcd1 etcd2 etcd3
docker compose -f compose.ha.yaml exec -T etcd1 /usr/local/bin/etcdctl endpoint health
docker compose -f compose.ha.yaml exec -T etcd1 /usr/local/bin/etcdctl get /service/dine-n-brew --prefix

# 2. Freeze writes, then stop both direct PostgreSQL processes. Do not remove
# their containers or volumes, and do not start them again after this point.
docker compose --env-file .env.docker stop db db-standby
docker compose --env-file .env.docker ps db db-standby

# 3. Start the authoritative existing primary under Patroni. Its non-empty
# PGDATA is adopted; an empty directory is rejected by the entrypoint.
docker compose -f compose.ha.yaml up -d --no-deps patroni-primary
docker compose -f compose.ha.yaml logs --tail 150 patroni-primary
docker compose -f compose.ha.yaml exec -T --user postgres patroni-primary `
  patronictl -c /tmp/dnb-patroni.yml list dine-n-brew

# 4. Start the existing standby under Patroni without pg_basebackup.
docker compose -f compose.ha.yaml up -d --no-deps patroni-standby
docker compose -f compose.ha.yaml exec -T --user postgres patroni-primary `
  patronictl -c /tmp/dnb-patroni.yml list dine-n-brew
docker compose -f compose.ha.yaml exec -T --user postgres patroni-primary psql -X -v ON_ERROR_STOP=1 -U postgres -d dine_n_brew `
  -c "SELECT slot_name, slot_type, active, restart_lsn FROM pg_replication_slots ORDER BY slot_name; SELECT application_name, state, sync_state, replay_lsn FROM pg_stat_replication;"
docker compose -f compose.ha.yaml exec -T --user postgres patroni-standby psql -X -v ON_ERROR_STOP=1 -U postgres -d dine_n_brew `
  -c "SHOW primary_slot_name; SELECT pg_is_in_recovery(), pg_last_wal_replay_lsn();"

# 5. HAProxy may start with one backend, but release application traffic only
# after exactly one Patroni /primary endpoint returns 200 and the replica is streaming.
docker compose -f compose.ha.yaml up -d --no-deps haproxy
docker compose -f compose.ha.yaml exec -T patroni-primary curl -fsS http://localhost:8008/primary
docker compose -f compose.ha.yaml exec -T patroni-standby curl -fsS http://localhost:8008/replica

# 6. Recreate only web through HAProxy. --no-deps is mandatory so Compose does
# not start the retired direct db service.
docker compose --env-file .env.docker -f compose.yaml -f compose.ha-web.override.yaml `
  up -d --build --no-deps --force-recreate web
docker compose --env-file .env.docker -f compose.yaml -f compose.ha-web.override.yaml ps web
```

Before application writes resume, capture system identifiers again, verify `DB_HOST=haproxy` inside the new web container without printing credentials, confirm 12 bookings and required roles/routines, and perform one authorized read/write smoke test through HAProxy. If the adopted standby still reports `primary_slot_name = dnb_standby_slot`, keep the temporary permanent-slot entry and do not retire the legacy slot. If it has changed to the Patroni member slot, compare the two slots' `restart_lsn` values until the member slot is caught up. Only then, under separate approval, use `patronictl edit-config` to remove `postgresql.slots.dnb_standby_slot`; never issue `pg_drop_replication_slot` directly.

```powershell
# Run only after the preceding LSN and primary_slot_name gates are recorded.
# Patroni, rather than a direct SQL command, then owns retirement of the slot.
docker compose -f compose.ha.yaml exec -T --user postgres patroni-primary `
  patronictl -c /tmp/dnb-patroni.yml edit-config dine-n-brew --force `
  --set 'postgresql.slots.dnb_standby_slot=null'
```

### Former-primary rejoin after a future failover

`wal_log_hints=on` (or data checksums) together with `full_page_writes=on` and PostgreSQL 17 satisfies the configuration prerequisites for `pg_rewind`. The required WAL must still be available from `pg_wal` or a verified archive; without WAL archiving, a long divergence can make rewind impossible. The Patroni configuration enables `use_pg_rewind` and disables every automatic data-directory deletion fallback. Before a former primary is allowed to rejoin, it must be fenced: its legacy `db` container stays stopped, it must not accept direct writes, and the DCS must show the new leader. Patroni can then run `pg_rewind` and start it only as a replica. If rewind fails, stop and preserve the volume for diagnosis or restore; do not call `patronictl reinit`, rerun `pg_basebackup`, remove the data directory, or manually promote any node.

## Migration approval boundary

The preceding cold-handoff sequence is the operator-reviewed runbook. It is intentionally not an automated deployment: every gate requires recorded evidence and approval before the next state-changing command. Keep the direct PostgreSQL containers and both volumes available for rollback until backup restoration, HAProxy routing, web cutover, and former-primary rejoin tests are accepted. Never run `pg_basebackup`, `initdb`, `patronictl reinit`, `docker compose down -v`, a promotion command, or direct replication-slot creation/drop during preparation.

## Rollback decision points

Before the web endpoint change, roll back by keeping HAProxy out of service and returning to the original stopped container definitions only after confirming no Patroni promotion occurred. After Patroni has changed timeline or accepted writes, do **not** start the old primary independently. Freeze writes, retain all volumes and etcd evidence, choose the single authoritative leader, and recover/rejoin the old primary with `pg_rewind` only after a qualified operator verifies prerequisites. Restore from the verified backup if cluster integrity is uncertain.

## Isolated failover test plan

`compose.ha-test.yaml` uses only named volumes prefixed `dine-n-brew-ha-test`; it does not attach to `dine-n-brew_default` or mount either live volume. It permits empty initialization exclusively through `PATRONI_ALLOW_EMPTY_BOOTSTRAP=1`. Load a sanitized dump and create test-only roles before testing the web application path.

1. Verify the three etcd endpoints are healthy; verify one Patroni `/primary` and one `/replica` endpoint return 200.
2. Create a test row through HAProxy, confirm it replays on the replica, then stop the test leader. Verify the replica becomes the only `/primary` and a new connection through HAProxy succeeds. Expect existing sessions to drop.
3. Run a booking-like request through a disposable web container configured with `DB_HOST=haproxy`; verify a new request reconnects after failover and that duplicate-protection/idempotency safeguards hold.
4. Start the stopped old primary and verify it rejoins as a replica using `pg_rewind`, without clearing a data directory. Confirm its system identity and timeline handling before permitting it to serve.
5. Simulate loss of one etcd member (quorum remains) and then loss of two (no quorum). Verify no second writable leader is elected and HAProxy has at most one writable backend. Restore etcd quorum before resuming any writes.

Patroni's `use_pg_rewind` is enabled, but automatic data-directory deletion is explicitly disabled. Patroni documents that rewind requires data checksums or `wal_log_hints=on`; it also documents the destructive fallback flags, which this configuration leaves false. See [Patroni configuration settings](https://patroni.readthedocs.io/en/latest/yaml_configuration.html).

## Isolated-test replication-authentication recovery

The test configuration manages `pg_hba.conf` through Patroni's dynamic `postgresql.pg_hba` setting. It uses `scram-sha-256` for the dedicated `dnb_replicator` role over both IPv4 and IPv6, so it is independent of Docker's per-container IP assignment. `local` access for the `postgres` operating-system account uses `peer`; all other local connections, Patroni superuser TCP access, and the two application roles use SCRAM. There is no replication `trust` rule.

For a newly initialized test cluster, the `bootstrap.dcs.postgresql.pg_hba` template is copied to etcd. For an already initialized cluster, Patroni reads the dynamic configuration stored at `/service/dine-n-brew/config` in etcd and ignores subsequent `bootstrap.dcs` edits. The running generated Patroni configuration is `/tmp/dnb-patroni.yml`; it is the required `patronictl` configuration file.

The following is the controlled repair procedure for **only** `compose.ha-test.yaml`. It preserves every existing volume. Do not run these commands against `compose.ha.yaml` or `compose.yaml`.

```powershell
# Read the current DCS configuration first. This must show the pg_hba list
# after the next command; it is the authority for an initialized cluster.
docker compose -f compose.ha-test.yaml exec -T patroni-standby `
  patronictl -c /tmp/dnb-patroni.yml show-config dine-n-brew

# Update the existing test leader's live dynamic configuration. Patroni writes
# pg_hba.conf and reloads it; this does not promote, fail over, or delete data.
docker compose -f compose.ha-test.yaml exec -T patroni-standby `
  patronictl -c /tmp/dnb-patroni.yml edit-config dine-n-brew --force `
  --pg 'password_encryption="scram-sha-256"' `
  --set 'postgresql.pg_hba=["local all postgres peer","local all all scram-sha-256","host replication dnb_replicator 0.0.0.0/0 scram-sha-256","host replication dnb_replicator ::0/0 scram-sha-256","host all postgres 0.0.0.0/0 scram-sha-256","host all postgres ::0/0 scram-sha-256","host dine_n_brew dnb_app 0.0.0.0/0 scram-sha-256","host dine_n_brew dnb_app ::0/0 scram-sha-256","host dine_n_brew dnb_admin_app 0.0.0.0/0 scram-sha-256","host dine_n_brew dnb_admin_app ::0/0 scram-sha-256"]'

# Verify Patroni's DCS configuration and PostgreSQL's parsed HBA rules.
docker compose -f compose.ha-test.yaml exec -T patroni-standby `
  patronictl -c /tmp/dnb-patroni.yml show-config dine-n-brew
docker compose -f compose.ha-test.yaml exec -T patroni-standby `
  psql -X -v ON_ERROR_STOP=1 -U postgres -d postgres `
  -c "SELECT line_number, type, database, user_name, address, auth_method, error FROM pg_hba_file_rules ORDER BY line_number;"

# Preserve the failed direct-mount follower volume for inspection. The revised
# test Compose file creates a separate recovery volume mounted above data_dir,
# then recreates only the failed test follower to clone from the existing test
# leader. No volume is removed or reset.
docker volume inspect dine-n-brew-ha-test_postgres_primary_test_data
docker compose -f compose.ha-test.yaml up -d --build --no-deps --force-recreate patroni-primary

# HAProxy no longer waits for both Patroni services. It may be started now;
# it will route only after one backend returns Patroni /primary health.
docker compose -f compose.ha-test.yaml up -d --no-deps haproxy
docker compose -f compose.ha-test.yaml ps
docker compose -f compose.ha-test.yaml logs --tail 100 patroni-primary patroni-standby haproxy
docker compose -f compose.ha-test.yaml exec -T patroni-standby `
  patronictl -c /tmp/dnb-patroni.yml list dine-n-brew
```

The failed `postgres_primary_test_data` volume must not be deleted automatically. The earlier layout mounted it directly at Patroni's data directory, so Patroni could not remove or rename that mountpoint after the rejected `pg_basebackup`; this is the source of the `Device or resource busy` errors. The recovery volume is fresh and mounted at `/var/lib/postgresql`, allowing Patroni to manage only `/var/lib/postgresql/data`. If the retained volume is needed for diagnosis, inspect or copy it separately; do not reuse it for a test follower without a deliberate cleanup decision.

### Isolated-test data-directory permissions

Docker Desktop can present the root of a named test volume as mode `1777`. That parent mount is not PostgreSQL's data directory and must not be recursively changed. The test profile opts into `PATRONI_ENSURE_DATA_DIR_PERMISSIONS=1`: before Patroni starts, the image creates (if necessary) only `${PATRONI_DATA_DIR}`, sets that directory to `postgres:postgres` and `0700`, then drops privileges to `postgres`. The production HA definition does not set this opt-in variable, and the preflight never performs recursive `chown` or `chmod`.

This is a configuration-only change; do not restart a running test node merely to apply it. At the next deliberate isolated-test restart, build the updated image and recreate one non-leader test node at a time. Before and after, inspect the **child** data directory, not the named-volume mount root:

```powershell
docker compose -f compose.ha-test.yaml config --no-interpolate
docker compose -f compose.ha-test.yaml build patroni-primary patroni-standby

# Run only during a chosen isolated-test maintenance window, beginning with a
# non-leader. This does not affect production containers or volumes.
docker compose -f compose.ha-test.yaml up -d --no-deps --force-recreate patroni-primary

docker compose -f compose.ha-test.yaml exec -T patroni-primary `
  ls -ldn /var/lib/postgresql/data
docker compose -f compose.ha-test.yaml exec -T patroni-primary `
  patronictl -c /tmp/dnb-patroni.yml list dine-n-brew
```

Expected `ls` output for `/var/lib/postgresql/data` begins with `drwx------` and shows UID/GID `999 999` (`postgres:postgres`).

## Risks to accept or resolve before activation

- This is process HA, not host/site HA: all members on one Docker host still share host, Docker daemon, storage, and power failure domains. Place database and etcd members on independent hosts before treating this as production availability.
- Asynchronous replication can lose acknowledged transactions on an unplanned failover. The configured 16 MiB promotion-lag limit caps candidate eligibility; it does not make replication synchronous.
- etcd and Patroni REST traffic are internal but not TLS-enabled in this local Docker preparation. Production activation needs a certificate, authentication, network-segmentation, and backup/restore plan for etcd.
- `pg_rewind` cannot repair every divergence. The configuration fails safely instead of deleting a data directory; manual recovery or restore may be required.

## Safe review commands (no deployment)

Run these from the repository root. They validate files only; they do not start, stop, recreate, promote, or alter any database container or volume.

```powershell
docker compose --env-file .env.docker -f compose.yaml config --no-interpolate
docker compose -f compose.ha.yaml config --no-interpolate
docker compose -f compose.ha-test.yaml config --no-interpolate
docker build --check -f docker/ha/patroni/Dockerfile docker/ha/patroni
docker run --rm -v "${PWD}/docker/ha/haproxy/haproxy.cfg:/usr/local/etc/haproxy/haproxy.cfg:ro" haproxy:3.1-alpine haproxy -c -f /usr/local/etc/haproxy/haproxy.cfg
git diff --check
```

The HA Compose files mark the private `.env.ha` as optional for inspection only; the Patroni entrypoint requires both passwords and refuses to start without them.
