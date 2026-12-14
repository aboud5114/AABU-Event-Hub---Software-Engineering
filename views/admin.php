<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError   = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$events  = $events ?? [];
$reports = $reports ?? [];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة الإدارة والتقارير - AABU Event Hub</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; margin: 0; padding: 24px; }
        .container { max-width: 1040px; margin: auto; }
        .card { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,.06); margin-bottom: 20px; }
        h2, h3 { margin-top: 0; color: #1b365d; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; font-size: 13px; }
        input { width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 5px; box-sizing: border-box; }
        button { padding: 8px 14px; border: none; border-radius: 5px; cursor: pointer; color: #fff; background: #1b365d; }
        button:hover { background: #2c5282; }
        .btn-delete { background: #b91c1c; }
        .btn-delete:hover { background: #991b1b; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #e5e7eb; padding: 10px; text-align: right; font-size: 14px; }
        th { background: #f1f5f9; }
        .low-seats { color: #b45309; font-weight: bold; }
        .alert-error { background: #fde8e8; color: #9b1c1c; padding: 10px; border-radius: 5px; margin-bottom: 14px; }
        .alert-success { background: #def7ec; color: #03543f; padding: 10px; border-radius: 5px; margin-bottom: 14px; }
    </style>
</head>
<body>
<div class="container">
    <div class="card">
        <h2>لوحة إدارة الفعاليات والتقارير</h2>

        <?php if ($flashError): ?>
            <div class="alert-error"><?= htmlspecialchars($flashError) ?></div>
        <?php endif; ?>

        <?php if ($flashSuccess): ?>
            <div class="alert-success"><?= htmlspecialchars($flashSuccess) ?></div>
        <?php endif; ?>

        <h3>إضافة فعالية جديدة</h3>
        <form action="../src/admin/manage_events.php" method="POST">
            <input type="hidden" name="action" value="create">
            <div class="grid">
                <div>
                    <label for="create_title">عنوان الفعالية</label>
                    <input type="text" id="create_title" name="title" required>
                </div>
                <div>
                    <label for="create_category">التصنيف</label>
                    <input type="text" id="create_category" name="category" required>
                </div>
                <div>
                    <label for="create_date">الموعد</label>
                    <input type="datetime-local" id="create_date" name="event_date" required>
                </div>
                <div>
                    <label for="create_location">المكان</label>
                    <input type="text" id="create_location" name="location" required>
                </div>
                <div>
                    <label for="create_capacity">السعة الكلية</label>
                    <input type="number" id="create_capacity" name="capacity" min="1" required>
                </div>
            </div>
            <div style="margin-top: 12px;">
                <button type="submit">إضافة الفعالية</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h3>إدارة الفعاليات الحالية</h3>
        <?php if (empty($events)): ?>
            <p>لا توجد فعاليات حالياً.</p>
        <?php else: ?>
            <?php foreach ($events as $ev): ?>
                <?php
                $idEvent   = (int)($ev['id_event'] ?? 0);
                $seatsLeft = (int)($ev['seats_left'] ?? 0);
                ?>
                <div style="border: 1px solid #e5e7eb; padding: 12px; border-radius: 6px; margin-bottom: 12px;">
                    <form action="../src/admin/manage_events.php" method="POST">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="id_event" value="<?= $idEvent ?>">
                        <div class="grid">
                            <div>
                                <label>العنوان</label>
                                <input type="text" name="title" value="<?= htmlspecialchars($ev['title'] ?? '') ?>" required>
                            </div>
                            <div>
                                <label>التصنيف</label>
                                <input type="text" name="category" value="<?= htmlspecialchars($ev['category'] ?? '') ?>" required>
                            </div>
                            <div>
                                <label>الموعد</label>
                                <input type="text" name="event_date" value="<?= htmlspecialchars($ev['event_date'] ?? '') ?>" required>
                            </div>
                            <div>
                                <label>المكان</label>
                                <input type="text" name="location" value="<?= htmlspecialchars($ev['location'] ?? '') ?>" required>
                            </div>
                            <div>
                                <label>السعة</label>
                                <input type="number" name="capacity" min="1" value="<?= (int)($ev['capacity'] ?? 1) ?>" required>
                            </div>
                        </div>
                        <div style="margin-top: 10px; display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                            <button type="submit">حفظ التعديل</button>
                            <span class="<?= $seatsLeft <= 10 ? 'low-seats' : '' ?>">
                                المقاعد المتبقية: <?= $seatsLeft ?><?= $seatsLeft <= 10 ? ' (تنبيه: قريبة من النفاد)' : '' ?>
                            </span>
                        </div>
                    </form>

                    <form action="../src/admin/manage_events.php" method="POST" style="margin-top: 8px;">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id_event" value="<?= $idEvent ?>">
                        <button type="submit" class="btn-delete">حذف الفعالية</button>
                    </form>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="card">
        <h3>ملخص التقارير (الحضور والتقييمات)</h3>
        <table>
            <thead>
                <tr>
                    <th>الفعالية</th>
                    <th>عدد التسجيلات المؤكدة</th>
                    <th>المقاعد المتبقية</th>
                    <th>متوسط التقييم</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($reports)): ?>
                    <tr><td colspan="4">لا توجد بيانات تقارير معروضة حالياً.</td></tr>
                <?php else: ?>
                    <?php foreach ($reports as $rep): ?>
                        <?php $rSeats = (int)($rep['seats_left'] ?? 0); ?>
                        <tr>
                            <td><?= htmlspecialchars($rep['title'] ?? '') ?></td>
                            <td><?= (int)($rep['confirmed_count'] ?? 0) ?></td>
                            <td class="<?= $rSeats <= 10 ? 'low-seats' : '' ?>"><?= $rSeats ?></td>
                            <td><?= htmlspecialchars((string)($rep['avg_rating'] ?? '—')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>