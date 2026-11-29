-- DentEase database upgrade for the Admin side.
-- Run in phpMyAdmin: select the dentease_db database, open the SQL tab, paste and run.
--
-- WARNING: this DROPS and recreates every table EXCEPT `users` (your accounts are kept).
-- The old test rows in `appointments` are deleted. Do not run it on a database with real data.
-- Needs MariaDB or MySQL 5.7+ (XAMPP and InfinityFree both work).

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS appointment_logs, appointments, blocked_dates, schedules,
    dentist_services, dentist_hmos, dentists, services, hmos, specializations,
    contact_messages, site_visits, settings;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------- users (kept, upgraded)
-- Creates `users` only if it does not exist yet (a new, empty database). Existing accounts are kept.
CREATE TABLE IF NOT EXISTS users (
  user_id    INT AUTO_INCREMENT PRIMARY KEY,
  full_name  VARCHAR(100) NOT NULL,
  email      VARCHAR(120) NOT NULL UNIQUE,
  password   VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

ALTER TABLE users
  ADD COLUMN IF NOT EXISTS role   ENUM('patient','admin') NOT NULL DEFAULT 'patient',
  ADD COLUMN IF NOT EXISTS status ENUM('active','disabled') NOT NULL DEFAULT 'active',
  ADD COLUMN IF NOT EXISTS phone  VARCHAR(30) NULL;

-- ---------------------------------------------------------------- lookups
CREATE TABLE specializations (
  id   INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE hmos (
  id   INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL UNIQUE,
  logo VARCHAR(150) NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- dentists and services
CREATE TABLE dentists (
  id                INT AUTO_INCREMENT PRIMARY KEY,
  name              VARCHAR(100) NOT NULL,
  specialization_id INT NULL,
  bio               TEXT NULL,
  photo             VARCHAR(150) NULL,
  is_active         TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (specialization_id) REFERENCES specializations(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE services (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  category     VARCHAR(60) NOT NULL DEFAULT 'General',
  name         VARCHAR(100) NOT NULL,
  description  TEXT NULL,
  price        DECIMAL(10,2) NOT NULL DEFAULT 0,
  duration_min INT NOT NULL DEFAULT 30,
  is_active    TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE dentist_hmos (
  dentist_id INT NOT NULL,
  hmo_id     INT NOT NULL,
  PRIMARY KEY (dentist_id, hmo_id),
  FOREIGN KEY (dentist_id) REFERENCES dentists(id) ON DELETE CASCADE,
  FOREIGN KEY (hmo_id)     REFERENCES hmos(id)     ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE dentist_services (
  dentist_id INT NOT NULL,
  service_id INT NOT NULL,
  PRIMARY KEY (dentist_id, service_id),
  FOREIGN KEY (dentist_id) REFERENCES dentists(id) ON DELETE CASCADE,
  FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- availability
CREATE TABLE schedules (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  dentist_id   INT NOT NULL,
  day_of_week  TINYINT NOT NULL,              -- 1 = Monday ... 7 = Sunday
  start_time   TIME NOT NULL,
  end_time     TIME NOT NULL,
  slot_minutes INT NOT NULL DEFAULT 30,
  UNIQUE KEY one_row_per_day (dentist_id, day_of_week),
  FOREIGN KEY (dentist_id) REFERENCES dentists(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE blocked_dates (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  dentist_id   INT NOT NULL,
  blocked_date DATE NOT NULL,
  reason       VARCHAR(150) NOT NULL DEFAULT 'Blocked',
  UNIQUE KEY one_block_per_day (dentist_id, blocked_date),
  FOREIGN KEY (dentist_id) REFERENCES dentists(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- appointments
CREATE TABLE appointments (
  appointment_id     INT AUTO_INCREMENT PRIMARY KEY,
  user_id            INT NULL,                 -- NULL for walk-ins (no account)
  full_name          VARCHAR(100) NOT NULL,
  date_of_birth      DATE NULL,
  gender             VARCHAR(20) NULL,
  phone              VARCHAR(30) NOT NULL,
  email              VARCHAR(120) NULL,
  address            VARCHAR(255) NULL,
  service_id         INT NULL,
  dentist_id         INT NULL,
  appt_date          DATE NOT NULL,
  appt_time          TIME NOT NULL,
  reason             VARCHAR(255) NULL,
  medical_conditions TEXT NULL,
  allergies          TEXT NULL,
  medications        TEXT NULL,
  past_treatments    TEXT NULL,
  status             ENUM('pending','confirmed','completed','cancelled','rejected','no_show') NOT NULL DEFAULT 'pending',
  admin_notes        TEXT NULL,
  reject_reason      VARCHAR(255) NULL,
  created_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_slot (dentist_id, appt_date, appt_time),
  INDEX idx_user (user_id),
  FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE SET NULL,
  FOREIGN KEY (dentist_id) REFERENCES dentists(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE appointment_logs (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  appointment_id INT NOT NULL,
  changed_by     INT NULL,
  old_status     VARCHAR(20) NULL,
  new_status     VARCHAR(20) NOT NULL,
  note           VARCHAR(255) NULL,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (appointment_id) REFERENCES appointments(appointment_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- messages, visits, settings
CREATE TABLE contact_messages (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(100) NOT NULL,
  email      VARCHAR(120) NOT NULL,
  subject    VARCHAR(150) NULL,
  message    TEXT NOT NULL,
  is_read    TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE site_visits (
  visit_date DATE PRIMARY KEY,
  visits     INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE settings (
  skey   VARCHAR(50) PRIMARY KEY,
  svalue TEXT NULL
) ENGINE=InnoDB;

-- ================================================================ DEMO DATA (fake, safe to show)
INSERT INTO specializations (name) VALUES ('General dentistry'), ('Oral surgery'), ('Orthodontics');
INSERT INTO hmos (name) VALUES ('Maxicare'), ('iCare'), ('Etiqa');

INSERT INTO services (category, name, description, price, duration_min) VALUES
 ('Preventive',   'Oral prophylaxis',  'Professional cleaning to remove plaque and tartar.', 800,  30),
 ('Preventive',   'Routine check-up',  'Exam for cavities and gum disease.',                 500,  30),
 ('Preventive',   'Dental X-ray',      'Imaging for hidden problems.',                       600,  30),
 ('Restorative',  'Filling',           'Tooth-colored filling for cavities.',                1200, 60),
 ('Surgery',      'Tooth extraction',  'Removal of severely decayed teeth.',                 1500, 60),
 ('Surgery',      'Periodontal treatment', 'Scaling and root planing.',                      2500, 60);

INSERT INTO dentists (name, specialization_id, bio) VALUES
 ('Dr. Reyes',  1, 'General dentist focused on preventive care.'),
 ('Dr. Santos', 2, 'Oral surgeon for extractions and gum treatment.'),
 ('Dr. Cruz',   3, 'Orthodontist for braces and alignment.');

INSERT INTO dentist_hmos (dentist_id, hmo_id) VALUES (1,1),(1,2),(2,1),(2,3),(3,2),(3,3);
INSERT INTO dentist_services (dentist_id, service_id) VALUES
 (1,1),(1,2),(1,3),(1,4),(2,5),(2,6),(2,2),(3,2),(3,3),(3,1);

-- Working hours: Reyes Mon-Sat, Santos Mon/Wed/Fri/Sat, Cruz Tue/Thu/Sat (09:00-17:00, 30-minute slots)
INSERT INTO schedules (dentist_id, day_of_week, start_time, end_time, slot_minutes) VALUES
 (1,1,'09:00','17:00',30),(1,2,'09:00','17:00',30),(1,3,'09:00','17:00',30),(1,4,'09:00','17:00',30),(1,5,'09:00','17:00',30),(1,6,'09:00','14:00',30),
 (2,1,'09:00','17:00',30),(2,3,'09:00','17:00',30),(2,5,'09:00','17:00',30),(2,6,'09:00','14:00',30),
 (3,2,'09:00','17:00',30),(3,4,'09:00','17:00',30),(3,6,'09:00','14:00',30);

INSERT INTO contact_messages (name, email, subject, message, is_read) VALUES
 ('Maria L.', 'maria@example.com', 'Do you accept Etiqa?', 'Hello, does the clinic accept Etiqa for cleanings?', 0),
 ('Jon P.',   'jon@example.com',   'Saturday hours',       'Are you open this Saturday afternoon?',            0),
 ('Ana R.',   'ana@example.com',   'Thank you',            'Thanks for the quick appointment.',                1);

INSERT INTO settings (skey, svalue) VALUES
 ('clinic_name', 'DentEase'),
 ('address',     'Barangay Soro-Soro, Binan City, Laguna'),
 ('phone',       '0991-278-2217'),
 ('email',       'denteaseclinicAI@gmail.com'),
 ('hours',       'Mon-Fri 9:00 AM-6:00 PM, Sat 9:00 AM-2:00 PM, Sunday closed');

-- Demo appointments with Dr. Reyes, dated around the next Monday (all on working days).
SET @mon = DATE_ADD(CURDATE(), INTERVAL (7 - WEEKDAY(CURDATE())) DAY);
INSERT INTO appointments (full_name, phone, email, service_id, dentist_id, appt_date, appt_time, reason, status) VALUES
 ('Demo Patient A', '0999 000 0001', 'a@example.com', 1, 1, DATE_ADD(@mon, INTERVAL 0 DAY), '10:00', 'Cleaning',  'pending'),
 ('Demo Patient B', '0999 000 0002', 'b@example.com', 5, 1, DATE_ADD(@mon, INTERVAL 1 DAY), '09:30', 'Toothache', 'pending'),
 ('Demo Patient C', '0999 000 0003', 'c@example.com', 2, 1, DATE_ADD(@mon, INTERVAL 1 DAY), '14:00', 'Check-up',  'pending'),
 ('Demo Patient D', '0999 000 0004', 'd@example.com', 3, 1, DATE_ADD(@mon, INTERVAL 2 DAY), '11:00', 'X-ray',     'confirmed'),
 ('Demo Patient E', '0999 000 0005', 'e@example.com', 4, 1, DATE_SUB(@mon, INTERVAL 7 DAY), '10:30', 'Filling',   'completed'),
 ('Demo Patient F', '0999 000 0006', 'f@example.com', 1, 1, DATE_SUB(@mon, INTERVAL 6 DAY), '13:00', 'Cleaning',  'completed'),
 ('Demo Patient G', '0999 000 0007', 'g@example.com', 2, 1, DATE_SUB(@mon, INTERVAL 5 DAY), '15:30', 'Check-up',  'no_show'),
 ('Demo Patient H', '0999 000 0008', 'h@example.com', 5, 1, DATE_SUB(@mon, INTERVAL 14 DAY),'09:00', 'Extraction','rejected');
INSERT INTO site_visits (visit_date, visits) VALUES (CURDATE(), 1);