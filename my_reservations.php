<?php
// A student's upcoming and past sessions.
require 'config.php';
$user = requireUser('student');

$rows = query('SELECT sl.id, sl.start_time, sl.end_time, s.name AS subject,
        u.name AS tutor, r.name AS room
    FROM reservations re
    JOIN slots sl ON sl.id = re.slot_id
    JOIN subjects s ON s.id = sl.subject_id
    JOIN users u ON u.id = sl.tutor_id
    JOIN rooms r ON r.id = sl.room_id
    WHERE re.student_id = ? ORDER BY sl.start_time', [$user['id']])->fetchAll();

$upcoming = [];
$past = [];
foreach ($rows as $row) {
    if ($row['end_time'] > date('Y-m-d H:i:s')) $upcoming[] = $row;
    else $past[] = $row;
}
respond(['upcoming' => $upcoming, 'past' => $past]);
