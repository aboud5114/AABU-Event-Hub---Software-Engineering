<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['user_id']) || strcasecmp($_SESSION['role'] ?? '', 'Admin') !== 0) {
    $_SESSION['flash_error'] = 'غير مصرح لك بالدخول إلى هذه الصفحة.';
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../config/db.php';

$eventId = filter_input(INPUT_GET, 'id_event', FILTER_VALIDATE_INT);

if (!$eventId || $eventId <= 0) {
    $_SESSION['flash_error'] = 'معرّف الفعالية غير صالح.';
    header('Location: admin.php');
    exit;
}

$stmt = $pdo->prepare('SELECT id_event, title, category, event_date, location, capacity FROM events WHERE id_event = :id_event LIMIT 1');
$stmt->execute(['id_event' => $eventId]);
$event = $stmt->fetch();

if (!$event) {
    $_SESSION['flash_error'] = 'الفعالية غير موجودة.';
    header('Location: admin.php');
    exit;
}

$formattedDate = date('Y-m-d\TH:i', strtotime($event['event_date']));
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تعديل الفعالية - AABU Event Hub</title>
</head>
<body>
    <?php require __DIR__ . '/partials/navbar.php'; ?>
    <?php require __DIR__ . '/partials/flash_messages.php'; ?>

    <h2>تعديل بيانات الفعالية</h2>

    <form action="../src/admin/manage_events.php" method="POST">
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id_event" value="<?= (int) $event['id_event'] ?>">

        <div>
            <label for="title">عنوان الفعالية</label>
            <input type="text" id="title" name="title" value="<?= htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8') ?>" required>
        </div>

        <div>
            <label for="category">التصنيف</label>
            <input type="text" id="category" name="category" value="<?= htmlspecialchars($event['category'], ENT_QUOTES, 'UTF-8') ?>" required>
        </div>

        <div>
            <label for="event_date">تاريخ ووقت الفعالية</label>
            <input type="datetime-local" id="event_date" name="event_date" value="<?= $formattedDate ?>" required>
        </div>

        <div>
            <label for="location">المكان</label>
            <input type="text" id="location" name="location" value="<?= htmlspecialchars($event['location'], ENT_QUOTES, 'UTF-8') ?>" required>
        </div>

        <div>
            <label for="capacity">السعة</label>
            <input type="number" id="capacity" name="capacity" min="1" value="<?= (int) $event['capacity'] ?>" required>
        </div>

        <button type="submit">حفظ التعديلات</button>
        <a href="admin.php">إلغاء</a>
    </form>
</body>
</html>