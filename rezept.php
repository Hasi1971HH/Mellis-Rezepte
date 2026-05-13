<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
session_init();

$id = trim($_GET['id'] ?? '');
if (!$id) { header('Location: /index.php'); exit; }

// Load recipe
$stmt = db()->prepare('SELECT * FROM recipes WHERE id = ?');
$stmt->execute([$id]);
$recipe = $stmt->fetch();
if (!$recipe) { header('HTTP/1.0 404 Not Found'); echo '404 – Rezept nicht gefunden'; exit; }

// Load related data
$ing  = db()->prepare('SELECT * FROM ingredients WHERE recipe_id = ? ORDER BY sort_order');
$ing->execute([$id]); $ingredients = $ing->fetchAll();

$stp  = db()->prepare('SELECT * FROM steps WHERE recipe_id = ? ORDER BY sort_order');
$stp->execute([$id]); $steps = $stp->fetchAll();

$tag  = db()->prepare('SELECT t.name FROM tags t JOIN recipe_tags rt ON rt.tag_id = t.id WHERE rt.recipe_id = ?');
$tag->execute([$id]); $tags = array_column($tag->fetchAll(), 'name');

$pho  = db()->prepare('SELECT * FROM photos WHERE recipe_id = ? ORDER BY is_cover DESC, sort_order');
$pho->execute([$id]); $photos = $pho->fetchAll();
$cover = $photos[0] ?? null;

$total = ($recipe['prep_time_min'] ?? 0) + ($recipe['cook_time_min'] ?? 0);

$page_title = h($recipe['title']) . ' – Mellis Rezepte';
require_once __DIR__ . '/includes/head.php';
?>

