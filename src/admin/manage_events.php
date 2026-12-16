<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../helpers.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'update') {
        foreach (['title', 'category', 'event_date', 'location'] as $field) {
    if (!is_string($_POST[$field] ?? '')) {
        json_response(['success' => false, 'message' => 'Invalid input.'], 422);
    }
}


$rawDate = str_replace('T', ' ', trim($_POST['event_date'] ?? ''));
if (strlen($rawDate) === 16) {
    $rawDate .= ':00';
}
$date = DateTime::createFromFormat('!Y-m-d H:i:s', $rawDate);
if (!$date || $date->format('Y-m-d H:i:s') !== $rawDate) {
    json_response(['success' => false, 'message' => 'Enter a valid date and time.'], 422);
}

foreach (['title' => 200, 'category' => 100, 'location' => 200] as $field => $max) {
    if (mb_strlen(trim($_POST[$field] ?? '')) > $max) {
        json_response(['success' => false, 'message' => "The {$field} is too long."], 422);
    }
}
        $title = trim($_POST['title'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $eventDate = trim($_POST['event_date'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $capacity = filter_input(INPUT_POST, 'capacity', FILTER_VALIDATE_INT);
        $eventId = filter_input(INPUT_POST, 'id_event', FILTER_VALIDATE_INT);

        if ($title === '' || $category === '' || $eventDate === '' || $location === '' || !$capacity || $capacity < 1) {
            json_response(['success' => false, 'message' => 'Complete all event fields; capacity must be positive.'], 422);
        }

        try {
            if ($action === 'add') {
                $stmt = $pdo->prepare(
                    'INSERT INTO events (title, category, event_date, location, capacity, seats_left)
                     VALUES (:title, :category, :event_date, :location, :capacity, :seats_left)'
                );
                $stmt->execute([
                    'title' => $title,
                    'category' => $category,
                    'event_date' => $eventDate,
                    'location' => $location,
                    'capacity' => $capacity,
                    'seats_left' => $capacity,
                ]);
                json_response(['success' => true, 'message' => 'Event added.']);
            }

            if (!$eventId || $eventId < 1) {
                json_response(['success' => false, 'message' => 'A valid event ID is required.'], 422);
            }

            $pdo->beginTransaction();
            $currentStmt = $pdo->prepare('SELECT capacity, seats_left FROM events WHERE id_event = :id FOR UPDATE');
            $currentStmt->execute(['id' => $eventId]);
            $current = $currentStmt->fetch();

            if (!$current) {
                $pdo->rollBack();
                json_response(['success' => false, 'message' => 'Event not found.'], 404);
            }

            $registeredCountStmt = $pdo->prepare(
                "SELECT COUNT(*) FROM registrations
                 WHERE id_event = :id_event AND status = 'Confirmed'"
            );
            $registeredCountStmt->execute(['id_event' => $eventId]);
            $confirmedCount = (int) $registeredCountStmt->fetchColumn();

            if ($capacity < $confirmedCount) {
                $pdo->rollBack();
                json_response(['success' => false, 'message' => 'Capacity cannot be lower than confirmed registrations.'], 409);
            }

            $newSeatsLeft = $capacity - $confirmedCount;
            $update = $pdo->prepare(
                'UPDATE events
                 SET title = :title, category = :category, event_date = :event_date,
                     location = :location, capacity = :capacity, seats_left = :seats_left
                 WHERE id_event = :id_event'
            );
            $update->execute([
                'title' => $title,
                'category' => $category,
                'event_date' => $eventDate,
                'location' => $location,
                'capacity' => $capacity,
                'seats_left' => $newSeatsLeft,
                'id_event' => $eventId,
            ]);
            $pdo->commit();
            json_response(['success' => true, 'message' => 'Event updated.']);
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Event save failed: ' . $exception->getMessage());
            json_response(['success' => false, 'message' => 'Event could not be saved.'], 500);
        }
    }

    if ($action === 'delete') {
        $eventId = filter_input(INPUT_POST, 'id_event', FILTER_VALIDATE_INT);
        if (!$eventId || $eventId < 1) {
            json_response(['success' => false, 'message' => 'A valid event ID is required.'], 422);
        }

        $stmt = $pdo->prepare('DELETE FROM events WHERE id_event = :id_event');
        $stmt->execute(['id_event' => $eventId]);

        if ($stmt->rowCount() !== 1) {
            json_response(['success' => false, 'message' => 'Event not found.'], 404);
        }
        json_response(['success' => true, 'message' => 'Event and its registrations/ratings deleted.']);
    }

    json_response(['success' => false, 'message' => 'Unknown action.'], 400);
}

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
$events = $pdo->query($sql)->fetchAll();

json_response(['success' => true, 'events' => $events]);
