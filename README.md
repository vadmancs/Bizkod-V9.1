# LocaLoop (working name) — BizKod 9.1

A marketplace that connects travellers with local guides. Its two ideas:

- **Matching** – a swipe screen learns what you like and sorts tours for you, and tells you why ("Because you like Wine & History").
- **Trust** – agency-approved guides, payment held by the platform until the tour has happened, contact details shared only after payment.

This is the **first basic demo** (hour 0 of [PLAN.md](PLAN.md)). All data is invented demo data.

## Run it

Needs PHP 8.2+, Composer and Node.

```bash
composer install
npm install && npm run build
cp .env.example .env && php artisan key:generate   # first time only
php artisan migrate:fresh --seed                   # creates the demo data (also resets it)
php artisan serve                                  # → http://localhost:8000
```

Run the automated tests with `php artisan test`.

### Demo accounts (password for all: `password`)

| E-mail | Role | What to try |
|---|---|---|
| `tourist@example.com` | Traveller (new) | Onboarding → Swipe → Discover → book a tour → pay |
| `guide@example.com` | Guide (Milica) | Requests inbox (one waiting, one to complete), create/edit tours |
| `jovana@example.com` | Guide | A second guide, to test "another guide cannot touch my bookings" |
| `agency@example.com`, `admin@example.com` | Agency, Admin | Can log in; their dashboards are not built yet |

### The demo path (both sides)

1. Log in as the tourist → pick interests → swipe a few cards → open **Discover**: the order changed.
2. Open a tour → choose date, time and people → **Request to book**.
3. Log in as that tour's guide (another browser/private window) → **Accept**.
4. Back as the tourist → **My trips** → **Pay (demo)** → both sides now see "Confirmed" and each other's contact.

## What is built / not built yet

| Built | Not yet (see PLAN.md) |
|---|---|
| Sign-up/login with 4 roles (tourist and guide can self-register) | Agency dashboard (own tours, badge applications) |
| Discover: world map, search, filters, tabs for tours / guides / places | Admin panel |
| Swipe deck + rule-based recommender with explanations | Private "request → offer" chat with the guide |
| Tour, guide and place pages | Reviews after a tour (ratings are seeded) |
| Guide: profile, create/edit tours, dates for group tours | Photo uploads (colour covers are placeholders) |
| Booking: request → accept → simulated payment → complete | Real payments, e-mails, password reset, 2FA |
| "My data": consent switch, taste profile, export, delete account | Offline mode for the installed app (PWA) |

## How it is organised

```
app/Services/RecommendationService.php   the "algorithm" – read this first
app/Services/BookingService.php          booking state machine (pending → accepted → paid → completed)
app/Services/Payments/                   PaymentGateway interface + simulated gateway
app/Policies/                            who may do what with a tour / booking
app/Http/Requests/                       validation of every form
app/Http/Middleware/SecurityHeaders.php  Content-Security-Policy and friends
config/recommendation.php                all weights of the recommender in one place
config/marketplace.php                   platform fee (15%), languages
database/seeders/DemoSeeder.php          the demo data
tests/Feature/                           28 tests: booking flow, recommender, security rules
```

## Security and data protection

| Risk | What we do |
|---|---|
| Stolen passwords | Hashed with bcrypt; min. 10 characters with mixed case and a number; in production also checked against known breaches |
| Password guessing | 5 login attempts per minute per e-mail + IP (Laravel Fortify) |
| Becoming admin | Role is never taken from a form: registration only allows tourist/guide, and `role` is not mass-assignable |
| Touching other people's data | Policies on every tour and booking action; tests prove a stranger gets "403 Forbidden" |
| Cross-site scripting (XSS) | All output escaped by Blade; JavaScript builds pages with `textContent`; strict Content-Security-Policy (no inline scripts, no CDNs, no `eval`) |
| Forged requests (CSRF) | CSRF token on every form and fetch call |
| SQL injection | Only Eloquent / parameter binding; every filter is validated first |
| Overselling, double payment | Status changes run in a database transaction with row locks; one payment per booking enforced by the database |
| Abuse / scraping | Separate rate limits for swiping, booking and sensitive actions |
| Clickjacking, sniffing | `X-Frame-Options: DENY`, `nosniff`, `Referrer-Policy`, HSTS on HTTPS |
| Session theft | Encrypted, HTTP-only, same-site cookies; session ID renewed at login |
| Card data | None is collected. Payments are simulated behind an interface that a real provider can replace |
| Privacy (GDPR) | Behaviour is tracked only after opt-in; users can see the profile built about them, switch it off (which erases it), download their data and delete their account |
| Contact details | A guide's and tourist's e-mail are shown to each other only after payment |
| Leaking source/.env through XAMPP | Root `.htaccess` sends everything to `/public` (not yet tested on Apache – use `php artisan serve`) |

Before presenting: set `APP_DEBUG=false` in `.env` so error pages never show internals.

## Switching from SQLite to MySQL (XAMPP)

The demo runs on SQLite so it works without starting a database server. To use MySQL:
start it (`sudo /opt/lampp/lampp startmysql`), create a database and a **dedicated user** (not `root`), then in `.env` set

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_DATABASE=localoop
DB_USERNAME=localoop
DB_PASSWORD=<a strong password>
```

and run `php artisan migrate:fresh --seed`. Not yet tested against XAMPP's MariaDB 10.4.

## Simplifications made on purpose (and the next step for each)

- **Recommender scores everything in PHP** – fine for hundreds of items; next: precompute per-user candidates in a queue, then add "people who booked X also booked Y".
- **One time zone** (`Europe/Belgrade`) – next: store UTC and show each city's local time.
- **Private tours**: the tourist proposes any future date – next: guide's weekly availability calendar.
- **No pagination** on Discover (max 60 results per tab).
