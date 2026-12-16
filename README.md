# BookLoop

Students at one university sell the textbooks they finished to the students taking the course next.
Search by course code, hold a copy for 48 hours, meet at a campus pickup point and pay cash.
Every copy keeps a **passport**: who sold it, when, and a note for the next owner.

Software Engineering 1 project. Plain object-oriented PHP 8 with MVC, MySQL, Bootstrap 5.

## Features

- Register with a university email, log in, profile, delete account (Law 151 of 2020)
- Sell a book with 1 to 5 photos and a suggested price; edit, delete, relist a book you bought
- Search by title, author or course code with condition and price filters
- Hold a book for 48 hours with a pickup point and time; reschedule twice; cancel
- Seller confirms the sale and writes a passport note; buyer and seller rate each other once
- Wish wall: get notified when a matching book is listed
- Notifications in a bell and by email
- PDFs: sale receipt, book passport, monthly admin report
- Admin: users (search, view, block, delete), remove listings, pickup points, sales by date, reports
- `cron.php`: expires old holds and sends pickup reminders

## Modules (for the report)

| # | Module | Pages |
|---|---|---|
| 1 | Accounts and roles | Log in, Register, My profile, layout |
| 2 | Book listings | Sell a book, Edit listing, My listings |
| 3 | Search and browse | Home, Search results, Book page |
| 4 | Holds and pickups | Hold dialog, My holds, Reschedule, `cron.php` |
| 5 | Sales, passport and ratings | Confirm sale, Rate, Orders and Sales tabs |
| 6 | Wish wall | Wish wall |
| 7 | Notifications | Bell, Notifications page, emails |
| 8 | PDF reports | Receipt, passport, monthly report |
| 9 | Administration | Admin home, Users, User details, Pickup points, Sales, Reports |

## Tech stack

PHP 8.1+ (no framework), MySQL 8 / MariaDB, Apache (XAMPP), Bootstrap 5.3, Bootstrap Icons, PHPMailer, Dompdf.
Front-end motion: GSAP (ScrollTrigger, SplitText), Lenis smooth scroll and three.js for the 3D books. All are stored in `public/vendor/`, so the demo works offline.

Patterns: Layered 3-tier, MVC, Front Controller (`public/index.php`), **Singleton** (`Database`), **Factory Method** (`UserFactory`), **Observer** (`NotificationService` with `UserNotifier` and `WishMatcher`).

**Running it offline on another laptop (for the discussion):** see [RUN_LOCALLY.md](RUN_LOCALLY.md), written so an AI coding assistant (or a teammate) can follow it step by step.

## Setup with XAMPP

