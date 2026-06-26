<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$currentPage = 'transactions';
$pageTitle = 'Edit Transaction';
$errors = [];

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$transaction = getTransactionById($id);

if (!$transaction) {
    setFlash('error', 'Transaction not found.');
    redirect('transactions.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'type' => $_POST['type'] ?? '',
        'amount' => $_POST['amount'] ?? '',
        'category' => $_POST['category'] ?? '',
        'description' => trim($_POST['description'] ?? ''),
        'transaction_date' => $_POST['transaction_date'] ?? '',
        'payment_method' => $_POST['payment_method'] ?? '',
        'paid_by' => $_POST['paid_by'] ?? '',
    ];

    $errors = validateTransactionData($data);

    if (empty($errors)) {
        if (updateTransaction($id, $data)) {
            setFlash('success', 'Transaction updated successfully.');
            redirect('transactions.php');
        } else {
            $errors[] = 'Failed to update transaction. Please try again.';
        }
    }

    $transaction = array_merge($transaction, $data);
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-2xl mx-auto">
    <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-5 sm:p-8">
        <div class="mb-6 flex items-center gap-2 text-xs text-slate-500">
            <i data-lucide="user" class="w-3 h-3"></i>
            Added by <?= sanitize($transaction['created_by_name']) ?> on <?= formatDate($transaction['created_at']) ?>
        </div>

        <?php if (!empty($errors)): ?>
        <div class="mb-6 px-4 py-3 rounded-lg bg-red-50 dark:bg-red-900/20 text-red-700 dark:text-red-400 text-sm border border-red-200 dark:border-red-800">
            <ul class="list-disc list-inside space-y-1">
                <?php foreach ($errors as $error): ?>
                <li><?= sanitize($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <?php
        $formAction = 'edit-transaction.php?id=' . $id;
        $submitLabel = 'Save Changes';
        require __DIR__ . '/includes/transaction-form.php';
        ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
