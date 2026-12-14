<?php
$brandAssetPath = '../assets/img/home';
$bookingCalendarActive = $activePage === 'bookings'
    && basename($_SERVER['SCRIPT_NAME'] ?? '') === 'bookings.php'
    && ($_GET['view'] ?? '') === 'calendar';
?>
<header class="admin-bar admin-mobile-bar sticky-top d-xl-none px-3 px-md-4">
    <a class="admin-brand-lockup" href="dashboard.php">
        <?php require __DIR__ . '/brand_badge.php'; ?>
        <span class="admin-brand-name">Dine N’ Brew <small>Admin</small></span>
    </a>
    <button class="admin-menu-toggle" type="button" data-bs-toggle="offcanvas" data-bs-target="#admin-sidebar" aria-controls="admin-sidebar" aria-haspopup="dialog" aria-label="Open admin menu">
        <svg class="admin-nav-icon" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round">
            <path d="M4 6h16M4 12h16M4 18h16"/>
        </svg>
        Menu
    </button>
</header>

<aside class="admin-sidebar offcanvas-xl offcanvas-start sticky-xl-top flex-shrink-0" tabindex="-1" id="admin-sidebar" aria-labelledby="admin-sidebar-label">
    <div class="admin-bar admin-sidebar-panel">
        <div class="admin-sidebar-heading">
            <a class="admin-brand-lockup" id="admin-sidebar-label" href="dashboard.php">
                <?php require __DIR__ . '/brand_badge.php'; ?>
                <span class="admin-brand-name">Dine N’ Brew <small>Admin</small></span>
            </a>
            <button class="btn-close btn-close-white d-xl-none flex-shrink-0" type="button" data-bs-dismiss="offcanvas" data-bs-target="#admin-sidebar" aria-label="Close admin menu"></button>
        </div>
        <nav class="admin-nav" aria-label="Administration">
            <div class="admin-nav-group" role="group" aria-labelledby="admin-nav-overview">
                <p class="admin-nav-label" id="admin-nav-overview">Overview</p>
                <a href="dashboard.php"<?= $activePage === 'dashboard' ? ' aria-current="page"' : '' ?>>
                    <svg class="admin-nav-icon" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round">
                        <rect x="3" y="3" width="7" height="7" rx="1"/>
                        <rect x="14" y="3" width="7" height="7" rx="1"/>
                        <rect x="3" y="14" width="7" height="7" rx="1"/>
                        <rect x="14" y="14" width="7" height="7" rx="1"/>
                    </svg>
                    Dashboard
                </a>
            </div>
            <div class="admin-nav-group" role="group" aria-labelledby="admin-nav-booking-operations">
                <p class="admin-nav-label" id="admin-nav-booking-operations">Booking Operations</p>
                <a href="bookings.php"<?= $activePage === 'bookings' && !$bookingCalendarActive ? ' aria-current="page"' : '' ?>>
                    <svg class="admin-nav-icon" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="5" width="18" height="16" rx="2"/>
                        <path d="M7 3v4m10-4v4M3 10h18m-14 5h4m-4 3h7"/>
                    </svg>
                    Booking Management
                </a>
                <a href="bookings.php?view=calendar" data-admin-calendar-link<?= $bookingCalendarActive ? ' aria-current="page"' : '' ?>>
                    <svg class="admin-nav-icon" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="5" width="18" height="16" rx="2"/>
                        <path d="M7 3v4m10-4v4M3 10h18M7 14h2m3 0h2m3 0h1M7 17h2m3 0h2"/>
                    </svg>
                    Booking Calendar
                </a>
                <a href="reports.php"<?= $activePage === 'reports' ? ' aria-current="page"' : '' ?>>
                    <svg class="admin-nav-icon" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 3v18h16M8 16v-4m4 4V8m4 8v-6"/>
                    </svg>
                    Booking Reports
                </a>
            </div>
            <div class="admin-nav-group" role="group" aria-labelledby="admin-nav-management">
                <p class="admin-nav-label" id="admin-nav-management">Management</p>
                <a href="packages.php"<?= $activePage === 'packages' ? ' aria-current="page"' : '' ?>>
                    <svg class="admin-nav-icon" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Zm0 9 8-4.5M12 12 4 7.5M12 12v9M8 5.25l8 4.5"/>
                    </svg>
                    Package Management
                </a>
            </div>
            <div class="admin-nav-group" role="group" aria-labelledby="admin-nav-activity">
                <p class="admin-nav-label" id="admin-nav-activity">Activity</p>
                <a href="feedback.php"<?= $activePage === 'feedback' ? ' aria-current="page"' : '' ?>>
                    <svg class="admin-nav-icon" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 11.5a8.4 8.4 0 0 1-9 8.5 9.7 9.7 0 0 1-4.5-1.2L3 20l1.3-3.8A8.5 8.5 0 1 1 21 11.5Z"/>
                        <path d="M8 12h.01M12 12h.01M16 12h.01"/>
                    </svg>
                    Feedback Management
                </a>
                <a href="audit-logs.php"<?= $activePage === 'audit-logs' ? ' aria-current="page"' : '' ?>>
                    <svg class="admin-nav-icon" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="5" y="3" width="14" height="18" rx="2"/>
                        <path d="M9 8h6m-6 4h6m-6 4h4"/>
                    </svg>
                    Audit Logs
                </a>
            </div>
        </nav>
        <div class="admin-sidebar-account">
            <p class="admin-account"><?= adminEscape($administrator['username']) ?></p>
            <form action="logout.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= adminEscape($_SESSION['admin_csrf']) ?>">
                <button class="admin-logout" type="submit">
                    <svg class="admin-nav-icon" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M10 17v3H4V4h6v3m-2 5h12m-4-4 4 4-4 4"/>
                    </svg>
                    Log out
                </button>
            </form>
        </div>
    </div>
</aside>
<script src="../assets/vendor/bootstrap/bootstrap.min.js" defer></script>
