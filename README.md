# LocaLoop (working name) — BizKod 9.1

A marketplace that connects travellers with local guides. Its three ideas:

- **Matching** – a swipe screen learns what you like, sorts tours for you and says why ("Because you like Wine & History").
- **Trust** – agency-approved guides, and both sides must prove they showed up.
- **Pay after the tour** – at booking the price is only reserved on the tourist's card. It is charged when the tour is done, and then the guide is paid. The guide pays our 10% fee only for the people who really came.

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

Tests: `php artisan test` (52 tests, in-memory SQLite). To run them on MySQL too, create a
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
booked ─▶ in progress ─▶ finished ─▶ tourist charged, guide paid
  │            │             │
  │            └──────┬──────┘
  │                   ▼
  ├▶ did not start ─▶ dispute ─▶ guide paid | not charged | partly charged
  │        └▶ guide paid | not charged
  └▶ cancelled (money divided by the cancellation rule)
```

- **Who comes**: the tourist enters adults, children and babies. Every tour price is per adult; children (3–12) pay 50%, babies (0–2) are free and take no place. The guide sets a limit for adults and one for children (0 children = adults only). On a group date the limits count for all bookings of that date together.
- **Price**: no fee for the tourist. Nothing is charged at booking – the price is reserved on the card ("authorized") and charged ("captured") when the tour is done.
- **Our fee**: 10% of the price of the people who really came, taken out of the guide's payout. The guide counts adults and children when starting the tour. The tourist still pays for everybody booked, because the places were kept. Example: 3 adults + 1 child booked on a €50 tour = €175; 2 adults + 1 child come → tourist charged €175, fee €12.50, guide €162.50. If nobody of a booking comes, the guide pays no fee.
- **Cancel**: more than 48 h before → free, nothing is charged; 24–48 h → half of the price is charged and goes to the guide; later → the full price. If the guide cancels the tourist is never charged, and 3 cancellations in 90 days block new bookings.
- **Start**: no code to type. Guide and guests press "I've arrived", which stores the time and one GPS point (within 150 m counts). When every guest has arrived, the guide presses **Start the tour**. If somebody is missing, the guide can **start without the missing guests** 10 minutes after the planned start; the tour runs for those who are there and a missing guest's booking becomes "did not start" (they can object). On a group date the guide meets all bookings of that date at once.
- **The guide never started the tour?** After the time window the data decides: guide cannot prove being there → tourist not charged; both were there → tourist not charged; only the guide was there → tourist charged and guide paid, unless the tourist objects.
- **During the tour**: "There is a problem" (with time and place) pauses the payout; safety reports go straight to an admin.
- **End**: joint check-out code on the guide's screen – 6 digits + QR, changes every 30 s (complaint window 2 h) or the guide's "End tour" button (24 h; 72 h for a guide's first 3 tours). No complaint → the tourist is charged and the guide is paid automatically.
- **Disputes**: clear cases are decided automatically ("I did not enjoy it" is not a refund reason), the guide can offer a lower price, otherwise the admin decides: charge and pay the guide / charge only a part / do not charge.

### Show it in 5 minutes (demo mode)

`BOOKING_DEMO_MODE=true` in `.env` shortens the timers (complaint window 30–90 s, meeting window 60 s, start without missing guests after 20 s), adds a **"Move the start time to now"** button and lets you pick a simulated GPS position. Use two browser windows (one private) and keep the booking page open in both – the pages refresh themselves.

1. **Normal tour** – tourist books (e.g. 2 adults, 1 child) → *Move the start time to now* → tourist presses *I've arrived* → guide opens the booking, presses *I've arrived*, counts who came, then *Start the tour* → at the end the tourist types the check-out code → 30 s later: "Completed – guide paid".
2. **Guide does not come** – tourist books → *Move the start time to now* → tourist presses *I've arrived* → after 60 s: "Not charged" automatically.
3. **Dispute** – start the tour as in 1 → tourist: *There is a problem → The guide left me* → guide: *End tour* → payout locked → log in as admin → *Disputes* → decide.

On a real server set `BOOKING_DEMO_MODE=false` and run the scheduler (`php artisan schedule:work`, or cron with `schedule:run`) so the timers fire even when nobody has a page open.

## What is built / not built yet

| Built | Not yet |
|---|---|
| Sign-up/login with 4 roles | Agency dashboard (own tours, badge applications) |
| Discover: world map, search, filters, pages; tours / guides / places | Custom offers (document 1b) and "guide approves each booking" (1c) |
| Swipe deck + rule-based recommender with explanations | Rescheduling instead of cancelling |
| Guide: profile, create/edit tours (stops picked on a map), dates for group tours | Video call / in-app photo when the guide cannot be found (goes to the admin instead) |
| Booking flow above: pay, cancel, "I've arrived" + guide starts the tour, check-out code, timers, disputes, admin decision | Chat with contact filter, reminders, e-mails |
| Evidence log on every booking; GPS points deleted 30 days after closing | Real Stripe Connect (the gateway interface is Stripe-shaped: authorize / capture / release / transfer) |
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
app/Services/Booking/CheckCode.php       the rotating 6-digit / QR check-out code
app/Services/Payments/                   PaymentGateway interface + simulated gateway
app/Policies/                            who may do what with a tour / booking
config/booking.php                       every rule and time limit of the flow in one place
config/recommendation.php                all weights of the recommender
database/seeders/                        demo data (41 cities, 124 places, 144 tours, 73 guides, 79 bookings)
tests/Feature/                           52 tests: booking flow, recommender, security rules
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
| Faking "we met" | Only the guide of the tour can start it, and only when guide and guest each sent an arrival within 150 m in the meeting window. The check-out code is signed with the app key, bound to one booking, changes every 30 s, is shown only to the guide, and guessing is rate-limited (10 tries/min) |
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
| Demo shortcuts | "Move the start time to now" and simulated GPS exist only when `BOOKING_DEMO_MODE=true` and never in production |

Before presenting: set `APP_DEBUG=false` in `.env` so error pages never show internals.

## Simplifications made on purpose (and the next step for each)

- **Timers also run when a booking page is open**, so the demo works without the scheduler. Production: scheduler only.
- **Recommender scores everything in PHP** – fine for hundreds of items; next: precompute in a queue, then "people who booked X also booked Y".
- **One time zone** (`Europe/Belgrade`) – next: store UTC, show each city's local time.
- **Private tours**: any free future time within 60 days – next: the guide's weekly availability calendar.
- **Scanning the QR** opens a link with the phone's own camera app; this needs the site on HTTPS and reachable from the phone. On one laptop, type the 6 digits.
