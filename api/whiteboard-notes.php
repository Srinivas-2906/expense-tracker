<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

header('Content-Type: application/json');

$user = getCurrentUser();
$input = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $input['action'] ?? $_GET['action'] ?? 'list';
$boardId = (int) ($input['whiteboard_id'] ?? $_GET['whiteboard_id'] ?? 0);

function jsonResponse(array $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data);
    exit;
}

if ($action === 'list') {
    if (!$boardId || !getWhiteboardById($boardId)) {
        jsonResponse(['error' => 'Board not found'], 404);
    }
    jsonResponse(['notes' => getWhiteboardNotes($boardId)]);
}

if ($action === 'create') {
    if (!$boardId || !getWhiteboardById($boardId)) {
        jsonResponse(['error' => 'Board not found'], 404);
    }
    $id = createWhiteboardNote($boardId, $input, (int) $user['id']);
    if (!$id) {
        jsonResponse(['error' => 'Could not create note'], 500);
    }
    jsonResponse(['note' => getWhiteboardNoteById($id)]);
}

if ($action === 'update') {
    $noteId = (int) ($input['id'] ?? 0);
    $note = getWhiteboardNoteById($noteId);
    if (!$note) {
        jsonResponse(['error' => 'Note not found'], 404);
    }
    if (!updateWhiteboardNote($noteId, $input)) {
        jsonResponse(['error' => 'Could not update note'], 500);
    }
    jsonResponse(['note' => getWhiteboardNoteById($noteId)]);
}

if ($action === 'delete') {
    $noteId = (int) ($input['id'] ?? 0);
    if (!deleteWhiteboardNote($noteId)) {
        jsonResponse(['error' => 'Could not delete note'], 500);
    }
    jsonResponse(['ok' => true]);
}

jsonResponse(['error' => 'Unknown action'], 400);
