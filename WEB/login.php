<?php
require_once 'auth.php';

if (!empty($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $stmt = executeQuery($conn, "SELECT AdminID, PasswordHash FROM AdminUser WHERE Username = ?", [$username]);
    $admin = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

    if ($admin && password_verify($password, $admin['PasswordHash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $admin['AdminID'];
        header('Location: dashboard.php');
        exit;
    }
    $error = 'Wrong username or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin sign in - TechStore</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="add-product-page">
    <div class="add-product-card" style="max-width: 440px;">
        <h2>Admin sign in</h2>
        <p class="subtitle">For store staff only</p>
        <?php if ($error): ?>
            <p style="color: var(--danger); margin-bottom: 16px;" role="alert"><?php echo $error; ?></p>
        <?php endif; ?>
        <form method="POST" class="add-product-form" style="display: block;">
            <?php echo csrfField(); ?>
            <div style="margin-bottom: 16px;">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" autocomplete="username" required autofocus>
            </div>
            <div style="margin-bottom: 24px;">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" autocomplete="current-password" required>
            </div>
            <div class="form-actions">
                <a href="index.php" class="btn-cancel">Back to store</a>
                <button type="submit" class="btn-primary">Sign in</button>
            </div>
        </form>
    </div>
</div>
</body>
</html>
