<?php
require_once __DIR__ . '/../src/admin_bookings.php';
require_once __DIR__ . '/../src/includes/admin_view.php';
foreach (BOOKING_STATUSES as $status) {
    foreach ([false, true] as $archived) {
        $booking = ['id' => 1, 'status' => $status, 'is_archived' => $archived];
        ob_start();
        adminBookingActions($booking);
        $html = ob_get_clean();
        $editable = !$archived && in_array($status, ['Pending', 'Confirmed'], true);
        $archive = !$archived && in_array($status, ['Cancelled', 'Completed'], true);
        if (str_contains($html, 'edit-booking.php') !== $editable
            || str_contains($html, 'action=Cancelled') !== $editable
            || str_contains($html, 'action=archive') !== $archive
            || str_contains($html, 'action=delete')) {
            throw new RuntimeException('Invalid regular actions for ' . $status);
        }
        $visible = preg_replace('/<details\b.*?<\/details>/s', '', $html);
        if (str_contains($visible, 'action=archive') || str_contains($visible, 'action=Cancelled')) {
            throw new RuntimeException('Secondary actions must remain inside the menu.');
        }
        ob_start();
        adminBookingActions($booking, detail: true);
        $detail = ob_get_clean();
        if (!str_contains($detail, 'action=delete') || !str_contains($detail, 'data-booking-action-menu')) {
            throw new RuntimeException('Missing restricted detail action.');
        }
    }
}
echo "PASS: regular actions for every status and archive state; deletion only inside the detail Actions menu.\n";
