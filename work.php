<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$query = $_GET;
$query['tab'] = 'board';
redirect('plan.php?' . http_build_query(array_filter($query)));
