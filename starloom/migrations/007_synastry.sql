-- Compatibility (synastry and composite charts), 2026-11-25.
--
-- A pairing needs no account and is never stored on its own: it lives in its
-- URL (compatibility-reading.php?<person A>&<person B with a b prefix>) and is
-- recomputed on every view. A row lands here only when a signed-in person
-- saves a pairing (or one saved before signing in is claimed by
-- auth-return.php through claimPendingSynastry()). See includes/synastry.php.
--
-- Each person's columns match as_charts (a_ for person A, b_ for person B).
-- birth_time NULL with time_known = 0 means an unknown birth time (a noon
-- chart with no houses). house_system is shared by both charts.
CREATE TABLE IF NOT EXISTS as_synastry_pairs (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  user_id        INT NOT NULL,
  label          VARCHAR(80) NOT NULL DEFAULT '',
  house_system   VARCHAR(20) NOT NULL DEFAULT 'placidus',
  a_name         VARCHAR(60) NOT NULL DEFAULT '',
  a_birth_date   DATE NOT NULL,
  a_birth_time   TIME NULL DEFAULT NULL,
  a_time_known   TINYINT(1) NOT NULL DEFAULT 1,
  a_place_label  VARCHAR(160) NOT NULL DEFAULT '',
  a_lat          DECIMAL(8,5) NOT NULL,
  a_lon          DECIMAL(8,5) NOT NULL,
  a_timezone     VARCHAR(64) NOT NULL,
  b_name         VARCHAR(60) NOT NULL DEFAULT '',
  b_birth_date   DATE NOT NULL,
  b_birth_time   TIME NULL DEFAULT NULL,
  b_time_known   TINYINT(1) NOT NULL DEFAULT 1,
  b_place_label  VARCHAR(160) NOT NULL DEFAULT '',
  b_lat          DECIMAL(8,5) NOT NULL,
  b_lon          DECIMAL(8,5) NOT NULL,
  b_timezone     VARCHAR(64) NOT NULL,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_as_synastry_user (user_id, created_at),
  CONSTRAINT fk_as_synastry_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
