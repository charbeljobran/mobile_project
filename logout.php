<?php
require 'config.php';
$user = requireUser();
query('UPDATE users SET token = NULL, token_expires = NULL WHERE id = ?', [$user['id']]);
respond(['message' => 'Logged out']);
