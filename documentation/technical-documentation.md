# Technical documentation

## Application structure

Each PHP file under `public/` is a web entry point served from that directory. PHP assembles the HTML, and page-specific JavaScript enhances selected interactions in the browser.

| Entry point | Responsibility |
| --- | --- |
| [`public/index.php`](../public/index.php) | Renders the café homepage, menu modal, gallery, and location. The homepage has no database queries. |
| [`public/offers.php`](../public/offers.php) | Reads and renders the published package catalog through [`src/packages.php`](../src/packages.php). |
| [`public/booking.php`](../public/booking.php) | Loads eligible packages and renders the booking form. It also processes the form directly when JavaScript is disabled. |
| [`public/admin/`](../public/admin/) | Handles administrator login and logout, dashboard counts, booking list, and booking details. |
| [`public/api/submit_booking.php`](../public/api/submit_booking.php) | Receives form data and returns JSON for asynchronous public submissions. |
| [`public/api/update_status.php`](../public/api/update_status.php) | Accepts an administrator’s status change from the booking details form. |

### Shared PHP components

| Location | Responsibility |
| --- | --- |
| [`src/includes/`](../src/includes/) | `header.php`, `navbar.php`, and `footer.php` render the public layout. `homepage.php` supplies shared links, icons, and homepage content data. `booking_session.php` manages public form tokens. `admin_header.php`, `admin_navbar.php`, and `admin_view.php` provide the admin layout and presentation helpers. |
| [`src/bookings.php`](../src/bookings.php) and [`src/validation.php`](../src/validation.php) | Load bookable packages, normalize and validate form data, and save or identify an existing booking request. |
| [`src/admin_bookings.php`](../src/admin_bookings.php) | Queries counts and booking records, validates filters, paginates results, and enforces allowed status transitions. |
| [`src/auth.php`](../src/auth.php) | Authenticates administrators, manages the named admin session, and validates admin form tokens. |
| [`src/booking_schema.php`](../src/booking_schema.php) | Applies schema and legacy status changes when invoked by the initializer. |

## Database connectivity

[`config/database.php`](../config/database.php) exposes `database()`, which reuses a PDO connection within a PHP request or CLI process. It reads `DB_DSN`, `DB_USER`, and `DB_PASSWORD` from the process environment. PDO raises exceptions, returns associative rows by default, and is configured to use native prepared statements where supported.

