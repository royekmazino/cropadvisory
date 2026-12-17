-- Migration: user accounts for existing databases.
-- For a FRESH install, database.sql already includes these tables/columns.
-- Run once on an existing cropadvisory_db:
--   mysql -u root -p cropadvisory_db < database_auth.sql

CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(100) DEFAULT '',
  username      VARCHAR(30)  NOT NULL UNIQUE,
  email         VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,   -- password_hash() output only, never plaintext
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_users_username (username)
) ENGINE=InnoDB;

ALTER TABLE advisory_records
  ADD COLUMN user_id INT UNSIGNED DEFAULT NULL AFTER crop_id,
  ADD INDEX idx_advisory_user (user_id),
  ADD CONSTRAINT fk_advisory_user FOREIGN KEY (user_id) REFERENCES users(id)
    ON UPDATE CASCADE ON DELETE SET NULL;
