<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$currentPage = 'transactions';
$pageTitle = 'Transactions';

$filters = [
    'search' => trim($_GET['search'] ?? ''),
    'type' => $_GET['type'] ?? '',
    'category' => $_GET['category'] ?? '',
    'payment_method' => $_GET['payment_method'] ?? '',
    'paid_by' => $_GET['paid_by'] ?? '',
    'month' => $_GET['month'] ?? '',
    'date_from' => $_GET['date_from'] ?? '',
    'date_to' => $_GET['date_to'] ?? '',
];

$transactions = getTransactions($filters);
$hasFilters = array_filter($filters);

require_once __DIR__ . '/includes/header.php';
?>

<!-- Filters -->
<div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-4 sm:p-5 mb-4">
    <form method="GET" class="space-y-4">
        <div class="flex gap-3">
            <div class="flex-1 relative">
                <i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400"></i>
                <input type="text" name="search" value="<?= sanitize($filters['search']) ?>"
                       placeholder="Search transactions..."
                       class="w-full pl-10 pr-4 py-3 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 focus:ring-2 focus:ring-primary-500 outline-none text-sm">
            </div>
            <button type="button" onclick="document.getElementById('filter-panel').classList.toggle('hidden')"
                    class="lg:hidden shrink-0 px-3 py-3 rounded-lg border border-slate-300 dark:border-slate-600 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors"
                    aria-label="Toggle filters">
                <i data-lucide="sliders-horizontal" class="w-5 h-5"></i>
            </button>
            <button type="submit" class="shrink-0 px-5 py-3 bg-primary-600 hover:bg-primary-700 text-white text-sm font-medium rounded-lg transition-colors flex items-center justify-center gap-2">
                <i data-lucide="search" class="w-4 h-4"></i>
                <span class="hidden sm:inline">Search</span>
            </button>
        </div>

        <div id="filter-panel" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 <?= $hasFilters ? 'grid' : 'hidden lg:grid' ?>">
            <select name="type" class="px-3 py-3 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-sm outline-none">
                <option value="">All Types</option>
                <option value="income" <?= $filters['type'] === 'income' ? 'selected' : '' ?>>Income</option>
                <option value="expense" <?= $filters['type'] === 'expense' ? 'selected' : '' ?>>Expense</option>
            </select>

            <select name="category" class="px-3 py-3 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-sm outline-none">
                <option value="">All Categories</option>
                <?php foreach (CATEGORIES as $cat): ?>
                <option value="<?= $cat ?>" <?= $filters['category'] === $cat ? 'selected' : '' ?>><?= $cat ?></option>
                <?php endforeach; ?>
            </select>

            <select name="payment_method" class="px-3 py-3 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-sm outline-none">
                <option value="">All Methods</option>
                <?php foreach (PAYMENT_METHODS as $method): ?>
                <option value="<?= $method ?>" <?= $filters['payment_method'] === $method ? 'selected' : '' ?>><?= $method ?></option>
                <?php endforeach; ?>
            </select>

            <select name="paid_by" class="px-3 py-3 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-sm outline-none">
                <option value="">All money sources</option>
                <?php foreach (PAID_BY_OPTIONS as $option): ?>
                <option value="<?= $option ?>" <?= $filters['paid_by'] === $option ? 'selected' : '' ?>><?= getPaidByLabel($option) ?></option>
                <?php endforeach; ?>
            </select>

            <input type="month" name="month" value="<?= sanitize($filters['month']) ?>"
                   class="px-3 py-3 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-sm outline-none">

            <?php if ($hasFilters): ?>
            <a href="transactions.php" class="px-3 py-3 text-center text-sm text-red-600 dark:text-red-400 border border-red-200 dark:border-red-800 rounded-lg hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors flex items-center justify-center gap-1">
                <i data-lucide="x" class="w-3 h-3"></i>
                Clear
            </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Results -->
