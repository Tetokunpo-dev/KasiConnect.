-- Database initialization script for KasiConnect
-- CREATE DATABASE IF NOT EXISTS `kasiconnect` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE `kasiconnect`;

-- Drop tables if they exist to allow clean re-import
DROP TABLE IF EXISTS `trade_requests`;
DROP TABLE IF EXISTS `skills`;
DROP TABLE IF EXISTS `users`;

-- Create users table
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `township` VARCHAR(50) NOT NULL,
  `role` ENUM('buyer', 'seller', 'admin') DEFAULT 'buyer',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create skills table
CREATE TABLE `skills` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `title` VARCHAR(100) NOT NULL,
  `category` VARCHAR(50) NOT NULL,
  `description` TEXT NOT NULL,
  `trade_for` VARCHAR(255) NOT NULL,
  `township` VARCHAR(50) NOT NULL,
  `status` VARCHAR(20) DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create trade_requests table
CREATE TABLE `trade_requests` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `skill_id` INT NOT NULL,
  `sender_id` INT NOT NULL,
  `proposed_trade_desc` TEXT NOT NULL,
  `contact_details` VARCHAR(100) NOT NULL,
  `status` VARCHAR(20) DEFAULT 'pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`skill_id`) REFERENCES `skills`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`sender_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert Mock Data
-- Password hashes correspond to 'password123'
INSERT INTO `users` (`id`, `name`, `email`, `password`, `phone`, `township`, `role`) VALUES
(1, 'Sipho Ndlovu', 'sipho@example.com', '$2y$10$wKxNpx.9UkyfN41u16w.K.P8UexfTj2hZzWbVwB0f8pGf8pGf8pGf', '0712345678', 'Soweto', 'seller'),
(2, 'Lerato Mokwena', 'lerato@example.com', '$2y$10$wKxNpx.9UkyfN41u16w.K.P8UexfTj2hZzWbVwB0f8pGf8pGf8pGf', '0823456789', 'Khayelitsha', 'seller'),
(3, 'Thabo Maseko', 'thabo@example.com', '$2y$10$wKxNpx.9UkyfN41u16w.K.P8UexfTj2hZzWbVwB0f8pGf8pGf8pGf', '0634567890', 'Umlazi', 'buyer'),
(4, 'Zanele Khumalo', 'zanele@example.com', '$2y$10$wKxNpx.9UkyfN41u16w.K.P8UexfTj2hZzWbVwB0f8pGf8pGf8pGf', '0745678901', 'Alexandra', 'admin');

INSERT INTO `skills` (`id`, `user_id`, `title`, `category`, `description`, `trade_for`, `township`) VALUES
(1, 1, 'Professional Plumbing Repairs', 'Plumbing', 'I have 8 years of plumbing experience in Soweto. I can fix household leaks, install pipes, repair geysers, and clear blocked drains. High quality work guaranteed!', 'Sewing and clothes mending for my children', 'Soweto'),
(2, 2, 'Computer Literacy & Coding Basics', 'Education & Tutoring', 'I offer basic computer literacy classes, including Word, Excel, and an introduction to HTML/CSS for school students. Perfect for grades 8-12.', 'Baking lessons or fresh custom-made cakes', 'Khayelitsha'),
(3, 3, 'Electrical Wiring & DB Boards', 'Electrical', 'Qualified electrician available for electrical wiring, installing lights, switches, and repairing DB board issues safely. I cover Umlazi and surrounding areas.', 'Maths tutoring for my grade 10 son', 'Umlazi'),
(4, 4, 'Custom Dressmaking & Hair Braiding', 'Sewing & Fashion', 'I can make traditional dresses (Shweshwe), adjust uniforms, and do neat hair braiding (box braids, cornrows). Located in Alex, very flexible.', 'Basic home electricity repair / fixing a socket', 'Alexandra'),
(5, 1, 'Bricklaying & Plastering', 'Construction', 'Professional bricklaying, wall construction, and smooth plastering. Let me help you build your backroom or extend your garage.', 'Car service / mechanical repair', 'Soweto');

INSERT INTO `trade_requests` (`id`, `skill_id`, `sender_id`, `proposed_trade_desc`, `contact_details`) VALUES
(1, 1, 4, 'Hey Sipho! I can sew two custom outfits/dresses for your kids in exchange for you fixing my kitchen sink leakage.', 'Call or WhatsApp Zanele at 0745678901'),
(2, 4, 3, 'Hi Zanele, I see you need home electricity repair. I can fix your wall socket and install a light fixture in exchange for some hair braiding for my sister.', 'Call Thabo on 0634567890');
