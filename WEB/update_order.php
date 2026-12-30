<?php
require_once 'auth.php';
requireAdmin();

$statuses = ['Pending', 'Processing', 'Completed', 'Cancelled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['status'] ?? '', $statuses, true)) {
    executeQuery($conn, "{CALL sp_UpdateOrderStatus(?, ?)}", [(int) ($_POST['order_id'] ?? 0), $_POST['status']]);
}
header('Location: orders.php');
exit;
