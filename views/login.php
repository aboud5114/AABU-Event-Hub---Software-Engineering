<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError   = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - AABU Event Hub</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; margin: 0; padding: 40px; }
        .box { max-width: 400px; margin: auto; background: #fff; padding: 24px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,.08); }
        h2 { margin-top: 0; color: #1b365d; }
        .field { margin-bottom: 14px; }
        label { display: block; margin-bottom: 6px; font-weight: bold; }
        input { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px; box-sizing: border-box; }
        button { width: 100%; padding: 10px; background: #1b365d; color: #fff; border: none; border-radius: 5px; cursor: pointer; font-size: 15px; }
        button:hover { background: #2c5282; }
        .alert-error { background: #fde8e8; color: #9b1c1c; padding: 10px; border-radius: 5px; margin-bottom: 14px; }
        .alert-success { background: #def7ec; color: #03543f; padding: 10px; border-radius: 5px; margin-bottom: 14px; }
    </style>
</head>
<body>
<div class="box">
    <h2>تسجيل الدخول — AABU Event Hub</h2>

    <?php if ($flashError): ?>
        <div class="alert-error"><?= htmlspecialchars($flashError) ?></div>
    <?php endif; ?>

    <?php if ($flashSuccess): ?>
        <div class="alert-success"><?= htmlspecialchars($flashSuccess) ?></div>
    <?php endif; ?>

    <form action="../src/auth/login.php" method="POST">
        <div class="field">
            <label for="username">اسم المستخدم</label>
            <input type="text" id="username" name="username" required>
        </div>

        <div class="field">
            <label for="password">كلمة المرور</label>
            <input type="password" id="password" name="password" required>
        </div>

        <button type="submit">دخول</button>
    </form>
</div>
</body>
</html>