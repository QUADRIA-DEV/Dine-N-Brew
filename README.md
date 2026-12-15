# Dine N’ Brew

Dine N’ Brew is a café website and package booking system for a business in Sto. Tomas, Batangas. Customers can explore the café and its catering packages, then submit a request with a preferred date and time. Staff review requests in the administrator dashboard.

## Main modules

| Module | What it does |
| --- | --- |
| Café homepage | Shows the café menu, photos, location, and links to offers and booking. |
| Offers and packages | Displays the three confirmed catering quotations and links eligible packages to the booking form. |
| Package booking | Validates customer details and saves each new request as **Pending** with a reference number. Walk-in visits do not require this form. |
| Administration | Provides sign-in, booking counts, search and filters, booking details, and status changes. |

## Technology stack

The team runs PHP 8.3 on Apache with PostgreSQL 17 through Docker Compose. The frontend uses locally hosted Bootstrap, custom CSS, and vanilla JavaScript. PHP sessions hold form tokens and administrator sign-in state. PDO handles the PostgreSQL connections.

## Repository structure

| Path | Contents |
| --- | --- |
| [`public/`](public/) | Web document root with customer pages, `admin/`, `api/`, and static `assets/`. |
| [`src/`](src/) | Booking, catalog, and administrator logic, plus shared PHP includes. |
| [`config/`](config/) | PDO connection configuration. |
| [`database/`](database/) | PHP application schema, package catalog JSON, and PostgreSQL coursework scripts. |
| [`scripts/`](scripts/) | Schema initialization, package import, and administrator account creation. |
| [`storage/`](storage/) | Application storage outside the web root. |
| [`tests/`](tests/) | Executable PHP checks and historical manual test notes. |
| [`documentation/`](documentation/) | Architecture, requirements, and module guides. |

## Docker installation

The team's browser URL is [http://localhost:8090/](http://localhost:8090/). Apache serves the project's `public/` directory at the URL root. Use [Booking](http://localhost:8090/booking.php) and [Admin Login](http://localhost:8090/admin/login.php).

On a fresh checkout, create the Git-ignored `.env.docker` from `.env.docker.example`, replace the placeholders, and start Docker Compose. Keep your existing `.env.docker` when updating a local installation. [First-time Docker setup](documentation/docker-setup.md#first-time-setup)

### Database setup

First-time Docker startup creates the local PostgreSQL database and seeds the catalog and administrator account. Existing installations retain their records in the `postgres_data` volume. Apply SQL upgrades only when a release calls for one. [Database upgrade instructions](documentation/docker-setup.md#updating-an-existing-database)

### Final DBA backups

The public sanitized final database is available in both PostgreSQL custom and plain SQL formats under [`database/`](database/). Both files are tracked with Git LFS; run `git lfs pull` after cloning. The archive contains synthetic public-safe values, 1,000,000 generated bookings, and the required database objects. Cluster-level roles and passwords must be created separately before restoring. See [backup and restore instructions](docs/DATABASE_BACKUP_RESTORE.md).

### Update the Docker URL on an existing installation

With the existing database service running, open PowerShell in the project folder.

```powershell
git pull --ff-only origin main
docker compose --env-file .env.docker up -d --build --force-recreate --no-deps web
docker compose --env-file .env.docker ps
```

Replace old Docker bookmarks that contain `/public/`. The XAMPP mapping is documented separately. [Docker update and XAMPP notes](documentation/docker-setup.md#updating-an-existing-docker-installation)

## Testing

These PostgreSQL checks are read-only and refuse to run without explicit isolation. Configure a separate disposable PostgreSQL service, a database and user named `dnb_test_*`, all five `DNB_TEST_DB_HOST`, `DNB_TEST_DB_PORT`, `DNB_TEST_DB_NAME`, `DNB_TEST_DB_USER`, `DNB_TEST_DB_PASSWORD` settings, and `DNB_TEST_ISOLATED=1`. Use credentials with no access to the application database. The checks never load `.env`, run imports, or verify writes. Do not point them at an existing application database.

Run `php tests/booking-validation.php` for database-free booking regressions.

From the project root, after configuring the isolated database:

```sh
php tests/booking-backend.php
php tests/offers-catalog.php
```

Use an evaluation database for the browser walkthrough.

1. Open **Offers** and select **Book This Package**. Check that the form preselects the package.
2. Submit sample details for a future date. Record the request number shown with the **Pending** status.
3. Sign in as the administrator. In **Booking Management**, search by that number and choose **View details**.
4. Select **Confirm booking** and confirm the action. Reload the page and check that the status is **Confirmed**.

See the evidence for each requirement in the [traceability matrix](documentation/requirements-traceability.md) and the [historical test notes](tests/test-results.md).

## Third-party dependencies and licenses

| Dependency | Repository evidence |
| --- | --- |
| Bootstrap 5.3.9 JavaScript and accompanying CSS | Locally hosted in [`public/assets/vendor/bootstrap/`](public/assets/vendor/bootstrap/). The JavaScript exposes the version and the bundled [`LICENSE`](public/assets/vendor/bootstrap/LICENSE) contains the MIT license. [Bootstrap usage](documentation/technical-documentation.md#bootstrap-integration) |
| Local font files | The embedded metadata identifies the SIL Open Font License for Barlow Condensed, Source Sans 3, Anton, DM Sans, and Nunito, and Apache License 2.0 for Permanent Marker. The active stylesheet uses Barlow Condensed and Source Sans 3. The repository contains the font binaries in [`public/assets/fonts/`](public/assets/fonts/) with no accompanying font license files. |
| Google Maps | The homepage embeds a remote map. It requires browser access to Google Maps. [Homepage source](public/index.php) |

The repository has no project-wide license file.

## Documentation

- [Technical documentation](documentation/technical-documentation.md)
- [Requirements traceability](documentation/requirements-traceability.md)
- [Administrator dashboard](documentation/admin-dashboard.md)
- [Package booking implementation](documentation/booking-implementation.md)

### Restricted booking deletion upgrade

For existing databases, apply before deploying these booking action changes:

```sh
docker compose --env-file .env.docker exec -T db psql -U postgres -d dine_n_brew -f /database/upgrades/20261215_restricted_booking_deletion.sql
```

This rerunnable upgrade changes procedures and their existing grants, with no schema or existing-record changes. Pending bookings may be cancelled; active Pending and Confirmed bookings may be edited; only Cancelled and Completed bookings may be archived. Existing confirm, reject, complete, and restore workflows remain available. Permanent deletion supports every status through the detail page's Advanced actions menu, a warning, and current-password verification using the existing account lockout policy. A single-use session challenge expires after five minutes. Feedback and audit rows survive via existing `ON DELETE SET NULL` relationships; deleted bookings leave historical booking reports. Existing audit triggers retain the deleting administrator, booking reference, action, and timestamp.
