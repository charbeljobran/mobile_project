<?php
// A student books a slot.
require 'config.php';
$user = requireUser('student');
$id = (int)input('slot_id');

$db->beginTransaction();
// Lock the student and the slot, so the last seat can't be booked twice
query('SELECT id FROM users WHERE id = ? FOR UPDATE', [$user['id']]);
$slot = query('SELECT * FROM slots WHERE id = ? FOR UPDATE', [$id])->fetch();

if (!$slot || $slot['start_time'] <= date('Y-m-d H:i:s')) {
    respond(['error' => 'Slot not available'], 404);
}

// Rule: a student can't have overlapping sessions
$clash = query('SELECT 1 FROM reservations re JOIN slots sl ON sl.id = re.slot_id
    WHERE re.student_id = ? AND sl.start_time < ? AND sl.end_time > ?',
    [$user['id'], $slot['end_time'], $slot['start_time']])->fetch();
if ($clash) respond(['error' => 'You already have a session at this time'], 409);

// Rule: never more students than the room holds
$booked = query('SELECT COUNT(*) FROM reservations WHERE slot_id = ?', [$id])->fetchColumn();
$capacity = query('SELECT capacity FROM rooms WHERE id = ?', [$slot['room_id']])->fetchColumn();
if ($booked >= $capacity) respond(['error' => 'Room is full'], 409);

query('INSERT INTO reservations (slot_id, student_id) VALUES (?, ?)', [$id, $user['id']]);
$db->commit();
respond(['message' => 'Reserved']);
