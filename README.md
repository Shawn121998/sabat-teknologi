# Cybersecurity Awareness Simulation

A safe, educational phishing awareness simulation built with PHP, MySQL, HTML, CSS, JavaScript, and Bootstrap.

## Features

- Realistic login simulation with protected credential handling
- Admin dashboard with analytics, search, filters, and report export
- Safe storage of simulation data using placeholders and hash protection
- Awareness page explaining phishing, suspicious links, and cybersecurity best practices
- Dark modern UI with responsive design and interactive charts
- CSRF protection, prepared statements, and session-based authentication

## Installation

1. Install XAMPP or Laragon.
2. Copy the project folder into your server root (for example, `C:\xampp\htdocs\phishing-awareness`).
3. Start Apache and MySQL.
4. Open `http://localhost/phishing-awareness/index.php`.
5. The application automatically creates the database and tables.

## Default admin credentials

- Email: `admin@example.com`
- Password: `AdminPass2026!`

## Files

- `index.php` - phishing training login page
- `process.php` - handles simulated credential submission
- `awareness.php` - awareness training page
- `admin/login.php` - administrator sign-in
- `admin/dashboard.php` - analytics dashboard
- `config/db.php` - database connection and initialization
- `database/setup.sql` - SQL schema for manual setup
- `assets/css/style.css` - UI theme and animations
- `assets/js/app.js` - login and awareness interactions
- `assets/js/charts.js` - dashboard chart rendering
- `lib/SimplePDF.php` - simple PDF export utility

## Managing Simulated Profiles (Admin)

Admins can customize the faux profiles used by the simulated exposure view:

- Go to the Admin Dashboard at `admin/dashboard.php` and click **Manage Simulated Profiles**.
- Create, Edit, Delete profiles. Mark one profile as **Active** — this profile will be shown in the simulated exposure view (`simulated_leak.php`).
- All profile data is synthetic (faux posts, contacts, and location). Never add or paste real personal data.

### Import / Export

- Admins can export all simulated profiles as a CSV for backup or sharing.
- CSV exports include `id,name,location,posts,contacts,active,created_at` where `posts` and `contacts` are JSON arrays.
- You can import a compatible CSV via the Import control in the Manage Profiles page.

### Audit Logging

- Admin actions (create, update, delete, set active, import) are recorded in an `audit_logs` table for accountability.
- Audit logs store the admin email, action, detail, and timestamp.

## Consent & Ethical Use

This tool is strictly for educational and awareness purposes. When using during an organization or community training:

- Obtain explicit consent from participants before running simulations that mimic account compromise.
- Never upload or store real credentials, personal messages, or actual media from users.
- Display the simulation disclaimer at the start of training and before showing the simulated exposure page.

## Quick Run (XAMPP / Laragon)

Start Apache and MySQL, then place the project directory into your server Web root (e.g. `C:\xampp\htdocs\phishing-awareness`). Open:

```bash
http://localhost/phishing-awareness/index.php
```

The app creates required tables automatically on first access. Use the default admin credentials above, then create or edit simulated profiles.

## Admin Security Features

- Password policy: admin passwords must be at least `10` characters and include lowercase, uppercase, digits, and symbols.
- Password resets are rate-limited to prevent abuse (`3` requests per hour per email by default).
- Reset links expire after 1 hour and are single-use. In production, configure email sending by enabling `ENABLE_EMAIL` in `config/config.php`.

## Notes

- Passwords are never stored in plaintext. The system stores a protected placeholder and a secure hash for training audit purposes only.
- This system is intended for cybersecurity awareness and educational training only.
