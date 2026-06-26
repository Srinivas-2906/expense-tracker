<?php
$currentPage = $currentPage ?? 'dashboard';
$user = getCurrentUser();
$pageTitle = $pageTitle ?? 'Dashboard';
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <title><?= sanitize($pageTitle) ?> — Expense Tracker</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            200: '#bfdbfe',
                            300: '#93c5fd',
                            400: '#60a5fa',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            800: '#1e40af',
                            900: '#1e3a8a',
                        }
                    }
                }
            }
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
    <style>
        [x-cloak] { display: none !important; }
        .scrollbar-thin::-webkit-scrollbar { width: 4px; height: 4px; }
        .scrollbar-thin::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
        .dark .scrollbar-thin::-webkit-scrollbar-thumb { background: #475569; }
        .safe-bottom { padding-bottom: env(safe-area-inset-bottom, 0px); }
        .safe-top { padding-top: env(safe-area-inset-top, 0px); }
        input, select, textarea { font-size: 16px; }
        @media (min-width: 640px) {
            input, select, textarea { font-size: 0.875rem; }
        }
    </style>
</head>
<body class="h-full bg-slate-50 dark:bg-slate-900 text-slate-900 dark:text-slate-100 transition-colors duration-200">

<!-- Mobile sidebar overlay -->
<div id="sidebar-overlay" class="fixed inset-0 bg-black/50 z-40 lg:hidden hidden" onclick="toggleSidebar()"></div>

<!-- Sidebar (desktop + mobile account menu) -->
<aside id="sidebar" class="fixed top-0 left-0 z-50 h-full w-[min(100vw,18rem)] max-w-[85vw] bg-white dark:bg-slate-800 border-r border-slate-200 dark:border-slate-700 transform -translate-x-full lg:translate-x-0 transition-transform duration-200 flex flex-col safe-top safe-bottom">
    <div class="flex items-center gap-3 px-6 py-5 border-b border-slate-200 dark:border-slate-700">
        <div class="w-9 h-9 bg-primary-600 rounded-lg flex items-center justify-center">
            <i data-lucide="wallet" class="w-5 h-5 text-white"></i>
        </div>
        <div>
            <h1 class="font-bold text-lg leading-tight">Expense Tracker</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">Company Finance</p>
        </div>
    </div>

    <nav class="hidden lg:block flex-1 px-4 py-4 space-y-1">
        <?php
        $navItems = [
            ['page' => 'dashboard', 'href' => 'index.php', 'icon' => 'layout-dashboard', 'label' => 'Dashboard'],
            ['page' => 'transactions', 'href' => 'transactions.php', 'icon' => 'list', 'label' => 'Transactions'],
            ['page' => 'add', 'href' => 'add-transaction.php', 'icon' => 'plus-circle', 'label' => 'Add Transaction'],
            ['page' => 'reports', 'href' => 'reports.php', 'icon' => 'bar-chart-3', 'label' => 'Reports'],
        ];
        foreach ($navItems as $item):
            $active = $currentPage === $item['page'];
        ?>
        <a href="<?= $item['href'] ?>"
           class="flex items-center gap-3 px-3 py-3 rounded-lg text-sm font-medium transition-colors
                  <?= $active
                      ? 'bg-primary-50 dark:bg-primary-900/30 text-primary-700 dark:text-primary-300'
                      : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700/50 hover:text-slate-900 dark:hover:text-slate-200' ?>">
            <i data-lucide="<?= $item['icon'] ?>" class="w-5 h-5"></i>
            <?= $item['label'] ?>
        </a>
        <?php endforeach; ?>
    </nav>

    <div class="lg:hidden px-4 py-3 border-b border-slate-200 dark:border-slate-700">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Account</p>
    </div>

    <div class="px-4 py-4 border-t border-slate-200 dark:border-slate-700">
        <div class="flex items-center gap-3 px-3 py-2">
            <div class="w-8 h-8 bg-primary-100 dark:bg-primary-900 rounded-full flex items-center justify-center">
                <span class="text-sm font-semibold text-primary-700 dark:text-primary-300">
                    <?= strtoupper(substr($user['name'] ?? 'U', 0, 1)) ?>
                </span>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-medium truncate"><?= sanitize($user['name'] ?? '') ?></p>
                <p class="text-xs text-slate-500 dark:text-slate-400 truncate"><?= sanitize($user['email'] ?? '') ?></p>
            </div>
        </div>
        <button onclick="toggleDarkMode()" class="mt-2 w-full flex items-center gap-3 px-3 py-3 rounded-lg text-sm text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700/50 transition-colors lg:hidden">
            <i data-lucide="sun" class="w-4 h-4 hidden dark:block"></i>
            <i data-lucide="moon" class="w-4 h-4 block dark:hidden"></i>
            Toggle dark mode
        </button>
        <a href="logout.php" class="mt-1 flex items-center gap-3 px-3 py-3 rounded-lg text-sm text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
            <i data-lucide="log-out" class="w-4 h-4"></i>
            Logout
        </a>
    </div>
</aside>

<!-- Main content -->
<div class="lg:pl-64 min-h-full flex flex-col">
    <!-- Top bar -->
    <header class="sticky top-0 z-30 bg-white/90 dark:bg-slate-800/90 backdrop-blur border-b border-slate-200 dark:border-slate-700 safe-top">
        <div class="flex items-center justify-between px-4 sm:px-6 py-3 min-h-[3.25rem]">
            <h2 class="text-lg font-semibold truncate"><?= sanitize($pageTitle) ?></h2>
            <div class="flex items-center gap-1 shrink-0">
                <button onclick="toggleDarkMode()" class="flex p-2.5 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors" title="Toggle dark mode" aria-label="Toggle dark mode">
                    <i data-lucide="sun" class="w-5 h-5 hidden dark:block"></i>
                    <i data-lucide="moon" class="w-5 h-5 block dark:hidden"></i>
                </button>
                <a href="add-transaction.php" class="hidden lg:inline-flex items-center gap-2 px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-medium rounded-lg transition-colors">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    Add Transaction
                </a>
            </div>
        </div>
    </header>

    <main class="flex-1 p-4 sm:p-6 pb-24 lg:pb-6">
        <?php $flash = getFlash(); if ($flash): ?>
        <div class="mb-4 px-4 py-3 rounded-lg text-sm font-medium flex items-center gap-2
            <?= $flash['type'] === 'success'
                ? 'bg-green-50 dark:bg-green-900/20 text-green-700 dark:text-green-400 border border-green-200 dark:border-green-800'
                : 'bg-red-50 dark:bg-red-900/20 text-red-700 dark:text-red-400 border border-red-200 dark:border-red-800' ?>">
            <i data-lucide="<?= $flash['type'] === 'success' ? 'check-circle' : 'alert-circle' ?>" class="w-4 h-4"></i>
            <?= sanitize($flash['message']) ?>
        </div>
        <?php endif; ?>
