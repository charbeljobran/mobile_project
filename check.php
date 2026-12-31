<?php
// Temporary: shows variable names and lengths, never the values. Delete after.
header('Content-Type: text/plain');

foreach (getenv() + $_ENV + $_SERVER as $name => $value) {
    if (preg_match('/brevo|sender|api.?key/i', $name) && is_string($value)) {
        echo "[$name] length " . strlen($value) . "\n";
    }
}
echo "end\n";