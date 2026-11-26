-- Moon calendar, planetary hours, and the moon journal (2026-11-25).
--
-- The calendar, day pages, and planetary hours need no account and store
-- nothing: they are computed from the date, zone, and place in the URL. These
-- tables hold only what a signed-in person chooses to keep (or what they asked
-- to keep before signing in, claimed by auth-return.php via claimPendingMoon()).
-- See includes/moon-pages.php and docs/MOON.md.

-- One saved home place per person: the default for planetary hours, the day
-- pages, and the dashboard card. lat/lon are what the person picked (a
-- geocoded city, or the browser's position rounded to two decimals).
CREATE TABLE IF NOT EXISTS as_moon_home (
  user_id      INT NOT NULL PRIMARY KEY,
  place_label  VARCHAR(160) NOT NULL DEFAULT '',
  lat          DECIMAL(8,5) NOT NULL,
  lon          DECIMAL(8,5) NOT NULL,
  timezone     VARCHAR(64) NOT NULL,
  updated_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_as_moon_home_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One journal entry per person per local date. phase, moon_sign, and
-- illumination are the Moon at local noon of entry_date in `timezone`, kept so
-- the trend view can group by phase without recomputing.
CREATE TABLE IF NOT EXISTS as_moon_journal (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  user_id       INT NOT NULL,
  entry_date    DATE NOT NULL,
  timezone      VARCHAR(64) NOT NULL,
  mood          TINYINT UNSIGNED NULL DEFAULT NULL,   -- 1 (low) to 5 (high), optional
  note          TEXT NULL,
  phase         VARCHAR(20) NOT NULL,                 -- new | waxing_crescent | first_quarter | ... | waning_crescent
  moon_sign     TINYINT UNSIGNED NOT NULL,            -- 0 Aries .. 11 Pisces
  illumination  TINYINT UNSIGNED NOT NULL,            -- percent, 0-100
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_as_moon_journal_day (user_id, entry_date),
  INDEX idx_as_moon_journal_phase (user_id, phase),
  CONSTRAINT fk_as_moon_journal_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
