<?php
/**
 * One-time installer — run once after uploading to Hostinger, then DELETE this file.
 * Visit: https://yourdomain.com/install.php
 */
require_once __DIR__ . '/config/database.php';

$messages = [];
$errors = [];

try {
    $pdo = getDB();

    $sql = file_get_contents(__DIR__ . '/schema.sql');
    $pdo->exec($sql);
    $messages[] = 'Tables created successfully in database: ' . DB_NAME;

    $hash = password_hash('Kaana@123', PASSWORD_DEFAULT);
    $check = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    if ($check == 0) {
        $stmt = $pdo->prepare('INSERT INTO users (name, email, password) VALUES (?, ?, ?)');
        $stmt->execute(['Kaana', 'kaana', $hash]);
        $messages[] = 'Default user created.';
    } else {
        $stmt = $pdo->prepare('UPDATE users SET name = ?, email = ?, password = ? WHERE id = 1');
        $stmt->execute(['Kaana', 'kaana', $hash]);
        $pdo->exec('DELETE FROM users WHERE id != 1');
    }
    $messages[] = 'Login set to: kaana / Kaana@123';

    $txCount = $pdo->query("SELECT COUNT(*) FROM transactions")->fetchColumn();
    if ($txCount == 0) {
        $pdo->exec("
            INSERT INTO transactions (type, amount, category, description, transaction_date, payment_method, paid_by, created_by) VALUES
            ('income', 50000.00, 'Client Payment', 'Q1 project milestone payment', '2026-06-01', 'Bank Transfer', 'Company', 1),
            ('expense', 2500.00, 'Software', 'Figma annual subscription', '2026-06-02', 'Card', 'Kaana', 1),
            ('expense', 1500.00, 'Marketing', 'LinkedIn ads campaign', '2026-06-03', 'UPI', 'Company', 1),
            ('expense', 800.00, 'Office', 'Office supplies', '2026-06-04', 'Cash', 'Partner', 1),
            ('income', 25000.00, 'Client Payment', 'Consulting retainer', '2026-06-05', 'Bank Transfer', 'Company', 1)
        ");
        $messages[] = 'Sample transactions added.';
    }

} catch (PDOException $e) {
    $errors[] = 'Database error: ' . $e->getMessage();
} catch (Exception $e) {
    $errors[] = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Install — Expense Tracker</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-lg w-full bg-white rounded-xl shadow-sm border p-8">
        <h1 class="text-xl font-bold mb-4">Expense Tracker Installer</h1>

        <?php if ($errors): ?>
        <div class="bg-red-50 text-red-700 p-4 rounded-lg mb-4 text-sm">
            <?php foreach ($errors as $err): ?>
            <p><?= htmlspecialchars($err) ?></p>
            <?php endforeach; ?>
            <p class="mt-2">Update <code class="bg-red-100 px-1 rounded">config/database.php</code> with your Hostinger MySQL credentials first.</p>
        </div>
        <?php endif; ?>

        <?php if ($messages): ?>
        <div class="bg-green-50 text-green-700 p-4 rounded-lg mb-4 text-sm space-y-1">
            <?php foreach ($messages as $msg): ?>
            <p>✓ <?= htmlspecialchars($msg) ?></p>
            <?php endforeach; ?>
        </div>
        <div class="bg-amber-50 text-amber-800 p-4 rounded-lg text-sm space-y-2">
            <p><strong>Important:</strong> Delete <code class="bg-amber-100 px-1 rounded">install.php</code> and <code class="bg-amber-100 px-1 rounded">setup-password.php</code> from your server now.</p>
            <p>Default login:</p>
            <ul class="list-disc list-inside">
                <li>kaana / Kaana@123</li>
            </ul>
            <p class="mt-2">Change passwords after first login!</p>
        </div>
        <a href="login.php" class="inline-block mt-4 px-6 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700">Go to Login</a>
        <?php else: ?>
        <p class="text-sm text-slate-600">Configure database credentials in <code class="bg-slate-100 px-1 rounded">config/database.php</code>, then refresh this page.</p>
        <?php endif; ?>
    </div>
</body>
</html>
