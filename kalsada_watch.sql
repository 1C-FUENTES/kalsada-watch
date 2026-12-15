CREATE DATABASE IF NOT EXISTS kalsada_watch
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE kalsada_watch;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(50) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  fullname VARCHAR(100) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reports (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  report_code VARCHAR(30) NOT NULL,
  location VARCHAR(255) NOT NULL,
  description TEXT NULL,
  photo_path VARCHAR(255) NULL,
  status ENUM('Pending', 'Verified', 'In Progress', 'Completed', 'Rejected') NOT NULL DEFAULT 'Pending',
  reported_by VARCHAR(100) NULL,
  assigned_agency VARCHAR(100) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  verified_at DATETIME NULL,
  repair_started_at DATETIME NULL,
  completed_at DATETIME NULL,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_reports_report_code (report_code)
) ENGINE=InnoDB;

INSERT INTO users (username, password_hash, fullname)
VALUES ('admin', '$2y$12$V9K5QPEfV.t7cPR/FNfyEews/zvn/HpMMQ3.ajxNrSuqdhGunj2jW', 'Barangay Administrator')
ON DUPLICATE KEY UPDATE
  password_hash = VALUES(password_hash),
  fullname = VALUES(fullname);

INSERT INTO reports (report_code, location, description, status, reported_by, assigned_agency)
VALUES
  ('RW-2026-001', 'Malaking Ilog Road', 'Large pothole near the barangay hall.', 'Pending', 'Resident', NULL),
  ('RW-2026-002', 'Poblacion Coastal Road', 'Road cracks and damaged shoulder.', 'In Progress', 'Barangay Staff', 'DPWH Mamburao'),
  ('RW-2026-003', 'Sitio Balugo Road', 'Surface damage has been repaired.', 'Completed', 'Resident', 'Municipal Engineering')
ON DUPLICATE KEY UPDATE
  location = VALUES(location),
  description = VALUES(description),
  status = VALUES(status),
  reported_by = VALUES(reported_by),
  assigned_agency = VALUES(assigned_agency);
