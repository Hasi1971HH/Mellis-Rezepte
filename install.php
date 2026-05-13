<?php
/**
 * Einmaliger Installer – legt alle Datenbanktabellen an.
 * Nach dem ersten Aufruf diese Datei vom Server löschen!
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';

$pdo = db();

$sql = <<<SQL
CREATE TABLE IF NOT EXISTS recipes (
    id          VARCHAR(20)  PRIMARY KEY,
    title       VARCHAR(255) NOT NULL,
    description TEXT,
    category    VARCHAR(100),
    servings    INT,
    prep_time_min INT,
    cook_time_min INT,
    source      VARCHAR(500),
    notes       TEXT,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS ingredients (
    id          VARCHAR(20)  PRIMARY KEY,
    recipe_id   VARCHAR(20)  NOT NULL,
    sort_order  INT          DEFAULT 0,
    amount      VARCHAR(100),
    unit        VARCHAR(50),
    name        VARCHAR(255) NOT NULL,
    note        VARCHAR(500),
    FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS steps (
    id          VARCHAR(20)  PRIMARY KEY,
    recipe_id   VARCHAR(20)  NOT NULL,
    sort_order  INT          DEFAULT 0,
    description TEXT         NOT NULL,
    FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tags (
    id   VARCHAR(20)  PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS recipe_tags (
    recipe_id VARCHAR(20) NOT NULL,
    tag_id    VARCHAR(20) NOT NULL,
    PRIMARY KEY (recipe_id, tag_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS photos (
    id          VARCHAR(20)  PRIMARY KEY,
    recipe_id   VARCHAR(20)  NOT NULL,
    filename    VARCHAR(500) NOT NULL,
    is_cover    TINYINT(1)   DEFAULT 0,
    sort_order  INT          DEFAULT 0,
    created_at  DATETIME     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SQL;

$errors = [];
foreach (explode(';', $sql) as $statement) {
    $statement = trim($statement);
    if ($statement === '') continue;
    try {
        $pdo->exec($statement);
    } catch (PDOException $e) {
        $errors[] = $e->getMessage();
    }
}

// Check uploads directory
$uploadOk = is_dir(UPLOAD_DIR) || mkdir(UPLOAD_DIR, 0755, true);
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Installation – Mellis Rezepte</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-gray-50 flex items-center justify-center p-4">
<div class="max-w-md w-full bg-white rounded-2xl shadow p-6 space-y-4">
    <h1 class="text-2xl font-bold text-center">🍳 Mellis Rezepte</h1>
    <h2 class="text-lg font-semibold text-center text-gray-600">Installation</h2>

    <?php if (empty($errors)): ?>
    <div class="bg-green-50 border border-green-200 rounded-xl p-4 text-green-800">
        <p class="font-semibold">✅ Datenbanktabellen wurden erfolgreich angelegt.</p>
    </div>
    <?php else: ?>
    <div class="bg-red-50 border border-red-200 rounded-xl p-4 text-red-800">
        <p class="font-semibold mb-2">❌ Fehler beim Anlegen der Tabellen:</p>
        <ul class="text-sm space-y-1">
        <?php foreach ($errors as $e): ?>
            <li><?= h($e) ?></li>
        <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <div class="<?= $uploadOk ? 'bg-green-50 border-green-200 text-green-800' : 'bg-red-50 border-red-200 text-red-800' ?> border rounded-xl p-4">
        <?= $uploadOk ? '✅' : '❌' ?> Uploads-Verzeichnis: <code class="text-xs"><?= h(UPLOAD_DIR) ?></code>
    </div>

    <?php if (empty($errors) && $uploadOk): ?>
    <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-amber-800 text-sm">
        <p class="font-semibold">⚠️ Wichtig:</p>
        <p>Lösche die Datei <code>install.php</code> jetzt vom Server.</p>
    </div>
    <a href="/" class="block w-full text-center py-3 rounded-xl bg-orange-600 text-white font-semibold">
        Zur Startseite →
    </a>
    <?php endif; ?>
</div>
</body>
</html>
