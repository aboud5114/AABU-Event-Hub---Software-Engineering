CREATE DATABASE IF NOT EXISTS aabu_event_hub
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE aabu_event_hub;

CREATE TABLE IF NOT EXISTS users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(80) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('Admin', 'Student') NOT NULL DEFAULT 'Student',
    full_name VARCHAR(150) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS events (
    id_event INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    category VARCHAR(100) NOT NULL,
    event_date DATETIME NOT NULL,
    location VARCHAR(200) NOT NULL,
    capacity INT NOT NULL,
    seats_left INT NOT NULL,
    CONSTRAINT chk_event_capacity CHECK (capacity > 0),
    CONSTRAINT chk_event_seats CHECK (seats_left >= 0 AND seats_left <= capacity)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS registrations (
    id_reg INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NOT NULL,
    id_event INT NOT NULL,
    status ENUM('Confirmed', 'Cancelled') NOT NULL DEFAULT 'Confirmed',
    registered_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_user_event UNIQUE (id_user, id_event),
    CONSTRAINT fk_reg_user FOREIGN KEY (id_user)
        REFERENCES users(id_user) ON DELETE CASCADE,
    CONSTRAINT fk_reg_event FOREIGN KEY (id_event)
        REFERENCES events(id_event) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ratings (
    id_rating INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NOT NULL,
    id_event INT NOT NULL,
    score TINYINT NOT NULL,
    comment VARCHAR(1000) NULL,
    rating_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_rating_user_event UNIQUE (id_user, id_event),
    CONSTRAINT chk_rating_score CHECK (score BETWEEN 1 AND 5),
    CONSTRAINT fk_rating_user FOREIGN KEY (id_user)
        REFERENCES users(id_user) ON DELETE CASCADE,
    CONSTRAINT fk_rating_event FOREIGN KEY (id_event)
        REFERENCES events(id_event) ON DELETE CASCADE
) ENGINE=InnoDB;

