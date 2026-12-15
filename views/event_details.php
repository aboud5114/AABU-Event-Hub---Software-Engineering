<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/db.php';

$eventId = filter_input(INPUT_GET, 'id_event', FILTER_VALIDATE_INT);

if (!$eventId || $eventId <= 0) {
    $_SESSION['flash_error'] = 'رقم الفعالية غير صحيح.';
    header('Location: events.php');
    exit;
}

$stmt = $pdo->prepare(
    "SELECT
        e.id_event,
        e.title,
        e.category,
        e.event_date,
        e.location,
        e.capacity,
        GREATEST(
            e.capacity - (
                SELECT COUNT(*) FROM registrations r
                WHERE r.id_event = e.id_event AND r.status = 'Confirmed'
            ),
            0
        ) AS seats_left
     FROM events e
     WHERE e.id_event = :id_event
     LIMIT 1"
);
$stmt->execute(['id_event' => $eventId]);
$event = $stmt->fetch();

if (!$event) {
    $_SESSION['flash_error'] = 'الفعالية المطلوبة غير موجودة.';
    header('Location: events.php');
    exit;
}

$ratingStmt = $pdo->prepare(
    'SELECT ROUND(AVG(score), 1) AS avg_score, COUNT(*) AS total_reviews
     FROM ratings
     WHERE id_event = :id_event'
);
$ratingStmt->execute(['id_event' => $eventId]);
$ratingInfo = $ratingStmt->fetch();

$reviewsStmt = $pdo->prepare(
    'SELECT rt.score, rt.comment, u.full_name, u.username
     FROM ratings rt
     INNER JOIN users u ON u.id_user = rt.id_user
     WHERE rt.id_event = :id_event
     ORDER BY rt.id_rating DESC'
);
$reviewsStmt->execute(['id_event' => $eventId]);
$reviews = $reviewsStmt->fetchAll();

$seatsLeft = (int) $event['seats_left'];
$eventEnded = strtotime($event['event_date']) <= time();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8') ?> - AABU Event Hub</title>
</head>
<body>
    <?php require __DIR__ . '/partials/navbar.php'; ?>
    <?php require __DIR__ . '/partials/flash_messages.php'; ?>

    <div class="event-details-container">
        <h2><?= htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8') ?></h2>
        <p>التصنيف: <?= htmlspecialchars($event['category'], ENT_QUOTES, 'UTF-8') ?></p>
        <p>التاريخ والوقت: <?= htmlspecialchars($event['event_date'], ENT_QUOTES, 'UTF-8') ?></p>
        <p>المكان: <?= htmlspecialchars($event['location'], ENT_QUOTES, 'UTF-8') ?></p>
        <p>السعة الكلية: <?= (int) $event['capacity'] ?></p>
        <p>المقاعد المتبقية: <?= $seatsLeft ?></p>

        <?php if (!empty($ratingInfo['total_reviews'])): ?>
            <p>متوسط التقييم: <?= $ratingInfo['avg_score'] ?> / 5 (<?= (int) $ratingInfo['total_reviews'] ?> تقييم)</p>
        <?php endif; ?>

        <?php if (!$eventEnded): ?>
            <form action="../src/registrations/register.php" method="POST">
                <input type="hidden" name="id_event" value="<?= (int) $event['id_event'] ?>">
                <button type="submit" <?= $seatsLeft <= 0 ? 'disabled' : '' ?>>
                    <?= $seatsLeft <= 0 ? 'اكتملت المقاعد' : 'تسجيل في الفعالية' ?>
                </button>
            </form>
        <?php else: ?>
            <p>انتهت هذه الفعالية.</p>
        <?php endif; ?>

        <a href="events.php">العودة إلى الفعاليات</a>
    </div>

    <hr>

    <div class="reviews-section">
        <h3>تقييمات الحضور</h3>
        <?php if (empty($reviews)): ?>
            <p>لا توجد تقييمات لهذه الفعالية حتى الآن.</p>
        <?php else: ?>
            <?php foreach ($reviews as $rev): ?>
                <div class="review-item">
                    <strong><?= htmlspecialchars($rev['full_name'] ?: $rev['username'], ENT_QUOTES, 'UTF-8') ?></strong>
                    <span> - التقييم: <?= (int) $rev['score'] ?>/5</span>
                    <?php if (!empty($rev['comment'])): ?>
                        <p><?= htmlspecialchars($rev['comment'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html>