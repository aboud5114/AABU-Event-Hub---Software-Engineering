<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../src/helpers.php';

require_student();

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError   = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$userId = (int) $_SESSION['user_id'];

$stmt = $pdo->prepare(
    'SELECT
        r.id_reg,
        r.id_event,
        r.status,
        e.title,
        e.event_date,
        e.location
     FROM registrations r
     INNER JOIN events e ON e.id_event = r.id_event
     WHERE r.id_user = :id_user
     ORDER BY e.event_date DESC, r.id_reg DESC'
);
$stmt->execute(['id_user' => $userId]);
$registrations = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيلاتي - AABU Event Hub</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; margin: 0; padding: 24px; }
        .container { max-width: 960px; margin: auto; }
        .nav-bar { display: flex; gap: 12px; margin-bottom: 16px; }
        .nav-bar a { text-decoration: none; background: #fff; color: #1b365d; padding: 8px 14px; border-radius: 6px; font-weight: bold; box-shadow: 0 1px 4px rgba(0,0,0,.06); }
        .nav-bar a:hover { background: #e5e7eb; }
        .card { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,.06); margin-bottom: 20px; }
        h2, h3 { margin-top: 0; color: #1b365d; }
        .reg-item { border: 1px solid #e5e7eb; border-radius: 6px; padding: 14px; margin-bottom: 14px; }
        .reg-top { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
        .btn-cancel { background: #b91c1c; color: #fff; border: none; padding: 8px 14px; border-radius: 5px; cursor: pointer; }
        .btn-cancel:hover { background: #991b1b; }
        .btn-rate { background: #1b365d; color: #fff; border: none; padding: 8px 14px; border-radius: 5px; cursor: pointer; }
        .btn-rate:hover { background: #2c5282; }
        .rate-form { margin-top: 12px; padding-top: 12px; border-top: 1px dashed #d1d5db; display: flex; gap: 10px; flex-wrap: wrap; align-items: end; }
        label { display: block; margin-bottom: 4px; font-weight: bold; font-size: 13px; }
        select, input[type="text"] { padding: 8px; border: 1px solid #ccc; border-radius: 5px; }
        .alert-error { background: #fde8e8; color: #9b1c1c; padding: 10px; border-radius: 5px; margin-bottom: 14px; }
        .alert-success { background: #def7ec; color: #03543f; padding: 10px; border-radius: 5px; margin-bottom: 14px; }
    </style>
</head>
<body>
<div class="container">
    <div class="nav-bar">
        <a href="events.php">تصفح الفعاليات</a>
        <a href="my_registrations.php">تسجيلاتي والتقييم</a>
    </div>

    <div class="card">
        <h2>تسجيلاتي في الفعاليات</h2>

        <div id="ajaxFeedback"></div>

        <?php if ($flashError): ?>
            <div class="alert-error"><?= htmlspecialchars($flashError) ?></div>
        <?php endif; ?>

        <?php if ($flashSuccess): ?>
            <div class="alert-success"><?= htmlspecialchars($flashSuccess) ?></div>
        <?php endif; ?>

        <?php if (empty($registrations)): ?>
            <p>لا توجد تسجيلات حالياً.</p>
        <?php else: ?>
            <?php foreach ($registrations as $reg): ?>
                <?php
                $idReg   = (int)($reg['id_reg'] ?? 0);
                $idEvent = (int)($reg['id_event'] ?? 0);
                $status  = (string)($reg['status'] ?? 'Confirmed');
                ?>
                <div class="reg-item" id="reg-row-<?= $idReg ?>">
                    <div class="reg-top">
                        <div>
                            <strong><?= htmlspecialchars($reg['title'] ?? 'فعالية') ?></strong>
                            <div>الحالة: <span class="reg-status"><?= htmlspecialchars($status) ?></span> | الموعد: <?= htmlspecialchars($reg['event_date'] ?? '') ?> | المكان: <?= htmlspecialchars($reg['location'] ?? '') ?></div>
                        </div>

                        <?php if ($status === 'Confirmed' || $status === 'Registered'): ?>
                            <form action="../src/registrations/cancel.php" method="POST" class="cancel-form" data-reg-id="<?= $idReg ?>">
                                <input type="hidden" name="id_reg" value="<?= $idReg ?>">
                                <button type="submit" class="btn-cancel">إلغاء التسجيل</button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <form action="../src/registrations/rate.php" method="POST" class="rate-form">
                        <input type="hidden" name="id_event" value="<?= $idEvent ?>">
                        <div>
                            <label for="score_<?= $idEvent ?>">التقييم (1–5)</label>
                            <select id="score_<?= $idEvent ?>" name="score" required>
                                <option value="">اختر</option>
                                <option value="1">1</option>
                                <option value="2">2</option>
                                <option value="3">3</option>
                                <option value="4">4</option>
                                <option value="5">5</option>
                            </select>
                        </div>
                        <div style="flex: 1; min-width: 200px;">
                            <label for="comment_<?= $idEvent ?>">تعليق (اختياري)</label>
                            <input type="text" id="comment_<?= $idEvent ?>" name="comment" style="width: 100%; box-sizing: border-box;">
                        </div>
                        <div>
                            <button type="submit" class="btn-rate">إرسال التقييم</button>
                        </div>
                    </form>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
const feedbackBox = document.getElementById('ajaxFeedback');

function showFeedback(message, isSuccess) {
    feedbackBox.innerHTML = `<div class="${isSuccess ? 'alert-success' : 'alert-error'}">${message}</div>`;
}

document.querySelectorAll('.cancel-form').forEach((form) => {
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            const res = await fetch(form.getAttribute('action'), {
                method: 'POST',
                body: new FormData(form)
            });
            const data = await res.json();
            showFeedback(data.message || (data.success ? 'تم إلغاء التسجيل.' : 'تعذر إلغاء التسجيل.'), Boolean(data.success));
            if (data.success) {
                const row = document.getElementById(`reg-row-${form.dataset.regId}`);
                if (row) {
                    const st = row.querySelector('.reg-status');
                    if (st) st.textContent = 'Cancelled';
                    form.remove();
                }
            }
        } catch (err) {
            showFeedback('تعذر الاتصال بالخادم أثناء إلغاء التسجيل.', false);
        }
    });
});

document.querySelectorAll('.rate-form').forEach((form) => {
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            const res = await fetch(form.getAttribute('action'), {
                method: 'POST',
                body: new FormData(form)
            });
            const data = await res.json();
            showFeedback(data.message || (data.success ? 'تم إرسال التقييم.' : 'تعذر إرسال التقييم.'), Boolean(data.success));
            if (data.success) {
                form.reset();
            }
        } catch (err) {
            showFeedback('تعذر الاتصال بالخادم أثناء إرسال التقييم.', false);
        }
    });
});
</script>
</body>
</html>