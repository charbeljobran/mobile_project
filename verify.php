<?php
require 'config.php';

$done = query('UPDATE users SET is_verified = 1, verify_code = NULL WHERE email = ? AND verify_code = ?',
    [strtolower(input('email')), input('code')])->rowCount();

if (!$done) respond(['error' => 'Wrong code'], 400);
respond(['message' => 'Account verified, you can log in']);
