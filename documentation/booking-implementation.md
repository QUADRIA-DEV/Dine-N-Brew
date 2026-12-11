# Package booking implementation

The public form accepts requests for active, bookable packages. Customers can walk in for ordinary café visits. A package request records the preferred schedule and starts as **Pending** for staff review. The form displays the saved request number on success. [Booking page](../public/booking.php)

## Publish and select packages

Follow the [README database setup](../README.md#database-setup) to initialize the schema and import the confirmed catalog. The import reads [`database/party-packages.json`](../database/party-packages.json), adds `details_json` when missing, and creates or updates the three package records by name. An import republishes those records as active and bookable and keeps their IDs and booking links. Duplicate names matching a catalog entry cause the import to stop.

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
