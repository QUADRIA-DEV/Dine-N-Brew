# Package booking implementation

The public form accepts requests for active, bookable packages. Customers can walk in for ordinary café visits. A package request records the preferred schedule and starts as **Pending** for staff review. The form displays the saved request number on success. [Booking page](../public/booking.php)

## Publish and select packages

On a fresh Docker volume, the initializer loads the three confirmed party packages from the PostgreSQL seed script. Existing Docker volumes retain their package records, which administrators can manage from the dashboard. The Docker booking URL is `http://localhost:8090/booking.php`. [Docker database setup](../README.md#database-setup) · [PostgreSQL seed data](../database/02_seed_data.sql)

The offers page reads published package details through [`src/packages.php`](../src/packages.php). The booking form selects rows with `is_active = 1` and `is_bookable = 1` through [`src/bookings.php`](../src/bookings.php). A link to `booking.php?package_id=<id>` preselects a matching package and the customer can change it. If there are no eligible packages, the form is disabled and directs the customer to call the café.

## Form and calendar

- The form collects a name, Philippine mobile number, package, preferred date and time, and guest count. Email and special requests are optional. A package-defined purpose takes precedence. If the package has no purpose, the customer supplies one.
- The JavaScript calendar changes months and synchronizes its selection with the form. Its cutoff comes from the server’s current date in `Asia/Manila`. The page also provides hour, minute, and AM/PM controls. Without JavaScript, customers use native date and time fields.
- The server validates text lengths, date and time formats, the date cutoff, and a positive whole guest count. The date-status map is empty, so the calendar’s **Available** label identifies a selectable date. The form does not check booked time slots, opening hours, or capacity. Staff review the requested schedule separately.

## Submission and persistence

[`booking.js`](../public/assets/js/booking.js) submits the form to [`api/submit_booking.php`](../public/api/submit_booking.php). With JavaScript disabled, the form posts to `booking.php`. Both paths validate the session token and form key and call `submitPackageBooking()`.

The browser disables the submit button while saving and retains values when saving fails. A unique submission key prevents a second stored request on retry. A valid retry with matching data returns the original reference. Reusing the key with changed valid data receives a conflict response. The receipt displays the initial Pending status. Staff see the current status in the [administrator dashboard](admin-dashboard.md).

## Verification

Run the [two PHP checks](../README.md#testing) to exercise validation, persistence, retries, package import, and catalog eligibility on SQLite. The [traceability matrix](requirements-traceability.md) maps those checks and the recorded browser observations to the booking requirements.

## Customer feedback integration

The booking page displays the website-experience form after the existing booking submission succeeds. The catering invitation page is `/feedback.php#token=<opaque-invitation>`. The catering rating stays hidden until the server verifies that the invitation belongs to a completed booking.

The frontend uses the existing feedback types `user_experience` and `party_package_experience`. To connect the public forms, the backend needs to provide these contracts:

- Return a short-lived, booking-scoped `feedback_token` on a successful booking response for both HTML and JSON submission paths.
- After a booking is marked Completed, issue or activate a unique opaque catering invitation scoped to that booking and deliver the link through the contact channel on file. Opening the link does not require login or consume the invitation.
- Configure `data-feedback-eligibility-url` on the catering container with a same-origin POST URL accepting JSON with `token` and `feedback_type`. Respond with `{"eligible":true,"status":"Completed","submitted":false}` only when the invitation is valid, the event is Completed, and no catering response has been saved. Otherwise return a JSON `code` of `event_not_completed`, `invalid_invitation` (including expiration), or `already_submitted`. This check must not change eligibility.
- Configure `data-feedback-submit-url` on the shared container with a same-origin POST URL accepting JSON with `token`, `feedback_type`, `rating` (integer 1–5), and `message` (empty string or a comment). Derive the booking, package, and customer from the token. Recheck eligibility and save one response per booking and feedback category atomically, so simultaneous requests and retries cannot create a duplicate. Return `{"success":true}` only after persistence, or HTTP 409 with `{"code":"already_submitted"}` when a response already exists. Return the relevant code for invalid invitations and bookings that are no longer eligible. The frontend shows a retry message for unexpected errors.
- Both endpoints should return non-cacheable JSON. The existing validator requires a non-empty message and needs to be reconciled with the optional-comment requirement by the backend developer.

Both URLs are intentionally unconfigured until public endpoints exist. The frontend does not persist ratings or display a submission confirmation in the meantime.

## Administrator-managed date availability

Issue #27 extends the existing calendars and `api/get_availability.php`.
Recurring holiday definitions now live only in PHP (`recurringBookingHoliday`),
shared by validation and the availability response; JavaScript contains no
hardcoded closure dates. Both public and admin calendars fetch restrictions for the displayed
month with `Cache-Control: no-store`. Refreshing reads current administrator
closures and active Confirmed booking dates. Existing recurring holidays and
Philippine past-date checks remain independent restrictions.

The dashboard mini-calendar links to the existing Booking Calendar with its
selected date. Its date-availability panel uses the authenticated,
CSRF-protected `api/manage_availability.php` endpoint. Block/restore require
confirmation. A reason is optional; Other permits a custom description. The
backend also accepts other reason text rather than restricting stored categories
to the UI suggestions. Duplicate blocks return 409 without overwriting reasons.

`src/booking_availability.php` owns date validation, monthly reads and closure
writes. `database/availability.sql` provides final transactional enforcement.
`src/bookings.php` maps the database's `P2701` unavailable-date error to a
customer-friendly 422 field error. Existing Pending submissions and idempotent
submission-key handling are retained. Public responses contain dates and source
state only, never customer details, administrator IDs, or private descriptions.

See `database/upgrades/README.md` for migration order and permissions.

Verification commands:

```sh
php tests/booking-availability.php
# Database integration runs as postgres, uses application roles internally,
# and rolls back all temporary bookings, closures and audit entries.
docker cp tests/booking-availability.sql dine-n-brew-db-1:/tmp/dnb-availability-test.sql
docker compose --env-file .env.docker exec -T db psql -U postgres -d dine_n_brew -f /tmp/dnb-availability-test.sql
```

The SQL check refuses to use its reserved date if that date already has records.
As with other PostgreSQL insertion tests, sequence counters can advance even
when test rows are rolled back. No booking or closure records are left behind.
