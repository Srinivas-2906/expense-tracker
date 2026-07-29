<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$currentPage = 'whiteboards';
$pageTitle = 'Whiteboards';
$user = getCurrentUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    if ($title === '') {
        setFlash('error', 'Board title is required.');
    } else {
        $id = createWhiteboard([
            'title' => $title,
            'description' => trim($_POST['description'] ?? ''),
        ], (int) $user['id']);
        if ($id) {
            setFlash('success', 'Whiteboard created.');
            redirect('whiteboard.php?id=' . $id);
        }
        setFlash('error', 'Could not create whiteboard.');
    }
    redirect('whiteboards.php');
}

$boards = getWhiteboards();
require_once __DIR__ . '/includes/header.php';
?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
    <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-3">
        <?php if (!$boards): ?>
        <div class="sm:col-span-2 bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-8 text-center text-slate-400">
            <i data-lucide="presentation" class="w-10 h-10 mx-auto mb-2 opacity-50"></i>
            <p class="text-sm">Brainstorm ideas on sticky-note whiteboards.</p>
        </div>
        <?php else: ?>
        <?php foreach ($boards as $board): ?>
        <a href="whiteboard.php?id=<?= (int) $board['id'] ?>" class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-5 hover:border-primary-300 dark:hover:border-primary-700 transition-colors">
            <div class="flex items-start justify-between gap-2 mb-3">
                <h3 class="font-semibold"><?= sanitize($board['title']) ?></h3>
                <i data-lucide="arrow-up-right" class="w-4 h-4 text-slate-400"></i>
            </div>
            <?php if ($board['description']): ?>
            <p class="text-sm text-slate-500 line-clamp-2 mb-3"><?= sanitize($board['description']) ?></p>
            <?php endif; ?>
            <p class="text-xs text-slate-400"><?= (int) $board['note_count'] ?> notes · Updated <?= date('M j', strtotime($board['updated_at'])) ?></p>
        </a>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-4 sm:p-5 h-fit">
        <h3 class="text-sm font-semibold mb-4">New whiteboard</h3>
        <form method="POST" class="space-y-4">
            <div>
                <label class="block text-sm font-medium mb-1.5">Title</label>
                <input type="text" name="title" required maxlength="150" class="w-full px-4 py-3 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 outline-none" placeholder="Sprint ideas, product brainstorm...">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1.5">Description</label>
                <textarea name="description" rows="3" class="w-full px-4 py-3 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 outline-none resize-none" placeholder="Optional context"></textarea>
            </div>
            <button type="submit" class="w-full py-3 bg-primary-600 hover:bg-primary-700 text-white text-sm font-medium rounded-lg">Create board</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
