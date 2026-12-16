<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../src/helpers.php';

require_admin();

$events  = [];
$reports = [];
$loadError = null;

try {
    $sql = "
        SELECT e.id_event, e.title, e.category, e.event_date, e.location,
               e.capacity, e.seats_left,
               (SELECT COUNT(*) FROM registrations r
                WHERE r.id_event = e.id_event AND r.status = 'Confirmed') AS confirmed_registrations,
               (SELECT ROUND(AVG(rt.score), 2) FROM ratings rt
                WHERE rt.id_event = e.id_event) AS average_rating,
               CASE
                 WHEN e.capacity > 0 AND e.seats_left <= CEIL(e.capacity * 0.10)
                 THEN 1 ELSE 0
               END AS low_seat_warning
        FROM events e
        ORDER BY e.event_date DESC
    ";
    $rows = $pdo->query($sql)->fetchAll();
    $events  = $rows;
    $reports = $rows;
} catch (Throwable $e) {
    error_log('Failed loading admin events: ' . $e->getMessage());
    $loadError = 'تعذر تحميل بيانات الفعاليات والتقارير حالياً.';
}

function toDatetimeLocalValue(string $dbDate): string
{
    $clean = str_replace(' ', 'T', trim($dbDate));
    if (strlen($clean) >= 16) {
        return substr($clean, 0, 16);
    }
    return $clean;
}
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
        .hidden { display: none; }
    </style>
</head>
<body>
<div class="container">
    <div class="card">
        <h2>لوحة إدارة الفعاليات والتقارير</h2>

        <div id="alertError" class="alert-error <?= $loadError ? '' : 'hidden' ?>">
            <?= $loadError ? htmlspecialchars($loadError) : '' ?>
        </div>
        <div id="alertSuccess" class="alert-success hidden"></div>

        <h3>إضافة فعالية جديدة</h3>
        <form id="addEventForm" action="../src/admin/manage_events.php" method="POST">
            <input type="hidden" name="action" value="add">
            <div class="grid">
                <div>
                    <label for="create_title">عنوان الفعالية</label>
                    <input type="text" id="create_title" name="title" maxlength="200" required>
                </div>
                <div>
                    <label for="create_category">التصنيف</label>
                    <input type="text" id="create_category" name="category" maxlength="100" required>
                </div>
                <div>
                    <label for="create_date">الموعد</label>
                    <input type="datetime-local" id="create_date" name="event_date" required>
                </div>
                <div>
                    <label for="create_location">المكان</label>
                    <input type="text" id="create_location" name="location" maxlength="200" required>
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
                $lowWarning = !empty($ev['low_seat_warning']);
                ?>
                <div style="border: 1px solid #e5e7eb; padding: 12px; border-radius: 6px; margin-bottom: 12px;">
                    <form class="event-action-form" action="../src/admin/manage_events.php" method="POST">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="id_event" value="<?= $idEvent ?>">
                        <div class="grid">
                            <div>
                                <label>العنوان</label>
                                <input type="text" name="title" maxlength="200" value="<?= htmlspecialchars($ev['title'] ?? '') ?>" required>
                            </div>
                            <div>
                                <label>التصنيف</label>
                                <input type="text" name="category" maxlength="100" value="<?= htmlspecialchars($ev['category'] ?? '') ?>" required>
                            </div>
                            <div>
                                <label>الموعد</label>
                                <input type="datetime-local" name="event_date" value="<?= htmlspecialchars(toDatetimeLocalValue((string)($ev['event_date'] ?? ''))) ?>" required>
                            </div>
                            <div>
                                <label>المكان</label>
                                <input type="text" name="location" maxlength="200" value="<?= htmlspecialchars($ev['location'] ?? '') ?>" required>
                            </div>
                            <div>
                                <label>السعة</label>
                                <input type="number" name="capacity" min="1" value="<?= (int)($ev['capacity'] ?? 1) ?>" required>
                            </div>
                        </div>
                        <div style="margin-top: 10px; display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                            <button type="submit">حفظ التعديل</button>
                            <span class="<?= $lowWarning ? 'low-seats' : '' ?>">
                                المقاعد المتبقية: <?= $seatsLeft ?><?= $lowWarning ? ' (تنبيه: قريبة من النفاد)' : '' ?>
                            </span>
                        </div>
                    </form>

                    <form class="event-action-form" action="../src/admin/manage_events.php" method="POST" style="margin-top: 8px;">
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
                        <?php
                        $rSeats = (int)($rep['seats_left'] ?? 0);
                        $rLow   = !empty($rep['low_seat_warning']);
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($rep['title'] ?? '') ?></td>
                            <td><?= (int)($rep['confirmed_registrations'] ?? 0) ?></td>
                            <td class="<?= $rLow ? 'low-seats' : '' ?>"><?= $rSeats ?></td>
                            <td><?= htmlspecialchars((string)($rep['average_rating'] ?? '—')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
const alertError   = document.getElementById('alertError');
const alertSuccess = document.getElementById('alertSuccess');

function showError(msg) {
    alertSuccess.classList.add('hidden');
    alertSuccess.textContent = '';
    alertError.textContent = msg || 'حدث خطأ أثناء تنفيذ العملية.';
    alertError.classList.remove('hidden');
}

function showSuccess(msg) {
    alertError.classList.add('hidden');
    alertError.textContent = '';
    alertSuccess.textContent = msg || 'تمت العملية بنجاح.';
    alertSuccess.classList.remove('hidden');
}

async function submitEventForm(form) {
    const formData = new FormData(form);
    const rawDate = formData.get('event_date');
    if (typeof rawDate === 'string' && rawDate.includes('T')) {
        const normalized = rawDate.replace('T', ' ');
        formData.set('event_date', normalized.length === 16 ? `${normalized}:00` : normalized);
    }

    try {
        const response = await fetch(form.getAttribute('action'), {
            method: 'POST',
            body: formData
        });
        const data = await response.json();

        if (!response.ok || !data.success) {
            showError(data.message);
            return;
        }

        showSuccess(data.message);
        setTimeout(() => window.location.reload(), 500);
    } catch (err) {
        showError('تعذر الاتصال بالخادم.');
    }
}

document.querySelectorAll('form#addEventForm, form.event-action-form').forEach((form) => {
    form.addEventListener('submit', (e) => {
        e.preventDefault();
        submitEventForm(form);
    });
});
</script></body>
</html>