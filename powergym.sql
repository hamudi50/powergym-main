CREATE DATABASE IF NOT EXISTS powergym
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE powergym;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'user'
);

CREATE TABLE IF NOT EXISTS plans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    price DECIMAL(8,2) NOT NULL,
    duration_days INT NOT NULL DEFAULT 30,
    description TEXT NULL
);

CREATE TABLE IF NOT EXISTS classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL,
    category VARCHAR(50) NOT NULL,
    schedule_time VARCHAR(100) NOT NULL,
    trainer_name VARCHAR(100) NOT NULL,
    UNIQUE KEY unique_class (title, schedule_time)
);

CREATE TABLE IF NOT EXISTS subscriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    plan_id INT NOT NULL,
    fitness_goal VARCHAR(100) NOT NULL,
    payment_method VARCHAR(50) NOT NULL,
    amount DECIMAL(8,2) NOT NULL,
    start_date DATE NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'active',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (plan_id) REFERENCES plans(id) ON DELETE RESTRICT
);

INSERT IGNORE INTO plans (name, price, duration_days, description) VALUES
('Basic', 25.00, 30, 'Access to all gym equipment and locker room.'),
('Pro', 45.00, 30, 'All Basic benefits plus group classes and trainer guidance.'),
('Elite', 75.00, 30, 'All Pro benefits plus personal coaching and priority booking.');

INSERT IGNORE INTO classes (title, category, schedule_time, trainer_name) VALUES
('Morning Weights', 'strength', 'Sunday - 7:00 AM', 'Ahmed Ali'),
('Yoga Flow', 'yoga', 'Sunday - 9:00 AM', 'Sara Hassan'),
('HIIT Cardio', 'cardio', 'Monday - 6:00 AM', 'Omar Khalid'),
('Boxing Basics', 'boxing', 'Monday - 6:00 PM', 'Kareem Saad'),
('Spin Class', 'cycling', 'Tuesday - 7:30 AM', 'Lina Farhan'),
('Power Lifting', 'strength', 'Wednesday - 5:00 PM', 'Ahmed Ali');
