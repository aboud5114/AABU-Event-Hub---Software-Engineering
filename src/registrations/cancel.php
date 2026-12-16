<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../helpers.php';

require_student();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'POST request required.'], 405);
}

$registrationId = filter_input(INPUT_POST, 'id_reg', FILTER_VALIDATE_INT);
if (!$registrationId || $registrationId < 1) {
    json_response(['success' => false, 'message' => 'A valid registration ID is required.'], 422);
}

try {
    $pdo->beginTransaction();

    $regStmt = $pdo->prepare(
        'SELECT r.id_reg, r.id_event, r.status, e.event_date, e.capacity, e.seats_left
         FROM registrations r
         INNER JOIN events e ON e.id_event = r.id_event
         WHERE r.id_reg = :id_reg AND r.id_user = :id_user
         FOR UPDATE'
    );
    $regStmt->execute([
        'id_reg' => $registrationId,
        'id_user' => (int) $_SESSION['user_id'],
    ]);
    $registration = $regStmt->fetch();

    if (!$registration) {
        $pdo->rollBack();
        json_response(['success' => false, 'message' => 'Registration not found.'], 404);
    }
    if ($registration['status'] === 'Cancelled') {
        $pdo->rollBack();
        json_response(['success' => false, 'message' => 'This registration is already cancelled.'], 409);
    }
    if (strtotime($registration['event_date']) <= time()) {
        $pdo->rollBack();
        json_response(['success' => false, 'message' => 'Cancellation is closed because the event has started or ended.'], 409);
    }

    $updateReg = $pdo->prepare(
        "UPDATE registrations SET status = 'Cancelled' WHERE id_reg = :id_reg"
    );
    $updateReg->execute(['id_reg' => $registrationId]);

    $updateSeats = $pdo->prepare(
        'UPDATE events
         SET seats_left = LEAST(capacity, seats_left + 1)
         WHERE id_event = :id_event'
    );
    $updateSeats->execute(['id_event' => $registration['id_event']]);

    $pdo->commit();
    json_response(['success' => true, 'message' => 'Registration cancelled and one seat returned.']);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Cancellation failed: ' . $exception->getMessage());
    json_response(['success' => false, 'message' => 'Cancellation could not be completed.'], 500);
}
