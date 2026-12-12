# Job Tracker

Multi-user job-application tracker. Laravel 13, Livewire 4 + Flux (free), Tailwind 4, Fortify auth, Sanctum token API. PHP 8.5 (CI runs 8.5; composer requires ^8.3). SQLite database.

## Serving & environment

- Herd serves this app at `https://job-tracker.test` — never run `artisan serve` or `composer run dev` (that script starts serve + queue worker + Vite itself).
- `.env`: SQLite, database session/queue/cache drivers, `MAIL_MAILER=log`.
- Tests use sqlite `:memory:` with array cache/session/mail (phpunit.xml) and need no built frontend assets (`Tests\TestCase` calls `withoutVite()`).
- Demo data: `php artisan db:seed` idempotently creates a demo user (credentials in `config/demo.php`, override via `DEMO_*` env vars) with 10 companies × 3 applications.
- After config/route changes run `php artisan optimize:clear`; after Blade/CSS/JS changes run `npm run build` (or `npm run dev`) or the UI won't reflect them.

## Commands

- Setup: `composer run setup`
- Tests: `composer run test` (clears config first). Single test: `php artisan test --compact --filter=SomeTest tests/Feature/SomeTest.php`
- Lint: `composer run lint` (pint --test + phpstan). Fix formatting: `composer run fix`, or `vendor/bin/pint --dirty --format agent` after editing PHP files.
- CI (`.github/workflows/ci.yml`) runs exactly `vendor/bin/pint --test`, `vendor/bin/phpstan analyse --memory-limit=1G --no-progress`, `php artisan test` — match that locally.
- Larastan level 5 covers only `app/`, `database/`, `routes/` — not `tests/`.

## Testing conventions

- Pest 5. `RefreshDatabase` is NOT global — each feature test file declares `uses(RefreshDatabase::class);` itself.
- `Tests\TestCase::skipUnlessFortifyHas()` skips a test when a Fortify feature is disabled; use it for feature-gated tests.
- Use factories with their states (e.g. `JobApplication::factory()->forUser($user)`, `Company::factory()->for($user)`).
- Don't write verification scripts or tinker probes when a test can prove the behavior.

## Architecture conventions

- Every `Company` and `JobApplication` belongs to a `User`. Ownership is enforced in `app/Policies/`, which return `Response::denyAsNotFound()` — other users' records 404, never 403. `tests/Feature/OwnershipTest.php` guards this; keep it green.
- Write operations go through `app/Services/CompanyService` / `JobApplicationService`; controllers stay thin.
- Web: resource controllers in `app/Http/Controllers` + Blade views in `resources/views/{applications,companies}`; validation in Form Requests (`app/Http/Requests`).
- API: `Api/v1` controllers + `App\Http\Resources`, Sanctum bearer auth. `POST /api/v1/tokens` exchanges email+password for a token; all other endpoints sit under `auth:sanctum`. A Bruno collection lives in `bruno/Job Tracker/`.
- Application statuses are the `ApplicationStatus` enum (Wishlist, Applied, Interviewing, Offer, Rejected) with a `label()` method. Tags use the `Tag` model + `job_application_tag` pivot.
- Auth is Fortify with registration, password reset, email verification, 2FA, and passkeys enabled (`config/fortify.php`); custom Fortify actions live in `app/Actions/Fortify`. Settings pages are Flux Livewire components routed via `Route::livewire` in `routes/settings.php`.
- Vite entries (`vite.config.js`): `resources/css/app.css`, `resources/js/app.js`, `resources/js/passkeys.js`.

## Agent tooling & docs

- Domain skills (Boost-managed, mirrored in `.agents/skills`, `.claude/skills`, `.pi/skills`): fluxui-development, fortify-development, laravel-best-practices, livewire-development, tailwindcss-development, testing-best-practices, infer-conventions. Activate the relevant skill before working in that domain.
- MCP servers (`.mcp.json`, `opencode.json`): `laravel-boost` (prefer its `database-query` for read-only SQL, `database-schema` before migrations, `get-absolute-url` before sharing URLs, `browser-logs` for frontend errors, `search-docs` before ecosystem-API changes) and `herd` (site info, logs, exceptions).
- `CLAUDE.md` still holds the full Boost-generated `<laravel-boost-guidelines>` block; `composer update` runs `artisan boost:update`, which can regenerate guideline content in either file — re-check the repo-specific notes here after dependency updates.
- `build-auth.md` is the historical auth/ownership implementation plan; it predates the shipped code, so treat stale claims with suspicion. `README.md` covers Apache/Linux deployment.

## Rules easy to miss

- Don't add dependencies, new top-level folders, or documentation files without user approval. Don't delete tests without approval.
- Create files with `php artisan make:` commands; tests via `php artisan make:test --pest SomeFeatureTest` (no `Feature/` prefix in the name).
- Prefer named routes and `route()` for links; use Eloquent API Resources + `v1` versioning for new API endpoints.
- PHP style: curly braces always, constructor property promotion, explicit return types/param hints, TitleCase enum keys, PHPDoc over inline comments.
- `DB::prohibitDestructiveCommands()` is active in production (`AppServiceProvider`).

## Condensed Boost rules

- Check installed package versions (`composer show --direct`, package.json) before relying on an API.
- Follow existing conventions — check sibling files before creating or editing.
- Tinker: wrap code in single quotes, e.g. `php artisan tinker --execute 'User::count();'`.
- Run the narrowest test set covering the change; rerun a test after each change to it.