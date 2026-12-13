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
| DB-04 | Failed | pgAdmin reported `ERROR: role "dnb_app" does not exist` (`SQLSTATE 42704`) in `06_roles_and_permissions.sql`. Evidence: tester screenshot. |
| DB-05–DB-14 | Not run | Permissions, procedures, app sign-in, benchmark, and recovery still need testing against the original setup. |

See [bug-reports.md](bug-reports.md) for the PostgreSQL findings and [test-cases.md](test-cases.md) for the full test suite.
