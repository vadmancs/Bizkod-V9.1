# LocaLoop (working name) — BizKod 9.1

A marketplace that connects travellers with local guides. Its three ideas:

- **Matching** – a swipe screen learns what you like, sorts tours for you and says why ("Because you like Wine & History").
- **Trust** – agency-approved guides, and both sides must prove they showed up.
- **Protected payment** – the tourist pays when booking, the money waits at the payment provider, and the guide is paid only after the tour has really taken place.

All data is invented demo data (real places, fictional people, `@example.com` e-mails).

## Run it (XAMPP)

Needs PHP 8.2+, Composer, Node, and XAMPP's Apache + MySQL running.

```bash
composer install
npm install && npm run build
cp .env.example .env && php artisan key:generate   # first time only; then fill in DB_PASSWORD
php artisan migrate:fresh --seed                   # creates the demo data (also resets it)
```

Open **http://localhost/Bizkod/** (it forwards to `/Bizkod/public/`).
Without Apache: `php artisan serve` and open http://localhost:8000.

First time on a new machine:

```bash
# 1. A database and its own user (never use "root" from the app):
/opt/lampp/bin/mysql -uroot -e "CREATE DATABASE localoop CHARACTER SET utf8mb4;
  CREATE USER 'localoop'@'localhost' IDENTIFIED BY 'choose-a-password';
  GRANT ALL ON localoop.* TO 'localoop'@'localhost';"
# 2. Let Apache (user "daemon") write only the two folders Laravel needs:
setfacl -R -m u:daemon:rwX -m d:u:daemon:rwX storage bootstrap/cache
```

Tests: `php artisan test` (43 tests, in-memory SQLite). To run them on MySQL too, create a
`localoop_test` database and run `DB_CONNECTION=mysql DB_DATABASE=localoop_test php artisan test`.

### Demo accounts (password for all: `password`)

| E-mail | Role | What to try |
|---|---|---|
| `tourist@example.com` | Traveller (new) | Onboarding → Swipe → Discover → book and pay |
| `guide@example.com` | Guide (Milica) | 2 upcoming bookings, 1 open dispute she can settle, history; create/edit tours |
| `jovana@example.com`, `stefan@example.com`, `aron@example.com` | Guides | To play the guide side of a booking |
| `admin@example.com` | Admin | Dispute list and decisions |
| `agency@example.com` | Agency | Can log in; dashboard not built yet |

## The booking and payment flow

Built from the team document *"Foglalási és fizetési folyamat"* (in `Documents/`).

```
booked ─▶ in progress ─▶ finished ─▶ guide paid
  │            │             │
  │            └──────┬──────┘
  │                   ▼
  ├▶ did not start ─▶ dispute ─▶ guide paid | refunded | split
  │        └▶ guide paid | refunded
  └▶ cancelled (money divided by the cancellation rule)
```

- **Price**: tour price + 10% service fee, shown before paying. The guide receives the full tour price.
- **Cancel**: more than 48 h before → everything back; 24–48 h → half of the tour price; later → nothing. A guide who cancels always refunds everything, and 3 cancellations in 90 days block new bookings.
- **Check-in**: the guide's screen shows a 6-digit code + QR that changes every 30 seconds; the tourist types or scans it. Both can press "I've arrived", which stores the time and one GPS point (within 150 m counts).
- **Nobody checked in together?** After the time window the data decides: guide cannot prove being there → refund; both were there → refund; only the guide was there → guide is paid unless the tourist objects.
- **During the tour**: "There is a problem" (with time and place) pauses the payout; safety reports go straight to an admin.
- **End**: joint check-out code (complaint window 2 h) or the guide's "End tour" button (24 h; 72 h for a guide's first 3 tours). No complaint → the guide is paid automatically.
- **Disputes**: clear cases are decided automatically ("I did not enjoy it" is not a refund reason), the guide can offer a partial refund, otherwise the admin decides: pay guide / split / refund.

### Show it in 5 minutes (demo mode)

`BOOKING_DEMO_MODE=true` in `.env` shortens the timers (complaint window 30–90 s, check-in window 60 s), adds a **"Start this tour now"** button and lets you pick a simulated GPS position. Use two browser windows (one private) and keep the booking page open in both – the pages refresh themselves.

1. **Normal tour** – tourist books and pays → *Start this tour now* → guide opens the booking, presses *I've arrived* → tourist types the code → at the end types the check-out code → 30 s later: "Completed – guide paid".
2. **Guide does not come** – tourist books → *Start this tour now* → tourist presses *I've arrived* → after 60 s: "Refunded" automatically.
3. **Dispute** – check in as in 1 → tourist: *There is a problem → The guide left me* → guide: *End tour* → payout locked → log in as admin → *Disputes* → decide.

On a real server set `BOOKING_DEMO_MODE=false` and run the scheduler (`php artisan schedule:work`, or cron with `schedule:run`) so the timers fire even when nobody has a page open.

## What is built / not built yet

