<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../helpers.php';

require_student();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'POST request required.'], 405);
}

$eventId = filter_input(INPUT_POST, 'id_event', FILTER_VALIDATE_INT);
if (!$eventId || $eventId < 1) {
    json_response(['success' => false, 'message' => 'A valid event ID is required.'], 422);
}

$userId = (int) $_SESSION['user_id'];

try {
    $pdo->beginTransaction();

    $eventStmt = $pdo->prepare(
        'SELECT id_event, seats_left, event_date
         FROM events
         WHERE id_event = :id_event
         FOR UPDATE'
    );
    $eventStmt->execute(['id_event' => $eventId]);
    $event = $eventStmt->fetch();

    if (!$event) {
        $pdo->rollBack();
        json_response(['success' => false, 'message' => 'Event not found.'], 404);
    }
    if (strtotime($event['event_date']) <= time()) {
        $pdo->rollBack();
        json_response(['success' => false, 'message' => 'Registration is closed for this event.'], 409);
    }
    if ((int) $event['seats_left'] < 1) {
        $pdo->rollBack();
        json_response(['success' => false, 'message' => 'This event is full.'], 409);
    }

    $existingStmt = $pdo->prepare(
        'SELECT id_reg, status
         FROM registrations
         WHERE id_user = :id_user AND id_event = :id_event
         FOR UPDATE'
    );
    $existingStmt->execute(['id_user' => $userId, 'id_event' => $eventId]);
    $existing = $existingStmt->fetch();

    if ($existing && $existing['status'] === 'Confirmed') {
        $pdo->rollBack();
        json_response(['success' => false, 'message' => 'You are already registered for this event.'], 409);
    }

    if ($existing) {
        $updateReg = $pdo->prepare(
            "UPDATE registrations
             SET status = 'Confirmed', registered_at = NOW()
             WHERE id_reg = :id_reg"
        );
        $updateReg->execute(['id_reg' => $existing['id_reg']]);
    } else {
        $insertReg = $pdo->prepare(
            "INSERT INTO registrations (id_user, id_event, status, registered_at)
             VALUES (:id_user, :id_event, 'Confirmed', NOW())"
        );
        $insertReg->execute(['id_user' => $userId, 'id_event' => $eventId]);
    }

    $updateSeats = $pdo->prepare(
        'UPDATE events SET seats_left = seats_left - 1
         WHERE id_event = :id_event AND seats_left > 0'
    );
    $updateSeats->execute(['id_event' => $eventId]);

    if ($updateSeats->rowCount() !== 1) {
        throw new RuntimeException('Could not reserve a seat.');
    }

    $pdo->commit();
    json_response(['success' => true, 'message' => 'Registration confirmed.']);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Registration failed: ' . $exception->getMessage());
    json_response(['success' => false, 'message' => 'Registration could not be completed.'], 500);
}
