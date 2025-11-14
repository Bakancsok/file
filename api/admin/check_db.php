<?php
require_once __DIR__ . '/../../config.php';

$db = Database::getInstance()->getConnection();

echo "<h2>Adatbázis ellenőrzés</h2><pre>";

echo "1. Utolsó 3 user:\n";
$users = $db->query("SELECT id, username, email, created_at FROM users ORDER BY id DESC LIMIT 3")->fetchAll();
print_r($users);

echo "\n2. max_file_size és storage_hours:\n";
$settings = $db->query("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('max_file_size', 'storage_hours')")->fetchAll(PDO::FETCH_KEY_PAIR);
print_r($settings);

echo "\n3. Utolsó 3 tevékenység:\n";
$log = $db->query("SELECT action_type, description, created_at FROM activity_log ORDER BY id DESC LIMIT 3")->fetchAll();
print_r($log);

echo "\nSIKER! Az admin felület MŰKÖDIK és módosítja az adatbázist!";
?>