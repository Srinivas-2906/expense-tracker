<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$currentPage = 'dashboard';
$pageTitle = 'Hub';

$currentMonth = date('Y-m');
$stats = getSummaryStats($currentMonth);
$balance = getRunningBalance();
$workStats = getWorkStats();
$clusters = getClusters();
$upcomingWork = getUpcomingWorkItems(6);
$recentDiscussions = getRecentDiscussions(5);
$recentTransactions = getRecentTransactions(5);
$whiteboards = getWhiteboards();

require_once __DIR__ . '/includes/header.php';
?>

<div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4 mb-6">
    <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-4 sm:p-5">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs sm:text-sm font-medium text-slate-500">Open work</span>
            <i data-lucide="check-square" class="w-4 h-4 text-primary-600"></i>
        </div>
        <p class="text-2xl font-bold"><?= (int) $workStats['open_count'] ?></p>
        <p class="text-xs text-slate-400 mt-1"><?= (int) $workStats['in_progress'] ?> in progress</p>
    </div>
    <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-4 sm:p-5">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs sm:text-sm font-medium text-slate-500">Due today</span>
            <i data-lucide="calendar-clock" class="w-4 h-4 text-amber-600"></i>
        </div>
        <p class="text-2xl font-bold"><?= (int) $workStats['due_today'] ?></p>
        <p class="text-xs text-slate-400 mt-1"><?= (int) $workStats['overdue'] ?> overdue</p>
    </div>
    <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-4 sm:p-5">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs sm:text-sm font-medium text-slate-500">Clusters</span>
            <i data-lucide="layers" class="w-4 h-4 text-purple-600"></i>
        </div>
        <p class="text-2xl font-bold"><?= count($clusters) ?></p>
        <p class="text-xs text-slate-400 mt-1">Active focus areas</p>
    </div>
    <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-4 sm:p-5">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs sm:text-sm font-medium text-slate-500">Balance</span>
            <i data-lucide="wallet" class="w-4 h-4 text-green-600"></i>
        </div>
        <p class="text-xl sm:text-2xl font-bold"><?= formatCurrency($balance) ?></p>
        <p class="text-xs text-slate-400 mt-1">Net <?= formatCurrency($stats['net']) ?> this month</p>
    </div>
</div>

