-- DentEase database (PostgreSQL / Supabase).
-- WARNING: it DROPS and recreates every table EXCEPT `users`, `auth_tokens` and `password_resets`
-- (existing accounts and their login tokens are kept).

-- Do not run it on a database that holds data you want to keep.
-- Compatible with PostgreSQL 13+ and Supabase SQL Editor.

DROP VIEW IF EXISTS vw_appointment_details;
DROP PROCEDURE IF EXISTS sp_book_appointment;

DROP TABLE IF EXISTS appointment_logs, appointments, blocked_dates, schedules,
    dentist_services, dentist_hmos, dentists, services, hmos, specializations,
    contact_messages, site_visits, settings CASCADE;

-- ---------------------------------------------------------------- users (kept, upgraded)
-- Creates `users` only if it does not exist yet (a new, empty database). Existing accounts are kept.
CREATE TABLE IF NOT EXISTS users (
  user_id    SERIAL PRIMARY KEY,
  full_name  VARCHAR(100) NOT NULL,
  email      VARCHAR(120) NOT NULL UNIQUE,
  password   VARCHAR(255) NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE users
  ADD COLUMN IF NOT EXISTS role   VARCHAR(20) NOT NULL DEFAULT 'patient' CHECK (role IN ('patient','admin')),
  ADD COLUMN IF NOT EXISTS status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active','disabled')),
  ADD COLUMN IF NOT EXISTS phone  VARCHAR(30) NULL;

-- ---------------------------------------------------------------- demo accounts (fake, safe to show)
-- Admin   : admin@dentease.com / Admin@12345
-- Patient : demo@dentease.com  / dentease123
INSERT INTO users (full_name, email, password, role)
SELECT 'Samantha Jurrien Calimoso', 'admin@dentease.com', '$2y$10$l8TTioRZmgJDqFM9DYenYOYwxmRBjUSdCKuK8a8IaleCLh/Wm2bdS', 'admin'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'admin@dentease.com');
UPDATE users SET full_name = 'Samantha Jurrien Calimoso', role = 'admin', status = 'active'
WHERE email = 'admin@dentease.com';

INSERT INTO users (full_name, email, password, role)
SELECT 'Demo Patient', 'demo@dentease.com', '$2y$10$cB/E5YY8CVKCMtFVMVfFi.o5fxVsIpXoOweg/vURHhfOovjGzxF1W', 'patient'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'demo@dentease.com');

