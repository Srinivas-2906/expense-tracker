<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$id = (int) ($_GET['id'] ?? 0);
$cluster = getClusterById($id);
if (!$cluster) {
    setFlash('error', 'Cluster not found.');
    redirect('clusters.php');
}

$currentPage = 'cluster';
$pageTitle = $cluster['name'];
$user = getCurrentUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['discussion_action'] ?? '') === 'add') {
    if (addDiscussion('cluster', $id, $_POST['discussion_content'] ?? '', (int) $user['id'])) {
        setFlash('success', 'Message posted.');
    } else {
        setFlash('error', 'Could not post message.');
    }
    redirect('cluster.php?id=' . $id);
}

$items = getWorkItems(['cluster_id' => $id]);
$discussions = getDiscussions('cluster', $id);
$headerAction = '<a href="add-work.php?cluster_id=' . $id . '" class="inline-flex items-center gap-2 px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-medium rounded-lg"><i data-lucide="plus" class="w-4 h-4"></i>Add to cluster</a>';

require_once __DIR__ . '/includes/header.php';
?>

<div class="mb-6">
    <div class="flex items-center gap-3 mb-2">
        <span class="w-4 h-4 rounded-full" style="background: <?= sanitize($cluster['color']) ?>"></span>
        <h3 class="text-lg font-semibold"><?= sanitize($cluster['name']) ?></h3>
    </div>
    <?php if ($cluster['description']): ?>
    <p class="text-sm text-slate-500 max-w-2xl"><?= sanitize($cluster['description']) ?></p>
    <?php endif; ?>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
    <div class="xl:col-span-2 space-y-3">
        <div class="flex items-center justify-between">
            <h4 class="text-sm font-semibold">Work items (<?= count($items) ?>)</h4>
            <a href="work.php?cluster_id=<?= $id ?>" class="text-xs text-primary-600">Filter in work list</a>
        </div>
        <?php if (!$items): ?>
        <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-8 text-center text-slate-400 text-sm">
            No work in this cluster yet.
        </div>
        <?php else: ?>
        <?php foreach ($items as $item): ?>
        <a href="work-item.php?id=<?= (int) $item['id'] ?>" class="block bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-4 hover:border-primary-300 dark:hover:border-primary-700 transition-colors">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="font-medium truncate"><?= sanitize($item['title']) ?></p>
                    <p class="text-xs text-slate-500 mt-1"><?= WORK_ITEM_TYPE_LABELS[$item['item_type']] ?><?= $item['due_date'] ? ' · Due ' . formatDate($item['due_date']) : '' ?></p>
                </div>
                <div class="flex flex-col items-end gap-1 shrink-0">
                    <span class="px-2 py-0.5 rounded-full text-[10px] <?= workStatusBadgeClass($item['status']) ?>"><?= WORK_STATUS_LABELS[$item['status']] ?></span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] <?= workPriorityBadgeClass($item['priority']) ?>"><?= WORK_PRIORITY_LABELS[$item['priority']] ?></span>
                </div>
            </div>
        </a>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div>
        <?php require __DIR__ . '/includes/discussion-panel.php'; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
