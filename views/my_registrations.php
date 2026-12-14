<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError   = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$registrations = $registrations ?? [];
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
    <div class="card">
        <h2>تسجيلاتي في الفعاليات</h2>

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
                $status  = $reg['status'] ?? 'Confirmed';
                ?>
                <div class="reg-item">
                    <div class="reg-top">
                        <div>
                            <strong><?= htmlspecialchars($reg['title'] ?? 'فعالية') ?></strong>
                            <div>الحالة: <?= htmlspecialchars($status) ?> | الموعد: <?= htmlspecialchars($reg['event_date'] ?? '') ?></div>
                        </div>

                        <?php if ($status === 'Confirmed'): ?>
                            <form action="../src/registrations/cancel.php" method="POST">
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
</body>
</html>