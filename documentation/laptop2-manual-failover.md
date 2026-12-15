# Two-laptop PostgreSQL 17 manual failover demonstration

## Scope and hard safety boundary

This is a prepared, manual demonstration only. Laptop 1 remains the primary at `192.168.215.36`; Laptop 2 is the future standby at `192.168.215.15`. It does not activate Patroni, alter either existing Laptop 1 volume, replace the local `db-standby`, or reuse `dnb_standby_slot`.

No command in this document is a preparation command. Run a state-changing command only in an approved maintenance window with a verified backup and an operator present at both laptops. Never run `docker compose down -v`, `initdb`, `pg_basebackup` against either existing Laptop 1 volume, or `pg_drop_replication_slot` against `dnb_standby_slot`.

## Prepared configuration

`compose.laptop2-replication.override.yaml` adds only `192.168.215.36:5433:5432` to the existing primary `db` service. The original `127.0.0.1:5433:5432` mapping stays in `compose.yaml`; Docker's internal `dine-n-brew_default` network and the local `db-standby` are unchanged. The LAN mapping is bound to Laptop 1's specific private address, never `0.0.0.0`.

`compose.laptop2-standby.yaml` is for Laptop 2 only. It uses a new external volume named `dine-n-brew_laptop2_standby_data`, publishes no ports, and refuses an empty data directory. It also refuses to start a previously promoted copy unless an operator explicitly sets `DNB_ALLOW_PROMOTED_START=1` for that later restart.

The configuration intentionally does not replace Laptop 1's `pg_hba.conf`. That authoritative file lives in the populated primary volume and is not represented in this repository. Generating a replacement file would risk removing the rules used by the application and the existing local standby.

## Security prerequisites

The two required access controls are independent:

1. On Laptop 1, bind Docker only to `192.168.215.36:5433` and use Windows Defender Firewall to allow TCP `5433` only from `192.168.215.15` on the Private profile.
2. In PostgreSQL, add a `scram-sha-256` replication HBA rule for the actual source address PostgreSQL sees.

Docker Desktop can source-NAT traffic before it reaches the Linux container. Therefore, do **not** assume PostgreSQL sees `192.168.215.15`. First add the narrow rule below, make a passwordless rejected probe from Laptop 2, and inspect the primary log's reported source address. If it is preserved, the rule is:

```text
host replication dnb_replicator 192.168.215.15/32 scram-sha-256
```

If Docker Desktop translates the source address, use the observed narrow Docker gateway address in the HBA rule, and keep Windows Firewall as the authoritative Laptop 2 `/32` restriction. Place the new rule above any broader matching replication rule. Do not add `trust`, an all-address rule, or an application-login rule for Laptop 2.

SCRAM plus IP filtering authenticates the replication user but does not encrypt LAN traffic. On a shared or untrusted LAN, TLS must be configured and the rule must instead be `hostssl ... scram-sha-256`, with Laptop 2 using `sslmode=verify-full` and a trusted CA; an encrypted private tunnel is an acceptable alternative. TLS certificates and private keys are intentionally not created or stored by this repository. Do not run the demonstration on an untrusted network without one of those transport protections.

## Read-only preflight

Run these immediately before the approved work. They do not change records, slots, or configuration.

```powershell
# Laptop 1: verify the intended address and that Windows classifies the LAN as Private.
Get-NetIPAddress -AddressFamily IPv4 | Where-Object IPAddress -eq '192.168.215.36'
Get-NetConnectionProfile | Format-Table Name, InterfaceAlias, NetworkCategory
Get-NetFirewallProfile | Format-Table Name, Enabled, DefaultInboundAction

# Laptop 1: verify PostgreSQL capacity, identity, recovery state, current slot,
# active local replica, listener, HBA path, and TLS status. Do not print hashes.
docker compose --env-file .env.docker exec -T db psql -X -v ON_ERROR_STOP=1 -U postgres -d dine_n_brew `
  -c "SELECT version(), pg_is_in_recovery(); SHOW listen_addresses; SHOW ssl; SHOW max_wal_senders; SHOW max_replication_slots; SELECT slot_name, slot_type, active, restart_lsn FROM pg_replication_slots ORDER BY slot_name; SELECT application_name, client_addr, state, sync_state FROM pg_stat_replication ORDER BY application_name; SELECT COUNT(*) AS booking_count FROM public.bookings; SHOW hba_file;"

# Confirm the existing local standby remains the consumer of its own slot.
docker compose --env-file .env.docker exec -T db-standby psql -X -v ON_ERROR_STOP=1 -U postgres -d dine_n_brew `
  -c "SELECT pg_is_in_recovery(); SHOW primary_slot_name; SELECT pg_last_wal_replay_lsn();"

# Record parsed HBA rules and inspect only the rendered optional configuration.
docker compose --env-file .env.docker exec -T db psql -X -v ON_ERROR_STOP=1 -U postgres -d dine_n_brew `
  -c "SELECT line_number, type, database, user_name, address, auth_method, error FROM pg_hba_file_rules ORDER BY line_number;"
