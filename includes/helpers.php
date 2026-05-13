<?php
function generate_id(): string {
    return bin2hex(random_bytes(10)); // 20-char hex string
}

function h(mixed $val): string {
    return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
}

function format_time(?int $minutes): string {
    if (!$minutes) return '';
    if ($minutes < 60) return $minutes . ' Min.';
    $h = intdiv($minutes, 60);
    $m = $minutes % 60;
    return $m > 0 ? "{$h} Std. {$m} Min." : "{$h} Std.";
}

function resize_and_save_image(string $tmp_path, string $dest_path, int $max_dim = 1500): bool {
    $info = @getimagesize($tmp_path);
    if (!$info) return false;

    [$w, $h, $type] = $info;

    // Scale down if needed
    $scale = min(1, $max_dim / max($w, $h));
    $new_w = (int)round($w * $scale);
    $new_h = (int)round($h * $scale);

    $src = match($type) {
        IMAGETYPE_JPEG => imagecreatefromjpeg($tmp_path),
        IMAGETYPE_PNG  => imagecreatefrompng($tmp_path),
        IMAGETYPE_WEBP => imagecreatefromwebp($tmp_path),
        IMAGETYPE_GIF  => imagecreatefromgif($tmp_path),
        default        => false,
    };
    if (!$src) return move_uploaded_file($tmp_path, $dest_path); // fallback

    $dst = imagecreatetruecolor($new_w, $new_h);

    // Preserve transparency for PNG
    if ($type === IMAGETYPE_PNG) {
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
    }

    imagecopyresampled($dst, $src, 0, 0, 0, 0, $new_w, $new_h, $w, $h);
    $result = imagejpeg($dst, $dest_path, 85);
    imagedestroy($src);
    imagedestroy($dst);
    return $result;
}

function openrouter_chat(array $messages, string $model = 'google/gemini-2.0-flash'): ?string {
    $payload = json_encode([
        'model'    => $model,
        'messages' => $messages,
        'response_format' => ['type' => 'json_object'],
    ]);

    $ch = curl_init('https://openrouter.ai/api/v1/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_TIMEOUT        => 60,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . OPENROUTER_API_KEY,
            'Content-Type: application/json',
            'HTTP-Referer: ' . APP_URL,
            'X-Title: Mellis Rezepte',
        ],
    ]);
    $response = curl_exec($ch);
    $status   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($status !== 200 || !$response) return null;

    $data = json_decode($response, true);
    return $data['choices'][0]['message']['content'] ?? null;
}

function openrouter_image(string $prompt): ?string {
    $payload = json_encode([
        'model'           => 'openai/dall-e-3',
        'prompt'          => $prompt,
        'n'               => 1,
        'size'            => '1024x1024',
        'quality'         => 'standard',
        'response_format' => 'url',
    ]);

    $ch = curl_init('https://openrouter.ai/api/v1/images/generations');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_TIMEOUT        => 90,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . OPENROUTER_API_KEY,
            'Content-Type: application/json',
            'HTTP-Referer: ' . APP_URL,
            'X-Title: Mellis Rezepte',
        ],
    ]);
    $response = curl_exec($ch);
    $status   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($status !== 200 || !$response) return null;

    $data = json_decode($response, true);
    return $data['data'][0]['url'] ?? null;
}

function download_and_save(string $url, string $dest_path): bool {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => 30,
    ]);
    $data = curl_exec($ch);
    curl_close($ch);
    if (!$data) return false;
    return file_put_contents($dest_path, $data) !== false;
}

const CATEGORIES = [
    'Hauptgericht', 'Vorspeise', 'Dessert', 'Frühstück',
    'Snack', 'Getränk', 'Beilage', 'Salat', 'Suppe', 'Backen', 'Sonstiges',
];
