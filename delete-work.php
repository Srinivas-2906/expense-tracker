<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('work.php');
}

$id = (int) ($_POST['id'] ?? 0);
if ($id && deleteWorkItem($id)) {
    setFlash('success', 'Work item deleted.');
} else {
    setFlash('error', 'Could not delete work item.');
}

redirect('work.php');