docker compose --env-file .env.docker -f compose.yaml -f compose.laptop2-replication.override.yaml config --quiet
docker compose -f compose.laptop2-standby.yaml config --quiet --no-interpolate
```

Do not proceed unless the booking count is the approved baseline (currently 12), `db` is writable, `db-standby` is in recovery and streaming through `dnb_standby_slot`, `listen_addresses` accepts the Docker-published connection, and `max_replication_slots` has capacity for both the existing slot and `dnb_laptop2_slot`. `pg_basebackup --wal-method=stream` needs two walsenders while the existing local standby needs another; retain operational headroom beyond that minimum. For any shared or untrusted network, TLS or an encrypted private tunnel is also mandatory.

## Approved implementation sequence

### 1. Apply Laptop 1 network controls

These commands are for an elevated PowerShell session on Laptop 1 and are deliberately not to be run during preparation.

```powershell
# First verify there is no existing broad inbound allow rule for TCP 5433.
Get-NetFirewallRule -Enabled True -Direction Inbound | Get-NetFirewallPortFilter |
  Where-Object { $_.Protocol -eq 'TCP' -and $_.LocalPort -eq '5433' }

# With the Private profile's default inbound action set to Block and no broad
# exception, create the narrow allow rule. A broad allow rule must be removed
# or narrowed separately before relying on this rule.
New-NetFirewallRule -DisplayName 'Dine-N-Brew PostgreSQL replication from Laptop 2' `
  -Direction Inbound -Action Allow -Protocol TCP -LocalAddress 192.168.215.36 `
  -LocalPort 5433 -RemoteAddress 192.168.215.15 -Profile Private

Get-NetFirewallRule -DisplayName 'Dine-N-Brew PostgreSQL replication from Laptop 2' |
  Get-NetFirewallAddressFilter

# Recreate only the primary after all preflight gates pass. This causes a
# brief primary outage but neither removes nor reinitializes its volume.
docker compose --env-file .env.docker -f compose.yaml -f compose.laptop2-replication.override.yaml `
  up -d --no-deps --force-recreate db
docker compose --env-file .env.docker -f compose.yaml -f compose.laptop2-replication.override.yaml ps db
```

From Laptop 2, verify only TCP reachability before changing HBA rules:

```powershell
Test-NetConnection 192.168.215.36 -Port 5433
```

### 2. Add the narrowly scoped HBA rule and create the new slot

An authorized operator must edit the existing `SHOW hba_file` target while preserving every existing line. Add the one `host replication dnb_replicator 192.168.215.15/32 scram-sha-256` line above broader replication rules, retain a dated backup of the original file, then reload and validate it. Do not change the local standby's rule or its `primary_slot_name`.

Run this rejected probe from Laptop 2 with no password source configured. It must fail authentication; inspect the contemporaneous primary log to see the client address PostgreSQL actually received. If the address is not `192.168.215.15`, replace only the new line with the observed narrow address, reload, and repeat the probe. Windows Firewall remains restricted to `192.168.215.15` in either case.

```powershell
# Laptop 1: reload only after the reviewed HBA edit, then confirm PostgreSQL
# parsed it without errors. This does not promote or restart either node.
docker compose --env-file .env.docker exec -T --user postgres db `
  pg_ctl reload -D /var/lib/postgresql/data
docker compose --env-file .env.docker exec -T db psql -X -v ON_ERROR_STOP=1 -U postgres -d dine_n_brew `
  -c "SELECT line_number, type, database, user_name, address, auth_method, error FROM pg_hba_file_rules ORDER BY line_number;"

# Laptop 2: a deliberate no-password probe. It must not authenticate or take
# a base backup; use the primary log only to determine the observed source.
docker run --rm postgres:17.12 pg_basebackup `
  --host=192.168.215.36 --port=5433 --username=dnb_replicator `
  --pgdata=/tmp/hba-probe --wal-method=none --no-password
```

Only after that HBA validation and capacity check, create the separate physical slot on Laptop 1:

```sql
SELECT * FROM pg_create_physical_replication_slot('dnb_laptop2_slot');
```

Verify that `dnb_standby_slot` remains active and that `dnb_laptop2_slot` is physical and initially inactive. A disconnected physical slot retains WAL, so monitor `restart_lsn`, `pg_wal` disk use, and `max_slot_wal_keep_size`; do not leave an unused Laptop 2 slot indefinitely.

### 3. Build the new Laptop 2 standby

