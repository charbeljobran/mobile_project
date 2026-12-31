<?php
// Lists for the dropdowns in the app.
require 'config.php';
requireUser();

respond([
    'subjects' => query('SELECT * FROM subjects')->fetchAll(),
    'rooms'    => query('SELECT * FROM rooms')->fetchAll(),
]);
