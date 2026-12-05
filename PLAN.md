# BizKod 9.1 – Project Plan (local guides marketplace)

> Working name: TBD (ideas: **LocaLoop**, **Swipe&Stroll**, **Kroz grad** / "through the city")
> Stack: Laravel 12 + MySQL (XAMPP; the first demo runs on SQLite), Blade + Tailwind + vanilla JS, Leaflet/OpenStreetMap, PWA
> **Status:** the hour-0 demo is built – see `README.md` for what works. Changes from this plan: login uses Laravel Fortify instead of Breeze, and plain JavaScript instead of Alpine.js so the security policy can forbid inline scripts.
> Team: 3 developers · 12 hours · 1× Claude Max + 2× Claude Pro
> Launch market: Vojvodina (Novi Sad, Subotica, Palić, Fruška Gora, Sremski Karlovci) · the app itself shows the whole world

---

## 1. What the jury requires (from the brief) → how we answer it

| Requirement | Our answer |
|---|---|
| A product that **actually works** (not Figma) and runs on the presenting laptop | Laravel app with seed data, a single `README` setup, demo accounts for all 4 roles |
| Show the **full journey from both sides**, up to the tourist–guide agreement | Demo script: tourist swipes → finds a tour → picks a date and time → guide accepts → pays (simulated) → both see a confirmed booking |
| **Technical quality**, responsible data handling, scalability | Service layer, policies, form requests, tests for the algorithm, GDPR features, indexed queries, documented "next steps" |
| Decisions backed by **sourced data** | `docs/research.md` with every number and its link (no number without a source) |
| **Business model** plus a **first-year cost estimate** | `docs/business.md`: revenue streams, assumptions, cost table, launch plan |
| **One** main success metric | Recommended: **completed bookings rated 4★ or higher per month** (see §8) |
| Hand in the deck, research sources and source code | Deck, `docs/`, and the git repo |

**Focus statement (our "why"):** finding information is easy; finding the *right* experience and a *trustworthy* local is hard. So we focus on **matching** (swipe-based taste learning) and **trust** (agency badges, reviews only after a verified booking, payment held by the platform).

---

## 2. User roles

| Role | Can do |
|---|---|
| **Tourist** | Browse the world map and lists, search, filter, swipe, view POIs, tours and guide profiles, request a private tour, book a date and time, pay, message the guide (after booking or request), review |
| **Guide** | Profile page, create tours (private or group) with stops and POIs, set availability, accept or decline bookings, respond to private requests with an offer, apply for an agency badge, see earnings |
| **Agency** (full seller) | Agency storefront, publish its own tours (assigned to its guides), review guide badge applications and grant or revoke badges, see its guides and bookings |
| **Admin** | Verify agencies, moderate tours, POIs and reviews, manage users, platform stats dashboard |

---

## 3. Scope: MoSCoW for 12 hours

