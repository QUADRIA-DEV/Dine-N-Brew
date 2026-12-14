# Quick admin CRUD Playwright check — December 15, 2026

Tested `b007ffd` in the isolated Docker QA database. **2 passed, 1 failed.**

| ID | Result | Evidence |
| --- | --- | --- |
| `PKG-04` | Passed for active-package controls and form rendering | Package Management showed Deactivate. Edit loaded populated fields and Add showed the required fields. No package changes were submitted. |
| `BOOK-11` | Passed | The public calendar disabled a confirmed date and accepted an open date selection. |
| `BOOK-13`–`BOOK-15` | Archive and delete confirmation passed. Confirmed-date restore failed. | The active Declined sample could be archived. The archived sample offered Delete permanently, and Cancel kept the sample. Restoring it failed with a generic error because the date also had a confirmed booking. An isolated SQL control restored a Declined sample on an open date. Its transaction was rolled back. Permanent deletion was not executed. |

# Full slow Docker Playwright run — December 15, 2026

The running Docker web files for administrator-managed availability matched `930c0c1`. Chromium ran headed with a 500 ms action delay on desktop and Pixel 7 emulation.

| Scope | Result | Evidence |
| --- | --- | --- |
| Full Docker desktop and mobile run | 59 passed, 11 skipped, 1 timed out | Mobile passed all 25 cases. Desktop timed out waiting for location choices in one address case. The same case passed in a targeted desktop rerun with a longer watch-mode wait. |
| Confirmed and stale booking dates | Passed on desktop and mobile | The public calendar disabled the existing confirmed date. The response mock for a stale form showed the date-specific error and retained the form. |
| Signed-in admin and Mailpit | 11 skips in the full run | Ten cases needed an admin session for the regular environment. The paired inbox case needed sample references with retained acknowledgments. Separate isolated HTTP checks passed for authenticated admin pages, package forms, invalid report filters, and recorded approval and decline statuses. The regular Mailpit inbox also contained one approval for DNB-15 and one date-unavailable email for DNB-16, each addressed to its stored recipient. |
| `AVL-01`–`AVL-05` | Targeted coverage | Isolated API checks passed for manual closures, private reasons, duplicate requests, restoration that preserves confirmed-date blocking, guest access, invalid CSRF, and past-date validation. Browser checks passed for public availability retry and admin closure and restoration. The admin panel initially stayed busy past the assertion timeout during concurrent QA runs. In the isolated rerun, it was ready about three seconds after Restore was clicked. The SQL regression covered blocked requests and approvals on closed dates. |

# Booking availability and Mailpit verification — December 15, 2026

The local Docker web build was based on `b82120d` with its existing booking-calendar changes. The tester confirmed that a newly approved booking blocks its full date in the public calendar and that automatic booking email works. The individual notification checks below used Playwright, a disposable Docker database, and local Mailpit.

| ID | Result | Evidence |
| --- | --- | --- |
| `BOOK-11` | Passed in local QA and isolated Playwright | A newly confirmed date was unavailable in the public calendar even when it had a single request. In the isolated scenario, keyboard navigation skipped the blocked date and an open date remained selectable. |
| `BOOK-04` | Passed for a stale form with a different start time | Isolated Playwright received HTTP 409 on the earlier local build. In the managed-availability build, the isolated PostgreSQL test verified the new date-conflict code and that the blocked request was not saved. The stale same-start-time browser variant remains pending. |
| `BOOK-05` | Pending | A true concurrent approval from separate sessions still needs a regression run. |
| `BOOK-12` | Passed in isolated Playwright | One Dec 22 request became Approved while both same-date peers became Declined. A separate isolated run showed that an unrelated date's request stayed Pending. |
| `EMAIL-01`, `EMAIL-03`, `EMAIL-07` | Delivery passed in isolated Mailpit | DNB-4 received one acknowledgment and one approval. DNB-5 and DNB-6 each received one acknowledgment and one date-unavailable email. Playwright verified the recipient and exact subject for each message. |
| `EMAIL-08` | Passed in isolated Playwright and Mailpit | Completing past-event fixture DNB-7 delivered one invitation to its original recipient. The link in that email opened the party-package rating form. |
| `EMAIL-02`, `EMAIL-04`–`EMAIL-06` | Full regression pending | A failed-delivery and duplicate-send run, plus direct HTTP validation of omitted and blank email, still need isolated coverage. |
| `UI-05`, `RPT-01`, `RPT-02` | Targeted browser checks passed | The new Dashboard rendered its activity chart, upcoming events, search field, and Reports link. An isolated signed-in Reports check rendered the page and applied a status filter. Dashboard search results, inverted date handling, and the full Reports browser regression remain for the next run. |

