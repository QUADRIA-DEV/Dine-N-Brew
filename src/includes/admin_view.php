<?php
function adminEscape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function adminStatusLabel(string $status): string
{
    return $status === 'Declined' ? 'Rejected' : $status;
}

function adminStatusBadge(string $status): void
{
    $label = adminStatusLabel($status);
    ?>
    <span class="admin-badge admin-badge-<?= adminEscape(strtolower($label)) ?>"><?= adminEscape($label) ?></span>
    <?php
}

function adminDateTime(string $value, string $format, bool $storedUtc = false): string
{
    $manila = new DateTimeZone('Asia/Manila');
    $date = new DateTimeImmutable($value, $storedUtc ? new DateTimeZone('UTC') : $manila);
    return $date->setTimezone($manila)->format($format);
}
