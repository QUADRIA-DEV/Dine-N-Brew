<?php
function adminEscape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function adminStatusLabel(string $status): string
{
    return match ($status) {
        'Confirmed' => 'Approved',
        'Declined', 'Rejected' => 'Declined',
        default => $status,
    };
}

function adminStatusBadge(string $status, ?string $displayLabel = null): void
{
    $label = adminStatusLabel($status);
    ?>
    <span class="admin-badge admin-badge-<?= adminEscape(strtolower($label)) ?>"><?= adminEscape($displayLabel ?? $label) ?></span>
    <?php
}

function adminActionLabel(string $status, string $label): string
{
    return match ($status) {
        'Confirmed' => 'Approve booking',
        'Rejected' => 'Decline booking',
        default => $label,
    };
}

function adminIcon(string $name): string
{
    // Lucide 0.468.0; the existing ISC license is in assets/vendor/lucide/LICENSE.
    static $paths = [
        'eye' => '<path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0" />   <circle cx="12" cy="12" r="3" />',
        'square-pen' => '<path d="M12 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />   <path d="M18.375 2.625a1 1 0 0 1 3 3l-9.013 9.014a2 2 0 0 1-.853.505l-2.873.84a.5.5 0 0 1-.62-.62l.84-2.873a2 2 0 0 1 .506-.852z" />',
        'ellipsis' => '<circle cx="12" cy="12" r="1" />   <circle cx="19" cy="12" r="1" />   <circle cx="5" cy="12" r="1" />',
        'archive' => '<rect width="20" height="5" x="2" y="3" rx="1" />   <path d="M4 8v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8" />   <path d="M10 12h4" />',
        'archive-restore' => '<rect width="20" height="5" x="2" y="3" rx="1" />   <path d="M4 8v11a2 2 0 0 0 2 2h2" />   <path d="M20 8v11a2 2 0 0 1-2 2h-2" />   <path d="m9 15 3-3 3 3" />   <path d="M12 12v9" />',
        'trash-2' => '<path d="M3 6h18" />   <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6" />   <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2" />   <line x1="10" x2="10" y1="11" y2="17" />   <line x1="14" x2="14" y1="11" y2="17" />',
        'check' => '<path d="M20 6 9 17l-5-5" />',
        'x' => '<path d="M18 6 6 18" />   <path d="m6 6 12 12" />',
        'arrow-left' => '<path d="m12 19-7-7 7-7" />   <path d="M19 12H5" />',
        'save' => '<path d="M15.2 3a2 2 0 0 1 1.4.6l3.8 3.8a2 2 0 0 1 .6 1.4V19a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z" />   <path d="M17 21v-7a1 1 0 0 0-1-1H8a1 1 0 0 0-1 1v7" />   <path d="M7 3v4a1 1 0 0 0 1 1h7" />',
    ];
    return '<svg class="admin-action-icon" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">' . ($paths[$name] ?? '') . '</svg>';
}

function adminBookingActions(array $booking, bool $detail = false, bool $returnToList = false): void
{
    $id = (int) $booking['id'];
    $archived = !empty($booking['is_archived']);
    $editable = !$archived && in_array($booking['status'], ['Pending', 'Confirmed'], true);
    $actions = $archived ? [] : (BOOKING_STATUS_ACTIONS[$booking['status']] ?? []);
    $archiveAction = $archived ? 'restore' : (in_array($booking['status'], ['Cancelled', 'Completed'], true) ? 'archive' : '');
    ?>
    <div class="admin-booking-actions" role="group" aria-label="Actions for booking #<?= $id ?>">
        <?php if (!$detail): ?>
            <a class="admin-icon-control" href="booking.php?id=<?= $id ?>&amp;return=bookings" aria-label="View details for booking #<?= $id ?>" title="View booking" data-calendar-booking-link><?= adminIcon('eye') ?></a>
        <?php endif; ?>
        <?php if ($editable): ?>
            <a class="admin-icon-control<?= $detail ? ' admin-icon-label' : '' ?>" href="edit-booking.php?id=<?= $id ?>" aria-label="Edit booking #<?= $id ?>" title="Edit booking"><?= adminIcon('square-pen') ?><?php if ($detail): ?><span>Edit</span><?php endif; ?></a>
        <?php endif; ?>
        <?php if ($actions || $archiveAction || $detail): ?>
            <details class="admin-action-menu" data-booking-action-menu>
                <summary class="admin-icon-control<?= $detail ? ' admin-icon-label' : '' ?>" aria-label="More actions for booking #<?= $id ?>" title="More booking actions"><?= adminIcon('ellipsis') ?><?php if ($detail): ?><span>Actions</span><?php endif; ?></summary>
                <div class="admin-action-menu-items">
                    <?php foreach ($actions as $status => $label): ?>
                        <a href="booking.php?<?= adminEscape(http_build_query(['id' => $id, 'action' => $status, 'return' => $returnToList ? 'bookings' : null])) ?>"<?= in_array($status, ['Rejected', 'Cancelled'], true) ? ' class="admin-text-danger"' : '' ?>><?= adminIcon(in_array($status, ['Confirmed', 'Completed'], true) ? 'check' : 'x') ?><span><?= adminEscape(adminActionLabel($status, $label)) ?></span></a>
                    <?php endforeach; ?>
                    <?php if ($archiveAction): ?>
                        <a href="booking.php?id=<?= $id ?>&amp;action=<?= $archiveAction ?>"><?= adminIcon($archived ? 'archive-restore' : 'archive') ?><span><?= $archived ? 'Restore booking' : 'Archive booking' ?></span></a>
                    <?php endif; ?>
                    <?php if ($detail): ?>
                        <a class="admin-text-danger admin-action-menu-separated" href="booking.php?id=<?= $id ?>&amp;action=delete"><?= adminIcon('trash-2') ?><span>Permanently delete</span></a>
                    <?php endif; ?>
                </div>
            </details>
        <?php endif; ?>
    </div>
    <?php
}

function adminBookingRowActions(array $booking): void
{
    adminBookingActions($booking, returnToList: true);
}

function adminDateTime(string $value, string $format, bool $storedUtc = false): string
{
    $manila = new DateTimeZone('Asia/Manila');
    $date = new DateTimeImmutable($value, $storedUtc ? new DateTimeZone('UTC') : $manila);
    return $date->setTimezone($manila)->format($format);
}