**MUST (the demo path; done by hour 8)**
- Login and registration with 4 roles (Breeze); role middleware and policies
- Guide: create and edit a tour (private or group), stops linked to POIs, price, duration, languages, max group size, availability
- Tourist: **world map + list** (default: the whole world), search (tours / guides / places), **filters**: country (multi), city (multi), category/activity, type (private/group), date, time of day, duration, price range, language, rating, "verified only"
- Tour, guide profile and POI detail pages
- **Swipe deck** (POIs and tours) whose ranking updates after every swipe
- **Booking**: choose date and time (group tour: from fixed slots; private tour: from the guide's weekly availability) → guide accepts → **simulated payment** → confirmed for both sides
- Seed data: Vojvodina in detail, plus 5–6 world cities lightly so the "whole world" view isn't empty

**SHOULD (hours 6–9)**
- Private tour **request → offer → accept** with a message thread (the "coordinate with the guide" part)
- Reviews (only for completed bookings)
- Agency: badge applications, granting badges, agency tours
- Admin dashboard (approve agencies, moderation, KPI numbers)
- "For you" home feed with "Because you liked X" explanations

**COULD (if time allows)**
- PWA install plus offline app shell
- Wishlist, notifications, guide earnings chart
- Contact details masked in messages before booking (anti-bypass, a business argument)

**WON'T (roadmap slide)**
- Native mobile apps (the API-first structure makes this easy later)
- Real payments (Stripe Connect with escrow), payout handling
- Collaborative filtering / ML recommender (the event log is already collected for it)
- More languages (only English is in scope now; Laravel's localisation is ready for it)
- Calendar sync, video calls with guides

---

## 4. Architecture

```
Browser / PWA (Blade + Alpine.js + Tailwind, Leaflet map, swipe component)
        │  HTML pages + small JSON endpoints (/api/swipe/next, /api/interactions, /api/search)
Laravel 12
  ├─ Controllers (thin)  → FormRequests (validation) → Policies (authorisation per role)
  ├─ Services: RecommendationService, BookingService (state machine), PaymentService (simulated, behind an interface)
  ├─ Events / Queue: InteractionRecorded → update the taste profile (sync now, queued later)
  └─ Eloquent models + query scopes (filters)
MySQL / MariaDB (XAMPP)
```

Why we defend these choices:
- **Laravel**: the team knows PHP; authentication, migrations, policies and tests are built in, giving a clean structure the jury can read.
- **PaymentService interface**: `SimulatedPaymentGateway` today, a `StripeGateway` tomorrow with no change to the booking logic.
- **API-shaped JSON endpoints** for the interactive parts: a future native app can reuse them.
- **Leaflet + OpenStreetMap**: free, no API key, no billing risk.

Environment check (hour 0): PHP 8.2.12 is installed, so use **Laravel 12** (`composer create-project laravel/laravel:^12.0`; Laravel 13 needs PHP 8.3). MariaDB is 10.4.32, which is older than Laravel's officially supported version. Run `migrate` first thing; if anything breaks, switch to SQLite (which also makes it easier for the jury to run).

---

## 5. Data model (first migration set)

```
users(id, name, email, password, role[tourist|guide|agency|admin], avatar, bio,
      personalization_consent bool, created_at…)
guide_profiles(user_id, headline, languages json, years_experience, city_id,
      rating_avg, rating_count, response_rate)
agencies(id, user_id, name, description, logo, license_no, verified_at)
agency_guide(agency_id, guide_id, status)                 -- guides working for an agency
countries(id, name, code) · cities(id, country_id, name, lat, lng)
tags(id, name, slug, group[activity|theme|style])         -- food, wine, history, art-nouveau, nightlife, nature, …
points_of_interest(id, city_id, name, description, lat, lng, image)
poi_tag · tour_tag · guide_tag                            -- tags drive both filters AND recommendations
tours(id, owner_id, guide_id, agency_id null, city_id, title, description,
      type[private|group], duration_min, price, price_type[per_person|per_group],
      max_group_size, languages json, meeting_lat, meeting_lng, status[draft|published])
tour_stops(tour_id, poi_id, position, minutes)
tour_slots(id, tour_id, starts_at, capacity, booked)      -- group tours
guide_availabilities(guide_id, weekday, start_time, end_time)  -- private tours
tour_requests(id, tourist_id, guide_id, city_id, date, time, people, budget, message, status)
offers(id, tour_request_id, price, description, status)
conversations · messages
bookings(id, tourist_id, tour_id, tour_slot_id null, starts_at, people,
         total, platform_fee, status[pending|accepted|paid|completed|cancelled|declined])
payments(id, booking_id, amount, fee, status[held|released|refunded], gateway, reference)
reviews(id, booking_id, rating, comment)                  -- only for completed bookings
badge_applications(id, guide_id, agency_id, message, status, reviewed_by, reviewed_at)
badges(id, guide_id, agency_id, granted_at, expires_at)
interactions(id, user_id, item_type, item_id, action, weight, created_at)  -- index (user_id, created_at)
user_tag_scores(user_id, tag_id, score, updated_at)       -- cached taste profile
favorites(user_id, item_type, item_id)
```

Booking state machine (in `BookingService`, unit-tested):
`pending → accepted (guide) → paid (tourist, money held) → completed (after tour date, money released to guide minus fee)`; plus `declined` and `cancelled` (refund).

---

## 6. Recommendation algorithm (rule- and score-based, explainable)

**1. Event log.** Every meaningful action is stored in `interactions`:

| Action | Weight |
|---|---|
| view detail | +1 |
| view longer than 20 s | +2 |
| swipe right / like | +3 |
| save to wishlist | +4 |
| request or book | +8 |
| swipe left | −2 |
| search for a tag or city | +1 to that tag |

**2. Taste profile.** `score(user, tag) = Σ weight × decay`, where `decay = 0.5^(age_days / 30)`. It is updated on every interaction, so swiping gives instant feedback.

**3. Cold start.** Onboarding asks the user to pick 3–5 interests, a pace (relaxed or packed), budget and group type. These become starting tag scores.

**4. Item score.**
```
score(item) = 0.50 · taste_match      (sum of the user's normalised tag scores over the item's tags)
            + 0.20 · quality          (Bayesian average rating: (C·m + Σratings) / (C + n))
            + 0.10 · popularity       (log(1 + bookings in the last 90 days), normalised)
            + 0.10 · trust            (verified badge, response rate)
            + 0.10 · context          (matches the selected city or dates, availability)
            − seen_penalty            (already swiped or booked)
```

**5. Exploration.** About 15% of the swipe deck is items with tags the user hasn't tried yet (epsilon-greedy), so they don't end up in a filter bubble. The jury will like this point.

**6. Explanations.** Each card shows "Because you liked *Wine* and *Art Nouveau*". This is cheap to build and makes the algorithm easy to see in the demo.

**7. Similar items.** Jaccard similarity on tags for "You might also like".

**8. Privacy.** If personalisation consent is off, we log no interactions and show only popularity-based results.

**9. Scale story (roadmap).** Move profile recalculation to a queue; once there are enough events, add item-to-item collaborative filtering ("people who booked X also booked Y"). The event schema already supports it.

`RecommendationService` gets PHPUnit tests: cold start, a swipe changing the ranking, exploration share, and consent off.

---

## 7. Data protection and trust (part of the technical score)
- Passwords hashed, CSRF, rate limiting on login and messaging, policies on every write
- Personalisation consent toggle; "download my data" (JSON) and "delete my account" (GDPR Art. 15/17)
- Guide and tourist contact details hidden until a booking is accepted (protects users and stops people bypassing the platform)
- Reviews only from verified, completed bookings; agency badge = vetted guide
- No card data stored (simulated now; Stripe-hosted checkout later)

---

## 8. Business model (draft; numbers to be verified in `docs/research.md`)

**Value for each side**
- Tourists: personalised discovery, a trusted local, safe payment, no planning overload
- Guides and hosts: free listing, a ready booking and payment flow, visibility, credibility through badges
- Agencies: a sales channel plus a pool of vetted guides; the badge program becomes their brand
- Others who benefit: local tourist organisations (TOS Novi Sad, TO Subotica), hostels and hotels (referral commission), wineries, restaurants and crafts as partner POIs, municipalities (anonymised demand data)

**Revenue streams**
1. Commission from the guide: **10% of the price of the people who really came on the tour** (built; see `config/booking.php`). Airbnb Experiences takes about 20% from hosts and GuruWalk PRO also charges per attending person – sources in `docs/research.md`
2. No fee for the tourist. The card is charged only when the tour is done
3. Agency subscription (storefront, badge program, analytics)
4. Paid "featured" placement (later)

**Launch (chicken-and-egg)**: start on the **supply** side. Personally sign up 30–50 hosts in Novi Sad and Subotica (students, winemakers, artisans, retired teachers, and licensed guides through 1–2 partner agencies). Then reach tourists through hostels, the EXIT festival period, Hungarian weekend visitors to Subotica and Palić, and Erasmus students.

**First-year cost table** (fill in with sourced or explained assumptions): company registration and legal, hosting/VPS and domain, payment fees (later), on-the-ground marketing, photography for the first listings, insurance, team (founders unpaid or part-time?). Funding: founders, local startup programs, and the Innovation Fund of Serbia (verify the eligibility rules).

**Check this:** Serbian tourism law regulates licensed tourist guides. Find out what "local hosts" may legally offer. If there's a gap, it is a strong argument for the agency badge role.

**One success metric (recommended): completed bookings rated 4★ or higher per month.** It only grows when both sides join, the match was right, and trust held. Swipes or sign-ups (vanity numbers) don't show any of that.

---

## 9. Team split and timeline

| | Dev A — Backend and algorithm (**Claude Max**) | Dev B — Tourist experience (Pro) | Dev C — Guide, agency and admin side (Pro) |
|---|---|---|---|
| **0:00–1:00** | Laravel 12 + Breeze, git repo, DB check, migrations for §5 | Tailwind layout, nav, design tokens, mobile-first wireframe of 5 key screens | **Research sprint**: competitors, reviews, Vojvodina tourism statistics → `docs/research.md` |
| **1:00–3:00** | Models, relationships, **seeders** (Vojvodina POIs and tours, 10 guides, 2 agencies, world cities) | Discover page: Leaflet world map + list + filter panel (UI) | Guide dashboard: tour CRUD, stops and POIs, availability |
| **3:00–6:00** | Filter and search query scopes, `interactions` endpoint, **RecommendationService + tests** | **Swipe deck** (Alpine + pointer events) wired to the API; tour, guide and POI pages | `BookingService` state machine, guide accept/decline, **simulated payment** (held → released) |
| **6:00–8:00** | Badge applications, agency storefront and agency tours, admin dashboard | Tourist booking flow: date and time picker from slots and availability; My Trips; reviews | Private request → offer → accept; message thread |
| **8:00–9:30** | **Integration**: run the full demo path on all 4 accounts, fix bugs; GDPR export/delete, consent | "For you" feed with explanations, PWA manifest, mobile polish | `docs/business.md`: revenue model, first-year cost table |
| **9:30–10:30** | README (setup in under 5 commands), demo accounts, code cleanup | Screenshots and short screen recording as a backup | Pitch deck (5 jury questions) |
| **10:30 — CODE FREEZE** | | | |
| **10:30–12:00** | Everyone: rehearse the demo twice, test what the jury might ask to see, hand in deck, docs and repo | | |

**Claude usage tips (shared limits)**
- Max account → Dev A (schema, algorithm, integration need the most context). Pro accounts → views, CRUD, docs.
- Use a smaller or faster model and lower thinking effort for Blade views, seeders and boilerplate. Save the strongest model for schema design, the algorithm and debugging.
- Keep this `PLAN.md` and a `CLAUDE.md` in the repo so every account's session starts with the same context.
- Agree on the migrations in hour 1 and **don't change them without telling the others**. That's the biggest merge risk.

---

## 10. Demo script (about 4 minutes)
1. Tourist (new account) → onboarding interests → world map → filter Serbia → Novi Sad
2. Swipe 6 cards → the "For you" feed changes, with the explanation "Because you liked Wine…"
3. Open a guide with a badge from an agency → tour page → choose a date and time → request booking
4. Switch to the guide → accept → back to the tourist → pay (simulated) → confirmed; contact details now visible
5. Quickly: private tour request → guide offer; agency approves a badge; admin KPIs (bookings, the main metric)

---

## 11. Open decisions for the team
- [ ] Product name and logo
- [ ] Final commission rates and agency subscription price (after the competitor check)
- [ ] Which 2–3 seed guides and tours are the "hero" demo content (spend time on good photos and texts)
- [ ] Who presents which of the 5 jury questions
