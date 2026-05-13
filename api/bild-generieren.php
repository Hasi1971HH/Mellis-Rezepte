<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
session_init();

header('Content-Type: application/json');

if (!is_logged_in()) { http_response_code(401); echo json_encode(['error'=>'Nicht angemeldet']); exit; }

$id = $_POST['id'] ?? '';
if (!$id) { http_response_code(400); echo json_encode(['error'=>'Keine ID']); exit; }

$stmt = db()->prepare('SELECT title, category FROM recipes WHERE id = ?');
$stmt->execute([$id]);
$recipe = $stmt->fetch();
if (!$recipe) { http_response_code(404); echo json_encode(['error'=>'Rezept nicht gefunden']); exit; }

$category = $recipe['category'] ? ', ' . $recipe['category'] : '';
$prompt = "Food photography, appetizing {$recipe['title']}{$category}, natural lighting, on a wooden table, high quality, photorealistic, close-up, warm tones";

$image_url = openrouter_image($prompt);
if (!$image_url) {
    http_response_code(500);
    echo json_encode(['error' => 'Fehler beim Generieren des Bildes. Bitte versuche es erneut.']);
    exit;
}

// Download and save
if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
$filename  = generate_id() . '.jpg';
$dest_path = UPLOAD_DIR . '/' . $filename;

if (!download_and_save($image_url, $dest_path)) {
    http_response_code(500);
    echo json_encode(['error' => 'Bild konnte nicht gespeichert werden.']);
    exit;
}

try {
    db()->prepare('UPDATE photos SET is_cover = 0 WHERE recipe_id = ?')->execute([$id]);
    $photo_id = generate_id();
    db()->prepare(
        'INSERT INTO photos (id, recipe_id, filename, is_cover, sort_order) VALUES (?,?,?,1,0)'
    )->execute([$photo_id, $id, $filename]);

    echo json_encode(['ok' => true, 'id' => $photo_id, 'filename' => $filename]);
} catch (Exception $e) {
    @unlink($dest_path);
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
