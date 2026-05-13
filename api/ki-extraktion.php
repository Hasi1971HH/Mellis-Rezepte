<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
session_init();

header('Content-Type: application/json');

if (!is_logged_in()) { http_response_code(401); echo json_encode(['error'=>'Nicht angemeldet']); exit; }

$file = $_FILES['file'] ?? null;
if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['error' => 'Kein Bild angegeben']);
    exit;
}

// Resize image in memory → base64 (reduce API cost ~90%)
$tmp  = $file['tmp_name'];
$info = @getimagesize($tmp);
if (!$info) { http_response_code(400); echo json_encode(['error' => 'Kein gültiges Bild']); exit; }

[$w, $h, $type] = $info;
$max  = 1500;
$scale = min(1, $max / max($w, $h));
$nw = (int)round($w * $scale);
$nh = (int)round($h * $scale);

$src = match($type) {
    IMAGETYPE_JPEG => imagecreatefromjpeg($tmp),
    IMAGETYPE_PNG  => imagecreatefrompng($tmp),
    IMAGETYPE_WEBP => imagecreatefromwebp($tmp),
    IMAGETYPE_GIF  => imagecreatefromgif($tmp),
    default        => null,
};

if ($src) {
    $dst = imagecreatetruecolor($nw, $nh);
    imagecopyresampled($dst, $src, 0,0,0,0, $nw, $nh, $w, $h);
    ob_start();
    imagejpeg($dst, null, 85);
    $img_data = ob_get_clean();
    imagedestroy($src); imagedestroy($dst);
} else {
    $img_data = file_get_contents($tmp);
}

$base64 = base64_encode($img_data);

$prompt = <<<PROMPT
Du bist ein Assistent, der Rezepte aus Fotos extrahiert.
Analysiere das Bild und extrahiere das Rezept in folgendem JSON-Format.
Antworte NUR mit dem JSON-Objekt, kein anderer Text.

{
  "titel": "string",
  "beschreibung": "string oder null",
  "kategorie": "Hauptgericht | Vorspeise | Dessert | Frühstück | Snack | Getränk | Beilage | Salat | Suppe | Backen | Sonstiges",
  "portionen": Zahl oder null,
  "zubereitungszeit_min": Zahl oder null,
  "kochzeit_min": Zahl oder null,
  "zutaten": [{"menge":"string oder null","einheit":"string oder null","name":"string","hinweis":"string oder null"}],
  "schritte": ["string"],
  "tags": ["string"],
  "notizen": "string oder null"
}

Wichtige Regeln:
- Behalte Originalmengen bei (z.B. "1 Prise", "etwas", "nach Geschmack")
- Behalte die Sprache des Originals (meistens Deutsch)
- Nummeriere Schritte NICHT
- Bei Unklarheiten: vernünftig schätzen
PROMPT;

$result = openrouter_chat([
    [
        'role'    => 'user',
        'content' => [
            ['type' => 'text',      'text' => $prompt],
            ['type' => 'image_url', 'image_url' => ['url' => 'data:image/jpeg;base64,' . $base64]],
        ],
    ],
]);

if (!$result) {
    http_response_code(422);
    echo json_encode(['error' => 'Das Bild konnte nicht erkannt werden. Bitte versuche es mit einem schärferen Foto.']);
    exit;
}

$parsed = json_decode($result, true);
if (!$parsed || !isset($parsed['titel'])) {
    http_response_code(422);
    echo json_encode(['error' => 'Das Bild konnte nicht erkannt werden. Bitte versuche es mit einem schärferen Foto.']);
    exit;
}

echo json_encode($parsed);
