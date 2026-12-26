USE ajira_v4;

CREATE TABLE IF NOT EXISTS member_group_message_media (
  message_id INT UNSIGNED NOT NULL PRIMARY KEY,
  stored_name VARCHAR(80) NOT NULL UNIQUE,
  media_type ENUM('image','video','audio','voice') NOT NULL,
  mime_type VARCHAR(100) NOT NULL,
  file_size INT UNSIGNED NOT NULL,
  is_view_once TINYINT(1) NOT NULL DEFAULT 0,
  viewed_at DATETIME DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_group_chat_media_view_once (is_view_once,viewed_at),
  CONSTRAINT fk_group_media_message
    FOREIGN KEY (message_id) REFERENCES member_group_messages(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
