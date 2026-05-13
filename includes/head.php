<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#c2440e">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="Mellis Rezepte">
<link rel="manifest" href="/manifest.json">
<link rel="apple-touch-icon" href="/icons/icon-192.png">
<title><?= h($page_title ?? 'Mellis Rezepte') ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3/dist/cdn.min.js"></script>
<style>
  :root { --primary: #c2440e; }
  [x-cloak] { display: none !important; }
  body { -webkit-tap-highlight-color: transparent; }
  .btn-primary {
    @apply bg-[#c2440e] text-white font-semibold py-3 px-4 rounded-xl
           active:bg-[#a0370b] transition-colors w-full text-center block;
  }
  .input {
    @apply w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-white text-sm
           outline-none focus:border-[#c2440e] transition-colors;
  }
  .card {
    @apply bg-white rounded-2xl border border-gray-100 overflow-hidden;
  }
  /* scrollbar hidden for filter pills */
  .no-scrollbar::-webkit-scrollbar { display: none; }
  .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
</style>
</head>
<body class="bg-[#fafaf8] text-gray-900 antialiased">
