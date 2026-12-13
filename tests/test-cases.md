# PostgreSQL QA test cases

## Scope

Test the PostgreSQL setup scripts and the application's PostgreSQL integration. The baseline for the recorded results is commit `348bc7e`.

Use a disposable PostgreSQL instance for the setup, role, benchmark, and recovery tests. Record the repository commit, PostgreSQL version, database name, client, and any roles or accounts provisioned before the run. PostgreSQL roles are shared across databases on the same instance, so a new database alone does not provide a clean role setup.

Use pgAdmin Query Tool for the individual SQL files. Run `run_core.sql` or `run_all.sql` through `psql` because they use `\ir` and `\set`. Use one core setup route per fresh database.

## Setup and access control

| ID | Test | Steps | Expected result |
| --- | --- | --- | --- |
| DB-01 | Database naming across the setup | Run `00_create_database.sql` from the `postgres` maintenance database. Connect to the database it creates and run `run_all.sql` with `psql`. | The setup accepts the database it created and proceeds to schema creation. |
| DB-02 | Core scripts execute in order | On an empty `dine_n_brew`, run `01_schema.sql` through `05_triggers.sql` individually in order. Check the Messages output after each file. | All five scripts complete. The schema, seed data, functions, procedures, and triggers are created. |
| DB-03 | Schema and seed verification | After DB-02, run `11_database_testing.sql`. Review the tables, columns, foreign keys, package rows, and counts. | `admins`, `packages`, `bookings`, and `audit_logs` exist. The schema includes the expected foreign keys, all three seeded packages are present, and the fresh core installation has no bookings or audit rows. |
| DB-04 | Role provisioning on a fresh instance | After DB-02, check for `dnb_app` in `pg_roles`. Follow the documented setup, then run `06_roles_and_permissions.sql` as the setup administrator. Capture the first error if it fails. | Role prerequisites are provisioned or documented, and `06` completes with its grants applied. |
| DB-05 | Access as public and admin roles | After DB-04, use separate test sessions with `dnb_public` and `dnb_admin`. Check the allowed package reads and procedure calls. Attempt direct booking writes and an unauthorized read of `audit_logs`. | The public role can read the public package view and call the create procedure. The admin role can call the admin procedures. Direct booking writes and unauthorized audit reads are denied. |

## Booking procedures, triggers, and app integration

| ID | Test | Steps | Expected result |
| --- | --- | --- | --- |
| DB-06 | Create and retry a booking | In the disposable database, prepare an active, bookable test package. Call `sp_create_booking` with valid fields and a new submission key. Retry with the same key and request hash, then retry with a different hash. | The first call creates one `Pending` booking with a `DNB-` reference. The identical retry returns the same booking ID. The different hash is rejected without creating another booking. |
| DB-07 | Validate booking input | Call `sp_create_booking` with otherwise valid data and a guest count of zero. In a separate transaction, test the validation trigger as the database owner by attempting to update an existing booking with a blank contact number. | The procedure rejects the guest count and the trigger rejects the blank contact. Both attempts leave bookings unchanged. |
| DB-08 | Edit, change status, and delete with audit | For a `Pending` test booking, use a valid admin account to edit the booking, reject it via the status procedure, then delete it via the delete procedure. Read the audit trail as the database owner. | The edit and rejection succeed, then deletion removes the booking. The audit log preserves the booking reference and records the insert, updates, and delete. |
| DB-09 | Retrieve and count a rejected booking | Before deleting the DB-08 booking, call `fn_get_bookings_by_status('Rejected')`, `fn_get_bookings_by_date_range` for the test date, and `fn_get_booking_summary()`. Compare the summary with the count of `actual` bookings stored as `Rejected`. | The booking appears in both result sets and contributes one to the declined total. |
| DB-10 | Provision an administrator and sign in | Point a local PHP instance to the disposable `dine_n_brew` database. Follow the documented admin account setup. Open `/admin/login.php` and submit the new website credentials. | Account setup creates a user in the PostgreSQL schema used for sign-in. The new user can sign in and reach the dashboard. |

## Benchmark and recovery

| ID | Test | Steps | Expected result |
| --- | --- | --- | --- |
| DB-11 | Benchmark database guard | On the disposable instance, run `07_generate_records.sql` while connected to `dine_n_brew`. Record the message and check the bookings count before and after. | The script rejects the wrong database and leaves the count unchanged. |
| DB-12 | Generate one million bookings | On an empty `dine_n_brew_benchmark_db` with the core schema and three seeded packages, run `07_generate_records.sql`. Check the count using `SELECT COUNT(*) FROM public.bookings WHERE record_source = 'generated';`. | The insert commits exactly 1,000,000 generated bookings. Every row satisfies the status constraint and references an existing package. |
| DB-13 | Compare query plans before and after indexing | After DB-12, run `08_performance_before_index.sql`, then `09_indexes.sql`, then `10_performance_after_index.sql` on the same data. Save the plans, execution times, and buffer counts for the matching queries. | The indexes are created. Before and after plans are available for the same workloads, with the access paths and measured changes documented. |
| DB-14 | Streaming replication and failover | On a disposable primary and standby, follow the backend team's replication setup. Verify that a new test booking replays on the standby. Stop the test primary, promote the standby, reconnect the test app, and submit another test booking. | The standby receives the first booking. After promotion, the app can read it and commit a new booking on the promoted server. |
