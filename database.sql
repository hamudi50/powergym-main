CREATE DATABASE IF NOT EXISTS powergym
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE powergym;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(30) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'user',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS plans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    price DECIMAL(8,2) NOT NULL,
    duration_days INT NOT NULL DEFAULT 30,
    description TEXT NULL
);

CREATE TABLE IF NOT EXISTS services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL UNIQUE,
    icon VARCHAR(20) NOT NULL,
    description VARCHAR(255) NOT NULL
);

CREATE TABLE IF NOT EXISTS trainers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    code VARCHAR(10) NOT NULL,
    specialty VARCHAR(50) NOT NULL,
    specialty_label VARCHAR(100) NOT NULL,
    experience VARCHAR(50) NOT NULL,
    classes_per_week VARCHAR(50) NOT NULL,
    certification VARCHAR(150) NULL,
    organization VARCHAR(100) NULL,
    cert_year INT NULL
);

CREATE TABLE IF NOT EXISTS classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_name VARCHAR(100) NOT NULL,
    class_type VARCHAR(50) NOT NULL,
    day_name VARCHAR(30) NOT NULL,
    class_time VARCHAR(30) NOT NULL,
    trainer_name VARCHAR(100) NOT NULL,
    spots INT NOT NULL DEFAULT 10,
    UNIQUE KEY unique_class_slot (class_name, day_name, class_time)
);

CREATE TABLE IF NOT EXISTS subscriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    plan_id INT NOT NULL,
    preferred_trainer VARCHAR(100) NULL,
    fitness_goal VARCHAR(100) NOT NULL,
    health_notes TEXT NULL,
    gender VARCHAR(10) NOT NULL,
    age INT NOT NULL,
    birthdate DATE NULL,
    start_date DATE NOT NULL,
    newsletter TINYINT(1) NOT NULL DEFAULT 0,
    status VARCHAR(20) NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (plan_id) REFERENCES plans(id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    subscription_id INT NOT NULL,
    user_id INT NOT NULL,
    amount DECIMAL(8,2) NOT NULL,
    payment_method VARCHAR(50) NOT NULL,
    payment_status VARCHAR(20) NOT NULL DEFAULT 'paid',
    payment_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (subscription_id) REFERENCES subscriptions(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

INSERT IGNORE INTO plans (name, price, duration_days, description) VALUES
('Basic', 25.00, 30, 'Access to all gym equipment and locker room.'),
('Pro', 45.00, 30, 'All Basic benefits plus group classes and trainer guidance.'),
('Elite', 75.00, 30, 'All Pro benefits plus personal coaching and priority booking.');

INSERT IGNORE INTO services (title, icon, description) VALUES
('Weight Training', 'WT', 'Full equipment room for all levels.'),
('Yoga', 'YG', 'Relax your body and mind.'),
('Boxing', 'BX', 'Learn technique and build strength.'),
('Cycling', 'CY', 'Indoor cycling for cardio fitness.');

INSERT IGNORE INTO trainers (name, code, specialty, specialty_label, experience, classes_per_week, certification, organization, cert_year) VALUES
('Ahmed Ali', 'AA', 'strength', 'Strength Training', '6 years', '12/week', 'Certified Strength & Conditioning Specialist', 'NSCA', 2019),
('Sara Hassan', 'SH', 'yoga', 'Yoga & Pilates', '5 years', '8/week', 'Registered Yoga Teacher (RYT-500)', 'Yoga Alliance', 2020),
('Omar Khalid', 'OK', 'cardio', 'Cardio & HIIT', '4 years', '10/week', 'ACSM Certified Personal Trainer', 'ACSM', 2021),
('Kareem Saad', 'KS', 'boxing', 'Boxing', '7 years', '6/week', 'USA Boxing Certified Coach', 'USA Boxing', 2018),
('Lina Farhan', 'LF', 'cycling', 'Indoor Cycling', '3 years', '8/week', 'Spinning Certified Instructor', 'Mad Dogg Athletics', 2022);

INSERT IGNORE INTO classes (class_name, class_type, day_name, class_time, trainer_name, spots) VALUES
('Morning Weights', 'strength', 'Sunday', '7:00 AM', 'Ahmed Ali', 12),
('Yoga Flow', 'yoga', 'Sunday', '9:00 AM', 'Sara Hassan', 3),
('HIIT Cardio', 'cardio', 'Monday', '6:00 AM', 'Omar Khalid', 2),
('Boxing Basics', 'boxing', 'Monday', '6:00 PM', 'Kareem Saad', 8),
('Spin Class', 'cycling', 'Tuesday', '7:30 AM', 'Lina Farhan', 10),
('Power Lifting', 'strength', 'Wednesday', '5:00 PM', 'Ahmed Ali', 6),
('Pilates Core', 'yoga', 'Wednesday', '8:00 AM', 'Sara Hassan', 9),
('Zumba Dance', 'cardio', 'Thursday', '7:00 PM', 'Lina Farhan', 4),
('Advanced Boxing', 'boxing', 'Thursday', '5:00 PM', 'Kareem Saad', 7),
('Weekend Cycling', 'cycling', 'Friday', '9:00 AM', 'Lina Farhan', 1);
