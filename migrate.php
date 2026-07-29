<?php
/**
 * One-time migration for existing installs — adds business tracker tables and removes sample data.
 * Visit once while logged in as admin, then delete this file.
 */
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$messages = [];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = getDB();
        $sql = file_get_contents(__DIR__ . '/schema.sql');
        $pdo->exec($sql);
        $messages[] = 'Database schema updated (clusters, work items, whiteboards, discussions).';

        $deleted = $pdo->exec('DELETE FROM transactions');
        $messages[] = "Removed {$deleted} transaction(s) — finance starts clean.";

        $pdo->exec("DELETE FROM discussions WHERE entity_type = 'general' AND content LIKE '%sample%'");

        setFlash('success', 'Migration complete. Business tracker is ready.');
        redirect('index.php');
    } catch (PDOException $e) {
        $errors[] = 'Database error: ' . $e->getMessage();
    }
}

$pageTitle = 'Migrate Database';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Migrate — Kaana Tracker</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-lg w-full bg-white rounded-xl shadow-sm border p-8">
        <h1 class="text-xl font-bold mb-2">Upgrade to Business Tracker</h1>
        <p class="text-sm text-slate-600 mb-6">Adds clusters, calendar work items, whiteboards, and discussions. Also clears all existing transactions (dummy/sample data).</p>

        <?php if ($errors): ?>
        <div class="bg-red-50 text-red-700 p-4 rounded-lg mb-4 text-sm">
            <?php foreach ($errors as $err): ?>
            <p><?= htmlspecialchars($err) ?></p>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <form method="POST" onsubmit="return confirm('This will delete ALL transactions. Continue?');">
            <button type="submit" class="w-full py-3 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700">
                Run migration
            </button>
        </form>
        <a href="index.php" class="block text-center text-sm text-slate-500 mt-4">Cancel</a>
    </div>
</body>
</html>
