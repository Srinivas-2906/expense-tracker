<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

header('Content-Type: application/json');
ensurePlanSchema();

$user = getCurrentUser();
$input = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $input['action'] ?? $_GET['action'] ?? '';

function jsonOut(array $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data);
    exit;
}

if ($action === 'update_status') {
    $id = (int) ($input['id'] ?? 0);
    $status = $input['status'] ?? '';
    if (!$id || !updateWorkItemStatus($id, $status)) {
        jsonOut(['error' => 'Could not update status'], 400);
    }
    jsonOut(['ok' => true, 'id' => $id, 'status' => $status]);
}

if ($action === 'schedule_note') {
    $id = (int) ($input['id'] ?? 0);
    $date = $input['date'] ?? null;
    if (!$id || !getWhiteboardNoteById($id)) {
        jsonOut(['error' => 'Note not found'], 404);
    }
    if ($date && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        jsonOut(['error' => 'Invalid date'], 400);
    }
    scheduleWhiteboardNote($id, $date ?: null);
    jsonOut(['ok' => true]);
}

if ($action === 'promote_note') {
    $id = (int) ($input['id'] ?? 0);
    $workId = promoteNoteToWork($id, (int) $user['id'], [
        'item_type' => $input['item_type'] ?? 'task',
        'status' => $input['status'] ?? 'todo',
        'due_date' => $input['due_date'] ?? null,
        'cluster_id' => (int) ($input['cluster_id'] ?? 0) ?: null,
    ]);
    if (!$workId) {
        jsonOut(['error' => 'Could not promote idea'], 400);
    }
    jsonOut(['ok' => true, 'work_id' => $workId, 'link' => 'work-item.php?id=' . $workId]);
}

jsonOut(['error' => 'Unknown action'], 400);