| Built | Not yet |
|---|---|
| Sign-up/login with 4 roles | Agency dashboard (own tours, badge applications) |
| Discover: world map, search, filters, pages; tours / guides / places | Custom offers (document 1b) and "guide approves each booking" (1c) |
| Swipe deck + rule-based recommender with explanations | Rescheduling instead of cancelling |
| Guide: profile, create/edit tours, dates for group tours | Video call / in-app photo when the guide cannot be found (goes to the admin instead) |
| Booking flow above: pay, cancel, check-in/out codes, timers, disputes, admin decision | Chat with contact filter, reminders, e-mails |
| Evidence log on every booking; GPS points deleted 30 days after closing | Real Stripe Connect (the gateway interface is Stripe-shaped: charge / transfer / refund) |
| "My data": consent switch, taste profile, export, delete account | Reviews, photo uploads, coupons from a guarantee fund, password reset, 2FA |

## How it is organised

```
app/Services/RecommendationService.php   the recommendation "algorithm"
app/Services/Booking/Lifecycle.php       the booking state machine – read this first
app/Services/Booking/BookingService.php  book + pay, cancel
app/Services/Booking/TripService.php     arrive, check in, report a problem, end the tour
app/Services/Booking/DisputeService.php  complaints, offers, admin decisions
app/Services/Booking/Settlement.php      who gets how much
app/Services/Booking/Deadlines.php       the timers
app/Services/Booking/CheckCode.php       the rotating 6-digit / QR code
app/Services/Payments/                   PaymentGateway interface + simulated gateway
app/Policies/                            who may do what with a tour / booking
config/booking.php                       every rule and time limit of the flow in one place
config/recommendation.php                all weights of the recommender
database/seeders/                        demo data (41 cities, 124 places, 144 tours, 73 guides, 79 bookings)
tests/Feature/                           43 tests: booking flow, recommender, security rules
```

## Security and data protection

| Risk | What we do |
|---|---|
| Stolen passwords | Hashed with bcrypt; min. 10 characters with mixed case and a number; in production also checked against known breaches |
| Password guessing | 5 login attempts per minute per e-mail + IP (Laravel Fortify) |
| Becoming admin | Role is never taken from a form: registration only allows tourist/guide, and `role` is not mass-assignable |
| Touching other people's data | Policies on every tour, booking and dispute action; tests prove a stranger gets "403 Forbidden" |
| Cross-site scripting (XSS) | All output escaped; JavaScript only uses `textContent`; strict Content-Security-Policy (no inline scripts, no CDNs, no `eval`) |
| Forged requests (CSRF) | CSRF token on every form and fetch call; the QR link only pre-fills the code, a button press is still needed |
| SQL injection | Only Eloquent / parameter binding; every filter is validated first |
| Double payout, overselling | Every status change runs in a transaction on a locked row; a payment can be settled exactly once |
| Faking "we met" | The code is signed with the app key, bound to one booking and one purpose, changes every 30 s, is shown only to the guide, and guessing is rate-limited (10 tries/min) |
| Faked GPS | A GPS point alone never decides a conflict in the guide's favour – those cases go to a person |
| Abuse / scraping | Separate rate limits for swiping, booking, codes and sensitive actions |
| Clickjacking, sniffing | `X-Frame-Options: DENY`, `nosniff`, `Referrer-Policy`, HSTS on HTTPS |
| Session theft | Encrypted, HTTP-only, same-site cookies; session ID renewed at login |
| Card data | None is collected; payments are simulated behind an interface |
| Location privacy | No tracking: one GPS point per button press, only if shared; only the distance is shown to the other side; deleted 30 days after the booking closes |
| Privacy (GDPR) | Behaviour tracked only after opt-in; users can see their profile, switch it off (erases it), download their data, delete their account |
| Contact details | E-mail addresses are visible only to the two people on a paid booking |
| Leaking `.env` / source through XAMPP | Root `.htaccess` forwards every address into `/public`; tested: `/Bizkod/.env` and `/Bizkod/.git/config` answer 404 |
| Database access | The app uses its own MySQL user limited to its own database, not `root` |
| Demo shortcuts | "Start this tour now" and simulated GPS exist only when `BOOKING_DEMO_MODE=true` and never in production |

Before presenting: set `APP_DEBUG=false` in `.env` so error pages never show internals.

## Simplifications made on purpose (and the next step for each)

- **Timers also run when a booking page is open**, so the demo works without the scheduler. Production: scheduler only.
- **Recommender scores everything in PHP** – fine for hundreds of items; next: precompute in a queue, then "people who booked X also booked Y".
- **One time zone** (`Europe/Belgrade`) – next: store UTC, show each city's local time.
- **Private tours**: any free future time within 60 days – next: the guide's weekly availability calendar.
- **Scanning the QR** opens a link with the phone's own camera app; this needs the site on HTTPS and reachable from the phone. On one laptop, type the 6 digits.

## Look and feel

Dark "dusk" theme: one accent colour (amber `#F5B041`), the Archivo font (bundled, its narrow width is used for the big titles). The colour names (`night`, `panel`, `raised`, `line`, `paper`, `mist`, `sun`) are defined at the top of `resources/css/app.css` – use them instead of Tailwind's `stone`/`teal` colours.

Discover opens with a full-screen destination slider (`resources/js/hero.js`): the 8 cities with the most tours, with their photo as background.

**City photos** live in `public/images/destinations/<city-slug>.jpg` (for example `novi-sad.jpg`, `vrsac.jpg`). The current files are drawn placeholders. To use a real photo, save it with the same name (landscape, about 1600×1000, JPG). Cities without a file show `default.jpg`.
