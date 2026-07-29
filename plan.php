<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();
ensurePlanSchema();

$currentPage = 'calendar';
$pageTitle = 'Plan';
$user = getCurrentUser();
$tab = $_GET['tab'] ?? 'month';
if (!in_array($tab, ['month', 'week', 'board'], true)) {
    $tab = 'month';
}

$clusterFilter = (int) ($_GET['cluster_id'] ?? 0) ?: null;
$typeFilter = $_GET['item_type'] ?? '';
$selectedDate = $_GET['date'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate)) {
    $selectedDate = date('Y-m-d');
}

$month = $_GET['month'] ?? substr($selectedDate, 0, 7);
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}

$weekStart = weekStartDate($_GET['week'] ?? $selectedDate);
$weekDays = weekDates($weekStart);
$weekEnd = end($weekDays);

$clusters = getClusters();
$ideaPool = getIdeaPool(8);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'quick_add') {
        $data = [
            'title' => trim($_POST['title'] ?? ''),
            'item_type' => $_POST['item_type'] ?? 'task',
            'status' => $_POST['status'] ?? 'todo',
            'priority' => $_POST['priority'] ?? 'medium',
            'cluster_id' => (int) ($_POST['cluster_id'] ?? 0) ?: null,
            'due_date' => $_POST['due_date'] ?? $selectedDate,
            'start_date' => $_POST['start_date'] ?? $_POST['due_date'] ?? $selectedDate,
            'description' => trim($_POST['description'] ?? ''),
        ];
        $errors = validateWorkItemData($data);
        if ($errors) {
            setFlash('error', implode(' ', $errors));
        } elseif (quickCreateWork($data, (int) $user['id'])) {
            setFlash('success', 'Added to plan.');
        } else {
            setFlash('error', 'Could not add item.');
        }
    }

    if ($action === 'promote_note') {
        $noteId = (int) ($_POST['note_id'] ?? 0);
        $workId = promoteNoteToWork($noteId, (int) $user['id'], [
            'item_type' => $_POST['item_type'] ?? 'task',
            'status' => 'todo',
            'due_date' => $_POST['due_date'] ?? $selectedDate,
            'cluster_id' => (int) ($_POST['cluster_id'] ?? 0) ?: null,
        ]);
        if ($workId) {
            setFlash('success', 'Idea turned into work.');
        } else {
            setFlash('error', 'Could not promote idea.');
        }
    }

    if ($action === 'schedule_note') {
        $noteId = (int) ($_POST['note_id'] ?? 0);
        scheduleWhiteboardNote($noteId, $_POST['due_date'] ?? $selectedDate);
        setFlash('success', 'Idea scheduled on calendar.');
    }

    redirect(planQuery(['tab' => $tab, 'date' => $selectedDate, 'month' => $month, 'week' => $weekStart]));
}

$year = (int) substr($month, 0, 4);
$mon = (int) substr($month, 5, 2);
$firstDay = mktime(0, 0, 0, $mon, 1, $year);
$daysInMonth = (int) date('t', $firstDay);
$startWeekday = (int) date('w', $firstDay);
$monthFrom = $month . '-01';
$monthTo = $month . '-' . str_pad((string) $daysInMonth, 2, '0', STR_PAD_LEFT);

$monthMap = buildCalendarMap($monthFrom, $monthTo, $clusterFilter, $typeFilter);
$weekMap = buildCalendarMap($weekStart, $weekEnd, $clusterFilter, $typeFilter);
$agenda = getDayAgenda($selectedDate, $clusterFilter);
$boardItems = getWorkItems(array_filter([
    'cluster_id' => $clusterFilter,
    'item_type' => $typeFilter,
    'exclude_done' => false,
]));

$filterQs = http_build_query(array_filter([
    'cluster_id' => $clusterFilter,
    'item_type' => $typeFilter,
]));

$extraHead = <<<'HTML'
<style>
    .cal-cell { min-height: 6.5rem; }
    .cal-chip { font-size: 10px; line-height: 1.2; padding: 2px 6px; border-radius: 4px; truncate; }
    .week-col { min-height: 18rem; }
    .board-col { min-height: 20rem; }
    .plan-tab-active { border-color: rgb(37 99 235); color: rgb(37 99 235); background: rgb(239 246 255); }
    .dark .plan-tab-active { background: rgb(30 58 138 / 0.25); color: rgb(147 197 253); }
