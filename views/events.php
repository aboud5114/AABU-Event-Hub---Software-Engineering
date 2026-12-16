<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../src/helpers.php';

require_login();

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError   = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$q         = trim($_GET['q'] ?? '');
$category  = trim($_GET['category'] ?? '');
$eventDate = trim($_GET['event_date'] ?? '');

$sql = 'SELECT
            e.id_event,
            e.title,
            e.category,
            e.event_date,
            e.location,
            e.capacity,
            GREATEST(
                e.capacity - COALESCE(
                    (SELECT COUNT(*) FROM registrations r WHERE r.id_event = e.id_event AND r.status = "Registered"),
                    0
                ),
                0
            ) AS seats_left
        FROM events e
        WHERE e.event_date >= NOW()';

$params = [];

if ($q !== '') {
    $sql .= ' AND e.title LIKE :q';
    $params['q'] = '%' . $q . '%';
}
if ($category !== '') {
    $sql .= ' AND e.category = :category';
    $params['category'] = $category;
}
if ($eventDate !== '') {
    $sql .= ' AND DATE(e.event_date) = :event_date';
    $params['event_date'] = $eventDate;
}

$sql .= ' ORDER BY e.event_date ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$events = $stmt->fetchAll();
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
        .nav-bar { display: flex; gap: 12px; margin-bottom: 16px; flex-wrap: wrap; }
        .nav-bar a { text-decoration: none; background: #fff; color: #1b365d; padding: 8px 14px; border-radius: 6px; font-weight: bold; box-shadow: 0 1px 4px rgba(0,0,0,.06); }
        .nav-bar a:hover { background: #e5e7eb; }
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
    <div class="nav-bar">
        <a href="events.php">تصفح الفعاليات</a>
        <a href="my_registrations.php">تسجيلاتي والتقييم</a>
    </div>

    <div class="card">
        <h2>تصفح والبحث عن الفعاليات</h2>

        <div id="ajaxFeedback"></div>

        <?php if ($flashError): ?>
            <div class="alert-error"><?= htmlspecialchars($flashError) ?></div>
        <?php endif; ?>

        <?php if ($flashSuccess): ?>
            <div class="alert-success"><?= htmlspecialchars($flashSuccess) ?></div>
        <?php endif; ?>

        <form id="searchForm" action="../src/events/search.php" method="GET" class="filters">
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

        <div id="eventsList">
            <?php if (empty($events)): ?>
                <p>لا توجد فعاليات معروضة حالياً.</p>
            <?php else: ?>
                <?php foreach ($events as $ev): ?>
                    <?php $seatsLeft = (int)($ev['seats_left'] ?? 0); ?>
                    <div class="event-item" data-event-id="<?= (int)($ev['id_event'] ?? 0) ?>">
                        <div>
                            <strong><?= htmlspecialchars($ev['title'] ?? '') ?></strong>
                            <div>التصنيف: <?= htmlspecialchars($ev['category'] ?? '') ?> | الموعد: <?= htmlspecialchars($ev['event_date'] ?? '') ?> | المكان: <?= htmlspecialchars($ev['location'] ?? '') ?></div>
                            <div>المقاعد المتبقية: <span class="seats-count"><?= $seatsLeft ?></span></div>
                            <?php if ($seatsLeft > 0 && $seatsLeft <= 10): ?>
                                <div class="low-seats">تنبيه: المقاعد المتبقية قليلة (<?= $seatsLeft ?> أو أقل)</div>
                            <?php endif; ?>
                        </div>

                        <form action="../src/registrations/register.php" method="POST" class="register-form">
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
</div>

<script>
const searchForm = document.getElementById('searchForm');
const eventsList = document.getElementById('eventsList');
const feedbackBox = document.getElementById('ajaxFeedback');

function showFeedback(message, isSuccess) {
    feedbackBox.innerHTML = `<div class="${isSuccess ? 'alert-success' : 'alert-error'}">${escapeHtml(message)}</div>`;
}

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function renderEvents(items) {
    if (!Array.isArray(items) || items.length === 0) {
        eventsList.innerHTML = '<p>لا توجد فعاليات مطابقة للبحث حالياً.</p>';
        return;
    }

    eventsList.innerHTML = items.map((ev) => {
        const seatsLeft = Number(ev.seats_left ?? 0);
        const isFull = seatsLeft <= 0;
        const lowSeatHtml = (!isFull && seatsLeft <= 10)
            ? `<div class="low-seats">تنبيه: المقاعد المتبقية قليلة (${seatsLeft} أو أقل)</div>`
            : '';

        return `
            <div class="event-item" data-event-id="${Number(ev.id_event ?? 0)}">
                <div>
                    <strong>${escapeHtml(ev.title)}</strong>
                    <div>التصنيف: ${escapeHtml(ev.category)} | الموعد: ${escapeHtml(ev.event_date)} | المكان: ${escapeHtml(ev.location)}</div>
                    <div>المقاعد المتبقية: <span class="seats-count">${seatsLeft}</span></div>
                    ${lowSeatHtml}
                </div>
                <form action="../src/registrations/register.php" method="POST" class="register-form">
                    <input type="hidden" name="id_event" value="${Number(ev.id_event ?? 0)}">
                    <button type="submit" ${isFull ? 'disabled' : ''}>${isFull ? 'مكتمل' : 'تسجيل'}</button>
                </form>
            </div>
        `;
    }).join('');
}

searchForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const params = new URLSearchParams(new FormData(searchForm));
    if (params.has('event_date') && !params.has('date')) {
        params.set('date', params.get('event_date'));
    }

    try {
        const res = await fetch(`${searchForm.getAttribute('action')}?${params.toString()}`);
        const data = await res.json();
        if (!res.ok || !data.success) {
            eventsList.innerHTML = `<p>${escapeHtml(data.message || 'تعذر جلب الفعاليات.')}</p>`;
            return;
        }
        renderEvents(data.events);
    } catch (err) {
        eventsList.innerHTML = '<p>تعذر الاتصال بالخادم أثناء البحث.</p>';
    }
});

eventsList.addEventListener('submit', async (e) => {
    const form = e.target.closest('.register-form');
    if (!form) return;
    e.preventDefault();

    try {
        const res = await fetch(form.getAttribute('action'), {
            method: 'POST',
            body: new FormData(form)
        });
        const data = await res.json();
        showFeedback(data.message || (data.success ? 'تم التسجيل بنجاح.' : 'تعذر إتمام التسجيل.'), Boolean(data.success));

        if (data.success) {
            const item = form.closest('.event-item');
            const seatsSpan = item ? item.querySelector('.seats-count') : null;
            if (seatsSpan) {
                const nextSeats = Math.max(0, Number(seatsSpan.textContent) - 1);
                seatsSpan.textContent = String(nextSeats);
                const btn = form.querySelector('button');
                if (btn && nextSeats <= 0) {
                    btn.disabled = true;
                    btn.textContent = 'مكتمل';
                }
            }
        }
    } catch (err) {
        showFeedback('تعذر الاتصال بالخادم أثناء التسجيل.', false);
    }
});
</script>
</body>
</html>