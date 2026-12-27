# Event gallery: setup on XAMPP

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Open phpMyAdmin (http://localhost/phpmyadmin), select `aft_db`, choose **Import** and pick `sql/gallery.sql`.
3. Open the site through `http://localhost/<project-folder>/`, not by double-clicking a file.
4. Log in at `admin-login.php`. The "Add Event Album" form is on the dashboard.
5. The public gallery is at `gallery.php`.

## When you move it to real hosting
- Use HTTPS (the admin login cookie requires it).
- Make `uploads/` writable by the web server.
- The host must be Apache with `.htaccess` enabled, or the folders `includes/`, `sql/` and `uploads/` need equivalent rules.
- Run `sql/gallery.sql` on the live database.
- Back up both the database and `uploads/gallery/`. Photos are not stored in Git.

## Third-party code (no build step)
- `js/vendor/heic/` : heic-to 1.6.7 (LGPL-3.0), reads HEIC photos
- `js/vendor/webp/` : @jsquash/webp 1.5.0 (Apache-2.0), writes WebP in Safari
