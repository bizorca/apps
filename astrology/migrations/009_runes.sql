-- Rune casts (Elder Futhark), 2026-11-25.
--
-- Casting needs no account and is never stored on its own: a cast lives in its
-- URL (runes-reading.php?s=norns&c=4.12m.20). A row lands here only when a
-- signed-in person saves one (or one saved before signing in is claimed by
-- auth-return.php). See includes/runes-pages.php and docs/RUNES.md.
--
-- created_at is a TIMESTAMP like the rest of Astrology, shown in the clock
-- getDB() sets (America/Chicago's current offset).

-- One saved cast. runes is the cast code: rune numbers 1-24 in position
-- order, dot-separated, with 'm' after a merkstave rune (at most 5 runes, so
-- at most 19 characters). merkstave_count is derived from it and kept for
-- quick counts; the history page decodes runes for everything else.
CREATE TABLE IF NOT EXISTS as_rune_casts (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  user_id         INT NOT NULL,
  spread          VARCHAR(10) NOT NULL,            -- one | norns | cross
  runes           VARCHAR(24) NOT NULL,            -- e.g. 4.12m.20
  merkstave_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
  question        VARCHAR(500) NULL DEFAULT NULL,
  note            TEXT NULL,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_as_rune_casts_user_created (user_id, created_at),
  CONSTRAINT fk_as_rune_casts_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
