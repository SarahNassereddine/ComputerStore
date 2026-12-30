<?php
require_once 'auth.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    unset($_SESSION['admin_id']);
    session_regenerate_id(true);
}
header('Location: index.php');
exit;
