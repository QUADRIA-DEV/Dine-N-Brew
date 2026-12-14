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

PHP renders HTML and handles form submissions. The frontend uses locally hosted Bootstrap CSS and JavaScript, custom CSS, and vanilla JavaScript. PHP sessions hold form tokens and administrator sign-in state. PDO connects to the database. SQLite is the default and the engine used by the checked-in tests.

## Repository structure

| Path | Contents |
| --- | --- |
| [`public/`](public/) | Web document root with customer pages, `admin/`, `api/`, and static `assets/`. |
| [`src/`](src/) | Booking, catalog, and administrator logic, plus shared PHP includes. |
| [`config/`](config/) | PDO connection configuration. |
| [`database/`](database/) | PHP application schema, package catalog JSON, and PostgreSQL coursework scripts. |
| [`scripts/`](scripts/) | Schema initialization, package import, and administrator account creation. |
| [`storage/`](storage/) | Default location of the local SQLite file, outside the web root. |
| [`tests/`](tests/) | Executable PHP checks and historical manual test notes. |
| [`documentation/`](documentation/) | Architecture, requirements, and module guides. |

## Local installation

Use PHP 8.0 or later with PDO, `pdo_sqlite`, and session support. The CLI and web process need write access to `storage/` when using the default database. Use a terminal for the administrator password prompt and a browser for local review. The application serves its dependencies directly from the repository and requires no frontend build.

## Docker installation

For the shared PHP, PostgreSQL 17, and Docker Compose setup, follow [the Docker setup guide](documentation/docker-setup.md). It uses the Git-ignored `.env.docker` file created from `.env.docker.example` and initializes a separate local Docker database.

### Environment configuration

Start in the project root. With `DB_DSN` unset, PHP opens `storage/dine-n-brew.sqlite`. PHP reads the following variables from its process environment. The repository provides an example file for reference. [`.env.example`](.env.example) · [Connection configuration](config/database.php)

| Variable | Purpose |
| --- | --- |
| `DB_DSN` | PDO connection string. For a custom SQLite location, use `sqlite:` followed by an absolute path to the database file. |
| `DB_USER` | Database username for a server connection. SQLite can leave it unset. |
| `DB_PASSWORD` | Database password for a server connection. SQLite can leave it unset. |

Export any overrides before running the setup scripts and starting the web server so both use the same database. Copying the example into a `.env` file alone has no effect. The initializer has PostgreSQL and MySQL branches. Those engines require their corresponding PDO driver, an existing database, and schema privileges for setup. The checked-in tests use SQLite. [Database connectivity details](documentation/technical-documentation.md#database-connectivity)

### Database setup

Run the schema initializer followed by the catalog import.

```sh
php scripts/init_database.php
php scripts/import_party_packages.php
```

The first command uses `database/booking_schema.sql` to create `packages`, `bookings`, and `administrators` and applies the legacy booking-status migration where applicable. Back up an existing database before running a migration. The second command publishes the three confirmed packages. Reimporting reapplies the catalog values and preserves existing package IDs. If you run the numbered PostgreSQL coursework scripts, use a dedicated database because their tables have different definitions. [Catalog source](database/party-packages.json)

### Administrator account

Choose a username to pass to the account creation script. The command below uses `evaluator` as an example.

```sh
php scripts/create_admin.php evaluator
```

Usernames use 3–64 letters, digits, periods, hyphens, or underscores and start with a letter or digit. Enter and repeat a password of 12–72 bytes at the hidden prompts. The script stores a bcrypt hash. [Administrator guide](documentation/admin-dashboard.md)

### Start the local server

```sh
php -S 127.0.0.1:8080 -t public
```

Stop the server with `Ctrl+C`. If port `8080` is in use, choose another port and use it in the browser URLs. [Homepage](http://127.0.0.1:8080/) · [Offers](http://127.0.0.1:8080/offers.php) · [Booking form](http://127.0.0.1:8080/booking.php) · [Administrator sign-in](http://127.0.0.1:8080/admin/login.php)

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