The regular Docker web service captured a sample SMTP message in Mailpit on port `8025`. The post-event link uses the web root `http://localhost:8090`. Playwright listed 71 Docker desktop and mobile cases for the next headed slow run. This documentation update did not run those cases. Historical results follow.

### Calendar retest after the managed-availability pull

After pulling `930c0c1`, the calendar availability endpoint returned HTTP 503 because the existing Docker database lacked the new schema objects. The phone preview returned HTTP 404 for that endpoint. After applying the repository migration and allowing the date lookup in the phone preview, Playwright verified on both targets that confirmed Dec 22 and Dec 23 were disabled, the Dec 24 holiday was disabled, and an open date could be selected. The PostgreSQL availability test passed in the disposable QA database, including closure restoration, retry behavior, and date enforcement.

# Correction verification — December 14, 2026

The results below this section are historical. Their earlier SQLite integration
claims do not establish compatibility with the current PostgreSQL application.

- `php tests/booking-validation.php`: passed database-free validation, admin
  exceptions, holiday restrictions, retained legacy schedules, overnight rollover,
  independent purpose, and SQL parameter contracts using an in-memory PDO double.
- Both database test entry points refused missing isolation settings and rejected
  application database/user settings before connecting. Their former SQLite and
  importer write paths were removed. Successful isolated database runs, persistence,
  imports, retries, and submission writes were not tested.
- PHP syntax: all 55 PHP files passed. JavaScript syntax: all 18 application scripts
  passed. `git diff --check` passed.
- In a separate web review container with read-only source mounts and database
  sessions, Apache syntax passed. Public pages/assets returned 200; configuration,
  SQL, tests and documentation paths were inaccessible; hidden paths were denied.
- Isolated Chrome checked homepage, offers, booking, feedback and login at 390,
  768 and 1440 pixels: no measured horizontal overflow, captured JavaScript
  exceptions or HTTP asset failures. Phone paste, purpose retention across every
  package, all four holiday restrictions, keyboard holiday skipping, year
  navigation and password visibility passed. The full mobile booking screenshot
  was also inspected.
- A full offline Docker build failed at the existing dependency-installation step
  because networking was disabled. The exact new Apache configuration was built
  and verified using the existing PHP/Apache image instead. Original running
  services were not rebuilt or restarted.
- Feedback metadata was inspected in explicit read-only transactions. Missing
  invitation routines and the incompatible non-empty comment constraint remain
  deployment blockers; see `database/upgrades/README.md`. No SQL definitions,
  privileges, schemas or records were changed.
- Successful authentication and authenticated admin browser workflows were not
  exercised. Actual booking/status/archive/feedback writes remain unverified.

# Homepage verification

Verified on December 11, 2026 using PHP and Chrome through Playwright. Scope: the combined PRIMO-S structure and Dine N’ Brew visual system.

| Check | Result |
| --- | --- |
| Figma inspection | Frames 229:6130 and 87:2 inspected through Figma MCP, including prototype interactions |
| Layout comparison | Preserves the left-aligned hero, overlapping imagery, menu spread, three feature panels, promotional band, photo mosaic, location split, and footer columns |
| Widths: 320, 390, 768, 1024, 1440, 1920 pixels | Passed; no horizontal overflow |
| Café photographs and local fonts | Loaded successfully; Barlow Condensed and Source Sans 3 only |
| Color distribution | Yellow hero, brick-red menu, white explore/gallery/location, yellow and orange packages, brown footer |
| Bootstrap mobile navigation | Passed; expansion, section navigation, dismissal |
| Menu modal | Passed; opening, close button, Escape |
| Section anchors and back-to-top | Passed; all fragment destinations exist |
| Embedded map | Loaded Google Maps with Dine N’ Brew’s Sto. Tomas marker |
| Local resource requests | No failures |
| Browser JavaScript errors | None |
| PHP and JavaScript syntax, diff whitespace | Passed |
| Custom CSS media queries, code comments, emojis | None in authored HTML, CSS, or JavaScript |

