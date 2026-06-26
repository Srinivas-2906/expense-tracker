<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$currentPage = 'reports';
$pageTitle = 'Monthly Reports';

$selectedMonth = $_GET['month'] ?? date('Y-m');
$stats = getSummaryStats($selectedMonth);
$monthlyReport = getMonthlyReport(12);
$expenseByCategory = getExpenseByCategory($selectedMonth);
$transactions = getTransactions(['month' => $selectedMonth]);

require_once __DIR__ . '/includes/header.php';
?>

<!-- Month selector -->
<div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-4 sm:p-5 mb-4">
    <form method="GET" class="flex flex-col sm:flex-row items-start sm:items-center gap-3">
        <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Select Month:</label>
        <input type="month" name="month" value="<?= sanitize($selectedMonth) ?>"
               class="px-4 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-sm outline-none focus:ring-2 focus:ring-primary-500"
               onchange="this.form.submit()">
    </form>
</div>

<!-- Summary cards -->
<div class="grid grid-cols-3 gap-3 sm:gap-4 mb-6">
    <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-3 sm:p-5 text-center">
        <p class="text-[11px] sm:text-sm text-slate-500 mb-1">Income</p>
        <p class="text-base sm:text-2xl font-bold text-green-600 dark:text-green-400"><?= formatCurrency($stats['total_income']) ?></p>
    </div>
    <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-3 sm:p-5 text-center">
        <p class="text-[11px] sm:text-sm text-slate-500 mb-1">Expenses</p>
        <p class="text-base sm:text-2xl font-bold text-red-600 dark:text-red-400"><?= formatCurrency($stats['total_expense']) ?></p>
    </div>
    <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-3 sm:p-5 text-center">
        <p class="text-[11px] sm:text-sm text-slate-500 mb-1">Net</p>
        <p class="text-base sm:text-2xl font-bold <?= $stats['net'] >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' ?>">
            <?= formatCurrency($stats['net']) ?>
        </p>
    </div>
</div>

<!-- Charts -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-6">
    <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-5">
        <h3 class="text-sm font-semibold mb-4">12-Month Trend</h3>
        <div class="relative h-56 sm:h-72">
            <canvas id="trendChart"></canvas>
        </div>
    </div>

    <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-5">
        <h3 class="text-sm font-semibold mb-4">Expense Breakdown — <?= date('F Y', strtotime($selectedMonth . '-01')) ?></h3>
        <div class="relative h-64 sm:h-72 flex items-center justify-center">
            <?php if (empty($expenseByCategory)): ?>
            <p class="text-sm text-slate-400">No expenses for this month</p>
            <?php else: ?>
            <canvas id="pieChart"></canvas>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Payment method breakdown -->
<?php
$paymentBreakdown = [];
$paidByBreakdown = [];
foreach ($transactions as $tx) {
    if ($tx['type'] === 'expense') {
        $paymentBreakdown[$tx['payment_method']] = ($paymentBreakdown[$tx['payment_method']] ?? 0) + (float)$tx['amount'];
        $paidByBreakdown[$tx['paid_by']] = ($paidByBreakdown[$tx['paid_by']] ?? 0) + (float)$tx['amount'];
    }
}
?>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
    <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-5">
        <h3 class="text-sm font-semibold mb-4 flex items-center gap-2">
            <i data-lucide="credit-card" class="w-4 h-4 text-primary-600"></i>
            Expenses by Payment Method
        </h3>
        <?php if (empty($paymentBreakdown)): ?>
        <p class="text-sm text-slate-400">No data</p>
        <?php else: ?>
        <div class="space-y-3">
            <?php
            $totalPayment = array_sum($paymentBreakdown);
            foreach ($paymentBreakdown as $method => $amount):
                $pct = $totalPayment > 0 ? ($amount / $totalPayment) * 100 : 0;
            ?>
            <div>
                <div class="flex justify-between text-sm mb-1">
                    <span><?= sanitize($method) ?></span>
                    <span class="font-medium"><?= formatCurrency($amount) ?></span>
                </div>
                <div class="w-full bg-slate-100 dark:bg-slate-700 rounded-full h-2">
                    <div class="bg-primary-600 h-2 rounded-full" style="width: <?= $pct ?>%"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-5">
        <h3 class="text-sm font-semibold mb-4 flex items-center gap-2">
            <i data-lucide="users" class="w-4 h-4 text-primary-600"></i>
            Expenses by Money Source
        </h3>
        <?php if (empty($paidByBreakdown)): ?>
        <p class="text-sm text-slate-400">No data</p>
        <?php else: ?>
        <div class="space-y-3">
            <?php
            $totalPaidBy = array_sum($paidByBreakdown);
            $colors = ['Company' => 'bg-green-500', 'Kaana' => 'bg-blue-500', 'Partner' => 'bg-purple-500'];
            foreach ($paidByBreakdown as $person => $amount):
                $pct = $totalPaidBy > 0 ? ($amount / $totalPaidBy) * 100 : 0;
            ?>
            <div>
                <div class="flex justify-between text-sm mb-1">
                    <span><?= sanitize(getPaidByLabel($person)) ?></span>
                    <span class="font-medium"><?= formatCurrency($amount) ?></span>
                </div>
                <div class="w-full bg-slate-100 dark:bg-slate-700 rounded-full h-2">
                    <div class="<?= $colors[$person] ?? 'bg-primary-600' ?> h-2 rounded-full" style="width: <?= $pct ?>%"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Monthly transaction list -->
