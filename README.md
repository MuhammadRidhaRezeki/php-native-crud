# php-native-crud

A clean, reusable **PHP (native, no framework) + MySQL CRUD starter** — student records management with PDO prepared statements, a tiny router-free page structure, and a Bootstrap 5 UI. Built as a learning starter and a real, usable admin panel: copy it, point it at your database, and it works.

> From the portfolio of **Muhammad Ridha Rezeki** — Informatics Engineering student, Politeknik Negeri Lhokseumawe. See also [ai-response-ranker](https://github.com/MuhammadRidhaRezeki/ai-response-ranker).

## Overview

One entity (`students`), done properly: list with search, pagination and sortable columns, create / edit / delete with server-side validation, and a CSV export that matches exactly what the list is showing. There is no framework, no Composer install, and no build step — the whole app is plain PHP pages in `public/` calling a single model class in `src/Student.php`, which is the only file that talks to the database.

## Features

- Full CRUD for students: list (with search), create, edit, delete
- **Search by name or NIM** — the `q` query parameter filters both the list and the CSV export
- **Paginated list view** — 10 students per page, with page numbers and Previous/Next links that keep the active search and sort
- **Sortable columns** — click NIM, Name, Email, Major, or Year to sort (click again to reverse); the default order is newest first (`id DESC`), sort is kept across pages and searches, and only allow-listed columns are ever used in `ORDER BY`
- **CSV export** — `Export CSV` downloads **all matching rows** (not just the current page) as `students-YYYYMMDD.csv`: UTF-8 with a BOM so Excel opens non-ASCII names correctly, a header row (`id,nim,name,email,major,enrollment_year`), and automatic escaping of commas and quotes via `fputcsv`
- **PDO + prepared statements everywhere** — no raw SQL interpolation; limit/offset are bound as integers
- Server-side validation with friendly errors (see [Validation rules](#validation-rules))
- Flash messages (success / error) via session, Post/Redirect/Get flow — refreshing never re-submits a form
- Bootstrap 5 UI, responsive, no build step
- SQL schema + seed data included — import and go
- Works on **XAMPP / Laragon / any PHP 8.1+ + MySQL/MariaDB** stack

## Tech stack

| Layer | Choice |
|---|---|
| Language | PHP 8.1+ (native, no framework; `declare(strict_types=1)` in the model and page scripts) |
| Database | MySQL 8.0+ or MariaDB 10.6+ (InnoDB, `utf8mb4`) |
| DB access | PDO with prepared statements (`pdo_mysql`) |
| UI | Bootstrap 5.3.3 (CDN) + one small custom stylesheet |
| Server | Apache via XAMPP/Laragon, or PHP's built-in server |

## Requirements

- PHP **8.1+** (with `pdo_mysql`)
- MySQL **8.0+** or MariaDB **10.6+**
- A web server (Apache via XAMPP is the easiest path)

## Quick start (XAMPP)

1. Clone or download this repo into your web root, e.g. `C:\xampp\htdocs\php-native-crud`.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open **phpMyAdmin** (`http://localhost/phpmyadmin`) and import, in order:
   - `database/schema.sql` — creates the `php_native_crud` database and the `students` table
   - `database/seed.sql` — inserts 5 sample students (safe to re-import: duplicate NIMs update the name instead of erroring)
4. Check the credentials in `config/database.php` (defaults: host `localhost`, user `root`, empty password — the XAMPP defaults).
5. Open `http://localhost/php-native-crud/public/` in your browser.

### Alternative: PHP built-in server

With MySQL/MariaDB running and the schema imported, Apache is optional:

```bash
php -S localhost:8000 -t public
# then open http://localhost:8000/
```

## Configuration

All database settings live in one place — `config/database.php`:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'php_native_crud');
define('DB_USER', 'root');
define('DB_PASS', '');
```

For production, move these to environment variables and never commit real credentials.

## Data model

A single `students` table (`database/schema.sql`):

| Column | Type | Notes |
|---|---|---|
| `id` | `INT UNSIGNED` | Primary key, auto-increment |
| `nim` | `VARCHAR(20)` | Student number, **unique** |
| `name` | `VARCHAR(100)` | |
| `email` | `VARCHAR(150)` | **Unique** |
| `major` | `VARCHAR(100)` | |
| `enrollment_year` | `YEAR` | |
| `created_at` / `updated_at` | `TIMESTAMP` | Maintained by MySQL |

## Validation rules

Enforced server-side in `Student::validate()` before any insert or update:

- NIM, name, email, and major are all required; NIM is at most 20 characters
- Email must be a valid email address (`filter_var(..., FILTER_VALIDATE_EMAIL)`)
- Enrollment year must be between **2000 and the current year**
- NIM and email must be unique across students (the record being edited is excluded from the check, and the database unique keys back this up)

## List & export URL parameters

The list view (`public/index.php`) and the export (`public/export.php`) share the same parameters, so an export always matches the list you are looking at:

| Parameter | Meaning | Default |
|---|---|---|
| `q` | Search text, matched against name **or** NIM | *(none)* |
| `sort` | Column to sort by: `nim`, `name`, `email`, `major`, `enrollment_year` (anything else falls back safely) | `id` (newest first) |
| `dir` | `asc` or `desc` | `desc` |
| `page` | List page number, 1-based (list view only) | `1` |

Example: `public/index.php?q=rahma&sort=name&dir=asc&page=2`

## Project structure

```
php-native-crud/
├── config/
│   └── database.php      # PDO connection (single place for credentials)
├── database/
│   ├── schema.sql        # Database + students table
│   └── seed.sql          # 5 sample students
├── includes/
│   ├── header.php        # Shared <head>, navbar, flash-message display
│   └── footer.php        # Shared footer + Bootstrap JS
├── public/
│   ├── index.php         # List students + search, pagination, sorting
│   ├── export.php        # Download the list as CSV (keeps search + sort)
│   ├── create.php        # Add a student
│   ├── edit.php          # Edit a student
│   ├── delete.php        # Delete a student (POST only)
│   └── assets/
│       └── style.css     # Small custom tweaks on top of Bootstrap
└── src/
    └── Student.php       # Student model: all CRUD queries (PDO, prepared)
```

## How it works

- **`src/Student.php`** is the only file that talks to the database. Every query uses a prepared statement with bound parameters, and the sort column/direction are validated against an allow-list (`Student::normalizeSort()`) before they ever reach `ORDER BY`.
- **Pages in `public/`** handle one job each: read input, validate, call the model, redirect with a flash message (Post/Redirect/Get — refreshing never re-submits a form).
- **`includes/header.php`** starts the session, defines the `e()` escaping helper and the flash-message helpers, shows flash messages, and renders the navbar; every page includes it.

## Security notes

- All output is escaped with `htmlspecialchars()` (via the `e()` helper) for XSS protection.
- Deletes are **POST-only** with a confirmation dialog — no destructive GET links.
- NIM and email are unique at the database level; duplicates are caught and reported as friendly errors.
- **Known limits:** there is no login and no CSRF token yet, so treat this as a local/learning starter — do not expose it on a public server until authentication (see Roadmap) is in place.

## Roadmap

- [x] Pagination on the list view (10 per page, search-preserving links)
- [x] Sortable columns (click a header to sort, toggle to reverse; sort kept across pages and searches)
- [x] CSV export of the student list (all matching rows, search + sort preserved)
- [ ] Login (admin-only access) with password hashing
- [ ] CSRF tokens on all forms

## License

MIT — see [LICENSE](LICENSE).
