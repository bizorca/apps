-- Western astrology: saved birth charts, the daily journal, and a geocoding cache.
--
-- Charts and forecasts are computed from the birth data on every view
-- (includes/western-chart.php); the computed chart is never stored. An account
-- is only needed to save charts and keep the journal.

-- A saved birth chart. birth_time NULL with time_known = 0 means an unknown
-- birth time (a noon chart with no houses). One chart per person may be primary.
CREATE TABLE IF NOT EXISTS as_charts (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  user_id       INT NOT NULL,
  label         VARCHAR(60) NOT NULL DEFAULT 'Me',
  name          VARCHAR(60) NOT NULL DEFAULT '',
  birth_date    DATE NOT NULL,
  birth_time    TIME NULL DEFAULT NULL,
  time_known    TINYINT(1) NOT NULL DEFAULT 1,
  place_label   VARCHAR(160) NOT NULL DEFAULT '',
  lat           DECIMAL(8,5) NOT NULL,
  lon           DECIMAL(8,5) NOT NULL,
  timezone      VARCHAR(64) NOT NULL,
  house_system  VARCHAR(20) NOT NULL DEFAULT 'placidus',
  is_primary    TINYINT(1) NOT NULL DEFAULT 0,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_as_charts_user (user_id, is_primary),
  CONSTRAINT fk_as_charts_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One journal check-in per person per day, with the sky stored beside it so the
-- trends page needs no recomputation. day_tone_score is as_fx_day_tone()'s
-- score (-2 Intense .. 2 Smooth); flowing and tense are the aspect counts.
CREATE TABLE IF NOT EXISTS as_checkins (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  user_id        INT NOT NULL,
  chart_id       INT NULL DEFAULT NULL,
  day            DATE NOT NULL,
  mood           TINYINT NOT NULL,
  energy         TINYINT NULL DEFAULT NULL,
  note           TEXT NULL,
  moon_sign      VARCHAR(12) NOT NULL,
  moon_phase     VARCHAR(20) NOT NULL,
  day_tone_score TINYINT NOT NULL DEFAULT 0,
  flowing        INT NOT NULL DEFAULT 0,
  tense          INT NOT NULL DEFAULT 0,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_as_checkins_user_day (user_id, day),
  INDEX idx_as_checkins_chart (chart_id),
  CONSTRAINT fk_as_checkins_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_as_checkins_chart FOREIGN KEY (chart_id) REFERENCES as_charts (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Place search results from Open-Meteo, kept 30 days (public/api/geocode.php).
CREATE TABLE IF NOT EXISTS as_geo_cache (
  query_hash   CHAR(64) NOT NULL PRIMARY KEY,
  query        VARCHAR(200) NOT NULL,
  results_json MEDIUMTEXT NOT NULL,
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_as_geo_cache_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
