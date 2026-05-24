<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

$pdo = require __DIR__ . '/db.php';

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['title']) || trim($input['title']) === '') {
    echo json_encode(['success' => false, 'error' => 'Film adı alınamadı.']);
    exit;
}

$title = trim($input['title']);

$stmt = $pdo->prepare('SELECT id, watched FROM films WHERE title = ?');
$stmt->execute([$title]);
$film = $stmt->fetch();

if (!$film) {
    echo json_encode(['success' => false, 'error' => 'Film veritabanında bulunamadı.']);
    exit;
}

$newWatched = $film['watched'] ? 0 : 1;

$update = $pdo->prepare('UPDATE films SET watched = ? WHERE id = ?');
$update->execute([$newWatched, $film['id']]);

echo json_encode([
    'success' => true,
    'watched' => (bool)$newWatched
]);