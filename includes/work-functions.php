<?php

const WORK_ITEM_TYPES = ['task', 'story', 'work', 'idea'];

const WORK_ITEM_TYPE_LABELS = [
    'task' => 'Task',
    'story' => 'Story',
    'work' => 'Work',
    'idea' => 'Idea',
];

const WORK_STATUSES = ['backlog', 'todo', 'in_progress', 'review', 'done'];

const WORK_STATUS_LABELS = [
    'backlog' => 'Backlog',
    'todo' => 'To Do',
    'in_progress' => 'In Progress',
    'review' => 'Review',
    'done' => 'Done',
];

const WORK_PRIORITIES = ['low', 'medium', 'high', 'urgent'];

const WORK_PRIORITY_LABELS = [
    'low' => 'Low',
    'medium' => 'Medium',
    'high' => 'High',
    'urgent' => 'Urgent',
];

const CLUSTER_COLORS = [
    '#3b82f6', '#8b5cf6', '#ec4899', '#f97316',
    '#22c55e', '#14b8a6', '#eab308', '#64748b',
];

const DISCUSSION_ENTITY_TYPES = ['cluster', 'work_item', 'whiteboard', 'general'];

function getClusters(): array
{
    $db = getDB();
    $stmt = $db->query("
        SELECT c.*, u.name AS created_by_name,
            (SELECT COUNT(*) FROM work_items w WHERE w.cluster_id = c.id) AS item_count,
            (SELECT COUNT(*) FROM work_items w WHERE w.cluster_id = c.id AND w.status != 'done') AS open_count
        FROM clusters c
        JOIN users u ON c.created_by = u.id
        ORDER BY c.name ASC
    ");
    return $stmt->fetchAll();
}

function getClusterById(int $id): ?array
{
    $db = getDB();
    $stmt = $db->prepare("
        SELECT c.*, u.name AS created_by_name
        FROM clusters c
        JOIN users u ON c.created_by = u.id
        WHERE c.id = ?
    ");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function createCluster(array $data, int $userId): bool
{
    $db = getDB();
    $stmt = $db->prepare('INSERT INTO clusters (name, description, color, created_by) VALUES (?, ?, ?, ?)');
    return $stmt->execute([
        $data['name'],
        $data['description'] ?? null,
        $data['color'] ?? CLUSTER_COLORS[0],
        $userId,
    ]);
}

function updateCluster(int $id, array $data): bool
{
    $db = getDB();
    $stmt = $db->prepare('UPDATE clusters SET name = ?, description = ?, color = ? WHERE id = ?');
    return $stmt->execute([
        $data['name'],
        $data['description'] ?? null,
        $data['color'] ?? CLUSTER_COLORS[0],
        $id,
    ]);
}

function deleteCluster(int $id): bool
{
    $db = getDB();
    $stmt = $db->prepare('DELETE FROM clusters WHERE id = ?');
    return $stmt->execute([$id]);
}

function getWorkItems(array $filters = []): array
{
    $db = getDB();
    $where = [];
    $params = [];

    if (!empty($filters['cluster_id'])) {
        $where[] = 'w.cluster_id = ?';
        $params[] = $filters['cluster_id'];
    }

    if (!empty($filters['status']) && in_array($filters['status'], WORK_STATUSES, true)) {
        $where[] = 'w.status = ?';
        $params[] = $filters['status'];
    }

    if (!empty($filters['item_type']) && in_array($filters['item_type'], WORK_ITEM_TYPES, true)) {
        $where[] = 'w.item_type = ?';
        $params[] = $filters['item_type'];
    }

    if (!empty($filters['search'])) {
        $where[] = '(w.title LIKE ? OR w.description LIKE ?)';
        $search = '%' . $filters['search'] . '%';
        $params[] = $search;
        $params[] = $search;
    }

    if (!empty($filters['month'])) {
        $where[] = '(DATE_FORMAT(w.due_date, "%Y-%m") = ? OR DATE_FORMAT(w.start_date, "%Y-%m") = ?)';
        $params[] = $filters['month'];
        $params[] = $filters['month'];
    }

    if (!empty($filters['date_from'])) {
        $where[] = 'w.due_date >= ?';
        $params[] = $filters['date_from'];
    }

    if (!empty($filters['date_to'])) {
        $where[] = 'w.due_date <= ?';
        $params[] = $filters['date_to'];
    }

    if (!empty($filters['exclude_done'])) {
        $where[] = "w.status != 'done'";
    }

    $whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $stmt = $db->prepare("
        SELECT w.*, c.name AS cluster_name, c.color AS cluster_color, u.name AS created_by_name
        FROM work_items w
        LEFT JOIN clusters c ON w.cluster_id = c.id
        JOIN users u ON w.created_by = u.id
        $whereClause
        ORDER BY
            FIELD(w.priority, 'urgent', 'high', 'medium', 'low'),
            w.due_date IS NULL, w.due_date ASC,
            w.updated_at DESC
    ");
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getWorkItemById(int $id): ?array
{
    $db = getDB();
    $stmt = $db->prepare("
        SELECT w.*, c.name AS cluster_name, c.color AS cluster_color, u.name AS created_by_name
        FROM work_items w
        LEFT JOIN clusters c ON w.cluster_id = c.id
        JOIN users u ON w.created_by = u.id
        WHERE w.id = ?
    ");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function createWorkItem(array $data, int $userId): bool
{
    $db = getDB();
    $stmt = $db->prepare("
        INSERT INTO work_items (cluster_id, title, description, item_type, status, priority, due_date, start_date, created_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    return $stmt->execute([
        $data['cluster_id'] ?: null,
        $data['title'],
        $data['description'] ?? null,
        $data['item_type'],
        $data['status'],
        $data['priority'],
        $data['due_date'] ?: null,
        $data['start_date'] ?: null,
        $userId,
    ]);
}

function updateWorkItem(int $id, array $data): bool
{
    $db = getDB();
    $stmt = $db->prepare("
        UPDATE work_items
        SET cluster_id = ?, title = ?, description = ?, item_type = ?, status = ?,
            priority = ?, due_date = ?, start_date = ?
        WHERE id = ?
    ");
    return $stmt->execute([
        $data['cluster_id'] ?: null,
        $data['title'],
        $data['description'] ?? null,
        $data['item_type'],
        $data['status'],
        $data['priority'],
        $data['due_date'] ?: null,
        $data['start_date'] ?: null,
        $id,
    ]);
}

function deleteWorkItem(int $id): bool
{
    $db = getDB();
    $db->prepare("DELETE FROM discussions WHERE entity_type = 'work_item' AND entity_id = ?")->execute([$id]);
    $stmt = $db->prepare('DELETE FROM work_items WHERE id = ?');
    return $stmt->execute([$id]);
}

function validateWorkItemData(array $data): array
{
    $errors = [];

    if (empty(trim($data['title'] ?? ''))) {
        $errors[] = 'Title is required.';
    }

    if (!in_array($data['item_type'] ?? '', WORK_ITEM_TYPES, true)) {
        $errors[] = 'Invalid item type.';
    }

    if (!in_array($data['status'] ?? '', WORK_STATUSES, true)) {
        $errors[] = 'Invalid status.';
    }

    if (!in_array($data['priority'] ?? '', WORK_PRIORITIES, true)) {
        $errors[] = 'Invalid priority.';
    }

    return $errors;
}

function getWorkItemsForCalendar(string $month): array
{
    return getWorkItems(['month' => $month]);
}

function getWorkItemsByDate(string $date): array
{
    $db = getDB();
    $stmt = $db->prepare("
        SELECT w.*, c.name AS cluster_name, c.color AS cluster_color, u.name AS created_by_name
        FROM work_items w
        LEFT JOIN clusters c ON w.cluster_id = c.id
        JOIN users u ON w.created_by = u.id
        WHERE w.due_date = ? OR w.start_date = ?
        ORDER BY FIELD(w.priority, 'urgent', 'high', 'medium', 'low'), w.title ASC
    ");
    $stmt->execute([$date, $date]);
    return $stmt->fetchAll();
}

function getWorkStats(): array
{
    $db = getDB();
    $stmt = $db->query("
        SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN status != 'done' THEN 1 ELSE 0 END) AS open_count,
            SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) AS in_progress,
            SUM(CASE WHEN due_date = CURDATE() AND status != 'done' THEN 1 ELSE 0 END) AS due_today,
            SUM(CASE WHEN due_date < CURDATE() AND status != 'done' AND due_date IS NOT NULL THEN 1 ELSE 0 END) AS overdue
        FROM work_items
    ");
    return $stmt->fetch() ?: ['total' => 0, 'open_count' => 0, 'in_progress' => 0, 'due_today' => 0, 'overdue' => 0];
}

function getUpcomingWorkItems(int $limit = 5): array
{
    $db = getDB();
    $stmt = $db->prepare("
        SELECT w.*, c.name AS cluster_name, c.color AS cluster_color
        FROM work_items w
        LEFT JOIN clusters c ON w.cluster_id = c.id
        WHERE w.status != 'done' AND w.due_date IS NOT NULL
        ORDER BY w.due_date ASC
        LIMIT ?
    ");
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function getDiscussions(string $entityType, ?int $entityId = null, int $limit = 50): array
{
    $db = getDB();
    $sql = "
        SELECT d.*, u.name AS created_by_name
        FROM discussions d
        JOIN users u ON d.created_by = u.id
        WHERE d.entity_type = ?
    ";
    $params = [$entityType];

    if ($entityId !== null) {
        $sql .= ' AND d.entity_id = ?';
        $params[] = $entityId;
    } else {
        $sql .= ' AND d.entity_id IS NULL';
    }

    $sql .= ' ORDER BY d.created_at DESC LIMIT ' . (int) $limit;

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getRecentDiscussions(int $limit = 8): array
{
    $db = getDB();
    $stmt = $db->prepare("
        SELECT d.*, u.name AS created_by_name
        FROM discussions d
        JOIN users u ON d.created_by = u.id
        ORDER BY d.created_at DESC
        LIMIT ?
    ");
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function addDiscussion(string $entityType, ?int $entityId, string $content, int $userId): bool
{
    if (!in_array($entityType, DISCUSSION_ENTITY_TYPES, true)) {
        return false;
    }

    $content = trim($content);
    if ($content === '') {
        return false;
    }

    $db = getDB();
    $stmt = $db->prepare('INSERT INTO discussions (entity_type, entity_id, content, created_by) VALUES (?, ?, ?, ?)');
    return $stmt->execute([$entityType, $entityId, $content, $userId]);
}

function deleteDiscussion(int $id): bool
{
    $db = getDB();
    $stmt = $db->prepare('DELETE FROM discussions WHERE id = ?');
    return $stmt->execute([$id]);
}

function workStatusBadgeClass(string $status): string
{
    return match ($status) {
        'backlog' => 'bg-slate-100 text-slate-700 dark:bg-slate-700 dark:text-slate-300',
        'todo' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300',
        'in_progress' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300',
        'review' => 'bg-purple-100 text-purple-700 dark:bg-purple-900/40 dark:text-purple-300',
        'done' => 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300',
        default => 'bg-slate-100 text-slate-700',
    };
}

function workPriorityBadgeClass(string $priority): string
{
    return match ($priority) {
        'urgent' => 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300',
        'high' => 'bg-orange-100 text-orange-700 dark:bg-orange-900/40 dark:text-orange-300',
        'medium' => 'bg-slate-100 text-slate-700 dark:bg-slate-700 dark:text-slate-300',
        'low' => 'bg-slate-50 text-slate-500 dark:bg-slate-800 dark:text-slate-400',
        default => 'bg-slate-100 text-slate-700',
    };
}

function discussionEntityLabel(array $discussion): string
{
    return match ($discussion['entity_type']) {
        'cluster' => 'Cluster',
        'work_item' => 'Work item',
        'whiteboard' => 'Whiteboard',
        'general' => 'General',
        default => 'Discussion',
    };
}

function discussionEntityLink(array $discussion): ?string
{
    if (empty($discussion['entity_id'])) {
        return $discussion['entity_type'] === 'general' ? 'discussions.php' : null;
    }

    return match ($discussion['entity_type']) {
        'cluster' => 'cluster.php?id=' . (int) $discussion['entity_id'],
        'work_item' => 'work-item.php?id=' . (int) $discussion['entity_id'],
        'whiteboard' => 'whiteboard.php?id=' . (int) $discussion['entity_id'],
        default => null,
    };
}
