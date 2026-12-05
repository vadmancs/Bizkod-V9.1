# LocaLoop (working name) — BizKod 9.1

A marketplace that connects travellers with licensed local guides **in Serbia**. Its three ideas:

- **Matching** – a swipe screen learns what you like, sorts tours for you and says why ("Because you like Wine & History").
- **Trust** – agency-approved guides, and both sides must prove they showed up.
- **Pay after the tour** – at booking the price is only reserved on the tourist's card. It is charged when the tour is done, and then the guide is paid. The guide pays our 10% fee only for the people who really came.

All data is invented demo data (real Serbian towns and places with free-licence photos, fictional people, `@example.com` e-mails).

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
#    (Your own user is added too, so the seeder can clean up files the web server uploaded.
#    Keep the quotes: zsh would otherwise read ":rwX" as part of the variable.)
setfacl -R -m "u:daemon:rwX,d:u:daemon:rwX,u:$(id -u):rwX,d:u:$(id -u):rwX" storage bootstrap/cache
```

Tests: `php artisan test` (84 tests, in-memory SQLite). To run them on MySQL too, create a
`localoop_test` database and run `DB_CONNECTION=mysql DB_DATABASE=localoop_test php artisan test`.

### Demo accounts (password for all: `password`)

| E-mail | Role | What to try |
|---|---|---|
| `tourist@example.com` | Traveller (new) | Onboarding → Swipe → Discover → book and pay |
| `guide@example.com` | Guide (Milica) | Calendar with a full day tomorrow (two tours), open dispute she can settle, history; create/edit tours |
| `jovana@example.com`, `stefan@example.com`, `aron@example.com` | Guides | To play the guide side of a booking. Stefan has no payout details yet: his earnings are held |
| `tamara@`, `marko@`, `sara@`, `petar@`, `nikola@`, `ivana@example.com` | Guide applicants | One in each verification step: e-mail/phone → documents → pick a call → waiting → new photo asked → rejected |
| `emese@example.com`, `dusan@example.com` | Guides | Suspended after a report · licence expired |
| `hannah.weber@example.com`, `aiko.mori@example.com` | Travellers | Hannah has a private chat with Milica; Aiko is in the group chat of tomorrow's tour |
| `admin@example.com` | Admin | Guide verification (applications, call calendar, monitoring, audit log) and disputes |
| `agency@example.com` | Agency (Panonija Tours, Novi Sad) | Badge requests from guides; reviews guide applications of its own city only |

### Showing it on a phone

The app only answers to `localhost` (a forged host name could otherwise put foreign links into notifications). To open it from another device in the same Wi-Fi, put the laptop's address into `.env`: `TRUSTED_HOSTS=192.168.1.20`.

## The booking and payment flow

Built from the team document *"Foglalási és fizetési folyamat"* (in `docs/`).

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

## Guides: registration, verification, calendar

Built from `docs/guide-onboarding-spec.md`. Every number is in `config/verification.php`.

1. **Register** (`/register?as=guide`): legal name, username, Serbian phone number, the licence declaration (English + Serbian) and the optional Ministry consent. What was accepted is stored with text version, time and IP address.
2. **E-mail and phone**: signed link (24 h) and a 6-digit SMS code (10 min, new code after 60 s). Demo: nothing is really sent – the link is under **Notifications** (account menu) and the code is shown on screen.
3. **Documents**: four photos (JPG/PNG/HEIC, 10 MB) plus card number, expiry date, city, languages. Stored encrypted in private storage; a reviewer sees them only through a signed link that works for 5 minutes.
4. **Video call**: the guide picks one free 5-minute slot of a reviewer responsible for the city (a Jitsi link). It can be moved until 2 hours before; a reminder goes out one hour before.
5. **Decision** by an admin (all cities) or an agency (its own city): four manual ticks from the call + automatic checks → approve / ask for one new photo / reject with a reason. After the decision the photos are deleted; only the result, the card number and the expiry date stay. Every step is in a read-only **audit log**.
6. **Afterwards**: only verified guides have visible tours. A licence that expires hides the tours automatically (reminders 60 and 14 days before). A safety report from a tourist who was really there suspends the guide until a reviewer has looked.

From the booked call onward the guide can prepare a profile (with photo), draft tours, weekly working hours and payout details.

- **Calendar** (`/guide/calendar`, the guide's home): a month with tours and guests per day; for the chosen day a timed route for every tour (meeting point, each stop with arrival time and minutes there, walking distance to the next stop), the guests with their party, the earnings, a map, and "where to go next" between two tours – with a warning when the time is too short.
- **Working hours and days off**: private tours can only be booked inside them.
- **Payout details**: sole trader (PIB 9 digits, registration number 8, bank account 18) or a guides' association (plus contract), or "neither yet". Without them the guide can work but payouts are **held** and sent as soon as the details are complete. Numbers are encrypted in the database.
- **Reviews**: only by a tourist whose tour really started and was closed – once per booking.
- **Agency badges**: a guide asks an agency, the agency answers; it can take the badge back.
- **Notifications** (account menu): an in-app copy of every e-mail and SMS (verification, booking, payout…), because the demo sends nothing for real.
- **Print the day**: the calendar has a "Print this day" button. It opens a light, paper-friendly sheet with the route, the times and a guest list with boxes to write down who came. No e-mail addresses are printed.

Run on a server: `php artisan schedule:work` (or cron) for `verification:daily`, `verification:call-reminders` and the booking timers.

## Chat

- **Private chat**: exactly two people, one traveller and one guide. A traveller can open one from a tour page ("Ask the guide a question") or a guide's page; both can open it from a booking. A guide cannot write first to a traveller who has no booking with them.
- **Group chat**: one per date of a group tour. Nobody is added by hand: whoever has a booking on that date is in, together with the guide, and cancelling the booking closes the door. Other travellers see first names only.
- **Contact filter**: until the two have a booking together, phone numbers, e-mail addresses and links are removed from private messages, so the deal (and the payment protection) stays on the platform.
- The open page asks for new messages every 4 seconds; text is always inserted as text, never as HTML. Sending is limited to 30 messages a minute.
- Admins cannot open chats. Only on a dispute page do they see the private chat of the two people, as evidence (the terms page says so).

## Reviews

A traveller can review the guide after a tour that really started and was closed (once per booking; "Leave a review" appears on *My trips*). The guide sees all reviews under *My reviews* and can answer each one in public. The stars on every page are calculated from the review rows – also in the demo data, where a guide without reviews simply shows "New".

## Photos

Town and place photos come from Wikimedia Commons. `php tools/fetch-photos.php` reads the list in `database/seeders/data/serbia.php`, takes only pictures with a free licence (CC BY, CC BY-SA, CC0, public domain), crops them and saves them in `public/images`. Author, licence and a link to the original are kept in `resources/data/photo-credits.json` and shown on the **Photo credits** page (footer) – that is what these licences ask for. A tour shows the photo of its first stop; a place or tour without a photo falls back to its town.

## What is built / not built yet

| Built | Not yet |
|---|---|
| Sign-up/login with 4 roles; guide verification with reviewer panel and audit log | Agencies selling their own tours |
| Discover: map of Serbia, search, filters (region, town, activity…), pages; tours / guides / places | Custom offers (document 1b) and "guide approves each booking" (1c) |
| Swipe deck + rule-based recommender with explanations | Rescheduling instead of cancelling |
| Guide: calendar with day agenda, working hours, profile with photo, tours (stops on a map, minutes per stop), group dates, payout details | Video call / in-app photo when the guide cannot be found (goes to the admin instead) |
| Booking flow above: pay, cancel, "I've arrived" + guide starts the tour, check-out code, timers, disputes, admin decision | Real e-mail and SMS providers (notifications are kept in-app); live chat over WebSockets (the page asks every 4 s) |
| Evidence log on every booking; GPS points deleted 30 days after closing | Real Stripe Connect (the gateway interface is Stripe-shaped: authorize / capture / release / transfer) |
| "My data": consent switch, taste profile, export, delete account; verified reviews; agency badges; reports about guides | "Moments" photos and intro video, instant-booking switch, coupons, password reset, 2FA, real Ministry / APR checks |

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
database/seeders/                        demo data: Serbia only (4 regions, 37 towns, 126 places, about 160 tours, 150 bookings, 80 reviews)
tests/Feature/                           84 tests: booking flow, guide verification, chat, reviews, recommender, security rules
tools/pentest/                           the access-control matrix of the penetration test (docs/qa-pentest-report.md)
```

