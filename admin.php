<?php
// Everything the admin screens need.
require 'config.php';
requireUser('admin');
$now = date('Y-m-d H:i:s');

// All tutors and their slots (a tutor with no slots still shows)
$tutors = query("SELECT u.id, u.name, u.email, sl.start_time, sl.end_time
    FROM users u LEFT JOIN slots sl ON sl.tutor_id = u.id
    WHERE u.role = 'tutor' AND u.is_verified = 1
    ORDER BY u.name, sl.start_time")->fetchAll();

// All reservations; active = 1 means it has not ended yet
$reservations = query('SELECT st.name AS student, t.name AS tutor, sl.start_time,
        sl.end_time > ? AS active
    FROM reservations re
    JOIN slots sl ON sl.id = re.slot_id
    JOIN users st ON st.id = re.student_id
    JOIN users t ON t.id = sl.tutor_id
    ORDER BY sl.start_time DESC', [$now])->fetchAll();

// Chart: how many students each tutor has helped (finished sessions)
$top = query('SELECT t.name, COUNT(DISTINCT re.student_id) AS students_helped
    FROM reservations re
    JOIN slots sl ON sl.id = re.slot_id
    JOIN users t ON t.id = sl.tutor_id
    WHERE sl.end_time <= ?
    GROUP BY t.id ORDER BY students_helped DESC LIMIT 5', [$now])->fetchAll();

respond(['tutors' => $tutors, 'reservations' => $reservations, 'top' => $top]);
