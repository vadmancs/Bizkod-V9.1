# LocaLoop – Back-end documentation

How the server side of LocaLoop is built: the layers, the business services, the two state machines (booking and guide verification), the database, the scheduled jobs and the security rules. For the product and business story see `docs/DOCUMENTATION.md`. For setup and demo accounts see `README.md`.

**Stack:** Laravel 12 · PHP 8.2 · MySQL/MariaDB 10.4 (XAMPP) · SQLite in memory for tests · Laravel Fortify for login · 84 feature tests.

---

## Contents

1. [Request flow and layers](#1-request-flow-and-layers)
2. [Folder map](#2-folder-map)
3. [Roles and access](#3-roles-and-access)
4. [Routes](#4-routes)
5. [Services (business rules)](#5-services-business-rules)
6. [The booking state machine](#6-the-booking-state-machine)
7. [Money: pricing, payments, settlement](#7-money-pricing-payments-settlement)
8. [Guide verification](#8-guide-verification)
9. [Recommender](#9-recommender)
10. [Chat](#10-chat)
11. [Database](#11-database)
12. [Scheduled jobs](#12-scheduled-jobs)
13. [Configuration](#13-configuration)
14. [Security](#14-security)
15. [Tests](#15-tests)
16. [How to add a new feature (checklist)](#16-how-to-add-a-new-feature-checklist)
17. [Known limits and next steps](#17-known-limits-and-next-steps)

---

## 1. Request flow and layers

```
Browser
  │  HTML pages (Blade) + a few JSON endpoints (swipe cards, chat polling, booking status)
  ▼
Middleware   TrustedHost → web (session, CSRF) → SecurityHeaders → auth → role / guide.stage → throttle
  ▼
Controller   thin: read input, call validation, call policy, call ONE service method, return a view
  ▼
FormRequest / $request->validate()     every input is validated
Policy (Gate)                          "may THIS user do this to THIS record?"
  ▼
Service      all business rules (app/Services)
  ▼
Model        Eloquent models, relations, query scopes, casts (enums, encrypted fields)
  ▼
MySQL
```

Rules every layer follows:

- **Controllers stay thin.** No prices, no status changes, no business decisions in a controller or a view.
- **One way to change important data.** Booking status → only `Lifecycle::move()`. Money → only `Settlement`. Guide status → only `VerificationService`. Recommender data → only `RecommendationService::record()`. Stars → only `ReviewService::refresh()`.
- **A broken business rule is not a crash.** Services throw `App\Exceptions\BookingException("Sold out")`; `bootstrap/app.php` turns it into a form error (or JSON 422).

---

## 2. Folder map

```
app/
  Enums/            BookingStatus, VerificationStatus, UserRole, TourType,
                    ComplaintReason, InteractionAction (with labels and allowed transitions)
  Exceptions/       BookingException (business rule broken → message for the user)
  Http/
    Controllers/    public + tourist controllers
      Guide/        guide area: tours, slots, calendar, bookings, profile, payout, reviews, verification
      Review/       reviewers (admin + agency): applications, call calendar, monitoring, audit log
      Admin/        disputes
      Agency/       agency dashboard (badge requests)
      Concerns/     HandlesBookingActions (shared helpers for booking actions)
    Middleware/     TrustedHost, SecurityHeaders, EnsureRole, EnsureGuideStage
    Requests/       BookingRequest, TourRequest, DiscoverRequest
  Models/           27 Eloquent models
  Policies/         TourPolicy, BookingPolicy, ConversationPolicy, GuideVerificationPolicy
  Providers/        AppServiceProvider (payment gateway binding, rate limits, password rule)
  Services/         business rules – see §5
  Support/          Pricing, Party, Money, Geo (small pure helpers)
config/
  booking.php       every number of the booking and payment flow
  verification.php  every number of guide verification
  recommendation.php  recommender weights
  marketplace.php   currency, languages
database/
  migrations/       schema (never edit an old one – add a new file)
  seeders/          DemoSeeder + data/serbia.php (4 regions, 37 towns, 126 places)
routes/
  web.php           all HTTP routes (Fortify adds login/register/logout)
  console.php       artisan commands + schedule
tests/Feature/      84 tests
```

---

## 3. Roles and access

`users.role` is a `UserRole` enum: `tourist`, `guide`, `agency`, `admin`.

- The public registration form only allows `tourist` and `guide` (`UserRole::selfAssignable()`). `role` is **not** in `$fillable`, so it can never be set from a form.
- Agency and admin accounts are created by the seeder (or by an admin later).

Access is checked in three layers:

| Layer | What it checks | Where |
|---|---|---|
| `auth` middleware | Signed in | `routes/web.php` |
| `role:…` middleware (`EnsureRole`) | The account type may open this area | `routes/web.php` groups |
| `guide.stage` middleware (`EnsureGuideStage`) | A guide has reached at least "call booked"; before that every guide page leads to the verification steps. The status is read fresh from the database on every request. | Guide route group |
| Policies | This user and this record, e.g. "is this the tourist of this booking?" | `app/Policies` |

Policy abilities:

| Policy | Abilities |
|---|---|
| `TourPolicy` | `view` (drafts and tours of unverified guides only for their guide and admins), `create`, `update` (own tours only), `book` |
| `BookingPolicy` | `view` (tourist, the tour's guide, admins), `actAsTourist`, `actAsGuide`, `participate` (either of the two, not admins) |
| `ConversationPolicy` | `view` – only chat members (`ChatService::isMember`) |
| `GuideVerificationPolicy` | `review` – admins for every city, an agency only for guides of its own city |

---

## 4. Routes

102 routes (`php artisan route:list --except-vendor`). Grouped by who may use them:

| Group | Middleware | Main routes |
|---|---|---|
| Public | – | `/` discover (map, search, filters), `/tours/{tour}`, `/guides/{guide}`, `/places/{place}`, `/terms`, `/credits` |
| Any signed-in user | `auth` | `/home`, `/swipe` (+ `/swipe/cards` JSON), `/chats/*`, `/messages` (in-app e-mails/SMS), `/my-data` (consent, export, delete), `/bookings/{booking}/status` (JSON for the live page) |
| Tourist | `auth`, `role:tourist` | `/onboarding`, `/bookings`, `/tours/{tour}/checkout`, `POST /tours/{tour}/bookings`, booking actions: `cancel`, `arrive`, `check-out`, `problem`, `complaint`, `object`, `confirm`, `accept-offer`, `review`, `report` |
| Guide – verification | `auth`, `role:guide` | `/guide/verification` + `email`, `phone`, `phone/confirm`, `documents`, `call` |
| Guide – work area | `auth`, `role:guide`, `guide.stage` | `/guide/calendar` (+ hours, days off, print), `/guide/tours` (CRUD + slots), `/guide/bookings` (+ `arrive`, `start`, `code`, `qr.svg`, `end`, `offer`, `cancel`), `/guide/profile`, `/guide/payout`, `/guide/reviews` |
| Reviewer | `auth`, `role:admin,agency` | `/review/applications` (+ save, approve, ask, reject, suspend, reinstate, ministry, documents), `/review/calls`, `/review/monitoring`, `/review/audit` |
| Admin | `auth`, `role:admin` | `/admin/disputes` (+ decide) |
| Agency | `auth`, `role:agency` | `/agency` (badge requests, revoke badge) |

Login, logout and registration come from **Laravel Fortify** (views in `resources/views/auth`). Every `POST/PUT/DELETE` is CSRF-protected by the `web` group.

---

## 5. Services (business rules)

| Service | Responsibility | Main public methods |
|---|---|---|
| `Booking/Lifecycle` | The booking state machine and the evidence log | `locked()`, `expect()`, `move()`, `log()` |
| `Booking/BookingService` | Price quote, booking, cancellation | `quote()`, `book()`, `cancellationQuote()`, `cancelByTourist()`, `cancelByGuide()` |
| `Booking/TripService` | The day of the tour | `arrive()`, `startByGuide()`, `cantFindGuide()`, `objectToNoShow()`, `flagProblem()`, `withdrawProblem()`, `checkOut()`, `endByGuide()`, `closeAutomatically()`, `confirmOk()`, `demoStartNow()` |
| `Booking/DisputeService` | Complaints, the guide's offer, admin decision | `fileComplaint()`, `open()`, `offerRefund()`, `acceptOffer()`, `decide()` |
| `Booking/Settlement` | **The only place money moves** | `payOutGuide()`, `refundTourist()`, `split()`, `settle()` |
| `Booking/Deadlines` | Timers (complaint windows, no-show decisions, auto-close), GPS clean-up | `process()`, `purgeOldLocations()` |
| `Booking/CheckCode` | Rotating 6-digit check-out code + QR | `current()`, `isValid()`, `secondsLeft()`, `qrSvg()` |
| `Booking/BookingNotifier` | Sends a message to both sides for important events | `notify()` |
| `Payments/PaymentGateway` | Interface: `authorize`, `capture`, `release`, `transfer` | implemented by `SimulatedPaymentGateway` |
| `Verification/VerificationService` | Guide verification state machine + audit log | `start()`, `confirmEmail()`, `sendPhoneCode()`, `confirmPhone()`, `submitDocuments()`, `bookCall()`, `saveReview()`, `approve()`, `reject()`, `askForDocument()`, `suspend()`, `reinstate()`, `expireLicences()`, reminders |
| `Verification/CallSlots` | Free 5-minute video-call slots of the reviewers of a city | `hostsFor()`, `free()`, `hostAt()` |
| `RecommendationService` | Taste profile, ranking, swipe deck, explanations | `record()`, `setInterests()`, `forget()`, `tasteProfile()`, `rank()`, `swipeDeck()`, `similarTours()` |
| `Chat/ChatService` | Membership, sending, contact filter, unread counts | `startAsTourist()`, `forBooking()`, `groupFor()`, `isMember()`, `send()`, `hideContacts()`, `inbox()`, `unreadCount()` |
| `ReviewService` | Reviews, guide replies, star average | `add()`, `reply()`, `refresh()` |
| `Guide/DayPlan` | Calendar: timed route per tour, walking time between tours | `runs()`, `month()` |
| `Guide/PayoutService` | Payout details, sending held payouts | `save()`, `heldCents()` |
| `DocumentVault` | Encrypted private storage for uploads | `store()`, `read()`, `delete()` |
| `Outbox` | Every e-mail and SMS (kept in-app in the demo) | `email()`, `sms()` |

All services are resolved by Laravel's container (constructor injection), so they can be replaced in tests or swapped for real providers.

---

## 6. The booking state machine

Defined in `App\Enums\BookingStatus::canTransitionTo()` and enforced by `Lifecycle::move()`.

```
booked ─▶ in_progress ─▶ finished ─▶ paid_out
  │            │             │
  │            └──────┬──────┘
  │                   ▼
  ├▶ not_started ─▶ dispute ─▶ paid_out | refunded | partial
  │        └▶ paid_out | refunded
  └▶ cancelled
```

| Status | Meaning | Money |
|---|---|---|
| `booked` | Booked, price reserved on the card | authorized |
| `in_progress` | The guide started the tour | authorized |
| `finished` | Tour closed, complaint window running | authorized |
| `not_started` | Not started in the meeting window | authorized, waiting for the decision |
| `dispute` | Payout locked, a person may decide | authorized |
| `cancelled` | Cancelled (final) | split by the cancellation rule |
| `paid_out` | Tourist charged, guide paid (final) | captured + transferred |
| `refunded` | Tourist not charged (final) | released |
| `partial` | Tourist charged only a part (final) | partly captured |

### How a status change is written

```php
$this->lifecycle->locked($booking, function (Booking $b) use ($guide) {
    $this->lifecycle->expect($b, BookingStatus::Booked);       // still in the right state?
    $this->lifecycle->move($b, BookingStatus::InProgress, [...]); // allowed transition?
    $this->lifecycle->log($b, BookingEvent::STARTED, $guide);  // evidence log + notification
});
```

- `locked()` opens a **transaction** and re-reads the booking with **`SELECT … FOR UPDATE`**. Two requests at the same moment (e.g. a double click on "pay out") cannot both win.
- `move()` refuses any transition that is not in the enum.
- `log()` writes a row in `booking_events` (actor, type, optional GPS point and distance from the meeting point, details) and sends the important events to both sides via `Outbox`.

### The day of the tour (`TripService`)

1. **Arrive.** Guide and guests each press "I've arrived" (opens 15 min before the start). One GPS point is stored per press, only if shared; within **150 m** counts as "there".
2. **Start.** `startByGuide()` – only the tour's guide, only when every guest arrived. The guide enters how many adults and children came (this is what the fee is counted on). After **10 minutes** the guide may force-start without missing guests; their bookings become `not_started`.
3. **During.** `flagProblem()` (time + place) – a problem that is not withdrawn becomes a dispute when the tour ends.
4. **End.** `checkOut()` with the rotating code (complaint window **2 h**), or `endByGuide()` (**24 h**; **72 h** for a guide's first 3 tours). Nobody ends it → `closeAutomatically()` at the planned end.
5. **Pay.** When the window passes with no complaint, `Deadlines` calls `Settlement::payOutGuide()`.

### No-show decisions (`Deadlines::decideNoShow`)

| Evidence after the meeting window | Result |
|---|---|
| Guide cannot prove being there | Tourist not charged |
| Both were there, tour not started | Tourist not charged |
| Only the guide was there | Tourist charged, guide paid – unless the tourist objects (2 h) → dispute |

A GPS point alone never decides a conflict **in the guide's favour**; such cases go to a person.

### Check-out code (`CheckCode`)

6 digits derived with an HMAC of the app key, the booking id and the current 30-second step. It is bound to one booking, shown only to the guide, accepts the current and the previous step, and the route is rate-limited to 10 tries per minute. The QR is a link that only **pre-fills** the code – the tourist still presses a button (no CSRF via GET).

### Disputes (`DisputeService`)

1. Clear cases are decided automatically ("I did not enjoy it" is not a refund reason).
2. The guide can offer a partial refund within **24 h**; the tourist can accept.
3. Otherwise an admin decides within **72 h** (always for amounts over €200): pay the guide / charge only a part / do not charge. The admin sees the evidence log and the private chat of the two people.

---

## 7. Money: pricing, payments, settlement

All amounts are **integers in cents** (no floating-point money). Formatting is done by `App\Support\Money`.

### Pricing (`App\Support\Pricing`, `App\Support\Party`)

- Tour price is **per adult**. Children (3–12) pay **50%**, babies (0–2) are free and take no place.
- `Party` holds adults / children / babies; `seats()` = adults + children (counts against the limits).
- `Pricing::price()` = adults × price + children × child price.
- `Pricing::fee()` = 10% of the price of **the people who came** (counted by the guide at the start).
- The tourist pays **no fee** and pays for everybody booked (the places were kept).

### Payment lifecycle

```
book ──▶ authorize (reserve on card)          payments.status = held
            │
end of booking ──▶ Settlement::settle()
            ├─ capture  (what the tourist is charged)
            ├─ release  (what is not charged)
            └─ transfer (guide's share)       payments.status = settled
```

- `PaymentGateway` is an interface shaped like Stripe Connect. `AppServiceProvider` binds `SimulatedPaymentGateway`; **one line** swaps it for a real provider.
- `settle()` locks the payment row, refuses to run twice (`isSettled()`), and checks that the amounts add up (no negative amounts, guide share ≤ captured).
- **Held payouts:** if the guide has no payout details yet (PIB + bank account, or an association contract), the guide's share is kept (`payout_held = true`) and sent by `PayoutService` as soon as the details are saved.
- `bookings.platform_fee_cents` is set to what the platform **really** earned (captured − guide share).

### Cancellation (`BookingService`)

| Who / when | Tourist charged | Guide gets |
|---|---|---|
| Tourist, more than 48 h before | nothing | nothing |
| Tourist, 24–48 h before | 50% | the charged part |
| Tourist, less than 24 h | 100% | the charged part |
| Guide, any time | nothing | nothing – and it counts against the guide (3 in 90 days → no new bookings) |

---

## 8. Guide verification

Built from `docs/guide-onboarding-spec.md`; numbers in `config/verification.php`. The status (`VerificationStatus` enum) changes only in `VerificationService`, and every change writes a row in `verification_audits` (read-only audit log).

```
registered → contact_verified → documents_uploaded → call_booked → verified
                                       ▲                  │
                                       └ needs_resubmission┤
                                                           └▶ rejected
verified → suspended (after a report) | licence_expired (expiry date passed)
```

| Step | Back-end details |
|---|---|
| Register | Legal name, username, Serbian phone (`+381…`), licence declaration, optional Ministry consent. Every accepted text is stored in `consents` with **version, time and IP**. |
| E-mail | Signed URL, valid 24 h |
| Phone | 6-digit code, stored **hashed**, valid 10 min, resend after 60 s |
| Documents | 4 photos (JPG/PNG/HEIC, max 10 MB) + licence number, expiry date, city, languages → `DocumentVault` (encrypted, private disk) |
| Call | `CallSlots` finds a free 5-minute slot of a reviewer for that city; `unique(host_id, starts_at)` makes double booking impossible. Can be moved until 2 h before; reminder 1 h before. |
| Decision | Admin (all cities) or agency (own city). Approve / ask for one new photo / reject with reason. The decision re-reads the row **with a lock**. Afterwards the **ID photos are deleted**; only the result, licence number and expiry date stay. |
| Afterwards | `verification:daily` expires licences (tours hidden) and sends reminders 60 and 14 days before. A safety report from a tourist who was really on the tour suspends the guide until a reviewer looks. |

A tour is visible only when `Tour::isLive()` – published **and** guide verified. Lists use the `published()` scope.

---

## 9. Recommender

`RecommendationService`, weights in `config/recommendation.php`. Rule-based and explainable – no external AI service.

1. **Record** (`record()`): view +1, like +3, dislike −2, book +8, onboarding interest +4 → `interactions` and `user_tag_scores`. **Writes nothing if the user has not given consent.**
2. **Taste profile:** per tag `Σ weight × 0.5^(age_days / 30)`.
3. **Score:** `0.55 · taste + 0.20 · quality + 0.15 · popularity + 0.10 · trust`.
   Quality is a Bayesian rating: a new guide starts as if they had 5 reviews of 4.3.
4. **Exploration:** 15% of swipe cards come from tags the user has not tried.
5. **Explanation:** each card names the tags that made it rank ("Because you like Wine & History").
6. **No consent:** ranking by quality and popularity only. `forget()` erases the profile when consent is switched off.

---

## 10. Chat

`ChatService` and `ConversationPolicy`.

- **Private chat:** one per tourist–guide pair (`unique(guide_id, tourist_id)`). A guide cannot write first to a tourist without a booking.
- **Group chat:** one per group-tour date (`unique(tour_slot_id)`). There is **no member table**: membership = "has an active booking on that date" (plus the guide). Cancelling the booking closes access automatically.
- **Contact filter:** until the two people have a booking together, `hideContacts()` removes phone numbers, e-mail addresses and links (`messages.contact_hidden` marks it).
- Unread counts via `conversation_reads.last_read_message_id`. Polling every 4 s; rate limit 30 messages a minute. Messages are always output as text. Admins cannot open chats – only on a dispute page.

---

## 11. Database

27 models, 8 migration files. Main tables (current state after all migrations):

### Catalogue

| Table | Key columns |
|---|---|
| `regions` → `cities` → `points_of_interest` | name, lat/lng; Serbia only, no country level |
| `tags`, `taggables` | polymorphic tags on tours, places, guides – used for filters **and** recommendations |

### People

| Table | Key columns |
|---|---|
| `users` | name, email, password (bcrypt), `role`, username, phone, phone_verified_at, consent flag |
| `guide_profiles` | headline, languages (json), city, `rating_avg` / `rating_count` (only via `ReviewService`), photo |
| `agencies` | name, city, verified_at |
| `badges`, `badge_applications` | agency badge for a guide; `unique(guide_id, agency_id)` |
| `consents` | type, text version, accepted_at, IP |

### Tours and bookings

| Table | Key columns |
|---|---|
| `tours` | guide, city, title, type (private/group), duration, `price_cents` (per adult), `max_adults`, `max_children`, languages, status (draft/published) |
| `tour_stops` | tour ↔ place, position, minutes at the stop |
| `tour_slots` | group-tour dates: starts_at, capacity, booked |
| `guide_availabilities`, `guide_days_off` | working hours per weekday; days off |
| `bookings` | tourist, tour, slot, starts_at/ends_at, adults/children/babies, `unit_price_cents`, `price_cents`, `platform_fee_cents`, attended adults/children, `status`, meeting point |
| `booking_events` | evidence log: actor, type, optional lat/lng + distance, details json |
| `payments` | one per booking: `amount_cents`, captured / released / transferred cents, status (held/settled), gateway reference (unique), `payout_held` |
| `disputes` | one per booking: reason, offer %, resolution, refund %, decided_by, note |
| `reviews` | one per booking: rating, comment, guide reply |
| `guide_reports` | report about a guide from a tourist of a real booking |

### Verification, chat, other

| Table | Purpose |
|---|---|
| `guide_verifications` | status, licence number + expiry, city, documents (encrypted file references), hashed phone code, checklist |
| `verification_audits` | read-only log of every verification step |
| `verification_calls`, `call_availabilities`, `call_blocked_days` | video-call booking |
| `payout_details` | PIB, registration number, bank account – **encrypted columns** |
| `conversations`, `messages`, `conversation_reads` | chat |
| `interactions`, `user_tag_scores` | recommender event log and cached taste profile |
| `outbox_messages` | in-app copy of every e-mail/SMS |

**Data integrity is enforced by the database too:** foreign keys with cascade rules, and unique keys that make impossible states impossible (one payment / dispute / review per booking, one call slot per reviewer and time, one private chat per pair, one group chat per date).

**Migrations:** never edit an existing migration. Add a new file, then everybody runs `php artisan migrate:fresh --seed`.

---

## 12. Scheduled jobs

Defined in `routes/console.php`. On a server, cron runs `php artisan schedule:run` every minute; locally `php artisan schedule:work`.

| Command | When | What |
|---|---|---|
| `bookings:process-deadlines` | every minute | Pay out, release or close bookings whose deadline passed; decide no-shows |
| `bookings:purge-locations` | daily | Delete GPS points of bookings closed more than 30 days ago |
| `verification:daily` | 06:00 | Expire licences (hide tours), send licence reminders |
| `verification:call-reminders` | every 5 min | Remind guides one hour before their call |

Every step re-checks the status on a locked row, so running a job twice is safe. For the demo, an open booking page also triggers `Deadlines::process()` for its own booking, so timers fire without the scheduler.

---

## 13. Configuration

| File | Contents |
|---|---|
| `config/booking.php` | child discount, platform fee (0.10), meeting window, arrival radius (150 m), force-start delay, code rotation (30 s), complaint windows, cancellation hours (48/24), guide cancellation limit (3 in 90 days), dispute deadlines, GPS retention (30 days) |
| `config/verification.php` | text versions, phone pattern, code validity, upload size, signed-link lifetime (5 min), call length and rescheduling rules, licence reminder days |
| `config/recommendation.php` | interaction weights, half-life, score parts, exploration share, rating prior |
| `config/marketplace.php` | currency (EUR), languages |

Important `.env` values:

| Key | Meaning |
|---|---|
| `BOOKING_DEMO_MODE` | `true` shortens the timers (30–90 s), adds "Move the start time to now" and simulated GPS. **Must be `false` in production.** |
| `APP_DEBUG` | `false` before presenting – error pages never show internals |
| `APP_URL`, `TRUSTED_HOSTS` | Allowed host names (see `TrustedHost`) |
| `DB_*` | Own MySQL user `localoop`, never `root` |

---

## 14. Security

| Area | Implementation |
|---|---|
| Passwords | bcrypt; min. 10 characters, mixed case, a number; in production also checked against known breaches (`AppServiceProvider`) |
| Login | Fortify: 5 attempts per minute per e-mail + IP; session ID renewed at login |
| Mass assignment | `role`, `guide_id`, `tourist_id` and prices are never taken from input; `role` not in `$fillable`; prices calculated by `Pricing` |
| Authorisation | Role middleware + policies on every record action; strangers get 403 (tested) |
| Validation | FormRequests (`BookingRequest`, `TourRequest`, `DiscoverRequest`) or `$request->validate()` on every write |
| SQL injection | Eloquent / parameter binding only |
| XSS | Blade escapes everything; JS uses `textContent`; strict **Content-Security-Policy** (no inline scripts, no CDNs, no `eval`) |
| CSRF | Token on every form and fetch call |
| Host header attacks | `TrustedHost` middleware – links in notifications cannot point to a foreign site |
| Headers | `X-Frame-Options: DENY`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, HSTS on HTTPS, `X-Powered-By` removed |
| Race conditions | Transactions + row locks for bookings, payments and verification decisions; payments settle once |
| Rate limits | swipe 120/min, discover 90/min, chat 30/min, verification 12/min, bookings 10/min, codes 10/min, sensitive 6/min (export, delete, reviews, reports, payout) |
| Uploads | `DocumentVault`: private disk, encrypted with the app key, random names, served only by a controller after a policy check, via 5-minute signed links; deleted after the verification decision |
| Sensitive columns | PIB, registration number, bank account – Eloquent `encrypted` cast; phone code stored as a hash and hidden |
| Privacy (GDPR) | Tracking only with consent; export and delete account (`PrivacyController`); GPS points only on button press and deleted after 30 days; e-mails visible only to the two people of a paid booking, never in chat |
| Server | Root `.htaccess` sends everything into `/public` (`/.env`, `/.git` → 404); own DB user |

---

## 15. Tests

```bash
php artisan test        # 84 tests, in-memory SQLite
DB_CONNECTION=mysql DB_DATABASE=localoop_test php artisan test   # same on MySQL
```

| File | Tests | Covers |
|---|---|---|
| `BookingFlowTest` | 24 | pricing, booking limits, cancellation rules, arrival + start, check-out code, timers, no-show decisions, disputes, settlement amounts, held payouts |
| `SecurityTest` | 26 | strangers refused on tours, bookings and disputes; no self-registration as admin/agency; `role` not mass-assignable; escaped output + security headers; separate rate limits (codes, search, sign-ups, password guessing); foreign host names refused; contact details only on a paid booking; data export and account deletion; no debug or technical error pages; demo shortcuts off outside demo mode |
| `GuideVerificationTest` | 13 | every verification step, reviewer city limits, audit log, document deletion, licence expiry |
| `RecommendationTest` | 9 | cold start, a swipe changes the ranking, exploration share, consent off |
| `ChatAndReviewTest` | 8 | chat membership, contact filter, group chat access, reviews only after a real tour |
| `GuideAndDiscoverTest` | 4 | tour visibility (`isLive`), discover filters |

---

## 16. How to add a new feature (checklist)

For every new **write action**:

1. **Route** in the right middleware group (`auth`, `role:…`, `guide.stage`), with a `throttle:` limiter if it can be abused.
2. **Validation:** a FormRequest or `$request->validate()`.
3. **Policy check:** `Gate::authorize()` / `$this->authorize()` on the record.
4. **Service method** holds the rule. The controller only calls it.
5. Never read `role`, `guide_id`, `tourist_id` or prices from the request.
6. Booking status → `Lifecycle::locked()` + `move()`. Money → `Settlement`. Guide status → `VerificationService`.
7. New numbers go into a `config/*.php` file, not into code.
8. Schema change → a **new** migration file.
9. Add a test in `tests/Feature/SecurityTest.php` showing a stranger is refused, plus a test for the rule itself.
10. Run `php artisan test` (and `npm run build` if views or JS changed).

---

## 17. Known limits and next steps

| Now | Next |
|---|---|
| `SimulatedPaymentGateway` | Stripe Connect behind the same interface; save the card and authorize a few days before the tour (reservations expire after ~7 days) |
| `Outbox` keeps e-mails/SMS in the app | Real mail and SMS providers behind `Outbox` |
| Chat polls every 4 s | WebSockets (Laravel Reverb) |
| Timers also run from an open booking page | Scheduler only |
| Recommender scores in PHP per request | Precompute in a queue; item-to-item collaborative filtering from `interactions` |
| One time zone (`Europe/Belgrade`) | Store UTC, show local time |
| Guide's head count not confirmed | Tourist confirms the number |
| Notifications sent synchronously | Queued jobs (`jobs` table already exists) |
| Server-rendered pages + a few JSON endpoints | A versioned JSON API for a mobile app |
