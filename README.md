# ICCR e-APAR

Annual Performance Assessment Report (APAR) portal for ICCR Headquarters, Regional Offices and Missions/Posts abroad.

Laravel 12 · PHP 8.2+ · MySQL 8 / MariaDB 10.4+ · Bootstrap 5 (all files served locally, no CDN, no npm build).

---

## 1. What it does

| Who | What they can do |
|---|---|
| **Employee** | Fills the self-appraisal (form built by Admin), chooses Reporting Officer (RO) and Reviewing Officer (RVO), tracks status, sees grades **only after disclosure**, accepts or files a representation, downloads the final PDF. |
| **Reporting Officer** | Grades each parameter 1–10, pen picture, integrity, fitness for promotion, extra fields set by Admin. Can return to employee, or **transfer** the APAR to the correct officer. |
| **Reviewing Officer** | Sees the RO assessment, agrees or gives own grades (reason required). Can return to RO or transfer. |
| **Receiving officer of a transfer** | Sees only the self-appraisal until they **accept**. Accept moves the APAR to them; decline (with reason) keeps it with the sender. |
| **Admin Section** (role `admin`) | Monitoring dashboard, accept & disclose, return, record representation decisions, cycles & due dates, switch RVO / representation stages on or off, **drag-and-drop form builder**, grading scale, Excel upload of employees, reminders, year-wise archive. |
| **Super Admin** | Everything above, plus: create employee logins, roles, **designations** (with seniority level and APAR form), offices/Missions, **reassign RO/RVO at any time** (override, no acceptance needed), audit trail, verify a PDF. |

Workflow: Self-appraisal → Reporting Officer → Reviewing Officer → Administration → Disclosure → Representation (optional) → Final & archived.

### Data protection built in
- **Sealed grades**: grades and remarks are hidden from the employee until Administration accepts the APAR. This also applies to Admins and Super Admins for **their own** APAR, and they cannot accept their own APAR.
- **Encrypted at rest**: self-appraisal, grades, scores, remarks and representations are stored AES-256 encrypted (Laravel encrypted casts). A database dump alone reveals nothing. **Back up `APP_KEY` safely: without it these records cannot be read.**
- **Server-side validation of everything**, including every admin-built field (type, required, options, lengths, number ranges, selections). Unknown inputs are dropped, never stored. The form builder's own output is validated again on the server.
- **Frozen forms**: each APAR keeps a copy of the form, grading parameters and grade scale it started with. Editing a form later never changes an APAR already started.
- **Row locking** on every workflow step: double clicks, two tabs or two officers acting at once cannot corrupt an APAR.
- **Seniority rules**: RO must be senior to the employee; RVO must not be junior to the RO; nobody can be their own officer; RO ≠ RVO. Checked on self-appraisal, transfers, reassignment, user creation and Excel upload.
- **Excel upload is all-or-nothing**: every row is checked first; one bad row means nothing is saved, and you get the full list of problems.
- **Login**: employee code or email + strong password + **image CAPTCHA** (drawn by the server itself, single-use, valid 5 minutes; also on Forgot password). Lockout for 15 minutes after 5 wrong passwords, generic error messages, session timeout 30 minutes. An emailed 6-digit code can be switched on later with `LOGIN_OTP=true` in `.env`.
- **Roles**: *Admin Section* and *Admin Section (Super Admin)* are roles, not designations: the Super Admin can give either role to any employee, whatever their designation.
- **Strict security headers** (Content-Security-Policy with no inline script, no framing, no caching of pages with personal data).
- **Append-only audit trail**: logins, failed logins, views of other people's APARs, every change, transfer, reassignment and download, with IP address.
- **Final PDF** stored outside the web folder, with a SHA-256 fingerprint for authenticity checks (Super Admin → Verify PDF).

---

## 2. Local setup on Windows with XAMPP

The project is in `C:\xampp\htdocs\eapar`.

