<?php
/**
 * One-time utility: generate password hashes for new users.
 * DELETE THIS FILE after setup on production!
 */
if (php_sapi_name() !== 'cli') {
    die('Run from command line only: php setup-password.php "your-password"');
}

$password = $argv[1] ?? 'password123';
echo password_hash($password, PASSWORD_DEFAULT) . PHP_EOL;
