-- Feature migration for existing databases (run once):
--   mysql -u root -p cropadvisory_db < database_features.sql
-- Fresh installs: database.sql already contains these definitions.

-- Account profile/location/role ------------------------------------------
ALTER TABLE users
  ADD COLUMN role      ENUM('farmer','technician','admin') NOT NULL DEFAULT 'farmer' AFTER email,
  ADD COLUMN phone     VARCHAR(30)  DEFAULT '',
  ADD COLUMN province  VARCHAR(80)  DEFAULT '',
  ADD COLUMN city      VARCHAR(80)  DEFAULT '',
  ADD COLUMN barangay  VARCHAR(80)  DEFAULT '';

-- Advisory farm + location -----------------------------------------------
ALTER TABLE advisory_records
  ADD COLUMN farm_id  INT UNSIGNED DEFAULT NULL AFTER user_id,
  ADD COLUMN province VARCHAR(80) DEFAULT '',
  ADD COLUMN city     VARCHAR(80) DEFAULT '',
  ADD COLUMN barangay VARCHAR(80) DEFAULT '';

-- Multiple farms per account ----------------------------------------------
CREATE TABLE IF NOT EXISTS farms (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  name       VARCHAR(100) NOT NULL,
  province   VARCHAR(80) DEFAULT '',
  city       VARCHAR(80) DEFAULT '',
  barangay   VARCHAR(80) DEFAULT '',
  soil_type  ENUM('loamy','clay','sandy','clay_loam') NOT NULL DEFAULT 'loamy',
  season     ENUM('wet','dry','transition') NOT NULL DEFAULT 'dry',
  water_availability ENUM('low','medium','high') NOT NULL DEFAULT 'medium',
  area_ha    DECIMAL(8,2) NOT NULL DEFAULT 1.00,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_farm_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE,
  INDEX idx_farm_user (user_id)
) ENGINE=InnoDB;
ALTER TABLE advisory_records
  ADD CONSTRAINT fk_advisory_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON UPDATE CASCADE ON DELETE SET NULL;

-- Crop growth tracker -------------------------------------------------------
CREATE TABLE IF NOT EXISTS growth_logs (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id             INT UNSIGNED NOT NULL,
  farm_id             INT UNSIGNED DEFAULT NULL,
  crop_code           VARCHAR(20) NOT NULL,
  growth_stage        ENUM('seedling','vegetative','flowering','fruiting') NOT NULL,
  activity            ENUM('planting','fertilizing','spraying','weeding','irrigation','harvest','other') NOT NULL DEFAULT 'other',
  log_date            DATE NOT NULL,
  input_material      VARCHAR(120) DEFAULT '',
  input_amount        VARCHAR(60)  DEFAULT '',
  notes               VARCHAR(500) DEFAULT '',
  expected_harvest    DATE DEFAULT NULL,
  created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_growth_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_growth_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON UPDATE CASCADE ON DELETE SET NULL,
  INDEX idx_growth_user_date (user_id, log_date)
) ENGINE=InnoDB;

-- In-app notifications / reminders ------------------------------------------
CREATE TABLE IF NOT EXISTS notifications (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  title       VARCHAR(150) NOT NULL,
  message     VARCHAR(500) NOT NULL,
  remind_date DATE NOT NULL,
  is_read     TINYINT(1) NOT NULL DEFAULT 0,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE,
  INDEX idx_notif_user_date (user_id, remind_date)
) ENGINE=InnoDB;

-- Image-based diagnosis records ----------------------------------------------
CREATE TABLE IF NOT EXISTS diagnoses (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  crop_code   VARCHAR(20) NOT NULL,
  symptoms    VARCHAR(255) DEFAULT '',
  description VARCHAR(500) DEFAULT '',
  photo_path  VARCHAR(255) DEFAULT '',
  color_stats VARCHAR(500) DEFAULT '',
  suggestion  TEXT,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_diag_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE,
  INDEX idx_diag_user (user_id)
) ENGINE=InnoDB;

