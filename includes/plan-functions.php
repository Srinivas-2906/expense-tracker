<?php

/**
 * Ensures newer plan/calendar columns exist (safe for existing DBs).
 */
function ensurePlanSchema(): void
{
    static $done = false;
    if ($done) {
        return;
    }

    $db = getDB();
    $alters = [
        "ALTER TABLE whiteboard_notes ADD COLUMN scheduled_date DATE NULL AFTER height",
        "ALTER TABLE work_items ADD COLUMN source_note_id INT UNSIGNED NULL AFTER start_date",
    ];

    foreach ($alters as $sql) {
        try {
            $db->exec($sql);
        } catch (PDOException $e) {
            // Column likely already exists
        }
    }

    $done = true;
}

function workTypeColor(string $type): string
{
    return match ($type) {
        'idea' => '#eab308',
        'story' => '#8b5cf6',
        'task' => '#3b82f6',
        'work' => '#22c55e',
        default => '#64748b',
    };
}

function calendarEntryLabel(array $entry): string
{
    $title = $entry['title'];
    if (strlen($title) > 28) {
        return substr($title, 0, 26) . '…';
    }
    return $title;
}

function getWorkItemsInRange(string $from, string $to, ?int $clusterId = null, string $itemType = ''): array
{
    $db = getDB();
    $where = ["(w.due_date BETWEEN ? AND ? OR w.start_date BETWEEN ? AND ?)"];
    $params = [$from, $to, $from, $to];

    if ($clusterId) {
        $where[] = 'w.cluster_id = ?';
        $params[] = $clusterId;
    }
    if ($itemType && in_array($itemType, WORK_ITEM_TYPES, true)) {
        $where[] = 'w.item_type = ?';
        $params[] = $itemType;
    }

    $stmt = $db->prepare("
        SELECT w.*, c.name AS cluster_name, c.color AS cluster_color
        FROM work_items w
        LEFT JOIN clusters c ON w.cluster_id = c.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY w.due_date ASC, w.start_date ASC, w.title ASC
    ");
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getScheduledNotesInRange(string $from, string $to): array
{
    ensurePlanSchema();
    $db = getDB();
    $stmt = $db->prepare("
        SELECT n.*, wb.title AS board_title
        FROM whiteboard_notes n
        JOIN whiteboards wb ON n.whiteboard_id = wb.id
        WHERE n.scheduled_date BETWEEN ? AND ?
        ORDER BY n.scheduled_date ASC, n.id ASC
    ");
    $stmt->execute([$from, $to]);
    return $stmt->fetchAll();
}

function getScheduledNotesForDate(string $date): array
{
    ensurePlanSchema();
    $db = getDB();
    $stmt = $db->prepare("
        SELECT n.*, wb.title AS board_title
        FROM whiteboard_notes n
        JOIN whiteboards wb ON n.whiteboard_id = wb.id
        WHERE n.scheduled_date = ?
        ORDER BY n.id ASC
    ");
    $stmt->execute([$date]);
    return $stmt->fetchAll();
}

function getIdeaPool(int $limit = 12): array
{
    ensurePlanSchema();
    $db = getDB();
    $stmt = $db->prepare("
        SELECT n.*, wb.title AS board_title
        FROM whiteboard_notes n
        JOIN whiteboards wb ON n.whiteboard_id = wb.id
        LEFT JOIN work_items w ON w.source_note_id = n.id
        WHERE w.id IS NULL AND (n.scheduled_date IS NULL OR n.scheduled_date >= CURDATE())
        ORDER BY n.updated_at DESC
        LIMIT ?
    ");
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function buildCalendarMap(string $from, string $to, ?int $clusterId = null, string $itemType = ''): array
{
    $map = [];
    $add = function (string $date, array $entry) use (&$map): void {
        $map[$date][] = $entry;
    };

    foreach (getWorkItemsInRange($from, $to, $clusterId, $itemType) as $item) {
        $color = $item['cluster_color'] ?: workTypeColor($item['item_type']);
        if ($item['start_date'] && $item['start_date'] >= $from && $item['start_date'] <= $to) {
            $add($item['start_date'], [
                'kind' => 'work',
                'role' => 'start',
                'id' => (int) $item['id'],
                'title' => $item['title'],
                'item_type' => $item['item_type'],
                'status' => $item['status'],
                'priority' => $item['priority'],
                'color' => $color,
                'cluster_name' => $item['cluster_name'],
                'link' => 'work-item.php?id=' . (int) $item['id'],
            ]);
        }
        if ($item['due_date'] && $item['due_date'] >= $from && $item['due_date'] <= $to
            && $item['due_date'] !== $item['start_date']) {
            $add($item['due_date'], [
                'kind' => 'work',
                'role' => 'due',
                'id' => (int) $item['id'],
                'title' => $item['title'],
                'item_type' => $item['item_type'],
                'status' => $item['status'],
                'priority' => $item['priority'],
                'color' => $color,
                'cluster_name' => $item['cluster_name'],
                'link' => 'work-item.php?id=' . (int) $item['id'],
            ]);
        }
    }

    if (!$itemType || $itemType === 'idea') {
        foreach (getScheduledNotesInRange($from, $to) as $note) {
            $add($note['scheduled_date'], [
                'kind' => 'idea',
                'role' => 'scheduled',
                'id' => (int) $note['id'],
                'title' => $note['content'],
                'item_type' => 'idea',
                'status' => 'backlog',
                'priority' => 'medium',
                'color' => $note['color'],
                'cluster_name' => $note['board_title'],
                'link' => 'whiteboard.php?id=' . (int) $note['whiteboard_id'],
            ]);
        }
    }

    return $map;
}

function getDayAgenda(string $date, ?int $clusterId = null): array
{
    $items = getWorkItemsByDate($date);
    if ($clusterId) {
        $items = array_values(array_filter($items, fn($i) => (int) ($i['cluster_id'] ?? 0) === $clusterId));
    }

    $groups = [
        'ideas' => [],
        'stories' => [],
        'tasks' => [],
        'work' => [],
        'board_ideas' => [],
    ];

    foreach ($items as $item) {
        $key = match ($item['item_type']) {
            'idea' => 'ideas',
            'story' => 'stories',
            'task' => 'tasks',
            default => 'work',
        };
        $groups[$key][] = $item;
    }

    foreach (getScheduledNotesForDate($date) as $note) {
        $groups['board_ideas'][] = $note;
    }

    return $groups;
}

function quickCreateWork(array $data, int $userId): int|false
{
    ensurePlanSchema();
    if (!createWorkItem($data, $userId)) {
        return false;
    }
    return (int) getDB()->lastInsertId();
}

function updateWorkItemStatus(int $id, string $status): bool
{
    if (!in_array($status, WORK_STATUSES, true)) {
        return false;
    }
    $db = getDB();
    $stmt = $db->prepare('UPDATE work_items SET status = ? WHERE id = ?');
    return $stmt->execute([$status, $id]);
}

function scheduleWhiteboardNote(int $noteId, ?string $date): bool
{
    ensurePlanSchema();
    $db = getDB();
    $stmt = $db->prepare('UPDATE whiteboard_notes SET scheduled_date = ? WHERE id = ?');
    return $stmt->execute([$date ?: null, $noteId]);
}

function promoteNoteToWork(int $noteId, int $userId, array $options = []): int|false
{
    ensurePlanSchema();
    $note = getWhiteboardNoteById($noteId);
    if (!$note) {
        return false;
    }

    $title = trim($options['title'] ?? $note['content']);
    if ($title === '') {
        return false;
    }
    if (strlen($title) > 200) {
        $title = substr($title, 0, 197) . '...';
    }

    $board = getWhiteboardById((int) $note['whiteboard_id']);
    $boardTitle = $board['title'] ?? 'Board';

    $dueDate = $options['due_date'] ?? $note['scheduled_date'] ?? date('Y-m-d');
    $data = [
        'title' => $title,
        'description' => "From whiteboard: {$boardTitle}\n\n" . $note['content'],
        'item_type' => $options['item_type'] ?? 'task',
        'status' => $options['status'] ?? 'todo',
        'priority' => $options['priority'] ?? 'medium',
        'cluster_id' => $options['cluster_id'] ?? null,
        'due_date' => $dueDate,
        'start_date' => $options['start_date'] ?? $dueDate,
    ];

    $db = getDB();
    $stmt = $db->prepare("
        INSERT INTO work_items (cluster_id, title, description, item_type, status, priority, due_date, start_date, source_note_id, created_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $ok = $stmt->execute([
        $data['cluster_id'] ?: null,
        $data['title'],
        $data['description'],
        $data['item_type'],
        $data['status'],
        $data['priority'],
        $data['due_date'],
        $data['start_date'],
        $noteId,
        $userId,
    ]);

    if (!$ok) {
        return false;
    }

    scheduleWhiteboardNote($noteId, $dueDate);
    return (int) $db->lastInsertId();
}

function planQuery(array $overrides = []): string
{
    $params = array_filter(array_merge([
        'tab' => $_GET['tab'] ?? null,
        'month' => $_GET['month'] ?? null,
        'week' => $_GET['week'] ?? null,
        'date' => $_GET['date'] ?? null,
        'cluster_id' => $_GET['cluster_id'] ?? null,
        'item_type' => $_GET['item_type'] ?? null,
    ], $overrides), fn($v) => $v !== null && $v !== '');

    return 'plan.php' . ($params ? '?' . http_build_query($params) : '');
}

function weekStartDate(string $weekParam = ''): string
{
    if ($weekParam && preg_match('/^\d{4}-\d{2}-\d{2}$/', $weekParam)) {
        return date('Y-m-d', strtotime('sunday this week', strtotime($weekParam)));
    }
    return date('Y-m-d', strtotime('sunday this week'));
}

function weekDates(string $weekStart): array
{
    $dates = [];
    for ($i = 0; $i < 7; $i++) {
        $dates[] = date('Y-m-d', strtotime("+{$i} days", strtotime($weekStart)));
    }
    return $dates;
}
