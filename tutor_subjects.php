<?php
// A tutor adds, removes or lists the subjects they support.
require 'config.php';
$user = requireUser('tutor');
$action = input('action');

if ($action === 'add') {
    // IGNORE: adding the same subject twice does nothing
    query('INSERT IGNORE INTO tutor_subjects VALUES (?, ?)', [$user['id'], input('subject_id')]);
}
if ($action === 'remove') {
    query('DELETE FROM tutor_subjects WHERE tutor_id = ? AND subject_id = ?',
        [$user['id'], input('subject_id')]);
}

// Always answer with the current list
respond(query('SELECT s.id, s.name FROM tutor_subjects t
    JOIN subjects s ON s.id = t.subject_id WHERE t.tutor_id = ?', [$user['id']])->fetchAll());
