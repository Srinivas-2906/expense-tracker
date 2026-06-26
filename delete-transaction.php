<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$id = (int) ($_GET['id'] ?? 0);

if ($id > 0) {
    $transaction = getTransactionById($id);
    if ($transaction && deleteTransaction($id)) {
        setFlash('success', 'Transaction deleted successfully.');
    } else {
        setFlash('error', 'Failed to delete transaction.');
    }
} else {
    setFlash('error', 'Invalid transaction ID.');
}

redirect('transactions.php');
