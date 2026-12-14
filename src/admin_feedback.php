<?php

declare(strict_types=1);

const FEEDBACK_TYPES = [
    'user_experience' => 'User Experience',
    'party_package_experience' => 'Party Package Experience',
];

function findAdminFeedback(PDO $db, bool $archived, string $type = ''): array
{
    $sql = 'SELECT f.feedback_id, f.customer_name, f.feedback_type, f.rating, f.message, f.submitted_at, f.archived_at, p.name AS package_name
        FROM feedback f
        LEFT JOIN bookings b ON b.id = f.booking_id
        LEFT JOIN packages p ON p.id = COALESCE(f.package_id, b.package_id)
        WHERE f.is_archived = ' . ($archived ? 'TRUE' : 'FALSE');
    $values = [];
    if ($type !== '') { $sql .= ' AND f.feedback_type = ?'; $values[] = $type; }
    $query = $db->prepare($sql . ' ORDER BY f.submitted_at DESC, f.feedback_id DESC');
    $query->execute($values);
    return $query->fetchAll();
}

function findAdminFeedbackById(PDO $db, int $id): ?array
{
    $query = $db->prepare('SELECT f.feedback_id, f.customer_name, f.customer_email, f.feedback_type, f.rating, f.message, f.booking_id, f.package_id,
        p.name AS package_name, f.submitted_at, CASE WHEN f.is_archived THEN 1 ELSE 0 END AS is_archived, f.archived_at, a.username AS archived_by_name
        FROM feedback f
        LEFT JOIN admins a ON a.admin_id = f.archived_by
        LEFT JOIN bookings b ON b.id = f.booking_id
        LEFT JOIN packages p ON p.id = COALESCE(f.package_id, b.package_id)
        WHERE f.feedback_id = ?');
    $query->execute([$id]);
    return $query->fetch() ?: null;
}

function archiveFeedback(PDO $db, int $feedbackId, int $adminId): void
{
    $statement = $db->prepare('CALL public.sp_archive_feedback(?, ?)');
    $statement->execute([$feedbackId, $adminId]);
}

function feedbackPreview(string $message, int $length = 100): string
{
    $message = preg_replace('/\s+/', ' ', trim($message)) ?: '';
    if (function_exists('mb_strimwidth')) {
        return mb_strimwidth($message, 0, $length, '…', 'UTF-8');
    }
    return strlen($message) > $length ? substr($message, 0, $length - 3) . '...' : $message;
}
