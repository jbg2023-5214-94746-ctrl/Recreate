<?php
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if ($_SESSION['role'] !== 'admin') {
        header('Location: dashboard.php');
        exit;
    }
}

function requireCbo() {
    requireLogin();
    if ($_SESSION['role'] !== 'cbo') {
        header('Location: dashboard.php');
        exit;
    }
}

function getCurrentUser() {
    return [
        'id' => $_SESSION['user_id'] ?? null,
        'unique_id' => $_SESSION['unique_id'] ?? null,
        'org_name' => $_SESSION['org_name'] ?? null,
        'role' => $_SESSION['role'] ?? null,
    ];
}
