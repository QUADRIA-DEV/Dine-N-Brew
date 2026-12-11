# Administrator dashboard

Initialize the database, import the package catalog, and create an account using the [README setup](../README.md#local-installation). Then open `/admin/login.php`. The administrator pages use the same database as the public form.

## Review requests

| Screen | What it shows |
| --- | --- |
| Dashboard | Total requests and counts for Pending, Confirmed, and Completed bookings. |
| Booking Management | Newest requests first, 20 per page. Search by customer name, phone number, or numeric reference. Combine search with status, preferred date, or submission date filters. |
| Booking details | Customer and contact information, preferred schedule, special requests, and the linked package’s current price and inclusions where available. The displayed price is a catalog value. |

Preferred schedules and displayed submission times use Philippine time. Submission date filters match a Philippine calendar day. The application interprets stored creation timestamps as UTC. [Database connectivity](technical-documentation.md#database-connectivity)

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

## Verification

The checked-in backend test checks `listBookings()` retrieval. Stage 1 also ran an HTTP walkthrough on an isolated SQLite database. It checked sign-in and logout, account lockout, dashboard counts, details, search, combined filters, pagination, all allowed status changes, and rejection of a stale update. The [README walkthrough](../README.md#testing) reproduces the core booking and confirmation flow.
