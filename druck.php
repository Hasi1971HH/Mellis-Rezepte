<?php
/**
 * Druckansicht – öffnet sich im Browser.
 * iPhone: Teilen-Button → Drucken → Seiten nach unten wischen → Als PDF sichern
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
session_init();

$id = trim($_GET['id'] ?? '');
if (!$id) { header('Location: /index.php'); exit; }

$stmt = db()->prepare('SELECT * FROM recipes WHERE id = ?');
$stmt->execute([$id]);
$recipe = $stmt->fetch();
if (!$recipe) { header('HTTP/1.0 404 Not Found'); echo 'Rezept nicht gefunden'; exit; }

$ing_stmt = db()->prepare('SELECT * FROM ingredients WHERE recipe_id = ? ORDER BY sort_order');
$ing_stmt->execute([$id]);
$ingredients = $ing_stmt->fetchAll();

$step_stmt = db()->prepare('SELECT * FROM steps WHERE recipe_id = ? ORDER BY sort_order');
$step_stmt->execute([$id]);
$steps = $step_stmt->fetchAll();

$total = ($recipe['prep_time_min'] ?? 0) + ($recipe['cook_time_min'] ?? 0);
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($recipe['title']) ?> – Mellis Rezepte</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    font-family: -apple-system, Georgia, serif;
    color: #1a1a1a;
    background: white;
    padding: 32px;
    max-width: 680px;
    margin: 0 auto;
  }
  h1 { font-size: 28px; font-weight: bold; color: #c2440e; margin-bottom: 4px; }
  .category { font-size: 11px; color: #737373; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 16px; }
  .description { color: #555; margin-bottom: 16px; line-height: 1.6; }
  .meta { display: flex; gap: 24px; flex-wrap: wrap; padding: 12px; background: #fafaf8; border-radius: 8px; margin-bottom: 24px; border: 1px solid #e5e5e0; }
  .meta-item { text-align: center; }
  .meta-label { font-size: 10px; color: #737373; text-transform: uppercase; letter-spacing: 0.5px; }
  .meta-value { font-size: 13px; font-weight: bold; margin-top: 2px; }
  h2 { font-size: 16px; font-weight: bold; color: #c2440e; margin: 24px 0 12px; }
  .ingredient { display: flex; gap: 16px; padding: 6px 0; border-bottom: 1px solid #f0f0ee; font-size: 13px; }
  .ing-amount { width: 80px; color: #555; text-align: right; flex-shrink: 0; }
  .step { display: flex; gap: 12px; margin-bottom: 12px; }
  .step-num { width: 24px; height: 24px; border-radius: 50%; background: #c2440e; color: white; font-size: 11px; font-weight: bold; display: flex; align-items: center; justify-center: center; flex-shrink: 0; padding-top: 5px; text-align: center; }
  .step-text { flex: 1; font-size: 13px; line-height: 1.6; padding-top: 3px; }
  .notes { background: #fdf8f0; border: 1px solid #f0e8d0; border-radius: 8px; padding: 12px; font-size: 13px; color: #555; line-height: 1.6; white-space: pre-wrap; }
  footer { margin-top: 48px; text-align: center; font-size: 11px; color: #bbb; border-top: 1px solid #e5e5e0; padding-top: 12px; }
  .no-print { margin-bottom: 24px; }
  @media print {
    body { padding: 0; }
    .no-print { display: none !important; }
    @page { margin: 2cm; }
  }
</style>
</head>
<body>

<div class="no-print" style="display:flex; gap:12px; flex-wrap:wrap; margin-bottom:20px">
  <button onclick="window.print()"
          style="padding:10px 20px; background:#c2440e; color:white; border:none; border-radius:10px; font-size:14px; font-weight:600; cursor:pointer">
    🖨️ Drucken / Als PDF speichern
  </button>
  <a href="/rezept.php?id=<?= h($id) ?>"
     style="padding:10px 20px; background:#f5f5f0; border:1px solid #e5e5e0; border-radius:10px; font-size:14px; text-decoration:none; color:#555">
    ← Zurück
  </a>
</div>

<h1><?= h($recipe['title']) ?></h1>
<?php if ($recipe['category']): ?>
<p class="category"><?= h($recipe['category']) ?></p>
<?php endif; ?>
<?php if ($recipe['description']): ?>
<p class="description"><?= h($recipe['description']) ?></p>
<?php endif; ?>

<?php if ($recipe['servings'] || $recipe['prep_time_min'] || $recipe['cook_time_min']): ?>
<div class="meta">
  <?php if ($recipe['servings']): ?>
  <div class="meta-item">
    <div class="meta-label">Portionen</div>
    <div class="meta-value"><?= h($recipe['servings']) ?></div>
  </div>
  <?php endif; ?>
  <?php if ($recipe['prep_time_min']): ?>
  <div class="meta-item">
    <div class="meta-label">Vorbereitung</div>
    <div class="meta-value"><?= format_time($recipe['prep_time_min']) ?></div>
  </div>
  <?php endif; ?>
  <?php if ($recipe['cook_time_min']): ?>
  <div class="meta-item">
    <div class="meta-label">Kochen</div>
    <div class="meta-value"><?= format_time($recipe['cook_time_min']) ?></div>
  </div>
  <?php endif; ?>
  <?php if ($total > 0): ?>
  <div class="meta-item">
    <div class="meta-label">Gesamt</div>
    <div class="meta-value"><?= format_time($total) ?></div>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php if ($ingredients): ?>
<h2>Zutaten</h2>
<?php foreach ($ingredients as $ing): ?>
<div class="ingredient">
  <span class="ing-amount"><?= h(trim(($ing['amount'] ?? '') . ' ' . ($ing['unit'] ?? ''))) ?></span>
  <span><?= h($ing['name']) ?><?= $ing['note'] ? ' <span style="color:#999;font-size:11px">(' . h($ing['note']) . ')</span>' : '' ?></span>
</div>
<?php endforeach; ?>
<?php endif; ?>

<?php if ($steps): ?>
<h2>Zubereitung</h2>
<?php foreach ($steps as $i => $step): ?>
<div class="step">
  <div class="step-num"><?= $i + 1 ?></div>
  <div class="step-text"><?= h($step['description']) ?></div>
</div>
<?php endforeach; ?>
<?php endif; ?>

<?php if ($recipe['notes']): ?>
<h2>Notizen</h2>
<div class="notes"><?= h($recipe['notes']) ?></div>
<?php endif; ?>

<footer>Mellis Rezepte</footer>

</body>
</html>