<div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700">
    <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-700">
        <h3 class="text-sm font-semibold">All Transactions — <?= date('F Y', strtotime($selectedMonth . '-01')) ?></h3>
    </div>
    <?php if (empty($transactions)): ?>
    <div class="p-8 text-center text-slate-400 text-sm">No transactions for this month</div>
    <?php else: ?>
    <div class="md:hidden divide-y divide-slate-100 dark:divide-slate-700">
        <?php foreach ($transactions as $tx): ?>
        <div class="p-4">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="font-medium text-sm"><?= sanitize($tx['category']) ?></p>
                    <p class="text-xs text-slate-500 mt-0.5"><?= formatDate($tx['transaction_date']) ?> · <?= sanitize($tx['payment_method']) ?></p>
                </div>
                <p class="font-semibold text-sm whitespace-nowrap <?= $tx['type'] === 'income' ? 'text-green-600' : 'text-red-600' ?>">
                    <?= $tx['type'] === 'income' ? '+' : '-' ?><?= formatCurrency((float)$tx['amount']) ?>
                </p>
            </div>
            <div class="flex gap-2 mt-2 text-xs text-slate-500">
                <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-700"><?= ucfirst($tx['type']) ?></span>
                <span class="px-2 py-0.5 rounded text-xs <?= $tx['paid_by'] === 'Company' ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400' : 'bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400' ?>"><?= sanitize(getPaidByLabel($tx['paid_by'])) ?></span>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="hidden md:block overflow-x-auto scrollbar-thin">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-slate-500 border-b border-slate-200 dark:border-slate-700">
                    <th class="px-5 py-3 font-medium">Date</th>
                    <th class="px-5 py-3 font-medium">Type</th>
                    <th class="px-5 py-3 font-medium">Category</th>
                    <th class="px-5 py-3 font-medium">Method</th>
                    <th class="px-5 py-3 font-medium">Money Source</th>
                    <th class="px-5 py-3 font-medium text-right">Amount</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                <?php foreach ($transactions as $tx): ?>
                <tr>
                    <td class="px-5 py-3"><?= formatDate($tx['transaction_date']) ?></td>
                    <td class="px-5 py-3">
                        <span class="text-xs font-medium <?= $tx['type'] === 'income' ? 'text-green-600' : 'text-red-600' ?>">
                            <?= ucfirst($tx['type']) ?>
                        </span>
                    </td>
                    <td class="px-5 py-3"><?= sanitize($tx['category']) ?></td>
                    <td class="px-5 py-3 text-slate-500"><?= sanitize($tx['payment_method']) ?></td>
                    <td class="px-5 py-3 text-slate-500"><?= sanitize(getPaidByLabel($tx['paid_by'])) ?></td>
                    <td class="px-5 py-3 text-right font-medium <?= $tx['type'] === 'income' ? 'text-green-600' : 'text-red-600' ?>">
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

if (monthlyData.length > 0) {
    new Chart(document.getElementById('trendChart'), {
        type: 'line',
        data: {
            labels: monthlyData.map(d => d.month_label),
            datasets: [
                {
                    label: 'Income',
                    data: monthlyData.map(d => parseFloat(d.income)),
                    borderColor: 'rgb(34, 197, 94)',
                    backgroundColor: 'rgba(34, 197, 94, 0.1)',
                    fill: true,
                    tension: 0.3,
                },
                {
                    label: 'Expense',
                    data: monthlyData.map(d => parseFloat(d.expense)),
                    borderColor: 'rgb(239, 68, 68)',
                    backgroundColor: 'rgba(239, 68, 68, 0.1)',
                    fill: true,
                    tension: 0.3,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } },
            scales: {
                y: { grid: { color: gridColor }, ticks: { callback: v => '₹' + v.toLocaleString('en-IN') } },
                x: { grid: { display: false } }
            }
        }
    });
}

if (categoryData.length > 0) {
    const colors = ['#3b82f6','#ef4444','#f59e0b','#10b981','#8b5cf6','#ec4899','#06b6d4','#84cc16'];
    new Chart(document.getElementById('pieChart'), {
        type: 'pie',
        data: {
            labels: categoryData.map(d => d.category),
            datasets: [{
                data: categoryData.map(d => parseFloat(d.total)),
                backgroundColor: colors.slice(0, categoryData.length),
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: isMobile ? 'bottom' : 'right', labels: { font: { size: 11 } } } }
        }
    });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
