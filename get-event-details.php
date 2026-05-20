<?php
require_once __DIR__ . '/config/db.php';

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false]);
    exit();
}

$eventId = $_GET['id'];

$stmt = $pdo->prepare("SELECT e.*, u.org_name FROM events e
                       JOIN users u ON e.user_id = u.user_id
                       WHERE e.id = :id");
$stmt->execute(['id' => $eventId]);
$event = $stmt->fetch();

if ($event) {
    echo json_encode([
        'success' => true,
        'id' => $event['id'],
        'title' => $event['title'],
        'cbo_name' => $event['org_name'],
        'start_date' => formatFullDate($event['start_date']),
        'end_date' => formatFullDate($event['end_date']),
        'venue' => $event['venue'],
        'manager' => $event['manager'],
        'proposal_path' => fileToUrl($event['proposal_path']),
    ]);
} else {
    echo json_encode(['success' => false]);
}
