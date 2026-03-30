# GoDaddy Deployment Guide — Product Document QR Portal

## Recommended Stack

**PHP + MySQL on GoDaddy Shared Hosting (cPanel)**

This is the default and safest deployment. No server configuration required beyond what cPanel provides. GoDaddy shared hosting plans include:
- PHP 8.1+ (configurable in cPanel)
- MySQL 5.7+ via phpMyAdmin
- Apache with mod_rewrite
- SSL (Let's Encrypt or GoDaddy SSL)

---

## Option A: GoDaddy Shared Hosting (cPanel)

### Step 1 — Set Up Your Domain & SSL

1. Log in to **GoDaddy → My Products → cPanel**
2. Ensure your domain is pointed to the hosting account
3. In cPanel → **SSL/TLS** → install a free Let's Encrypt certificate or your GoDaddy SSL
4. Enable **Force HTTPS** redirect

### Step 2 — Create MySQL Database

1. cPanel → **MySQL Databases**
2. Create a new database: `youruser_qrportal`
3. Create a new database user: `youruser_qrdb` with a **strong password**
4. Add the user to the database with **All Privileges**
5. Note: GoDaddy prefixes DB names and users with your account username

### Step 3 — Set PHP Version

1. cPanel → **Select PHP Version** (or MultiPHP Manager)
2. Select **PHP 8.1** or **8.2**
3. Enable these extensions (most are on by default):
   - `pdo`, `pdo_mysql`, `mbstring`, `fileinfo`, `zip`, `openssl`

### Step 4 — Upload Files

**Option A1: FTP/SFTP (recommended)**

1. cPanel → **FTP Accounts** → create an FTP user
2. Connect with FileZilla or your FTP client:
   - Host: `ftp.yourdomain.com`
   - Port: `21` (FTP) or `22` (SFTP)
3. Upload the project:
   - Upload the **`public/`** folder contents to `public_html/`
   - Upload the **`src/`** folder to `src/` (one level **above** `public_html/`)
   - Upload the **`uploads/`** folder to `uploads/` (one level above `public_html/`)
   - Upload `.env` to the project root (one level above `public_html/`)

The GoDaddy directory structure should look like:
```
/home/username/           ← hosting root
├── public_html/          ← web root (document root)
│   ├── .htaccess
│   ├── index.php
│   ├── download.php
│   ├── admin/
│   ├── p/
│   └── assets/
├── src/                  ← NOT accessible via web
├── uploads/              ← NOT accessible via web
└── .env                  ← NOT accessible via web
```

> **Important:** `src/`, `uploads/`, and `.env` must be **outside** `public_html/` on shared hosting for maximum security.

**Option A2: File Manager (for smaller deployments)**

1. cPanel → **File Manager**
2. Navigate to your home directory
3. Upload and extract a ZIP of the project

### Step 5 — Fix Paths in config.php

Edit `src/config.php` line where ROOT_PATH is defined. By default it calculates from `__DIR__`. Verify it resolves correctly.

Alternatively, hardcode in `.env`:
```
APP_URL=https://yourdomain.com
UPLOAD_PATH=/home/cpanelusername/uploads
```

### Step 6 — Configure .env

SSH into your account (cPanel → Terminal) or use File Manager to create `.env` in the project root:

```env
APP_NAME="Product Document QR Portal"
APP_URL=https://yourdomain.com
APP_ENV=production

DB_HOST=localhost
DB_PORT=3306
DB_NAME=cpanelusername_qrportal
DB_USER=cpanelusername_qrdb
DB_PASS=YourStrongDBPassword!

SESSION_SECRET=generate_a_64_char_random_string_here

UPLOAD_PATH=/home/cpanelusername/uploads

OTP_EXPIRY_MINUTES=15
MAX_LOGIN_ATTEMPTS=5
TOKEN_EXPIRY_DAYS=0

MAIL_FROM=noreply@yourdomain.com
MAIL_FROM_NAME="Product QR Portal"
```

Generate a session secret:
```bash
# In cPanel Terminal:
php -r "echo bin2hex(random_bytes(32));"
```

### Step 7 — Import Database Schema

1. cPanel → **phpMyAdmin**
2. Select your database
3. Click **Import**
4. Upload `schema.sql` → **Go**
5. Import `seed.sql` for demo data

### Step 8 — Enable mod_rewrite

Most GoDaddy shared hosting plans have mod_rewrite enabled. The `.htaccess` file in `public_html/` handles URL rewriting.

If you see 500 errors, check cPanel → **Error Logs**.

### Step 9 — Update .htaccess for Subdirectory (if needed)

If the app is in a subdirectory (e.g., `public_html/portal/`), update `APP_URL`:
```env
APP_URL=https://yourdomain.com/portal
```

And add `RewriteBase /portal` to `.htaccess`.

### Step 10 — Set File Permissions

Via SSH or File Manager:
```bash
chmod 750 /home/cpanelusername/uploads
chmod 640 /home/cpanelusername/.env
chmod 750 /home/cpanelusername/src
```

### Step 11 — Test

1. Visit `https://yourdomain.com/admin/login.php`
2. Login: `admin@example.com` / `Admin@1234`
3. **Change the password immediately!**
4. Create a test product, upload a document, download the QR PNG
5. Scan QR → verify OTP flow works
6. Test document download on mobile

### Step 12 — Change Default Admin Password

Login → cPanel Terminal:
```php
php -r "echo password_hash('YourNewStrongPassword!', PASSWORD_BCRYPT);"
```

Then in phpMyAdmin:
```sql
UPDATE users SET password_hash = '$2y$12$...' WHERE email = 'admin@example.com';
```

---

## Option B: GoDaddy VPS / Managed WordPress (with SSH)

Use this if you have a VPS plan with SSH access.

### Step 1 — Server Setup (Ubuntu 22.04)

```bash
# Update system
sudo apt update && sudo apt upgrade -y

# Install LAMP stack
sudo apt install -y apache2 mysql-server php8.1 php8.1-mysql php8.1-mbstring \
  php8.1-fileinfo php8.1-zip php8.1-curl php8.1-cli libapache2-mod-php8.1

# Enable Apache modules
sudo a2enmod rewrite headers ssl
sudo systemctl restart apache2
```

### Step 2 — MySQL Setup

```bash
sudo mysql_secure_installation

# Create database and user
sudo mysql -u root -p
```

```sql
CREATE DATABASE qr_portal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'qr_portal_user'@'localhost' IDENTIFIED BY 'StrongPassword123!';
GRANT ALL PRIVILEGES ON qr_portal.* TO 'qr_portal_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### Step 3 — Deploy Application

```bash
# Create app directories
sudo mkdir -p /var/www/qr-portal/{public,src,uploads}
sudo chown -R www-data:www-data /var/www/qr-portal
sudo chmod 750 /var/www/qr-portal/uploads

# Upload files (from local machine):
scp -r ./public  user@yourserver:/var/www/qr-portal/
scp -r ./src     user@yourserver:/var/www/qr-portal/
scp    ./.env    user@yourserver:/var/www/qr-portal/
# Uploads dir stays empty initially

# Import schema
mysql -u qr_portal_user -p qr_portal < /path/to/schema.sql
mysql -u qr_portal_user -p qr_portal < /path/to/seed.sql
```

### Step 4 — Apache Virtual Host

```bash
sudo nano /etc/apache2/sites-available/qr-portal.conf
```

```apache
<VirtualHost *:80>
    ServerName yourdomain.com
    Redirect permanent / https://yourdomain.com/
</VirtualHost>

<VirtualHost *:443>
    ServerName yourdomain.com
    DocumentRoot /var/www/qr-portal/public

    SSLEngine on
    SSLCertificateFile     /etc/ssl/certs/yourdomain.crt
    SSLCertificateKeyFile  /etc/ssl/private/yourdomain.key

    <Directory /var/www/qr-portal/public>
        AllowOverride All
        Options -Indexes
        Require all granted
    </Directory>

    # Block access to anything outside public/
    <Directory /var/www/qr-portal>
        AllowOverride None
        Require all denied
    </Directory>
    <Directory /var/www/qr-portal/public>
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog  ${APACHE_LOG_DIR}/qrportal_error.log
    CustomLog ${APACHE_LOG_DIR}/qrportal_access.log combined
</VirtualHost>
```

```bash
sudo a2ensite qr-portal.conf
sudo a2dissite 000-default.conf
sudo systemctl reload apache2
```

### Step 5 — SSL (Let's Encrypt on VPS)

```bash
sudo apt install -y certbot python3-certbot-apache
sudo certbot --apache -d yourdomain.com
# Certbot will auto-configure HTTPS and renewal
```

### Step 6 — Configure .env on VPS

```bash
sudo nano /var/www/qr-portal/.env
```

```env
APP_NAME="Product Document QR Portal"
APP_URL=https://yourdomain.com
APP_ENV=production

DB_HOST=localhost
DB_NAME=qr_portal
DB_USER=qr_portal_user
DB_PASS=StrongPassword123!

SESSION_SECRET=$(php -r "echo bin2hex(random_bytes(32));")

# VPS: store uploads OUTSIDE webroot for maximum security
UPLOAD_PATH=/var/www/qr_portal_uploads

MAIL_FROM=noreply@yourdomain.com
```

```bash
# Create upload directory outside webroot
sudo mkdir -p /var/www/qr_portal_uploads
sudo chown www-data:www-data /var/www/qr_portal_uploads
sudo chmod 750 /var/www/qr_portal_uploads
```

### Step 7 — PHP Upload Limits

```bash
sudo nano /etc/php/8.1/apache2/php.ini
```

Set:
```ini
upload_max_filesize = 25M
post_max_size = 30M
max_execution_time = 60
memory_limit = 256M
```

```bash
sudo systemctl restart apache2
```

### Step 8 — Cron for Session Cleanup (optional)

```bash
sudo crontab -e -u www-data
```
```cron
0 2 * * * php /var/www/qr-portal/src/cleanup.php > /dev/null 2>&1
```

---

## Post-Deployment Checklist (Both Options)

- [ ] Changed default admin password
- [ ] Verified HTTPS is working
- [ ] Tested QR scan on mobile (Android + iOS)
- [ ] Tested document download on mobile
- [ ] Tested OTP email delivery
- [ ] Confirmed uploads directory is not accessible via browser
- [ ] Set `APP_ENV=production` in `.env`
- [ ] Confirmed `display_errors` is off in production
- [ ] Set up email (GoDaddy hosting supports PHP `mail()` natively)
- [ ] Reviewed audit logs are recording correctly

---

## Troubleshooting

| Issue | Solution |
|---|---|
| 500 Error | Check cPanel Error Logs or `/var/log/apache2/error.log` |
| `.htaccess` not working | Ensure `AllowOverride All` is set; mod_rewrite enabled |
| File upload fails | Check PHP `upload_max_filesize` and folder permissions |
| OTP not sent | Verify `MAIL_FROM` is a domain on your hosting; check spam |
| QR URL 404 | Verify `APP_URL` in `.env` has no trailing slash; URL rewrite working |
| DB connection error | Check DB credentials; on GoDaddy shared, DB_HOST is `localhost` |

---

## Security Hardening (Production)

1. **Change admin email** from `admin@example.com` to your real email
2. **Restrict admin IP** (optional): Add to `.htaccess` in `public/admin/`:
   ```apache
   Order deny,allow
   Deny from all
   Allow from 203.0.113.0/24
   ```
3. **Enable HTTPS redirect** in `.htaccess` (uncomment the RewriteRule)
4. **Set cookie_secure** – automatic when `HTTPS` server variable is set
5. **Regular backups** of database and uploads directory
6. **Monitor audit logs** for suspicious activity
