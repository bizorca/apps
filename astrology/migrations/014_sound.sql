-- Sound healing: saved mixes and the session log (2026-11-25).
--
-- Every sound is synthesized in the browser (public/js/sound-engine.js) and a
-- preset or mix lives in its URL, so listening needs no account and stores
-- nothing. These tables hold only what a signed-in person chooses to keep, or
-- asked to keep before signing in (claimed by auth-return.php via
-- claimPendingSound()). See includes/sound.php and docs/SOUND.md.

-- A named mix: the encoded layer string the player reads from ?mix=, plus
-- the timer and breath pacer it was saved with. Cap 50 per person (in PHP).
CREATE TABLE IF NOT EXISTS as_sound_mixes (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  user_id     INT NOT NULL,
  name        VARCHAR(60) NOT NULL,
  mix         VARCHAR(400) NOT NULL,                    -- as_snd_encode_mix(): "bin_200_10_40~pink_25"
  minutes     SMALLINT UNSIGNED NOT NULL DEFAULT 0,     -- timer, 0 = until stopped
  breath      DECIMAL(3,1) NOT NULL DEFAULT 0.0,        -- breath pacer, breaths a minute, 0 = off
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_as_sound_mixes_user (user_id, updated_at),
  CONSTRAINT fk_as_sound_mixes_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One listened session: which program, how long, and an optional calm rating
-- (0 = very tense, 10 = completely calm) before and after.
CREATE TABLE IF NOT EXISTS as_sound_sessions (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  user_id      INT NOT NULL,
  program      VARCHAR(20) NOT NULL,                    -- a key of as_snd_presets(), or 'mix'
  mix          VARCHAR(400) NULL DEFAULT NULL,          -- the mix string when program = 'mix'
  minutes      DECIMAL(5,1) NOT NULL,
  calm_before  TINYINT UNSIGNED NULL DEFAULT NULL,      -- 0-10, optional
  calm_after   TINYINT UNSIGNED NULL DEFAULT NULL,      -- 0-10, optional
  note         VARCHAR(500) NULL DEFAULT NULL,
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_as_sound_sessions_user (user_id, created_at),
  CONSTRAINT fk_as_sound_sessions_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
