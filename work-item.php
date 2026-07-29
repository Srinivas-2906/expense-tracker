<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$id = (int) ($_GET['id'] ?? 0);
$item = getWorkItemById($id);
if (!$item) {
    setFlash('error', 'Work item not found.');
    redirect('work.php');
}

$currentPage = 'work-item';
$pageTitle = $item['title'];
$user = getCurrentUser();
$clusters = getClusters();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['discussion_action'] ?? '') === 'add') {
        if (addDiscussion('work_item', $id, $_POST['discussion_content'] ?? '', (int) $user['id'])) {
            setFlash('success', 'Message posted.');
        } else {
            setFlash('error', 'Could not post message.');
        }
        redirect('work-item.php?id=' . $id);
    }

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
    } elseif (updateWorkItem($id, $data)) {
        setFlash('success', 'Work item updated.');
        redirect('work-item.php?id=' . $id);
    } else {
        setFlash('error', 'Could not update work item.');
    }
}

$discussions = getDiscussions('work_item', $id);
$headerAction = '<form method="POST" action="delete-work.php" onsubmit="return confirm(\'Delete this work item?\');" class="inline"><input type="hidden" name="id" value="' . $id . '"><button type="submit" class="inline-flex items-center gap-2 px-3 py-2 text-sm text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg">Delete</button></form>';

require_once __DIR__ . '/includes/header.php';
?>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
    <div class="xl:col-span-2 bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-4 sm:p-6">
        <div class="flex flex-wrap gap-2 mb-4">
            <span class="px-2 py-0.5 rounded-full text-xs <?= workStatusBadgeClass($item['status']) ?>"><?= WORK_STATUS_LABELS[$item['status']] ?></span>
            <span class="px-2 py-0.5 rounded-full text-xs <?= workPriorityBadgeClass($item['priority']) ?>"><?= WORK_PRIORITY_LABELS[$item['priority']] ?></span>
            <span class="px-2 py-0.5 rounded-full text-xs bg-slate-100 dark:bg-slate-700"><?= WORK_ITEM_TYPE_LABELS[$item['item_type']] ?></span>
            <?php if ($item['cluster_name']): ?>
            <a href="cluster.php?id=<?= (int) $item['cluster_id'] ?>" class="px-2 py-0.5 rounded-full text-xs text-white" style="background: <?= sanitize($item['cluster_color']) ?>">
                <?= sanitize($item['cluster_name']) ?>
            </a>
            <?php endif; ?>
        </div>
        <?php
        $formAction = 'work-item.php?id=' . $id;
        $submitLabel = 'Save changes';
        require __DIR__ . '/includes/work-form.php';
        ?>
    </div>
    <div>
        <?php require __DIR__ . '/includes/discussion-panel.php'; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
