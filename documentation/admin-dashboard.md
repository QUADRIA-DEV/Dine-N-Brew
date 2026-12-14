# Administrator dashboard

Follow the Docker setup to initialize a new database with the catalog and a local administrator. Then open the admin sign-in at `http://localhost:8090/admin/login.php`. The administrator pages use the same database as the public form. [Docker setup](docker-setup.md#first-time-setup)

## Review requests

| Screen | What it shows |
| --- | --- |
| Dashboard | Total requests and counts for Pending, Confirmed, and Completed bookings. |
| Booking Management | Newest requests first, 20 per page. Search by customer name, phone number, or numeric reference. Combine search with status, preferred date, or submission date filters. |
| Booking details | Customer and contact information, preferred schedule, special requests, and the linked package’s current price and inclusions where available. The displayed price is a catalog value. |

Preferred schedules and displayed submission times use Philippine time. Submission date filters match a Philippine calendar day. The application interprets stored creation timestamps as UTC. [Database connectivity](technical-documentation.md#database-connectivity)

## Booking reports

`/admin/reports.php` is administrator-only and read-only. By default it includes
all event dates and statuses, including archived actual bookings, and excludes
generated records. Start/end dates filter `preferred_date` inclusively. Applying
filters resets pagination; Reset restores all dates and statuses. Records are
ordered by event date/time and ID, with 20 per page.

Counts, financial cards, status bars and records use the same filtered SQL source
in a read-only repeatable-read snapshot. All five statuses are filterable; legacy
`Declined` records count as `Rejected`. The chart shows Confirmed, Pending and
Cancelled as shares of all matching bookings, with other statuses identified.

Financial values sum the linked package's current `base_price` once per booking.
The schema has no booking-price snapshot or payment records, so these values are
neither historical agreed charges nor collected revenue. Unknown prices display
as unavailable and are excluded from sums with explicit counts. Zero matching
bookings display zero value. No price is inferred from JSON, guest counts or
missing relationships.

Run `php tests/booking-reports.php` for database-free filter/currency checks.
Its optional `verifyBookingReportDatabase(PDO)` and
`verifyBookingReportFixtures(PDO)` functions use read-only transactions to check
actual records and SELECT-only fixtures respectively; neither initializes a
database, inserts records, or executes migrations. Write operations are not part
of report verification.

## Change a status

Open **View details**, choose an available action, and review the confirmation panel before saving.

| Current status | Allowed next status |
| --- | --- |
| Pending | Confirmed or Rejected |
| Confirmed | Cancelled or Completed |
| Rejected, Cancelled, or Completed | No further transitions |

Saving updates the existing booking only if its status still matches the one shown when the action was chosen. If another administrator has already changed it, the page displays feedback and the current status. Status updates are recorded in the database. Customer contact happens outside the dashboard.

## Sign-in and migration behavior

The administrator session expires after 30 minutes of inactivity or eight hours from sign-in. Eight failed attempts for an existing account within its 15-minute failure window lock that account until the window ends. Use **Log out** to end the session. PHP marks the session cookie Secure when the request runs over HTTPS.

The [schema initializer](../scripts/init_database.php) creates the administrators table and updates the legacy booking status constraint where applicable. It converts `Declined` to `Rejected` and preserves existing references, submission timestamps, and package links in the migration paths. The admin list and dashboard counts also map legacy `Declined` records to Rejected. For server database setup, see [database connectivity](technical-documentation.md#database-connectivity).

## Pending data integrations

**Audit Logs.** The page keeps its filters and comparison drawer and displays an unavailable state until a browser-accessible feed exists. Provide an admin-only, read-only JSON source. The existing loader accepts an array with these fields per record: `audit_id`, `booking_reference`, `admin_id` (nullable), `action`, `action_at` (ISO 8601 with a timezone), and `old_values` and `new_values` (JSON objects or null). Return an empty array when no records exist. The current filters use booking reference, action, and Philippine date against the full array. For a paginated feed, coordinate server-side filters and pagination so results cover all matching records.

**Booking Calendar.** The current source, `/admin/bookings.php?preferred_date=YYYY-MM-DD`, accepts one date and returns paginated HTML. Provide an admin-only, read-only JSON endpoint accepting inclusive `from` and `to` dates in `YYYY-MM-DD` format, interpreted as Philippine calendar dates. Each booking should include `id`, `booking_reference`, `full_name`, `preferred_date`, `preferred_time` (local `HH:mm`), and `status`. Return an empty array when no bookings match. If the response is paginated, include continuation metadata so the calendar can retrieve the full range. The current day-by-day request flow remains in use until the range source is available.

## Verification

The checked-in backend test checks `listBookings()` retrieval. Stage 1 also ran an HTTP walkthrough on an isolated SQLite database. It checked sign-in and logout, account lockout, dashboard counts, details, search, combined filters, pagination, all allowed status changes, and rejection of a stale update. The [README walkthrough](../README.md#testing) reproduces the core booking and confirmation flow.
