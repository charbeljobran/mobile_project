-- Peer Tutoring App - database tables (MySQL)
-- Run this inside your online database.

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('student', 'tutor', 'admin') NOT NULL DEFAULT 'student',
    is_verified TINYINT(1) NOT NULL DEFAULT 0,
    verify_code VARCHAR(6),
    token VARCHAR(64),
    token_expires DATETIME          -- login time + 24 hours
);

CREATE TABLE captchas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    answer INT NOT NULL,
    expires_at DATETIME NOT NULL
);

CREATE TABLE subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE tutor_subjects (
    tutor_id INT NOT NULL,
    subject_id INT NOT NULL,
    PRIMARY KEY (tutor_id, subject_id),
    FOREIGN KEY (tutor_id) REFERENCES users(id),
    FOREIGN KEY (subject_id) REFERENCES subjects(id)
);

CREATE TABLE rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    capacity INT NOT NULL
);

CREATE TABLE slots (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tutor_id INT NOT NULL,
    subject_id INT NOT NULL,
    room_id INT NOT NULL,
    start_time DATETIME NOT NULL,
    end_time DATETIME NOT NULL,
    FOREIGN KEY (tutor_id) REFERENCES users(id),
    FOREIGN KEY (subject_id) REFERENCES subjects(id),
    FOREIGN KEY (room_id) REFERENCES rooms(id)
);

CREATE TABLE reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    slot_id INT NOT NULL,
    student_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (slot_id, student_id),   -- no booking the same slot twice
    FOREIGN KEY (slot_id) REFERENCES slots(id),
    FOREIGN KEY (student_id) REFERENCES users(id)
);

-- Starting data
INSERT INTO subjects (name) VALUES ('Math'), ('Programming'), ('Physics'), ('Database');
INSERT INTO rooms (name, capacity) VALUES ('Room A', 5), ('Room B', 10), ('Room C', 3);

-- To make an admin: register in the app, then run:
-- UPDATE users SET role = 'admin', is_verified = 1 WHERE email = 'your@email.com';
