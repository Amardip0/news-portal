# NewsHub (NewsNest Hub)

A PHP + MySQL news portal with reader accounts, premium subscriptions, an author publishing portal, and an admin management panel.

## Folder Structure

```text
/
├── config/             # Central database connection, helper functions, CSRF/upload helpers, PHPMailer config
├── includes/           # Shared UI partials (navbar, footer, admin header, author sidebar)
├── ajax/               # Consolidated AJAX APIs (`notifications.php`, `reading-history.php`, `login-history.php`)
├── admin/              # Admin dashboard, analytics, news/author/user/comment/bookmark management
├── author/             # Author portal (`login.php`, `register.php`, `dashboard.php`, articles, analytics, settings)
├── user/               # User account portal (`login.php`, `register.php`, `profile.php`, bookmarks, history, notifications)
├── database/           # Unified SQL schema (`schema.sql`) and superadmin-gated schema/ERD/preview tools
├── uploads/            # Media uploads (`news/`, `profiles/`, `authors/`, `.htaccess` execution block)
├── logs/               # Access-blocked application/dev mail logs
├── docs/               # Documents
├── vendor/             # Composer dependencies (PHPMailer)
└── *.php               # Public pages (`index.php`, `guest-index.php`, `view-news.php`, `trending.php`, `premium*.php`)
```

## Setup

1. **Database**: Import `database/schema.sql` into MySQL/MariaDB (default database name: `newsnest_hub`).
2. **Environment Variables** (optional — defaults work for local WAMP `root` with empty password):
   - `DB_HOST` (default: `localhost`)
   - `DB_USER` (default: `root`)
   - `DB_PASS` (default: empty)
   - `DB_NAME` (default: `newsnest_hub`)
3. **Email (SMTP for OTP / Password Reset)**:
   - Configure `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASS`, `SMTP_FROM_EMAIL`, `SMTP_FROM_NAME`.
   - If `SMTP_USER` / `SMTP_PASS` are unset in local development, outgoing emails are safely written to `logs/mail_dev.log` instead of failing or exposing hardcoded credentials.
4. **Dependencies**: Run `composer install` if `vendor/` is missing.