SQLite is the default. On connection, the application enables foreign keys, sets a five-second busy timeout, and executes the idempotent `CREATE TABLE IF NOT EXISTS` statements in [`database/booking_schema.sql`](../database/booking_schema.sql). Use the [setup scripts](../README.md#database-setup) to run version-specific migrations and import the catalog.

| Table | Role |
| --- | --- |
| `packages` | Stores names, purposes, active and bookable flags, and catalog details in `details_json`. |
| `bookings` | Links to a package and stores customer details, preferred schedule, status, unique submission key, request hash, and creation time. The numeric row ID is the request reference. |
| `administrators` | Stores unique usernames, bcrypt password hashes, and failed sign-in counters. |

`scripts/init_database.php` adapts schema SQL for PostgreSQL and MySQL and has separate migration paths for both. The checked-in tests and Stage 1 verification use SQLite. Admin submission-date filters convert Philippine calendar days to UTC ranges against `bookings.created_at`. For a server database, the connection must use UTC for generated submission timestamps to agree with those filters. The application does not set the server connection time zone.

## Request and response flow

1. Public GET requests render HTML. The offers page queries active packages and the booking page queries packages that are both active and bookable. An eligible `package_id` query parameter preselects a package.
2. The booking form carries a session CSRF token and a per-form submission key. `booking.js` sends `FormData` to `api/submit_booking.php`. The endpoint checks the method and tokens, then calls the same validation and persistence code as the direct HTML form path.
3. The API returns `201` with a new request ID, `200` with the existing ID for an identical valid retry, `403` for an invalid form session, `405` for a different HTTP method, `409` for a submission key reused with changed valid data, `422` for field or package errors, or `503` when saving fails. The direct form path renders feedback in `booking.php`.
4. Administrators sign in through a PHP form. Protected admin pages check the session before reading data. The status form posts the ID, expected status, target status, and CSRF token to `api/update_status.php`. The database update checks the expected status. A processed update redirects back to the details page with feedback stored in the session.

## Frontend assets

| Files under `public/assets/` | Role |
| --- | --- |
| `css/style.css`, `css/header.css`, `css/footer.css` | Font declarations, base branding, homepage styles, and shared public navigation and footer styles. Admin pages also load `style.css`. |
| `css/offers.css`, `css/booking.css`, `css/admin.css` | Styles for the offers page, booking form and calendar, and administrator pages. |
| `js/main.js` | Handles public section links, scrolling, and dismissal of the mobile navigation. |
| `js/calendar.js`, `js/booking.js` | Handle booking date selection, the time picker, package field updates, and asynchronous form feedback. |
| `fonts/`, `img/`, `vendor/bootstrap/` | Local font files, photographs and graphics, and third-party Bootstrap files. |

## Bootstrap integration

The vendored [`bootstrap.min.js`](../public/assets/vendor/bootstrap/bootstrap.min.js) reports version **5.3.9** through its `VERSION` getter. The accompanying [`bootstrap.min.css`](../public/assets/vendor/bootstrap/bootstrap.min.css) has no embedded version marker, so the patch version was verified from JavaScript. The vendor directory also contains the [MIT license](../public/assets/vendor/bootstrap/LICENSE).

The public and admin headers load Bootstrap CSS before custom styles. The public header loads the deferred Bootstrap script, as does the admin navigation include on pages with the sidebar. Custom CSS and JavaScript live in `public/assets/css/` and `public/assets/js/`. Page templates combine Bootstrap classes with project-specific classes.

| Bootstrap usage | Where it appears |
| --- | --- |
| Navbar and Collapse | Public navigation uses `navbar-expand-lg` and `data-bs-toggle="collapse"`. `main.js` calls `bootstrap.Collapse` to close it. [Public navbar](../src/includes/navbar.php) |
| Modal | The homepage menu image opens in a `modal` with a close control. [Homepage](../public/index.php) |
| Responsive Offcanvas | The administrator sidebar uses `offcanvas-lg` and opens from the mobile menu button. [Admin navigation](../src/includes/admin_navbar.php) |
| Forms, buttons, alerts, and table | Public and admin pages use `form-control`, `form-select`, `invalid-feedback`, `btn`, and `alert`. The desktop booking list uses `table`. [Booking form](../public/booking.php) · [Admin list](../public/admin/bookings.php) |
| Grid and utilities | Layouts use `container-fluid`, `row`, responsive `col-*`, flex and display utilities such as `d-lg-flex` and `d-none`, spacing such as `g-3`, `px-md-4`, and `mb-4`, and helpers such as `w-100` and `visually-hidden`. [Dashboard](../public/admin/dashboard.php) · [Admin list](../public/admin/bookings.php) · [Homepage](../public/index.php) |

The package panels use native HTML `<details>`. The booking date picker and status confirmation screen are custom implementations.

## Incomplete areas and documentation discrepancies

| Area | Current evidence |
| --- | --- |
| Availability and booking types | `public/api/get_availability.php`, `public/api/get_booking_types.php`, and `src/availability.php` are empty. The booking page supplies an empty date-status map to the calendar. It disables past dates and accepts preferred times for staff review. |
| Booking edits and reports | `public/api/update_booking.php` returns `401` without an administrator session and `404` with one. `public/admin/reports.php` requires sign-in and returns `404`. `src/reports.php` is empty. The dashboard displays booking counts. |
| Database coursework | PostgreSQL database creation, schema, seed data, and validation queries are in `00_create_database.sql`, `01_schema.sql`, `02_seed_data.sql`, and `11_database_testing.sql`. Use a dedicated database for those scripts. The remaining numbered SQL files, runner files, and replication guides are empty. |
| Unused assets and helper | `public/assets/css/calendar.css`, `public/assets/js/admin.js`, and `src/helpers.php` are empty. The calendar uses `booking.css` and `calendar.js`. |
| Historical test notes | The phone-only booking fallback and empty admin scaffold in `tests/test-results.md` describe earlier work. The current homepage links to the implemented booking form, and the admin pages now render and manage requests. The report remains a record of past checks. |
