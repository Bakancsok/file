-- FileShare Platform Database - Univerzális verzió
-- Először válaszd ki az adatbázisod phpMyAdmin-ban, aztán importáld!

CREATE TABLE `settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
);

-- Alapértelmezett beállítások
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('admin_password', '$2y$10$eWq0v6YNvGZ5pYPj8yK1FOH/XJvDOq3r0z4OHw8KqUt5j0vKxaXYS'), //123456
('max_file_size', '2048'),
('storage_hours', '48'),
('client_email', 'info@example.com'),
('smtp_host', 'smtp.gmail.com'),
('smtp_port', '587'),
('smtp_username', ''),
('smtp_password', ''),
('smtp_from_email', ''),
('smtp_from_name', 'FileShare Platform'),
('ftp_host', ''),
('ftp_username', ''),
('ftp_password', ''),
('ftp_port', '21'),
('ftp_path', '/uploads'),
('encryption_key', '');

CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `last_login` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
);

CREATE TABLE `uploads` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `upload_token` varchar(64) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `user_type` enum('staff','client') NOT NULL,
  `sender_email` varchar(255) DEFAULT NULL,
  `recipient_email` varchar(255) NOT NULL,
  `message` text,
  `file_count` int(11) DEFAULT 0,
  `total_size` bigint(20) DEFAULT 0,
  `download_count` int(11) DEFAULT 0,
  `expires_at` timestamp NOT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `ip_address` varchar(45) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `upload_token` (`upload_token`),
  KEY `expires_at` (`expires_at`),
  KEY `user_id` (`user_id`)
);

CREATE TABLE `files` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `upload_id` int(11) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `encrypted_name` varchar(255) NOT NULL,
  `file_size` bigint(20) NOT NULL,
  `mime_type` varchar(100) DEFAULT NULL,
  `ftp_path` varchar(500) DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `upload_id` (`upload_id`)
);

CREATE TABLE `activity_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `action_type` varchar(50) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `upload_id` int(11) DEFAULT NULL,
  `description` text,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `created_at` (`created_at`)
);