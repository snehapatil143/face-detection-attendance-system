# PHP Attendance System (XAMPP / MySQL)

Simple, responsive attendance system for internal teams.

Features:
- User check-in / check-out
- Pause / Resume breaks (excluded from worked time)
- Admin dashboard and reports
- Monthly dashboard (admin) with presence counts excluding Sundays
- Monthly report (user)
- User management (add/edit/activate/deactivate)
- CSV export
- Auto DB setup with default admin
- Face verification (browser, face-api.js) required for check-in/out; attendance cannot be marked without a face profile
// Liveness removed per request: face match only for verification

Default admin login:
- Email: `admin@example.com`
- Password: `admin123`

How to run (MySQL via phpMyAdmin):
1. Put this folder into your XAMPP `htdocs` as `attend` (already the case).
2. Start Apache and MySQL in XAMPP Control Panel.
3. Create a MySQL database (optional if auto-create is enabled):
   - Open phpMyAdmin → Databases → Create database `attendance` with `utf8mb4_unicode_ci` collation.
   - Or leave it and let the app auto-create if your MySQL user has permission.
4. Open `config.php` to confirm credentials (default: root with no password on localhost).
5. Visit `http://localhost/attend/`.
6. Login using the default admin above, and add your team members.
7. Face setup is required before marking attendance. Go to User → Face Setup to enroll your face profile.

Tech:
- PHP 8+ with PDO MySQL
- Bootstrap 5 for UI
- DB: MySQL (tables auto-created). For manual setup, import `schema.sql` in phpMyAdmin.

Notes:
- Time calculations are based on server time.
- Each user can do one check-in and one check-out per day.
- To switch credentials, edit `config.php`.
- Pause/Resume: users can pause during the day; paused time is excluded from worked hours in reports and exports.
- Face verification runs in the browser using `face-api.js` with models loaded from the public CDN. A camera is required. If no face profile exists, the app auto-enrolls on first action.
// Liveness removed: Verification uses face match only to keep flow simple and fast.
