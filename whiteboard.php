<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$id = (int) ($_GET['id'] ?? 0);
$board = getWhiteboardById($id);
if (!$board) {
    setFlash('error', 'Whiteboard not found.');
    redirect('whiteboards.php');
}

$currentPage = 'whiteboard';
$pageTitle = $board['title'];
$user = getCurrentUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['discussion_action'] ?? '') === 'add') {
        if (addDiscussion('whiteboard', $id, $_POST['discussion_content'] ?? '', (int) $user['id'])) {
            setFlash('success', 'Message posted.');
        } else {
            setFlash('error', 'Could not post message.');
        }
        redirect('whiteboard.php?id=' . $id);
    }

    if (($_POST['action'] ?? '') === 'update_meta') {
        updateWhiteboard($id, [
            'title' => trim($_POST['title'] ?? $board['title']),
            'description' => trim($_POST['description'] ?? ''),
        ]);
        setFlash('success', 'Board updated.');
        redirect('whiteboard.php?id=' . $id);
    }

    if (($_POST['action'] ?? '') === 'delete') {
        deleteWhiteboard($id);
        setFlash('success', 'Whiteboard deleted.');
        redirect('whiteboards.php');
    }
}

$notes = getWhiteboardNotes($id);
$discussions = getDiscussions('whiteboard', $id);
$noteColors = NOTE_COLORS;

