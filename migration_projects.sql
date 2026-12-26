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
