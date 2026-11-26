-- Vedic (Jyotish) charts (2026-11-25).
--
-- A Vedic chart needs no account and is never stored on its own: it is drawn
-- from the birth details in its URL (vedic-chart.php?d=...&t=...&lat=...).
-- A row lands here only when a signed-in person saves one (or one saved
-- before signing in is claimed by auth-return.php). See includes/vedic-pages.php.
--
-- Columns match as_charts so as_w_row_to_params() reads both; house_system is
-- kept only so the "Western chart" link round-trips (Vedic houses are always
-- whole signs from the Lagna). node_type is which lunar node Rahu follows.
CREATE TABLE IF NOT EXISTS as_vedic_charts (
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
  node_type     VARCHAR(4) NOT NULL DEFAULT 'mean',   -- mean | true
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_as_vedic_charts_user (user_id, created_at),
  CONSTRAINT fk_as_vedic_charts_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
