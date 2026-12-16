# Changes against the spec and diagrams

Class, method, table and column names follow `BookLoop_Full_Project_Spec.md` Section 4 and 5. The items below are additions or small differences the team should reflect in the diagrams.

## Architecture diagram (client tier)

- **Front-end libraries added** at the team's request, for the look and motion of the design reference: GSAP 3.13 (with ScrollTrigger and SplitText), Lenis 1.1 (smooth scroll) and three.js 0.170 (3D books on the home page). They run only in the browser and are stored in `public/vendor/`. Update the client tier to: *HTML5 + Bootstrap 5 + JavaScript (GSAP, Lenis, three.js)*.
- The 3D runs in a **Web Worker** (`public/js/books3d-worker.js`) on an OffscreenCanvas, so three.js never blocks the page's main thread (smooth scrolling). `public/js/books3d.js` only draws the book jackets and sends scroll and pointer positions to the worker. The hero books are first drawn in plain CSS 3D (`app/Views/partials/book3d.php`, with `jacket_title()` in `helpers.php`), so they are on screen with the first paint; the worker's books take over in the same places. Browsers without OffscreenCanvas WebGL keep the CSS books.
- PHPMailer is version **7.4** (6.x is blocked by Composer security advisories).

## Core

- `app/Core/helpers.php`: plain functions used by the views (`e()`, `url()`, `asset()`, `price()`, `fmt_date()`, `time_left()`, `time_ago()`, `rating_text()`, `csrf_field()`, `session()`). They are not classes.
- `Session` has extra methods besides the diagram ones: `touch()` (records activity for the 30-minute timeout), `flash()` / `takeFlashes()`, `keepForm()` / `takeForm()` (old input and field errors after a redirect), `csrfToken()` / `checkCsrf()`.
- `View::capture()` renders a template to a string (used for PDFs and emails); `View::setLayout()`.
- `Router::abort(code)` renders the 403/404/500 pages; `Router::pathFromUri()` supports running in a sub-folder under XAMPP.

## Controllers

- `Controller` has small helpers: `student()`, `admin()` (role check that also returns the typed user), `notify()`, `notFound()`, `forbidden()`, `backWithErrors()`, `input()`, `safeReturn()`.
- `HoldController::myHolds()` and `SaleController::myOrdersAndSales()` render the same three-tab page through `SaleController::renderMyPage(tab)`.

## Models

- `Model` also has `fill()`, `fromRow()`, `refresh()`, `transaction()`.
- `Book`: `latest()`, `listedCourseCodes()`, `findWithDetails()`, `ownedBy()`, `mostTravelled()`, `normalizeCourseCode()`, `applyDetails()`, `hasEverBeenHeld()`, `getActiveHold()`, `suggestFor()` (static form of `suggestPrice()`), `getPhotos()`, `deletePhotos()`, `getOwner()`. The `book_condition` column maps to the `condition` attribute.
- `BookPhoto::store()` saves and resizes an upload; `deleteWithFile()`.
- `Hold`: `listFor()` (joined list for P10), `slots()` and `isValidSlot()` (30-minute pickup slots), `reschedulesLeft()`, `involves()`, `getBook()`, `getBuyer()`, `getSeller()`, `getPickupPoint()`.
- `Hold::reschedule(time, point)` and `Student::reschedulePickup(hold, time, point)` take an optional pickup point, because P11 lets the user change it.
- `Student`: `getListings()`, `getWishes()`. `User`: `hasActiveHold()`, `ratingSummary()`, `countUnreadNotifications()`, `isAdmin()`, `isBlocked()`.
- `Admin`: `dashboardCounts()` (P17), `holdsOf(user)` (P19).
- `Notification`: `make()`, `forUser()`, `countUnread()`, `markAllRead(userId, ids)`, `targetUrl()` (works out the link from the message, since the table has no link column), `sentRecently()`.
- `Sale`: `details()`, `between(from, to)`, `hasRating()`. `Rating::exists()`. `PickupPoint`: `allWithUsage()`, `isUsed()`, `isActive()`.

## Services

- `NotificationService::shared()` returns the one subject that `index.php` and `cron.php` attach the observers to, so controllers can call `notify()` without passing it around.
- `UserNotifier` skips a pickup reminder if the same reminder was sent in the last 3 hours. The 5-minute cron window already prevents duplicates; this also keeps TC-37 correct when cron is run twice by hand within a minute.

## Deployment (InfinityFree)

- **Web cron:** InfinityFree has no cron jobs (and blocks outside cron services). With `WEB_CRON` set to true in `config.php`, `public/index.php` runs `cron.php` itself at most every 5 minutes, after a visitor's page has been sent. Holds are released and reminders sent as long as the site gets visits; on a server with a real cron, leave `WEB_CRON` false and schedule `cron.php` as before. The timer actor in the use-case diagram stays the same; only how it is triggered changes.
- Root `.htaccess` so the project folder can be the web root; `database/install_hosted.sql` (schema + seed without `CREATE DATABASE`) for hosts that create the database for you; `config/config.infinityfree.php` template.

## Behaviour details

- A Sold book keeps the **seller** as `owner_id` until the buyer relists it (Section 5: "My bought books … not owned by them yet").
- Admins can't remove a listing that is On hold (the hold must end first), and can't delete a user with an Active hold. Admin accounts can't be blocked or deleted from the Users page.
- Pickup times are offered as 30-minute slots in a select (next free slot pre-selected) instead of a date-time picker, so the 3-click rule (NFR-4) holds on every browser.