<div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-6">
    <?php
    $quickLinks = [
        ['href' => 'plan.php', 'icon' => 'calendar-days', 'label' => 'Plan'],
        ['href' => 'whiteboards.php', 'icon' => 'presentation', 'label' => 'Whiteboard'],
        ['href' => 'plan.php?tab=board', 'icon' => 'columns-3', 'label' => 'Board'],
        ['href' => 'add-transaction.php', 'icon' => 'indian-rupee', 'label' => 'Add expense'],
    ];
    foreach ($quickLinks as $link): ?>
    <a href="<?= $link['href'] ?>" class="flex flex-col items-center gap-2 p-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:border-primary-300 dark:hover:border-primary-700 transition-colors">
        <span class="w-10 h-10 rounded-lg bg-primary-50 dark:bg-primary-900/30 flex items-center justify-center">
            <i data-lucide="<?= $link['icon'] ?>" class="w-5 h-5 text-primary-600"></i>
        </span>
        <span class="text-xs font-medium text-center"><?= $link['label'] ?></span>
    </a>
    <?php endforeach; ?>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-4 mb-6">
    <div class="xl:col-span-2 bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700">
        <div class="flex items-center justify-between px-5 py-4 border-b border-slate-200 dark:border-slate-700">
            <h3 class="text-sm font-semibold flex items-center gap-2">
                <i data-lucide="calendar" class="w-4 h-4 text-primary-600"></i>
                Upcoming work
            </h3>
            <a href="plan.php" class="text-sm text-primary-600 font-medium">View plan</a>
        </div>
        <?php if (!$upcomingWork): ?>
        <div class="p-8 text-center text-slate-400 text-sm">
            <p>No upcoming deadlines.</p>
            <a href="add-work.php" class="text-primary-600 font-medium mt-2 inline-block">Create a work item</a>
        </div>
        <?php else: ?>
        <div class="divide-y divide-slate-100 dark:divide-slate-700">
            <?php foreach ($upcomingWork as $item): ?>
            <a href="work-item.php?id=<?= (int) $item['id'] ?>" class="flex items-center gap-3 px-5 py-3 hover:bg-slate-50 dark:hover:bg-slate-700/30">
                <?php if ($item['cluster_color']): ?>
                <span class="w-2 h-8 rounded-full shrink-0" style="background: <?= sanitize($item['cluster_color']) ?>"></span>
                <?php endif; ?>
                <div class="flex-1 min-w-0">
                    <p class="font-medium text-sm truncate"><?= sanitize($item['title']) ?></p>
                    <p class="text-xs text-slate-500"><?= sanitize($item['cluster_name'] ?? 'Unclustered') ?> · <?= WORK_ITEM_TYPE_LABELS[$item['item_type']] ?></p>
                </div>
                <div class="text-right shrink-0">
                    <p class="text-xs font-medium"><?= formatDate($item['due_date']) ?></p>
                    <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] <?= workStatusBadgeClass($item['status']) ?>">
                        <?= WORK_STATUS_LABELS[$item['status']] ?>
                    </span>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700">
        <div class="flex items-center justify-between px-5 py-4 border-b border-slate-200 dark:border-slate-700">
            <h3 class="text-sm font-semibold flex items-center gap-2">
                <i data-lucide="layers" class="w-4 h-4 text-primary-600"></i>
                Clusters
            </h3>
            <a href="clusters.php" class="text-sm text-primary-600 font-medium">Manage</a>
        </div>
        <?php if (!$clusters): ?>
        <div class="p-6 text-center text-slate-400 text-sm">
            <p>No clusters yet.</p>
            <a href="clusters.php" class="text-primary-600 font-medium mt-2 inline-block">Create your first cluster</a>
        </div>
        <?php else: ?>
        <div class="p-3 space-y-2">
            <?php foreach (array_slice($clusters, 0, 5) as $cluster): ?>
            <a href="cluster.php?id=<?= (int) $cluster['id'] ?>" class="flex items-center gap-3 p-3 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-700/30">
                <span class="w-3 h-3 rounded-full shrink-0" style="background: <?= sanitize($cluster['color']) ?>"></span>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium truncate"><?= sanitize($cluster['name']) ?></p>
                    <p class="text-xs text-slate-500"><?= (int) $cluster['open_count'] ?> open · <?= (int) $cluster['item_count'] ?> total</p>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
    <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700">
        <div class="flex items-center justify-between px-5 py-4 border-b border-slate-200 dark:border-slate-700">
            <h3 class="text-sm font-semibold flex items-center gap-2">
                <i data-lucide="messages-square" class="w-4 h-4 text-primary-600"></i>
                Recent discussions
            </h3>
            <a href="discussions.php" class="text-sm text-primary-600 font-medium">View all</a>
        </div>
        <?php if (!$recentDiscussions): ?>
        <div class="p-6 text-center text-slate-400 text-sm">No discussions yet.</div>
        <?php else: ?>
        <div class="divide-y divide-slate-100 dark:divide-slate-700">
            <?php foreach ($recentDiscussions as $msg): ?>
            <div class="px-5 py-3">
                <div class="flex items-center justify-between gap-2 mb-1">
                    <p class="text-xs font-medium text-primary-600"><?= discussionEntityLabel($msg) ?></p>
                    <time class="text-[11px] text-slate-400"><?= date('M j, g:i A', strtotime($msg['created_at'])) ?></time>
                </div>
                <p class="text-sm line-clamp-2"><?= sanitize($msg['content']) ?></p>
                <?php if ($link = discussionEntityLink($msg)): ?>
                <a href="<?= $link ?>" class="text-xs text-slate-500 hover:text-primary-600 mt-1 inline-block">Open thread →</a>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700">
        <div class="flex items-center justify-between px-5 py-4 border-b border-slate-200 dark:border-slate-700">
            <h3 class="text-sm font-semibold flex items-center gap-2">
                <i data-lucide="presentation" class="w-4 h-4 text-primary-600"></i>
                Whiteboards & finance
            </h3>
        </div>
        <div class="p-4 space-y-4">
            <div>
                <p class="text-xs font-medium text-slate-500 mb-2">Brainstorm boards</p>
                <?php if (!$whiteboards): ?>
                <a href="whiteboards.php" class="text-sm text-primary-600">Create a whiteboard →</a>
                <?php else: ?>
                <div class="space-y-2">
                    <?php foreach (array_slice($whiteboards, 0, 3) as $board): ?>
                    <a href="whiteboard.php?id=<?= (int) $board['id'] ?>" class="block text-sm hover:text-primary-600">
                        <?= sanitize($board['title']) ?> <span class="text-slate-400">(<?= (int) $board['note_count'] ?> notes)</span>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            <div class="border-t border-slate-200 dark:border-slate-700 pt-4">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-xs font-medium text-slate-500">Recent transactions</p>
                    <a href="transactions.php" class="text-xs text-primary-600">All</a>
                </div>
                <?php if (!$recentTransactions): ?>
                <p class="text-sm text-slate-400">No transactions recorded.</p>
                <?php else: ?>
                <div class="space-y-2">
                    <?php foreach ($recentTransactions as $tx): ?>
                    <div class="flex justify-between text-sm gap-3">
                        <span class="truncate"><?= sanitize($tx['description'] ?: $tx['category']) ?></span>
                        <span class="<?= $tx['type'] === 'income' ? 'text-green-600' : 'text-red-600' ?> shrink-0">
                            <?= $tx['type'] === 'income' ? '+' : '-' ?><?= formatCurrency((float) $tx['amount']) ?>
                        </span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
