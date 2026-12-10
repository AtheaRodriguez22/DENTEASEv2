-- DentEase database (MySQL / MariaDB).
-- WARNING: it DROPS and recreates every table EXCEPT `users`, `auth_tokens` and `password_resets`
-- (existing accounts and their login tokens are kept).

-- Do not run it on a database that holds data you want to keep.
-- Needs MariaDB or MySQL 5.7+ (XAMPP and InfinityFree both work).
-- Same view, triggers and stored procedure as database/supabase-schema.sql (that file is the Postgres/Supabase version).
-- The live site (Supabase + Vercel) does NOT use this file; it is the XAMPP/MySQL copy.
CREATE DATABASE IF NOT EXISTS dentease_db CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE dentease_db;

DROP VIEW IF EXISTS vw_appointment_details;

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

-- ---------------------------------------------------------------- demo accounts (fake, safe to show)
-- Admin   : admin@dentease.com / Admin@12345
-- Patient : demo@dentease.com  / dentease123
INSERT INTO users (full_name, email, password, role)
SELECT 'DentEase Admin', 'admin@dentease.com', '$2y$10$l8TTioRZmgJDqFM9DYenYOYwxmRBjUSdCKuK8a8IaleCLh/Wm2bdS', 'admin' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'admin@dentease.com');
UPDATE users SET full_name = 'DentEase Admin', role = 'admin', status = 'active'
WHERE email = 'admin@dentease.com';

INSERT INTO users (full_name, email, password, role)
SELECT 'DentEase Admin', 'demo@dentease.com', '$2y$10$cB/E5YY8CVKCMtFVMVfFi.o5fxVsIpXoOweg/vURHhfOovjGzxF1W', 'patient' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'demo@dentease.com');