<div class="max-w-2xl mx-auto" x-data="{ checkedIng: {}, activeStep: null }">

  <!-- Header -->
  <header class="sticky top-0 z-40 bg-white/90 backdrop-blur border-b border-gray-100"
          style="padding-top: env(safe-area-inset-top)">
    <div class="flex items-center h-14 px-4 gap-2">
      <a href="/index.php" class="p-2 -ml-2 text-gray-400">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
        </svg>
      </a>
      <h1 class="flex-1 font-semibold text-base truncate"><?= h($recipe['title']) ?></h1>
      <?php if (is_logged_in()): ?>
      <a href="/bearbeiten.php?id=<?= h($id) ?>" class="text-sm text-gray-500 px-2">Bearbeiten</a>
      <?php endif; ?>
    </div>
  </header>

  <!-- Hero image -->
  <?php if ($cover): ?>
  <div class="aspect-[16/9] overflow-hidden bg-gray-100">
    <img src="<?= h(UPLOAD_URL . '/' . $cover['filename']) ?>" alt="<?= h($recipe['title']) ?>"
         class="w-full h-full object-cover">
  </div>
  <?php else: ?>
  <div class="aspect-[16/9] bg-gradient-to-br from-orange-50 to-amber-100 flex items-center justify-center">
    <span class="text-7xl">🍽️</span>
  </div>
  <?php endif; ?>

  <div class="px-4 py-5">

    <!-- Title + category -->
    <?php if ($recipe['category']): ?>
    <p class="text-xs text-[#c2440e] font-semibold uppercase tracking-wider mb-1"><?= h($recipe['category']) ?></p>
    <?php endif; ?>
    <h1 class="text-2xl font-bold leading-tight mb-2"><?= h($recipe['title']) ?></h1>
    <?php if ($recipe['description']): ?>
    <p class="text-gray-500 text-sm leading-relaxed mb-4"><?= h($recipe['description']) ?></p>
    <?php endif; ?>

    <!-- Meta -->
    <?php if ($recipe['servings'] || $recipe['prep_time_min'] || $recipe['cook_time_min']): ?>
    <div class="flex gap-4 flex-wrap mb-5 p-3 bg-white rounded-xl border border-gray-100">
      <?php if ($recipe['servings']): ?>
      <div class="text-center">
        <div class="text-xs text-gray-400 mb-0.5">Portionen</div>
        <div class="font-semibold text-sm"><?= h($recipe['servings']) ?></div>
      </div>
      <?php endif; ?>
      <?php if ($recipe['prep_time_min']): ?>
      <div class="text-center">
        <div class="text-xs text-gray-400 mb-0.5">Vorbereitung</div>
        <div class="font-semibold text-sm"><?= format_time($recipe['prep_time_min']) ?></div>
      </div>
      <?php endif; ?>
      <?php if ($recipe['cook_time_min']): ?>
      <div class="text-center">
        <div class="text-xs text-gray-400 mb-0.5">Kochen</div>
        <div class="font-semibold text-sm"><?= format_time($recipe['cook_time_min']) ?></div>
      </div>
      <?php endif; ?>
      <?php if ($total > 0): ?>
      <div class="text-center">
        <div class="text-xs text-gray-400 mb-0.5">Gesamt</div>
        <div class="font-semibold text-sm"><?= format_time($total) ?></div>
      </div>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Tags -->
    <?php if ($tags): ?>
    <div class="flex flex-wrap gap-2 mb-5">
      <?php foreach ($tags as $tag): ?>
      <span class="text-xs bg-gray-100 text-gray-500 px-3 py-1 rounded-full"><?= h($tag) ?></span>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Ingredients (interactive checklist via Alpine.js) -->
    <?php if ($ingredients): ?>
    <div class="mb-6">
      <h2 class="text-lg font-bold mb-3 text-[#c2440e]">Zutaten</h2>
      <div class="space-y-2">
        <?php foreach ($ingredients as $ing): ?>
        <button type="button"
                @click="checkedIng['<?= h($ing['id']) ?>'] = !checkedIng['<?= h($ing['id']) ?>']"
                class="w-full flex items-center gap-3 p-3 rounded-xl bg-white border border-gray-100 text-left active:bg-gray-50 transition-colors">
          <div class="w-5 h-5 rounded-full border-2 shrink-0 flex items-center justify-center transition-all"
               :class="checkedIng['<?= h($ing['id']) ?>'] ? 'bg-green-500 border-green-500' : 'border-gray-300'">
            <svg x-show="checkedIng['<?= h($ing['id']) ?>']" class="w-3 h-3 text-white"
                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
            </svg>
          </div>
          <span :class="checkedIng['<?= h($ing['id']) ?>'] ? 'line-through text-gray-400' : ''" class="text-sm flex-1">
            <?php
              $amount = trim(($ing['amount'] ?? '') . ' ' . ($ing['unit'] ?? ''));
              if ($amount) echo '<strong>' . h($amount) . '</strong> ';
              echo h($ing['name']);
              if ($ing['note']) echo ' <span class="text-gray-400 text-xs">(' . h($ing['note']) . ')</span>';
            ?>
          </span>
        </button>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- Steps -->
    <?php if ($steps): ?>
    <div class="mb-6">
      <h2 class="text-lg font-bold mb-3 text-[#c2440e]">Zubereitung</h2>
      <div class="space-y-3">
        <?php foreach ($steps as $i => $step): ?>
        <button type="button"
                @click="activeStep = (activeStep === <?= $i ?>) ? null : <?= $i ?>"
                class="w-full flex gap-3 p-4 rounded-xl border text-left transition-all"
                :class="activeStep === <?= $i ?> ? 'border-[#c2440e] bg-orange-50' : 'border-gray-100 bg-white'">
          <div class="w-7 h-7 rounded-full shrink-0 flex items-center justify-center text-xs font-bold transition-colors"
               :class="activeStep === <?= $i ?> ? 'bg-[#c2440e] text-white' : 'bg-gray-100 text-gray-400'">
            <?= $i + 1 ?>
          </div>
          <p class="text-sm leading-relaxed pt-0.5"><?= h($step['description']) ?></p>
        </button>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- Notes -->
    <?php if ($recipe['notes']): ?>
    <div class="mb-6">
      <h2 class="text-lg font-bold mb-3 text-[#c2440e]">Notizen</h2>
      <div class="p-4 bg-amber-50 border border-amber-100 rounded-xl">
        <p class="text-sm leading-relaxed whitespace-pre-wrap"><?= h($recipe['notes']) ?></p>
      </div>
    </div>
    <?php endif; ?>

    <?php if ($recipe['source']): ?>
    <p class="text-xs text-gray-400 mb-6">Quelle: <?= h($recipe['source']) ?></p>
    <?php endif; ?>

    <!-- Actions -->
    <div class="flex flex-col gap-3">

      <!-- Print / PDF -->
      <a href="/druck.php?id=<?= h($id) ?>" target="_blank"
         class="flex items-center justify-center gap-2 w-full py-3 rounded-xl border border-gray-200 bg-white text-sm font-medium text-gray-700 active:bg-gray-50 transition-colors">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
        </svg>
        Drucken / Als PDF speichern
      </a>

      <?php if (is_logged_in()): ?>

      <!-- AI image generation -->
      <button type="button" id="btn-bild"
              onclick="bildGenerieren('<?= h($id) ?>', '<?= h($recipe['title']) ?>')"
              class="flex items-center justify-center gap-2 w-full py-3 rounded-xl border border-gray-200 bg-white text-sm font-medium text-gray-700 active:bg-gray-50 transition-colors">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
        </svg>
        <span id="btn-bild-label">Titelbild per KI generieren</span>
      </button>

      <!-- Edit -->
      <a href="/bearbeiten.php?id=<?= h($id) ?>"
         class="flex items-center justify-center gap-2 w-full py-3 rounded-xl border border-gray-200 bg-white text-sm font-medium active:bg-gray-50 transition-colors">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
        </svg>
        Bearbeiten
      </a>

      <!-- Delete -->
      <button type="button"
              onclick="rezeptLoeschen('<?= h($id) ?>', '<?= h(addslashes($recipe['title'])) ?>')"
              class="flex items-center justify-center gap-2 w-full py-3 rounded-xl border border-red-200 bg-red-50 text-sm font-medium text-red-600 active:bg-red-100 transition-colors">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
        </svg>
        Rezept löschen
      </button>
      <?php endif; ?>

    </div>
  </div>
