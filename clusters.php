<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$currentPage = 'clusters';
$pageTitle = 'Clusters';
$user = getCurrentUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'create';

    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        if ($name === '') {
            setFlash('error', 'Cluster name is required.');
        } elseif (createCluster([
            'name' => $name,
            'description' => trim($_POST['description'] ?? ''),
            'color' => $_POST['color'] ?? CLUSTER_COLORS[0],
        ], (int) $user['id'])) {
            setFlash('success', 'Cluster created.');
        } else {
            setFlash('error', 'Could not create cluster.');
        }
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id && deleteCluster($id)) {
            setFlash('success', 'Cluster deleted.');
        } else {
            setFlash('error', 'Could not delete cluster.');
        }
    }

    redirect('clusters.php');
}

$clusters = getClusters();
require_once __DIR__ . '/includes/header.php';
?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
    <div class="lg:col-span-2 space-y-3">
        <?php if (!$clusters): ?>
        <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-8 text-center text-slate-400">
            <i data-lucide="layers" class="w-10 h-10 mx-auto mb-2 opacity-50"></i>
            <p class="text-sm">Group work into clusters — products, clients, initiatives.</p>
        </div>
        <?php else: ?>
        <?php foreach ($clusters as $cluster): ?>
        <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-4 sm:p-5">
            <div class="flex items-start gap-3">
                <span class="w-4 h-4 rounded-full mt-1 shrink-0" style="background: <?= sanitize($cluster['color']) ?>"></span>
                <div class="flex-1 min-w-0">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <a href="cluster.php?id=<?= (int) $cluster['id'] ?>" class="text-lg font-semibold hover:text-primary-600">
                                <?= sanitize($cluster['name']) ?>
                            </a>
                            <?php if ($cluster['description']): ?>
                            <p class="text-sm text-slate-500 mt-1"><?= sanitize($cluster['description']) ?></p>
                            <?php endif; ?>
                            <p class="text-xs text-slate-400 mt-2"><?= (int) $cluster['open_count'] ?> open · <?= (int) $cluster['item_count'] ?> total items</p>
                        </div>
                        <div class="flex gap-2 shrink-0">
                            <a href="cluster.php?id=<?= (int) $cluster['id'] ?>" class="px-3 py-1.5 text-xs font-medium rounded-lg border border-slate-300 dark:border-slate-600 hover:bg-slate-50 dark:hover:bg-slate-700">Open</a>
                            <form method="POST" onsubmit="return confirm('Delete this cluster? Work items will be unclustered.');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $cluster['id'] ?>">
                                <button type="submit" class="px-3 py-1.5 text-xs font-medium rounded-lg text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20">Delete</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-4 sm:p-5 h-fit">
        <h3 class="text-sm font-semibold mb-4">New cluster</h3>
        <form method="POST" class="space-y-4">
            <input type="hidden" name="action" value="create">
            <div>
                <label class="block text-sm font-medium mb-1.5">Name</label>
                <input type="text" name="name" required maxlength="100" class="w-full px-4 py-3 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 outline-none focus:ring-2 focus:ring-primary-500" placeholder="e.g. Product launch">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1.5">Description</label>
                <textarea name="description" rows="3" class="w-full px-4 py-3 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 outline-none resize-none" placeholder="What is this cluster about?"></textarea>
            </div>
            <div>
                <label class="block text-sm font-medium mb-2">Color</label>
                <div class="flex flex-wrap gap-2">
                    <?php foreach (CLUSTER_COLORS as $i => $color): ?>
                    <label class="cursor-pointer">
                        <input type="radio" name="color" value="<?= $color ?>" class="sr-only peer" <?= $i === 0 ? 'checked' : '' ?>>
                        <span class="block w-8 h-8 rounded-full border-2 border-transparent peer-checked:border-slate-900 dark:peer-checked:border-white" style="background: <?= $color ?>"></span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <button type="submit" class="w-full py-3 bg-primary-600 hover:bg-primary-700 text-white text-sm font-medium rounded-lg">Create cluster</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
