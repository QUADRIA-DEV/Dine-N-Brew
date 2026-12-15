<?php
$brandAssetPath = '../assets/img/home';
$bookingCalendarActive = $activePage === 'bookings'
    && basename($_SERVER['SCRIPT_NAME'] ?? '') === 'bookings.php'
    && ($_GET['view'] ?? '') === 'calendar';
?>
<!-- Lucide 0.468.0 icons; ISC license in assets/vendor/lucide/LICENSE. -->
<header class="admin-bar admin-mobile-bar sticky-top d-xl-none px-3 px-md-4">
    <a class="admin-brand-lockup" href="dashboard.php">
        <?php require __DIR__ . '/brand_badge.php'; ?>
        <span class="admin-brand-name">Dine N’ Brew <small>Admin</small></span>
    </a>
    <button class="admin-menu-toggle" type="button" data-bs-toggle="offcanvas" data-bs-target="#admin-sidebar" aria-controls="admin-sidebar" aria-expanded="false" aria-haspopup="dialog" aria-label="Open admin menu">
        <svg class="admin-nav-icon lucide lucide-menu" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="4" x2="20" y1="12" y2="12" />
                          <line x1="4" x2="20" y1="6" y2="6" />
                          <line x1="4" x2="20" y1="18" y2="18" />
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
                    <svg class="admin-nav-icon lucide lucide-layout-dashboard" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="7" height="9" x="3" y="3" rx="1" />
                          <rect width="7" height="5" x="14" y="3" rx="1" />
                          <rect width="7" height="9" x="14" y="12" rx="1" />
                          <rect width="7" height="5" x="3" y="16" rx="1" />
                    </svg>
                    Dashboard
                </a>
            </div>
            <div class="admin-nav-group" role="group" aria-labelledby="admin-nav-booking-operations">
                <p class="admin-nav-label" id="admin-nav-booking-operations">Booking Operations</p>
                <a href="bookings.php"<?= $activePage === 'bookings' && !$bookingCalendarActive ? ' aria-current="page"' : '' ?>>
                    <svg class="admin-nav-icon lucide lucide-clipboard-list" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="8" height="4" x="8" y="2" rx="1" ry="1" />
                          <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" />
                          <path d="M12 11h4" />
                          <path d="M12 16h4" />
                          <path d="M8 11h.01" />
                          <path d="M8 16h.01" />
                    </svg>
                    Booking Management
                </a>
                <a href="bookings.php?view=calendar" data-admin-calendar-link<?= $bookingCalendarActive ? ' aria-current="page"' : '' ?>>
                    <svg class="admin-nav-icon lucide lucide-calendar-days" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M8 2v4" />
                          <path d="M16 2v4" />
                          <rect width="18" height="18" x="3" y="4" rx="2" />
                          <path d="M3 10h18" />
                          <path d="M8 14h.01" />
                          <path d="M12 14h.01" />
                          <path d="M16 14h.01" />
                          <path d="M8 18h.01" />
                          <path d="M12 18h.01" />
                          <path d="M16 18h.01" />
                    </svg>
                    Booking Calendar
                </a>
                <a href="reports.php"<?= $activePage === 'reports' ? ' aria-current="page"' : '' ?>>
                    <svg class="admin-nav-icon lucide lucide-chart-no-axes-column" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" x2="18" y1="20" y2="10" />
                          <line x1="12" x2="12" y1="20" y2="4" />
                          <line x1="6" x2="6" y1="20" y2="14" />
                    </svg>
                    Booking Reports
                </a>
            </div>
            <div class="admin-nav-group" role="group" aria-labelledby="admin-nav-management">
                <p class="admin-nav-label" id="admin-nav-management">Management</p>
                <a href="packages.php"<?= $activePage === 'packages' ? ' aria-current="page"' : '' ?>>
                    <svg class="admin-nav-icon lucide lucide-package" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73z" />
                          <path d="M12 22V12" />
                          <path d="m3.3 7 7.703 4.734a2 2 0 0 0 1.994 0L20.7 7" />
                          <path d="m7.5 4.27 9 5.15" />
                    </svg>
                    Package Management
                </a>
            </div>
            <div class="admin-nav-group" role="group" aria-labelledby="admin-nav-activity">
                <p class="admin-nav-label" id="admin-nav-activity">Activity</p>
                <a href="feedback.php"<?= $activePage === 'feedback' ? ' aria-current="page"' : '' ?>>
                    <svg class="admin-nav-icon lucide lucide-message-square" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
                    </svg>
                    Feedback Management
                </a>
                <a href="audit-logs.php"<?= $activePage === 'audit-logs' ? ' aria-current="page"' : '' ?>>
                    <svg class="admin-nav-icon lucide lucide-scroll-text" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M15 12h-5" />
                          <path d="M15 8h-5" />
                          <path d="M19 17V5a2 2 0 0 0-2-2H4" />
                          <path d="M8 21h12a2 2 0 0 0 2-2v-1a1 1 0 0 0-1-1H11a1 1 0 0 0-1 1v1a2 2 0 1 1-4 0V5a2 2 0 1 0-4 0v2a1 1 0 0 0 1 1h3" />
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
                    <svg class="admin-nav-icon lucide lucide-log-out" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                          <polyline points="16 17 21 12 16 7" />
                          <line x1="21" x2="9" y1="12" y2="12" />
                    </svg>
                    Log out
                </button>
            </form>
        </div>
    </div>
</aside>
<script src="../assets/vendor/bootstrap/bootstrap.min.js" defer></script>
