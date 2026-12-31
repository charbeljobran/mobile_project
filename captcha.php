<?php
require 'config.php';

$a = random_int(1, 9);
$b = random_int(1, 9);
query('INSERT INTO captchas (answer, expires_at) VALUES (?, ?)',
    [$a + $b, date('Y-m-d H:i:s', time() + 300)]);

respond(['captcha_id' => $db->lastInsertId(), 'question' => "$a + $b = ?"]);
