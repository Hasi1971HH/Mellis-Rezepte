<?php
// Diese Datei als "config.php" speichern und mit echten Werten befüllen.
// config.php ist in .gitignore und wird NICHT ins Git hochgeladen.

// ── Datenbank ──────────────────────────────────────────────────────────────
define('DB_HOST', 'localhost');       // meist "localhost" beim Hoster
define('DB_NAME', 'meine_datenbank'); // Datenbankname aus dem Hoster-Panel
define('DB_USER', 'db_benutzer');     // Datenbankbenutzer
define('DB_PASS', 'db_passwort');     // Datenbankpasswort
define('DB_CHARSET', 'utf8mb4');

// ── Passwortschutz ─────────────────────────────────────────────────────────
// Dieses Passwort brauchst du, um Rezepte anlegen/bearbeiten/löschen zu können.
// Rezepte ansehen kann jeder ohne Login.
define('APP_PASSWORD', 'mein-sicheres-passwort');

// ── OpenRouter API ─────────────────────────────────────────────────────────
// API-Key von openrouter.ai
define('OPENROUTER_API_KEY', 'sk-or-...');

// URL deiner Website (für den OpenRouter-Referer-Header)
define('APP_URL', 'https://deine-domain.de');

// ── Upload-Verzeichnis ─────────────────────────────────────────────────────
// Relativer Pfad zum uploads-Ordner (von index.php aus gesehen)
define('UPLOAD_DIR', __DIR__ . '/uploads');
define('UPLOAD_URL', '/uploads'); // URL-Pfad zu den Uploads
