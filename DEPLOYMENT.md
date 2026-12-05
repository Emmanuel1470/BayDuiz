# Bay Diuz Ltd — Installation & Deployment Guide (cPanel)

Target: **https://baydiuz.evacosolutions.com.ng/**
Requirements: PHP 8.2+ (8.1 minimum), MySQL 5.7+/8 or MariaDB 10.3+, Apache with `.htaccess` (standard cPanel). No Node.js, Composer, SSH or server packages needed.

## What is in this package

```
database.sql          ← import this in phpMyAdmin
DEPLOYMENT.md         ← this guide
README.md             ← feature overview
public_html/          ← upload the CONTENTS of this folder to the domain's document root
  index.php, inventory.php, vehicle.php, services.php, financing.php, about.php, contact.php
  inquiry.php (form handler), api.php, sitemap.php (/sitemap.xml), 404.php, robots.txt
  .htaccess, .user.ini
  admin/              ← admin portal (https://…/admin/)
  install/            ← one-time setup (locks itself after use)
  includes/           ← PHP code + config (blocked from the web)
  assets/             ← CSS, JS, logo
  uploads/            ← vehicle & site images (PHP execution disabled)
```

---

## 1. Create the MySQL database
cPanel → **MySQL® Databases** → *Create New Database* → e.g. `baydiuz` (cPanel makes it `cpaneluser_baydiuz`).

## 2. Create a database user
Same page → *MySQL Users* → *Add New User* → e.g. `bdzuser` with a strong generated password. Save the password.

## 3. Assign privileges
*Add User To Database* → choose the user and database → tick **ALL PRIVILEGES** → *Make Changes*.

## 4. Import the SQL file
cPanel → **phpMyAdmin** → select `cpaneluser_baydiuz` on the left → **Import** → choose `database.sql` → **Go**.
You should see 15 tables. (If you skip this step, the installer in step 8 creates the tables for you.)
No vehicles and no admin accounts are created by this file.

## 5. Upload the website files
cPanel → **File Manager** → open the domain's document root (for this subdomain usually `public_html/baydiuz.evacosolutions.com.ng/` — check cPanel → *Domains* for the exact folder).
1. Back up / remove the old static files (`*.html`, `assets/`). Old `.html` links are automatically redirected to the new pages, so Google rankings are kept.
2. Upload the ZIP, then **Extract** it.
3. Move everything from the extracted `public_html/` folder into the document root. Turn on *Settings → Show Hidden Files* so `.htaccess` and `.user.ini` are visible and copied.

## 6. Update the database configuration
In File Manager, open `includes/`, copy **`config.sample.php`** to **`config.php`**, then *Edit* `config.php`:

```php
'db_host'    => 'localhost',
'db_name'    => 'cpaneluser_baydiuz',
'db_user'    => 'cpaneluser_bdzuser',
'db_pass'    => 'the-password-from-step-2',
'site_url'   => 'https://baydiuz.evacosolutions.com.ng',
'install_key'=> 'choose-a-private-phrase-here',   // 12+ characters, used once in step 8
```
`includes/` is blocked from browsers, and PHP files never display their contents.
*Optional extra hardening:* save the file one level above the web root as `baydiuz-config.php` instead — the site checks there first.

## 7. Set directory permissions
| Path | Permission |
|---|---|
| folders (incl. `uploads/` and its sub-folders, `includes/`) | **755** |
| files | **644** |
| `includes/config.php` | **640** (or 600 if your host runs PHP as your user — most cPanel hosts do) |

Do **not** use 777. In cPanel, select PHP 8.2 or newer under **MultiPHP Manager**, and make sure the extensions `pdo_mysql`, `gd`, `fileinfo` and `mbstring` are ticked under **Select PHP Version → Extensions** (they are on by default on most hosts).

## 8. Create the first admin account
Visit **https://baydiuz.evacosolutions.com.ng/install/**
* The page checks the server (all items should show ✓).
* Enter the `install_key` from step 6, your name, email, a username (not "admin") and a password (10+ characters, letters and numbers).
* You are signed straight into the dashboard. The installer then **locks itself permanently** (`includes/install.lock`); you may also delete the `install/` folder.
* Afterwards you can blank out `install_key` in `config.php`.

Until this step is done, every page of the site redirects to the installer.

## 9. Test vehicle uploads
Admin → **Add New Vehicle** → fill in title, brand, model, year, price → drag in 3–4 photos (phone photos are fine — they're resized in the browser before upload) → **Save vehicle**.
Then **Manage images**: set the main photo, drag to reorder, add alt text, replace and delete a photo.
If an upload fails with a size message, check that `.user.ini` was uploaded (it raises the PHP limit to 16 MB; takes up to 5 minutes to apply).

## 10. Test the website and admin portal
* Homepage shows the vehicle in *Featured Cars*; Inventory lists it; filters work; the vehicle opens at `/vehicles/your-vehicle-slug/`.
* Submit the Contact form → it appears in **Customer Inquiries** (and an alert email goes to the *notify email* in Settings).
* Change the phone number in **Website Settings** → it updates across the site.
* Test on a phone: menu, gallery swipe, WhatsApp and Call buttons.
* If vehicle links show *Not Found*, mod_rewrite is off: Settings → untick *Use friendly vehicle links*.

## 11. Enable HTTPS
1. cPanel → **SSL/TLS Status** → *Run AutoSSL* (free certificate) for the subdomain.
2. Once `https://` loads without warnings, open `.htaccess` and remove the `#` from the three *Force HTTPS* lines.
3. Optional: also enable the `Strict-Transport-Security` header line.
4. Confirm `site_url` in `config.php` starts with `https://`.
Secure session cookies switch on automatically under HTTPS.

## 12. After launch
* Submit `https://baydiuz.evacosolutions.com.ng/sitemap.xml` in Google Search Console (paste the verification code in Settings → SEO).
* Review **Testimonials** (the three from the old site were carried over — keep only genuine ones) and **Website Content**.
* Add staff accounts under **Admin Users** with the *Editor* role for people who only manage vehicles and inquiries.
* Back up regularly: cPanel → **Backup** (database + `uploads/` folder).

---

## Troubleshooting
| Problem | Fix |
|---|---|
| Blank page / “temporary problem” | Set `'debug' => true` in `config.php` briefly to see the error; check cPanel → *Errors*. Set back to `false`. |
| “Database connection ✗” in installer | Check the full prefixed db name/user and password; the user must be added to the database with ALL PRIVILEGES. |
| 500 error right after upload | Some hosts disallow a directive in `.htaccess`; remove the `<IfModule mod_headers.c>` block first, then retest. |
| Images won't upload | Permissions on `uploads/` must be 755; GD must be enabled; check the limit shown at the bottom of Settings. |
| Locked out of all admin accounts | phpMyAdmin → `admins` table → delete all rows; File Manager → delete `includes/install.lock`; set a new `install_key`; visit `/install/` again. |
| Forgot one admin's password | A Super Admin can set a new one in **Admin Users → Edit**. |
