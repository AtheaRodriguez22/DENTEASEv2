-- Adds a short description to each HMO. Run once in phpMyAdmin (SQL tab) on dentease_db. Safe to run again.
USE dentease_db;

ALTER TABLE hmos ADD COLUMN IF NOT EXISTS description VARCHAR(300) NULL AFTER logo;

-- Placeholder text for the three demo HMOs. Edit it in Admin > Lookups > HMOs.
UPDATE hmos SET description = 'Accepted at DentEase partner clinics. Bring your HMO card and a valid ID to your visit, and confirm your plan''s covered procedures and limits with the clinic before booking.'
WHERE description IS NULL AND name IN ('Maxicare', 'iCare', 'Etiqa');
