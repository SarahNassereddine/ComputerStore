<?php
// Include this file at the top of every admin page.
require_once __DIR__ . '/config.php';

// One secret value per session. Forms send it back so other sites cannot submit them.
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function csrfField() {
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function checkCsrf() {
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
        http_response_code(403);
        die('This form has expired. Go back, refresh the page and try again.');
    }
}

function requireAdmin() {
    if (empty($_SESSION['admin_id'])) {
        header('Location: login.php');
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        checkCsrf();
    }
}
