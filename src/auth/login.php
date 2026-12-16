<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('../../views/login.php');
}

$usernameInput = trim($_POST['username'] ?? '');
$passwordInput = $_POST['password'] ?? '';

if ($usernameInput === '' || $passwordInput === '') {
    set_flash('error', 'Please enter your username and password.');
    redirect_to('../../views/login.php');
}

$stmt = $pdo->prepare(
    'SELECT id_user, username, full_name, password_hash, role
     FROM users
     WHERE username = :username
     LIMIT 1'
);
$stmt->execute(['username' => $usernameInput]);
$user = $stmt->fetch();

if (!$user || !password_verify($passwordInput, $user['password_hash'])) {
    set_flash('error', 'Invalid username or password.');
    redirect_to('../../views/login.php');
}

session_regenerate_id(true);

$_SESSION['user_id'] = (int) $user['id_user'];
$_SESSION['username'] = $user['username'];
$_SESSION['full_name'] = $user['full_name'];
$_SESSION['role'] = $user['role'];

if ($user['role'] === 'Admin') {
    redirect_to('../../views/admin/dashboard.php');
}

redirect_to('../../views/events/index.php');