-- ---------------------------------------------------------------- auth tables (kept, like users)
-- "Remember me" and "Forgot password". Created only if missing, so existing tokens are kept.
CREATE TABLE IF NOT EXISTS auth_tokens (
  id         SERIAL PRIMARY KEY,
  user_id    INT NOT NULL REFERENCES users(user_id) ON DELETE CASCADE,
  selector   CHAR(18) NOT NULL UNIQUE,
  token_hash CHAR(64) NOT NULL,
  expires_at TIMESTAMP NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_auth_tokens_user ON auth_tokens (user_id);

CREATE TABLE IF NOT EXISTS password_resets (
  id         SERIAL PRIMARY KEY,
  user_id    INT NOT NULL REFERENCES users(user_id) ON DELETE CASCADE,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at TIMESTAMP NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_password_resets_user ON password_resets (user_id);

-- ---------------------------------------------------------------- lookups
CREATE TABLE specializations (
  id   SERIAL PRIMARY KEY,
  name VARCHAR(80) NOT NULL UNIQUE
);

CREATE TABLE hmos (
  id          SERIAL PRIMARY KEY,
  name        VARCHAR(80) NOT NULL UNIQUE,
  logo        VARCHAR(150) NULL,
  description VARCHAR(300) NULL          -- short text shown when a patient clicks the HMO on the Services page
);

-- ---------------------------------------------------------------- dentists and services
CREATE TABLE dentists (
  id                SERIAL PRIMARY KEY,
  name              VARCHAR(100) NOT NULL,
  specialization_id INT NULL REFERENCES specializations(id) ON DELETE SET NULL,
  bio               TEXT NULL,
  photo             VARCHAR(150) NULL,
  is_active         BOOLEAN NOT NULL DEFAULT TRUE
);

CREATE TABLE services (
  id           SERIAL PRIMARY KEY,
  category     VARCHAR(60) NOT NULL DEFAULT 'General',
  name         VARCHAR(100) NOT NULL,
  description  TEXT NULL,
  price        NUMERIC(10,2) NOT NULL DEFAULT 0,
  duration_min INT NOT NULL DEFAULT 30,
  is_active    BOOLEAN NOT NULL DEFAULT TRUE
);

CREATE TABLE dentist_hmos (
  dentist_id INT NOT NULL REFERENCES dentists(id) ON DELETE CASCADE,
  hmo_id     INT NOT NULL REFERENCES hmos(id) ON DELETE CASCADE,
  PRIMARY KEY (dentist_id, hmo_id)
);

CREATE TABLE dentist_services (
  dentist_id INT NOT NULL REFERENCES dentists(id) ON DELETE CASCADE,
  service_id INT NOT NULL REFERENCES services(id) ON DELETE CASCADE,
  PRIMARY KEY (dentist_id, service_id)
);

-- ---------------------------------------------------------------- availability
CREATE TABLE schedules (
  id           SERIAL PRIMARY KEY,
  dentist_id   INT NOT NULL REFERENCES dentists(id) ON DELETE CASCADE,
  day_of_week  SMALLINT NOT NULL,              -- 1 = Monday ... 7 = Sunday
  start_time   TIME NOT NULL,
  end_time     TIME NOT NULL,
  slot_minutes INT NOT NULL DEFAULT 30,
  CONSTRAINT one_row_per_day UNIQUE (dentist_id, day_of_week)
);

CREATE TABLE blocked_dates (
  id           SERIAL PRIMARY KEY,
  dentist_id   INT NOT NULL REFERENCES dentists(id) ON DELETE CASCADE,
  blocked_date DATE NOT NULL,
  reason       VARCHAR(150) NOT NULL DEFAULT 'Blocked',
  CONSTRAINT one_block_per_day UNIQUE (dentist_id, blocked_date)
);

-- ---------------------------------------------------------------- appointments
CREATE TABLE appointments (
  appointment_id      SERIAL PRIMARY KEY,
  user_id             INT NULL REFERENCES users(user_id) ON DELETE SET NULL, -- NULL for walk-ins (no account)
  full_name           VARCHAR(100) NOT NULL,
  date_of_birth       DATE NULL,
  gender              VARCHAR(20) NULL,
  phone               VARCHAR(30) NOT NULL,
  email               VARCHAR(120) NULL,
  address             VARCHAR(255) NULL,
  service_id          INT NULL REFERENCES services(id) ON DELETE SET NULL,
  dentist_id          INT NULL REFERENCES dentists(id) ON DELETE SET NULL,
  appt_date           DATE NOT NULL,
  appt_time           TIME NOT NULL,
  reason              VARCHAR(255) NULL,
  medical_conditions  TEXT NULL,
  allergies           TEXT NULL,
  medications         TEXT NULL,
  past_treatments     TEXT NULL,
  status              VARCHAR(20) NOT NULL DEFAULT 'pending'
                        CHECK (status IN ('pending','confirmed','completed','cancelled','rejected','no_show')),
  admin_notes         TEXT NULL,
  reject_reason       VARCHAR(255) NULL,
  created_at          TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  patient_seen_status VARCHAR(20) NULL       -- what the patient was last told: confirmed, rejected, or moved
);
CREATE INDEX idx_appointments_slot ON appointments (dentist_id, appt_date, appt_time);
CREATE INDEX idx_appointments_user ON appointments (user_id);

CREATE TABLE appointment_logs (
  id             SERIAL PRIMARY KEY,
  appointment_id INT NOT NULL REFERENCES appointments(appointment_id) ON DELETE CASCADE,
  changed_by     INT NULL REFERENCES users(user_id) ON DELETE SET NULL,
  old_status     VARCHAR(20) NULL,
  new_status     VARCHAR(20) NOT NULL,
  note           VARCHAR(255) NULL,
  created_at     TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------------- messages, visits, settings
CREATE TABLE contact_messages (
  id         SERIAL PRIMARY KEY,
  name       VARCHAR(100) NOT NULL,
  email      VARCHAR(120) NOT NULL,
  subject    VARCHAR(150) NULL,
  message    TEXT NOT NULL,
  is_read    BOOLEAN NOT NULL DEFAULT FALSE,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE site_visits (
  visit_date DATE PRIMARY KEY,
  visits     INT NOT NULL DEFAULT 0
);

CREATE TABLE settings (
  skey   VARCHAR(50) PRIMARY KEY,
  svalue TEXT NULL
);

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
INSERT INTO dentist_services (dentist_id, service_id)
SELECT d.id, s.id FROM dentists d CROSS JOIN services s
WHERE (d.name = 'Dr. Reyes'  AND s.category IN ('Preventive', 'Restorative', 'Cosmetic'))
   OR (d.name = 'Dr. Santos' AND s.category = 'Surgery')
   OR (d.name = 'Dr. Cruz'   AND s.category IN ('Orthodontics', 'Preventive'))
ON CONFLICT (dentist_id, service_id) DO NOTHING;

-- Working hours: Reyes Mon-Sat, Santos Mon/Wed/Fri/Sat, Cruz Tue/Thu/Sat (09:00-17:00, 30-minute slots)
INSERT INTO schedules (dentist_id, day_of_week, start_time, end_time, slot_minutes) VALUES
 (1,1,'09:00','17:00',30),(1,2,'09:00','17:00',30),(1,3,'09:00','17:00',30),(1,4,'09:00','17:00',30),(1,5,'09:00','17:00',30),(1,6,'09:00','14:00',30),
 (2,1,'09:00','17:00',30),(2,3,'09:00','17:00',30),(2,5,'09:00','17:00',30),(2,6,'09:00','14:00',30),
 (3,2,'09:00','17:00',30),(3,4,'09:00','17:00',30),(3,6,'09:00','14:00',30);

INSERT INTO contact_messages (name, email, subject, message, is_read) VALUES
 ('Maria L.', 'maria@example.com', 'Do you accept Etiqa?', 'Hello, does the clinic accept Etiqa for cleanings?', FALSE),
 ('Jon P.',   'jon@example.com',   'Saturday hours',       'Are you open this Saturday afternoon?',            FALSE),
 ('Ana R.',   'ana@example.com',   'Thank you',            'Thanks for the quick appointment.',                TRUE);

INSERT INTO settings (skey, svalue) VALUES
 ('clinic_name', 'DentEase'),
 ('address',     'Barangay Soro-Soro, Biñan City, Laguna'),
 ('phone',       '0991-278-2217'),
 ('email',       'denteaseclinic@gmail.com'),
 ('hours',       'Mon – Fri: 9:00 AM – 6:00 PM, Saturday: 9:00 AM – 2:00 PM, Sunday: Closed');

-- Demo appointments with Dr. Reyes, dated around the next Monday (all on working days).
WITH next_mon AS (
  SELECT (CURRENT_DATE + ((8 - EXTRACT(ISODOW FROM CURRENT_DATE)::INT) % 7))::DATE AS mon
)
INSERT INTO appointments (full_name, phone, email, service_id, dentist_id, appt_date, appt_time, reason, status)
SELECT v.full_name, v.phone, v.email, v.service_id, v.dentist_id, (m.mon + v.day_offset), v.appt_time, v.reason, v.status
FROM next_mon m
CROSS JOIN (VALUES
 ('Demo Patient A', '0999 000 0001', 'a@example.com', 1, 1,   0, '10:00'::TIME, 'Cleaning',  'pending'),
 ('Demo Patient B', '0999 000 0002', 'b@example.com', 5, 1,   1, '09:30'::TIME, 'Toothache', 'pending'),
 ('Demo Patient C', '0999 000 0003', 'c@example.com', 2, 1,   1, '14:00'::TIME, 'Check-up',  'pending'),
 ('Demo Patient D', '0999 000 0004', 'd@example.com', 3, 1,   2, '11:00'::TIME, 'X-ray',     'confirmed'),
 ('Demo Patient E', '0999 000 0005', 'e@example.com', 4, 1,  -7, '10:30'::TIME, 'Filling',   'completed'),
 ('Demo Patient F', '0999 000 0006', 'f@example.com', 1, 1,  -6, '13:00'::TIME, 'Cleaning',  'completed'),
 ('Demo Patient G', '0999 000 0007', 'g@example.com', 2, 1,  -5, '15:30'::TIME, 'Check-up',  'no_show'),
 ('Demo Patient H', '0999 000 0008', 'h@example.com', 5, 1, -14, '09:00'::TIME, 'Extraction','rejected')
) AS v(full_name, phone, email, service_id, dentist_id, day_offset, appt_time, reason, status);

INSERT INTO site_visits (visit_date, visits) VALUES (CURRENT_DATE, 1);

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
CREATE OR REPLACE FUNCTION fn_appointments_after_insert()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    INSERT INTO appointment_logs (appointment_id, changed_by, old_status, new_status, note)
    VALUES (
        NEW.appointment_id,
        NEW.user_id,
        NULL,
        NEW.status,
        CASE WHEN NEW.user_id IS NULL THEN 'Walk-in created by admin' ELSE 'Booked online by patient' END
    );
    RETURN NEW;
END;
$$;

CREATE TRIGGER trg_appointments_after_insert
AFTER INSERT ON appointments
FOR EACH ROW
EXECUTE FUNCTION fn_appointments_after_insert();

CREATE OR REPLACE FUNCTION fn_appointments_after_update()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
DECLARE
    v_actor_id INT;
BEGIN
    -- Reads session setting if PHP sets: SELECT set_config('app.current_user_id', '1', true);
    v_actor_id := NULLIF(current_setting('app.current_user_id', true), '')::INT;

    -- Log status changes (approve, reject, complete, no_show, cancel)
    IF OLD.status IS DISTINCT FROM NEW.status THEN
        INSERT INTO appointment_logs (appointment_id, changed_by, old_status, new_status, note)
        VALUES (
            NEW.appointment_id,
            v_actor_id,
            OLD.status,
            NEW.status,
            CASE 
                WHEN NEW.status = 'rejected'  THEN NEW.reject_reason
                WHEN NEW.status = 'cancelled' THEN 'Cancelled by patient'
                ELSE NULL
            END
        );
    -- Log reschedules (when date or time changes without a status change)
    ELSEIF OLD.appt_date IS DISTINCT FROM NEW.appt_date OR OLD.appt_time IS DISTINCT FROM NEW.appt_time THEN
        INSERT INTO appointment_logs (appointment_id, changed_by, old_status, new_status, note)
        VALUES (
            NEW.appointment_id,
            v_actor_id,
            OLD.status,
            NEW.status,
            'Rescheduled to ' || NEW.appt_date || ' ' || TO_CHAR(NEW.appt_time, 'HH24:MI')
        );
    END IF;
    RETURN NEW;
END;
$$;

CREATE TRIGGER trg_appointments_after_update
AFTER UPDATE ON appointments
FOR EACH ROW
EXECUTE FUNCTION fn_appointments_after_update();

-- 3 & 4. STORED PROCEDURE + EXCEPTION HANDLING (`RAISE EXCEPTION` / SQLSTATE 'P0001')
CREATE OR REPLACE PROCEDURE sp_book_appointment(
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
LANGUAGE plpgsql
AS $$
DECLARE
    v_day_of_week SMALLINT;
    v_conflict_count INT := 0;
    v_blocked_count INT := 0;
    v_sched_count INT := 0;
BEGIN
    -- Exception Rule 1: Date cannot be in the past
    IF p_appt_date < CURRENT_DATE THEN
        RAISE EXCEPTION 'Appointment date cannot be in the past.' USING ERRCODE = 'P0001';
    END IF;

    -- Exception Rule 2: Dentist must not be blocked on that date
    SELECT COUNT(*) INTO v_blocked_count
    FROM blocked_dates
    WHERE dentist_id = p_dentist_id AND blocked_date = p_appt_date;

    IF v_blocked_count > 0 THEN
        RAISE EXCEPTION 'The selected dentist is unavailable (blocked date) on this day.' USING ERRCODE = 'P0001';
    END IF;

    -- Exception Rule 3: Dentist must work on that day of week (ISODOW: 1 = Monday ... 7 = Sunday)
    v_day_of_week := EXTRACT(ISODOW FROM p_appt_date)::SMALLINT;
    SELECT COUNT(*) INTO v_sched_count
    FROM schedules
    WHERE dentist_id = p_dentist_id
      AND day_of_week = v_day_of_week
      AND p_appt_time >= start_time
      AND p_appt_time < end_time;

    IF v_sched_count = 0 THEN
        RAISE EXCEPTION 'The selected time is outside the dentist''s working schedule.' USING ERRCODE = 'P0001';
    END IF;

    -- Exception Rule 4: Prevent double-booking on active appointments
    SELECT COUNT(*) INTO v_conflict_count
    FROM appointments
    WHERE dentist_id = p_dentist_id
      AND appt_date = p_appt_date
      AND appt_time = p_appt_time
      AND status IN ('pending', 'confirmed');

    IF v_conflict_count > 0 THEN
        RAISE EXCEPTION 'That time slot was just booked by another patient. Please choose another time.' USING ERRCODE = 'P0001';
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
    )
    RETURNING appointment_id INTO p_new_id;
END;
$$;