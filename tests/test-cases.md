# Dine N’ Brew QA test cases

## PostgreSQL

### Scope

Test the PostgreSQL setup scripts and the application's PostgreSQL integration. The baseline for the recorded results is commit `348bc7e`.

Use a disposable PostgreSQL instance for the setup, role, benchmark, and recovery tests. Record the repository commit, PostgreSQL version, database name, client, and any roles or accounts provisioned before the run. PostgreSQL roles are shared across databases on the same instance, so a new database alone does not provide a clean role setup.

Use pgAdmin Query Tool for the individual SQL files. Run `run_core.sql` or `run_all.sql` through `psql` because they use `\ir` and `\set`. Use one core setup route per fresh database.

### Setup and access control

| ID | Test | Steps | Expected result |
| --- | --- | --- | --- |
| DB-01 | Database naming across the setup | Run `00_create_database.sql` from the `postgres` maintenance database. Connect to the database it creates and run `run_all.sql` with `psql`. | The setup accepts the database it created and proceeds to schema creation. |
| DB-02 | Core scripts execute in order | On an empty `dine_n_brew`, run `01_schema.sql` through `05_triggers.sql` individually in order. Check the Messages output after each file. | All five scripts complete. The schema, seed data, functions, procedures, and triggers are created. |
| DB-03 | Schema and seed verification | After DB-02, run `11_database_testing.sql`. Review the tables, columns, foreign keys, package rows, and counts. | `admins`, `packages`, `bookings`, and `audit_logs` exist. The schema includes the expected foreign keys, all three seeded packages are present, and the fresh core installation has no bookings or audit rows. |
| DB-04 | Role provisioning on a fresh instance | For Docker, initialize a fresh PostgreSQL instance and check the initialization log, `pg_roles`, and role grants. For the manual path, check the `dnb_app` prerequisite after DB-02, then run `06_roles_and_permissions.sql` as the setup administrator. Capture the first error if it fails. | Docker provisions `dnb_app` and `dnb_admin_app`, completes `06`, and grants `dnb_public` and `dnb_admin` membership respectively. The manual path completes `06` once its role prerequisites are provisioned. |
| DB-05 | Access as public and admin roles | After DB-04, use separate test sessions with `dnb_public` and `dnb_admin`. Check the allowed package reads and procedure calls. Attempt direct booking writes and an unauthorized read of `audit_logs`. | The public role can read the public package view and call the create procedure. The admin role can call the admin procedures. Direct booking writes and unauthorized audit reads are denied. |

### Booking procedures, triggers, and app integration

| ID | Test | Steps | Expected result |
| --- | --- | --- | --- |
| DB-06 | Create and retry a booking | In the disposable database, prepare an active, bookable test package. Call `sp_create_booking` with valid fields and a new submission key. Retry with the same key and request hash, then retry with a different hash. | The first call creates one `Pending` booking with a `DNB-` reference. The identical retry returns the same booking ID. The different hash is rejected without creating another booking. |
| DB-07 | Validate booking input | Call `sp_create_booking` with otherwise valid data and a guest count of zero. In a separate transaction, test the validation trigger as the database owner by attempting to update an existing booking with a blank contact number. | The procedure rejects the guest count and the trigger rejects the blank contact. Both attempts leave bookings unchanged. |
| DB-08 | Edit, reject, archive, and delete with audit | In the disposable database, edit and reject a `Pending` test booking as admin. Verify deletion is refused before archiving. Archive the record and then call the delete procedure. Read the audit trail as the database owner. | The edit, rejection, and archive succeed. Permanent deletion removes the archived `Rejected` record. The audit log preserves the booking reference and records the insert, updates, and delete. |
| DB-09 | Retrieve and count a rejected booking | Before deleting the DB-08 booking, call `fn_get_bookings_by_status('Rejected')`, `fn_get_bookings_by_date_range` for the test date, and `fn_get_booking_summary()`. Compare the summary with the count of `actual` bookings stored as `Rejected`. | The booking appears in both result sets and contributes one to the declined total. |
| DB-10 | Provision an administrator and sign in | Point a local PHP instance to the disposable `dine_n_brew` database. Follow the documented admin account setup. Open `/admin/login.php` and submit the new website credentials. | Account setup creates a user in the PostgreSQL schema used for sign-in. The new user can sign in and reach the dashboard. |

