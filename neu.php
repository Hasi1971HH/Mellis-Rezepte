<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
session_init();
require_login();

// Load existing tags as suggestions
$all_tags = array_column(db()->query('SELECT name FROM tags ORDER BY name')->fetchAll(), 'name');

$page_title = 'Neues Rezept – Mellis Rezepte';
require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/form_script.php';
?>

<div class="max-w-2xl mx-auto">

  <header class="sticky top-0 z-40 bg-[#fafaf8] border-b border-gray-100"
          style="padding-top: env(safe-area-inset-top)">
    <div class="flex items-center h-14 px-4 gap-2">
      <a href="/index.php" class="p-2 -ml-2 text-gray-400">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
        </svg>
      </a>
      <h1 class="flex-1 font-semibold text-base">Neues Rezept</h1>
    </div>
  </header>

  <?php render_recipe_form(null, $all_tags); ?>

</div>

<?php require_once __DIR__ . '/includes/nav.php'; ?>
<?php require_once __DIR__ . '/includes/foot.php'; ?>
