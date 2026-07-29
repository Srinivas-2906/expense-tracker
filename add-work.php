<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$currentPage = 'work';
$pageTitle = 'Add Work';
$user = getCurrentUser();
$clusters = getClusters();
$defaults = [
    'cluster_id' => (int) ($_GET['cluster_id'] ?? 0) ?: null,
    'due_date' => $_GET['due_date'] ?? '',
    'start_date' => $_GET['start_date'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'title' => trim($_POST['title'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'item_type' => $_POST['item_type'] ?? 'task',
        'status' => $_POST['status'] ?? 'backlog',
        'priority' => $_POST['priority'] ?? 'medium',
        'cluster_id' => (int) ($_POST['cluster_id'] ?? 0) ?: null,
        'due_date' => $_POST['due_date'] ?? '',
        'start_date' => $_POST['start_date'] ?? '',
    ];

    $errors = validateWorkItemData($data);
    if ($errors) {
        setFlash('error', implode(' ', $errors));
    } elseif (createWorkItem($data, (int) $user['id'])) {
        setFlash('success', 'Work item created.');
        redirect('work.php');
    } else {
        setFlash('error', 'Could not create work item.');
    }
}

$formAction = 'add-work.php';
$submitLabel = 'Create work item';
require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-2xl bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-4 sm:p-6">
    <?php require __DIR__ . '/includes/work-form.php'; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
