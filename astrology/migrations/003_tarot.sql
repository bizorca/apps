-- Tarot: saved readings (2026-11-25). Drawing needs no account and is never
-- stored; a reading lands here only when a signed-in person saves it (or one
-- saved before signing in is claimed by auth-return.php). See includes/tarot.php.
--
-- created_at is a TIMESTAMP like the rest of Astrology, shown in the clock
-- getDB() sets (America/Chicago's current offset).

CREATE TABLE IF NOT EXISTS as_tarot_readings (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  user_id    INT NOT NULL,
  spread     VARCHAR(10) NOT NULL,              -- a key of as_tarot_spreads(): one, three, five
  question   VARCHAR(500) NULL DEFAULT NULL,
  note       TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  -- History lists and every trend query filter by person and date.
  INDEX idx_as_tarot_readings_user_created (user_id, created_at),
  CONSTRAINT fk_as_tarot_readings_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One row per card in a saved reading. position is 1-based, in spread order.
CREATE TABLE IF NOT EXISTS as_tarot_reading_cards (
  reading_id INT NOT NULL,
  position   TINYINT UNSIGNED NOT NULL,
  slug       VARCHAR(40) NOT NULL,              -- a key of as_tarot_deck()
  reversed   TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (reading_id, position),
  -- "You've drawn this card N times" and the history filter by card.
  INDEX idx_as_tarot_cards_slug (slug, reading_id),
  CONSTRAINT fk_as_tarot_cards_reading FOREIGN KEY (reading_id) REFERENCES as_tarot_readings (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
