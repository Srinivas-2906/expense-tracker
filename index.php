<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$currentPage = 'dashboard';
$pageTitle = 'Dashboard';

$currentMonth = date('Y-m');
$stats = getSummaryStats($currentMonth);
$allTimeStats = getSummaryStats();
$balance = getRunningBalance();
$recentTransactions = getRecentTransactions(8);
$monthlyReport = getMonthlyReport(6);
$expenseByCategory = getExpenseByCategory($currentMonth);
$fundStats = getFundSourceStats($currentMonth);

require_once __DIR__ . '/includes/header.php';
?>

<!-- Stats cards -->
<div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4 mb-6">
    <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-4 sm:p-5">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs sm:text-sm font-medium text-slate-500 dark:text-slate-400">Running Balance</span>
            <div class="w-9 h-9 bg-primary-100 dark:bg-primary-900/40 rounded-lg flex items-center justify-center">
                <i data-lucide="wallet" class="w-4 h-4 text-primary-600 dark:text-primary-400"></i>
            </div>
        </div>
        <p class="text-xl sm:text-2xl font-bold <?= $balance >= 0 ? 'text-slate-900 dark:text-white' : 'text-red-600' ?>">
            <?= formatCurrency($balance) ?>
        </p>
        <p class="text-xs text-slate-400 mt-1">All time</p>
    </div>

    <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-4 sm:p-5">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs sm:text-sm font-medium text-slate-500 dark:text-slate-400">Income (This Month)</span>
            <div class="w-9 h-9 bg-green-100 dark:bg-green-900/40 rounded-lg flex items-center justify-center">
                <i data-lucide="trending-up" class="w-4 h-4 text-green-600 dark:text-green-400"></i>
            </div>
        </div>
        <p class="text-xl sm:text-2xl font-bold text-green-600 dark:text-green-400"><?= formatCurrency($stats['total_income']) ?></p>
        <p class="text-xs text-slate-400 mt-1"><?= date('F Y') ?></p>
    </div>

    <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-4 sm:p-5">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs sm:text-sm font-medium text-slate-500 dark:text-slate-400">Expenses (This Month)</span>
            <div class="w-9 h-9 bg-red-100 dark:bg-red-900/40 rounded-lg flex items-center justify-center">
                <i data-lucide="trending-down" class="w-4 h-4 text-red-600 dark:text-red-400"></i>
            </div>
        </div>
        <p class="text-xl sm:text-2xl font-bold text-red-600 dark:text-red-400"><?= formatCurrency($stats['total_expense']) ?></p>
        <p class="text-xs text-slate-400 mt-1"><?= date('F Y') ?></p>
    </div>

    <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-4 sm:p-5 col-span-2 xl:col-span-1">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs sm:text-sm font-medium text-slate-500 dark:text-slate-400">Net (This Month)</span>
            <div class="w-9 h-9 bg-blue-100 dark:bg-blue-900/40 rounded-lg flex items-center justify-center">
                <i data-lucide="activity" class="w-4 h-4 text-blue-600 dark:text-blue-400"></i>
            </div>
        </div>
        <p class="text-xl sm:text-2xl font-bold <?= $stats['net'] >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' ?>">
            <?= formatCurrency($stats['net']) ?>
        </p>
        <p class="text-xs text-slate-400 mt-1"><?= $stats['total_transactions'] ?> transactions</p>
    </div>
</div>