</div>

<!-- Toast notification -->
<div id="toast" class="fixed top-4 left-0 right-0 z-50 flex justify-center pointer-events-none px-4 hidden">
  <div id="toast-msg" class="max-w-sm w-full px-4 py-3 rounded-xl shadow-lg text-white text-sm font-medium bg-green-600"></div>
</div>

<script>
function showToast(msg, type = 'success') {
  const t = document.getElementById('toast');
  const m = document.getElementById('toast-msg');
  m.textContent = msg;
  m.className = 'max-w-sm w-full px-4 py-3 rounded-xl shadow-lg text-white text-sm font-medium '
    + (type === 'error' ? 'bg-red-600' : type === 'info' ? 'bg-gray-700' : 'bg-green-600');
  t.classList.remove('hidden');
  setTimeout(() => t.classList.add('hidden'), 3500);
}

function rezeptLoeschen(id, title) {
  if (!confirm('Rezept "' + title + '" wirklich löschen?')) return;
  fetch('/api/loeschen.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'id=' + encodeURIComponent(id),
  }).then(r => r.json()).then(d => {
    if (d.ok) { showToast('Rezept gelöscht'); setTimeout(() => location.href = '/index.php', 1000); }
    else showToast(d.error || 'Fehler', 'error');
  }).catch(() => showToast('Fehler beim Löschen', 'error'));
}

function bildGenerieren(id, title) {
  const btn = document.getElementById('btn-bild');
  const lbl = document.getElementById('btn-bild-label');
  btn.disabled = true;
  lbl.textContent = 'KI generiert Bild…';
  fetch('/api/bild-generieren.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'id=' + encodeURIComponent(id),
  }).then(r => r.json()).then(d => {
    if (d.ok) { showToast('Titelbild generiert! 🎨'); setTimeout(() => location.reload(), 1200); }
    else showToast(d.error || 'Fehler', 'error');
  }).catch(() => showToast('Fehler', 'error'))
    .finally(() => { btn.disabled = false; lbl.textContent = 'Titelbild per KI generieren'; });
}
</script>

<?php require_once __DIR__ . '/includes/nav.php'; ?>
<?php require_once __DIR__ . '/includes/foot.php'; ?>