**Step 1: PHP extensions.** Open `C:\xampp\php\php.ini` and make sure these lines have **no** `;` at the start, then restart Apache from the XAMPP Control Panel:
```
extension=gd
extension=zip
extension=intl
extension=mbstring
extension=fileinfo
extension=openssl
extension=pdo_mysql
```
Check the PHP version in a terminal: `C:\xampp\php\php.exe -v` must show **8.2 or newer**.

**Step 2: Database.** Start MySQL in XAMPP, open http://localhost/phpmyadmin and create a database named `eapar` with collation `utf8mb4_unicode_ci`.

**Step 3: Install.** Open a terminal in `C:\xampp\htdocs\eapar` (Composer must be installed: https://getcomposer.org):
```
composer install
copy xampp-env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
```

**Step 4 (optional): demo data.** To try every role at once:
```
php artisan db:seed --class=DemoSeeder
```
This creates logins `SA-001` (Super Admin), `AD-001` (Admin), `DG-001`, `DDG-001`, `SPD-001`, `DIR-001` (officers), `EMP-001`, `EMP-002` (employees), all with password `Demo@Apar2026!`, and an active cycle 2025-26.
Skip this step if you want to start clean, and create your own Super Admin instead:
```
php artisan apar:create-super-admin
```

**Step 5: Open the portal** at http://localhost/eapar/public (or run `php artisan serve` and open http://127.0.0.1:8000).

On XAMPP no email is sent. **Set-password links** (and the 6-digit login code, if you switch `LOGIN_OTP` on) are written to `storage\logs\laravel.log`.

The `.htaccess` in the project folder blocks web access to everything outside `public` (`.env`, `storage`, `vendor`, source code).

**Run the automated tests** (50 tests covering workflow, confidentiality, validation, transfers, import, login):
```
php artisan test
```

---

## 3. Production deployment (RHEL + Apache, NIC / NGC)

1. Server needs PHP 8.2+ with the extensions above, plus MySQL 8 or MariaDB 10.4+, Composer, and HTTPS.
2. Copy the project to e.g. `/var/www/eapar` and point the Apache **DocumentRoot to `/var/www/eapar/public`** (never to the project root):
   ```apache
   <VirtualHost *:443>
       ServerName eapar.iccr.gov.in
       DocumentRoot /var/www/eapar/public
       <Directory /var/www/eapar/public>
           AllowOverride All
           Require all granted
       </Directory>
       Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains"
       # SSL settings as per NIC policy …
   </VirtualHost>
   ```
3. Install:
   ```bash
   cd /var/www/eapar
   composer install --no-dev --optimize-autoloader
   cp .env.example .env        # then edit DB_*, MAIL_*, APP_URL, TRUSTED_PROXIES
   php artisan key:generate    # ONCE. Back up the APP_KEY line securely, offline.
   php artisan migrate --force
   php artisan db:seed --force
   php artisan apar:create-super-admin
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   chown -R apache:apache storage bootstrap/cache
   chmod -R 750 storage bootstrap/cache
   # SELinux (RHEL):
   semanage fcontext -a -t httpd_sys_rw_content_t "/var/www/eapar/storage(/.*)?"
   semanage fcontext -a -t httpd_sys_rw_content_t "/var/www/eapar/bootstrap/cache(/.*)?"
   restorecon -Rv /var/www/eapar
   setsebool -P httpd_can_network_connect_db 1
   setsebool -P httpd_can_sendmail 1      # or httpd_can_network_connect for SMTP relay
   ```
4. **Database user** with rights only on the `eapar` database (no `GRANT`, no `FILE`).
5. **Scheduler** (reminders, auto-finalising after the representation window): add to the crontab of the web user:
   ```
   * * * * * cd /var/www/eapar && php artisan schedule:run >> /dev/null 2>&1
   ```
6. **Queue worker** for emails (`QUEUE_CONNECTION=database`): run `php artisan queue:work --tries=3 --max-time=3600` under systemd or supervisor, and restart it after each deployment (`php artisan queue:restart`). Alternatively set `QUEUE_CONNECTION=sync`.
7. In `php.ini`: `expose_php = Off`, `display_errors = Off`, `upload_max_filesize = 10M`, `post_max_size = 12M`.
8. **Backups**: daily `mysqldump` of the database **and** a copy of `storage/app/private` (the PDFs). Keep `APP_KEY` separately; it is needed to read any backup.
9. **Access from Missions abroad**: the portal is a normal HTTPS site. If the hosting policy restricts access by IP or VPN, add the Mission egress IPs / VPN ranges at the firewall or load balancer, and list the load balancer IPs in `TRUSTED_PROXIES`, so the audit trail records real client IPs.

### Updating to a new version
```bash
php artisan down
git pull   # or copy new files
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan queue:restart
php artisan up
```

---

## 4. First-time configuration (in the portal)

1. **Super Admin → Offices & Missions**: add Regional Offices and Missions/Posts.
2. **Super Admin → Designations**: the ICCR posts from the Recruitment Rules are already loaded (DG, DDG, Director, SPD, PD, PD (F&A), PO, PO (A/Cs), APO, Sr/Jr Hindi Translator, Assistant, Sr/Jr Stenographer, UDC, LDC, MTS and others) with a **seniority level** (higher = more senior). Check the levels, add any missing post, and link each to its **APAR form**.
3. **Admin → APAR forms**: edit the "Standard APAR form" or create new ones. Add fields from the right-hand panel (short text, paragraph, number, date, email, dropdown, radio, checkboxes, yes/no, section heading). Choose who fills each field (employee, RO or RVO), mark required fields, set options and limits, and **drag to reorder**. Set grading sections, their weights (must total 100%) and parameters.
4. **Admin → Grading scale**: grade names and minimum scores.
5. **Admin → Excel upload** (or Super Admin → Employees): add employees. Each new employee gets an email to set their password.
6. **Admin → Cycles & workflow**: create the cycle (e.g. 2025-26), set due dates, switch stages on or off, set it **Active**, then **Initiate APARs**.

---

## 5. Before going live (checklist)

- [ ] Security audit by a CERT-In empanelled auditor (normally required before hosting on NIC / NGC).
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, HTTPS on, `SESSION_SECURE_COOKIE=true`, `FORCE_HTTPS=true`.
- [ ] `APP_KEY` generated once on the server and backed up offline.
- [ ] Database user limited to the `eapar` database; daily backups of the database and `storage/app/private`.
- [ ] SMTP tested (set-password emails and reminders reach inboxes).
- [ ] Cron for `schedule:run` and the queue worker running.
- [ ] Grade scale, forms, designation levels and due dates confirmed by the Admin Section.
- [ ] Real employees loaded by Excel upload; first Super Admin created with `php artisan apar:create-super-admin`. Do **not** run `DemoSeeder` on the server (it refuses in production anyway).
- [ ] Accessibility (GIGW): the image CAPTCHA has no audio alternative yet. If the audit asks for one, this needs adding.

## 6. Code map

| Path | Purpose |
|---|---|
| `app/Services/AparWorkflow.php` | Every state change (submit, return, transfer, accept, reassign, finalise), with row locks and actor/stage checks |
| `app/Services/DynamicForm.php` | Server-side validation of answers to admin-built fields |
| `app/Services/FormDefinition.php` | Validation and saving of form-builder output |
| `app/Services/Grading.php` | Grade validation, weighted score, grade band |
| `app/Services/EmployeeImport.php` | Excel template and all-or-nothing import |
| `app/Services/Reminders.php`, `routes/console.php` | Reminder emails and scheduled jobs |
| `app/Services/Captcha.php` | Self-hosted image CAPTCHA |
| `app/Policies/AparPolicy.php` | Who can see which part of an APAR |
| `app/Http/Middleware/SecurityHeaders.php` | CSP and other security headers |
| `public/js/form-builder.js` | Drag-and-drop form builder (SortableJS) |
| `resources/views/pdf/apar.blade.php` | Final APAR PDF layout |
| `tests/Feature` | Automated tests |
