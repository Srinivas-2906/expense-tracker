<?php
/**
 * JSON API endpoint for chart data (optional, for AJAX refresh)
 */
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

header('Content-Type: application/json');

$type = $_GET['type'] ?? 'monthly';
$month = $_GET['month'] ?? date('Y-m');

switch ($type) {
    case 'monthly':
        echo json_encode(getMonthlyReport((int)($_GET['months'] ?? 6)));
        break;

    case 'category':
        echo json_encode(getExpenseByCategory($month ?: null));
        break;

    case 'summary':
        echo json_encode([
            'balance' => getRunningBalance(),
            'current_month' => getSummaryStats(date('Y-m')),
            'all_time' => getSummaryStats(),
        ]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid chart type']);
}
