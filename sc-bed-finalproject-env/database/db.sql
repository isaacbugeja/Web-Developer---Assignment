CREATE DATABASE IF NOT EXISTS kahuna;
USE kahuna;
CREATE TABLE IF NOT EXISTS `Users` (
    `id` int PRIMARY KEY AUTO_INCREMENT,
    `first_name` varchar(100) NOT NULL,
    `last_name` varchar(100) NOT NULL,
    `email` varchar(255) UNIQUE NOT NULL,
    `password_hash` varchar(255) NOT NULL,
    `role` enum('client', 'admin') NOT NULL DEFAULT 'client',
    `created_at` datetime DEFAULT (now())
);
CREATE TABLE IF NOT EXISTS `Products` (
    `id` int PRIMARY KEY AUTO_INCREMENT,
    `serial_number` varchar(50) UNIQUE NOT NULL,
    `product_name` varchar(255) NOT NULL,
    `warranty_years` int NOT NULL
);
CREATE TABLE IF NOT EXISTS `RegisteredProducts` (
    `id` int PRIMARY KEY AUTO_INCREMENT,
    `user_id` int NOT NULL,
    `product_id` int UNIQUE NOT NULL,
    `purchase_date` date NOT NULL,
    `registered_at` datetime DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `Users` (`id`),
    FOREIGN KEY (`product_id`) REFERENCES `Products` (`id`)
);