<!-- Money source breakdown -->
<div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-4 sm:p-5 mb-6">
    <div class="flex items-center justify-between mb-4">
        <h3 class="text-sm font-semibold flex items-center gap-2">
            <i data-lucide="landmark" class="w-4 h-4 text-primary-600"></i>
            Where expenses came from — <?= date('F Y') ?>
        </h3>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div class="rounded-lg border border-green-200 dark:border-green-800 bg-green-50 dark:bg-green-900/20 p-4">
            <p class="text-xs text-green-700 dark:text-green-400 font-medium">Company account</p>
            <p class="text-xl font-bold text-green-700 dark:text-green-400 mt-1"><?= formatCurrency($fundStats['company']) ?></p>
            <p class="text-[11px] text-slate-500 mt-1">Paid from company funds</p>
        </div>
        <div class="rounded-lg border border-amber-200 dark:border-amber-800 bg-amber-50 dark:bg-amber-900/20 p-4">
            <p class="text-xs text-amber-700 dark:text-amber-400 font-medium">Personal (out of pocket)</p>
            <p class="text-xl font-bold text-amber-700 dark:text-amber-400 mt-1"><?= formatCurrency($fundStats['personal']) ?></p>
            <p class="text-[11px] text-slate-500 mt-1">May need reimbursement</p>
        </div>
        <div class="rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/40 p-4">
            <p class="text-xs text-slate-600 dark:text-slate-400 font-medium">Personal split</p>
            <div class="mt-2 space-y-1 text-sm">
                <div class="flex justify-between"><span class="text-slate-500">Kaana</span><span class="font-medium"><?= formatCurrency($fundStats['kaana']) ?></span></div>
                <div class="flex justify-between"><span class="text-slate-500">Partner</span><span class="font-medium"><?= formatCurrency($fundStats['partner']) ?></span></div>
            </div>
        </div>
    </div>
</div>

<!-- Charts -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-6">
    <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-5">
        <h3 class="text-sm font-semibold mb-4 flex items-center gap-2">
            <i data-lucide="bar-chart-2" class="w-4 h-4 text-primary-600"></i>
            Income vs Expense (6 Months)
        </h3>
        <div class="relative h-52 sm:h-64">
            <canvas id="monthlyChart"></canvas>
        </div>
    </div>

    <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-5">
        <h3 class="text-sm font-semibold mb-4 flex items-center gap-2">
            <i data-lucide="pie-chart" class="w-4 h-4 text-primary-600"></i>
            Expense by Category (This Month)
        </h3>
        <div class="relative h-56 sm:h-64 flex items-center justify-center">
            <?php if (empty($expenseByCategory)): ?>
            <p class="text-sm text-slate-400">No expenses this month</p>
            <?php else: ?>
            <canvas id="categoryChart"></canvas>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Recent transactions -->
