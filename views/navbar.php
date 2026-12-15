<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isLoggedIn = !empty($_SESSION['user_id']);
$role = $_SESSION['role'] ?? '';
$fullName = $_SESSION['full_name'] ?? '';
?>

<nav class="navbar">
    <div class="nav-brand">
        <a href="events.php">AABU Event Hub</a>
    </div>

    <ul class="nav-links">
        <li><a href="events.php">الفعاليات</a></li>

        <?php if ($isLoggedIn): ?>
            <li><a href="my_registrations.php">تسجيلاتي</a></li>

            <?php if (strcasecmp($role, 'Admin') === 0): ?>
                <li><a href="admin.php">لوحة الإدارة</a></li>
            <?php endif; ?>

            <li class="user-info">مرحباً، <?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?></li>
            <li><a href="../src/auth/logout.php">تسجيل الخروج</a></li>
        <?php else: ?>
            <li><a href="login.php">تسجيل الدخول</a></li>
        <?php endif; ?>
    </ul>
</nav>