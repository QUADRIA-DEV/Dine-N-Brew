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

function adminBookingRowActions(array $booking): void
{
    $id = (int) $booking['id'];
    ?>
    <div class="admin-row-actions">
        <a class="btn btn-sm admin-secondary" href="booking.php?id=<?= $id ?>&amp;return=bookings" aria-label="View details for booking #<?= $id ?>" data-calendar-booking-link>View details</a>
        <?php if ($booking['status'] === 'Pending'): ?>
            <div class="d-flex flex-wrap gap-1" role="group" aria-label="Pending booking actions">
                <a class="btn btn-sm admin-primary" href="booking.php?id=<?= $id ?>&amp;action=Confirmed&amp;return=bookings" aria-label="Approve booking #<?= $id ?>">Approve</a>
                <a class="btn btn-sm admin-danger" href="booking.php?id=<?= $id ?>&amp;action=Rejected&amp;return=bookings" aria-label="Decline booking #<?= $id ?>">Decline</a>
                <a class="btn btn-sm admin-secondary" href="edit-booking.php?id=<?= $id ?>">Edit booking</a>
            </div>
        <?php endif; ?>
        <a class="admin-row-action admin-text-danger" href="booking.php?id=<?= $id ?>&amp;action=archive" aria-label="Archive booking #<?= $id ?>">Archive booking</a>
    </div>
    <?php
}

function adminDateTime(string $value, string $format, bool $storedUtc = false): string
{
    $manila = new DateTimeZone('Asia/Manila');
    $date = new DateTimeImmutable($value, $storedUtc ? new DateTimeZone('UTC') : $manila);
    return $date->setTimezone($manila)->format($format);
}
