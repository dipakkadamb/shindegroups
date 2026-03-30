============================================================
  HRMS BUG FIX REPORT — hr.shindegroups.com
  Bugs identified from error_log + full source code review
============================================================

11 BUGS FOUND & FIXED
──────────────────────────────────────────────────────────────

BUG #1 ★ CRITICAL — config.php missing from webroot (ROOT CAUSE)
  Error:  "require(config.php): failed to open stream: No such file or directory"
          employees_list.php, employee_register.php — Feb 17, 2026
  Cause:  8 PHP files do require 'config.php' but the file never existed in
          the webroot (/public_html/hr.shindegroups.com/).
  Fix:    ✅ config.php CREATED — edit DB credentials inside before uploading.

BUG #2 ★ CRITICAL — db.php missing from webroot
  Error:  "require_once(db.php): failed to open stream: No such file or directory"
          dashboard.php — Feb 17 and Feb 21, 2026
  Cause:  dashboard.php does require_once 'db.php' but that file never existed.
  Fix:    ✅ db.php CREATED — acts as shim that loads config.php.

BUG #3 ★ CRITICAL — employee_dashboard.php: $pdo always null → Fatal crash
  Error:  "Undefined variable: pdo" + "Call to member function prepare() on null"
          employee_dashboard.php line 19 — Jan 20, 2026
  Cause:  Code set $dbPath variable but NEVER did require_once $dbPath.
          $pdo was never defined → every single query crashed.
  Fix:    ✅ Replaced broken block with require_once __DIR__ . '/config.php'
          ✅ All queries wrapped individually in try/catch blocks.

BUG #4 ★ CRITICAL — index.php: config file never found → login broken
  Error:  "$pdo undefined" / "Call to member function prepare() on null"
          index.php lines 35, 50, 73 — logged continuously Jan–Feb 2026
  Cause:  index.php searched 4 paths for config, all pointed to
          /private/db_config/config.php (outside public_html) — none existed.
          $dbLoaded stayed false → no one could log in.
  Fix:    ✅ Replaced 4-path search with require_once __DIR__ . '/config.php'

BUG #5 ✦ MEDIUM — notifications table missing in database
  Error:  "Table 'hrms_db.notifications' doesn't exist" — logged 30+ times
          Feb 17 through Feb 21, 2026
  Cause:  Table was queried but never created in MySQL.
  Fix:    ✅ Run STEP1_run_this_sql_in_phpmyadmin.sql to create the table.

BUG #6 ✦ MEDIUM — All employee pages redirect to login.php (doesn't exist)
  Files:  employee_attendance.php, employee_dashboard.php, employee_leave.php,
          employee_leave_apply.php, employee_profile.php, employees_list.php,
          leave_approve.php
  Cause:  All 7 files had header('Location: login.php').
          The login page is index.php — login.php was never created → 404 loop
          after any unauthorized access attempt.
  Fix:    ✅ All changed to header('Location: index.php')

BUG #7 ✦ MEDIUM — dashboard.php links to hr_leaves_pending.php (doesn't exist)
  Error:  404 when admin clicks "Review" on pending leaves card.
  Cause:  <a href="hr_leaves_pending.php"> — this file was never created.
  Fix:    ✅ dashboard.php link updated to leave_approve.php
          ✅ hr_leaves_pending.php created as redirect shim (old bookmarks work)

BUG #8 ✦ MEDIUM — leave_approve.php only allows 'director' role
  Cause:  $_SESSION['role'] !== 'director' — admin and HR managers could not
          access the leave approval page at all.
  Fix:    ✅ Changed to: in_array($role, ['admin','hr','director'])

BUG #9 ⚠ SECURITY — employee_register.php: access control commented out
  Cause:  The auth check was commented with // meaning ANY anonymous visitor
          could open employee_register.php and create an admin account without
          being logged in. Critical security hole.
  Fix:    ✅ Access control uncommented and enforced.
          ✅ Redirect corrected from login.php to index.php.

BUG #10 ✦ MEDIUM — payslips & announcements tables queried with no try/catch
  Cause:  employee_dashboard.php queried both tables directly. If either table
          is missing → Fatal error → blank white page for all employees.
  Fix:    ✅ Both queries wrapped in separate try/catch blocks.

BUG #11 ✧ MINOR — forgot-password.php (hyphen URL) vs forgot_password.php
  Cause:  index.php links to "forgot-password.php" — file never existed.
  Fix:    ✅ forgot_password.php created (stub page — replace with email reset).

──────────────────────────────────────────────────────────────
FILES IN THIS ZIP
──────────────────────────────────────────────────────────────

  config.php                              ← NEW ★ Edit DB credentials first!
  db.php                                  ← NEW (shim for dashboard.php)
  index.php                               ← FIXED (bug #4)
  dashboard.php                           ← FIXED (bug #7)
  employee_dashboard.php                  ← FIXED (bug #3, #10)
  employee_attendance.php                 ← FIXED (bug #6)
  employee_leave.php                      ← FIXED (bug #6)
  employee_leave_apply.php                ← FIXED (bug #6)
  employee_profile.php                    ← FIXED (bug #6)
  employee_register.php                   ← FIXED (bug #6, #9)
  employees_list.php                      ← FIXED (bug #6)
  leave_approve.php                       ← FIXED (bug #6, #8)
  logout.php                              ← No changes needed
  hr_leaves_pending.php                   ← NEW (redirect shim)
  forgot_password.php                     ← NEW (password reset stub)
  STEP1_run_this_sql_in_phpmyadmin.sql   ← Run in phpMyAdmin FIRST!
  README_BUGS_AND_FIXES.txt              ← This file

──────────────────────────────────────────────────────────────
DEPLOYMENT — DO THESE STEPS IN ORDER
──────────────────────────────────────────────────────────────

STEP 1 — Edit config.php (MOST IMPORTANT)
  Open config.php and fill in your cPanel MySQL credentials:

    define('DB_NAME', 'h1m7xunng33o_hrms_db');  ← your DB name
    define('DB_USER', 'h1m7xunng33o_hrms');      ← your DB username
    define('DB_PASS', 'YOUR_DB_PASSWORD_HERE');  ← REPLACE THIS ★

  Where to find: cPanel → MySQL Databases → Current Databases & Users
  Format on cPanel: cPanelUsername_dbname / cPanelUsername_dbuser

STEP 2 — Run the SQL in phpMyAdmin
  cPanel → phpMyAdmin → click your HRMS database in left panel
  Click SQL tab → paste entire STEP1_run_this_sql_in_phpmyadmin.sql → Go
  Creates: notifications, announcements, payslips tables
  Adds: mobile, status columns to employees; approved_by to leave_requests

STEP 3 — Upload ALL .php files
  Upload to: /home/h1m7xunng33o/public_html/hr.shindegroups.com/
  Overwrite all existing files.

STEP 4 — Test
  1. https://hr.shindegroups.com → login page loads ✓
  2. Login as admin/hr → goes to dashboard.php ✓
  3. Login as employee → goes to employee_dashboard.php ✓
  4. Click "Review" (pending leaves) → leave_approve.php loads ✓
  5. Visit employee_register.php without login → redirects to index.php ✓
  6. Check error_log → should be silent (no more fatal crashes) ✓

============================================================
