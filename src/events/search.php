<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../helpers.php';

require_login();

$keyword = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? '');
$date = trim($_GET['date'] ?? '');

$sql = 'SELECT id_event, title, category, event_date, location, capacity, seats_left
        FROM events
        WHERE event_date >= NOW()';
$params = [];

if ($keyword !== '') {
    $sql .= ' AND title LIKE :keyword';
    $params['keyword'] = '%' . $keyword . '%';
}
if ($category !== '') {
    $sql .= ' AND category = :category';
    $params['category'] = $category;
}
if ($date !== '') {
    $sql .= ' AND DATE(event_date) = :event_date';
    $params['event_date'] = $date;
}

$sql .= ' ORDER BY event_date ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

json_response(['success' => true, 'events' => $stmt->fetchAll()]);
