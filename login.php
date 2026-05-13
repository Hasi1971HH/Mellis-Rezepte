<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
session_init();

$error = '';
$redirect = $_GET['redirect'] ?? '/index.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    if (login($password)) {
        header('Location: ' . $redirect);
        exit;
    }
    $error = 'Falsches Passwort. Bitte erneut versuchen.';
}

$page_title = 'Anmelden – Mellis Rezepte';
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= $page_title ?></title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-[#fafaf8] min-h-screen flex items-center justify-center px-4"
      style="padding-bottom: env(safe-area-inset-bottom)">

<div class="w-full max-w-sm">
  <div class="text-center mb-8">
    <span class="text-5xl block mb-3">🍳</span>
    <h1 class="text-2xl font-bold">Mellis Rezepte</h1>
    <p class="text-sm text-gray-400 mt-1">Zum Bearbeiten bitte anmelden</p>
  </div>

  <form method="post" action="/login.php?redirect=<?= urlencode($redirect) ?>" class="space-y-4">
    <div>
      <label class="block text-sm font-medium mb-1.5">Passwort</label>
      <input type="password" name="password" required autofocus autocomplete="current-password"
             placeholder="Passwort eingeben"
             class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-white text-base outline-none focus:border-[#c2440e] transition-colors">
    </div>

    <?php if ($error): ?>
    <div class="p-3 bg-red-50 border border-red-200 rounded-xl text-sm text-red-700">
      <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <button type="submit"
            class="w-full py-3.5 rounded-xl bg-[#c2440e] text-white font-semibold text-base active:bg-[#a0370b] transition-colors">
      Anmelden
    </button>

    <a href="/index.php" class="block text-center text-sm text-gray-400 py-2">
      Zurück zur Übersicht
    </a>
  </form>
</div>

</body>
</html>
