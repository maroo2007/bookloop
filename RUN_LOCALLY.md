# Run BookLoop on localhost (instructions for Claude)

You are setting up **BookLoop** on a Windows laptop so it runs on `http://localhost` **without internet** (it will be shown in a university project discussion where Wi-Fi may be missing). Read this whole file first, then follow **Path A** if the portable folder is available, otherwise **Path B**. Finish with the checks in "Verify everything". Do not change application code to make it run; every step here works with the code as it is.

## What BookLoop is (so you know what "working" looks like)

- A used-textbook marketplace for one university: students list books by course code, hold a copy for 48 hours with a campus pickup point and time, meet, pay cash, the seller confirms the sale, both rate each other. Every copy has a "passport" (its sale history).
- Stack: **plain PHP 8 (no framework), MVC + Front Controller, MySQL/MariaDB via PDO, Bootstrap 5**, PHPMailer, Dompdf. Front end: GSAP, Lenis and three.js (3D books, run in a Web Worker). Every library and font is stored locally, so nothing needs the internet at runtime.
- Repo: https://github.com/maroo2007/bookloop (branch `main`). Online copy: https://bookloop.infinityfree.me (leave it alone, it has its own database).
- Entry point: `public/index.php`. The web root must be `public/` (or the project root, whose `.htaccess` forwards everything into `public/`).

## Path A: the portable folder (recommended, nothing to install)

Use this if you have `BookLoop-Portable.zip` or the `BookLoop-Portable` folder. It contains the site with its PHP libraries (`vendor/`), a portable PHP 8.3, a portable MariaDB 11.4, the Visual C++ runtime DLLs, and three scripts. Nothing is installed on the system.

1. Extract `BookLoop-Portable.zip` (right-click > Extract All). Any location works, spaces in the path are fine. Do not run it from inside the zip.
2. Double-click `START BookLoop.cmd` (from a terminal: `cmd /c "START BookLoop.cmd"` in that folder). It:
   - creates the database files in `data\` on the first run (about 20 to 40 seconds),
   - starts MariaDB on **127.0.0.1:3307** (its own port, so an existing XAMPP/MySQL on 3306 is not touched),
   - imports `bookloop\database\schema.sql` and `seed.sql` if the `bookloop` database is missing,
   - starts PHP's built-in server on **http://localhost:8000** and opens the browser (set the environment variable `BOOKLOOP_NO_BROWSER=1` to skip opening it),
   - leaves two minimized windows, "BookLoop database" and "BookLoop server". Closing them stops the site.
3. Stop: `STOP BookLoop.cmd`. Reset the demo data (with the site running): `RESET demo data.cmd` (it asks for confirmation).
4. Its config is already written at `bookloop\config\config.php`: port 3307, `BASE_URL` `http://localhost:8000`, `WEB_CRON` true. Don't change it.

If port 8000 is already taken, the start script says so and stops. Find the program with `netstat -ano | findstr :8000` and close it, or run `STOP BookLoop.cmd` if an older BookLoop is still running.

## Path B: from GitHub (when there is no portable folder)

You need **PHP 8.1 or newer**, **MySQL 8 or MariaDB 10.4+**, **Composer** and **Git**. The easiest bundle on Windows is **XAMPP** (PHP + MariaDB). All of these need internet **once**, to install, before the day of the discussion.

### B1. Install the tools (with the person's permission for each download)

- XAMPP for Windows with PHP 8.2 or newer: https://www.apachefriends.org (installs to `C:\xampp`). It provides `C:\xampp\php\php.exe` and MariaDB.
- Composer: https://getcomposer.org/Composer-Setup.exe (point it at `C:\xampp\php\php.exe`).
- Git: https://git-scm.com/download/win

Check with `php -v` (8.1 or newer), `composer -V` and `git --version`. If `php` is not on PATH, use `C:\xampp\php\php.exe`.

### B2. PHP extensions

