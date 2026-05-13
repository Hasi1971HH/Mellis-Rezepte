# Mellis Rezepte 🍳

Persönliche Rezeptsammlung – mobile-first, für iPhone optimiert.

## Dateien per FTP hochladen

Lade **alle Dateien** per FTP auf deinen Webspace hoch (in das öffentliche Verzeichnis, meist `public_html/` oder `www/`).

**Ausnahmen – diese Dateien NICHT hochladen:**
- `.git/` (Git-Ordner)
- `uploads/` (wird automatisch erstellt)

## Einrichtung (einmalig)

### 1. config.php erstellen

Kopiere `config.example.php` → benenne sie um in `config.php`.  
Trage deine echten Zugangsdaten ein:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'deine_datenbank');
define('DB_USER', 'dein_benutzer');
define('DB_PASS', 'dein_passwort');
define('APP_PASSWORD', 'passwort-fuer-melli');
define('OPENROUTER_API_KEY', 'sk-or-...');
define('APP_URL', 'https://deine-domain.de');
```

### 2. Datenbank anlegen

Rufe im Browser auf: `https://deine-domain.de/install.php`

Die Seite legt alle Tabellen automatisch an. Danach:  
➡️ **`install.php` vom Server löschen!**

### 3. icons/ Ordner

Lege zwei Bilder im Ordner `icons/` ab:
- `icon-192.png` (192×192 px) – App-Icon
- `icon-512.png` (512×512 px) – App-Icon groß

Du kannst ein Kochsymbol-Emoji als Icon verwenden oder eines erstellen.

### 4. Fertig!

Öffne die Seite im iPhone-Safari → Teilen → "Zum Home-Bildschirm" → App-Icon erscheint.

## Funktionen

| Funktion | Beschreibung |
|---|---|
| Rezeptübersicht | Alle Rezepte mit Suche und Kategorie-Filter |
| Rezept ansehen | Checkliste für Zutaten, Schritte zum Antippen |
| Neues Rezept | Manuell oder per Foto (KI erkennt das Rezept) |
| KI-Titelbild | Automatisch passendes Foto per KI generieren |
| Drucken / PDF | Druckfreundliche Ansicht → als PDF speichern |
| Login | Nur mit Passwort können Rezepte bearbeitet werden |

## Voraussetzungen Webserver

- PHP 7.4 oder höher
- PHP-Erweiterungen: `pdo_mysql`, `gd`, `curl`
- MySQL / MariaDB Datenbank