### Benchmark and recovery

| ID | Test | Steps | Expected result |
| --- | --- | --- | --- |
| DB-11 | Benchmark database guard | On the disposable instance, run `07_generate_records.sql` while connected to `dine_n_brew`. Record the message and check the bookings count before and after. | The script rejects the wrong database and leaves the count unchanged. |
| DB-12 | Generate one million bookings | On an empty `dine_n_brew_benchmark_db` with the core schema and three seeded packages, run `07_generate_records.sql`. Check the count using `SELECT COUNT(*) FROM public.bookings WHERE record_source = 'generated';`. | The insert commits exactly 1,000,000 generated bookings. Every row satisfies the status constraint and references an existing package. |
| DB-13 | Compare query plans before and after indexing | After DB-12, run `08_performance_before_index.sql`, then `09_indexes.sql`, then `10_performance_after_index.sql` on the same data. Save the plans, execution times, and buffer counts for the matching queries. | The indexes are created. Before and after plans are available for the same workloads, with the access paths and measured changes documented. |
| DB-14 | Streaming replication and failover | On a disposable primary and standby, follow the backend team's replication setup. Verify that a new test booking replays on the standby. Stop the test primary, promote the standby, reconnect the test app, and submit another test booking. | The standby receives the first booking. After promotion, the app can read it and commit a new booking on the promoted server. |

## Customer and admin application

Use sample data and a disposable database for live submission, login, and admin changes. A frontend preview can verify input behavior and rendering. Record those results separately from persistence and authenticated workflows.

### Input validation

Unless specified otherwise, fill the remaining required fields with valid data. The booking form requires full name, contact number, email, package, purpose, guest count, date, time, and event location. The location requires street, building, or landmark details. The venue name and special requests are optional. See `EMAIL-05` for direct-request validation of a blank email.

| ID | Scenario and input | Expected result |
| --- | --- | --- |
| VAL-01 | Type or paste `Jen 000` and `Jen @ Santos` into Full name. Then try names with accents, spaces, a period, a hyphen, or an apostrophe, such as `María J. Santos` and `Anne-Marie O'Neil`. | The booking form prevents digits and unsupported symbols and accepts letters, accented letters, and the permitted punctuation. Invalid text must not pass browser validation. |
| VAL-02 | Paste `0917ABC4567` into Contact number. | The field rejects the invalid edit and shows immediate feedback. The invalid number cannot be submitted. |
| VAL-03 | Enter `juanexample.com` as the email and try to submit. Repeat with the email blank. | The browser blocks both submissions and identifies the invalid or missing address. |
| VAL-04 | Leave the required fields blank and submit. | The form identifies the missing required fields and prevents submission. |
| VAL-05 | Submit a contact number with too few digits, such as `09171234`. | The form shows an inline Philippine mobile number error and prevents submission. |
| VAL-10 | Type a mobile number in the field with the fixed `+63` prefix. Paste `09171234567` and `+639171234567` in separate attempts, then try adding another digit. | The field formats the ten local digits as `917 123 4567` during input, normalizes supported prefixes, and rejects extra digits immediately. The submitted number is `+639171234567`. |
| VAL-06 | Enter a password below the agreed minimum in an admin account creation or password change flow. | The account form shows the applicable password requirements. Run if the team delivers that UI. |
| VAL-07 | Enter different password and confirmation values in the account form. | The account form shows a mismatch warning and prevents saving. Run if the team delivers that UI. |
| VAL-08 | Complete all required booking fields with valid values. | The form passes validation and proceeds to submission. Verify persistence separately in BOOK-01. |
| VAL-09 | Try guest counts of `-5`, `0`, `1`, `1.5`, `4`, `5`, `5000`, `5001`, and `2147483648` on the public form. | Only `5` and `5000` pass. Whole guest counts from 5 to 5,000 are accepted. |
| VAL-11 | While typing in Number of Guests, enter a negative value such as `-5`. Then attempt submission. | As a usability improvement, the field should prevent negative values or immediately indicate that only positive whole numbers are accepted. Submission-level validation must still reject invalid values. Record the current behavior separately from the expected improvement. |

### Admin authentication

The admin sign-in form uses a username and password. For credential and logout tests, use an active test account on the disposable database.

