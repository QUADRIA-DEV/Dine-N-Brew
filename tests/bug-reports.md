# PostgreSQL bug reports

## Database creation uses a different name from the application setup

**Status** Code review finding. Related test case `DB-01`.

### Description

`00_create_database.sql` creates `dine_n_brew_db`. `run_all.sql` checks for `dine_n_brew`, which is also the database targeted by `06_roles_and_permissions.sql`. The QA run created `dine_n_brew` manually before running `01`–`05`.

### Checklist

- [ ] Use the same main database name throughout the setup scripts.
- [ ] Reproduce the `00` to `run_all` path on a fresh PostgreSQL instance and verify the corrected setup.

## Permissions setup fails when `dnb_app` is missing

**Status:** Retest Passed (Docker). Related test case `DB-04`.

### Description

In the original manual pgAdmin run, `01`–`05` completed on `dine_n_brew`. Running `06_roles_and_permissions.sql` without provisioning `dnb_app` first returned `ERROR: role "dnb_app" does not exist` (`SQLSTATE 42704`). Evidence is recorded in the [QA results](test-results.md#postgresql-setup).

### Resolution

The Docker initializer creates `dnb_app` and `dnb_admin_app` before running `06_roles_and_permissions.sql`, then grants them `dnb_public` and `dnb_admin` membership respectively. The manual pgAdmin setup requires `dnb_app` to exist before running `06`.

### Retest

Passed on December 14, 2026, on the Docker PostgreSQL 17 instance. Initialization completed, both app roles inherited their expected grants, and `dnb_app` could read the public package view and execute `sp_create_booking`. Audit log access was granted to `dnb_admin_app` and denied to `dnb_app`. The manual pgAdmin path was not rerun.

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

---

# Booking and form validation findings

## Booking form accepts numeric characters in the customer name

**Status** Observed during testing; requirement confirmation pending. Related test case `VAL-01`.

### Description

The customer name field accepted `Jen 000`. The form allowed the customer to submit the booking request, and the request was successfully created with a Pending status.

The expected validation rule needs confirmation from the team/client before this is classified as a confirmed defect. Names can legitimately contain characters such as hyphens and apostrophes, so validation should not reject all non-letter characters indiscriminately.

### Steps to reproduce

1. Open the customer booking page.
2. Enter `Jen 000` in the name field.
3. Complete the other required fields with valid values.
4. Submit the booking request.

### Actual result

The form accepts the name and submits the booking request successfully.

### Expected result

If the team/client confirms that numeric characters are not allowed in customer names, the form should display a clear validation message and prevent submission. The backend should enforce the same approved rule.

### Checklist

- [ ] Confirm the accepted name format with the team/client.
- [ ] If numeric characters are disallowed, add frontend validation and matching backend validation.
- [ ] Retest valid names containing spaces, hyphens, and apostrophes.

**Suggested assignment:** Frontend and Backend. Frontend for immediate feedback; Backend for server-side enforcement.

---

# Booking availability bug reports

## System accepts a booking request for an already-confirmed date and time

**Status** Reproduced during testing. Related test cases `BOOK-04` and `BOOK-05`. **Suggested priority: High.**

### Description

An existing booking was confirmed through the admin side. After that confirmation, another customer was still able to submit a booking request using the same date and time. The second request was successfully saved with a Pending status.

This may result in conflicting bookings. The customer-facing booking flow should check availability before saving a request, and the backend must enforce the availability rule so that requests cannot bypass the check.

The expected rule that a Confirmed booking exclusively blocks the selected slot must still be confirmed by the team/client. The team should also clarify whether bookings block only an exact matching start time or overlapping event durations.

### Steps to reproduce

1. Submit a booking request for a selected date and time.
2. Open the Admin Dashboard.
3. Change the first booking's status to Confirmed.
4. Return to the customer booking page.
5. Submit another booking request using the same date and time.
6. Check the second request in the Admin Dashboard.

### Actual result

The second booking request is accepted and saved with a Pending status even though an existing booking for the same date and time is already Confirmed.

### Expected result

Once the team/client confirms the slot-exclusivity rule, the system should identify the occupied slot and prevent the conflicting request from being saved. The customer should see a clear message explaining that the selected date and time is unavailable and should be asked to choose another schedule.

The backend must perform the availability check before inserting the booking. It should also protect against conflicting requests submitted at nearly the same time.

### Evidence

- Screenshot 1: Shows the successful submission of the first booking request, which was subsequently confirmed by the admin.
- Screenshot 2: Shows the existing Confirmed booking in the Admin Calendar and the second booking request, submitted for the same date and time, that was still accepted with a Pending status.

### Checklist

- [ ] Confirm which booking statuses reserve or block a time slot.
- [ ] Confirm whether availability is based on exact date/time matches or overlapping event durations.
- [ ] Check availability before saving a new booking request.
- [ ] Display an unavailable-slot message on the customer booking page.
- [ ] Enforce the availability rule on the backend, not only in the frontend.
- [ ] Prevent concurrent requests from creating conflicting bookings.
- [ ] Verify that cancelled or rejected bookings release the slot according to the agreed rules.
- [ ] Retest `BOOK-04` and `BOOK-05`.

**Suggested assignment:** Frontend and Backend. Frontend for availability feedback and preventing selection of unavailable slots; Backend/Database for authoritative availability checks and protection against concurrent conflicting requests.

---

# Form validation enhancements

## Contact Number field does not provide an immediate input-length restriction

**Status** Enhancement observed during testing. Related test case `VAL-10`. **Suggested priority: Medium.**

### Description

The Contact Number field allows the user to type more than the required 11 digits. The existing submission-level validation catches the invalid length when the user submits the form, so the issue is an opportunity to improve input guidance and user experience rather than a failure of the final submission check.

### Actual result

The field accepts more than 11 digits while typing. The invalid length is caught when the form is submitted.

### Expected improvement

The field should prevent additional digits after the accepted limit or immediately indicate that the input exceeds the 11-digit requirement. Submission-level validation should remain in place as a safeguard.

### Checklist

- [ ] Add an input-length limit or immediate feedback for entries exceeding 11 digits.
- [ ] Keep submission-level validation.
- [ ] Verify valid 11-digit contact numbers and invalid shorter or longer values.

**Suggested assignment:** Frontend, with existing Backend validation retained and verified.

## Number of Guests field allows negative values while typing

**Status** Enhancement observed during testing. Related test case `VAL-11`. **Suggested priority: Medium.**

### Description

The Number of Guests field allows a negative value, such as `-5`, to be entered while typing. The existing submission-level validation catches invalid values when the form is submitted. Earlier feedback or input prevention would make the form clearer and reduce avoidable submission errors.

### Actual result

The field allows a negative number to be entered before submission. Submission validation catches invalid guest counts.

### Expected improvement

The field should prevent negative values or immediately show that only positive whole numbers are accepted. Submission-level validation should remain in place as a safeguard.

### Checklist

- [ ] Set the minimum accepted guest count to 1.
- [ ] Prevent negative values or provide immediate validation feedback.
- [ ] Continue rejecting zero, decimals, and values outside the supported range.
- [ ] Retain submission-level validation.
- [ ] Verify valid and invalid guest-count boundary values.

**Suggested assignment:** Frontend, with existing Backend validation retained and verified.
