<?php
/**
 * Reusable transaction form partial
 * Expects: $transaction (optional, for edit), $formAction, $submitLabel
 */
$isEdit = !empty($transaction);
$tx = $transaction ?? [];
?>
<form method="POST" action="<?= $formAction ?>" class="space-y-6">
    <!-- Type toggle -->
    <div>
        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Transaction Type</label>
        <div class="grid grid-cols-2 gap-3">
            <label class="relative cursor-pointer">
                <input type="radio" name="type" value="income" class="peer sr-only"
                       <?= ($tx['type'] ?? 'expense') === 'income' ? 'checked' : '' ?>>
                <div class="flex items-center justify-center gap-2 px-4 py-3.5 min-h-[3rem] rounded-lg border-2 border-slate-200 dark:border-slate-600
                            peer-checked:border-green-500 peer-checked:bg-green-50 dark:peer-checked:bg-green-900/20
                            peer-checked:text-green-700 dark:peer-checked:text-green-400 transition-colors">
                    <i data-lucide="trending-up" class="w-4 h-4"></i>
                    <span class="font-medium text-sm">Income</span>
                </div>
            </label>
            <label class="relative cursor-pointer">
                <input type="radio" name="type" value="expense" class="peer sr-only"
                       <?= ($tx['type'] ?? 'expense') === 'expense' ? 'checked' : '' ?>>
                <div class="flex items-center justify-center gap-2 px-4 py-3.5 min-h-[3rem] rounded-lg border-2 border-slate-200 dark:border-slate-600
                            peer-checked:border-red-500 peer-checked:bg-red-50 dark:peer-checked:bg-red-900/20
                            peer-checked:text-red-700 dark:peer-checked:text-red-400 transition-colors">
                    <i data-lucide="trending-down" class="w-4 h-4"></i>
                    <span class="font-medium text-sm">Expense</span>
                </div>
            </label>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <!-- Amount -->
        <div>
            <label for="amount" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Amount (₹)</label>
            <input type="number" id="amount" name="amount" step="0.01" min="0.01" required
                   value="<?= sanitize($tx['amount'] ?? '') ?>"
                   class="w-full px-4 py-3 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 outline-none"
                   placeholder="0.00">
        </div>

        <!-- Date -->
        <div>
            <label for="transaction_date" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Date</label>
            <input type="date" id="transaction_date" name="transaction_date" required
                   value="<?= sanitize($tx['transaction_date'] ?? date('Y-m-d')) ?>"
                   class="w-full px-4 py-3 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 outline-none">
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <!-- Category -->
        <div>
            <label for="category" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Category</label>
            <select id="category" name="category" required
                    class="w-full px-4 py-3 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 outline-none">
                <option value="">Select category</option>
                <?php foreach (CATEGORIES as $cat): ?>
                <option value="<?= $cat ?>" <?= ($tx['category'] ?? '') === $cat ? 'selected' : '' ?>><?= $cat ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Payment Method -->
        <div>
            <label for="payment_method" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Payment Method</label>
            <select id="payment_method" name="payment_method" required
                    class="w-full px-4 py-3 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 outline-none">
                <?php foreach (PAYMENT_METHODS as $method): ?>
                <option value="<?= $method ?>" <?= ($tx['payment_method'] ?? 'UPI') === $method ? 'selected' : '' ?>><?= $method ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <!-- Paid From -->
    <div>
        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Paid From</label>
        <p class="text-xs text-slate-500 dark:text-slate-400 mb-3">Whose money was used? Personal spends can be tracked for reimbursement.</p>
        <div class="space-y-3">
            <label class="relative cursor-pointer block">
                <input type="radio" name="paid_by" value="Company" class="peer sr-only"
                       <?= ($tx['paid_by'] ?? 'Company') === 'Company' ? 'checked' : '' ?>>
                <div class="flex items-center gap-3 px-4 py-3.5 rounded-lg border-2 border-slate-200 dark:border-slate-600
                            peer-checked:border-green-500 peer-checked:bg-green-50 dark:peer-checked:bg-green-900/20 transition-colors">
                    <div class="w-9 h-9 rounded-lg bg-green-100 dark:bg-green-900/40 flex items-center justify-center shrink-0">
                        <i data-lucide="building-2" class="w-4 h-4 text-green-600 dark:text-green-400"></i>
                    </div>
                    <div class="text-left min-w-0">
                        <p class="text-sm font-medium peer-checked:text-green-700 dark:peer-checked:text-green-400">Company account</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Company bank, UPI, or card</p>
                    </div>
                </div>
            </label>
            <div class="grid grid-cols-2 gap-3">
                <?php foreach (PERSONAL_FUND_SOURCES as $option): ?>
                <label class="relative cursor-pointer">
                    <input type="radio" name="paid_by" value="<?= $option ?>" class="peer sr-only"
                           <?= ($tx['paid_by'] ?? '') === $option ? 'checked' : '' ?>>
                    <div class="h-full px-3 py-3.5 rounded-lg border-2 border-slate-200 dark:border-slate-600 text-center
                                peer-checked:border-amber-500 peer-checked:bg-amber-50 dark:peer-checked:bg-amber-900/20 transition-colors">
                        <p class="text-sm font-medium peer-checked:text-amber-700 dark:peer-checked:text-amber-400"><?= sanitize($option) ?></p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Personal money</p>
                    </div>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Description -->
    <div>
        <label for="description" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Description</label>
        <textarea id="description" name="description" rows="3"
                  class="w-full px-4 py-2.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 outline-none resize-none"
                  placeholder="What was this transaction for?"><?= sanitize($tx['description'] ?? '') ?></textarea>
    </div>

    <div class="flex flex-col-reverse sm:flex-row gap-3 pt-2 sticky bottom-20 lg:static lg:bottom-auto bg-white dark:bg-slate-800 -mx-5 px-5 py-4 sm:-mx-8 sm:px-8 lg:mx-0 lg:px-0 lg:py-0 border-t border-slate-200 dark:border-slate-700 lg:border-0">
        <a href="<?= $isEdit ? 'transactions.php' : 'index.php' ?>"
           class="flex-1 sm:flex-none px-6 py-3.5 text-center border border-slate-300 dark:border-slate-600 rounded-lg text-sm font-medium hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
            Cancel
        </a>
        <button type="submit"
                class="flex-1 sm:flex-none px-6 py-3.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-medium rounded-lg transition-colors flex items-center justify-center gap-2">
            <i data-lucide="<?= $isEdit ? 'save' : 'plus' ?>" class="w-4 h-4"></i>
            <?= $submitLabel ?>
        </button>
    </div>
</form>

<script>
    // Auto-set type based on category selection
    document.getElementById('category')?.addEventListener('change', function() {
        const incomeCategories = <?= json_encode(INCOME_CATEGORIES) ?>;
        const type = incomeCategories.includes(this.value) ? 'income' : 'expense';
        document.querySelector(`input[name="type"][value="${type}"]`)?.click();
    });
</script>