| ID | Scenario | Expected result |
| --- | --- | --- |
| AUTH-01 | Sign in with the correct username and password. | The admin reaches the dashboard. |
| AUTH-02 | Submit an incorrect password for an existing username. | Access is denied and the sign-in page shows a credentials error. |
| AUTH-03 | Submit a username that does not exist. | Access is denied with the same general credentials error as AUTH-02. |
| AUTH-04 | Submit the login form with both fields empty. | The form shows that username and password are required. |
| AUTH-05 | Open `/admin/dashboard.php` in a fresh browser session. | The app redirects to the admin login page. |
| AUTH-06 | Sign in, then click Log out. | The session ends and the app returns to the sign-in page. |
| AUTH-07 | Open the dashboard URL after signing out. | The app redirects to sign-in before displaying admin data. |
| AUTH-08 | Let a test session expire, then open a protected admin page. | The app requires sign-in again. |

### Booking management

A `Confirmed` booking reserves the entire event date in Philippine time. The rule is one confirmed client booking per day, regardless of start time or package. `BOOK-04` covers server enforcement, `BOOK-05` covers concurrent confirmations, `BOOK-11` covers the customer calendar, and `BOOK-12` covers automatic rejection.

| ID | Scenario | Expected result |
| --- | --- | --- |
| BOOK-01 | Submit a valid booking using the customer form. | One `Pending` booking is saved and the user sees its reference. |
| BOOK-02 | Submit a booking with required information missing. | The form shows the relevant validation messages and no booking is saved. |
| BOOK-03 | Enter a date before today in Philippine time. | The form rejects the past date and explains the allowed range. |
| BOOK-04 | Prepare booking forms in two fresh sessions before an admin confirms a test booking. After approval, submit one from a stale page with a different start time and the other with the original start time. | Both requests return HTTP 422 with a date-specific error and create no new `Pending` booking. Reloading the calendar shows the affected date as unavailable. |
| BOOK-05 | Prepare two pending requests for the same date at different times. Attempt to confirm them concurrently from separate admin sessions. | Exactly one confirmation succeeds. The other request becomes `Rejected` and a stale approval action cannot confirm it. |
| BOOK-06 | Confirm a `Pending` booking as admin. | The saved status becomes `Confirmed`. |
| BOOK-07 | Reject a `Pending` booking as admin. | The saved status becomes `Rejected`. |
| BOOK-08 | Cancel a `Confirmed` booking as admin. | The saved status becomes `Cancelled`. |
| BOOK-09 | Retry the same submission with the same submission key after an interrupted response. | The app returns the original booking reference and saves only one record. |
| BOOK-10 | Refresh after receiving a successful submission confirmation. | Refreshing does not create a duplicate booking. |
| BOOK-11 | Confirm the only request for a future non-holiday date. Open the customer calendar in a fresh session, then check pointer and keyboard selection for that date and an unbooked future date. | The confirmed date is grayed out and announced as unavailable. Keyboard navigation skips it and the unbooked date remains selectable. |
| BOOK-12 | Submit three requests for the same date at different times and one request for another date. Approve one of the same-date requests. | The approved request becomes `Confirmed`. Its two same-date peers become `Rejected` and show `Declined` in Admin. The other date's request stays `Pending`. Verify notification recipients in `EMAIL-07`. |
| BOOK-13 | Open the Actions menu for an active Declined sample on an open date. Archive it, open it from Archived Bookings, then open and cancel the permanent-delete confirmation. Restore the sample. | The active row offers Archive. The archived Declined row offers Restore and Delete permanently. Cancel keeps the row. Restore returns it to the active view with the same Declined status. |
| BOOK-14 | In the disposable database, try permanent deletion with a pending, confirmed, or active declined sample. Then delete an archived declined sample and inspect the audit log. | Only the archived Declined sample can be permanently deleted. Its deletion keeps the audit history. |
| BOOK-15 | With one booking confirmed and another declined on the same event date, archive the Declined sample and restore it from Archived Bookings. | The sample returns to the active list as Declined. The confirmed booking continues to block the date for new requests. |

### Managed date availability

Use a disposable database with an open future date and a separate confirmed date for changes made through the admin calendar.

