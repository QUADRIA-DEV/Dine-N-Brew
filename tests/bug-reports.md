# PostgreSQL bug reports

## Database creation uses a different name from the application setup

**Status** Code review finding. Related test case `DB-01`.

### Description

`00_create_database.sql` creates `dine_n_brew_db`. `run_all.sql` checks for `dine_n_brew`, which is also the database targeted by `06_roles_and_permissions.sql`. The QA run created `dine_n_brew` manually before running `01`–`05`.

### Checklist

- [ ] Use the same main database name throughout the setup scripts.
- [ ] Reproduce the `00` to `run_all` path on a fresh PostgreSQL instance and verify the corrected setup.

## Permissions setup fails when `dnb_app` is missing

**Status** Reproduced in pgAdmin. Related test case `DB-04`.

### Description

After `01`–`05` completed on `dine_n_brew`, running `06_roles_and_permissions.sql` returned `ERROR: role "dnb_app" does not exist` (`SQLSTATE 42704`). The script grants privileges to `dnb_app`. The checked-in setup scripts do not create that role. Evidence is recorded in the [QA results](test-results.md#postgresql-setup).

### Checklist

- [ ] Provision `dnb_app` in the setup or document when and how to create it.
- [ ] Verify that `06` completes on a fresh instance and grants the intended privileges.

## Booking status differs between the schema, generator, and summary

**Status** Code review finding. Related test cases `DB-09` and `DB-12`.

### Description

The schema stores rejected bookings as `Rejected`. The benchmark generator tries to insert `Declined`, which the status constraint rejects. The booking summary also filters for `Declined`, so rows stored as `Rejected` do not contribute to its declined total.

### Checklist

- [ ] Use the schema's stored status consistently in the generator and summary.
- [ ] Verify the million-row load and confirm that a rejected booking contributes to the summary total.

## Admin account setup and sign-in use different tables

**Status** Code review finding. Related test case `DB-10`.

### Description

The documented `scripts/create_admin.php` inserts into `administrators`, while the PostgreSQL admin login reads from `admins`. Verify the documented account setup against a fresh PostgreSQL database.

### Checklist

- [ ] Align account setup with the `admins` table used for PostgreSQL sign-in.
- [ ] Verify that a newly provisioned website administrator can sign in and reach the dashboard.