</style>
HTML;

require_once __DIR__ . '/includes/header.php';
?>

<div class="flex flex-wrap items-center gap-2 mb-4">
    <?php foreach (['month' => 'Month', 'week' => 'Week', 'board' => 'Board'] as $key => $label): ?>
    <a href="<?= planQuery(['tab' => $key]) ?>"
       class="px-4 py-2 rounded-lg text-sm font-medium border transition-colors
              <?= $tab === $key ? 'plan-tab-active border-primary-500' : 'border-slate-300 dark:border-slate-600 hover:bg-slate-50 dark:hover:bg-slate-700' ?>">
        <?= $label ?>
    </a>
    <?php endforeach; ?>

    <form method="GET" class="flex flex-wrap gap-2 ml-auto">
        <input type="hidden" name="tab" value="<?= sanitize($tab) ?>">
        <input type="hidden" name="date" value="<?= sanitize($selectedDate) ?>">
        <input type="hidden" name="month" value="<?= sanitize($month) ?>">
        <input type="hidden" name="week" value="<?= sanitize($weekStart) ?>">
        <select name="cluster_id" onchange="this.form.submit()" class="px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-sm outline-none">
            <option value="">All clusters</option>
            <?php foreach ($clusters as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= $clusterFilter === (int) $c['id'] ? 'selected' : '' ?>><?= sanitize($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="item_type" onchange="this.form.submit()" class="px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-sm outline-none">
            <option value="">All types</option>
            <?php foreach (WORK_ITEM_TYPES as $t): ?>
            <option value="<?= $t ?>" <?= $typeFilter === $t ? 'selected' : '' ?>><?= WORK_ITEM_TYPE_LABELS[$t] ?></option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
    <div class="xl:col-span-2 space-y-4">

        <?php if ($tab === 'month'): ?>
        <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-4 sm:p-5">
            <div class="flex items-center justify-between mb-4">
                <?php $prev = date('Y-m', strtotime('-1 month', $firstDay)); $next = date('Y-m', strtotime('+1 month', $firstDay)); ?>
                <a href="<?= planQuery(['tab' => 'month', 'month' => $prev]) ?>" class="p-2 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-700"><i data-lucide="chevron-left" class="w-5 h-5"></i></a>
                <h3 class="text-lg font-semibold"><?= date('F Y', $firstDay) ?></h3>
                <a href="<?= planQuery(['tab' => 'month', 'month' => $next]) ?>" class="p-2 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-700"><i data-lucide="chevron-right" class="w-5 h-5"></i></a>
            </div>
            <div class="grid grid-cols-7 gap-1 text-center text-xs font-medium text-slate-500 mb-1">
                <?php foreach (['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $d): ?><div class="py-1"><?= $d ?></div><?php endforeach; ?>
            </div>
            <div class="grid grid-cols-7 gap-1">
                <?php for ($i = 0; $i < $startWeekday; $i++): ?><div class="cal-cell"></div><?php endfor; ?>
                <?php for ($day = 1; $day <= $daysInMonth; $day++):
                    $date = sprintf('%04d-%02d-%02d', $year, $mon, $day);
                    $entries = $monthMap[$date] ?? [];
                    $isToday = $date === date('Y-m-d');
                    $isSelected = $date === $selectedDate;
                ?>
                <a href="<?= planQuery(['tab' => 'month', 'month' => $month, 'date' => $date]) ?>"
                   class="cal-cell rounded-lg border p-1 flex flex-col gap-0.5 transition-colors overflow-hidden
                          <?= $isSelected ? 'border-primary-500 bg-primary-50/80 dark:bg-primary-900/20' : 'border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-700/30' ?>
                          <?= $isToday ? 'ring-2 ring-primary-400 ring-offset-1 dark:ring-offset-slate-900' : '' ?>">
                    <span class="text-xs font-semibold px-1"><?= $day ?></span>
                    <?php foreach (array_slice($entries, 0, 3) as $entry): ?>
                    <span class="cal-chip truncate text-slate-800 dark:text-slate-100" style="background: <?= sanitize($entry['color']) ?>88" title="<?= sanitize($entry['title']) ?>">
                        <?= sanitize(calendarEntryLabel($entry)) ?>
                    </span>
                    <?php endforeach; ?>
                    <?php if (count($entries) > 3): ?>
                    <span class="text-[10px] text-slate-400 px-1">+<?= count($entries) - 3 ?> more</span>
                    <?php endif; ?>
                </a>
                <?php endfor; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($tab === 'week'): ?>
        <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-4 sm:p-5">
            <div class="flex items-center justify-between mb-4">
                <?php
                $prevWeek = date('Y-m-d', strtotime('-7 days', strtotime($weekStart)));
                $nextWeek = date('Y-m-d', strtotime('+7 days', strtotime($weekStart)));
                ?>
                <a href="<?= planQuery(['tab' => 'week', 'week' => $prevWeek]) ?>" class="p-2 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-700"><i data-lucide="chevron-left" class="w-5 h-5"></i></a>
                <h3 class="text-lg font-semibold"><?= formatDate($weekStart) ?> – <?= formatDate($weekEnd) ?></h3>
                <a href="<?= planQuery(['tab' => 'week', 'week' => $nextWeek]) ?>" class="p-2 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-700"><i data-lucide="chevron-right" class="w-5 h-5"></i></a>
            </div>
            <div class="grid grid-cols-7 gap-2 overflow-x-auto">
                <?php foreach ($weekDays as $date):
                    $entries = $weekMap[$date] ?? [];
                    $isToday = $date === date('Y-m-d');
                    $isSelected = $date === $selectedDate;
                ?>
                <div class="week-col min-w-[8.5rem] rounded-lg border flex flex-col
                            <?= $isSelected ? 'border-primary-500 bg-primary-50/50 dark:bg-primary-900/10' : 'border-slate-200 dark:border-slate-700' ?>
                            <?= $isToday ? 'ring-1 ring-primary-400' : '' ?>">
                    <a href="<?= planQuery(['tab' => 'week', 'week' => $weekStart, 'date' => $date]) ?>" class="px-2 py-2 border-b border-slate-200 dark:border-slate-700 text-center">
                        <p class="text-[10px] uppercase text-slate-500"><?= date('D', strtotime($date)) ?></p>
                        <p class="text-sm font-semibold"><?= date('j', strtotime($date)) ?></p>
                    </a>
                    <div class="p-1.5 space-y-1 flex-1 overflow-y-auto scrollbar-thin">
                        <?php foreach ($entries as $entry): ?>
                        <a href="<?= sanitize($entry['link']) ?>" class="block cal-chip truncate text-slate-900 dark:text-slate-100 hover:opacity-90"
                           style="background: <?= sanitize($entry['color']) ?>cc" title="<?= sanitize($entry['title']) ?>">
                            <?= $entry['kind'] === 'idea' ? '💡 ' : '' ?><?= sanitize(calendarEntryLabel($entry)) ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($tab === 'board'): ?>
        <div class="overflow-x-auto pb-2">
            <div class="flex gap-3 min-w-max">
                <?php foreach (WORK_STATUSES as $status): ?>
                <div class="w-72 shrink-0 board-col bg-slate-100 dark:bg-slate-800/50 rounded-xl border border-slate-200 dark:border-slate-700 flex flex-col">
                    <div class="px-4 py-3 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between">
                        <h4 class="text-sm font-semibold"><?= WORK_STATUS_LABELS[$status] ?></h4>
                        <span class="text-xs text-slate-500"><?= count(array_filter($boardItems, fn($i) => $i['status'] === $status)) ?></span>
                    </div>
                    <div class="p-3 space-y-2 flex-1">
                        <?php foreach (array_filter($boardItems, fn($i) => $i['status'] === $status) as $item): ?>
                        <div class="bg-white dark:bg-slate-800 rounded-lg border border-slate-200 dark:border-slate-700 p-3">
                            <a href="work-item.php?id=<?= (int) $item['id'] ?>" class="text-sm font-medium hover:text-primary-600 line-clamp-2"><?= sanitize($item['title']) ?></a>
                            <p class="text-[11px] text-slate-500 mt-1 flex items-center gap-1">
                                <?php if ($item['cluster_color']): ?><span class="w-2 h-2 rounded-full" style="background:<?= sanitize($item['cluster_color']) ?>"></span><?php endif; ?>
                                <?= WORK_ITEM_TYPE_LABELS[$item['item_type']] ?>
                                <?php if ($item['due_date']): ?>· Due <?= formatDate($item['due_date']) ?><?php endif; ?>
                            </p>
                            <select class="status-select mt-2 w-full text-xs px-2 py-1.5 rounded border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700" data-id="<?= (int) $item['id'] ?>">
                                <?php foreach (WORK_STATUSES as $s): ?>
                                <option value="<?= $s ?>" <?= $item['status'] === $s ? 'selected' : '' ?>><?= WORK_STATUS_LABELS[$s] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($ideaPool && $tab !== 'board'): ?>
        <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-4 sm:p-5">
            <h4 class="text-sm font-semibold mb-3 flex items-center gap-2"><i data-lucide="lightbulb" class="w-4 h-4 text-amber-500"></i> Idea pool (from whiteboards)</h4>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <?php foreach ($ideaPool as $note): ?>
                <div class="rounded-lg border border-slate-200 dark:border-slate-700 p-3" style="border-left: 4px solid <?= sanitize($note['color']) ?>">
                    <p class="text-sm line-clamp-3"><?= sanitize($note['content']) ?></p>
                    <p class="text-[11px] text-slate-500 mt-1"><?= sanitize($note['board_title']) ?></p>
                    <div class="flex flex-wrap gap-2 mt-2">
                        <form method="POST" class="inline">
                            <input type="hidden" name="action" value="promote_note">
                            <input type="hidden" name="note_id" value="<?= (int) $note['id'] ?>">
                            <input type="hidden" name="due_date" value="<?= sanitize($selectedDate) ?>">
                            <button type="submit" class="text-xs px-2 py-1 rounded bg-primary-600 text-white">→ Make task</button>
                        </form>
                        <form method="POST" class="inline">
                            <input type="hidden" name="action" value="schedule_note">
                            <input type="hidden" name="note_id" value="<?= (int) $note['id'] ?>">
                            <input type="hidden" name="due_date" value="<?= sanitize($selectedDate) ?>">
                            <button type="submit" class="text-xs px-2 py-1 rounded border border-slate-300 dark:border-slate-600">Schedule this day</button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div class="space-y-4">
        <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-4 sm:p-5">
            <h4 class="text-sm font-semibold mb-1"><?= formatDate($selectedDate) ?></h4>
            <p class="text-xs text-slate-500 mb-4">Day agenda — tasks, stories, ideas combined</p>

            <?php
            $sections = [
                'board_ideas' => ['label' => 'Scheduled ideas', 'icon' => 'lightbulb'],
                'ideas' => ['label' => 'Ideas', 'icon' => 'sparkles'],
                'stories' => ['label' => 'Stories', 'icon' => 'book-open'],
                'tasks' => ['label' => 'Tasks', 'icon' => 'check-square'],
                'work' => ['label' => 'Work', 'icon' => 'briefcase'],
            ];
            $hasAny = false;
            foreach ($sections as $key => $meta) {
                if (!empty($agenda[$key])) $hasAny = true;
            }
            ?>

            <?php if (!$hasAny): ?>
            <p class="text-sm text-slate-400 mb-4">Nothing on this day yet. Quick-add below or pull from the idea pool.</p>
            <?php else: ?>
            <?php foreach ($sections as $key => $meta): if (empty($agenda[$key])) continue; ?>
            <div class="mb-4">
                <p class="text-xs font-semibold uppercase text-slate-400 mb-2 flex items-center gap-1">
                    <i data-lucide="<?= $meta['icon'] ?>" class="w-3 h-3"></i><?= $meta['label'] ?>
                </p>
                <div class="space-y-2">
                    <?php foreach ($agenda[$key] as $row): ?>
                    <?php if ($key === 'board_ideas'): ?>
                    <div class="p-3 rounded-lg border border-amber-200 dark:border-amber-800 bg-amber-50/50 dark:bg-amber-900/10">
                        <p class="text-sm"><?= sanitize($row['content']) ?></p>
                        <p class="text-[11px] text-slate-500 mt-1"><?= sanitize($row['board_title']) ?></p>
                        <form method="POST" class="mt-2"><input type="hidden" name="action" value="promote_note"><input type="hidden" name="note_id" value="<?= (int) $row['id'] ?>"><input type="hidden" name="due_date" value="<?= sanitize($selectedDate) ?>"><button type="submit" class="text-xs text-primary-600 font-medium">Turn into task →</button></form>
                    </div>
                    <?php else: ?>
                    <a href="work-item.php?id=<?= (int) $row['id'] ?>" class="block p-3 rounded-lg border border-slate-200 dark:border-slate-700 hover:border-primary-300">
                        <p class="text-sm font-medium"><?= sanitize($row['title']) ?></p>
                        <div class="flex flex-wrap gap-1 mt-2">
                            <span class="px-2 py-0.5 rounded-full text-[10px] <?= workStatusBadgeClass($row['status']) ?>"><?= WORK_STATUS_LABELS[$row['status']] ?></span>
                            <?php if ($row['due_date'] === $selectedDate && $row['start_date'] === $selectedDate): ?>
                            <span class="text-[10px] text-slate-400">Start & due</span>
                            <?php elseif ($row['start_date'] === $selectedDate): ?>
                            <span class="text-[10px] text-slate-400">Starts</span>
                            <?php else: ?>
                            <span class="text-[10px] text-slate-400">Due</span>
                            <?php endif; ?>
                        </div>
                    </a>
                    <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-4 sm:p-5">
            <h4 class="text-sm font-semibold mb-3">Quick add to this day</h4>
            <form method="POST" class="space-y-3">
                <input type="hidden" name="action" value="quick_add">
                <input type="hidden" name="due_date" value="<?= sanitize($selectedDate) ?>">
                <input type="hidden" name="start_date" value="<?= sanitize($selectedDate) ?>">
                <input type="text" name="title" required placeholder="Title" class="w-full px-3 py-2.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-sm outline-none">
                <div class="grid grid-cols-2 gap-2">
                    <select name="item_type" class="px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-sm outline-none">
                        <?php foreach (WORK_ITEM_TYPES as $t): ?>
                        <option value="<?= $t ?>"><?= WORK_ITEM_TYPE_LABELS[$t] ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="status" class="px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-sm outline-none">
                        <?php foreach (WORK_STATUSES as $s): ?>
                        <option value="<?= $s ?>" <?= $s === 'todo' ? 'selected' : '' ?>><?= WORK_STATUS_LABELS[$s] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <select name="cluster_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-sm outline-none">
                    <option value="">No cluster</option>
                    <?php foreach ($clusters as $c): ?>
                    <option value="<?= (int) $c['id'] ?>"><?= sanitize($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="w-full py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-medium rounded-lg">Add to <?= date('M j', strtotime($selectedDate)) ?></button>
            </form>
        </div>

        <div class="flex gap-2">
            <a href="whiteboards.php" class="flex-1 text-center py-2.5 text-sm rounded-lg border border-slate-300 dark:border-slate-600 hover:bg-slate-50 dark:hover:bg-slate-700">Whiteboards</a>
            <a href="clusters.php" class="flex-1 text-center py-2.5 text-sm rounded-lg border border-slate-300 dark:border-slate-600 hover:bg-slate-50 dark:hover:bg-slate-700">Clusters</a>
        </div>
    </div>
</div>

<?php
$extraScripts = <<<'HTML'
<script>
document.querySelectorAll('.status-select').forEach(sel => {
    sel.addEventListener('change', async () => {
        const id = sel.dataset.id;
        const status = sel.value;
        const res = await fetch('api/plan.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'update_status', id: parseInt(id, 10), status }),
        });
        const data = await res.json();
        if (!data.ok) alert(data.error || 'Update failed');
    });
});
</script>
HTML;

require_once __DIR__ . '/includes/footer.php';