Create only the new Laptop 2 volume, prepare it with `postgres:17.12` ownership and `0700` permissions, and run `pg_basebackup` against `192.168.215.36:5433`. The target must be empty and must never be either Laptop 1 volume. Use `--slot=dnb_laptop2_slot`, `--wal-method=stream`, and `--write-recovery-conf`; do **not** use `--create-slot` because the approved slot already exists.

```powershell
# Laptop 2 only. This creates a new, explicitly named volume; it does not
# reference either Laptop 1 volume.
docker volume create dine-n-brew_laptop2_standby_data
docker run --rm --user root `
  --mount type=volume,src=dine-n-brew_laptop2_standby_data,dst=/var/lib/postgresql/data `
  postgres:17.12 sh -ec 'test ! -e /var/lib/postgresql/data/PG_VERSION; install -d -m 0700 -o postgres -g postgres /var/lib/postgresql/data'

# Enter the replication password only at the prompt. It is not placed in
# PowerShell history, an environment variable, the Compose file, or Git.
docker run --rm -it --user postgres `
  --mount type=volume,src=dine-n-brew_laptop2_standby_data,dst=/var/lib/postgresql/data `
  postgres:17.12 pg_basebackup `
  --dbname='host=192.168.215.36 port=5433 user=dnb_replicator application_name=dnb_laptop2' `
  --pgdata=/var/lib/postgresql/data --write-recovery-conf `
  --slot=dnb_laptop2_slot --wal-method=stream --checkpoint=spread --progress --verbose --password
```

Supply the persistent replication secret from an approved Laptop 2 secret store; never put it in a command line, Compose file, Git, or a shared folder. Create `.pgpass` only inside the new Laptop 2 volume as the `postgres` user, with `0600` permissions. Its host, port, database, and user fields must match the generated `primary_conninfo`; the value is not recorded in this runbook. The Laptop 2 Compose service sets only the `PGPASSFILE` path, not its value.

Before starting the standby, confirm without printing sensitive content that `standby.signal` exists, `postgresql.auto.conf` contains `dnb_laptop2_slot`, and `.pgpass` has mode `0600`; then verify the backup manifest and start only the Laptop 2 service:

```powershell
docker run --rm --user postgres `
  --mount type=volume,src=dine-n-brew_laptop2_standby_data,dst=/var/lib/postgresql/data `
  postgres:17.12 sh -ec 'test -f "$PGDATA/standby.signal"; grep -q "dnb_laptop2_slot" "$PGDATA/postgresql.auto.conf"; ! grep -Eq "primary_conninfo.*(password|passfile)=" "$PGDATA/postgresql.auto.conf"; test "$(stat -c %a "$PGDATA/.pgpass")" = 600'
docker run --rm --user postgres `
  --mount type=volume,src=dine-n-brew_laptop2_standby_data,dst=/var/lib/postgresql/data `
  postgres:17.12 pg_verifybackup /var/lib/postgresql/data
docker compose -f compose.laptop2-standby.yaml up -d
```

Then verify:

```sql
-- Laptop 2
SELECT pg_is_in_recovery();
SHOW primary_slot_name;
SELECT status, sender_host, sender_port FROM pg_stat_wal_receiver;

