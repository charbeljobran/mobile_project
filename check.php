<?php
// Temporary test page. Delete it once everything works.
header('Content-Type: text/plain');

foreach (['DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USERNAME', 'DB_PASSWORD', 'BREVO_KEY', 'SENDER_EMAIL'] as $name) {
    echo "$name: " . (getenv($name) ? 'set' : 'MISSING') . "\n";
}
echo 'pdo_mysql: ' . (extension_loaded('pdo_mysql') ? 'yes' : 'NO') . "\n";
echo 'curl: ' . (extension_loaded('curl') ? 'yes' : 'NO') . "\n";
echo 'ca.pem in project: ' . (file_exists(__DIR__ . '/ca.pem') ? 'yes (delete it)' : 'no') . "\n";

try {
    $db = new PDO('mysql:host=' . getenv('DB_HOST') . ';port=' . getenv('DB_PORT') . ';dbname=' . getenv('DB_NAME'),
        getenv('DB_USERNAME'), getenv('DB_PASSWORD'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    echo "Database: connected\n";
    echo 'Tables: ' . implode(', ', $db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN)) . "\n";
} catch (Throwable $e) {
    echo 'Database error: ' . $e->getMessage() . "\n";
}
