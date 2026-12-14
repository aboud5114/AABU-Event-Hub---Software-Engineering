<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError   = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$events = $events ?? [];
$q         = $_GET['q'] ?? '';
$category  = $_GET['category'] ?? '';
$eventDate = $_GET['event_date'] ?? '';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الفعاليات - AABU Event Hub</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; margin: 0; padding: 24px; }
        .container { max-width: 960px; margin: auto; }
        .card { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,.06); margin-bottom: 20px; }
        h2 { margin-top: 0; color: #1b365d; }
        .filters { display: flex; gap: 12px; flex-wrap: wrap; align-items: end; }
        .field { flex: 1; min-width: 180px; }
        label { display: block; margin-bottom: 6px; font-weight: bold; }
        input, select { width: 100%; padding: 9px; border: 1px solid #ccc; border-radius: 5px; box-sizing: border-box; }
        button { padding: 9px 16px; background: #1b365d; color: #fff; border: none; border-radius: 5px; cursor: pointer; }
        button:hover { background: #2c5282; }
        button:disabled { background: #9ca3af; cursor: not-allowed; }
        .alert-error { background: #fde8e8; color: #9b1c1c; padding: 10px; border-radius: 5px; margin-bottom: 14px; }
        .alert-success { background: #def7ec; color: #03543f; padding: 10px; border-radius: 5px; margin-bottom: 14px; }
        .low-seats { color: #b45309; font-weight: bold; font-size: 13px; margin-top: 4px; }
        .event-item { border: 1px solid #e5e7eb; border-radius: 6px; padding: 14px; margin-bottom: 12px; display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
    </style>
</head>
<body>
<div class="container">
    <div class="card">
        <h2>تصفح والبحث عن الفعاليات</h2>

        <?php if ($flashError): ?>
            <div class="alert-error"><?= htmlspecialchars($flashError) ?></div>
        <?php endif; ?>

        <?php if ($flashSuccess): ?>
            <div class="alert-success"><?= htmlspecialchars($flashSuccess) ?></div>
        <?php endif; ?>

        <form action="../src/events/search.php" method="GET" class="filters">
            <div class="field">
                <label for="q">بحث بالعنوان</label>
                <input type="text" id="q" name="q" value="<?= htmlspecialchars($q) ?>">
            </div>

            <div class="field">
                <label for="category">التصنيف</label>
                <input type="text" id="category" name="category" value="<?= htmlspecialchars($category) ?>">
            </div>

            <div class="field">
                <label for="event_date">التاريخ</label>
                <input type="date" id="event_date" name="event_date" value="<?= htmlspecialchars($eventDate) ?>">
            </div>

            <div>
                <button type="submit">بحث</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h3>قائمة الفعاليات</h3>

        <?php if (empty($events)): ?>
            <p>لا توجد فعاليات معروضة حالياً.</p>
        <?php else: ?>
            <?php foreach ($events as $ev): ?>
                <?php $seatsLeft = (int)($ev['seats_left'] ?? 0); ?>
                <div class="event-item">
                    <div>
                        <strong><?= htmlspecialchars($ev['title'] ?? '') ?></strong>
                        <div>التصنيف: <?= htmlspecialchars($ev['category'] ?? '') ?> | الموعد: <?= htmlspecialchars($ev['event_date'] ?? '') ?> | المكان: <?= htmlspecialchars($ev['location'] ?? '') ?></div>
                        <div>المقاعد المتبقية: <?= $seatsLeft ?></div>
                        <?php if ($seatsLeft > 0 && $seatsLeft <= 10): ?>
                            <div class="low-seats">تنبيه: المقاعد المتبقية قليلة (<?= $seatsLeft ?> أو أقل)</div>
                        <?php endif; ?>
                    </div>

                    <form action="../src/registrations/register.php" method="POST">
                        <input type="hidden" name="id_event" value="<?= (int)($ev['id_event'] ?? 0) ?>">
                        <button type="submit" <?= $seatsLeft <= 0 ? 'disabled' : '' ?>>
                            <?= $seatsLeft <= 0 ? 'مكتمل' : 'تسجيل' ?>
                        </button>
                    </form>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
</body>
</html>