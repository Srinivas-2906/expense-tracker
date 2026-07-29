<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$currentPage = 'discussions';
$pageTitle = 'Discussions';
$user = getCurrentUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (addDiscussion('general', null, $_POST['content'] ?? '', (int) $user['id'])) {
        setFlash('success', 'Message posted.');
    } else {
        setFlash('error', 'Could not post message.');
    }
    redirect('discussions.php');
}

$discussions = getRecentDiscussions(100);
require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-3xl mx-auto space-y-4">
    <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-4 sm:p-5">
        <h3 class="text-sm font-semibold mb-3">Team discussion</h3>
        <form method="POST" class="space-y-3">
            <textarea name="content" rows="3" required class="w-full px-4 py-3 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 outline-none resize-none text-sm" placeholder="Share an update, decision, or question with the team..."></textarea>
            <button type="submit" class="px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white text-sm font-medium rounded-lg">Post to team feed</button>
        </form>
    </div>

    <?php if (!$discussions): ?>
    <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-8 text-center text-slate-400 text-sm">
        No discussions yet. Start a conversation above or comment on a cluster, work item, or whiteboard.
    </div>
    <?php else: ?>
    <?php foreach ($discussions as $msg): ?>
    <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-4 sm:p-5">
        <div class="flex items-center justify-between gap-2 mb-2">
            <div class="flex items-center gap-2">
                <span class="text-sm font-medium"><?= sanitize($msg['created_by_name']) ?></span>
                <span class="px-2 py-0.5 rounded-full text-[10px] bg-slate-100 dark:bg-slate-700"><?= discussionEntityLabel($msg) ?></span>
            </div>
            <time class="text-xs text-slate-400"><?= date('M j, Y g:i A', strtotime($msg['created_at'])) ?></time>
        </div>
        <p class="text-sm whitespace-pre-wrap"><?= sanitize($msg['content']) ?></p>
        <?php if ($link = discussionEntityLink($msg)): ?>
        <a href="<?= $link ?>" class="text-xs text-primary-600 mt-2 inline-block">View context →</a>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