| ID | Scenario | Expected result |
| --- | --- | --- |
| AVL-01 | Mark an open date unavailable with a reason and description. Open the public calendar and inspect its availability response. | The date is disabled for customers. Admin can see the reason and description. The public response includes only the date and its closure source. |
| AVL-02 | Restore an administrator closure on an open date. Repeat for a date with a confirmed booking and for a recurring holiday. | The restored open date becomes selectable. The confirmed booking and recurring holiday continue to block their dates. |
| AVL-03 | Cause the public availability lookup to return a temporary failure, restore it, and select Retry. | Dates remain disabled until the lookup succeeds. Open dates then become selectable and restrictions still apply. |
| AVL-04 | Open a customer form before an administrator closes its selected date. Try submitting the stale form and approving an existing pending request on that date. | The server rejects the new request and the approval with a date-specific error. The existing booking stays Pending. |
| AVL-05 | Request administrator availability as a guest. Try sending an availability change with an invalid session token while signed in. | The guest receives HTTP 401. The invalid token receives HTTP 403. Neither request changes the calendar. |

### Event location

| ID | Scenario | Expected result |
| --- | --- | --- |
| LOC-01 | Select a province, city, and barangay, then change cities or switch to NCR. | Dependent values reset. NCR skips the province and the address uses the new selections. |
| LOC-02 | Enter a venue name with street details blank. Then enter street details and clear the venue. Repeat with a full address longer than 255 characters. | Street, building, or landmark details are required. A blank venue is allowed. An address longer than 255 characters shows a validation error. |
| LOC-03 | Fail the local PSGC lookup, then restore it and use Retry. | The lookup error is shown and location choices become available after retry. |

### Party Package Management

| ID | Scenario | Expected result |
| --- | --- | --- |
| PKG-01 | As admin, create a party package with a name, price, description, and inclusions. Try saving with a required field blank. | Valid values are saved and shown in the admin list with the selected status. Missing required values prevent the save. |
| PKG-02 | Edit an active package's name, price, description, and inclusions. Reload Admin, Offers, and Booking. | Admin and Offers show the saved details. Booking shows the updated package and its preview. |
| PKG-03 | Deactivate a package that has an existing booking. Check Admin, Offers, and Booking. Then reactivate it. | The inactive package remains in Admin with its existing booking. It disappears from Offers and Booking, and direct requests using its ID are rejected. Reactivating it restores availability. |
| PKG-04 | Open the updated Package Management page. Open Edit for an existing package, return to the list, then open Add party package. | Edit shows the existing values and Add shows the required fields. The list presents Deactivate for active packages and Reactivate for inactive packages. |

### Feedback Management

| ID | Scenario | Expected result |
| --- | --- | --- |
| FB-01 | Submit feedback through a valid test booking's feedback invitation. Open Feedback Management and its detail page. | The submission is saved and the admin can view its category, rating, and message. |
| FB-02 | Open User Experience feedback linked to a booking. Check the list and details, and compare the package with the booking. | Both views show the booking's package. Feedback with neither a package nor a linked booking continues to show the applicable empty label. |

### Booking emails

Use local Mailpit, a disposable database, and distinct `@example.test` recipient addresses for delivery cases. For the regular Docker app, `PUBLIC_BASE_URL=http://localhost:8090` and the Mailpit inbox is `http://localhost:8025/`. `EMAIL-05` can run independently of email delivery. The café handles the contract and signing separately.

| ID | Scenario | Expected result |
| --- | --- | --- |
| EMAIL-01 | Submit a valid booking with an address that reaches the test inbox. | After the booking is saved, the inbox receives one acknowledgment with the booking reference, package, preferred schedule, and `Pending` status. |
| EMAIL-02 | Retry the same booking submission, then try a separate submission with invalid data. | The retry sends no duplicate acknowledgment. The invalid submission sends no email. |
| EMAIL-03 | Confirm a pending booking as admin. | After the status is saved as `Confirmed`, the customer receives one approval email. It includes the booking reference and says the café will send the contract separately. |
| EMAIL-04 | Repeat the confirmation request or attempt an invalid status change. | No additional approval email is sent. |
| EMAIL-05 | Attempt a booking with a blank email in the browser. Then send an otherwise valid direct booking request with email omitted or blank using a disposable database. | The browser identifies the missing email. The server returns a field validation error in both direct-request cases and creates no booking. |
| EMAIL-06 | Simulate an email delivery failure after saving a booking or confirmation. | The saved booking or status stays intact. The mail failure is recorded so it can be investigated or retried without creating another booking. |
| EMAIL-07 | Run `BOOK-12` with distinct sample addresses. Search Mailpit by each booking reference. | Each auto-declined recipient gets exactly one date-unavailable email identifying the booking and asking them to choose another date. The approved recipient gets the approval email. |
| EMAIL-08 | Mark an approved past test booking as `Completed`. Open its invitation from Mailpit. | One post-event feedback invitation reaches the original recipient. Its link opens the party-package rating form. |

