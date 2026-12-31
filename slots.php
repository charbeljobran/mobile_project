<?php
// A tutor lists, creates, updates or deletes time slots.
require 'config.php';
$user = requireUser('tutor');
$action = input('action');
$id = (int)input('id');   // slot id (for update and delete)

// Stops the request if the text is not like 2027-01-05 14:00
function readTime($key) {
    $text = input($key);
    $d = DateTime::createFromFormat('Y-m-d H:i', $text);
    if (!$d || $d->format('Y-m-d H:i') !== $text) respond(['error' => 'Invalid date or time'], 400);
    return $text . ':00';
}

if (in_array($action, ['create', 'update', 'delete'])) {
    $db->beginTransaction();   // all steps happen together, or not at all
    // Lock the tutor so two requests can't run at the same moment
    query('SELECT id FROM users WHERE id = ? FOR UPDATE', [$user['id']]);

    if ($action !== 'create') {
        // The slot must be yours and have no bookings
        $slot = query('SELECT id FROM slots WHERE id = ? AND tutor_id = ? FOR UPDATE',
            [$id, $user['id']])->fetch();
        if (!$slot) respond(['error' => 'Slot not found'], 404);
        if (query('SELECT COUNT(*) FROM reservations WHERE slot_id = ?', [$id])->fetchColumn() > 0) {
            respond(['error' => 'This slot is already booked'], 409);
        }
    }

    if ($action === 'delete') {
        query('DELETE FROM slots WHERE id = ?', [$id]);
    } else {
        $subject = (int)input('subject_id');
        $room = (int)input('room_id');
        $start = readTime('start_time');
        $end = readTime('end_time');

        if ($start >= $end || $start <= date('Y-m-d H:i:s')) {
            respond(['error' => 'Choose a future time that ends after it starts'], 400);
        }
        if (!query('SELECT 1 FROM tutor_subjects WHERE tutor_id = ? AND subject_id = ?',
            [$user['id'], $subject])->fetch()) {
            respond(['error' => 'Add this subject to your list first'], 400);
        }
        // Lock the room too
        if (!query('SELECT id FROM rooms WHERE id = ? FOR UPDATE', [$room])->fetch()) {
            respond(['error' => 'Room not found'], 404);
        }
        // Overlap: the other slot starts before we end AND ends after we start
        $clash = query('SELECT id FROM slots WHERE (tutor_id = ? OR room_id = ?)
            AND start_time < ? AND end_time > ? AND id <> ?',
            [$user['id'], $room, $end, $start, $action === 'update' ? $id : 0])->fetch();
        if ($clash) respond(['error' => 'You or the room are busy at this time'], 409);

        if ($action === 'create') {
            query('INSERT INTO slots (tutor_id, subject_id, room_id, start_time, end_time)
                VALUES (?, ?, ?, ?, ?)', [$user['id'], $subject, $room, $start, $end]);
        } else {
            query('UPDATE slots SET subject_id = ?, room_id = ?, start_time = ?, end_time = ?
                WHERE id = ?', [$subject, $room, $start, $end, $id]);
        }
    }
    $db->commit();   // save
}

// Always answer with my slots and who booked them
respond(query("SELECT sl.*, s.name AS subject, r.name AS room, r.capacity,
        COUNT(u.id) AS booked, GROUP_CONCAT(u.name SEPARATOR ', ') AS students
    FROM slots sl
    JOIN subjects s ON s.id = sl.subject_id
    JOIN rooms r ON r.id = sl.room_id
    LEFT JOIN reservations re ON re.slot_id = sl.id
    LEFT JOIN users u ON u.id = re.student_id
    WHERE sl.tutor_id = ?
    GROUP BY sl.id ORDER BY sl.start_time", [$user['id']])->fetchAll());
