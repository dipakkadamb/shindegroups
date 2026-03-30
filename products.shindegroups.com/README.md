# Product Document QR Portal

A production-ready PHP + MySQL web application for securely delivering product-specific documents to clients via QR codes.

---

## Overview

Each shipped product gets a unique QR code. When a client scans the QR, they land on a secure page where they verify their identity (via OTP or password) and can download all associated documents (compliance reports, test reports, manuals, warranties, certificates, MSDS, etc.).

---

## Architecture

```
Stack:   PHP 8.1+  |  MySQL 5.7+  |  Bootstrap 5
Deploy:  GoDaddy Shared Hosting (default) or VPS

project-root/
├── public/               ← Web root (point domain here)
│   ├── .htaccess
│   ├── index.php
│   ├── download.php      ← Secure file stream controller
│   ├── admin/            ← Admin portal
│   │   ├── login.php
│   │   ├── logout.php
│   │   ├── index.php     ← Dashboard
│   │   ├── products.php
│   │   ├── product-create.php
│   │   ├── product-view.php
│   │   ├── product-edit.php
│   │   └── logs.php
│   ├── p/
│   │   └── index.php     ← Client QR landing page
│   └── assets/
│       └── css/
│           ├── admin.css
│           └── client.css
├── src/                  ← App logic (not publicly accessible)
│   ├── config.php        ← Env loader + constants
│   ├── db.php            ← PDO wrapper + audit logger
│   ├── auth.php          ← Session auth, CSRF, rate limiting
│   ├── helpers.php       ← Tokens, QR, file IO, OTP, ZIP
│   └── mailer.php        ← Email sender
├── uploads/              ← File storage (blocked from HTTP)
│   └── .htaccess
├── schema.sql            ← Database schema
├── seed.sql              ← Demo data
├── .env.example          ← Environment template
└── README.md
```

---

## Requirements

- PHP 8.1+ with extensions: `pdo`, `pdo_mysql`, `mbstring`, `fileinfo`, `zip`, `openssl`
- MySQL 5.7+ or MariaDB 10.3+
- Apache with `mod_rewrite` enabled (standard on GoDaddy)

---

## Configuration Variables (`.env`)

| Variable | Description | Default |
|---|---|---|
| `APP_NAME` | Portal display name | `QR Portal` |
| `APP_URL` | Full base URL (no trailing slash) | — |
| `APP_ENV` | `production` or `development` | `production` |
| `DB_HOST` | MySQL host | `localhost` |
| `DB_PORT` | MySQL port | `3306` |
| `DB_NAME` | Database name | `qr_portal` |
| `DB_USER` | Database user | — |
| `DB_PASS` | Database password | — |
| `UPLOAD_PATH` | Absolute or relative path to uploads dir | `uploads` |
| `OTP_EXPIRY_MINUTES` | OTP validity window | `15` |
| `MAX_LOGIN_ATTEMPTS` | Admin login attempts per 15 min per IP | `5` |
| `TOKEN_EXPIRY_DAYS` | QR token lifespan (0 = never) | `0` |
| `MAIL_FROM` | From address for OTP emails | — |
| `SMTP_HOST` | SMTP server (blank = PHP mail()) | — |

---

## Local Development Setup

```bash
# 1. Clone / copy project
git clone https://github.com/yourco/qr-portal.git
cd qr-portal

# 2. Configure environment
cp .env.example .env
# Edit .env with your local DB credentials and APP_URL=http://localhost/qr-portal/public

# 3. Create database
mysql -u root -p -e "CREATE DATABASE qr_portal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 4. Import schema and seed data
mysql -u root -p qr_portal < schema.sql
mysql -u root -p qr_portal < seed.sql

# 5. Point your web server document root to /public
#    (Apache vhost or XAMPP alias)

# 6. Login
#    URL:      http://localhost/qr-portal/public/admin/login.php
#    Email:    admin@example.com
#    Password: Admin@1234   ← CHANGE IMMEDIATELY
```

### Local XAMPP / WAMP

Add to `httpd-vhosts.conf`:
```apache
<VirtualHost *:80>
    DocumentRoot "C:/xampp/htdocs/qr-portal/public"
    ServerName qrportal.local
    <Directory "C:/xampp/htdocs/qr-portal/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

---

## Security Features

- **CSRF protection** on all admin forms
- **bcrypt password hashing** for admin accounts
- **Rate limiting** on admin login (5 attempts / 15 min / IP) and OTP verification (10 fails / 15 min / IP)
- **Secure token** in QR URL (64-byte random hex)
- **OTP verification** or per-product password for client access
- **Session-bound access** – client must re-verify after 4 hours
- **Server-side file authorization** – all downloads go through `download.php`
- **HTTP-blocked uploads** – `.htaccess` denies direct file access
- **Audit log** – every login, access, download, and token event is recorded
- **Token regeneration** – invalidates all existing QR codes for a product
- **Product deactivation** – immediately blocks all access

---

## Generating the Admin Password Hash

To create a new admin user or change password:

```php
<?php
echo password_hash('YourNewPassword', PASSWORD_BCRYPT);
```

Run via CLI: `php -r "echo password_hash('YourPass', PASSWORD_BCRYPT);"`

Then update the `users` table.

---

## QR Code Generation

QR codes are generated via [api.qrserver.com](https://api.qrserver.com) (free, no API key needed). The QR PNG can be downloaded from the product view page and printed on physical labels attached to each unit.

The QR URL format:
```
https://yourdomain.com/p/PUBLICID?t=TOKEN
```
- `PUBLICID` — 12-character hex product identifier (public, non-secret)
- `t` — 64-character secure random token (secret, provides access control)

---

## Client Access Flow

1. Client scans QR code on physical product label
2. Browser opens product page — product details shown
3. **Without password set:** Client clicks "Send Verification Code" → 6-digit OTP sent to registered email → Client enters code
4. **With password set:** Client enters pre-shared password
5. After verification: Full document list shown, individual or ZIP download available
6. Session valid for 4 hours

---

## Default Demo Credentials

After running `seed.sql`:

- **Admin:** `admin@example.com` / `Admin@1234` ← **Change immediately**
- **Demo QR URL:** `https://yourdomain.com/p/DEMO00000001?t=demo_secure_token_change_me_abc123xyz789`
