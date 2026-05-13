<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
session_init();

header('Content-Type: application/json');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['error' => 'Nicht angemeldet']);
    exit;
}

$body = json_decode(file_get_contents('php://input'), true);
if (!$body) {
    http_response_code(400);
    echo json_encode(['error' => 'Ungültige Daten']);
    exit;
}

$title = trim($body['title'] ?? '');
if (!$title) {
    http_response_code(400);
    echo json_encode(['error' => 'Titel ist erforderlich']);
    exit;
}

$pdo = db();
$edit_id = $body['id'] ?? null;

try {
    $pdo->beginTransaction();

    if ($edit_id) {
        // Update existing recipe
        $stmt = $pdo->prepare(
            'UPDATE recipes SET title=?, description=?, category=?, servings=?,
             prep_time_min=?, cook_time_min=?, source=?, notes=? WHERE id=?'
        );
        $stmt->execute([
            $title,
            $body['description'] ?: null,
            $body['category'] ?: null,
            $body['servings'] ? (int)$body['servings'] : null,
            $body['prep_time_min'] ? (int)$body['prep_time_min'] : null,
            $body['cook_time_min'] ? (int)$body['cook_time_min'] : null,
            $body['source'] ?: null,
            $body['notes'] ?: null,
            $edit_id,
        ]);
        $recipe_id = $edit_id;

        // Clear and re-insert related data
        $pdo->prepare('DELETE FROM ingredients WHERE recipe_id = ?')->execute([$recipe_id]);
        $pdo->prepare('DELETE FROM steps WHERE recipe_id = ?')->execute([$recipe_id]);
        $pdo->prepare('DELETE FROM recipe_tags WHERE recipe_id = ?')->execute([$recipe_id]);
    } else {
        // Create new recipe
        $recipe_id = generate_id();
        $stmt = $pdo->prepare(
            'INSERT INTO recipes (id, title, description, category, servings, prep_time_min, cook_time_min, source, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $recipe_id,
            $title,
            $body['description'] ?: null,
            $body['category'] ?: null,
            $body['servings'] ? (int)$body['servings'] : null,
            $body['prep_time_min'] ? (int)$body['prep_time_min'] : null,
            $body['cook_time_min'] ? (int)$body['cook_time_min'] : null,
            $body['source'] ?: null,
            $body['notes'] ?: null,
        ]);
    }

    // Ingredients
    $ing_stmt = $pdo->prepare(
        'INSERT INTO ingredients (id, recipe_id, sort_order, amount, unit, name, note) VALUES (?,?,?,?,?,?,?)'
    );
    foreach (($body['ingredients'] ?? []) as $i => $ing) {
        $name = trim($ing['name'] ?? '');
        if (!$name) continue;
        $ing_stmt->execute([
            generate_id(), $recipe_id, $i,
            $ing['amount'] ?: null,
            $ing['unit'] ?: null,
            $name,
            $ing['note'] ?: null,
        ]);
    }

    // Steps
    $step_stmt = $pdo->prepare(
        'INSERT INTO steps (id, recipe_id, sort_order, description) VALUES (?,?,?,?)'
    );
    foreach (($body['steps'] ?? []) as $i => $step) {
        $desc = trim($step);
        if (!$desc) continue;
        $step_stmt->execute([generate_id(), $recipe_id, $i, $desc]);
    }

    // Tags (upsert)
    $tag_names = array_filter(array_map('trim', $body['tags'] ?? []));
    if ($tag_names) {
        $get_tag = $pdo->prepare('SELECT id FROM tags WHERE name = ?');
        $ins_tag = $pdo->prepare('INSERT IGNORE INTO tags (id, name) VALUES (?, ?)');
        $ins_rt  = $pdo->prepare('INSERT IGNORE INTO recipe_tags (recipe_id, tag_id) VALUES (?, ?)');
        foreach ($tag_names as $name) {
            $get_tag->execute([$name]);
            $tag = $get_tag->fetch();
            if (!$tag) {
                $tag_id = generate_id();
                $ins_tag->execute([$tag_id, $name]);
            } else {
                $tag_id = $tag['id'];
            }
            $ins_rt->execute([$recipe_id, $tag_id]);
        }
    }

    $pdo->commit();
    echo json_encode(['ok' => true, 'id' => $recipe_id]);

} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['error' => 'Datenbankfehler: ' . $e->getMessage()]);
}