1. Copy the `bookloop` folder into `C:\xampp\htdocs\`.
2. Start Apache and MySQL in the XAMPP control panel.
3. Import the database. In phpMyAdmin import `database/schema.sql`, then `database/seed.sql`. Or from a terminal:
   ```
   C:\xampp\mysql\bin\mysql -u root < database\schema.sql
   C:\xampp\mysql\bin\mysql -u root < database\seed.sql
   ```
4. Copy `config/config.example.php` to `config/config.php`. Set `BASE_URL` to `http://localhost/bookloop/public` and check the database user and password.
5. Install the PHP libraries: `composer install` (needs [Composer](https://getcomposer.org)).
6. Open http://localhost/bookloop/public

Without XAMPP, the PHP built-in server works too: `php -S localhost:8000 -t public public/index.php` (set `BASE_URL` to `http://localhost:8000`).

Required PHP extensions: `pdo_mysql`, `mbstring`, `gd`, `fileinfo`, `openssl`.

### Email

With `SMTP_HOST` empty, every email is written to `storage/mail.log`, which is handy for the demo. Fill in the SMTP settings in `config/config.php` to send real emails.

### Scheduled job (every 5 minutes)

- **Windows Task Scheduler:** Create Task > Triggers: Daily, repeat every 5 minutes for 1 day > Actions: Program `C:\xampp\php\php.exe`, arguments `C:\xampp\htdocs\bookloop\cron.php`.
- **Linux cron:** `*/5 * * * * php /var/www/bookloop/cron.php`

`cron.php` refuses to run from a browser.

## Deploy on InfinityFree (free)

InfinityFree runs PHP 8 and MySQL for free. It has no cron jobs and no Composer, so the site runs its own scheduled jobs (`WEB_CRON`) and the upload includes the `vendor/` libraries.

1. **Account:** sign up at https://www.infinityfree.com and create a hosting account with a free subdomain (for example `bookloop.infinityfreeapp.com`). Wait until it shows *Active*.
2. **PHP version:** in the control panel (vPanel), set PHP to 8.2 or newer if there is a choice.
3. **Database:** vPanel > *MySQL Databases* > create a database named `bookloop`. Note the hostname, database name, username and password shown there.
4. **Tables and sample data:** vPanel > *phpMyAdmin* next to the database > *Import* > choose `database/install_hosted.sql` > *Go*. (Import it again any time to reset the demo.)
5. **Files:** build the upload zip with `php deploy/build-infinityfree-zip.php` (after `composer install`; it writes `bookloop-infinityfree.zip` next to the project folder, with `vendor/` and `config/config.php` taken from `config/config.infinityfree.php`). Open *Online File Manager*, go into `htdocs`, delete the default `index2.html` if there is one, upload the zip and *Extract* it there. The `htdocs` folder must contain `app/`, `public/`, `vendor/`, `.htaccess` and the rest directly (not inside a `bookloop/` folder). With an FTP client (FileZilla) you can upload the extracted folder's contents into `htdocs` instead.
6. **Config:** edit `htdocs/config/config.php` and fill the 5 values marked `FILL` (database host, name, user, password, and `BASE_URL` = your site address with `https://`, no trailing slash).
7. **HTTPS:** vPanel > *Free SSL Certificates* if your subdomain is not on HTTPS yet.
8. Open your site and log in with a seed account below.

The root `.htaccess` sends every URL to `public/`, so `app/`, `config/`, Composer's `vendor/`, `database/` and the rest can never be opened from a browser.

### Automatic updates after the first deploy

`.github/workflows/deploy.yml` puts every push to `main` online: it checks the code for syntax errors, runs `composer install`, and uploads only the changed files over FTP. `config/config.php`, uploaded photos, `storage/*.log` and the database are never touched. Changes to the tables still have to be applied in phpMyAdmin.

Set it up once, in the GitHub repo under *Settings > Secrets and variables > Actions > New repository secret*, with the values from InfinityFree's *FTP Details*: `FTP_SERVER`, `FTP_USERNAME` and `FTP_PASSWORD`. If the hosting password changes, update `FTP_PASSWORD` here and `DB_PASS` in `config/config.php` on the server.

## Seed logins

All of this is sample data for the demo: the people, books, photos and sales are made up.

| Role | Email | Password |
|---|---|---|
| Admin | admin@ecu.edu.eg | Admin123! |
| Student | mariam.adel@ecu.edu.eg | Student123! |
| Student | omar.khaled@ecu.edu.eg | Student123! |
| Student | youssef.hassan@ecu.edu.eg | Student123! |
| Student | nour.elsayed@ecu.edu.eg | Student123! |
| Student | salma.mahmoud@ecu.edu.eg | Student123! |
| Student | karim.fathy@ecu.edu.eg | Student123! |

What the seed contains: 4 pickup points (1 inactive), 15 books over CS201, MATH201, PHY101 and BUS101 (6 CS201 books, 5 of them Listed), *Linear Algebra and Its Applications* sold and relisted 3 times (its passport has 3 owners with notes), one Active hold (Salma on *Introduction to Algorithms*, created 5 hours before you import), completed sales with ratings, one Expired and one Cancelled hold, 2 wishes (Karim: CS305, Salma: MATH201) and some notifications.

The sample cover photos are generated by `database/build_seed.php` (run it again only if you change the seed).

### Load test (NFR-1)

```
php database/generate_books.php          # adds 5,000 Listed books
php database/generate_books.php --remove # removes them
```

## Tests

`tests/TEST_CASES.md` has all 48 test cases with steps and data. Re-import `seed.sql` before recording the test video.

## Project layout

```
public/      index.php (front controller), .htaccess, css/, js/, img/, fonts/, vendor/, uploads/
app/Core/    Router, Database, Session, View, UserFactory, helpers.php
app/Controllers/, app/Models/, app/Services/, app/Views/
config/      config.example.php
database/    schema.sql, seed.sql, build_seed.php, generate_books.php
tests/       TEST_CASES.md
cron.php
```

Differences from the diagrams are listed in `CHANGES.md`; open questions in `QUESTIONS.md`.

## Team

[[ADD: team member names and the module each one owns]]
