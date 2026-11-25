-- Numerology and cardology: saved profiles (2026-11-25).
--
-- Profiles are computed from the birth details on every view
-- (includes/numerology.php, includes/cardology.php); nothing computed is
-- stored. Working out a profile needs no account; a row lands here only when a
-- signed-in person saves one (or one saved before signing in is claimed by
-- auth-return.php). A person can save profiles for themselves and others,
-- labeled "Me", "Partner", and so on; one per table may be primary, and the
-- dashboard reads the primary one.

-- A saved numerology profile. full_name is the full birth name ('' when the
-- visitor gave none, so only the date-based numbers show). y_mode is the
-- engine's Y option: auto, vowel, or consonant.
CREATE TABLE IF NOT EXISTS as_nu_profiles (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  user_id     INT NOT NULL,
  label       VARCHAR(60) NOT NULL DEFAULT 'Me',
  full_name   VARCHAR(120) NOT NULL DEFAULT '',
  birth_date  DATE NOT NULL,
  y_mode      VARCHAR(10) NOT NULL DEFAULT 'auto',
  is_primary  TINYINT(1) NOT NULL DEFAULT 0,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_as_nu_profiles_user (user_id, is_primary),
  CONSTRAINT fk_as_nu_profiles_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- A saved cardology profile: the birth date is all the system uses.
CREATE TABLE IF NOT EXISTS as_cd_profiles (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  user_id     INT NOT NULL,
  label       VARCHAR(60) NOT NULL DEFAULT 'Me',
  birth_date  DATE NOT NULL,
  is_primary  TINYINT(1) NOT NULL DEFAULT 0,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_as_cd_profiles_user (user_id, is_primary),
  CONSTRAINT fk_as_cd_profiles_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
