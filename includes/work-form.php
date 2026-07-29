<?php
/**
 * Reusable work item form partial
 * Expects: $item (optional), $formAction, $submitLabel, $clusters, $defaults (optional)
 */
$isEdit = !empty($item);
$row = $item ?? [];
$defaults = $defaults ?? [];
?>
<form method="POST" action="<?= $formAction ?>" class="space-y-5">
    <div>
        <label for="title" class="block text-sm font-medium mb-1.5">Title</label>
        <input type="text" id="title" name="title" required maxlength="200"
               value="<?= sanitize($row['title'] ?? ($defaults['title'] ?? '')) ?>"
               class="w-full px-4 py-3 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 outline-none focus:ring-2 focus:ring-primary-500"
               placeholder="What needs to get done?">
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="item_type" class="block text-sm font-medium mb-1.5">Type</label>
            <select id="item_type" name="item_type" class="w-full px-4 py-3 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 outline-none">
                <?php foreach (WORK_ITEM_TYPES as $type): ?>
                <option value="<?= $type ?>" <?= ($row['item_type'] ?? ($defaults['item_type'] ?? 'task')) === $type ? 'selected' : '' ?>>
                    <?= WORK_ITEM_TYPE_LABELS[$type] ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="cluster_id" class="block text-sm font-medium mb-1.5">Cluster</label>
            <select id="cluster_id" name="cluster_id" class="w-full px-4 py-3 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 outline-none">
                <option value="">No cluster</option>
                <?php foreach ($clusters as $cluster): ?>
                <option value="<?= (int) $cluster['id'] ?>"
                    <?= (string) ($row['cluster_id'] ?? ($defaults['cluster_id'] ?? '')) === (string) $cluster['id'] ? 'selected' : '' ?>>
                    <?= sanitize($cluster['name']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <label for="status" class="block text-sm font-medium mb-1.5">Status</label>
            <select id="status" name="status" class="w-full px-4 py-3 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 outline-none">
                <?php foreach (WORK_STATUSES as $status): ?>
                <option value="<?= $status ?>" <?= ($row['status'] ?? 'backlog') === $status ? 'selected' : '' ?>>
                    <?= WORK_STATUS_LABELS[$status] ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="priority" class="block text-sm font-medium mb-1.5">Priority</label>
            <select id="priority" name="priority" class="w-full px-4 py-3 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 outline-none">
                <?php foreach (WORK_PRIORITIES as $priority): ?>
                <option value="<?= $priority ?>" <?= ($row['priority'] ?? 'medium') === $priority ? 'selected' : '' ?>>
                    <?= WORK_PRIORITY_LABELS[$priority] ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="start_date" class="block text-sm font-medium mb-1.5">Start date</label>
            <input type="date" id="start_date" name="start_date"
                   value="<?= sanitize($row['start_date'] ?? ($defaults['start_date'] ?? '')) ?>"
                   class="w-full px-4 py-3 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 outline-none">
        </div>
    </div>

    <div>
        <label for="due_date" class="block text-sm font-medium mb-1.5">Due date</label>
        <input type="date" id="due_date" name="due_date"
               value="<?= sanitize($row['due_date'] ?? ($defaults['due_date'] ?? '')) ?>"
               class="w-full px-4 py-3 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 outline-none">
    </div>

    <div>
        <label for="description" class="block text-sm font-medium mb-1.5">Description</label>
        <textarea id="description" name="description" rows="4"
                  class="w-full px-4 py-3 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 outline-none resize-none"
                  placeholder="Details, acceptance criteria, links..."><?= sanitize($row['description'] ?? '') ?></textarea>
    </div>

    <div class="flex flex-col-reverse sm:flex-row gap-3 pt-2">
        <a href="<?= $isEdit ? 'work-item.php?id=' . (int) $row['id'] : 'work.php' ?>"
           class="flex-1 sm:flex-none px-6 py-3 text-center border border-slate-300 dark:border-slate-600 rounded-lg text-sm font-medium hover:bg-slate-50 dark:hover:bg-slate-700">
            Cancel
        </a>
        <button type="submit" class="flex-1 sm:flex-none px-6 py-3 bg-primary-600 hover:bg-primary-700 text-white text-sm font-medium rounded-lg">
            <?= sanitize($submitLabel) ?>
        </button>
    </div>
</form>
