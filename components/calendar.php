<?php
// components/calendar.php
// Renders mini or full calendar. Set $type = 'mini' or 'full' before including.

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

$type = $type ?? 'full';
$user = getCurrentUser();

$sql = "SELECT e.id, e.title, e.start_date, e.end_date, e.status, e.venue, e.manager, e.admin_comments, u.org_name
        FROM events e
        JOIN users u ON e.user_id = u.user_id";

if ($user['role'] === 'cbo') {
    $sql .= " WHERE e.user_id = :user_id";
}

$sql .= " ORDER BY e.start_date ASC";

$stmt = $pdo->prepare($sql);
if ($user['role'] === 'cbo') {
    $stmt->bindValue(':user_id', $user['unique_id']);
}
$stmt->execute();
$events = $stmt->fetchAll();

$calendarEvents = [];
foreach ($events as $event) {
    $color = getCalendarColor($event['status']);

    $calendarEvents[] = [
        'id' => $event['id'],
        'title' => $event['title'],
        'start' => $event['start_date'],
        'end' => date('Y-m-d', strtotime($event['end_date'] . ' +1 day')),
        'backgroundColor' => $color,
        'extendedProps' => [
            'cbo_name' => $event['org_name'],
            'venue' => $event['venue'],
            'manager' => $event['manager'],
            'status' => $event['status'],
            'admin_comments' => $event['admin_comments'] ?? 'No comments yet.',
            'date_range' => formatDate($event['start_date']) .
                           ($event['start_date'] != $event['end_date'] ? ' - ' . formatDate($event['end_date']) : ''),
        ]
    ];
}

$calendarId = $type === 'mini' ? 'miniCalendar' : 'fullCalendar';
$containerClass = $type === 'mini' ? '' : 'bg-white p-6 rounded-lg shadow';
$initialView = 'dayGridMonth';
$headerLeft = $type === 'mini' ? 'prev,next' : 'prev,next today';
$headerRight = $type === 'mini' ? '' : 'dayGridMonth,timeGridWeek,listMonth';
$height = $type === 'mini' ? 'auto' : 'auto';
$eventDisplay = $type === 'mini' ? 'dot' : 'block';
?>

<div id="<?= $calendarId ?>" class="<?= $containerClass ?>"></div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var calendarEl = document.getElementById('<?= $calendarId ?>');
    var calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: '<?= $initialView ?>',
        headerToolbar: {
            left: '<?= $headerLeft ?>',
            center: 'title',
            right: '<?= $headerRight ?>'
        },
        height: '<?= $height ?>',
        eventDisplay: '<?= $eventDisplay ?>',
        dayMaxEvents: <?= $type === 'mini' ? '4' : 'true' ?>,
        events: <?= json_encode($calendarEvents) ?>,
        eventClick: function(info) {
            <?php if ($type === 'full'): ?>
            showEventModal(info.event);
            <?php else: ?>
            if (typeof showEventModal === 'function') {
                showEventModal(info.event);
            } else {
                alert(info.event.title + "\nVenue: " + (info.event.extendedProps.venue || 'N/A'));
            }
            <?php endif; ?>
        }
    });
    calendar.render();
});
</script>