Run `php -m` and confirm these are listed: **pdo_mysql, mbstring, gd, fileinfo, openssl, zip, curl**. If one is missing, open the `php.ini` that `php --ini` reports, remove the `;` in front of the matching `extension=...` line and save. Also in `php.ini`, set `upload_max_filesize = 12M` and `post_max_size = 20M` (photos can be up to 2 MB each, 5 per book).

### B3. Get the code and its libraries

```
cd C:\xampp\htdocs
git clone https://github.com/maroo2007/bookloop.git
cd bookloop
composer install
```

`vendor/` is not in the repo, so `composer install` is required. It installs PHPMailer 7.4 and Dompdf 3, which are needed for emails and PDFs.

### B4. Database

Start MySQL from the XAMPP Control Panel (port 3306, user `root`, empty password by default). Then, from the project folder:

```
C:\xampp\mysql\bin\mysql -u root < database\schema.sql
C:\xampp\mysql\bin\mysql -u root < database\seed.sql
```

`schema.sql` creates the `bookloop` database (utf8mb4) with its 9 tables. `seed.sql` fills it with the sample data. With phpMyAdmin instead: import `schema.sql`, then `seed.sql`. For a database that already exists and can't be created (hosting), use `database/install_hosted.sql` instead of both.

### B5. Config

```
copy config\config.example.php config\config.php
```

Edit `config\config.php`:
- `DB_HOST` `127.0.0.1`, `DB_PORT` `3306`, `DB_NAME` `bookloop`, `DB_USER` `root`, `DB_PASS` `''` (or the real ones).
- `BASE_URL` must match how the site is opened, **with no trailing slash**:
  - PHP built-in server (recommended): `http://localhost:8000`
  - XAMPP Apache: `http://localhost/bookloop` (the root `.htaccess` forwards into `public/`; Apache needs `mod_rewrite` and `AllowOverride All`, which are on by default in XAMPP).
- `WEB_CRON` `true` on a demo laptop (the site then expires holds and sends reminders by itself every 5 minutes). Leave it `false` only if `cron.php` is scheduled.
- `UNIVERSITY_EMAIL_DOMAIN` stays `ecu.edu.eg` (registration only accepts emails ending with it).
- Leave `SMTP_HOST` empty: emails are written to `storage/mail.log`, which is what the demo uses.

`config/config.php` is git-ignored. Never commit it.

### B6. Run it

PHP built-in server, from the project folder:

```
php -S localhost:8000 -t public public/index.php
```

Open http://localhost:8000. With XAMPP Apache instead, start Apache and open `http://localhost/bookloop/`.

## Logins (sample data)

| Role | Email | Password |
|---|---|---|
| Admin | admin@ecu.edu.eg | Admin123! |
| Student | mariam.adel@ecu.edu.eg | Student123! |
| Student | omar.khaled@ecu.edu.eg | Student123! |
| Student | youssef.hassan@ecu.edu.eg | Student123! |
| Student | nour.elsayed@ecu.edu.eg | Student123! |
| Student | salma.mahmoud@ecu.edu.eg | Student123! (has the Active hold on "Introduction to Algorithms") |
| Student | karim.fathy@ecu.edu.eg | Student123! (seller of that book; has a wish for CS305) |

These are test accounts in the local sample data only.

## Verify everything

Do each check and confirm the result:

1. `http://localhost:8000/` shows "Textbooks that come back around", a lime hero with 3D books flying in, and "Latest books" cards with cover photos.
2. `/search?q=CS201` says **"5 books for CS201"**.
3. `/books/1` (Linear Algebra and Its Applications) shows 2 photos, seller Nour El-Sayed "4.0 ★ (1)", and a passport with 3 entries (Youssef, Mariam, Omar).
4. "Download passport (PDF)" on that page downloads a PDF. If it fails, Dompdf or `vendor/` is missing (run `composer install`).
5. Log in as `mariam.adel@ecu.edu.eg`. The top bar shows "Sell a book", a bell and "My holds". Hold "Algorithms" (`/books/5`), then check that `/my/holds` lists it with the seller's phone.
6. `bookloop/storage/mail.log` (Path A) or `storage/mail.log` (Path B) gets a "Your book was held" email.
7. Log out, log in as `admin@ecu.edu.eg`, and open `/admin`, `/admin/users`, `/admin/pickup-points`, `/admin/sales` and `/admin/reports` (generate November 2026: it downloads a PDF).
8. Unplug or disable the network and reload: everything still works, including the 3D, the fonts and the animations.
9. Reset the data afterwards so the discussion starts clean (see below).

