<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$query = $_SERVER['QUERY_STRING'] ?? '';
$target = 'plan.php' . ($query ? '?' . $query : '');
redirect($target);
