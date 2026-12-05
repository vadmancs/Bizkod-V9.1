# Project notes for Claude Code sessions

BizKod 9.1 hackathon project (12 hours, 3 developers). Read `PLAN.md` for scope and timeline and `README.md` for what exists.

- Stack: Laravel 12 (PHP 8.2), Blade + Tailwind 4, vanilla JS modules (no Alpine/inline scripts – the CSP forbids them), Leaflet, MySQL (XAMPP, MariaDB 10.4). Served by Apache at http://localhost/Bizkod/ (→ /public). Tests use in-memory SQLite.
- The booking and payment rules come from `docs/Foglalasi es fizetesi folyamat - teljes leiras.pdf`. Every number from it lives in `config/booking.php`.
- Auth is Laravel Fortify (headless). Views are in `resources/views/auth`.
- **Security matters to the jury.** Every new write action needs: a FormRequest or `$request->validate`, a policy check, and a test in `tests/Feature/SecurityTest.php` showing a stranger is refused. Never take `role`, `guide_id`, `tourist_id` or prices from request input.
- No inline `<script>`, `style=""` or CDN links. Use classes in `resources/css/app.css` and modules in `resources/js`.
- Business rules live in `app/Services`. Controllers stay thin.
- Booking status only changes through the services in `app/Services/Booking` (all go through `Lifecycle::move()` inside `Lifecycle::locked()`). Money only moves through `Settlement`. Recommender data is only written through `RecommendationService::record()` (it respects consent).
- A tour starts without a code: everybody presses "I've arrived" and the guide presses "Start the tour" (`TripService::startByGuide`). The rotating code/QR is only for check-out.
- The app runs in a sub-folder, so never write absolute URLs like `/build/...` or `/tours/...`; use `route()`, `asset()` and relative JS imports.
- Money model: every tour price is per adult, children pay 50%, babies are free (`App\Support\Pricing`, `App\Support\Party`). Nothing is charged at booking: the payment is `authorized`, and `Settlement` captures or releases it when the booking ends. The tourist pays no fee. The guide pays 10% of the price of the people who came (counted at the start). Never calculate a price in a controller or view.
- Guide verification follows `docs/guide-onboarding-spec.md`. Its status only changes in `VerificationService` (which writes the audit log); numbers live in `config/verification.php`. A tour is visible only when `Tour::isLive()` (published AND guide verified) – use the `published()` scope for lists.
- Uploads (ID photos, contracts, profile photos) go through `DocumentVault`: private disk, encrypted, random names, served only by a controller with a policy check. Never store uploads under `public/`.
- E-mails and SMS go through `App\Services\Outbox` (kept in-app under "Messages").
- Design: dark theme from the `design` branch. Use the colour names `night`, `panel`, `raised`, `line`, `paper`, `mist`, `sun` and the classes in `resources/css/app.css` (`card`, `btn`, `chip`, `link`, `notice`…). Do not use `stone-*` / `teal-*` / `bg-white`.
- Do not reuse a model's cached relation to decide permissions after it may have changed in another request; read it fresh (`->verification()->first()`).
- The platform is for Serbia only: regions → towns → places (`database/seeders/data/serbia.php`). There is no country level.
- Chat goes through `ChatService` (membership, contact filter, unread counts). A group chat has no member list: membership is "has a booking on that date". Never show e-mail addresses in a chat.
- A guide's stars are calculated from review rows by `ReviewService::refresh()`; never write `rating_avg` by hand.
- Photos: only free-licence pictures fetched by `tools/fetch-photos.php`, each with an entry in `resources/data/photo-credits.json` (shown on `/credits`). Do not add pictures without a credit entry.
- Security test: `docs/qa-pentest-report.md`. After changing routes or policies, run `python3 tools/pentest/acl.py` on fresh demo data. New "check, then insert" logic needs a row lock or a unique index (the double-booking bug came from a check without a lock).
- Demo data only: invented people, `@example.com` e-mails. Do not add real personal data.
- Write comments and UI text in plain English; teammates are non-native readers.
- Pages use the full window width (no `max-w-*` wrapper on `<main>`); use grids with more columns on wide screens.
- After changes run `npm run build` (if JS/CSS/Blade classes changed) and `php artisan test`.
- Do not edit existing migrations. Add a new migration file, then everybody runs `php artisan migrate:fresh --seed`.
