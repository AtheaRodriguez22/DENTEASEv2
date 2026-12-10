-- Demo accounts (change both passwords, or delete them, before real patients use the site):
--   Admin   : admin@dentease.com / Admin@12345
--   Patient : demo@dentease.com  / dentease123

INSERT INTO users (full_name, email, password, role) VALUES
 ('DentEase Admin', 'admin@dentease.com', '$2y$10$l8TTioRZmgJDqFM9DYenYOYwxmRBjUSdCKuK8a8IaleCLh/Wm2bdS', 'admin'),
 ('DentEase Admin',              'demo@dentease.com',  '$2y$10$cB/E5YY8CVKCMtFVMVfFi.o5fxVsIpXoOweg/vURHhfOovjGzxF1W', 'patient')
ON CONFLICT (email) DO NOTHING;

-- Safe to run more than once: the sample data is added only while the dentists table is still empty.
DO $seed$
BEGIN
  IF EXISTS (SELECT 1 FROM dentists) THEN
    RAISE NOTICE 'Sample data skipped: dentists already exist.';
    RETURN;
  END IF;

INSERT INTO specializations (name) VALUES ('General dentistry'), ('Oral surgery'), ('Orthodontics');
INSERT INTO hmos (name, description) VALUES
 ('Maxicare', 'Accepted at DentEase partner clinics. Bring your HMO card and a valid ID to your visit, and confirm your plan''s covered procedures and limits with the clinic before booking.'),
 ('iCare',    'Accepted at DentEase partner clinics. Bring your HMO card and a valid ID to your visit, and confirm your plan''s covered procedures and limits with the clinic before booking.'),
 ('Etiqa',    'Accepted at DentEase partner clinics. Bring your HMO card and a valid ID to your visit, and confirm your plan''s covered procedures and limits with the clinic before booking.');

INSERT INTO services (category, name, description, price, duration_min) VALUES
 ('Preventive',   'Oral prophylaxis',     'Professional cleaning to remove plaque and tartar.', 800,   30),
 ('Preventive',   'Routine check-up',     'Exam for cavities and gum disease.',                 500,   30),
 ('Preventive',   'Dental X-ray',         'Imaging for hidden problems.',                       600,   30),
 ('Restorative',  'Filling',              'Tooth-colored filling for cavities.',                1200,  60),
 ('Surgery',      'Tooth extraction',     'Removal of severely decayed teeth.',                 1500,  60),
 ('Surgery',      'Periodontal treatment','Scaling and root planing.',                          2500,  60),
 ('Restorative',  'Crowns',               'Caps placed over damaged teeth.',                    8000,  60),
 ('Restorative',  'Dentures',             'Removable replacements for missing teeth.',          12000, 60),
 ('Restorative',  'Dental implants',      'Permanent titanium-post tooth replacements.',        45000, 90),
 ('Restorative',  'Root canal treatment', 'Removes infected pulp to save the tooth.',           5000,  60),
 ('Cosmetic',     'Teeth whitening',      'In-clinic bleaching for a brighter smile.',          5000,  60),
 ('Cosmetic',     'Veneers',              'Thin shells placed over the front of teeth.',        9000,  60),
 ('Cosmetic',     'Dental bonding',       'Resin used to repair chips or gaps.',                2500,  45),
 ('Orthodontics', 'Braces',               'Correct misaligned teeth and bite issues.',          35000, 45),
 ('Orthodontics', 'Clear aligners',       'A discreet alternative to braces.',                  80000, 45),
 ('Orthodontics', 'Retainers',            'Keep teeth aligned after treatment.',                3500,  30),
 ('Surgery',      'Odontectomy',          'Surgical removal of impacted wisdom teeth.',         4500,  90);

INSERT INTO dentists (name, specialization_id, bio) VALUES
 ('Dr. Reyes',  1, 'General dentist focused on preventive care.'),
 ('Dr. Santos', 2, 'Oral surgeon for extractions and gum treatment.'),
 ('Dr. Cruz',   3, 'Orthodontist for braces and alignment.');

INSERT INTO dentist_hmos (dentist_id, hmo_id) VALUES (1,1),(1,2),(2,1),(2,3),(3,2),(3,3);

-- Who offers what (the booking form only lists dentists who offer the chosen service)
INSERT INTO dentist_services (dentist_id, service_id)
SELECT d.id, s.id FROM dentists d CROSS JOIN services s
WHERE (d.name = 'Dr. Reyes'  AND s.category IN ('Preventive', 'Restorative', 'Cosmetic'))
   OR (d.name = 'Dr. Santos' AND s.category = 'Surgery')
   OR (d.name = 'Dr. Cruz'   AND s.category IN ('Orthodontics', 'Preventive'))
ON CONFLICT DO NOTHING;

-- Dr. Santos also does Routine check-ups (this link was in the original MySQL seed)
INSERT INTO dentist_services (dentist_id, service_id)
SELECT d.id, s.id FROM dentists d, services s WHERE d.name = 'Dr. Santos' AND s.name = 'Routine check-up'
ON CONFLICT DO NOTHING;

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
 ('hours',       'Mon – Fri: 9:00 AM – 6:00 PM, Saturday: 9:00 AM – 2:00 PM, Sunday: Closed')
ON CONFLICT (skey) DO NOTHING;

-- Demo appointments with Dr. Reyes around next Monday (all on working days).
WITH m AS (SELECT (date_trunc('week', CURRENT_DATE) + INTERVAL '7 days')::date AS mon)
INSERT INTO appointments (full_name, phone, email, service_id, dentist_id, appt_date, appt_time, reason, status)
SELECT v.n, v.p, v.e, v.sid, 1, m.mon + v.off, v.t::time, v.r, v.st
FROM m, (VALUES
 ('Demo Patient A', '0999 000 0001', 'a@example.com', 1,   0, '10:00', 'Cleaning',   'pending'),
 ('Demo Patient B', '0999 000 0002', 'b@example.com', 5,   1, '09:30', 'Toothache',  'pending'),
 ('Demo Patient C', '0999 000 0003', 'c@example.com', 2,   1, '14:00', 'Check-up',   'pending'),
 ('Demo Patient D', '0999 000 0004', 'd@example.com', 3,   2, '11:00', 'X-ray',      'confirmed'),
 ('Demo Patient E', '0999 000 0005', 'e@example.com', 4,  -7, '10:30', 'Filling',    'completed'),
 ('Demo Patient F', '0999 000 0006', 'f@example.com', 1,  -6, '13:00', 'Cleaning',   'completed'),
 ('Demo Patient G', '0999 000 0007', 'g@example.com', 2,  -5, '15:30', 'Check-up',   'no_show'),
 ('Demo Patient H', '0999 000 0008', 'h@example.com', 5, -14, '09:00', 'Extraction', 'rejected')
) AS v(n, p, e, sid, off, t, r, st);

INSERT INTO site_visits (visit_date, visits) VALUES (CURRENT_DATE, 1) ON CONFLICT (visit_date) DO NOTHING;

END $seed$;
