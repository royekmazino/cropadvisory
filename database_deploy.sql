-- Incremental deploy tables for existing MySQL/MariaDB databases.
-- Safe to re-run (CREATE TABLE IF NOT EXISTS).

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
