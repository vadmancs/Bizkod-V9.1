# LocaLoop – Project documentation (BizKod 9.1)

> **Task:** "Get to know the city through the eyes of a local" (BizKod 9.1, `docs/BizKod_9.1_zadatak HU.docx`).
> Build one digital solution that connects tourists with local guides, helps them find each other, agree and trust each other – a **working product** and a **business that makes sense**, defended with data.
>
> **Our answer:** LocaLoop, a web marketplace for **licensed local guides in Serbia**, launching in **Vojvodina** (Novi Sad, Subotica). Three ideas: **matching** (a swipe screen learns your taste), **trust** (verified guides, both sides prove they met) and **pay after the tour** (the card is only charged when the tour is done).

This document follows the structure the brief asks for. Each part links to the place in the repository where the details live.

| Brief asks for | Where to find it |
|---|---|
| 1. What problem, for whom, and why – with evidence | [§1](#1-the-problem-and-who-has-it) · `docs/research.md` |
| 2. How the solution works, what we built | [§2](#2-how-the-solution-works) · `README.md` |
| 3. Why us – what exists and how we differ | [§3](#3-why-would-people-choose-us) |
| 4. How it becomes a lasting business | [§4](#4-business-model) |
| 5. One success metric | [§5](#5-the-one-success-metric) |
| Technical quality, data handling, growth | [§6](#6-technical-design) · [§7](#7-security-and-data-protection) |
| What we simplified, what comes next | [§8](#8-simplified-on-purpose-and-next-steps) |
| Hand-in: deck, sources, source code | [§9](#9-what-we-hand-in) |

---

## 1. The problem and who has it

**Finding information is easy. Finding the *right* experience and a local you can *trust* is hard.**

- **Tourists** see hundreds of recommendations but cannot tell which one fits them, and cannot judge whether a stranger offering a tour is reliable. When something goes wrong, getting money back is slow.
- **Local guides** know their city very well but find it hard to reach guests, show their offer and build trust. On the big platforms they pay high commissions.

### Who we focus on (our choices)

| Choice | What we chose | Why |
|---|---|---|
| Market | **Serbia only**, launch in **Vojvodina** (Novi Sad, Subotica, Sremski Karlovci, Fruška Gora) | The team lives here and can sign up guides in person. Our research found **no Serbian or Balkan guide platform** (`research.md` §9). |
| Supply side | **Licensed tourist guides** (and guides working with local agencies) | Guiding in Serbia needs a state licence. Licensed guides avoid the "unlicensed free-tour guide" conflict other platforms have (`research.md` §7.4). |
| Demand side | Independent travellers who want a personal, local experience – weekend visitors from Hungary, Erasmus students, festival visitors (EXIT) | They plan on their phone and do not want to book through a classic agency. |
| Part of the problem | **Matching** and **trust** | Information already exists everywhere; choosing well and trusting the person is the gap. |

### Evidence (sources in `docs/research.md`)

- **Commissions are high and rising for guides.** Airbnb Experiences takes about **20%** from hosts; GetYourGuide reportedly raised some suppliers from 20% to **30%** in July 2025 (Arival) – operators complained.
- **Refunds are a weak point of the big resellers.** Viator has **678 BBB complaints in 3 years**; a common pattern is "the operator refused the refund, so the customer got nothing".
- **Reviews are doubted.** GuruWalk says 98%+ of its reviews are linked to a booking; users of other sites report fake or missing reviews.
- **Good guides are the scarce side.** In 2025 ToursByLocals and Withlocals accused Airbnb of poaching their guides (Skift).
- **Matching by people is expensive.** City Unscripted uses paid "Experience Planners" to match guests with hosts – we do it with software.

Every number in `research.md` has a link; claims were checked by three reviewers and two were rejected (listed there so nobody quotes them).

---

## 2. How the solution works

A working Laravel web application with demo data for all of Serbia (4 regions, 37 towns, 126 places with free-licence photos, about 160 tours, 150 bookings, 80 reviews). It runs on the presenting laptop; setup is in `README.md`.

### The full journey, from both sides

| Step | Tourist sees and does | Guide sees and does |
|---|---|---|
| **Join** | Signs up, picks interests (cold start for the recommender), can switch personalisation on or off | Registers with legal name, Serbian phone, licence declaration → verifies e-mail and phone → uploads ID and licence photos → books a 5-minute video call → is approved by an admin or a partner agency |
| **Offer** | – | Builds a profile, creates tours (stops on a map, minutes per stop, price per adult, limits for adults and children), sets working hours, days off and group dates |
| **Discover** | Map of Serbia, search, filters (region, town, activity, type, price, language…), and a **swipe deck** that re-ranks tours after every swipe and explains why ("Because you like Wine & History") | Only verified guides' tours are visible |
| **Ask** | "Ask the guide a question" opens a private chat | Answers in the chat. Phone numbers, e-mails and links are filtered out until there is a booking, so the deal stays protected |
| **Agree (book)** | Picks a date, enters adults / children / babies, sees the price (children 50%, babies free, **no fee on top**). The price is **only reserved** on the card | Booking appears in the **calendar** with the guests, the earnings and a timed route for the day |
| **Meet** | Presses **"I've arrived"** (time + one GPS point) | Presses "I've arrived", counts who came, presses **"Start the tour"**. Can start without missing guests 10 minutes after the start time |
| **During** | "There is a problem" (time + place) pauses the payout; safety reports go straight to an admin | Group chat with all guests of that date |
| **End** | Types the rotating 6-digit check-out code (or scans the QR) | Shows the code (changes every 30 s) or presses "End tour" |
| **Money** | Charged only now. No complaint in the window → done | Paid automatically, minus **10% for the people who came** |
| **After** | Leaves a review (only possible after a tour that really started) | Answers reviews in public, sees stars calculated from real reviews |

If something goes wrong (guide did not come, tourist did not come, a complaint), the **evidence log** of the booking decides clear cases automatically; others go to a **dispute** where the guide can offer a lower price or an admin decides.

### Other roles

- **Agency** (e.g. a Novi Sad tour agency): reviews guide applications for its own city and gives "agency badges" to guides it trusts.
- **Admin**: guide verification (applications, call calendar, monitoring, read-only audit log), disputes.

### Demo

`BOOKING_DEMO_MODE=true` shortens the timers so the whole flow (normal tour, guide does not come, dispute) can be shown in about five minutes. Demo accounts for every role are listed in `README.md` (password `password`).

---

## 3. Why would people choose us?

### What already exists

| Platform | Model | Weak point (see `research.md`) |
|---|---|---|
| Airbnb Experiences | ~20% from host | High commission; competes for guides aggressively |
| GetYourGuide, Viator | Resellers, 20–30% commission | Refunds depend on the operator; slow support; review doubts |
| GuruWalk | "Free" tours, guide pays per attendee | Tip pressure; licensed-guide associations protest |
| Withlocals, ToursByLocals | Local hosts, fee on the guest | Strict cancellation (no refund within 7 days / full refund only 15+ days before) |
| City Unscripted | Human matchmakers | Needs paid staff; private tours only |
| Serbia / Balkans | – | **No local platform found** |

### How we are different

**For tourists**
- **You pay nothing until the tour is done.** The card is only reserved; the platform never has to ask an operator for money back.
- **No fee on top** of the guide's price, and **fair cancellation**: free until 48 h before, half 24–48 h before.
- **Every guide is verified** (licence documents + video call) and **every review is from a tour that really happened** – both sides had to check in.
- **Matching that explains itself** – the swipe deck learns quickly and says why it suggests something. About 15% of cards are new topics, so nobody is stuck in a bubble.

**For guides**
- **10% commission**, half of Airbnb's typical 20%, a third of GetYourGuide's reported 30% – and only for the people who **really came**. If nobody comes, there is no fee.
- **Protection against no-shows:** the tourist pays for every place they booked.
- **Tools for the job:** a calendar with a timed day route, walking times between tours, a printable day sheet, group chat per date.
- **Trust through local agencies:** the agency badge gives a new guide credibility from day one.

---

## 4. Business model

### Value for each side

| Who | What they get |
|---|---|
| Tourists | Personal discovery, a checked local, payment only after the tour, no fee |
| Guides | Free listing, guests, a ready booking + payment flow, low commission, no-show protection |
| Partner agencies | A pool of verified guides, a badge programme that shows their brand, reviewing power for their city |
| Others who benefit | Local tourist organisations (TO Novi Sad, TO Subotica), hostels and hotels (referral commission), wineries, restaurants and craftsmen as tour stops, towns (anonymous demand data) |

### Revenue

1. **Commission – built:** 10% of the price of the people who came, taken from the guide's payout (`config/booking.php` → `platform_fee_rate`). Example: 3 adults + 1 child booked on a €50 tour = €175; 2 adults + 1 child come → tourist pays €175, our fee €12.50, guide gets €162.50.
2. **Later:** agency subscription (storefront, analytics), paid "featured" placement, faster payout as a paid option for guides (GetYourGuide charges for this).
3. **Referral partners:** hostels and hotels earn a share for guests they send – paid at the moment the guide is paid, so only for real tours.

### Getting the first users (the chicken-and-egg problem)

Research shows good guides are the scarce side, so we **start with supply**:

1. Sign up **30–50 guides** in Novi Sad and Subotica in person, with 1–2 partner agencies that verify them and give badges.
2. Bring tourists through hostels and hotels (referral commission), the EXIT festival period, Hungarian weekend visitors to Subotica and Palić, and Erasmus students.
3. Grow town by town across Serbia – the data model (regions → towns → places) already covers the whole country.

### First-year cost estimate

These are **our assumptions, not quotes** – each line says how we got the number, so the jury can follow the reasoning. Founders work unpaid in year one.

| Item | Estimate (EUR) | How we got it |
|---|---|---|
| Company registration, legal terms, privacy policy | 1,500 | Registration fees + a lawyer reviewing terms once |
| Hosting (VPS + database + backups), domain, e-mail/SMS provider | 1,200 | ~€100 per month for a small setup |
| Payment provider fees | paid from each transaction | Card fees are taken per payment, so they grow with revenue, not before it |
| Marketing on the ground (flyers in hostels, festival presence, social ads) | 4,000 | One festival season + small monthly ad budget |
| Photos and texts for the first 50 guides' listings | 1,500 | ~€30 per guide |
| Insurance and accounting | 1,800 | ~€150 per month |
| Travel to sign up guides in Vojvodina | 1,000 | Local trips over the year |
| **Total year one** | **≈ 12,000** | |

**How much do we need to sell to cover it?** With an assumed average booking of €60 (e.g. 2–3 people on a €25 tour), our fee is about €6 per booking. €12,000 / €6 ≈ **2,000 completed bookings in the first year** (about 170 per month, or ~4 per guide per month with 40 active guides).

**Funding:** founders' savings, local startup programmes and the **Innovation Fund of Serbia** (eligibility still to be checked), and later revenue.

**Risk we know about:** the fee is counted only on people who came, so no-shows lower our income, and 10% also has to cover card fees and dispute handling (`research.md` §8, lesson 6).

### Next phases

1. **Vojvodina** – prove the model with 30–50 guides.
2. **Belgrade, Niš and the rest of Serbia** – the region/town data is already in the app.
3. **Agency subscription and partner network** (hotels, wineries) – second revenue stream.
4. **Neighbouring countries** – add a country level again when needed.

---

## 5. The one success metric

**Completed bookings per month that were rated 4★ or higher.**

Why this one and not sign-ups or swipes:

- It only grows when **both sides** are on the platform (a guide offered, a tourist booked).
- It only counts if the **meeting really happened** – both sides checked in, the tour was closed. That is exactly when we earn money.
- It only counts if the **match was right and trust held** – a good rating.
- Sign-ups and swipes can grow while the business fails; this number cannot.

The app already records everything needed to count it: booking status, the evidence log and verified reviews.

---

## 6. Technical design

### Stack and why

| Choice | Why |
|---|---|
| **Laravel 12 (PHP 8.2)** | The team knows PHP. Authentication, migrations, policies, validation and tests are built in, which gives a clean structure the jury can read. |
| **MySQL / MariaDB** (XAMPP), SQLite for tests | Available on every team laptop; tests run in memory and fast. |
| **Blade + Tailwind 4 + plain JavaScript modules** | Server-rendered pages are simple and secure. No Alpine or inline scripts, so a strict Content-Security-Policy can forbid inline code. |
| **Leaflet + OpenStreetMap** | Free, no API key, no billing risk. |
| **Laravel Fortify** | Proven login, rate limiting, password rules – we did not write our own auth. |
| **Rule-based recommender** (no AI API) | Explainable ("Because you like…"), fast, free, works with no data, respects consent. |

### Structure

```
Browser (Blade pages + small JS modules: swipe, map, chat polling, live booking page)
   │
Laravel
   ├─ Controllers (thin) → FormRequests (validation) → Policies (who may do what)
   ├─ Services – all business rules live here
   │    ├─ Booking/Lifecycle      the booking state machine; every status change goes
   │    │                         through Lifecycle::move() on a locked database row
   │    ├─ Booking/BookingService book, cancel
   │    ├─ Booking/TripService    arrive, start, report a problem, end
   │    ├─ Booking/DisputeService complaints, offers, admin decisions
   │    ├─ Booking/Settlement     the only place where money moves (capture / release / payout)
   │    ├─ Payments/PaymentGateway  interface (authorize / capture / release / transfer)
   │    │                         → SimulatedPaymentGateway today, Stripe Connect later
   │    ├─ RecommendationService  taste profile + scoring (only writes data with consent)
   │    ├─ Verification/…         guide verification state machine + audit log
   │    ├─ Chat/ChatService       membership, contact filter, unread counts
   │    ├─ ReviewService          stars are always calculated from review rows
   │    ├─ DocumentVault          encrypted private storage for uploads
   │    └─ Outbox                 every e-mail / SMS (kept in-app in the demo)
   └─ Eloquent models + query scopes (filters, "published" = published AND guide verified)
MySQL
```

**Rules in one place:** every number of the booking flow is in `config/booking.php`, the verification rules in `config/verification.php`, the recommender weights in `config/recommendation.php`. Changing a rule never means hunting through controllers.

### The booking state machine

```
booked ─▶ in progress ─▶ finished ─▶ tourist charged, guide paid
  │            │             │
  │            └──────┬──────┘
  │                   ▼
  ├▶ did not start ─▶ dispute ─▶ guide paid | not charged | partly charged
  │        └▶ guide paid | not charged
  └▶ cancelled (money divided by the cancellation rule)
```

Timers (complaint windows, meeting window, auto-close) are handled by `Deadlines` and run by the Laravel scheduler.

### The recommender

1. **Events:** view +1, like +3, dislike −2, book +8, onboarding interest +4 – stored only if the user agreed.
2. **Taste profile:** per tag, `Σ weight × 0.5^(age_days / 30)` – old interests fade.
3. **Item score:** `0.55 taste + 0.20 quality (Bayesian rating, prior 4.3 from 5 reviews) + 0.15 popularity + 0.10 trust`.
4. **Exploration:** 15% of swipe cards show topics the user has not tried.
5. **Explanation:** each card says which tags made it rank high.
6. **No consent:** no tracking; ranking by quality and popularity only.

### Tests

**76 automated tests, 865 assertions, all passing** (`php artisan test`): booking flow and money split, guide verification, chat and reviews, recommender (cold start, a swipe changes the ranking, exploration, consent off), discovery, and a `SecurityTest` that proves strangers are refused on every write action.

### Can it grow with the business?

- Business logic is in services behind interfaces, so the payment provider, SMS/e-mail provider or a queue can be swapped in without touching the booking rules.
- Status changes run in transactions on locked rows – safe when many requests arrive at once.
- Indexed tables and query scopes for filters; the interaction log is already shaped for collaborative filtering later.
- Server-side pages + small JSON endpoints: a mobile app can reuse the endpoints later.

---

## 7. Security and data protection

Security was a first-class requirement. Every write action has validation, a policy check and a test showing a stranger is refused.

| Risk | What we do |
|---|---|
| Stolen passwords / guessing | bcrypt hashes; min. 10 characters, mixed case and a number; 5 login tries per minute |
| Becoming admin | `role` is never read from a form and is not mass-assignable |
| Touching other people's data | Policies on every tour, booking, dispute, chat and verification action; tested |
| XSS | All output escaped; JS uses `textContent`; strict CSP (no inline scripts, no CDNs, no `eval`) |
| CSRF | Token on every form and fetch call |
| SQL injection | Only Eloquent / parameter binding; filters validated first |
| Double payout, overselling | Locked rows in transactions; a payment can be settled only once |
| Faking "we met" | Only the tour's guide can start it; arrival within 150 m; check-out code signed with the app key, bound to one booking, rotating every 30 s, guessing rate-limited |
| Faked GPS | A GPS point alone never decides a conflict for the guide – a person decides |
| Uploaded ID documents | Encrypted, private disk, random names, shown to reviewers through 5-minute signed links, **deleted after the decision** |
| Payout data (PIB, bank account) | Encrypted in the database |
| Card data | None collected; payments simulated behind an interface |
| Location privacy | No tracking – one GPS point per button press; only the distance is shown; deleted 30 days after closing |
| GDPR | Tracking only after opt-in; users can see their taste profile, switch it off (erases it), download their data, delete their account |
| Contact details | Hidden in chat until there is a booking; e-mails never shown in chat |
| Server setup | Own database user (not root); `.env` and `.git` answer 404; security headers (X-Frame-Options, nosniff, Referrer-Policy, HSTS) |

---

## 8. Simplified on purpose, and next steps

We had 12 hours. These are conscious choices, each with its next step:

| Simplified | Next step |
|---|---|
| Payments are simulated (Stripe-shaped interface) | Stripe Connect; save the card and reserve a few days before the tour (reservations last ~7 days) |
| E-mails and SMS are kept in-app ("Notifications") | Real providers behind `Outbox` |
| Chat refreshes every 4 seconds | WebSockets |
| Timers also run when a booking page is open (so the demo works without a scheduler) | Scheduler only |
| Recommender scores everything in PHP | Precompute in a queue; "people who booked X also booked Y" |
| One time zone (Europe/Belgrade) | Store UTC, show local time |
| The guide counts who came; nobody confirms | Tourist confirms the head count |
| One report from a real guest can suspend a guide | Second reviewer within an hour |
| Licence is checked by documents + video call | Real Ministry / APR checks when available |
| English UI only | Serbian and Hungarian (Laravel localisation is ready) |
| Not built yet | Custom offers, rescheduling, password reset, 2FA, agencies selling their own tours |

---

## 9. What we hand in

| Item | Location |
|---|---|
| Presentation | (team deck) |
| Research sources | `docs/research.md` – every number with a link |
| Supporting documents | `docs/Foglalasi es fizetesi folyamat - teljes leiras.pdf` (booking and payment rules), `docs/guide-onboarding-spec.md` (guide verification), this file |
| Source code | This repository; setup and demo accounts in `README.md` |

### Run it

```bash
composer install
npm install && npm run build
cp .env.example .env && php artisan key:generate   # then set the DB password
php artisan migrate:fresh --seed
php artisan test                                   # 76 tests
```

Open http://localhost/Bizkod/ (XAMPP) or run `php artisan serve`. Set `APP_DEBUG=false` before presenting.
