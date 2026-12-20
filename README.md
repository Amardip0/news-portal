# NewsHub (NewsNest Hub)

A PHP + MySQL news portal with reader accounts, an author publishing portal, and an admin management panel.

Live site: [news.amardip.me](https://news.amardip.me/)

## Folder Structure

```text
/
├── config/             # Central database connection, security guard (`security.php`), helpers, PHPMailer config
├── includes/           # Shared UI partials (`header.php`, `footer.php`, `admin-sidebar.php`, `author-sidebar.php`, `user-sidebar.php`)
├── api/                # Real-time async JSON endpoints (`admin-live.php`, `author-live.php`, `notifications.php`, `reading-history.php`, `login-history.php`)
├── admin/              # Protected Admin portal (`login.php?portal=<ADMIN_PORTAL_KEY>`, `manage-authors.php`, etc.)
├── author/             # Admin-provisioned Author studio (`login.php`, `dashboard.php`, articles, analytics, settings)
├── user/               # Reader account portal (`login.php`, `register.php`, `profile.php`, bookmarks, history, notifications)
├── database/           # Clean SQL dump (`news.sql`), DDL (`schema.sql`), and superadmin DB viewers
├── uploads/            # Media uploads (`news/`, `articles/`, `profiles/`, `authors/`) with `.htaccess` PHP execution blocked
├── logs/               # Access-blocked security and dev mail logs
├── docs/               # Documents
├── vendor/             # Composer dependencies (PHPMailer)
└── *.php               # Public pages (`index.php`, `guest-feed.php`, `article.php`, `reading-limit.php`, `trending.php`, etc.)
```

## Setup & Security Notes

1. **Database**: Import `database/news.sql` (clean dump with data) or `database/schema.sql` (clean structure + defaults) into MySQL/MariaDB (default database name: `newsnest_hub`).
2. **Environment Variables** (optional — defaults work for local WAMP `root` with empty password):
   - `DB_HOST` (default: `localhost`)
   - `DB_USER` (default: `root`)
   - `DB_PASS` (default: empty)
   - `DB_NAME` (default: `newsnest_hub`)
   - `ADMIN_PORTAL_KEY` (default in `config/security.php`: `nh-adm-2026` — required as `?portal=<key>` to unlock `/admin/login.php`)
   - `AUTHOR_PORTAL_KEY` (default in `config/security.php`: `nh-auth-2026` — required as `?portal=<key>` to unlock `/author/login.php`)
   - `ADMIN_ALLOWED_IPS` (optional comma-separated IP allowlist for Admin console)
3. **Email (SMTP for OTP / Contact / Onboarding)**:
   - Set `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASS`, `SMTP_FROM_EMAIL`, `SMTP_FROM_NAME` via environment variables **or** directly in `config/mail_credentials.php` (protected by `config/.htaccess`).
   - If `smtp_user` / `smtp_pass` are blank in local development, outgoing emails are safely written to `logs/mail_dev.log` instead of failing or exposing hardcoded credentials.
4. **Dependencies**: Run `composer install` if `vendor/` is missing.
