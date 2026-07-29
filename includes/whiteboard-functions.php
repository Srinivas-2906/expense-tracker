<?php

const NOTE_COLORS = [
    '#fef08a' => 'Yellow',
    '#bbf7d0' => 'Green',
    '#bfdbfe' => 'Blue',
    '#fbcfe8' => 'Pink',
    '#fed7aa' => 'Orange',
    '#e9d5ff' => 'Purple',
];

function getWhiteboards(): array
{
    $db = getDB();
    $stmt = $db->query("
        SELECT wb.*, u.name AS created_by_name,
            (SELECT COUNT(*) FROM whiteboard_notes n WHERE n.whiteboard_id = wb.id) AS note_count
        FROM whiteboards wb
        JOIN users u ON wb.created_by = u.id
        ORDER BY wb.updated_at DESC
    ");
    return $stmt->fetchAll();
}

function getWhiteboardById(int $id): ?array
{
    $db = getDB();
    $stmt = $db->prepare("
        SELECT wb.*, u.name AS created_by_name
        FROM whiteboards wb
        JOIN users u ON wb.created_by = u.id
        WHERE wb.id = ?
    ");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function createWhiteboard(array $data, int $userId): int|false
{
    $db = getDB();
    $stmt = $db->prepare('INSERT INTO whiteboards (title, description, created_by) VALUES (?, ?, ?)');
    $ok = $stmt->execute([
        $data['title'],
        $data['description'] ?? null,
        $userId,
    ]);
    return $ok ? (int) $db->lastInsertId() : false;
}

function updateWhiteboard(int $id, array $data): bool
{
    $db = getDB();
    $stmt = $db->prepare('UPDATE whiteboards SET title = ?, description = ? WHERE id = ?');
    return $stmt->execute([
        $data['title'],
        $data['description'] ?? null,
        $id,
    ]);
}

function deleteWhiteboard(int $id): bool
{
    $db = getDB();
    $db->prepare("DELETE FROM discussions WHERE entity_type = 'whiteboard' AND entity_id = ?")->execute([$id]);
    $stmt = $db->prepare('DELETE FROM whiteboards WHERE id = ?');
    return $stmt->execute([$id]);
}

function getWhiteboardNotes(int $whiteboardId): array
{
    $db = getDB();
    $stmt = $db->prepare('SELECT * FROM whiteboard_notes WHERE whiteboard_id = ? ORDER BY id ASC');
    $stmt->execute([$whiteboardId]);
    return $stmt->fetchAll();
}

function getWhiteboardNoteById(int $id): ?array
{
    $db = getDB();
    $stmt = $db->prepare('SELECT * FROM whiteboard_notes WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function createWhiteboardNote(int $whiteboardId, array $data, int $userId): int|false
{
    $db = getDB();
    $color = $data['color'] ?? '#fef08a';
    if (!array_key_exists($color, NOTE_COLORS)) {
        $color = '#fef08a';
    }

    $stmt = $db->prepare("
        INSERT INTO whiteboard_notes (whiteboard_id, content, color, pos_x, pos_y, width, height, created_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $ok = $stmt->execute([
        $whiteboardId,
        $data['content'] ?? 'New idea',
        $color,
        (int) ($data['pos_x'] ?? 40),
        (int) ($data['pos_y'] ?? 40),
        (int) ($data['width'] ?? 200),
        (int) ($data['height'] ?? 140),
        $userId,
    ]);

    if ($ok) {
        touchWhiteboard($whiteboardId);
        return (int) $db->lastInsertId();
    }

    return false;
}

function updateWhiteboardNote(int $id, array $data): bool
{
    $db = getDB();
    $note = getWhiteboardNoteById($id);
    if (!$note) {
        return false;
    }

    $color = $data['color'] ?? $note['color'];
    if (!array_key_exists($color, NOTE_COLORS)) {
        $color = $note['color'];
    }

    $stmt = $db->prepare("
        UPDATE whiteboard_notes
        SET content = ?, color = ?, pos_x = ?, pos_y = ?, width = ?, height = ?
        WHERE id = ?
    ");
    $ok = $stmt->execute([
        $data['content'] ?? $note['content'],
        $color,
        (int) ($data['pos_x'] ?? $note['pos_x']),
        (int) ($data['pos_y'] ?? $note['pos_y']),
        (int) ($data['width'] ?? $note['width']),
        (int) ($data['height'] ?? $note['height']),
        $id,
    ]);

    if ($ok) {
        touchWhiteboard((int) $note['whiteboard_id']);
    }

    return $ok;
}

function deleteWhiteboardNote(int $id): bool
{
    $note = getWhiteboardNoteById($id);
    if (!$note) {
        return false;
    }

    $db = getDB();
    $stmt = $db->prepare('DELETE FROM whiteboard_notes WHERE id = ?');
    $ok = $stmt->execute([$id]);

    if ($ok) {
        touchWhiteboard((int) $note['whiteboard_id']);
    }

    return $ok;
}

function touchWhiteboard(int $id): void
{
    $db = getDB();
    $db->prepare('UPDATE whiteboards SET updated_at = CURRENT_TIMESTAMP WHERE id = ?')->execute([$id]);
}
