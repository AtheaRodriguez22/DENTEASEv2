-- Step 3 data update for dentease_db. Run in phpMyAdmin (SQL tab). Safe to run more than once.
USE dentease_db;

-- ------------------------------------------------------------------ PART A (recommended)
-- The patient footer and the Contact page now read the clinic details from Admin > Settings.
-- This makes the stored values match the text that was hardcoded in your pages before.
INSERT INTO settings (skey, svalue) VALUES
  ('email',   'denteaseclinic@gmail.com'),
  ('phone',   '0991-278-2217'),
  ('address', 'Barangay Soro-Soro, Biñan City, Laguna'),
  ('hours',   'Mon – Fri: 9:00 AM – 6:00 PM, Saturday: 9:00 AM – 2:00 PM, Sunday: Closed')
ON DUPLICATE KEY UPDATE svalue = VALUES(svalue);

-- ------------------------------------------------------------------ PART B (optional)
-- The Services page now shows only what is in the `services` table. Your old hardcoded page had
-- more services than the 6 in the database. This adds them (dummy prices) and assigns them to dentists
-- so patients can book them. Skip this part if you prefer to add services yourself in the admin.
INSERT INTO services (category, name, description, price, duration_min)
SELECT t.category, t.name, t.description, t.price, t.duration_min FROM (
  SELECT 'Restorative'  AS category, 'Crowns'                  AS name, 'Caps placed over damaged teeth.'                 AS description,  8000 AS price,  60 AS duration_min
  UNION ALL SELECT 'Restorative',  'Dentures',                'Removable replacements for missing teeth.',                 12000, 60
  UNION ALL SELECT 'Restorative',  'Dental implants',         'Permanent titanium-post tooth replacements.',               45000, 90
  UNION ALL SELECT 'Restorative',  'Root canal treatment',    'Removes infected pulp to save the tooth.',                   5000, 60
  UNION ALL SELECT 'Cosmetic',     'Teeth whitening',         'In-clinic bleaching for a brighter smile.',                  5000, 60
  UNION ALL SELECT 'Cosmetic',     'Veneers',                 'Thin shells placed over the front of teeth.',                9000, 60
  UNION ALL SELECT 'Cosmetic',     'Dental bonding',          'Resin used to repair chips or gaps.',                        2500, 45
  UNION ALL SELECT 'Orthodontics', 'Braces',                  'Correct misaligned teeth and bite issues.',                 35000, 45
  UNION ALL SELECT 'Orthodontics', 'Clear aligners',          'A discreet alternative to braces.',                         80000, 45
  UNION ALL SELECT 'Orthodontics', 'Retainers',               'Keep teeth aligned after treatment.',                        3500, 30
  UNION ALL SELECT 'Surgery',      'Odontectomy',             'Surgical removal of impacted wisdom teeth.',                 4500, 90
) AS t
WHERE NOT EXISTS (SELECT 1 FROM services s WHERE s.name = t.name);

-- Who offers what (the booking form only lists dentists who offer the chosen service)
INSERT IGNORE INTO dentist_services (dentist_id, service_id)
SELECT d.id, s.id
FROM dentists d JOIN services s
WHERE (d.name = 'Dr. Reyes'  AND s.category IN ('Preventive', 'Restorative', 'Cosmetic'))
   OR (d.name = 'Dr. Santos' AND s.category = 'Surgery')
   OR (d.name = 'Dr. Cruz'   AND s.category IN ('Orthodontics', 'Preventive'));
