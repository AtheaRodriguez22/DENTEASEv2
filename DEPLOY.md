# DentEase v2 on Supabase + Vercel

Login, Sign Up, Forgot Password and Reset Password were **not edited**. Everything underneath them was adapted.

## 1. What changed and why

| Area | Before (XAMPP) | Now (Supabase + Vercel) |
|---|---|---|
| Database | MySQL, password in `includes/config.php` | Supabase Postgres, secrets in environment variables (`includes/config.php` holds none) |
| SQL | MySQL-only functions (`CURDATE`, `DATE_FORMAT`, `GROUP_CONCAT`, `ON DUPLICATE KEY`, `TIME_FORMAT`, `IF`, `SUM(a = b)`) | Postgres equivalents in 14 files (admin pages, reports, dashboard, availability, my-appointments, contact page) |
| Login page's `mysqli` calls | real MySQL driver | `includes/db-v2.php` emulates the few `mysqli` methods that page uses, on top of Postgres. The page itself is untouched |
| Forgot Password's `DATE_ADD(NOW(), INTERVAL 1 HOUR)` | MySQL syntax | `includes/pdo.php` rewrites that one expression to Postgres syntax |
| Hosting | Apache runs each `.php` file | `vercel.json` + `api/index.php` route every request to the right page. Only `patient/*.php`, `admin/*.php` and `index.php` can be reached; `includes/` and `database/` never can |
| Database administration (view, triggers, stored procedure, exception handling) | MySQL `vw_appointment_details`, two triggers, `sp_book_appointment` with `SIGNAL SQLSTATE '45000'` | Same objects in Postgres, at the end of `supabase-schema.sql`: `CREATE VIEW`, two `plpgsql` trigger functions, `CREATE PROCEDURE sp_book_appointment` with `RAISE EXCEPTION` (SQLSTATE `P0001`). PHP books through `CALL sp_book_appointment(...)`, reads the view in `SELECT_APPT`, and tells the triggers who is acting with `db_set_actor()` (Postgres replacement for `SET @current_user_id`) |
| Login sessions | PHP files on disk | Table `php_sessions` (`includes/session-db.php`), because Vercel has no shared disk |
| Photos and HMO logos | saved in `/uploads` | Supabase Storage bucket `dentease-uploads` (falls back to `/uploads` on XAMPP when the Supabase keys are not set) |
| Static files | served by Apache | `scripts/copy-static.js` copies CSS, JS and images to `public/` at build time (no PHP source is copied) |
| Git | `.vs/` and DB settings were tracked | `.gitignore` added (secrets, `.vs`, `.vercel`); `.vercelignore` keeps `.git`, `.vs`, `database`, `uploads` and this file out of the deployment |

Search in admin > Appointments is case-insensitive (`ILIKE`), and email login is case-insensitive (`citext`), as it was on MySQL.

## 2. Project files

Everything in this list is part of the deployable project and belongs in Git.

- **App:** `admin/`, `patient/`, `includes/`, `index.php`
- **Vercel setup:** `api/index.php`, `vercel.json`, `package.json`, `scripts/copy-static.js`
- **Git settings:** `.gitignore`, `.vercelignore`
- **Database record:** `database/supabase-schema.sql`, `database/supabase-seed-demo.sql`
- **Notes:** `DEPLOY.md`
- **Uploads placeholder:** `uploads/.gitkeep`

Never commit:

- `includes/config.local.php` (holds the database password; ignored by `.gitignore`)
- `.vs/` (Visual Studio cache)
- Zip files
- Images in `uploads/` other than `.gitkeep`

`database/dentease.sql` is the MySQL version for XAMPP, with the same view, triggers and stored procedure as `supabase-schema.sql`. The Supabase + Vercel site does not use it; keep it in Git as the MySQL copy of the database.

## 3. Supabase (project `kpxmlfieasomxomlvztv`)

