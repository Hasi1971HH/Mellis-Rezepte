<?php
// Bottom navigation bar
$current = basename($_SERVER['PHP_SELF'], '.php');
?>
<nav class="fixed bottom-0 left-0 right-0 z-50 bg-white border-t border-gray-100"
     style="padding-bottom: env(safe-area-inset-bottom)">
  <div class="flex justify-around items-center h-16 max-w-2xl mx-auto">

    <a href="/index.php"
       class="flex flex-col items-center gap-0.5 py-2 px-8 <?= $current === 'index' ? 'text-[#c2440e]' : 'text-gray-400' ?>">
      <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="<?= $current === 'index' ? '2.5' : '2' ?>"
              d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
      </svg>
      <span class="text-[10px] font-medium">Rezepte</span>
    </a>

    <?php if (is_logged_in()): ?>
    <a href="/neu.php"
       class="flex flex-col items-center gap-0.5 py-2 px-8 <?= $current === 'neu' ? 'text-[#c2440e]' : 'text-gray-400' ?>">
      <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="<?= $current === 'neu' ? '2.5' : '2' ?>"
              d="M12 4v16m8-8H4"/>
      </svg>
      <span class="text-[10px] font-medium">Neu</span>
    </a>

    <a href="/logout.php"
       class="flex flex-col items-center gap-0.5 py-2 px-8 text-gray-400">
      <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
      </svg>
      <span class="text-[10px] font-medium">Abmelden</span>
    </a>
    <?php else: ?>
    <a href="/login.php"
       class="flex flex-col items-center gap-0.5 py-2 px-8 <?= $current === 'login' ? 'text-[#c2440e]' : 'text-gray-400' ?>">
      <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
      </svg>
      <span class="text-[10px] font-medium">Anmelden</span>
    </a>
    <?php endif; ?>

  </div>
</nav>
<div class="h-16" style="padding-bottom: env(safe-area-inset-bottom)"></div>
