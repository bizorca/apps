-- Geomancy readings (2026-11-25).
--
-- Casting needs no account and is never stored on its own: the four Mothers
-- fully determine a chart, so a reading lives in its URL
-- (geomancy-reading.php?m=DA3F&h=7&how=random). A row lands here only when a
-- signed-in person saves one (or one saved before signing in is claimed by
-- auth-return.php). See includes/geomancy-pages.php and docs/GEOMANCY.md.
--
-- created_at is a TIMESTAMP like the rest of Astrology, shown in the clock
-- getDB() sets (America/Chicago's current offset).

-- One saved reading. mothers is the four Mothers as hex digits (First Mother
-- first, each digit a figure 0-15, head = bit 8). judge, right_witness,
-- left_witness, and first_house are derived from it and kept so the history
-- page can count patterns without recomputing. house is the topic house
-- (0 = a general question).
CREATE TABLE IF NOT EXISTS as_geomancy_readings (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  user_id        INT NOT NULL,
  method         VARCHAR(10) NOT NULL,             -- random | sand
  mothers        CHAR(4) NOT NULL,                 -- e.g. DA3F
  house          TINYINT UNSIGNED NOT NULL DEFAULT 0,
  judge          TINYINT UNSIGNED NOT NULL,        -- figure id 0-15 (always even-pointed)
  right_witness  TINYINT UNSIGNED NOT NULL,
  left_witness   TINYINT UNSIGNED NOT NULL,
  first_house    TINYINT UNSIGNED NOT NULL,        -- the querent's figure (First Mother)
  question       VARCHAR(500) NULL DEFAULT NULL,
  note           TEXT NULL,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_as_geomancy_user_created (user_id, created_at),
  INDEX idx_as_geomancy_user_judge (user_id, judge),
  CONSTRAINT fk_as_geomancy_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