-- ---------------------------------------------------------------- auth tables (kept, like users)
-- "Remember me" and "Forgot password". Created only if missing, so existing tokens are kept.
CREATE TABLE IF NOT EXISTS auth_tokens (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  user_id    INT NOT NULL,
  selector   CHAR(18) NOT NULL UNIQUE,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_user (user_id),
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS password_resets (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  user_id    INT NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_user (user_id),
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- lookups
CREATE TABLE specializations (
  id   INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE hmos (
  id   INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL UNIQUE,
  logo VARCHAR(150) NULL,
  description VARCHAR(300) NULL          -- short text shown when a patient clicks the HMO on the Services page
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
  patient_seen_status VARCHAR(20) NULL,       -- what the patient was last told: confirmed, rejected, or moved
  INDEX idx_slot (dentist_id, appt_date, appt_time),
  INDEX idx_user (user_id),
  FOREIGN KEY (user_id)    REFERENCES users(user_id) ON DELETE SET NULL,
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
  FOREIGN KEY (appointment_id) REFERENCES appointments(appointment_id) ON DELETE CASCADE,
  FOREIGN KEY (changed_by)     REFERENCES users(user_id) ON DELETE SET NULL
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
INSERT INTO hmos (name, description) VALUES
 ('Maxicare', 'Accepted at DentEase partner clinics. Bring your HMO card and a valid ID to your visit, and confirm your plan''s covered procedures and limits with the clinic before booking.'),
 ('iCare',    'Accepted at DentEase partner clinics. Bring your HMO card and a valid ID to your visit, and confirm your plan''s covered procedures and limits with the clinic before booking.'),
 ('Etiqa',    'Accepted at DentEase partner clinics. Bring your HMO card and a valid ID to your visit, and confirm your plan''s covered procedures and limits with the clinic before booking.');

INSERT INTO services (category, name, description, price, duration_min) VALUES
 ('Preventive',   'Oral prophylaxis',  'Professional cleaning to remove plaque and tartar.', 800,  30),
 ('Preventive',   'Routine check-up',  'Exam for cavities and gum disease.',                 500,  30),
 ('Preventive',   'Dental X-ray',      'Imaging for hidden problems.',                       600,  30),
 ('Restorative',  'Filling',           'Tooth-colored filling for cavities.',                1200, 60),
 ('Surgery',      'Tooth extraction',  'Removal of severely decayed teeth.',                 1500, 60),
 ('Surgery',      'Periodontal treatment', 'Scaling and root planing.',                      2500, 60);

-- More services, matching the original Services page (dummy prices)
INSERT INTO services (category, name, description, price, duration_min) VALUES
 ('Restorative',  'Crowns',               'Caps placed over damaged teeth.',               8000, 60),
 ('Restorative',  'Dentures',             'Removable replacements for missing teeth.',    12000, 60),
 ('Restorative',  'Dental implants',      'Permanent titanium-post tooth replacements.',  45000, 90),
 ('Restorative',  'Root canal treatment', 'Removes infected pulp to save the tooth.',      5000, 60),
 ('Cosmetic',     'Teeth whitening',      'In-clinic bleaching for a brighter smile.',     5000, 60),
 ('Cosmetic',     'Veneers',              'Thin shells placed over the front of teeth.',   9000, 60),
 ('Cosmetic',     'Dental bonding',       'Resin used to repair chips or gaps.',           2500, 45),
 ('Orthodontics', 'Braces',               'Correct misaligned teeth and bite issues.',    35000, 45),
 ('Orthodontics', 'Clear aligners',       'A discreet alternative to braces.',            80000, 45),
 ('Orthodontics', 'Retainers',            'Keep teeth aligned after treatment.',           3500, 30),
 ('Surgery',      'Odontectomy',          'Surgical removal of impacted wisdom teeth.',    4500, 90);

INSERT INTO dentists (name, specialization_id, bio) VALUES
 ('Dr. Reyes',  1, 'General dentist focused on preventive care.'),
 ('Dr. Santos', 2, 'Oral surgeon for extractions and gum treatment.'),
 ('Dr. Cruz',   3, 'Orthodontist for braces and alignment.');

INSERT INTO dentist_hmos (dentist_id, hmo_id) VALUES (1,1),(1,2),(2,1),(2,3),(3,2),(3,3);
INSERT INTO dentist_services (dentist_id, service_id) VALUES
 (1,1),(1,2),(1,3),(1,4),(2,5),(2,6),(2,2),(3,2),(3,3),(3,1);

-- Who offers what (the booking form only lists dentists who offer the chosen service)
INSERT IGNORE INTO dentist_services (dentist_id, service_id)
SELECT d.id, s.id FROM dentists d JOIN services s
WHERE (d.name = 'Dr. Reyes'  AND s.category IN ('Preventive', 'Restorative', 'Cosmetic'))
   OR (d.name = 'Dr. Santos' AND s.category = 'Surgery')
   OR (d.name = 'Dr. Cruz'   AND s.category IN ('Orthodontics', 'Preventive'));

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
 ('address',     'Barangay Soro-Soro, Biñan City, Laguna'),
 ('phone',       '0991-278-2217'),
 ('email',       'denteaseclinic@gmail.com'),
 ('hours',       'Mon – Fri: 9:00 AM – 6:00 PM, Saturday: 9:00 AM – 2:00 PM, Sunday: Closed');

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

-- ================================================================
-- DATABASE ADMINISTRATION REQUIREMENTS
-- ================================================================

-- 1. VIEW: Unified appointment summary
CREATE VIEW vw_appointment_details AS
SELECT 
    a.appointment_id AS id,
    a.appointment_id,
    a.user_id,
    a.full_name,
    a.phone,
    a.email,
    a.service_id,
    a.dentist_id,
    a.status,
    a.appt_date,
    a.appt_time,
    a.reason,
    a.reject_reason,
    a.created_at,
    s.name AS service,
    s.price AS service_price,
    s.duration_min,
    d.name AS dentist
FROM appointments a
LEFT JOIN services s ON s.id = a.service_id
LEFT JOIN dentists d ON d.id = a.dentist_id;

-- 2. TRIGGERS: Automatic audit trail into `appointment_logs`
DELIMITER $$

CREATE TRIGGER trg_appointments_after_insert
AFTER INSERT ON appointments
FOR EACH ROW
BEGIN
    INSERT INTO appointment_logs (appointment_id, changed_by, old_status, new_status, note)
    VALUES (
        NEW.appointment_id,
        NEW.user_id,
        NULL,
        NEW.status,
        IF(NEW.user_id IS NULL, 'Walk-in created by admin', 'Booked online by patient')
    );
END$$

CREATE TRIGGER trg_appointments_after_update
AFTER UPDATE ON appointments
FOR EACH ROW
BEGIN

    -- Log status changes (approve, reject, complete, no_show, cancel)
    IF OLD.status <> NEW.status THEN
        INSERT INTO appointment_logs (appointment_id, changed_by, old_status, new_status, note)
        VALUES (
            NEW.appointment_id,
            @current_user_id,
            OLD.status,
            NEW.status,
            CASE 
                WHEN NEW.status = 'rejected'  THEN NEW.reject_reason
                WHEN NEW.status = 'cancelled' THEN 'Cancelled by patient'
                ELSE NULL
            END
        );
    -- Log reschedules (when date or time changes without a status change)
    ELSEIF OLD.appt_date <> NEW.appt_date OR OLD.appt_time <> NEW.appt_time THEN
        INSERT INTO appointment_logs (appointment_id, changed_by, old_status, new_status, note)
        VALUES (
            NEW.appointment_id,
            @current_user_id,
            OLD.status,
            NEW.status,
            CONCAT('Rescheduled to ', NEW.appt_date, ' ', TIME_FORMAT(NEW.appt_time, '%H:%i'))
        );
    END IF;
END$$

-- 3 & 4. STORED PROCEDURE + EXCEPTION HANDLING (`SIGNAL SQLSTATE '45000'`)
DROP PROCEDURE IF EXISTS sp_book_appointment$$

CREATE PROCEDURE sp_book_appointment(
    IN p_user_id INT,
    IN p_full_name VARCHAR(100),
    IN p_dob DATE,
    IN p_gender VARCHAR(20),
    IN p_phone VARCHAR(30),
    IN p_email VARCHAR(120),
    IN p_address VARCHAR(255),
    IN p_service_id INT,
    IN p_dentist_id INT,
    IN p_appt_date DATE,
    IN p_appt_time TIME,
    IN p_reason VARCHAR(255),
    IN p_medical_conditions TEXT,
    IN p_allergies TEXT,
    IN p_medications TEXT,
    IN p_past_treatments TEXT,
    IN p_status VARCHAR(20),
    OUT p_new_id INT
)
BEGIN
    DECLARE v_day_of_week TINYINT;
    DECLARE v_conflict_count INT DEFAULT 0;
    DECLARE v_blocked_count INT DEFAULT 0;
    DECLARE v_sched_count INT DEFAULT 0;

    -- Exception Rule 1: Date cannot be in the past
    IF p_appt_date < CURDATE() THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Appointment date cannot be in the past.';
    END IF;

    -- Exception Rule 2: Dentist must not be blocked on that date
    SELECT COUNT(*) INTO v_blocked_count
    FROM blocked_dates
    WHERE dentist_id = p_dentist_id AND blocked_date = p_appt_date;

    IF v_blocked_count > 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'The selected dentist is unavailable (blocked date) on this day.';
    END IF;

    -- Exception Rule 3: Dentist must work on that day of week
    SET v_day_of_week = WEEKDAY(p_appt_date) + 1;
    SELECT COUNT(*) INTO v_sched_count
    FROM schedules
    WHERE dentist_id = p_dentist_id
      AND day_of_week = v_day_of_week
      AND p_appt_time >= start_time
      AND p_appt_time < end_time;

    IF v_sched_count = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'The selected time is outside the dentist''s working schedule.';
    END IF;

    -- Exception Rule 4: Prevent double-booking on active appointments
    SELECT COUNT(*) INTO v_conflict_count
    FROM appointments
    WHERE dentist_id = p_dentist_id
      AND appt_date = p_appt_date
      AND appt_time = p_appt_time
      AND status IN ('pending', 'confirmed');

    IF v_conflict_count > 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'That time slot was just booked by another patient. Please choose another time.';
    END IF;

    -- All checks passed: Insert appointment (fires trg_appointments_after_insert automatically)
    INSERT INTO appointments (
        user_id, full_name, date_of_birth, gender, phone, email, address,
        service_id, dentist_id, appt_date, appt_time, reason,
        medical_conditions, allergies, medications, past_treatments, status
    ) VALUES (
        p_user_id, p_full_name, p_dob, p_gender, p_phone, p_email, p_address,
        p_service_id, p_dentist_id, p_appt_date, p_appt_time, p_reason,
        p_medical_conditions, p_allergies, p_medications, p_past_treatments,
        COALESCE(NULLIF(p_status, ''), 'pending')
    );

    SET p_new_id = LAST_INSERT_ID();
END$$

DELIMITER ;