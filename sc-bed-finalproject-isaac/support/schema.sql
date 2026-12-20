CREATE DATABASE IF NOT EXISTS kahuna;
USE kahuna;
CREATE TABLE `users` (
  `id` int PRIMARY KEY NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(255) UNIQUE NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` ENUM ('client', 'admin') NOT NULL DEFAULT 'client',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE `products` (
  `serial_number` varchar(50) PRIMARY KEY NOT NULL,
  `name` varchar(150) NOT NULL,
  `warranty_years` int NOT NULL CHECK (warranty_years > 0)
);
CREATE TABLE `registrations` (
  `id` int PRIMARY KEY NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `serial_number` varchar(50) UNIQUE NOT NULL,
  `purchase_date` date NOT NULL,
  `registered_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE `tokens` (
  `id` int PRIMARY KEY NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL UNIQUE,
  `token_hash` char(64) NOT NULL UNIQUE,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expires_at` datetime NOT NULL
);
-- Foreign key relationships
ALTER TABLE `registrations`
ADD FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
ALTER TABLE `registrations`
ADD FOREIGN KEY (`serial_number`) REFERENCES `products` (`serial_number`);
ALTER TABLE `tokens`
ADD FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;