The longer Dine N’ Brew name uses an adjusted heading size to preserve the reference’s two-line hero composition. Mobile stacks sections using Bootstrap and retains every photo and action. Café photographs replace PRIMO-S product cutouts and delivery mockups. The confirmed single location replaces multiple-branch search; no additional branches, delivery affiliations, or opening hours were invented.

Booking and package destinations were checked against the existing phone fallback. No calls were placed, and social-account availability was not tested. Existing booking, offers, admin, and backend files were not changed.

Restored the menu layout from Dine N’ Brew frame 87:2: Good Food. Good Brews. heading, four numbered category links, and the actual counter-menu photograph. Category links open the existing menu modal. Restored the hero checkerboard divider and removed the superseded favorites-card styles.

Hero update: a full-viewport café photograph replaces the photo collage. Checked minimum viewport height and horizontal overflow at 320, 390, 768, 1024, 1440, and 1920 pixels. Navigation and menu interactions pass with no JavaScript errors or missing local assets.

Final hero direction: exact uppercase “DINE NA, BRO!” headline and supplied neighborhood subheading, with Book a Table and Explore Our Packages buttons. Verified copy, two action destinations, full-size café photo, full viewport height, and no overflow at 320, 390, 768, 1024, 1440, and 1920 pixels. No JavaScript errors. Booking retains the established phone fallback while its page is empty.

## Package booking page

Implemented package-request terminology, walk-in guidance, dynamic eligible packages, structured form fields, interactive monthly calendar, Philippine contact validation, and Pending-only initial submissions. No date availability rules were added beyond rejecting past dates.

Passed backend tests (`php tests/booking-backend.php`) and isolated Chrome workflow checks: database persistence, admin repository retrieval, package preselection/change, invalid fields, ineligible packages, CSRF protection, true database-write failure, preserved input, duplicate clicks and retries, and Pending status. Checked 320, 390, 768, 1024, and 1440 pixel layouts. No JavaScript errors or remaining overflow. Live database contains no test data.

Confirmed production package data has since been supplied and imported by the Offers & Packages implementation. The target deployment database remains configurable. The existing admin UI is an empty scaffold; persisted requests are available through `listBookings()` for its integration. Only SQLite storage was executed end-to-end.

## Offers & Packages page

Verified the three exact client quotations: A PHP 15,000 (50/50 preparation), B PHP 12,500 (70/30), C PHP 13,500 (60/40); all 100 cups, specified cup size, exact flavor inclusions, three service hours, and two baristas. Confirmed additional-hour rates, payment terms, and 48-hour cancellation policy are displayed as supplied.

Catalog tests pass for an older schema, repeated imports, preserved package records/IDs, accurate data, and shared booking eligibility. Browser checks pass at 320, 390, 768, 1024, 1440, and 1920 pixels, including hero scroll, all expandable package sections, policies, all three booking redirects, exact package preselection, editable selection, working booking submission availability, shared navigation, loaded images, and no horizontal overflow or JavaScript errors. Existing backend booking regression tests also pass. Live database contains the three confirmed packages and no test bookings.

## PostgreSQL setup

Environment: pgAdmin Query Tool, `dine_n_brew`, connected as `postgres`. The main database was created manually. The run stopped after the permissions failure.

| ID | Status | Actual result / evidence |
| --- | --- | --- |
| DB-01 | Code review finding | `00_create_database.sql` specifies `dine_n_brew_db`. `run_all.sql` expects `dine_n_brew`. The exact `00` to `run_all` path was not executed in this run. |
| DB-02 | Passed | The tester reported that scripts `01` through `05` completed. |
| DB-03 | Not run | The verification script was outside the run, which stopped at `06`. |
| DB-04 | Failed in original manual run | pgAdmin reported `ERROR: role "dnb_app" does not exist` (`SQLSTATE 42704`) in `06_roles_and_permissions.sql`. Evidence is in the tester screenshot. See the Docker retest below. |
| DB-05–DB-14 | Not run | Permissions, procedures, app sign-in, benchmark, and recovery still need testing against the original setup. |

See [bug-reports.md](bug-reports.md) for the PostgreSQL findings and [test-cases.md](test-cases.md) for the full test suite.

### Docker retest for DB-04

**Status:** Retest Passed on December 14, 2026. Docker PostgreSQL 17 completed initialization, including `06_roles_and_permissions.sql`. Verified that `dnb_app` inherits `dnb_public`, can read the public package view, and can execute `sp_create_booking`. Verified that `dnb_admin_app` inherits `dnb_admin` and can read the audit log. Audit log reads are denied to `dnb_app`. The manual pgAdmin path was not rerun.

