<?php
require 'config.php';
checkCaptcha();

$user = query('SELECT * FROM users WHERE email = ?', [strtolower(input('email'))])->fetch();

if (!$user || !password_verify(input('password'), $user['password_hash'])) {
    respond(['error' => 'Wrong email or password'], 401);
}
if (!$user['is_verified']) respond(['error' => 'Verify your email first'], 403);

$token = bin2hex(random_bytes(32));
query('UPDATE users SET token = ?, token_expires = ? WHERE id = ?',
    [$token, date('Y-m-d H:i:s', time() + 86400), $user['id']]);   // 24 hours

respond(['token' => $token, 'name' => $user['name'], 'role' => $user['role']]);
