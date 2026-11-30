-- Sessions persistantes requises lorsque l’application est exécutée sur plusieurs instances.
CREATE TABLE IF NOT EXISTS user_sessions (
  session_id VARCHAR(128) NOT NULL,
  session_data MEDIUMBLOB NOT NULL,
  expires_at INT UNSIGNED NOT NULL,
  PRIMARY KEY (session_id),
  KEY idx_user_sessions_expiry (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