## December 14 QA status update

These results record the December 14 Docker checks, source review, and tester observations.

| ID | Current status | Evidence |
| --- | --- | --- |
| UI-04 | Fixed, reported by tester | The public navigation stays sticky. The shared public header uses `sticky-top`. |
| VAL-01 | Fixed in the booking form | The name field blocks digits and unsupported symbols. The PHP validator still checks name length only. |
| VAL-02, VAL-10 | Fixed in the booking form | The updated contact field formats valid Philippine mobile numbers as they are entered and gives immediate feedback on invalid or extra digits. |
| PKG-01–PKG-03 | Verified in local Docker | Admin can add, edit, deactivate, and reactivate packages. Inactive packages disappear from Offers and Booking while existing booking records are retained. Package creation and editing work without photos. |
| FB-01, FB-02 | Verified in local Docker | Submitted feedback is visible to the admin. For booking #9, both the feedback list and details showed the package from the linked booking. |
| VAL-03, EMAIL-05 | Browser check passed; server validation open | The form marks email as required. A direct PHP validator check accepts a blank email and rejects a malformed one. |
| BOOK-04, BOOK-11 | Open | QA observed a second booking accepted on a date with a confirmed booking. The customer calendar still allows the date to be selected. The entire date should be grayed out and unavailable. |
| BOOK-05 | Not run | Concurrent same-date confirmations still need a regression test after the one-client-per-day rule is implemented. |

## Earlier booking and admin frontend smoke test

The booking form and admin layouts were checked in Chrome with a no-database preview and sample packages. AUTH-05 used the application route with a fresh session. The checks below establish frontend behavior and the guest redirect.

| ID | Status | Actual result |
| --- | --- | --- |
| VAL-01 | Observed issue; requirement confirmation pending | The name `Jen 000` was accepted by the form, and the booking request was successfully submitted. Confirm with the team/client whether numeric characters must be disallowed in names before treating this as a confirmed validation defect. |
| VAL-02 | Passed | `0917ABC4567` showed an inline Philippine mobile number error. |
| VAL-03 | Passed | `juanexample.com` showed an inline email error. A blank email passed validation. |
| VAL-04 | Partially passed | Submitting with required fields blank showed “Enter your full name.” Other required-field messages need individual checks. |
| VAL-05 | Passed | A contact number with too few digits showed an inline mobile number error. |
| VAL-08 | Frontend passed | Valid input reached the preview response. Booking persistence is covered by BOOK-01. |
| VAL-09 | Submission validation passed; real-time improvement needed | Negative guest values can be entered while typing. The existing submission validation catches invalid values. Verify the full boundary-value set in VAL-09 separately. |
| VAL-10 | Submission validation passed; real-time improvement needed | The Contact Number field allows more than 11 digits while typing. Submission validation catches the invalid length. |
| VAL-11 | Enhancement needed | The Number of Guests field allows a negative value such as `-5` while typing. Add immediate input prevention or feedback while retaining submission-level validation. |
| AUTH-05 | Passed | Opening `/admin/dashboard.php` without a session returned HTTP 303 to the login page. |
| BOOK-03 | Passed | A past date showed “Choose today or a future date.” |
| BOOK-04 | Failed | After an existing booking was confirmed by the admin, a second booking request for the same date and time was still accepted and saved with Pending status. The system should check confirmed-slot availability and prevent the conflicting request from being saved, subject to the team/client confirming the slot-exclusivity rule. |
| BOOK-05 | Not run | Simultaneous submissions from separate sessions have not yet been tested. |
| UI-01 | Preview passed | The dashboard showed “No booking requests yet.” The calendar and Audit Logs routes also opened. |

The customer preview also passed Home → Offers → Booking navigation, package preselection, and input editing. The remaining cases had no result in this run. The current date-availability rule and payment test scope are recorded in [test-cases.md](test-cases.md).

## Earlier booking email review

| ID | Status | Actual result / evidence |
| --- | --- | --- |
| EMAIL-01–EMAIL-04, EMAIL-06 | Open; delivery not run | Booking acknowledgment and approval email delivery remain pending. Code review found an on-screen acknowledgment and an admin status update. No sender was found for either action, and no delivery was tested. |
