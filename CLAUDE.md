# Project notes for Claude Code sessions

BizKod 9.1 hackathon project (12 hours, 3 developers). Read `PLAN.md` for scope and timeline and `README.md` for what exists.

- Stack: Laravel 12 (PHP 8.2), Blade + Tailwind 4, vanilla JS modules (no Alpine/inline scripts – the CSP forbids them), Leaflet, MySQL (XAMPP, MariaDB 10.4). Served by Apache at http://localhost/Bizkod/ (→ /public). Tests use in-memory SQLite.
- The booking and payment rules come from `Documents/Foglalasi es fizetesi folyamat - teljes leiras.pdf`. Every number from it lives in `config/booking.php`.
- Auth is Laravel Fortify (headless). Views are in `resources/views/auth`.
- **Security matters to the jury.** Every new write action needs: a FormRequest or `$request->validate`, a policy check, and a test in `tests/Feature/SecurityTest.php` showing a stranger is refused. Never take `role`, `guide_id`, `tourist_id` or prices from request input.
- No inline `<script>`, `style=""` or CDN links. Use classes in `resources/css/app.css` and modules in `resources/js`.
- Business rules live in `app/Services`. Controllers stay thin.
- Booking status only changes through the services in `app/Services/Booking` (all go through `Lifecycle::move()` inside `Lifecycle::locked()`). Money only moves through `Settlement`. Recommender data is only written through `RecommendationService::record()` (it respects consent).
- Demo data only: invented people, `@example.com` e-mails. Do not add real personal data.
- Write comments and UI text in plain English; teammates are non-native readers.
- Pages use the full window width (no `max-w-*` wrapper on `<main>`); use grids with more columns on wide screens.
- After changes run `npm run build` (if JS/CSS/Blade classes changed) and `php artisan test`.
- Agree with the team before changing existing migrations.
