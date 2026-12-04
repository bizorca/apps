-- "Stay signed in" for PLYC Helm only, so the iPhone home-screen app doesn't ask
-- for a password every time it's opened. Tokens are stored hashed; the cookie is
-- scoped to /plyc and only ever issued to an admin.
CREATE TABLE IF NOT EXISTS ph_remember (
  token_hash  CHAR(64)  NOT NULL PRIMARY KEY,
  user_id     INT       NOT NULL,
  expires_at  DATETIME  NOT NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_ph_remember_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
