<?php
// Included by every API file.
// Passwords come from secrets.php if it exists, otherwise from Wasmer's secrets.
if (file_exists(__DIR__ . '/secrets.php')) {
    require __DIR__ . '/secrets.php';
} else {
    // Wasmer fills in the DB_ values itself when you add its MySQL database.
    foreach (['DB_HOST', 'DB_PORT', 'DB_NAME', 'SENDER_EMAIL'] as $name) {
        define($name, getenv($name));
    }
    // Accept either spelling of the key's name
    define('BREVO_KEY', getenv('BREVO_KEY') ?: getenv('Brevo_key'));
    define('DB_USER', getenv('DB_USERNAME'));
    define('DB_PASS', getenv('DB_PASSWORD'));
}
date_default_timezone_set('Asia/Beirut');
header('Content-Type: application/json');

// Lets the app running in Chrome call this API.
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, X-Token');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
// Chrome first sends an OPTIONS request to ask permission
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') exit;

// Send a JSON answer and stop.
function respond($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data);
    exit;
}

set_exception_handler(function ($e) {
    error_log($e->getMessage());
    // TEMPORARY: shows the real error, remove after fixing
    respond(['error' => 'Server error: ' . $e->getMessage()], 500);
});

// Connect to MySQL. SSL is used only if a ca.pem file is there.
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];
if (file_exists(__DIR__ . '/ca.pem')) $options[PDO::MYSQL_ATTR_SSL_CA] = __DIR__ . '/ca.pem';

$db = new PDO(
    'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
    DB_USER, DB_PASS, $options
);

// Run a query safely (prepared statement).
function query($sql, $params = []) {
    global $db;
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

// Read the JSON body sent by the app.
function input($key) {
    static $body = null;
    if ($body === null) $body = json_decode(file_get_contents('php://input'), true) ?: [];
    return trim((string)($body[$key] ?? ''));
}

// Each CAPTCHA can be used only once.
function checkCaptcha() {
    $id = input('captcha_id');
    $row = query('SELECT * FROM captchas WHERE id = ?', [$id])->fetch();
    $deleted = query('DELETE FROM captchas WHERE id = ?', [$id])->rowCount();
    if (!$row || !$deleted || $row['expires_at'] < date('Y-m-d H:i:s')
        || input('captcha_answer') !== (string)$row['answer']) {
        respond(['error' => 'Wrong or expired CAPTCHA'], 400);
    }
}

// Use in protected files: $user = requireUser('student');
function requireUser($role = null) {
    $token = $_SERVER['HTTP_X_TOKEN'] ?? '';
    $user = query('SELECT id, name, email, role FROM users WHERE token = ? AND token_expires > ?',
        [$token, date('Y-m-d H:i:s')])->fetch();
    if (!$user) respond(['error' => 'Please log in again'], 401);
    if ($role && $user['role'] !== $role) respond(['error' => 'Not allowed'], 403);
    return $user;
}