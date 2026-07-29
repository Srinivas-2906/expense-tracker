<?php
/**
 * Discussion thread partial
 * Expects: $entityType, $entityId (nullable), $discussions, $postAction (optional)
 */
$postAction = $postAction ?? $_SERVER['PHP_SELF'] . '?' . http_build_query(array_filter([
    'id' => $_GET['id'] ?? null,
]));
?>
<section class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-4 sm:p-5">
    <div class="flex items-center justify-between mb-4">
        <h3 class="text-sm font-semibold flex items-center gap-2">
            <i data-lucide="messages-square" class="w-4 h-4 text-primary-600"></i>
            Discussion
        </h3>
        <span class="text-xs text-slate-500"><?= count($discussions) ?> message<?= count($discussions) === 1 ? '' : 's' ?></span>
    </div>

    <form method="POST" action="<?= sanitize($postAction) ?>" class="mb-5">
        <input type="hidden" name="discussion_action" value="add">
        <textarea name="discussion_content" rows="3" required
                  class="w-full px-4 py-3 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 outline-none resize-none text-sm"
                  placeholder="Share an update, question, or idea..."></textarea>
        <button type="submit" class="mt-2 px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white text-sm font-medium rounded-lg">
            Post message
        </button>
    </form>

    <div class="space-y-3 max-h-96 overflow-y-auto scrollbar-thin">
        <?php if (!$discussions): ?>
        <p class="text-sm text-slate-500 text-center py-6">No messages yet. Start the conversation.</p>
        <?php else: ?>
        <?php foreach ($discussions as $msg): ?>
        <div class="rounded-lg border border-slate-200 dark:border-slate-700 p-3">
            <div class="flex items-center justify-between gap-2 mb-1">
                <p class="text-sm font-medium"><?= sanitize($msg['created_by_name']) ?></p>
                <time class="text-xs text-slate-400"><?= date('M j, g:i A', strtotime($msg['created_at'])) ?></time>
            </div>
            <p class="text-sm text-slate-700 dark:text-slate-300 whitespace-pre-wrap"><?= sanitize($msg['content']) ?></p>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>
