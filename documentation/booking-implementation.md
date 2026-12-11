# Package booking implementation

The booking page is `public/booking.php`. Ordinary café visits are walk-in friendly. This page accepts requests for configured, active, bookable packages. New requests are always Pending; dates and times are preferences, and submission never blocks dates.

## Storage and setup

The repository's database config, schema, booking helpers, API, and admin pages were empty when this feature was implemented. The minimal `packages` and `bookings` schema therefore introduces the first persistent booking storage, rather than duplicating existing tables.

Local development uses PDO SQLite at `storage/dine-n-brew.sqlite`, outside the public document root. It initializes the schema automatically. Database files are ignored by Git. Test bookings are never seeded. The confirmed client package catalog is published through the explicit import command described below.

To use PostgreSQL or MySQL, export `DB_DSN`, `DB_USER`, and `DB_PASSWORD` in the PHP server environment, then run:

```sh
php scripts/init_database.php
```

The initializer translates identity-column syntax for the selected driver and creates missing tables without deleting records. The `.env.example` file documents variable names; the application reads process environment variables and does not load `.env` automatically. The database user needs schema creation privileges for initial setup, and normal read/insert privileges afterward.

Configure actual client-confirmed packages in `packages`. Required values are `name` and `booking_purpose`; a blank purpose asks the customer to provide one. Descriptions are optional. Both `is_active` and `is_bookable` must be 1 before a package appears. Never mark unconfirmed offers bookable. Link confirmed packages using `booking.php?package_id=<database ID>`; the selection remains editable. The confirmed party-package quotations are now supplied in `database/party-packages.json`; publish them using the import command below.

## Request flow

The form submits asynchronously to `public/api/submit_booking.php`. Without JavaScript it posts to `booking.php` and uses the same validation and persistence function. Required fields, Philippine mobile format, optional email, positive whole guest counts, date/time validity, past dates, package eligibility, and text lengths are checked server-side. Dates use Asia/Manila. No opening-hours or availability rules have been invented.

Session CSRF tokens protect submissions. Per-form keys are unique in the database, so repeated submissions return the existing reference and changed payloads cannot reuse a submitted key. The interface disables submission while saving, preserves values after errors, and displays success only after persistence succeeds. Request bodies, customer names, and contact details are not included in public error messages.

`src/bookings.php::listBookings(PDO $db, string $status = 'Pending')` returns persisted bookings joined with package names for the admin layer. The admin dashboard, authentication, and status-management pages remain empty existing scaffolds; no unauthenticated customer-data endpoint or replacement dashboard was introduced. Verify access control before wiring this repository function into a future admin interface.

## Verification

Run backend checks with:

```sh
php tests/booking-backend.php
```

These use a temporary database and remove it afterward. Verified persistence, Pending status, admin-repository retrieval, idempotent retries, rejected key reuse, invalid field handling, and package eligibility.

Chrome tests used a second isolated database and server. They verified package preselection/change, calendar navigation and selection, phone validation, invalid package and CSRF rejection, real database-write failure with retained inputs, duplicate clicks, retries, and saved Pending records. Visual checks covered 320, 390, 768, 1024, and 1440 pixels. No overflow or JavaScript errors remained. SQLite was exercised end-to-end; PostgreSQL/MySQL adapters require testing against the intended server before deployment.

## Confirmed party packages

The client has now supplied three confirmed mobile coffee/beverage catering quotations. Run `php scripts/import_party_packages.php` after schema initialization on each deployment to publish them. The command adds the `details_json` column to an older packages table if needed, then imports the exact catalog from `database/party-packages.json` in a transaction. Existing package IDs, unrelated package rows, and booking records are preserved. Rerunning the import republishes the three confirmed packages as active and bookable; use it intentionally when applying the quotation, rather than as an automatic request-time task.

`src/packages.php` reads published catalog details for `offers.php`. Booking selection continues to use the same package rows through `bookablePackages()`. No separate booking flow was introduced. Confirmed catalog prices and inclusions live in the JSON import source and persisted `packages.details_json`, not duplicated frontend constants. Regular café promos remain unpublished because none were supplied.

Run `php tests/offers-catalog.php` to verify the legacy-schema migration, repeatable import, preserved records/IDs, exact quotations, and shared booking catalog using a temporary database.
