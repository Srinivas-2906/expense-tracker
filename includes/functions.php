<?php

require_once __DIR__ . '/../config/database.php';

const CATEGORIES = [
    'Client Payment',
    'Intern Payment',
    'Software',
    'Marketing',
    'Travel',
    'Equipment',
    'Office',
    'Miscellaneous',
];

const INCOME_CATEGORIES = ['Client Payment'];

const PAYMENT_METHODS = ['UPI', 'Cash', 'Bank Transfer', 'Card'];

const PAID_BY_OPTIONS = ['Company', 'Kaana', 'Partner'];

const PAID_BY_LABELS = [
    'Company' => 'Company account',
    'Kaana' => 'Kaana (personal)',
    'Partner' => 'Partner (personal)',
];

const PERSONAL_FUND_SOURCES = ['Kaana', 'Partner'];

function formatCurrency(float $amount): string
{
    return '₹' . number_format($amount, 2);
}

function formatDate(string $date): string
{
    return date('M d, Y', strtotime($date));
}

function sanitize(string $value): string
{
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function getRunningBalance(): float
{
    $db = getDB();
    $stmt = $db->query("
        SELECT
            COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) -
            COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS balance
        FROM transactions
    ");
    return (float) $stmt->fetchColumn();
}

function getSummaryStats(?string $month = null): array
{
    $db = getDB();
    $where = '';
    $params = [];

    if ($month) {
        $where = 'WHERE DATE_FORMAT(transaction_date, "%Y-%m") = ?';
        $params[] = $month;
    }

    $stmt = $db->prepare("
        SELECT
            COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS total_income,
            COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS total_expense,
            COUNT(*) AS total_transactions
        FROM transactions
        $where
    ");
    $stmt->execute($params);
    $row = $stmt->fetch();

    return [
        'total_income' => (float) $row['total_income'],
        'total_expense' => (float) $row['total_expense'],
        'net' => (float) $row['total_income'] - (float) $row['total_expense'],
        'total_transactions' => (int) $row['total_transactions'],
    ];
}

function getTransactions(array $filters = []): array
{
    $db = getDB();
    $where = [];
    $params = [];

    if (!empty($filters['search'])) {
        $where[] = '(t.description LIKE ? OR t.category LIKE ? OR u.name LIKE ?)';
        $search = '%' . $filters['search'] . '%';
        $params[] = $search;
        $params[] = $search;
        $params[] = $search;
    }

    if (!empty($filters['type']) && in_array($filters['type'], ['income', 'expense'])) {
        $where[] = 't.type = ?';
        $params[] = $filters['type'];
    }

    if (!empty($filters['category'])) {
        $where[] = 't.category = ?';
        $params[] = $filters['category'];
    }

    if (!empty($filters['payment_method'])) {
        $where[] = 't.payment_method = ?';
        $params[] = $filters['payment_method'];
    }

    if (!empty($filters['paid_by'])) {
        $where[] = 't.paid_by = ?';
        $params[] = $filters['paid_by'];
    }

    if (!empty($filters['month'])) {
        $where[] = 'DATE_FORMAT(t.transaction_date, "%Y-%m") = ?';
        $params[] = $filters['month'];
    }

    if (!empty($filters['date_from'])) {
        $where[] = 't.transaction_date >= ?';
        $params[] = $filters['date_from'];
    }

    if (!empty($filters['date_to'])) {
        $where[] = 't.transaction_date <= ?';
        $params[] = $filters['date_to'];
    }

    $whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $stmt = $db->prepare("
        SELECT t.*, u.name AS created_by_name
        FROM transactions t
        JOIN users u ON t.created_by = u.id
        $whereClause
        ORDER BY t.transaction_date DESC, t.created_at DESC
    ");
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getTransactionById(int $id): ?array
{
    $db = getDB();
    $stmt = $db->prepare("
        SELECT t.*, u.name AS created_by_name
        FROM transactions t
        JOIN users u ON t.created_by = u.id
        WHERE t.id = ?
    ");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function createTransaction(array $data, int $userId): bool
{
    $db = getDB();
    $stmt = $db->prepare("
        INSERT INTO transactions (type, amount, category, description, transaction_date, payment_method, paid_by, created_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    return $stmt->execute([
        $data['type'],
        $data['amount'],
        $data['category'],
        $data['description'],
        $data['transaction_date'],
        $data['payment_method'],
        $data['paid_by'],
        $userId,
    ]);
}

function updateTransaction(int $id, array $data): bool
{
    $db = getDB();
    $stmt = $db->prepare("
        UPDATE transactions
        SET type = ?, amount = ?, category = ?, description = ?,
            transaction_date = ?, payment_method = ?, paid_by = ?
        WHERE id = ?
    ");
    return $stmt->execute([
        $data['type'],
        $data['amount'],
        $data['category'],
        $data['description'],
        $data['transaction_date'],
        $data['payment_method'],
        $data['paid_by'],
        $id,
    ]);
}

function deleteTransaction(int $id): bool
{
    $db = getDB();
    $stmt = $db->prepare('DELETE FROM transactions WHERE id = ?');
    return $stmt->execute([$id]);
}

function getMonthlyReport(int $months = 6): array
{
    $db = getDB();
    $stmt = $db->prepare("
        SELECT
            DATE_FORMAT(transaction_date, '%Y-%m') AS month,
            DATE_FORMAT(transaction_date, '%b %Y') AS month_label,
            COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS income,
            COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS expense
        FROM transactions
        WHERE transaction_date >= DATE_SUB(CURDATE(), INTERVAL ? MONTH)
        GROUP BY month, month_label
        ORDER BY month ASC
    ");
    $stmt->execute([$months]);
    return $stmt->fetchAll();
}

function getExpenseByCategory(?string $month = null): array
{
    $db = getDB();
    $where = "WHERE type = 'expense'";
    $params = [];

    if ($month) {
        $where .= ' AND DATE_FORMAT(transaction_date, "%Y-%m") = ?';
        $params[] = $month;
    }

    $stmt = $db->prepare("
        SELECT category, SUM(amount) AS total
        FROM transactions
        $where
        GROUP BY category
        ORDER BY total DESC
    ");
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getRecentTransactions(int $limit = 5): array
{
    $db = getDB();
    $stmt = $db->prepare("
        SELECT t.*, u.name AS created_by_name
        FROM transactions t
        JOIN users u ON t.created_by = u.id
        ORDER BY t.transaction_date DESC, t.created_at DESC
        LIMIT ?
    ");
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function validateTransactionData(array $data): array
{
    $errors = [];

    if (!in_array($data['type'] ?? '', ['income', 'expense'])) {
        $errors[] = 'Invalid transaction type.';
    }

    if (empty($data['amount']) || !is_numeric($data['amount']) || (float) $data['amount'] <= 0) {
        $errors[] = 'Amount must be a positive number.';
    }

    if (empty($data['category']) || !in_array($data['category'], CATEGORIES)) {
        $errors[] = 'Invalid category.';
    }

    if (empty($data['transaction_date'])) {
        $errors[] = 'Transaction date is required.';
    }

    if (empty($data['payment_method']) || !in_array($data['payment_method'], PAYMENT_METHODS)) {
        $errors[] = 'Invalid payment method.';
    }

    if (empty($data['paid_by']) || !in_array($data['paid_by'], PAID_BY_OPTIONS)) {
        $errors[] = 'Invalid money source.';
    }

    return $errors;
}

function getCategoryType(string $category): string
{
    return in_array($category, INCOME_CATEGORIES) ? 'income' : 'expense';
}

function getPaidByLabel(string $source): string
{
    return PAID_BY_LABELS[$source] ?? $source;
}

function isPersonalFundSource(string $source): bool
{
    return in_array($source, PERSONAL_FUND_SOURCES, true);
}

function getFundSourceStats(?string $month = null): array
{
    $db = getDB();
    $where = "WHERE type = 'expense'";
    $params = [];

    if ($month) {
        $where .= ' AND DATE_FORMAT(transaction_date, "%Y-%m") = ?';
        $params[] = $month;
    }

    $stmt = $db->prepare("
        SELECT
            paid_by,
            COALESCE(SUM(amount), 0) AS total
        FROM transactions
        $where
        GROUP BY paid_by
    ");
    $stmt->execute($params);

    $breakdown = [];
    foreach ($stmt->fetchAll() as $row) {
        $breakdown[$row['paid_by']] = (float) $row['total'];
    }

    $company = $breakdown['Company'] ?? 0.0;
    $kaana = $breakdown['Kaana'] ?? 0.0;
    $partner = $breakdown['Partner'] ?? 0.0;
    $personal = $kaana + $partner;

    return [
        'company' => $company,
        'kaana' => $kaana,
        'partner' => $partner,
        'personal' => $personal,
        'breakdown' => $breakdown,
    ];
}
