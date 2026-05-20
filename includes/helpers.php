<?php
// includes/helpers.php

function generateSlug($title) {
    $slug = strtolower(trim($title));
    $slug = preg_replace('/[^a-z0-9-]/', '-', $slug);
    $slug = preg_replace('/-+/', '-', $slug);
    $slug = trim($slug, '-');
    return $slug;
}

function createEventFolder($user_id, $event_title) {
    $base = UPLOAD_DIR . $user_id . '/';
    $safe_title = generateSlug($event_title);
    $full_path = $base . $safe_title . '/';

    if (!is_dir($full_path)) {
        mkdir($full_path . 'proposal/', 0755, true);
        mkdir($full_path . 'documentation/', 0755, true);
        mkdir($full_path . 'liquidation/', 0755, true);
    }

    return $full_path;
}

function getEventFolderPath($user_id, $event_title) {
    $safe_title = generateSlug($event_title);
    return UPLOAD_DIR . $user_id . '/' . $safe_title . '/';
}

function checkVenueConflict($pdo, $venue, $startDate, $endDate, $excludeEventId = null) {
    $sql = "SELECT id, title FROM events
            WHERE venue = :venue
            AND status NOT IN ('cancelled', 'completed', 'postponed', 'request_for_change')
            AND start_date <= :end_date
            AND end_date >= :start_date";

    if ($excludeEventId) {
        $sql .= " AND id != :exclude_id";
    }

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':venue', $venue);
    $stmt->bindValue(':start_date', $startDate);
    $stmt->bindValue(':end_date', $endDate);
    if ($excludeEventId) {
        $stmt->bindValue(':exclude_id', $excludeEventId, PDO::PARAM_INT);
    }
    $stmt->execute();
    return $stmt->fetchAll();
}

function getStatusBadge($status) {
    return match($status) {
        'pending' => 'bg-orange-100 text-orange-800',
        'approved' => 'bg-green-100 text-green-800',
        'changes_requested' => 'bg-yellow-100 text-yellow-800',
        'request_for_change' => 'bg-blue-100 text-blue-800',
        'postponed' => 'bg-gray-100 text-gray-800',
        'cancelled' => 'bg-red-100 text-red-800',
        'completed' => 'bg-green-100 text-green-800',
        default => 'bg-gray-100 text-gray-800',
    };
}

function getCalendarColor($status) {
    return match($status) {
        'pending' => '#f59e0b',
        'approved' => '#10b981',
        'changes_requested' => '#8b5cf6',
        'request_for_change' => '#3b82f6',
        'postponed' => '#6b7280',
        'cancelled' => '#ef4444',
        'completed' => '#10b981',
        default => '#6b7280',
    };
}

function formatDate($date) {
    return date('M d, Y', strtotime($date));
}

function formatFullDate($date) {
    return date('F j, Y', strtotime($date));
}

function fileToUrl($filePath) {
    $docRoot = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']);
    $webPath = str_replace('\\', '/', $filePath);
    if (strpos($webPath, $docRoot) === 0) {
        return substr($webPath, strlen($docRoot));
    }
    return '/' . basename(dirname($filePath)) . '/' . basename($filePath);
}

function isPdf($filePath) {
    return strtolower(pathinfo($filePath, PATHINFO_EXTENSION)) === 'pdf';
}
