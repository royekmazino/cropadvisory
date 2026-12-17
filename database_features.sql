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

-- Expert consultations -------------------------------------------------------
CREATE TABLE IF NOT EXISTS consultations (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id         INT UNSIGNED NOT NULL,
  service         VARCHAR(120) NOT NULL,
  preferred_date  DATE DEFAULT NULL,
  crop_code       VARCHAR(20) DEFAULT '',
  topic           VARCHAR(150) NOT NULL,
  message         TEXT,
  tech_reply      TEXT,
  status          ENUM('Pending','Confirmed','Replied','Done') NOT NULL DEFAULT 'Pending',
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_consult_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE,
  INDEX idx_consult_status (status)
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

-- Market prices (seeded reference/sample data for the prototype) -----
CREATE TABLE IF NOT EXISTS market_prices (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  crop_name  VARCHAR(60) NOT NULL,
  market     VARCHAR(80) NOT NULL DEFAULT 'Sample Public Market',
  unit       VARCHAR(20) NOT NULL DEFAULT 'kg',
  price      DECIMAL(10,2) NOT NULL,
  price_date DATE NOT NULL,
  INDEX idx_price_crop (crop_name)
) ENGINE=InnoDB;

INSERT INTO market_prices (crop_name, market, unit, price, price_date) VALUES
 ('Rice (Palay)','Sample Public Market','kg',58.00,'2026-12-01'),
 ('Rice (Palay)','Sample Public Market','kg',59.50,'2026-12-08'),
 ('Rice (Palay)','Sample Public Market','kg',60.00,'2026-12-15'),
 ('Corn (Mais)','Sample Public Market','kg',35.00,'2026-12-01'),
 ('Corn (Mais)','Sample Public Market','kg',36.00,'2026-12-08'),
 ('Corn (Mais)','Sample Public Market','kg',34.50,'2026-12-15'),
 ('Tomato (Kamatis)','Sample Public Market','kg',80.00,'2026-12-01'),
 ('Tomato (Kamatis)','Sample Public Market','kg',88.00,'2026-12-08'),
 ('Tomato (Kamatis)','Sample Public Market','kg',85.00,'2026-12-15'),
 ('Banana (Saging)','Sample Public Market','kg',55.00,'2026-12-01'),
 ('Banana (Saging)','Sample Public Market','kg',56.00,'2026-12-08'),
 ('Banana (Saging)','Sample Public Market','kg',57.50,'2026-12-15'),
 ('Mango (Mangga)','Sample Public Market','kg',120.00,'2026-12-01'),
 ('Mango (Mangga)','Sample Public Market','kg',125.00,'2026-12-08'),
 ('Mango (Mangga)','Sample Public Market','kg',130.00,'2026-12-15'),
 ('Eggplant (Talong)','Sample Public Market','kg',60.00,'2026-12-01'),
 ('Eggplant (Talong)','Sample Public Market','kg',62.00,'2026-12-08'),
 ('Eggplant (Talong)','Sample Public Market','kg',61.00,'2026-12-15');
-- NOTE: prices above are SAMPLE/REFERENCE values for this student prototype
-- (weekly trend illustration). Replace with real DA/market-survey prices.
