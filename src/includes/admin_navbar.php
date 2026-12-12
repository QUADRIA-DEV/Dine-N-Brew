<header class="admin-bar sticky-top d-lg-none d-flex flex-wrap align-items-center justify-content-between gap-2 px-3 px-md-4 py-3">
    <a class="admin-brand" href="dashboard.php">Dine N’ Brew</a>
    <button class="btn admin-logout d-inline-flex align-items-center gap-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#admin-sidebar" aria-controls="admin-sidebar" aria-label="Open admin menu">
        <svg class="admin-nav-icon" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <path d="M4 6h16M4 12h16M4 18h16"/>
        </svg>
        Menu
    </button>
</header>

<aside class="admin-sidebar offcanvas-lg offcanvas-start sticky-lg-top flex-shrink-0" tabindex="-1" id="admin-sidebar" aria-labelledby="admin-sidebar-label">
    <div class="admin-bar admin-sidebar-panel d-flex flex-column p-3 gap-4">
        <div class="d-flex align-items-center justify-content-between gap-2 py-2">
            <a class="admin-brand" id="admin-sidebar-label" href="dashboard.php">Dine N’ Brew</a>
            <button class="btn-close btn-close-white d-lg-none flex-shrink-0" type="button" data-bs-dismiss="offcanvas" data-bs-target="#admin-sidebar" aria-label="Close admin menu"></button>
        </div>
        <nav class="admin-nav d-flex flex-column gap-1" aria-label="Administration">
            <a class="d-flex align-items-center gap-2" href="dashboard.php"<?= $activePage === 'dashboard' ? ' aria-current="page"' : '' ?>>
                <svg class="admin-nav-icon" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round">
                    <rect x="3" y="3" width="7" height="7" rx="1"/>
                    <rect x="14" y="3" width="7" height="7" rx="1"/>
                    <rect x="3" y="14" width="7" height="7" rx="1"/>
                    <rect x="14" y="14" width="7" height="7" rx="1"/>
                </svg>
                Dashboard
            </a>
            <a class="d-flex align-items-center gap-2" href="bookings.php"<?= $activePage === 'bookings' ? ' aria-current="page"' : '' ?>>
                <svg class="admin-nav-icon" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="5" width="18" height="16" rx="2"/>
                    <path d="M7 3v4m10-4v4M3 10h18m-14 5h4m-4 3h7"/>
                </svg>
                Booking Management
            </a>
            <a class="d-flex align-items-center gap-2" href="bookings.php?view=calendar" data-admin-calendar-link>
                <svg class="admin-nav-icon" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="5" width="18" height="16" rx="2"/>
                    <path d="M7 3v4m10-4v4M3 10h18M7 14h2m3 0h2m3 0h1M7 17h2m3 0h2"/>
                </svg>
                Booking Calendar
            </a>
            <a class="d-flex align-items-center gap-2" href="audit-logs.php"<?= $activePage === 'audit-logs' ? ' aria-current="page"' : '' ?>>
                <svg class="admin-nav-icon" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="5" y="3" width="14" height="18" rx="2"/>
                    <path d="M9 8h6m-6 4h6m-6 4h4"/>
                </svg>
                Audit Logs
            </a>
        </nav>
        <div class="admin-sidebar-account mt-auto pt-3">
            <p class="admin-account mb-2 px-2"><?= adminEscape($administrator['username']) ?></p>
            <form action="logout.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= adminEscape($_SESSION['admin_csrf']) ?>">
                <button class="btn admin-logout d-flex align-items-center gap-2 w-100" type="submit">
                    <svg class="admin-nav-icon" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M10 17v3H4V4h6v3m-2 5h12m-4-4 4 4-4 4"/>
                    </svg>
                    Log out
                </button>
            </form>
        </div>
    </div>
</aside>
<script src="../assets/vendor/bootstrap/bootstrap.min.js" defer></script>
