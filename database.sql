CREATE DATABASE IF NOT EXISTS ajira_v4 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ajira_v4;
CREATE TABLE IF NOT EXISTS members(id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,full_name VARCHAR(150) NOT NULL,reg_number VARCHAR(60) NOT NULL,phone VARCHAR(20) NOT NULL,email VARCHAR(150) NOT NULL,password_hash VARCHAR(255) DEFAULT NULL,profile_image VARCHAR(255) DEFAULT NULL,bio VARCHAR(500) DEFAULT NULL,course_year VARCHAR(120) NOT NULL,member_type ENUM('new','renewal') DEFAULT 'new',is_active TINYINT(1) DEFAULT 0,payment_method ENUM('till','paybill','other') DEFAULT 'till',payment_ref VARCHAR(80) DEFAULT NULL,payment_status ENUM('not_submitted','submitted','verified','rejected') NOT NULL DEFAULT 'not_submitted',payment_proof VARCHAR(255) DEFAULT NULL,payment_amount DECIMAL(10,2) DEFAULT NULL,payment_submitted_at DATETIME DEFAULT NULL,reviewed_at DATETIME DEFAULT NULL,registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,activated_at TIMESTAMP NULL DEFAULT NULL,expires_at DATETIME DEFAULT NULL,deactivated_at DATETIME DEFAULT NULL,deactivation_reason VARCHAR(255) DEFAULT NULL,UNIQUE KEY uq_reg(reg_number),INDEX idx_active(is_active),INDEX idx_expiry(expires_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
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
CREATE TABLE IF NOT EXISTS member_notifications(id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,member_id INT UNSIGNED NOT NULL,title VARCHAR(160) NOT NULL,message TEXT NOT NULL,is_read TINYINT(1) NOT NULL DEFAULT 0,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX idx_member_notifications(member_id,is_read,created_at),CONSTRAINT fk_member_notifications_member FOREIGN KEY(member_id) REFERENCES members(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS events(id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,title VARCHAR(220) NOT NULL,description TEXT DEFAULT NULL,event_date DATETIME NOT NULL,location VARCHAR(220) DEFAULT NULL,is_online TINYINT(1) DEFAULT 0,is_published TINYINT(1) DEFAULT 1,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS projects (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(180) NOT NULL,
  slug VARCHAR(200) NOT NULL UNIQUE,
  type VARCHAR(120) NOT NULL,
  description TEXT NOT NULL,
  details LONGTEXT DEFAULT NULL,
  tools VARCHAR(500) DEFAULT NULL,
  image VARCHAR(1000) NOT NULL,
  video_url VARCHAR(1000) DEFAULT NULL,
  status VARCHAR(80) NOT NULL DEFAULT 'In progress',
  is_published TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_projects_published_order (is_published,sort_order,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO projects(title,slug,type,description,details,tools,image,status,sort_order) VALUES
('Campus Connect','campus-connect','Community platform','A student-first platform that helps members discover club activities, connect with peers, and find opportunities across campus.','','UX research · Product design · PHP','https://images.unsplash.com/photo-1556761175-b413da4baf72?auto=format&fit=crop&w=1000&q=85','In progress',1),
('Juja green activity','juja-green-activity','Digital commerce','A lightweight marketplace concept connecting small Kenyan growers with local customers through clear listings and simple mobile-first flows.','','Branding · Web design · Market research','https://images.unsplash.com/photo-1488459716781-31db52582fe9?auto=format&fit=crop&w=1000&q=85','Prototype',2),
('Hotel customer service QA','hotel-customer-service-qa','Caller QA','With the partnership of KCA Ajira Club, our team took part in the QA of COMO Hotels customer service, conducting assessments to verify the quality of the hotel booking and reservation experience.','','Dropbox · Excel · Call recorder','https://i.pinimg.com/736x/1d/39/8a/1d398a7ec5eb1cb772d234775f65a38a.jpg','In progress',3),
('Tree planting initiative','tree-planting-initiative','Community service','A student-led initiative to plant trees around the Zetech campus and surrounding areas, promoting environmental sustainability and community engagement.','','Event planning · Volunteer coordination · Social media','https://images.unsplash.com/photo-1506744038136-46273834b3fb?auto=format&fit=crop&w=1000&q=85','Ongoing',4),
('Green seedbed project','green-seedbed-project','Environmental project','A collaborative effort to create a sustainable tree seedbed for school activities, providing resources and education on eco-friendly farming practices.','','Agriculture · Sustainability · Community outreach','https://images.unsplash.com/photo-1506744038136-46273834b3fb?auto=format&fit=crop&w=1000&q=85','Active',5),
('Skill Sprint','skill-sprint','Learning experience','Short, practical learning journeys that help students move from curiosity to a portfolio-ready digital project in four weeks.','','Curriculum · Content · Community','https://images.unsplash.com/photo-1523240795612-9a054b0db644?auto=format&fit=crop&w=1000&q=85','Active',6),
('Loggy3 data annotation','loggy3-data-annotation','Data annotation','Students work on a PC recording themselves completing tasks such as data entry and programming.','','Laptops · VS Code · Browser','https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=1000&q=85','Ongoing',7),
('Ruiru Stories','ruiru-stories','Digital storytelling','A student-led story archive documenting the people, places, and ideas shaping the creative technology community around Zetech.','','Photography · Editorial · Social media','https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=1000&q=85','Ongoing',8);
CREATE TABLE IF NOT EXISTS team_profiles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  campus ENUM('Ruiru (TRC)','Mangu Campus','All campuses') NOT NULL DEFAULT 'Ruiru (TRC)',
  name VARCHAR(150) NOT NULL,
  role VARCHAR(120) NOT NULL,
  course_year VARCHAR(150) NOT NULL DEFAULT '',
  photo VARCHAR(1000) NOT NULL DEFAULT '',
  bio TEXT NOT NULL,
  is_patron TINYINT(1) NOT NULL DEFAULT 0,
  is_placeholder TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_team_profiles_order (is_patron,campus,sort_order,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO team_profiles (campus,name,role,course_year,photo,bio,is_patron,is_placeholder,sort_order)
SELECT seeded.campus,seeded.name,seeded.role,seeded.course_year,seeded.photo,seeded.bio,seeded.is_patron,seeded.is_placeholder,seeded.sort_order
FROM (
  SELECT 'All campuses' AS campus,'Mr Evans Lagat' AS name,'Club Patron' AS role,'Patron details to be updated' AS course_year,'https://images.unsplash.com/photo-1560250097-0b93528c311a?auto=format&fit=crop&w=500&q=85' AS photo,'patron’s, department, (short bio).' AS bio,1 AS is_patron,1 AS is_placeholder,0 AS sort_order
  UNION ALL SELECT 'Ruiru (TRC)','Antoney Ouko','Chairperson','BBIT Year 1','Photos/Antoney.jpeg','Full-stack developer and club chair. Built the club’s digital systems with M-Pesa integration. Leading the revival since mid-2026.',0,0,1
  UNION ALL SELECT 'Ruiru (TRC)','Lencia Otieno','Vice Chairperson','BSc. IT Year 2','Photos/lencia.jpg','Coordinates club programmes and member welfare. Specialist in UI/UX design.',0,0,2
  UNION ALL SELECT 'Ruiru (TRC)','Brian mutuku','Secretary','Diploma IT Year 2','Photos/branol.jpeg','Manages records, correspondence, and the Helptivo attendance system.',0,0,3
  UNION ALL SELECT 'Ruiru (TRC)','Beatrice Wanjiru','Treasurer','BCom Year 3','Photos/Beatrice.jpeg','Handles all financial matters — fees, budgets, and university reporting.',0,0,4
  UNION ALL SELECT 'Ruiru (TRC)','Dorcas Wanjama','PR & Comms','Diploma Business IT','Photos/Dorcas.jpeg','Runs social media presence, event promotions, and external communications.',0,0,5
  UNION ALL SELECT 'Mangu Campus','Mangu Chairperson','Chairperson','Course and year to be updated','https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=240&q=80','Add the Mangu campus chairperson’s bio here.',0,1,1
  UNION ALL SELECT 'Mangu Campus','Mangu Vice Chairperson','Vice Chairperson','Course and year to be updated','https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=240&q=80','Add the Mangu campus vice chairperson’s bio here.',0,1,2
  UNION ALL SELECT 'Mangu Campus','Stacy kendi','Secretary','Course and year to be updated','https://images.unsplash.com/photo-1506794778202-cad84cf45f1d?auto=format&fit=crop&w=240&q=80','Add the Mangu campus secretary’s bio here.',0,1,3
  UNION ALL SELECT 'Mangu Campus','Mangu Treasurer','Treasurer','Course and year to be updated','https://images.unsplash.com/photo-1531123897727-8f129e1688ce?auto=format&fit=crop&w=240&q=80','Add the Mangu campus treasurer’s bio here.',0,1,4
  UNION ALL SELECT 'Mangu Campus','Samuel Elijah','PR & Comms','Course and year to be updated','https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=240&q=80','Add the Mangu campus communications lead’s bio here.',0,1,5
) AS seeded
WHERE NOT EXISTS (SELECT 1 FROM team_profiles);
CREATE TABLE IF NOT EXISTS contact_messages(id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,member_id INT UNSIGNED DEFAULT NULL,name VARCHAR(150) NOT NULL,email VARCHAR(150) NOT NULL,subject VARCHAR(200) DEFAULT NULL,message TEXT NOT NULL,is_read TINYINT(1) DEFAULT 0,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX idx_contact_messages_member(member_id,created_at),CONSTRAINT fk_contact_messages_member FOREIGN KEY(member_id) REFERENCES members(id) ON DELETE SET NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS admin_users(id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,username VARCHAR(80) NOT NULL UNIQUE,password_hash VARCHAR(255) NOT NULL,last_login TIMESTAMP NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS contact_message_replies(id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,contact_message_id INT UNSIGNED NOT NULL,sender_type ENUM('admin','member') NOT NULL,sender_member_id INT UNSIGNED DEFAULT NULL,sender_admin_id INT UNSIGNED DEFAULT NULL,message TEXT NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX idx_contact_message_replies_thread(contact_message_id,created_at),CONSTRAINT fk_contact_message_replies_thread FOREIGN KEY(contact_message_id) REFERENCES contact_messages(id) ON DELETE CASCADE,CONSTRAINT fk_contact_message_replies_member FOREIGN KEY(sender_member_id) REFERENCES members(id) ON DELETE SET NULL,CONSTRAINT fk_contact_message_replies_admin FOREIGN KEY(sender_admin_id) REFERENCES admin_users(id) ON DELETE SET NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS member_group_messages(id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,member_id INT UNSIGNED NOT NULL,message TEXT NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX idx_member_group_messages_member_created(member_id,created_at),CONSTRAINT fk_member_group_messages_member FOREIGN KEY(member_id) REFERENCES members(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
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
CREATE TABLE IF NOT EXISTS member_ideas(id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,member_id INT UNSIGNED NOT NULL,title VARCHAR(180) NOT NULL,description TEXT NOT NULL,status ENUM('pending','in_review','accepted','declined','implemented') NOT NULL DEFAULT 'pending',admin_note TEXT DEFAULT NULL,reviewed_by INT UNSIGNED DEFAULT NULL,reviewed_at DATETIME DEFAULT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,INDEX idx_member_ideas_status_created(status,created_at),INDEX idx_member_ideas_member_created(member_id,created_at),CONSTRAINT fk_member_ideas_member FOREIGN KEY(member_id) REFERENCES members(id) ON DELETE CASCADE,CONSTRAINT fk_member_ideas_reviewer FOREIGN KEY(reviewed_by) REFERENCES admin_users(id) ON DELETE SET NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS notifications(id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,title VARCHAR(160) NOT NULL,message TEXT NOT NULL,audience ENUM('public','members') NOT NULL DEFAULT 'public',link VARCHAR(500) DEFAULT NULL,expires_at DATETIME DEFAULT NULL,created_by INT UNSIGNED DEFAULT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX idx_notifications_audience(audience,created_at,expires_at),CONSTRAINT fk_notifications_admin FOREIGN KEY(created_by) REFERENCES admin_users(id) ON DELETE SET NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS notification_reads(notification_id INT UNSIGNED NOT NULL,member_id INT UNSIGNED NOT NULL,read_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(notification_id,member_id),CONSTRAINT fk_notification_reads_notification FOREIGN KEY(notification_id) REFERENCES notifications(id) ON DELETE CASCADE,CONSTRAINT fk_notification_reads_member FOREIGN KEY(member_id) REFERENCES members(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS club_files(id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,title VARCHAR(160) NOT NULL,description VARCHAR(1000) DEFAULT NULL,original_name VARCHAR(255) NOT NULL,folder_path VARCHAR(1000) NOT NULL DEFAULT '',stored_name VARCHAR(64) NOT NULL UNIQUE,mime_type VARCHAR(100) NOT NULL,file_size INT UNSIGNED NOT NULL,share_token CHAR(64) DEFAULT NULL UNIQUE,uploaded_by INT UNSIGNED DEFAULT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX idx_club_files_created(created_at),CONSTRAINT fk_club_files_admin FOREIGN KEY(uploaded_by) REFERENCES admin_users(id) ON DELETE SET NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS club_folders(id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,folder_path VARCHAR(1000) NOT NULL UNIQUE,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO admin_users(username,password_hash) VALUES('admin','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi') ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash);
INSERT INTO members(full_name,reg_number,phone,email,password_hash,course_year,member_type,is_active,expires_at) VALUES('Test Member','TEST/2026/001','0712345678','member@example.test','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','BBIT Year 1','new',1,DATE_ADD(NOW(),INTERVAL 1 YEAR)) ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash),is_active=VALUES(is_active),expires_at=VALUES(expires_at);
INSERT INTO events(title,description,event_date,location,is_online) VALUES
('Digital Skills Bootcamp','Web dev, design and marketing hands-on.',DATE_ADD(NOW(),INTERVAL 7 DAY),'Lab 3, Main Campus',0),
('Freelancing 101','Land your first client on Upwork and Fiverr.',DATE_ADD(NOW(),INTERVAL 14 DAY),'Block C',0),
('Monthly Meetup','Networking and peer feedback.',DATE_ADD(NOW(),INTERVAL 21 DAY),'Online — Zoom',1);
