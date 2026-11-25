-- I Ching casts and personal mandalas (2026-11-25).
--
-- Casting and mandalas need no account and are never stored on their own: a
-- cast lives in its URL (iching-reading.php?v=789667&m=coins) and a mandala is
-- drawn from the birth details in its URL. A row lands here only when a
-- signed-in person saves one (or one saved before signing in is claimed by
-- auth-return.php). See includes/iching-pages.php and includes/geometry-pages.php.
--
-- created_at is a TIMESTAMP like the rest of Astrology, shown in the clock
-- getDB() sets (America/Chicago's current offset).

-- One saved cast. line_values is the six line values 6-9, bottom line first;
-- primary_hex, relating_hex, and changing_count are derived from it and kept
-- so the history page can count patterns without recomputing.
CREATE TABLE IF NOT EXISTS as_iching_readings (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  user_id        INT NOT NULL,
  method         VARCHAR(10) NOT NULL,            -- coins | yarrow
  line_values    CHAR(6) NOT NULL,                -- e.g. 789667
  primary_hex    TINYINT UNSIGNED NOT NULL,       -- King Wen 1-64
  relating_hex   TINYINT UNSIGNED NULL DEFAULT NULL,
  changing_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
  question       VARCHAR(500) NULL DEFAULT NULL,
  note           TEXT NULL,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_as_iching_user_created (user_id, created_at),
  INDEX idx_as_iching_user_primary (user_id, primary_hex),
  CONSTRAINT fk_as_iching_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- A saved mandala: the birth details it is drawn from and a label, never the
-- image (the same details always draw the same mandala). Columns match
-- as_charts so as_w_row_to_params() reads both.
CREATE TABLE IF NOT EXISTS as_mandalas (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  user_id       INT NOT NULL,
  label         VARCHAR(60) NOT NULL DEFAULT 'My mandala',
  name          VARCHAR(60) NOT NULL DEFAULT '',
  birth_date    DATE NOT NULL,
  birth_time    TIME NULL DEFAULT NULL,
  time_known    TINYINT(1) NOT NULL DEFAULT 1,
  place_label   VARCHAR(160) NOT NULL DEFAULT '',
  lat           DECIMAL(8,5) NOT NULL,
  lon           DECIMAL(8,5) NOT NULL,
  timezone      VARCHAR(64) NOT NULL,
  house_system  VARCHAR(20) NOT NULL DEFAULT 'placidus',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_as_mandalas_user (user_id, created_at),
  CONSTRAINT fk_as_mandalas_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
