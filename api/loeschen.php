<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
session_init();

header('Content-Type: application/json');

if (!is_logged_in()) { http_response_code(401); echo json_encode(['error'=>'Nicht angemeldet']); exit; }

$id = $_POST['id'] ?? '';
if (!$id) { http_response_code(400); echo json_encode(['error'=>'Keine ID']); exit; }

try {
    // Also delete photo files from disk
    $stmt = db()->prepare('SELECT filename FROM photos WHERE recipe_id = ?');
    $stmt->execute([$id]);
    foreach ($stmt->fetchAll() as $photo) {
        $file = UPLOAD_DIR . '/' . $photo['filename'];
        if (file_exists($file)) @unlink($file);
    }

    // CASCADE deletes handle ingredients, steps, recipe_tags, photos rows
    $stmt = db()->prepare('DELETE FROM recipes WHERE id = ?');
    $stmt->execute([$id]);

    echo json_encode(['ok' => true]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
