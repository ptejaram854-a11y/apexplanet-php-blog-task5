# ApexPlanet PHP Blog — Task 5 (Final Project)

Final integrated PHP & MySQL blog application built for the 45-day Web Development internship at ApexPlanet Software Pvt. Ltd.

## Features
- **Authentication & Sessions:** Secure user registration, login, and logout using password hashing (`password_hash` / `password_verify`) and PHP sessions.
- **Role-Based Access Control (RBAC):** Supports `admin` and `editor` roles (only admins can delete posts).
- **CRUD Operations:** Create, read, update, and delete blog posts.
- **Search & Pagination:** Filter posts by title or content, displaying 5 posts per page with navigation links.
- **Security & Validation:** MySQLi prepared statements to prevent SQL injection, plus client-side and server-side form validation.
- **UI:** Responsive interface styled with Bootstrap 5.

## Project Files
- `db.php` — MySQL database connection (`blog`)
- `register.php` — User registration
- `login.php` — User login and session/role setup
- `logout.php` — Session logout
- `index.php` — Main blog dashboard (Create, Read, Search, Pagination)
- `edit.php` — Edit existing posts
- `delete.php` — Delete posts (Admin only)

## Local Setup (XAMPP)
1. Place this folder inside `C:\xampp\htdocs\apexplanet-blog`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Ensure the `blog` database contains the `posts` and `users` (with `role`) tables.
4. Open `http://localhost/apexplanet-blog/index.php` in your browser.
