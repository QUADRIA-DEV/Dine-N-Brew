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

## Booking name validation

**Status** Fixed in the booking form. The PHP validator still checks name length only. Related test case `VAL-01`.

### Description

In the original run, `Jen 000` was accepted and created a Pending booking. The updated form blocks digits and unsupported symbols while allowing letters, accents, spaces, hyphens, apostrophes, and periods.

### Checklist

- [x] Add the accepted-character rule to the browser form.
- [ ] Apply the same rule to direct booking requests on the backend.

## Blank booking email passed the original PHP validation

**Status** Fixed in the PHP validator. The direct HTTP regression is pending. Related test cases `VAL-03` and `EMAIL-05`.

The original validator check accepted a blank email. The current PHP validator requires an email address. The direct HTTP regression for omitted, blank, and whitespace-only email remains pending. [Booking email cases](test-cases.md#booking-emails)

---

# Booking availability bug reports

## Customers can book a date that already has a confirmed booking

**Status** Calendar fix verified in local Docker on December 15, 2026. Isolated Playwright also verified a stale submission with a different start time. The original-start-time variant and concurrent approval remain for regression. Related cases `BOOK-04`, `BOOK-05`, and `BOOK-11`.

### Description

An existing booking was confirmed through the admin side. After that confirmation, another customer was still able to submit a booking request using the same date and time. The second request was successfully saved with a Pending status.

This may result in conflicting bookings. The customer-facing booking flow should check availability before saving a request, and the backend must enforce the availability rule so that requests cannot bypass the check.

The agreed rule is one client per day. A confirmed booking reserves the full event date in Philippine time, regardless of start time or package.

### Steps to reproduce

1. Submit a booking request for a selected date and time.
2. Open the Admin Dashboard.
3. Change the first booking's status to Confirmed.
4. Return to the customer booking page.
5. Try selecting the confirmed date in the calendar. Submit another request for that date if it is still selectable.
6. Check the second request in the Admin Dashboard.

### Original result

The confirmed date remains selectable. In the reproduced case, a second request for the same date and time was saved as Pending.

### Expected result

The customer calendar should gray out the entire confirmed date and prevent selection by mouse or keyboard. The backend should reject requests for that date, including submissions from a calendar opened before the confirmation, and prevent two concurrent confirmations for the same date.

### Evidence

- Screenshot 1: Shows the successful submission of the first booking request, which was subsequently confirmed by the admin.
- Screenshot 2: Shows the existing Confirmed booking in the Admin Calendar and the second booking request, submitted for the same date and time, that was still accepted with a Pending status.

### Checklist

- [x] Verify that confirmed dates are disabled and skipped by keyboard navigation.
- [x] Verify that a stale request with a different start time receives a date conflict.
- [ ] Retest a stale request with the original start time and concurrent approvals from separate sessions.

**Suggested assignment:** Frontend for the calendar and availability message. Backend/Database for enforcement and concurrent confirmations.

## Same-date pending requests stayed pending after approval

**Status** Verified for new approvals on December 15, 2026. Related cases `BOOK-12` and `EMAIL-07`.

In the original local run, the Dec 16 booking was approved before the auto-rejection routine was installed. Four already-pending requests remained pending at that point. Once the routine was installed, approving one of three isolated same-date requests declined both peers. Mailpit captured exactly one date-unavailable email for each declined recipient and one approval for the confirmed recipient. The tester also confirmed the automatic email in local Docker.

Automatic rejection runs during approval. Existing conflicts from before the deployment were outside the retest.

## Restoring an archived Declined booking fails on a confirmed date

**Status** Reproduced on `b007ffd` with managed availability installed. Related case `BOOK-15`.

1. Use a test date with a Confirmed booking and a separate Declined booking.
2. Archive the Declined booking.
3. In Archived Bookings, open its Actions menu and confirm **Restore booking**.

The app shows “That booking action could not be completed.” The Declined record stays archived. The database raised `P2701` during restore. The availability trigger rechecks the date when `is_archived` changes. An otherwise equivalent open-date control restored successfully.

The Declined record should return to the active list with its original status. The confirmed booking should continue to block new requests for that date.

---

# Form validation enhancements

## Contact number formatting only happened at submission

**Status** Fixed in the booking form. Related test cases `VAL-02`, `VAL-05`, and `VAL-10`.

### Description

The old field allowed an overlong number while typing. The updated field displays a `+63` prefix, formats the ten local digits as the user types or pastes, and rejects invalid edits immediately. Submission validation still checks the full number.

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
