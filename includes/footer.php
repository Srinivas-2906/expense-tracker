    </main>

    <footer class="hidden lg:block px-4 sm:px-6 py-4 border-t border-slate-200 dark:border-slate-700 text-center text-xs text-slate-500 dark:text-slate-400">
        Company Expense Tracker &copy; <?= date('Y') ?>
    </footer>
</div>

<!-- Mobile bottom navigation -->
<nav class="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 dark:bg-slate-800/95 backdrop-blur border-t border-slate-200 dark:border-slate-700 safe-bottom" aria-label="Main navigation">
    <div class="grid grid-cols-5 items-end px-1 pt-1 pb-1">
        <?php
        $bottomNav = [
            ['page' => 'dashboard', 'href' => 'index.php', 'icon' => 'layout-dashboard', 'label' => 'Home'],
            ['page' => 'transactions', 'href' => 'transactions.php', 'icon' => 'list', 'label' => 'List'],
            ['page' => 'add', 'href' => 'add-transaction.php', 'icon' => 'plus', 'label' => 'Add', 'fab' => true],
            ['page' => 'reports', 'href' => 'reports.php', 'icon' => 'bar-chart-3', 'label' => 'Reports'],
            ['page' => 'menu', 'href' => '#', 'icon' => 'user', 'label' => 'Account', 'action' => 'toggleSidebar()'],
        ];
        foreach ($bottomNav as $item):
            $active = $currentPage === $item['page'];
            if (!empty($item['fab'])):
        ?>
        <a href="<?= $item['href'] ?>"
           class="flex flex-col items-center justify-end -mt-5"
           aria-label="<?= $item['label'] ?>">
            <span class="flex items-center justify-center w-14 h-14 rounded-full bg-primary-600 text-white shadow-lg shadow-primary-600/30 <?= $active ? 'ring-4 ring-primary-100 dark:ring-primary-900/40' : '' ?>">
                <i data-lucide="<?= $item['icon'] ?>" class="w-6 h-6"></i>
            </span>
            <span class="text-[10px] font-medium mt-1 <?= $active ? 'text-primary-600' : 'text-slate-500 dark:text-slate-400' ?>"><?= $item['label'] ?></span>
        </a>
        <?php elseif (!empty($item['action'])): ?>
        <button type="button" onclick="<?= $item['action'] ?>"
                class="flex flex-col items-center justify-center gap-0.5 py-2 min-h-[3.5rem] text-slate-500 dark:text-slate-400 active:scale-95 transition-transform"
                aria-label="<?= $item['label'] ?>">
            <i data-lucide="<?= $item['icon'] ?>" class="w-5 h-5"></i>
            <span class="text-[10px] font-medium"><?= $item['label'] ?></span>
        </button>
        <?php else: ?>
        <a href="<?= $item['href'] ?>"
           class="flex flex-col items-center justify-center gap-0.5 py-2 min-h-[3.5rem] active:scale-95 transition-transform
                  <?= $active ? 'text-primary-600 dark:text-primary-400' : 'text-slate-500 dark:text-slate-400' ?>"
           aria-current="<?= $active ? 'page' : 'false' ?>">
            <i data-lucide="<?= $item['icon'] ?>" class="w-5 h-5"></i>
            <span class="text-[10px] font-medium"><?= $item['label'] ?></span>
        </a>
        <?php endif; endforeach; ?>
    </div>
</nav>

<script>
    // Dark mode
    function toggleDarkMode() {
        document.documentElement.classList.toggle('dark');
        localStorage.setItem('darkMode', document.documentElement.classList.contains('dark'));
        lucide.createIcons();
    }

    if (localStorage.getItem('darkMode') === 'true') {
        document.documentElement.classList.add('dark');
    }

    // Sidebar toggle
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebar-overlay');
        const isHidden = sidebar.classList.contains('-translate-x-full');
        sidebar.classList.toggle('-translate-x-full', !isHidden);
        overlay.classList.toggle('hidden', !isHidden);
        document.body.classList.toggle('overflow-hidden', isHidden);
        lucide.createIcons();
    }

    // Initialize Lucide icons
    lucide.createIcons();

    // Chart.js dark mode defaults
    if (document.documentElement.classList.contains('dark')) {
        Chart.defaults.color = '#94a3b8';
        Chart.defaults.borderColor = '#334155';
    }
</script>
</body>
</html>
