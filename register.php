<?php
require 'config.php';
checkCaptcha();

$name = input('name');
$email = strtolower(input('email'));
$password = input('password');
$role = input('role') === 'tutor' ? 'tutor' : 'student';   // nobody can register as admin

if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
    respond(['error' => 'Enter a name, a valid email and a password of 6+ characters'], 400);
}

$old = query('SELECT is_verified FROM users WHERE email = ?', [$email])->fetch();
if ($old && $old['is_verified']) respond(['error' => 'Email already registered'], 409);

$code = (string)random_int(100000, 999999);
// New account, or replace one that was never verified.
query('INSERT INTO users (name, email, password_hash, role, verify_code) VALUES (?, ?, ?, ?, ?)
       ON DUPLICATE KEY UPDATE name = VALUES(name), password_hash = VALUES(password_hash),
       role = VALUES(role), verify_code = VALUES(verify_code)',
    [$name, $email, password_hash($password, PASSWORD_DEFAULT), $role, $code]);

// Email the code using Brevo.
$ch = curl_init('https://api.brevo.com/v3/smtp/email');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['api-key: ' . trim(BREVO_KEY), 'Content-Type: application/json'],
    CURLOPT_POSTFIELDS => json_encode([
        'sender' => ['name' => 'Peer Tutoring', 'email' => SENDER_EMAIL],
        'to' => [['email' => $email]],
        'subject' => 'Your verification code',
        'textContent' => "Your code is $code",
    ]),
]);
$reply = curl_exec($ch);
if (curl_getinfo($ch, CURLINFO_HTTP_CODE) !== 201) {
    // details is temporary, to see why it failed
    respond(['error' => 'Could not send the email, try again',
        'details' => $reply ?: curl_error($ch),
        // temporary: shows only the key's first 8 characters and length
        'key_start' => substr(trim(BREVO_KEY), 0, 8),
        'key_length' => strlen(trim(BREVO_KEY))], 502);
}

respond(['message' => 'Check your email for the code']);