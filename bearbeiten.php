<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
session_init();
require_login();

$id = trim($_GET['id'] ?? '');
if (!$id) { header('Location: /index.php'); exit; }

$stmt = db()->prepare('SELECT * FROM recipes WHERE id = ?');
$stmt->execute([$id]);
$recipe = $stmt->fetch();
if (!$recipe) { header('Location: /index.php'); exit; }

$ing_stmt = db()->prepare('SELECT * FROM ingredients WHERE recipe_id = ? ORDER BY sort_order');
$ing_stmt->execute([$id]);
$recipe['ingredients'] = $ing_stmt->fetchAll();

$step_stmt = db()->prepare('SELECT * FROM steps WHERE recipe_id = ? ORDER BY sort_order');
$step_stmt->execute([$id]);
$recipe['steps'] = $step_stmt->fetchAll();

$tag_stmt = db()->prepare('SELECT t.name FROM tags t JOIN recipe_tags rt ON rt.tag_id = t.id WHERE rt.recipe_id = ?');
$tag_stmt->execute([$id]);
$recipe['tags'] = array_column($tag_stmt->fetchAll(), 'name');

$all_tags = array_column(db()->query('SELECT name FROM tags ORDER BY name')->fetchAll(), 'name');

$page_title = 'Bearbeiten – ' . h($recipe['title']);
require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/form_script.php';
?>

<div class="max-w-2xl mx-auto">

  <header class="sticky top-0 z-40 bg-[#fafaf8] border-b border-gray-100"
          style="padding-top: env(safe-area-inset-top)">
    <div class="flex items-center h-14 px-4 gap-2">
      <a href="/rezept.php?id=<?= h($id) ?>" class="p-2 -ml-2 text-gray-400">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
        </svg>
      </a>
      <h1 class="flex-1 font-semibold text-base truncate">Bearbeiten</h1>
    </div>
  </header>

  <?php render_recipe_form($recipe, $all_tags); ?>

</div>

<?php require_once __DIR__ . '/includes/nav.php'; ?>
<?php require_once __DIR__ . '/includes/foot.php'; ?>