<div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700">
    <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between">
        <p class="text-sm text-slate-500"><?= count($transactions) ?> transaction<?= count($transactions) !== 1 ? 's' : '' ?> found</p>
    </div>

    <?php if (empty($transactions)): ?>
    <div class="p-12 text-center text-slate-400">
        <i data-lucide="search-x" class="w-10 h-10 mx-auto mb-2 opacity-50"></i>
        <p class="text-sm">No transactions match your filters</p>
    </div>
    <?php else: ?>

    <!-- Desktop table -->
    <div class="hidden md:block overflow-x-auto scrollbar-thin">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-700">
                    <th class="px-5 py-3 font-medium">Date</th>
                    <th class="px-5 py-3 font-medium">Type</th>
                    <th class="px-5 py-3 font-medium">Description</th>
                    <th class="px-5 py-3 font-medium">Category</th>
                    <th class="px-5 py-3 font-medium">Method</th>
                    <th class="px-5 py-3 font-medium">Money Source</th>
                    <th class="px-5 py-3 font-medium">Added By</th>
                    <th class="px-5 py-3 font-medium text-right">Amount</th>
                    <th class="px-5 py-3 font-medium text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                <?php foreach ($transactions as $tx): ?>
                <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/30 transition-colors">
                    <td class="px-5 py-3 whitespace-nowrap"><?= formatDate($tx['transaction_date']) ?></td>
                    <td class="px-5 py-3">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium
                            <?= $tx['type'] === 'income'
                                ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400'
                                : 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400' ?>">
                            <?= ucfirst($tx['type']) ?>
                        </span>
                    </td>
                    <td class="px-5 py-3 max-w-[200px] truncate"><?= sanitize($tx['description'] ?: '—') ?></td>
                    <td class="px-5 py-3"><?= sanitize($tx['category']) ?></td>
                    <td class="px-5 py-3 text-slate-500"><?= sanitize($tx['payment_method']) ?></td>
                    <td class="px-5 py-3 text-slate-500"><?= sanitize(getPaidByLabel($tx['paid_by'])) ?></td>
                    <td class="px-5 py-3 text-slate-500"><?= sanitize($tx['created_by_name']) ?></td>
                    <td class="px-5 py-3 text-right font-semibold whitespace-nowrap <?= $tx['type'] === 'income' ? 'text-green-600' : 'text-red-600' ?>">
                        <?= $tx['type'] === 'income' ? '+' : '-' ?><?= formatCurrency((float)$tx['amount']) ?>
                    </td>
                    <td class="px-5 py-3 text-right">
                        <div class="flex items-center justify-end gap-1">
                            <a href="edit-transaction.php?id=<?= $tx['id'] ?>" class="p-1.5 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-500 hover:text-primary-600 transition-colors" title="Edit">
                                <i data-lucide="pencil" class="w-4 h-4"></i>
                            </a>
                            <a href="delete-transaction.php?id=<?= $tx['id'] ?>" onclick="return confirm('Delete this transaction?')" class="p-1.5 rounded-lg hover:bg-red-50 dark:hover:bg-red-900/20 text-slate-500 hover:text-red-600 transition-colors" title="Delete">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Mobile cards -->
    <div class="md:hidden divide-y divide-slate-100 dark:divide-slate-700">
        <?php foreach ($transactions as $tx): ?>
        <div class="p-4 active:bg-slate-50 dark:active:bg-slate-700/20 transition-colors">
            <div class="flex items-start justify-between mb-2">
                <div>
                    <p class="font-medium text-sm"><?= sanitize($tx['description'] ?: $tx['category']) ?></p>
                    <p class="text-xs text-slate-500 mt-0.5"><?= formatDate($tx['transaction_date']) ?> · <?= sanitize($tx['category']) ?></p>
                </div>
                <p class="font-semibold text-sm whitespace-nowrap <?= $tx['type'] === 'income' ? 'text-green-600' : 'text-red-600' ?>">
                    <?= $tx['type'] === 'income' ? '+' : '-' ?><?= formatCurrency((float)$tx['amount']) ?>
                </p>
            </div>
            <div class="flex flex-wrap gap-2 text-xs text-slate-500 mb-3">
                <span class="px-2 py-0.5 bg-slate-100 dark:bg-slate-700 rounded"><?= sanitize($tx['payment_method']) ?></span>
                <span class="px-2 py-0.5 rounded text-xs <?= $tx['paid_by'] === 'Company' ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400' : 'bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400' ?>"><?= sanitize(getPaidByLabel($tx['paid_by'])) ?></span>
                <span class="px-2 py-0.5 bg-slate-100 dark:bg-slate-700 rounded">by <?= sanitize($tx['created_by_name']) ?></span>
            </div>
            <div class="flex gap-2">
                <a href="edit-transaction.php?id=<?= $tx['id'] ?>" class="flex-1 text-center py-3 text-sm font-medium border border-slate-200 dark:border-slate-600 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-700 active:scale-[0.98] transition-transform">Edit</a>
                <a href="delete-transaction.php?id=<?= $tx['id'] ?>" onclick="return confirm('Delete this transaction?')" class="flex-1 text-center py-3 text-sm font-medium text-red-600 border border-red-200 dark:border-red-800 rounded-lg hover:bg-red-50 dark:hover:bg-red-900/20 active:scale-[0.98] transition-transform">Delete</a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
