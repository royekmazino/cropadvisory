-- CropAdvisory database schema + seed data (MySQL / MariaDB)
-- Import in phpMyAdmin or via:  mysql -u root -p < database.sql

CREATE DATABASE IF NOT EXISTS cropadvisory_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cropadvisory_db;

-- Reference crop data -------------------------------------------------
CREATE TABLE IF NOT EXISTS crops (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code          VARCHAR(20)  NOT NULL UNIQUE,          -- rice, corn, ...
  name          VARCHAR(80)  NOT NULL,
  scientific    VARCHAR(80)  DEFAULT '',
  season_text   VARCHAR(255) DEFAULT '',
  harvest_days  VARCHAR(60)  DEFAULT '',
  ph_range      VARCHAR(30)  DEFAULT '',
  temperature   VARCHAR(30)  DEFAULT '',
  water_needs   VARCHAR(255) DEFAULT '',
  spacing       VARCHAR(80)  DEFAULT '',
  n_per_ha      DECIMAL(7,1) NOT NULL DEFAULT 0,
  p_per_ha      DECIMAL(7,1) NOT NULL DEFAULT 0,
  k_per_ha      DECIMAL(7,1) NOT NULL DEFAULT 0,
  water_demand  ENUM('low','medium','high') NOT NULL DEFAULT 'medium',
  pests         TEXT,
  diseases      TEXT,
  tips          TEXT
) ENGINE=InnoDB;

INSERT INTO crops (code,name,scientific,season_text,harvest_days,ph_range,temperature,water_needs,spacing,n_per_ha,p_per_ha,k_per_ha,water_demand,pests,diseases,tips) VALUES
 ('rice','Rice (Palay)','Oryza sativa','Wet season (Jun-Nov) main crop; irrigated dry season also possible','110-130 days','5.5 - 6.5','25-35 C','Needs standing water 2-5 cm during vegetative stage','20 x 20 cm',120,60,60,'high','Brown planthopper, Stem borer, Rice black bug','Blast, Bacterial leaf blight, Tungro virus','Level the field well for uniform water; Use certified NSIC varieties; Drain field 2 weeks before harvest'),
 ('corn','Corn (Mais)','Zea mays','Dry season (Nov-Feb) and wet season (Jun-Aug) planting','90-120 days','5.5 - 7.0','21-30 C','Moderate; critical at silking stage','75 x 25 cm',120,60,40,'medium','Corn earworm, Fall armyworm, Cutworm','Downy mildew, Leaf blight, Smut','Side-dress nitrogen at 30 and 60 days after planting; Avoid waterlogging'),
 ('tomato','Tomato (Kamatis)','Solanum lycopersicum','Dry season (Oct-Jan) best; year-round with support','70-90 days from transplanting','6.0 - 6.8','20-30 C','Regular deep watering; avoid wetting leaves','50 x 60 cm, trellised',90,60,90,'medium','Fruit borer, Aphids, Whitefly','Bacterial wilt, Early blight, Damping-off','Stake plants early; Mulch to prevent soil-splash diseases; Rotate crops'),
 ('banana','Banana (Saging)','Musa spp.','Plant at start of rainy season (Jun-Jul)','9-12 months','5.5 - 6.5','26-30 C','High; at least 25 mm/week','3 x 3 m',200,50,300,'high','Banana weevil, Nematodes, Thrips','Panama disease, Sigatoka leaf spot, Moko disease','Use clean tissue-cultured seedlings; Remove infected plants immediately'),
 ('mango','Mango (Mangga)','Mangifera indica','Flowering induced Nov-Feb (dry, cool nights)','120-150 days from flowering','5.5 - 7.5','24-30 C','Low-moderate; dry spell before flowering helps induce blooms','8-10 x 8-10 m',100,50,100,'low','Mango hopper, Fruit fly, Mealybugs','Anthracnose, Powdery mildew, Stem-end rot','Bag fruits to prevent fruit fly; Prune after harvest'),
 ('coconut','Coconut (Niyog)','Cocos nucifera','Plant at onset of rains (Jun-Aug)','6-7 years to first harvest, then year-round','5.0 - 8.0','27-30 C','Moderate; tolerant to short drought once established','7-9 x 7-9 m (triangular)',150,50,200,'low','Rhinoceros beetle, Coconut scale insect','Lethal yellowing, Bud rot, Leaf blight','Remove beetles from crown regularly; Plant cover crops between rows'),
 ('eggplant','Eggplant (Talong)','Solanum melongena','Year-round; best in dry season (Nov-Feb)','60-80 days from transplanting','5.5 - 6.5','21-30 C','Keep soil consistently moist','50 x 60 cm',90,60,60,'medium','Fruit & shoot borer, Aphids, Leafhopper','Bacterial wilt, Phomopsis blight','Use wilt-resistant varieties; Harvest young fruits frequently'),
 ('okra','Okra','Abelmoschus esculentus','Warm months; sow Feb-Jun and Aug-Oct','45-60 days','6.0 - 6.8','24-35 C','Moderate; critical at flowering','40 x 30 cm',60,40,40,'medium','Fruit borer, Aphids, Whitefly','Yellow vein mosaic virus, Powdery mildew','Harvest every 2-3 days; Soak seeds overnight before sowing')
