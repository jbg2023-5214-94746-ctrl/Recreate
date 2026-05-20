<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

header('Content-Type: application/json');

$user = getCurrentUser();

$sql = "SELECT e.id, e.title, e.start_date, e.end_date, e.venue, e.manager, e.status, e.admin_comments, u.org_name as cbo_name
        FROM events e
        JOIN users u ON e.user_id = u.user_id
        WHERE e.status != 'cancelled'
        ORDER BY e.start_date DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute();
$events = $stmt->fetchAll();

$result = [];
foreach ($events as $row) {
    $color = getCalendarColor($row['status']);

    $result[] = [
        'id' => $row['id'],
        'title' => $row['title'],
        'start' => $row['start_date'],
        'end' => date('Y-m-d', strtotime($row['end_date'] . ' +1 day')),
        'backgroundColor' => $color,
        'extendedProps' => [
            'cbo_name' => $row['cbo_name'],
            'venue' => $row['venue'],
            'manager' => $row['manager'],
            'status' => $row['status'],
            'admin_comments' => $row['admin_comments'] ?? 'No comments yet.',
            'date_range' => formatDate($row['start_date']) .
                           ($row['start_date'] != $row['end_date'] ? ' - ' . formatDate($row['end_date']) : ''),
        ]
    ];
}

echo json_encode($result);
