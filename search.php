<?php
// Lists available slots. Subject and date are optional filters ('' means any).
require 'config.php';
$user = requireUser('student');

$time = input('time') ?: '00:00';

respond(query('SELECT sl.id, sl.start_time, sl.end_time, u.name AS tutor, u.email AS tutor_email,
        s.name AS subject,
        r.name AS room, r.capacity - COUNT(re.id) AS remaining
    FROM slots sl
    JOIN users u ON u.id = sl.tutor_id
    JOIN subjects s ON s.id = sl.subject_id
    JOIN rooms r ON r.id = sl.room_id
    LEFT JOIN reservations re ON re.slot_id = sl.id
    WHERE (? = '' OR sl.subject_id = ?) AND (? = '' OR DATE(sl.start_time) = ?)
        AND TIME(sl.start_time) >= ?
        AND sl.start_time > ?
        AND NOT EXISTS (          -- hide times that clash with my bookings
            SELECT 1 FROM reservations m JOIN slots ms ON ms.id = m.slot_id
            WHERE m.student_id = ? AND ms.start_time < sl.end_time AND ms.end_time > sl.start_time)
    GROUP BY sl.id
    HAVING remaining > 0
    ORDER BY sl.start_time',
    [input('subject_id'), input('subject_id'), input('date'), input('date'), $time, date('Y-m-d H:i:s'), $user['id']])->fetchAll());