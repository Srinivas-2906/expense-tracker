    </main>

    <footer class="hidden lg:block px-4 sm:px-6 py-4 border-t border-slate-200 dark:border-slate-700 text-center text-xs text-slate-500 dark:text-slate-400">
        Kaana Tracker &copy; <?= date('Y') ?>
    </footer>
</div>

<?php require_once __DIR__ . '/nav.php'; ?>

<nav class="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 dark:bg-slate-800/95 backdrop-blur border-t border-slate-200 dark:border-slate-700 safe-bottom" aria-label="Main navigation">
    <div class="grid grid-cols-4 items-end px-1 pt-1 pb-1">
        <?php foreach (getMobileNavItems() as $item):
            $active = isNavItemActive($currentPage, $item);
            if (!empty($item['action'])): ?>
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
    function toggleDarkMode() {
        document.documentElement.classList.toggle('dark');
        localStorage.setItem('darkMode', document.documentElement.classList.contains('dark'));
        lucide.createIcons();
    }

    if (localStorage.getItem('darkMode') === 'true') {
        document.documentElement.classList.add('dark');
    }

    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebar-overlay');
        const isHidden = sidebar.classList.contains('-translate-x-full');
        sidebar.classList.toggle('-translate-x-full', !isHidden);
        overlay.classList.toggle('hidden', !isHidden);
        document.body.classList.toggle('overflow-hidden', isHidden);
        lucide.createIcons();
    }

    lucide.createIcons();

    if (typeof Chart !== 'undefined' && document.documentElement.classList.contains('dark')) {
        Chart.defaults.color = '#94a3b8';
        Chart.defaults.borderColor = '#334155';
    }
</script>
<?= $extraScripts ?? '' ?>
</body>
</html>
