# THE STATUS RESIDENCY – Greater Mohali

Core PHP 8 + MySQL luxury real estate website with frontend, admin CMS, lead management, REST endpoints, SEO routes, dynamic day/night theme, and PWA support.

## Admin Credentials

- URL: `/admin/login`
- Email: `admin@statusresidency.com`
- Password: `password`

Change the password immediately after first login from `Admin > Admins`.

## Local Setup With XAMPP/WAMP

1. Copy this folder to your web root, for example `C:\xampp\htdocs\the-status-residency`.
2. Create/import the database using [database/status_residency.sql](/C:/Users/adity/Documents/Codex/2026-05-17/files-mentioned-by-the-user-chatgpt/database/status_residency.sql).
3. Edit [.env](/C:/Users/adity/Documents/Codex/2026-05-17/files-mentioned-by-the-user-chatgpt/.env) and set:
   - `APP_URL=http://localhost/the-status-residency`
   - `DB_DATABASE=status_residency`
   - `DB_USERNAME=root`
   - `DB_PASSWORD=` for default XAMPP
4. Start Apache and MySQL.
5. Open `http://localhost/the-status-residency`.

## Deployment Guide

Upload all files to Hostinger/cPanel/VPS public web directory. Import `database/status_residency.sql` in phpMyAdmin, then update `.env` with production database credentials and `APP_URL`.

Recommended production settings:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourdomain.com
```

Ensure these directories are writable by PHP:

- `uploads`
- `logs`
- `storage`

Apache uses [.htaccess](/C:/Users/adity/Documents/Codex/2026-05-17/files-mentioned-by-the-user-chatgpt/.htaccess) for clean URLs and secure headers. On Nginx, route all missing files to `index.php`.

## CMS Coverage

The admin panel dynamically manages:

- Pages and page sections
- Menus
- Sliders
- Properties
- Pricing and floor plans
- Amenities
- Testimonials
- FAQs
- Gallery
- Blogs and categories
- SEO records
- Users and admins
- Notifications
- Newsletter subscribers
- Inquiries with CSV export

## API Documentation

All API responses are JSON.

### Submit Inquiry

`POST /api/inquiry`

Fields:

- `_csrf`
- `name`
- `phone`
- `email`
- `visit_date`
- `message`
- `source`

Success:

```json
{"ok":true,"message":"Thank you. Our luxury advisor will contact you shortly.","id":1}
```

### Newsletter

`POST /api/newsletter`

Fields:

- `_csrf`
- `email`

### Dynamic Data

`GET /api/data/properties`

Supported types:

- `properties`
- `amenities`
- `blogs`
- `faqs`

## Security Notes

Implemented protections include PDO prepared statements, CSRF tokens, rate limiting, secure session cookies, password hashing, upload MIME/size validation, output escaping, activity logs, login logs, security headers, and centralized error logging.

For production, configure real SMTP credentials and replace PHP `mail()` behavior with a provider-backed transport if your host blocks native mail.