### Audit logs

Use separate test admin accounts when checking actor attribution. Compare any displayed entry with the stored event for the same booking reference.

| ID | Scenario | Expected result |
| --- | --- | --- |
| LOG-01 | Confirm a pending booking. | An audit event records the confirmation and links to the booking reference. |
| LOG-02 | Change a booking status. | The event preserves the previous and new statuses. |
| LOG-03 | Edit a pending booking's schedule or guest count. | The audit event captures the before and after values for fields covered by the agreed audit policy. |
| LOG-04 | Cancel a confirmed booking. | The cancellation appears in the audit trail with its timestamp. |
| LOG-05 | Use two different admin accounts to update two bookings. | Each audit event identifies the correct administrator. |
| LOG-06 | Open Audit Logs after creating test activity. | The page displays the expected records and their date, actor, action, and booking reference. |
| LOG-07 | Attempt to modify an audit event using an app role without write permission. | The modification is denied and the stored event remains unchanged. |

### Dashboard and responsive UI

| ID | Scenario | Expected result |
| --- | --- | --- |
| UI-01 | Open the admin dashboard with no bookings. | The summary and recent-activity section show a clear empty state. |
| UI-02 | Search for a known customer name, then apply a status filter. | Results match the search and selected status. Clearing filters restores the list. |
| UI-03 | Check Home, Offers, Booking, and admin navigation at mobile, tablet, and desktop widths. | Navigation and primary controls stay usable. Validation messages remain readable beside their fields. |
| UI-04 | Scroll a long public page on mobile and desktop. Use the sticky navigation to move to another page. | The navigation stays visible at the top while scrolling and its links remain usable. |
| UI-05 | As admin, open the redesigned Dashboard and use its search and Reports link. | The Dashboard displays the seven-day booking activity chart, upcoming confirmed events, recent bookings, and calendar. Search opens matching bookings and the Reports link opens Booking Reports. |

### Booking Reports

| ID | Scenario | Expected result |
| --- | --- | --- |
| RPT-01 | Open Booking Reports with and without an admin session. | Admins can view the report. Guests are redirected to login. |
| RPT-02 | Apply a valid date range and status filter, then enter an inverted date range. | Valid filters update the displayed totals and records. An inverted range shows a validation error and preserves the filters. |
| RPT-03 | Compare report totals and values with known actual, archived, generated, and unpriced sample records. Check pagination and an empty result. | Archived actual bookings are counted, generated records are excluded, and unknown prices are identified. Pagination preserves filters and each match appears once. An empty result is explained. |

### Proposed payment workflow

These cases are planned and depend on approval of the QR and receipt workflow. Confirm the deposit amount, deadline, allowed file types and sizes, and who may review or verify payments. Track payment status independently of booking status. Use test evidence and avoid real transfers during QA.

| ID | Scenario | Expected result |
| --- | --- | --- |
| PAY-01 | Confirm a booking that requires payment. | The customer sees the approved payment instructions and QR code. |
| PAY-02 | Upload a valid test receipt. | The proof is linked to the booking and is marked awaiting verification. |
| PAY-03 | Upload a file with an unsupported format. | The upload is rejected with a clear file-type error. |
| PAY-04 | Upload a file larger than the approved limit. | The upload is rejected with a clear size-limit error. |
| PAY-05 | Open payment proof as an authorized admin and then as an unauthorized user. | The admin sees the correct proof. The unauthorized user is denied access. |
| PAY-06 | Verify a test payment after matching it to the transaction record. | The payment becomes `Verified` and an audit event records the change. |
| PAY-07 | Reject a payment proof. | The payment becomes `Rejected` and the decision is recorded. |
| PAY-08 | Open payment history for a booking with multiple attempts. | The attempts and their statuses appear in the correct order for that booking. |
| PAY-09 | Submit replacement proof after a rejection. | The new proof enters review and the earlier decision remains in history. |
