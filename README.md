# Pracly

> A full-stack job marketplace platform built with PHP and MySQL, created for the [Zwolnieni z Teorii](https://zwolnienizteorii.pl) olympiad.

Pracly connects job seekers with employers through a secure, role-based web application. Users can browse, post, and apply to job listings — all within a polished, mobile-responsive interface.

---

## Features

### For Job Seekers
- Browse and search job listings with real-time filtering and multi-column sort
- One-click job applications tracked per offer
- Interactive map view of available offers

### For Employers
- Post, edit, and delete job offers
- Review candidate applications per listing
- Manage the full hiring pipeline from a dedicated dashboard

### Platform-wide
- **Email verification** on registration — accounts are inactive until the link is clicked
- **Parental consent flow** for minor users — automated email to guardian with confirm/deny link
- **Offer reporting system** — users can flag listings with categorised reasons; reviewed by admins
- **Admin panel** with live platform statistics (user count, email confirmation rate, DB size), account management, report queue, and per-feature system toggles

---

## Tech Stack

| Layer | Technology |
|---|---|
| Backend | PHP 8, PDO (MySQL) |
| Frontend | Tailwind CSS, Font Awesome |
| Email | PHPMailer (SMTP/STARTTLS) |
| Auth | Session-based, `password_hash` / `password_verify` (bcrypt) |
| Dependency management | Composer |
| Web server | Apache (`.htaccess` routing) |

---

## Security

- **CSRF protection** on all mutating forms (double-submit token via `$_SESSION`)
- **Prepared statements** throughout — no raw query interpolation
- **bcrypt** password hashing with PHP's `PASSWORD_BCRYPT`
- **Input sanitisation** at every trust boundary (`htmlspecialchars`, `filter_var`, `FILTER_VALIDATE_INT`)
- **Role-based access control** — three account tiers (job seeker / employer / admin) enforced server-side on every route
- **Admin feature flags** — any platform feature can be disabled at runtime without a code deploy

---

## Architecture

```
pracly/
├── config/          # DB credentials, mail config
├── admin/           # Admin-only panel (accounts, reports, settings, stats)
├── vendor/          # Composer dependencies (PHPMailer)
├── css/             # Custom styles
├── img/             # Branding assets
├── *.php            # Page controllers (login, register, browse, offers, profile, …)
└── .htaccess        # Apache rewrite rules
```

The project follows a **single-file controller pattern** — each PHP file handles its own routing, auth guard, business logic, and view rendering, keeping the codebase straightforward and deployable on shared hosting without a framework.

---

## Setup

```bash
# 1. Clone and install dependencies
composer install

# 2. Copy and fill in credentials
cp config/database.php.example config/database.php
cp config/mail.php.example config/mail.php

# 3. Import the SQL schema
mysql -u root -p yourdb < schema.sql

# 4. Point your web server root at the project directory
```

> Requires PHP 8.0+, MySQL 5.7+, and an SMTP server for transactional email.

---

## License

MIT
