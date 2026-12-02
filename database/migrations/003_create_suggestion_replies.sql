CREATE TABLE IF NOT EXISTS suggestion_replies (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  message_id INT UNSIGNED NOT NULL,
  admin_id INT UNSIGNED NOT NULL,
  reply_text TEXT NOT NULL,
  replied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY unique_suggestion_reply (message_id),
  KEY suggestion_reply_admin (admin_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