$extraHead = <<<'HTML'
<style>
    .wb-canvas {
        min-height: 32rem;
        background-color: #f8fafc;
        background-image: radial-gradient(circle, #cbd5e1 1px, transparent 1px);
        background-size: 24px 24px;
    }
    .dark .wb-canvas {
        background-color: #0f172a;
        background-image: radial-gradient(circle, #334155 1px, transparent 1px);
    }
    .wb-note {
        position: absolute;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.12);
        cursor: grab;
        touch-action: none;
    }
    .wb-note:active { cursor: grabbing; }
    .wb-note textarea {
        background: transparent;
        resize: none;
        font-size: 14px;
        line-height: 1.4;
    }
</style>
HTML;

require_once __DIR__ . '/includes/header.php';
?>

<div class="grid grid-cols-1 xl:grid-cols-4 gap-4">
    <div class="xl:col-span-3 space-y-4">
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" id="addNoteBtn" class="inline-flex items-center gap-2 px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white text-sm font-medium rounded-lg">
                <i data-lucide="sticky-note" class="w-4 h-4"></i>
                Add sticky note
            </button>
            <div class="flex gap-1 ml-auto">
                <?php foreach ($noteColors as $hex => $label): ?>
                <button type="button" data-note-color="<?= $hex ?>" title="<?= $label ?>"
                        class="note-color-btn w-7 h-7 rounded-full border-2 border-transparent hover:scale-110 transition-transform"
                        style="background: <?= $hex ?>"></button>
                <?php endforeach; ?>
            </div>
        </div>

        <div id="whiteboardCanvas" class="wb-canvas relative rounded-xl border border-slate-200 dark:border-slate-700 overflow-hidden" data-board-id="<?= $id ?>">
            <?php foreach ($notes as $note): ?>
            <div class="wb-note rounded-lg p-3 flex flex-col"
                 data-id="<?= (int) $note['id'] ?>"
                 data-color="<?= sanitize($note['color']) ?>"
                 style="left: <?= (int) $note['pos_x'] ?>px; top: <?= (int) $note['pos_y'] ?>px; width: <?= (int) $note['width'] ?>px; min-height: <?= (int) $note['height'] ?>px; background: <?= sanitize($note['color']) ?>;">
                <textarea rows="4" class="flex-1 w-full outline-none text-slate-800"><?= sanitize($note['content']) ?></textarea>
                <div class="flex justify-end mt-2">
                    <button type="button" class="delete-note text-xs text-slate-600 hover:text-red-600 px-2 py-1">Delete</button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="space-y-4">
        <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-4">
            <form method="POST" class="space-y-3">
                <input type="hidden" name="action" value="update_meta">
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Board title</label>
                    <input type="text" name="title" value="<?= sanitize($board['title']) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-sm outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Description</label>
                    <textarea name="description" rows="2" class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-sm outline-none resize-none"><?= sanitize($board['description'] ?? '') ?></textarea>
                </div>
                <button type="submit" class="w-full py-2 text-sm font-medium rounded-lg border border-slate-300 dark:border-slate-600 hover:bg-slate-50 dark:hover:bg-slate-700">Save details</button>
            </form>
            <form method="POST" class="mt-3" onsubmit="return confirm('Delete this whiteboard?');">
                <input type="hidden" name="action" value="delete">
                <button type="submit" class="w-full py-2 text-sm text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg">Delete board</button>
            </form>
        </div>
        <?php require __DIR__ . '/includes/discussion-panel.php'; ?>
    </div>
</div>

<?php
$extraScripts = <<<'HTML'
<script>
(() => {
    const canvas = document.getElementById('whiteboardCanvas');
    const boardId = canvas.dataset.boardId;
    const apiUrl = 'api/whiteboard-notes.php';
    let selectedColor = document.querySelector('.note-color-btn')?.dataset.noteColor || '#fef08a';
    let saveTimers = new Map();

    document.querySelectorAll('.note-color-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            selectedColor = btn.dataset.noteColor;
            document.querySelectorAll('.note-color-btn').forEach(b => b.classList.remove('ring-2', 'ring-primary-500'));
            btn.classList.add('ring-2', 'ring-primary-500');
        });
    });
    document.querySelector('.note-color-btn')?.classList.add('ring-2', 'ring-primary-500');

    async function api(action, body = {}) {
        const res = await fetch(apiUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action, ...body }),
        });
        return res.json();
    }

    function scheduleSave(noteEl) {
        const id = noteEl.dataset.id;
        clearTimeout(saveTimers.get(id));
        saveTimers.set(id, setTimeout(() => saveNote(noteEl), 400));
    }

    async function saveNote(noteEl) {
        const id = noteEl.dataset.id;
        if (!id) return;
        const rect = noteEl.getBoundingClientRect();
        const canvasRect = canvas.getBoundingClientRect();
        await api('update', {
            id: parseInt(id, 10),
            content: noteEl.querySelector('textarea').value,
            color: noteEl.dataset.color || selectedColor,
            pos_x: Math.max(0, noteEl.offsetLeft),
            pos_y: Math.max(0, noteEl.offsetTop),
            width: noteEl.offsetWidth,
            height: noteEl.offsetHeight,
        });
    }

    function attachNoteEvents(noteEl) {
        const textarea = noteEl.querySelector('textarea');
        textarea.addEventListener('input', () => scheduleSave(noteEl));

        noteEl.querySelector('.delete-note')?.addEventListener('click', async () => {
            if (!confirm('Delete this note?')) return;
            const id = noteEl.dataset.id;
            if (id) await api('delete', { id: parseInt(id, 10) });
            noteEl.remove();
        });

        let dragging = false, startX, startY, origX, origY;
        noteEl.addEventListener('pointerdown', (e) => {
            if (e.target.tagName === 'TEXTAREA' || e.target.tagName === 'BUTTON') return;
            dragging = true;
            noteEl.setPointerCapture(e.pointerId);
            startX = e.clientX;
            startY = e.clientY;
            origX = noteEl.offsetLeft;
            origY = noteEl.offsetTop;
        });
        noteEl.addEventListener('pointermove', (e) => {
            if (!dragging) return;
            noteEl.style.left = Math.max(0, origX + e.clientX - startX) + 'px';
            noteEl.style.top = Math.max(0, origY + e.clientY - startY) + 'px';
        });
        noteEl.addEventListener('pointerup', () => {
            if (!dragging) return;
            dragging = false;
            scheduleSave(noteEl);
        });
    }

    canvas.querySelectorAll('.wb-note').forEach(attachNoteEvents);

    document.getElementById('addNoteBtn').addEventListener('click', async () => {
        const scrollLeft = canvas.scrollLeft;
        const x = 40 + (canvas.querySelectorAll('.wb-note').length * 24) % 200;
        const y = 40 + (canvas.querySelectorAll('.wb-note').length * 18) % 160;
        const data = await api('create', {
            whiteboard_id: parseInt(boardId, 10),
            content: 'New idea',
            color: selectedColor,
            pos_x: x,
            pos_y: y,
            width: 200,
            height: 140,
        });
        if (!data.note) return alert(data.error || 'Could not add note');
        const noteEl = document.createElement('div');
        noteEl.className = 'wb-note rounded-lg p-3 flex flex-col';
        noteEl.dataset.id = data.note.id;
        noteEl.dataset.color = data.note.color;
        noteEl.style.cssText = `left:${data.note.pos_x}px;top:${data.note.pos_y}px;width:${data.note.width}px;min-height:${data.note.height}px;background:${data.note.color}`;
        noteEl.innerHTML = `<textarea rows="4" class="flex-1 w-full outline-none text-slate-800">${data.note.content}</textarea><div class="flex justify-end mt-2"><button type="button" class="delete-note text-xs text-slate-600 hover:text-red-600 px-2 py-1">Delete</button></div>`;
        canvas.appendChild(noteEl);
        attachNoteEvents(noteEl);
        noteEl.querySelector('textarea').focus();
    });
})();
</script>
HTML;

require_once __DIR__ . '/includes/footer.php';