## Reset the demo data before the discussion

The seed's Active hold is created relative to import time and expires 48 hours later, so reset on the day:
- Path A: `RESET demo data.cmd` while the site is running.
- Path B: `mysql -u root < database\seed.sql` (it truncates and refills every table). Also empty `storage\mail.log` and delete any `.jpg`/`.png` directly in `public\uploads\` (not the `seed\` folder).

## Troubleshooting

| Symptom | Cause and fix |
|---|---|
| Page says "Copy config/config.example.php to config/config.php" | Config missing: do B5. |
| "Something went wrong" on every page | Database not reachable or wrong credentials in `config/config.php`. Check the database is running and the port (3307 in Path A, 3306 in XAMPP). For details, set `APP_DEBUG` to true temporarily. |
| `could not find driver` | `pdo_mysql` is off: B2. |
| CSS/JS missing (unstyled page, menu text everywhere) | `BASE_URL` doesn't match the address in the browser, or Apache isn't forwarding to `public/`. Use the built-in server with `BASE_URL` `http://localhost:8000`. |
| Every form says "This form expired. Please try again." | The session cookie is blocked, or the site was opened at a different host than `BASE_URL` (for example `127.0.0.1` vs `localhost`). Open exactly the `BASE_URL`. |
| "Your session expired, please log in again" | Expected after 30 minutes idle (NFR-7). |
| Photo upload says "Max 2 MB per photo" for small files | `post_max_size`/`upload_max_filesize` too low in `php.ini`: B2. |
| No 3D books | The browser lacks OffscreenCanvas WebGL. Use a current Chrome, Edge or Firefox. The rest of the site still works. |
| Port 8000 or 3306/3307 busy | `netstat -ano | findstr :8000` (or the DB port), then close that program or pick another port (update `BASE_URL` / `DB_PORT` to match). |
| Path A: "The database did not start" | Another MariaDB already uses `data\`, or the folder is read-only. Make sure the folder is extracted (not run from the zip) and writable; then run `STOP BookLoop.cmd` and start again. |
| PDFs are blank or fail | `vendor/dompdf` missing (`composer install`) or the `gd`/`mbstring` extensions are off. |

## Useful extras

- Scheduled job by hand: `php cron.php` (prints `expired: N, reminders: N`). With `WEB_CRON` true this also happens on page visits.
- Load test for NFR-1: `php database/generate_books.php` adds 5,000 books; `php database/generate_books.php --remove` deletes them.
- Course deliverables: `docs/Phase1/` and `docs/Phase2/` (SRS v1 and v2, Phase 2 report, presentation, draw.io diagrams, Jira backlog). The code follows the class, sequence and ER diagrams there.
- Test cases: `tests/TEST_CASES.md` (48 cases with steps and data). Changes against the diagrams: `CHANGES.md`. Open questions: `QUESTIONS.md`.
- Don't run `database/build_seed.php` unless the seed has to change: it redraws the cover photos (needs Windows fonts) and rewrites `seed.sql` and `install_hosted.sql`.

## Rules if you change or commit anything

- Don't rename classes, methods, tables or columns: they are graded against the team's UML diagrams. Anything that must differ goes in `CHANGES.md`.
- Commits are made **only** as `Marwan <marwanapk28@gmail.com>` (set it with `git config user.name "Marwan"` and `git config user.email "marwanapk28@gmail.com"` in the repo). **No `Co-Authored-By` lines and no AI attribution in commit messages**: the owner wants to be the only author and contributor of the repo.
- Never commit `config/config.php`, `vendor/`, `storage/*.log` or uploaded photos (`.gitignore` already excludes them).
- Only push to GitHub if the person asks.
