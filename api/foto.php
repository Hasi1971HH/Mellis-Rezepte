<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
session_init();

header('Content-Type: application/json');

if (!is_logged_in()) { http_response_code(401); echo json_encode(['error'=>'Nicht angemeldet']); exit; }

$recipe_id = $_POST['recipe_id'] ?? '';
$is_cover  = ($_POST['is_cover'] ?? '0') === '1';
$file      = $_FILES['file'] ?? null;

if (!$recipe_id || !$file || $file['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['error' => 'Ungültige Anfrage']);
    exit;
}

// Validate file type
$allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
$mime = mime_content_type($file['tmp_name']);
if (!in_array($mime, $allowed)) {
    http_response_code(400);
    echo json_encode(['error' => 'Nur Bilder erlaubt']);
    exit;
}

$filename  = generate_id() . '.jpg';
$dest_path = UPLOAD_DIR . '/' . $filename;

if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);

if (!resize_and_save_image($file['tmp_name'], $dest_path)) {
    http_response_code(500);
    echo json_encode(['error' => 'Bild konnte nicht verarbeitet werden']);
    exit;
}

try {
    if ($is_cover) {
        db()->prepare('UPDATE photos SET is_cover = 0 WHERE recipe_id = ?')->execute([$recipe_id]);
    }
    $photo_id = generate_id();
    db()->prepare(
        'INSERT INTO photos (id, recipe_id, filename, is_cover, sort_order) VALUES (?,?,?,?,0)'
    )->execute([$photo_id, $recipe_id, $filename, $is_cover ? 1 : 0]);

    echo json_encode(['ok' => true, 'id' => $photo_id, 'filename' => $filename]);
} catch (Exception $e) {
    @unlink($dest_path);
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
