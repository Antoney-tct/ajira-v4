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
 