-- Laptop 1
SELECT application_name, client_addr, state, sync_state
FROM pg_stat_replication
ORDER BY application_name;
SELECT slot_name, slot_type, active, restart_lsn
FROM pg_replication_slots
WHERE slot_name IN ('dnb_standby_slot', 'dnb_laptop2_slot')
ORDER BY slot_name;
```

The expected result is two independent physical slots: the existing local standby continues to use `dnb_standby_slot`, and Laptop 2 uses `dnb_laptop2_slot`. Confirm the booking count is 12 on Laptop 2 after replay catches up.

## Manual failover and rollback boundary

This is not automatic failover. Before promoting Laptop 2, fence Laptop 1: stop its writable PostgreSQL service or isolate its host from every application and client, stop application writes, and prove from Laptop 2 that `192.168.215.36:5433` is unreachable. Only then may an authorized operator promote Laptop 2 and verify `pg_is_in_recovery() = false`.

Before promotion, rollback means stopping only the new Laptop 2 standby, retaining its volume for diagnosis, and leaving Laptop 1 authoritative. Remove only the firewall rule created above with:

```powershell
Remove-NetFirewallRule -DisplayName 'Dine-N-Brew PostgreSQL replication from Laptop 2'
```

After promotion or any writable transaction on Laptop 2, do **not** restart Laptop 1 as a primary and do not reuse its old slot. Preserve both volumes, select the single authoritative timeline, and prepare a separate, reviewed rejoin procedure using `pg_rewind` or a fresh replica volume and a new slot on the promoted primary.

## Website switch after an approved Laptop 2 promotion

`compose.manual-failover-web.override.yaml` is the only prepared website switch. It sets `DB_HOST=192.168.215.15` and `DB_PORT=5434`; it does not set, print, rotate, or otherwise change `DB_USER`, `DB_PASSWORD`, `DB_ADMIN_USER`, or `DB_ADMIN_PASSWORD`. It also clears the legacy `web -> db` startup dependency.

Do not use this override while Laptop 2 is in recovery. It relies on the already-running `dnb-laptop2-standby` container's published port `5434`; do not recreate that database container during the website switch.

Run the following **only after** all three gates are recorded: Laptop 1's primary and local standby are fenced from writes, Laptop 2 reports `pg_is_in_recovery() = false`, and the promoted Laptop 2 accepts the existing `dnb_app` role. This recreates `web` only; `--no-deps` is mandatory and no database service is named.

```powershell
# Laptop 1: inspect the rendered switch before changing the website.
docker compose --env-file .env.docker -f compose.yaml -f compose.manual-failover-web.override.yaml config --quiet
$web = (docker compose --env-file .env.docker -f compose.yaml -f compose.manual-failover-web.override.yaml `
  config --no-interpolate --format json | ConvertFrom-Json).services.web
$dbHost = ($web.environment | Where-Object { $_ -like 'DB_HOST=*' }) -replace '^DB_HOST=', ''
$dbPort = ($web.environment | Where-Object { $_ -like 'DB_PORT=*' }) -replace '^DB_PORT=', ''
[pscustomobject]@{
  DB_HOST = $dbHost
  DB_PORT = $dbPort
  HasDependsOn = $null -ne $web.PSObject.Properties['depends_on']
}

# Recreate only the website after the promotion gate; do not add --build,
# do not omit --no-deps, and do not run an unscoped compose up command.
docker compose --env-file .env.docker -f compose.yaml -f compose.manual-failover-web.override.yaml `
  up -d --no-deps --force-recreate web
docker compose --env-file .env.docker -f compose.yaml -f compose.manual-failover-web.override.yaml ps web

# Confirm endpoint selection without printing secrets, then check a public
# read-only page through the normal web endpoint.
docker compose --env-file .env.docker -f compose.yaml -f compose.manual-failover-web.override.yaml `
  exec -T web php -r "echo 'DB_HOST=' . getenv('DB_HOST') . PHP_EOL . 'DB_PORT=' . getenv('DB_PORT') . PHP_EOL;"
Invoke-WebRequest http://localhost:8090/booking.php -UseBasicParsing | Select-Object StatusCode
```

For database verification after promotion, use the existing application identity only through an interactive password prompt. The first command confirms the 12 existing bookings without writing; the second proves a transaction can write only temporary state and rolls it back. Do not submit a booking form or exercise an administrative write as a failover test.

```powershell
docker run --rm -it postgres:17.12 psql -W -X -v ON_ERROR_STOP=1 `
  --host=192.168.215.15 --port=5434 --username=dnb_app --dbname=dine_n_brew `
  -c "SELECT COUNT(*) AS booking_count FROM public.bookings;"
docker run --rm -it postgres:17.12 psql -W -X -v ON_ERROR_STOP=1 `
  --host=192.168.215.15 --port=5434 --username=dnb_app --dbname=dine_n_brew `
  -c "BEGIN; CREATE TEMPORARY TABLE dnb_failover_write_probe (id integer); INSERT INTO dnb_failover_write_probe VALUES (1); ROLLBACK;"
```

Before promotion, rollback is simply to keep Laptop 2 in recovery and leave the website on its original `DB_HOST=db` configuration. If the website override was rendered or applied by mistake before promotion, recreate **only** `web` with `compose.yaml` and `--no-deps` after proving Laptop 1 is still the sole primary.

After promotion or any write on Laptop 2, never restart Laptop 1's old `db` or its local `db-standby` as a writable primary. Keep both stopped or network-fenced, preserve all volumes and the `dnb_laptop2_slot` evidence, and select Laptop 2 as the sole authoritative timeline. Rejoining Laptop 1 is a separate, reviewed operation: verify system identifiers, `wal_log_hints`, `full_page_writes`, and required WAL; create a **new** slot on the promoted Laptop 2 for the rejoining node; then use `pg_rewind` only if its prerequisites pass. If rewind cannot proceed, preserve the old volume and build a new replica volume—never start the divergent old primary to test it.

## References

- [PostgreSQL 17 `pg_hba.conf`](https://www.postgresql.org/docs/17/auth-pg-hba-conf.html)
- [PostgreSQL 17 `pg_basebackup`](https://www.postgresql.org/docs/17/app-pgbasebackup.html)
- [PostgreSQL 17 replication settings](https://www.postgresql.org/docs/17/runtime-config-replication.html)
- [Docker Desktop networking and host firewall guidance](https://docs.docker.com/desktop/features/networking/)
