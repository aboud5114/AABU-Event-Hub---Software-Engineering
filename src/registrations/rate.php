<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../helpers.php';

require_student();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'POST request required.'], 405);
}

$eventId = filter_input(INPUT_POST, 'id_event', FILTER_VALIDATE_INT);
$score = filter_input(INPUT_POST, 'score', FILTER_VALIDATE_INT);
$comment = trim($_POST['comment'] ?? '');

if (!$eventId || $eventId < 1 || !$score || $score < 1 || $score > 5) {
    json_response(['success' => false, 'message' => 'Provide a valid event ID and a score from 1 to 5.'], 422);
}

$eventStmt = $pdo->prepare('SELECT event_date FROM events WHERE id_event = :id_event');
$eventStmt->execute(['id_event' => $eventId]);
$event = $eventStmt->fetch();

if (!$event) {
    json_response(['success' => false, 'message' => 'Event not found.'], 404);
}
if (strtotime($event['event_date']) >= time()) {
    json_response(['success' => false, 'message' => 'You can rate this event only after it has ended.'], 409);
}

$regStmt = $pdo->prepare(
    "SELECT id_reg FROM registrations
     WHERE id_user = :id_user AND id_event = :id_event AND status = 'Confirmed'"
);
$regStmt->execute([
    'id_user' => (int) $_SESSION['user_id'],
    'id_event' => $eventId,
]);

if (!$regStmt->fetch()) {
    json_response(['success' => false, 'message' => 'You must have a confirmed registration to rate this event.'], 403);
}

try {
    $insert = $pdo->prepare(
        'INSERT INTO ratings (id_user, id_event, score, comment, rating_date)
         VALUES (:id_user, :id_event, :score, :comment, NOW())'
    );
    $insert->execute([
        'id_user' => (int) $_SESSION['user_id'],
        'id_event' => $eventId,
        'score' => $score,
        'comment' => $comment !== '' ? $comment : null,
    ]);

    json_response(['success' => true, 'message' => 'Your rating has been saved.']);
} catch (PDOException $exception) {
    if ($exception->getCode() === '23000') {
        json_response(['success' => false, 'message' => 'You have already rated this event.'], 409);
    }
    error_log('Rating failed: ' . $exception->getMessage());
    json_response(['success' => false, 'message' => 'Rating could not be saved.'], 500);
}
