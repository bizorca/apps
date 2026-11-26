-- Lenormand: saved readings (2026-11-25). Drawing needs no account and is
-- never stored; a reading lands here only when a signed-in person saves it (or
-- one saved before signing in is claimed by auth-return.php). See
-- includes/lenormand.php.
--
-- created_at is a TIMESTAMP like the rest of Astrology, shown in the clock
-- getDB() sets (America/Chicago's current offset).

CREATE TABLE IF NOT EXISTS as_lenormand_readings (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  user_id      INT NOT NULL,
  spread       VARCHAR(6) NOT NULL,               -- a key of as_ln_spreads(): line3, line5, box9, gt
  cards        VARCHAR(110) NOT NULL,             -- card numbers in position order, "1,27,31"
  significator TINYINT UNSIGNED NULL DEFAULT NULL, -- 28 or 29 for a Grand Tableau, else NULL
  question     VARCHAR(500) NULL DEFAULT NULL,
  note         TEXT NULL,
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_as_lenormand_user_created (user_id, created_at),
  CONSTRAINT fk_as_lenormand_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One row per card in a saved reading (position is 1-based), for the
-- most-drawn counts and the history filter by card.
CREATE TABLE IF NOT EXISTS as_lenormand_reading_cards (
  reading_id INT NOT NULL,
  position   TINYINT UNSIGNED NOT NULL,
  card       TINYINT UNSIGNED NOT NULL,             -- 1-36
  PRIMARY KEY (reading_id, position),
  INDEX idx_as_lenormand_cards_card (card, reading_id),
  CONSTRAINT fk_as_lenormand_cards_reading FOREIGN KEY (reading_id) REFERENCES as_lenormand_readings (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
