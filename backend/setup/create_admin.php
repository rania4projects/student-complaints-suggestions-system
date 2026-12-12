<?php
/**
 * One-time bootstrap for the first System Administrator.
 *
 * Security rules:
 * - This page only works when no system_admin account exists.
 * - The password is hashed with password_hash().
 * - Prepared statements are used for database operations.
 * - After creating the first admin, remove/disable this setup file.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// This page shows an HTML form, not JSON.
header('Content-Type: text/html; charset=UTF-8');

$message = '';
$messageType = 'info';
$admin = new Administrator($pdo);

try {
    // Do not allow this setup page after an administrator already exists.
    $adminCount = $admin->adminCount();

    if ($adminCount > 0) {
        $messageType = 'error';
        $message = 'A System Administrator already exists. For security, this setup page is disabled.';
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $name = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($name === '' || $email === '' || $password === '') {
            throw new RuntimeException('Please complete all required fields.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Please enter a valid email address.');
        }
        if (strlen($password) < 8) {
            throw new RuntimeException('Password must be at least 8 characters.');
        }
        if ($password !== $confirmPassword) {
            throw new RuntimeException('Passwords do not match.');
        }

        // Re-check immediately before insertion.
        if ($admin->adminCount() > 0) {
            throw new RuntimeException('A System Administrator already exists.');
        }

        // User::create() hashes the password and uses a prepared statement.
        $admin->create($name, $email, $password, 'system_admin');

        $messageType = 'success';
        $message = 'The first System Administrator was created successfully. Remove or disable backend/setup/create_admin.php before normal use.';
    }
} catch (Throwable $e) {
    $messageType = 'error';
    $message = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Initial Administrator Setup</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f1f8; margin: 0; padding: 40px 16px; }
        .card { max-width: 520px; margin: auto; background: #fff; padding: 28px; border-radius: 14px; box-shadow: 0 8px 30px rgba(0,0,0,.08); }
        h1 { margin-top: 0; color: #25143f; }
        p { line-height: 1.6; }
        label { display: block; margin-top: 16px; font-weight: 600; }
        input { width: 100%; box-sizing: border-box; padding: 12px; margin-top: 7px; border: 1px solid #ccc; border-radius: 8px; }
        button { width: 100%; margin-top: 22px; padding: 12px; border: 0; border-radius: 8px; background: #25143f; color: #fff; font-size: 16px; cursor: pointer; }
        .message { padding: 12px; border-radius: 8px; margin-bottom: 18px; }
        .success { background: #e8f7ed; color: #176b35; }
        .error { background: #fdeaea; color: #9a1f1f; }
        .info { background: #eef4ff; color: #244a86; }
        .note { font-size: 13px; color: #666; margin-top: 16px; }
    </style>
</head>
<body>
<div class="card">
    <h1>Initial System Administrator</h1>
    <p>Create the first administrator account for the Student Complaints &amp; Suggestions Management System.</p>

    <?php if ($message !== ''): ?>
        <div class="message <?= htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8') ?>">
            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if ($messageType !== 'error' || !isset($adminCount) || $adminCount === 0): ?>
        <?php if ($messageType !== 'success' && (!isset($adminCount) || $adminCount === 0)): ?>
            <form method="post" autocomplete="off">
                <label for="name">Name</label>
                <input id="name" name="name" type="text" required maxlength="120">

                <label for="email">Email</label>
                <input id="email" name="email" type="email" required maxlength="190">

                <label for="password">Password</label>
                <input id="password" name="password" type="password" required minlength="8">

                <label for="confirm_password">Confirm Password</label>
                <input id="confirm_password" name="confirm_password" type="password" required minlength="8">

                <button type="submit">Create System Administrator</button>
            </form>
        <?php endif; ?>
    <?php endif; ?>

    <p class="note">This setup page is only for the initial administrator. After successful creation, delete or disable this file.</p>
</div>
</body>
</html>
