-- Создание базы данных (если ее еще нет)
CREATE DATABASE IF NOT EXISTS event_booking
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE event_booking;

-- Таблица пользователей
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  email VARCHAR(255) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Таблица мероприятий
CREATE TABLE IF NOT EXISTS events (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  description TEXT,
  event_date DATETIME NOT NULL,
  location VARCHAR(255) NOT NULL,
  total_seats INT NOT NULL,
  available_seats INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Таблица бронирований
CREATE TABLE IF NOT EXISTS bookings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  event_id INT NOT NULL,
  customer_name VARCHAR(255) NOT NULL,
  customer_email VARCHAR(255) NOT NULL,
  seats INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_bookings_event
    FOREIGN KEY (event_id) REFERENCES events (id)
    ON DELETE CASCADE
) ENGINE=InnoDB;

-- Примеры мероприятий
INSERT INTO events (title, description, event_date, location, total_seats, available_seats)
VALUES
('Концерт местной группы', 'Живой концерт рок-группы из нашего города.', DATE_ADD(NOW(), INTERVAL 7 DAY), 'Дом культуры', 100, 100),
('Лекция по веб-программированию', 'Разговор о современных веб-технологиях.', DATE_ADD(NOW(), INTERVAL 14 DAY), 'Университет, ауд. 201', 50, 50),
('Фестиваль уличной еды', 'Городской фестиваль с участием локальных кафе и ресторанов.', DATE_ADD(NOW(), INTERVAL 30 DAY), 'Центральная площадь', 200, 200);
