<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
session_init();

$search   = trim($_GET['s'] ?? '');
$category = trim($_GET['k'] ?? '');

// Load all recipes with cover photo + tags
$sql = 'SELECT r.*,
               (SELECT filename FROM photos WHERE recipe_id = r.id AND is_cover = 1 LIMIT 1) AS cover_photo,
               (SELECT filename FROM photos WHERE recipe_id = r.id ORDER BY sort_order LIMIT 1) AS first_photo
        FROM recipes r
        WHERE 1=1';
$params = [];

if ($search !== '') {
    $sql .= ' AND (r.title LIKE ? OR r.category LIKE ?)';
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}
if ($category !== '') {
    $sql .= ' AND r.category = ?';
    $params[] = $category;
}
$sql .= ' ORDER BY r.created_at DESC';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$recipes = $stmt->fetchAll();

// Load tags for each recipe
$recipe_ids = array_column($recipes, 'id');
$tags_by_recipe = [];
if ($recipe_ids) {
    $placeholders = implode(',', array_fill(0, count($recipe_ids), '?'));
    $stmt = db()->prepare(
        "SELECT rt.recipe_id, t.name FROM recipe_tags rt
         JOIN tags t ON t.id = rt.tag_id
         WHERE rt.recipe_id IN ($placeholders)"
    );
    $stmt->execute($recipe_ids);
    foreach ($stmt->fetchAll() as $row) {
        $tags_by_recipe[$row['recipe_id']][] = $row['name'];
    }
}

$page_title = 'Mellis Rezepte';
require_once __DIR__ . '/includes/head.php';
?>

<div class="max-w-2xl mx-auto">

  <!-- Header -->
  <header class="sticky top-0 z-40 bg-[#fafaf8] border-b border-gray-100"
          style="padding-top: env(safe-area-inset-top)">
    <div class="flex items-center h-14 px-4 gap-2">
      <h1 class="flex-1 font-bold text-lg">Mellis Rezepte 🍳</h1>
    </div>

    <!-- Search + Filter -->
    <div class="px-4 pb-3 space-y-2">
      <form method="get" action="/index.php">
        <?php if ($category !== ''): ?>
          <input type="hidden" name="k" value="<?= h($category) ?>">
        <?php endif; ?>
        <div class="relative">
          <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400"
               fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
          </svg>
          <input type="search" name="s" value="<?= h($search) ?>"
                 placeholder="Rezept suchen…"
                 class="w-full pl-9 pr-4 py-2.5 rounded-xl border border-gray-200 bg-white text-sm
                        outline-none focus:border-[#c2440e] transition-colors">
        </div>
      </form>

      <!-- Category pills -->
      <div class="flex gap-2 overflow-x-auto no-scrollbar -mx-1 px-1 pb-1">
        <a href="/index.php<?= $search ? '?s='.urlencode($search) : '' ?>"
           class="shrink-0 px-3 py-1.5 rounded-full text-xs font-medium transition-colors
                  <?= $category === '' ? 'bg-[#c2440e] text-white' : 'bg-white border border-gray-200 text-gray-500' ?>">
          Alle
        </a>
        <?php foreach (CATEGORIES as $cat): ?>
        <a href="/index.php?k=<?= urlencode($cat) ?><?= $search ? '&s='.urlencode($search) : '' ?>"
           class="shrink-0 px-3 py-1.5 rounded-full text-xs font-medium transition-colors whitespace-nowrap
                  <?= $category === $cat ? 'bg-[#c2440e] text-white' : 'bg-white border border-gray-200 text-gray-500' ?>">
          <?= h($cat) ?>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
  </header>

  <!-- Recipe grid -->
  <main class="px-4 pt-4 pb-4">
    <?php if (empty($recipes)): ?>
    <div class="text-center py-20 text-gray-400">
      <span class="text-6xl block mb-4">🔍</span>
      <p class="text-lg font-semibold text-gray-600">
        <?= $search || $category ? 'Keine Rezepte gefunden' : 'Noch keine Rezepte' ?>
      </p>
      <?php if (!$search && !$category && is_logged_in()): ?>
      <a href="/neu.php" class="inline-block mt-4 px-6 py-2.5 rounded-xl bg-[#c2440e] text-white font-medium text-sm">
        Erstes Rezept hinzufügen
      </a>
      <?php endif; ?>
    </div>
    <?php else: ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <?php foreach ($recipes as $r):
        $img = $r['cover_photo'] ?? $r['first_photo'];
        $total = ($r['prep_time_min'] ?? 0) + ($r['cook_time_min'] ?? 0);
        $tags = $tags_by_recipe[$r['id']] ?? [];
      ?>
      <a href="/rezept.php?id=<?= h($r['id']) ?>" class="card block active:scale-[0.98] transition-transform">
        <?php if ($img): ?>
        <div class="aspect-[4/3] overflow-hidden bg-gray-100">
          <img src="<?= h(UPLOAD_URL . '/' . $img) ?>" alt="<?= h($r['title']) ?>"
               class="w-full h-full object-cover" loading="lazy">
        </div>
        <?php else: ?>
        <div class="aspect-[4/3] bg-gradient-to-br from-orange-50 to-amber-100 flex items-center justify-center">
          <span class="text-5xl">🍽️</span>
        </div>
        <?php endif; ?>
        <div class="p-4">
          <h2 class="font-semibold text-base leading-tight line-clamp-2 mb-2"><?= h($r['title']) ?></h2>
          <div class="flex items-center gap-2 flex-wrap">
            <?php if ($r['category']): ?>
            <span class="text-xs bg-orange-50 text-orange-700 px-2 py-0.5 rounded-full font-medium">
              <?= h($r['category']) ?>
            </span>
            <?php endif; ?>
            <?php if ($total > 0): ?>
            <span class="text-xs text-gray-400 flex items-center gap-1">
              <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
              </svg>
              <?= format_time($total) ?>
            </span>
            <?php endif; ?>
            <?php if ($r['servings']): ?>
            <span class="text-xs text-gray-400"><?= h($r['servings']) ?> Port.</span>
            <?php endif; ?>
          </div>
          <?php if ($tags): ?>
          <div class="flex flex-wrap gap-1 mt-2">
            <?php foreach (array_slice($tags, 0, 3) as $tag): ?>
            <span class="text-xs bg-gray-100 text-gray-500 px-2 py-0.5 rounded-full"><?= h($tag) ?></span>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </main>

</div>

<?php require_once __DIR__ . '/includes/nav.php'; ?>
<?php require_once __DIR__ . '/includes/foot.php'; ?>