## Security and data protection

| Risk | What we do |
|---|---|
| Stolen passwords | Hashed with bcrypt; min. 10 characters with mixed case and a number; in production also checked against known breaches |
| Password guessing | 5 login attempts per minute per e-mail + IP (Laravel Fortify) |
| Becoming admin | Role is never taken from a form: registration only allows tourist/guide, and `role` is not mass-assignable |
| Double booking, forged host names, password spraying | Found by our own penetration test and fixed – see `docs/qa-pentest-report.md` (13 findings, all fixed; 6 open points that need server settings) |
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
- **Head count**: the guide counts who came and nobody confirms it – next: the tourist confirms the number.
- **One report can suspend a guide** (only for "unsafe" / "not a real guide", and only from a tourist who was there) – next: a second pair of eyes within an hour.
- **Scanning the QR** opens a link with the phone's own camera app; this needs the site on HTTPS and reachable from the phone. On one laptop, type the 6 digits.

## Look and feel

Dark "dusk" theme: one accent colour (amber `#F5B041`), the Archivo font (bundled, its narrow width is used for the big titles). The colour names (`night`, `panel`, `raised`, `line`, `paper`, `mist`, `sun`) are defined at the top of `resources/css/app.css` – use them instead of Tailwind's `stone`/`teal` colours.

Discover opens with a full-screen destination slider (`resources/js/hero.js`): the 8 cities with the most tours, with their photo as background.

**Photos** of towns live in `public/images/destinations/<town-slug>.jpg` and of places in `public/images/places/<place-slug>.jpg` (see *Photos* above). To use your own picture, save it under the same name.