ON DUPLICATE KEY UPDATE
  name=VALUES(name), n_per_ha=VALUES(n_per_ha), p_per_ha=VALUES(p_per_ha), k_per_ha=VALUES(k_per_ha);

-- User accounts (login system; passwords stored as hashes only) -------
CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(100) DEFAULT '',
  username      VARCHAR(30)  NOT NULL UNIQUE,
  email         VARCHAR(150) NOT NULL UNIQUE,
  role          ENUM('farmer','technician','admin') NOT NULL DEFAULT 'farmer',
  phone         VARCHAR(30)  DEFAULT '',
  province      VARCHAR(80)  DEFAULT '',
  city          VARCHAR(80)  DEFAULT '',
  barangay      VARCHAR(80)  DEFAULT '',
  password_hash VARCHAR(255) NOT NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_users_username (username)
) ENGINE=InnoDB;

-- Saved advisory requests (CRUD target) --------------------------------
CREATE TABLE IF NOT EXISTS advisory_records (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  crop_id           INT UNSIGNED NOT NULL,
  user_id           INT UNSIGNED DEFAULT NULL,   -- owner account (NULL = legacy/sample)
  farm_id           INT UNSIGNED DEFAULT NULL,
  province          VARCHAR(80) DEFAULT '',
  city              VARCHAR(80) DEFAULT '',
  barangay          VARCHAR(80) DEFAULT '',
  farmer_name       VARCHAR(100) DEFAULT '',
  growth_stage      ENUM('seedling','vegetative','flowering','fruiting') NOT NULL,
  soil_type         ENUM('loamy','clay','sandy','clay_loam') NOT NULL,
  season            ENUM('wet','dry','transition') NOT NULL,
  water_availability ENUM('low','medium','high') NOT NULL DEFAULT 'medium',
  problem           ENUM('none','pests','disease','yellowing','wilting','low_yield') NOT NULL DEFAULT 'none',
  area_ha           DECIMAL(8,2) NOT NULL,
  suitability_score DECIMAL(5,1) DEFAULT NULL,
  top_recommendation VARCHAR(80) DEFAULT '',
  notes             VARCHAR(500) DEFAULT '',
  status            ENUM('For monitoring','Done') NOT NULL DEFAULT 'For monitoring',
  created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_advisory_crop FOREIGN KEY (crop_id) REFERENCES crops(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_advisory_user FOREIGN KEY (user_id) REFERENCES users(id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT chk_area_positive CHECK (area_ha > 0 AND area_ha <= 1000),
  INDEX idx_advisory_created (created_at),
  INDEX idx_advisory_crop (crop_id),
  INDEX idx_advisory_user (user_id)
) ENGINE=InnoDB;

-- Feature tables (farms, tracker, notifications, consultations,
-- diagnoses, market prices) + farm FK for advisory_records ---------------
CREATE TABLE IF NOT EXISTS farms (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  name VARCHAR(100) NOT NULL,
  province VARCHAR(80) DEFAULT '', city VARCHAR(80) DEFAULT '', barangay VARCHAR(80) DEFAULT '',
  soil_type ENUM('loamy','clay','sandy','clay_loam') NOT NULL DEFAULT 'loamy',
  season ENUM('wet','dry','transition') NOT NULL DEFAULT 'dry',
  water_availability ENUM('low','medium','high') NOT NULL DEFAULT 'medium',
  area_ha DECIMAL(8,2) NOT NULL DEFAULT 1.00,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_farm_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE,
  INDEX idx_farm_user (user_id)
) ENGINE=InnoDB;
ALTER TABLE advisory_records ADD CONSTRAINT fk_advisory_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON UPDATE CASCADE ON DELETE SET NULL;

CREATE TABLE IF NOT EXISTS growth_logs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL, farm_id INT UNSIGNED DEFAULT NULL,
  crop_code VARCHAR(20) NOT NULL,
  growth_stage ENUM('seedling','vegetative','flowering','fruiting') NOT NULL,
  activity ENUM('planting','fertilizing','spraying','weeding','irrigation','harvest','other') NOT NULL DEFAULT 'other',
  log_date DATE NOT NULL, input_material VARCHAR(120) DEFAULT '', input_amount VARCHAR(60) DEFAULT '',
  notes VARCHAR(500) DEFAULT '', expected_harvest DATE DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_growth_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_growth_farm FOREIGN KEY (farm_id) REFERENCES farms(id) ON UPDATE CASCADE ON DELETE SET NULL,
  INDEX idx_growth_user_date (user_id, log_date)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL, title VARCHAR(150) NOT NULL, message VARCHAR(500) NOT NULL,
  remind_date DATE NOT NULL, is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE,
  INDEX idx_notif_user_date (user_id, remind_date)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS consultations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL, service VARCHAR(120) NOT NULL,
  preferred_date DATE DEFAULT NULL, crop_code VARCHAR(20) DEFAULT '',
  topic VARCHAR(150) NOT NULL, message TEXT, tech_reply TEXT,
  status ENUM('Pending','Confirmed','Replied','Done') NOT NULL DEFAULT 'Pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_consult_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE,
  INDEX idx_consult_status (status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS diagnoses (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL, crop_code VARCHAR(20) NOT NULL,
  symptoms VARCHAR(255) DEFAULT '', description VARCHAR(500) DEFAULT '',
  photo_path VARCHAR(255) DEFAULT '', color_stats VARCHAR(500) DEFAULT '', suggestion TEXT,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_diag_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE,
  INDEX idx_diag_user (user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS market_prices (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  crop_name VARCHAR(60) NOT NULL, market VARCHAR(80) NOT NULL DEFAULT 'Sample Public Market',
  unit VARCHAR(20) NOT NULL DEFAULT 'kg', price DECIMAL(10,2) NOT NULL, price_date DATE NOT NULL,
  INDEX idx_price_crop (crop_name)
) ENGINE=InnoDB;
-- SAMPLE reference prices for the prototype (replace with real market data).
INSERT INTO market_prices (crop_name, market, unit, price, price_date) VALUES
 ('Rice (Palay)','Sample Public Market','kg',58.00,'2026-12-01'),('Rice (Palay)','Sample Public Market','kg',59.50,'2026-12-08'),('Rice (Palay)','Sample Public Market','kg',60.00,'2026-12-15'),
 ('Corn (Mais)','Sample Public Market','kg',35.00,'2026-12-01'),('Corn (Mais)','Sample Public Market','kg',36.00,'2026-12-08'),('Corn (Mais)','Sample Public Market','kg',34.50,'2026-12-15'),
 ('Tomato (Kamatis)','Sample Public Market','kg',80.00,'2026-12-01'),('Tomato (Kamatis)','Sample Public Market','kg',88.00,'2026-12-08'),('Tomato (Kamatis)','Sample Public Market','kg',85.00,'2026-12-15'),
 ('Banana (Saging)','Sample Public Market','kg',55.00,'2026-12-01'),('Banana (Saging)','Sample Public Market','kg',56.00,'2026-12-08'),('Banana (Saging)','Sample Public Market','kg',57.50,'2026-12-15'),
 ('Mango (Mangga)','Sample Public Market','kg',120.00,'2026-12-01'),('Mango (Mangga)','Sample Public Market','kg',125.00,'2026-12-08'),('Mango (Mangga)','Sample Public Market','kg',130.00,'2026-12-15'),
 ('Eggplant (Talong)','Sample Public Market','kg',60.00,'2026-12-01'),('Eggplant (Talong)','Sample Public Market','kg',62.00,'2026-12-08'),('Eggplant (Talong)','Sample Public Market','kg',61.00,'2026-12-15');

-- Sample records (optional demo data) ----------------------------------
INSERT INTO advisory_records
  (crop_id, farmer_name, growth_stage, soil_type, season, water_availability, problem, area_ha, suitability_score, top_recommendation, notes)
SELECT id, 'Sample Farmer', 'vegetative', 'clay', 'wet', 'high', 'none', 1.00, 100.0, 'Rice (Palay)', 'Demo record - safe to delete'
FROM crops WHERE code = 'rice';

-- DB-backed PHP sessions (serverless/Vercel: DB_SESSIONS=1) ----------------
CREATE TABLE IF NOT EXISTS php_sessions (
  id VARCHAR(128) NOT NULL PRIMARY KEY,
  data MEDIUMBLOB NOT NULL,
  last_activity INT UNSIGNED NOT NULL,
  INDEX idx_sessions_activity (last_activity)
) ENGINE=InnoDB;

-- Diagnosis photos stored in DB (Vercel has no writable uploads/) ----------
CREATE TABLE IF NOT EXISTS diagnosis_photos (
  diagnosis_id INT UNSIGNED NOT NULL PRIMARY KEY,
  mime VARCHAR(40) NOT NULL,
  data MEDIUMBLOB NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_diagphoto_diag FOREIGN KEY (diagnosis_id) REFERENCES diagnoses(id) ON DELETE CASCADE
) ENGINE=InnoDB;