<div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700">
    <div class="flex items-center justify-between px-5 py-4 border-b border-slate-200 dark:border-slate-700">
        <h3 class="text-sm font-semibold flex items-center gap-2">
            <i data-lucide="clock" class="w-4 h-4 text-primary-600"></i>
            Recent Transactions
        </h3>
        <a href="transactions.php" class="text-sm text-primary-600 hover:text-primary-700 font-medium">View all</a>
    </div>

    <?php if (empty($recentTransactions)): ?>
    <div class="p-8 text-center text-slate-400">
        <i data-lucide="inbox" class="w-10 h-10 mx-auto mb-2 opacity-50"></i>
        <p class="text-sm">No transactions yet</p>
        <a href="add-transaction.php" class="text-primary-600 text-sm font-medium mt-2 inline-block">Add your first transaction</a>
    </div>
    <?php else: ?>
    <div class="md:hidden divide-y divide-slate-100 dark:divide-slate-700">
        <?php foreach ($recentTransactions as $tx): ?>
        <a href="edit-transaction.php?id=<?= $tx['id'] ?>" class="block p-4 active:bg-slate-50 dark:active:bg-slate-700/30 transition-colors">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full flex-shrink-0 <?= $tx['type'] === 'income' ? 'bg-green-500' : 'bg-red-500' ?>"></span>
                        <p class="font-medium text-sm truncate"><?= sanitize($tx['description'] ?: $tx['category']) ?></p>
                    </div>
                    <p class="text-xs text-slate-500 mt-1"><?= formatDate($tx['transaction_date']) ?> · <?= sanitize($tx['category']) ?></p>
                </div>
                <p class="font-semibold text-sm whitespace-nowrap <?= $tx['type'] === 'income' ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' ?>">
                    <?= $tx['type'] === 'income' ? '+' : '-' ?><?= formatCurrency((float)$tx['amount']) ?>
                </p>
            </div>
        </a>
        <?php endforeach; ?>
    </div>

    <div class="hidden md:block overflow-x-auto scrollbar-thin">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-700">
                    <th class="px-5 py-3 font-medium">Date</th>
                    <th class="px-5 py-3 font-medium">Description</th>
                    <th class="px-5 py-3 font-medium">Category</th>
                    <th class="px-5 py-3 font-medium">Money Source</th>
                    <th class="px-5 py-3 font-medium text-right">Amount</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                <?php foreach ($recentTransactions as $tx): ?>
                <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/30 transition-colors">
                    <td class="px-5 py-3 whitespace-nowrap text-slate-500"><?= formatDate($tx['transaction_date']) ?></td>
                    <td class="px-5 py-3">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full flex-shrink-0 <?= $tx['type'] === 'income' ? 'bg-green-500' : 'bg-red-500' ?>"></span>
                            <span class="truncate max-w-[200px]"><?= sanitize($tx['description'] ?: $tx['category']) ?></span>
                        </div>
                    </td>
                    <td class="px-5 py-3">
                        <span class="px-2 py-0.5 rounded-full text-xs bg-slate-100 dark:bg-slate-700"><?= sanitize($tx['category']) ?></span>
                    </td>
                    <td class="px-5 py-3 text-slate-500"><?= sanitize(getPaidByLabel($tx['paid_by'])) ?></td>
                    <td class="px-5 py-3 text-right font-medium whitespace-nowrap <?= $tx['type'] === 'income' ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' ?>">
                        <?= $tx['type'] === 'income' ? '+' : '-' ?><?= formatCurrency((float)$tx['amount']) ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<script>
const monthlyData = <?= json_encode($monthlyReport) ?>;
const categoryData = <?= json_encode($expenseByCategory) ?>;

const isDark = document.documentElement.classList.contains('dark');
const isMobile = window.matchMedia('(max-width: 639px)').matches;
const gridColor = isDark ? 'rgba(51, 65, 85, 0.5)' : 'rgba(226, 232, 240, 0.8)';

// Monthly bar chart
if (monthlyData.length > 0) {
    new Chart(document.getElementById('monthlyChart'), {
        type: 'bar',
        data: {
            labels: monthlyData.map(d => d.month_label),
            datasets: [
                {
                    label: 'Income',
                    data: monthlyData.map(d => parseFloat(d.income)),
                    backgroundColor: 'rgba(34, 197, 94, 0.8)',
                    borderRadius: 4,
                },
                {
                    label: 'Expense',
                    data: monthlyData.map(d => parseFloat(d.expense)),
                    backgroundColor: 'rgba(239, 68, 68, 0.8)',
                    borderRadius: 4,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 16 } } },
            scales: {
                x: { grid: { display: false } },
                y: { grid: { color: gridColor }, ticks: { callback: v => '₹' + v.toLocaleString('en-IN') } }
            }
        }
    });
}

// Category pie chart
if (categoryData.length > 0) {
    const colors = ['#3b82f6','#ef4444','#f59e0b','#10b981','#8b5cf6','#ec4899','#06b6d4','#84cc16'];
    new Chart(document.getElementById('categoryChart'), {
        type: 'doughnut',
        data: {
            labels: categoryData.map(d => d.category),
            datasets: [{
                data: categoryData.map(d => parseFloat(d.total)),
                backgroundColor: colors.slice(0, categoryData.length),
                borderWidth: 0,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: isMobile ? 'bottom' : 'right', labels: { boxWidth: 12, padding: 8, font: { size: 11 } } }
            },
            cutout: '60%',
        }
    });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