1. **SQL Editor > New query**: paste `database/supabase-schema.sql` > Run.
   **It is safe to run again on a database that already has data** (tables use `IF NOT EXISTS`; the view, functions, triggers and procedure use `CREATE OR REPLACE` / `DROP ... IF EXISTS`). Re-run it whenever this file changes.
   It creates every table, turns on Row Level Security (blocks Supabase's public API, so password hashes and patient data cannot be read with the public key), sets the Manila timezone, and creates the `dentease-uploads` storage bucket.
2. *(Demo/defense only)* Run `database/supabase-seed-demo.sql` (also safe to run twice: the sample data is skipped once dentists exist) for sample dentists, services, HMOs and the two demo accounts. The admin account is named `DentEase Admin`.
   For real use skip it, then create your admin: run `php -r "echo password_hash('YourStrongPassword', PASSWORD_DEFAULT);"` and in the SQL Editor
   `INSERT INTO users (full_name,email,password,role) VALUES ('Your Name','you@example.com','<paste hash>','admin');`
3. **Project Settings > Database > Connection string > Transaction pooler**. Copy host, port (6543), user (`postgres.kpxmlfieasomxomlvztv`). The password is the one you set when creating the project (reset it on the same page if lost).
4. **Project Settings > API Keys**: copy the **secret / service_role** key. It stays on the server only.

### Checks after setup

Run each in the SQL Editor.

**View, triggers and procedure exist**

```sql
SELECT 'view' AS kind, table_name AS name FROM information_schema.views WHERE table_schema = 'public'
UNION ALL SELECT 'trigger', trigger_name FROM information_schema.triggers WHERE trigger_schema = 'public'
UNION ALL SELECT 'procedure', routine_name FROM information_schema.routines WHERE routine_schema = 'public' AND routine_type = 'PROCEDURE';
```

Expected: `vw_appointment_details`, `trg_appointments_after_insert`, `trg_appointments_after_update`, `sp_book_appointment`.

**The procedure rejects bad bookings** (each should fail with a plain message, nothing is saved)

```sql
CALL sp_book_appointment(NULL,'Test',NULL,NULL,'0900',NULL,NULL,1,1,'2020-01-01','10:00','x',NULL,NULL,NULL,NULL,'pending',NULL);
-- ERROR: Appointment date cannot be in the past.
```

**Demo accounts exist with the right roles**

```sql
SELECT full_name, email, role FROM users ORDER BY role;
```

Expected: `DentEase Admin` (`admin`) and the demo patient (`patient`).

**Flag columns are `smallint`.** The PHP code uses `1 - is_active` and `is_read = 0`, which fail on `boolean`.

```sql
SELECT table_name, column_name, data_type
FROM information_schema.columns
WHERE table_schema = 'public'
  AND column_name IN ('is_active', 'is_read');
```

Expected: `dentists.is_active`, `services.is_active` and `contact_messages.is_read`, all `smallint`.

**Token columns keep their fixed lengths** (remember-me login and password reset depend on them).

```sql
SELECT table_name, column_name, character_maximum_length
FROM information_schema.columns
WHERE table_schema = 'public'
  AND column_name IN ('selector', 'token_hash');
```

Expected: `auth_tokens.selector` = 18, `auth_tokens.token_hash` = 64, `password_resets.token_hash` = 64.

## 4. Vercel

1. Push this folder to GitHub, then **Add New > Project** and import the repo. Leave Framework Preset as **Other**; `vercel.json` sets everything.
2. **Settings > Environment Variables** (all environments):

| Name | Value |
|---|---|
| `DB_HOST` | pooler host from step 3.3 (looks like `aws-0-xx-xxxx-x.pooler.supabase.com`) |
| `DB_PORT` | `6543` |
| `DB_NAME` | `postgres` |
| `DB_USER` | `postgres.kpxmlfieasomxomlvztv` |
| `DB_PASS` | your database password |
| `SUPABASE_URL` | `https://kpxmlfieasomxomlvztv.supabase.co` |
| `SUPABASE_SERVICE_KEY` | the secret key from step 3.4 |
| `RESET_DEMO_MODE` | `true` for the demo (see section 7); `false` once email works |

3. Deploy. Open the site, then check:
   - the Services page lists services
   - you can log in as admin
   - you can approve an appointment
   - you can upload a dentist photo

## 5. Pushing changes to Git

Work on the `Calimoso` branch.

```bash
git status                      # .vs/ and config.local.php must not be listed
git add -A
git commit -m "Adapt DentEase for Supabase + Vercel"
git push origin Calimoso
```

If `.vs/` is still tracked, run `git rm -r --cached .vs` once first.

## 6. Running on your computer

- Copy `includes/config.local.example.php` to `includes/config.local.php` and fill in the Supabase values (use port `5432` there). The file is ignored by Git.
- In XAMPP's `php.ini`, remove the `;` before `extension=pdo_pgsql` and `extension=pgsql`, then restart Apache.
- MySQL / `database/dentease.sql` is no longer used.

## 7. Things to know before real use

- **Forgot Password in demo mode shows the reset link on the page.** Anyone who knows an email address (including the admin's) can reset that account. Fine for a demo; not for real patients. Real email needs the Forgot Password page to send through an email service (Vercel cannot use PHP `mail()`), which means editing that page, so it was left as is.
- Change or delete the two demo accounts (`admin@dentease.com`, `demo@dentease.com`); their passwords are in the repo.
- Supabase free projects pause after about a week without activity. Open the dashboard and restore the project before a demo or defense.
- Vercel's free (Hobby) plan is meant for non-commercial use. A live clinic deployment may need a paid plan.
- The PHP runtime is the community package `vercel-php` (pinned to 0.7.4, PHP 8.3), not an official Vercel runtime.