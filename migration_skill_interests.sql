CREATE TABLE IF NOT EXISTS skill_interests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  skill_slug VARCHAR(80) NOT NULL,
  member_id INT UNSIGNED DEFAULT NULL,
  full_name VARCHAR(150) NOT NULL,
  email VARCHAR(150) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  course_year VARCHAR(120) DEFAULT NULL,
  consented_at DATETIME NOT NULL,
  status ENUM('new','contacted','enrolled','closed') NOT NULL DEFAULT 'new',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_skill_interest_email (skill_slug,email),
  UNIQUE KEY uq_skill_interest_member (skill_slug,member_id),
  INDEX idx_skill_interest_status_created (status,created_at),
  INDEX idx_skill_interest_skill_created (skill_slug,created_at),
  CONSTRAINT fk_skill_interests_member
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
