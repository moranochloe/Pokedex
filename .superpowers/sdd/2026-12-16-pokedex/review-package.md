# Review package — Pokédex (IT 110 final project)

Folder: D:\pokedexv2082391231321\pokedex   (NOT a git repository: there is no diff, review the files as they are.)

## What was built
A complete Pokédex web app inside an existing Laravel 13 + Inertia 3 + Vue 3 + Tailwind 4 project: PostgreSQL (tests: in-memory SQLite), PokéAPI via the Laravel HTTP client with a 24 h fresh cache + 30 d stale fallback, Fortify auth, favorites / collections / notes with ownership checks, landing page, Pokédex search/filter/pagination, detail pages with evolution chains, a `pokedex:benchmark` command and docs.

## Authority and context (read these)
- Spec (binding authority): docs/superpowers/specs/2026-12-16-pokedex-design.md
- Plan: docs/superpowers/plans/2026-12-16-pokedex.md  (its "Review Focus" section is copied below)
- Original requirements the user pasted (summary): tech stack Laravel + Vue + Inertia + PostgreSQL + Tailwind + PokéAPI; pages Home/Pokédex/Details/Favorites/Collections/Login/Register; Pokédex with official artwork, names, numbers, types, search by name/number, type filter, pagination, detail pages with abilities/stats/description/evolution chain; auth with protected routes and ownership checks; favorites; collections CRUD + add Pokémon to collections; personal notes; PokéAPI service with 24 h cache, timeouts, error handling and a cached-data fallback when the API is down, loading/empty states; no hardcoded Pokémon data; no duplicate favorites/collection entries; efficient queries; validation and authorization; premium responsive UI with no horizontal overflow; reusable components; narrative in three sections (Discover the Pokémon World / Explore and Learn / Build Your Collection); testing support (API-failure handling, CRUD cases, before/after page-load measurements).
- Executor's ledger of decisions: .superpowers/sdd/2026-12-16-pokedex/progress.md  (the `Ruling:` lines are reproduced below — weigh them, challenge any you think are wrong)

## Files to review (everything below was written or modified for this project)
```
app/Console/Commands/PokedexBenchmark.php
app/Exceptions/ErrorPage.php
app/Exceptions/PokeApiUnavailableException.php
app/Exceptions/PokemonNotFoundException.php
app/Http/Controllers/CollectionController.php
app/Http/Controllers/CollectionPokemonController.php
app/Http/Controllers/FavoriteController.php
app/Http/Controllers/HomeController.php
app/Http/Controllers/PokedexController.php
app/Http/Controllers/PokemonController.php
app/Http/Controllers/PokemonNoteController.php
app/Http/Middleware/HandleInertiaRequests.php
app/Http/Requests/Pokedex/CollectionPokemonRequest.php
app/Http/Requests/Pokedex/CollectionRequest.php
app/Http/Requests/Pokedex/FavoriteRequest.php
app/Http/Requests/Pokedex/IndexRequest.php
app/Http/Requests/Pokedex/PokemonNoteRequest.php
app/Models/CollectionEntry.php
app/Models/Favorite.php
app/Models/PokemonCollection.php
app/Models/PokemonNote.php
app/Models/User.php
app/Policies/PokemonCollectionPolicy.php
app/Providers/AppServiceProvider.php
app/Services/PokeApi/PokeApiService.php
app/Services/PokeApi/PokedexQuery.php
app/Support/PagedCards.php
app/Support/PokemonCard.php
config/fortify.php
config/pokedex.php
config/services.php
database/factories/CollectionEntryFactory.php
database/factories/Concerns/CyclesPokemonIds.php
database/factories/FavoriteFactory.php
database/factories/PokemonCollectionFactory.php
database/factories/PokemonNoteFactory.php
database/migrations/2026_12_16_000001_create_favorites_table.php
database/migrations/2026_12_16_000002_create_collections_table.php
database/migrations/2026_12_16_000003_create_collection_pokemon_table.php
database/migrations/2026_12_16_000004_create_pokemon_notes_table.php
docs/performance.md
docs/testing.md
resources/css/app.css
resources/js/actions/App/Http/Controllers/CollectionController.ts
resources/js/actions/App/Http/Controllers/CollectionPokemonController.ts
resources/js/actions/App/Http/Controllers/FavoriteController.ts
resources/js/actions/App/Http/Controllers/HomeController.ts
resources/js/actions/App/Http/Controllers/PokedexController.ts
resources/js/actions/App/Http/Controllers/PokemonController.ts
resources/js/actions/App/Http/Controllers/PokemonNoteController.ts
resources/js/actions/App/Http/Controllers/index.ts
resources/js/actions/Inertia/Controller.ts
resources/js/app.ts
resources/js/components/AppHeader.vue
resources/js/components/AppSidebar.vue
resources/js/components/PasskeyVerify.vue
resources/js/components/pokedex/AbilityList.vue
resources/js/components/pokedex/ApiStatusBanner.vue
resources/js/components/pokedex/CollectionCard.vue
resources/js/components/pokedex/CollectionFormDialog.vue
resources/js/components/pokedex/CollectionPicker.vue
resources/js/components/pokedex/ConfirmDeleteDialog.vue
resources/js/components/pokedex/EmptyState.vue
resources/js/components/pokedex/ErrorState.vue
resources/js/components/pokedex/EvolutionChain.vue
resources/js/components/pokedex/FavoriteButton.vue
resources/js/components/pokedex/NoteEditor.vue
resources/js/components/pokedex/Pagination.vue
resources/js/components/pokedex/PokeballLogo.vue
resources/js/components/pokedex/PokemonCard.vue
resources/js/components/pokedex/PokemonCardSkeleton.vue
resources/js/components/pokedex/PokemonGrid.vue
resources/js/components/pokedex/SearchBar.vue
resources/js/components/pokedex/SectionHeading.vue
resources/js/components/pokedex/StatBar.vue
resources/js/components/pokedex/TypeBadge.vue
resources/js/components/pokedex/TypeFilter.vue
resources/js/components/ui/dialog/DialogContent.vue
resources/js/components/ui/sheet/SheetContent.vue
resources/js/layouts/PublicLayout.vue
resources/js/layouts/auth/AuthSimpleLayout.vue
resources/js/lib/format.ts
resources/js/lib/pokemonTypes.ts
resources/js/lib/reveal.ts
resources/js/pages/Welcome.vue
resources/js/pages/auth/Login.vue
resources/js/pages/auth/Register.vue
resources/js/pages/collections/Index.vue
resources/js/pages/collections/Show.vue
resources/js/pages/errors/Error.vue
resources/js/pages/favorites/Index.vue
resources/js/pages/pokedex/Index.vue
resources/js/pages/pokedex/Show.vue
resources/js/routes/boost/index.ts
resources/js/routes/collections/index.ts
resources/js/routes/collections/pokemon/index.ts
resources/js/routes/favorites/index.ts
resources/js/routes/index.ts
resources/js/routes/notes/index.ts
resources/js/routes/pokedex/index.ts
resources/js/types/global.d.ts
resources/js/types/index.ts
resources/js/types/pokedex.ts
routes/web.php
tests/Feature/Auth/AuthenticationTest.php
tests/Feature/Auth/EmailVerificationTest.php
tests/Feature/Auth/RegistrationTest.php
tests/Feature/Auth/VerificationNotificationTest.php
tests/Feature/Benchmark/BenchmarkCommandTest.php
tests/Feature/Collections/CollectionTest.php
tests/Feature/ExampleTest.php
tests/Feature/Favorites/FavoriteTest.php
tests/Feature/Home/HomeTest.php
tests/Feature/Notes/NoteTest.php
tests/Feature/PokeApi/PokeApiServiceTest.php
tests/Feature/Pokedex/PokedexIndexTest.php
tests/Feature/Pokedex/PokemonShowTest.php
tests/Feature/Schema/SchemaTest.php
tests/Feature/SharedPropsTest.php
tests/Pest.php
tests/Support/PokeApiFake.php
```

Also relevant: README.md, .env.example (placeholders only), phpstan.neon, tests/Pest.php.
Do NOT open `.env` (it holds the user's database credentials) and do not print any secret you may come across.

## Plan: Review Focus (verbatim)

Failure modes the spec implies; each has a test in the owning task.

1. Odd search input (`q` empty, padded with spaces, `%`, `_`, 80 chars, mixed case, `#25`) → trimmed, treated literally, no error, empty-state when nothing matches. *(Task 3)*
2. `?page=0`, `?page=abc`, `?page=999` → clamped to a valid page, never a 500 or an empty page when results exist. *(Task 3)*
3. `/pokedex/0`, `/pokedex/1026`, `/pokedex/not-a-mon`, `/pokedex/PIKACHU` → 404 for the first three, mixed-case name redirects to its number. *(Task 5)*
4. API payload variants: null official artwork, no English flavor text, branching evolution (Eevee), single-stage Pokémon → page still renders with fallbacks. *(Task 5)*
5. Double-submit/stale-tab actions: favoriting twice, removing a favorite or note that no longer exists, adding the same Pokémon to a collection twice, `pokemon_id` outside 1–1025 → idempotent or validation error, never a 500 or a duplicate row. *(Tasks 6–8)*


## Areas the executor wants looked at deliberately (in addition to the above)
1. Authorization and data isolation: every route that touches favorites/collections/notes — can user B read, change or delete user A's rows by any request shape (route params, request bodies, `pokemon_id`, `collection` ids, Inertia partial reloads)? Policy coverage, mass assignment, `auth.user` / shared props leaking fields.
2. The PokéAPI service (`app/Services/PokeApi/PokeApiService.php`): cache correctness, the new 10-second pause ("circuit") after a failed request, `pokemonMany`, 404 vs outage handling, stale flag per request, behavior under Octane-style long-lived processes, cache-key collisions, response-shape surprises from the real API.
3. Query efficiency: N+1s, queries per page, favorites/collections lookups on card grids.
4. Input handling: search term used in lookups, type filter, page numbers, long inputs, unicode, `pokemon_id` ranges.
5. Front end: reactive-state bugs (stale props after Inertia visits, keyed components, optimistic UI vs server truth), accessibility basics (labels, focus, dialogs, 44 px targets), empty/loading/error states, dark mode, anything that renders blank or throws on odd props (one such bug — a function-valued `withDefaults` — was found late in `EmptyState.vue`; look for siblings).
6. The `pokedex:benchmark` command's side effects and its tests; docs/testing.md claims vs reality.
7. Anything a reasonable user would hit that no test exercises.

## How to check things (read-only)
Allowed: reading files; `php artisan test` (in-memory SQLite, fake API — touches nothing real); `vendor/bin/pint --test`; `vendor/bin/phpstan analyse --no-progress`; `npm run types:check`; `npm run check`; `php artisan route:list`.
Not allowed: editing any file; `npm run build`; `php artisan migrate*|tinker|cache:clear|pokedex:benchmark` (they touch the user's real PostgreSQL/cache); opening `.env`; starting servers; spawning subagents.

## Ledger `Ruling:` lines (verbatim, in order)
Ruling: folder is not a git repo — no worktree/branch/BASE/commits and the skill's task-start/task-done scripts are not usable — I run each task's tests directly and ledger the command + result by hand — cost if wrong: no per-task git range for the final review; the review is done against the file list in the plan instead.
Task 3: Ruling: inertia `testing.ensure_pages_exist` is true, so backend tasks create minimal placeholder Vue pages (pokedex/Index, errors/Error now; Show/favorites/collections later) that the frontend tasks replace — kept the guard on — cost if wrong: placeholders must not be forgotten (final check greps for "Placeholder").
Task 3: Ruling: added `$this->withoutVite()` to the Feature beforeEach in tests/Pest.php — new pages are absent from the stale build manifest so every Inertia page test 500'd — tests no longer exercise the Vite manifest — cost if wrong: a missing real build isn't caught by tests (final task runs a real build + browser).
Task 3: Ruling: type filter is validated against the cached /type list (Rule::in) instead of "no API call" — a bad value never triggers /type/{bad} — the plan's wording "no API call" meant that; test asserts no request to type/banana.
Task 3: Ruling: the stale-banner prop assertion (`apiStatus.stale`) moves to Task 4 (shared prop is defined there); Task 3 test asserts the list still renders from the stale copy.
Task 4: Ruling: added '.superpowers/**' and 'docs/**' to fmt.ignorePatterns in vite.config.ts — `vp check` flagged formatting in my own spec/plan/ledger markdown, which is not app code — a user's docs there won't be auto-formatted — cost if wrong: none for the app.
Task 5: Ruling: rescued-deferred-prop test uses `reload(only: …)` not `loadDeferredProps()` (that helper asserts every deferred prop returned) — same behavior checked — cost if wrong: none.
Task 7: Ruling: POST /collections accepts optional `pokemon_id` (create-and-add) — the detail-page picker's "New collection" needs the new id in one round trip — adds one nullable field — cost if wrong: none (unused field is ignored).
Task 7: Ruling: added App\Exceptions\ErrorPage + 403/404 HttpException renderers + `Route::fallback(abort 404)` so foreign collections and unknown URLs show the friendly `errors/Error` page with shared props — plan only mentioned it for 503/404 Pokémon — cost if wrong: generic 404s are now Inertia pages (JSON/api requests still get default handling).
Task 9: Ruling: light --primary is oklch(0.59 0.235 26) (dark oklch(0.62 0.22 26)), not the plan's ≈ oklch(0.63 0.22 25) — white text on 0.63 measures ~4.3:1, below AA 4.5:1 for button text — cost if wrong: slightly deeper red.
Task 9: Ruling: Sheet/Dialog close buttons enlarged to size-11 (44px) in components/ui — stock shadcn X is 16px, violating the plan's >=44px touch-target rule; visual icon unchanged — cost if wrong: none.
Task 9: Ruling: type colours are hex values in one map (lib/pokemonTypes.ts), used via inline style; text colour (white/near-black) is computed by WCAG contrast, not hand-picked — avoids Tailwind class purging and keeps one source of truth.
Task 9: Ruling: PublicLayout reads guest user via `page.props.auth.user as User | null` instead of widening `Auth.user` — widening would force changes in ~10 starter components that only run when authenticated — cost if wrong: one cast.
Task 10: Ruling: `stellar` added to PokeApiService::HIDDEN_TYPES (test first: fake now emits it; test RED→GREEN, suite 169/169) — it's a Terastal-only type with zero Pokémon, so its chip only ever led to "No Pokémon found"; spec said exclude unknown/shadow, this extends the same rule — cost if wrong: a Stellar chip is missing.
Task 10: Ruling: `php artisan cache:clear` was run once against the app's database cache to drop the stale type list; it only clears PokéAPI cache rows (re-warmed on use), not users/sessions.
Task 10: Ruling: FavoriteButton on the Pokédex list does a full props reload (no `only`); on the detail page it must pass `:only="['isFavorite','favoriteIds']"` so deferred evolution/abilityEffects aren't reset (Task 11).
Task 11: Ruling: ConfirmDeleteDialog built here (not Task 12) because note delete needs it; Task 12 reuses it — cost if wrong: none.
Task 11: Ruling: evolution stages with >3 final-form children render as a 2/4-column grid (Eevee's 8 branches were a ~900px column) — cost if wrong: none.
Task 11: Ruling: detail-page root is `:key="pokemon.id"` so prev/next/evolution links (same page component) remount children: otherwise NoteEditor's useForm kept the previous Pokémon's draft text. Verified in browser.
Task 11: Ruling: rescued-prop states (`#rescue` slot + inline ErrorState retry via router.reload({only})) are implemented but only verified by backend tests (PokemonShowTest rescue test) here; the browser failure pass is in Task 16 step 4.
Task 12: Ruling: CollectionFormDialog serves create AND edit (collection prop) and re-seeds the form on every open via watch(open), so abandoned drafts never leak into the next open — cost if wrong: none.
Task 12: Ruling: collection card preview is a 2×2 grid at 16:9 (first iteration was a 4-across strip that did not match the plan) — cost if wrong: none.
Task 12: Ruling: removing a Pokémon from a collection uses `only: ['pokemon']` + a per-id in-flight Set, so a double tap cannot send two DELETEs — cost if wrong: none.
Task 12: Ruling: the second user for the 403 check was created via UserFactory in tinker (not the register form) and deleted afterwards; logged in on the local app with the factory password — cost if wrong: none (local DB only).
Task 13: Ruling: featured ids are shuffled from range(1, config('pokedex.max_id')) with Random\Randomizer(Mt19937(crc32(Ymd))) (plan said 1–1025; same thing via the config) rather than from the cached index() list — avoids fetching the 1025-row index on the landing page — cost if wrong: an id without official artwork would 404 (max_id is defined as "all species with artwork").
Task 13: Ruling: tests set pokedex.max_id=56 because the fake roster's contiguous range is 1–56 (it also has 133–136) — cost if wrong: none.
Task 13: Ruling: HomeController catches only PokeApiUnavailableException and returns [] per prop, so one failing call (types) does not blank the other (featured) — cost if wrong: none.
Task 13: Ruling: added SectionHeading `headingId` prop so each narrative <section> is aria-labelledby its h2; added lib/reveal.ts (v-reveal) + `reveal`/`animate-float` utilities, motion only under prefers-reduced-motion: no-preference — cost if wrong: none.
Task 13: Ruling: starter tests/Feature/ExampleTest.php (GET /) now installs PokeApiFake — the home page calls PokéAPI and the suite forbids stray requests; the real test of the page is HomeTest — cost if wrong: none.
Task 14: Ruling: 44px targets on auth pages done with one arbitrary-variant rule on the shared layout card (`[&_input:not([type=checkbox])]:h-11 [&_button[type=submit]]:h-11 [&_form_a]:inline-flex …min-h-11`) plus h-11 on the passkey button and min-h-11 on the remember-me label, instead of changing the shared Input/Button defaults used by settings pages — cost if wrong: a new auth page with a non-form link keeps a small target.
Task 14: Ruling: signup test credentials used on the local app were the UserFactory test password (no real credentials); the account new.trainer@example.test was created via the register form and deleted via tinker — cost if wrong: none.
Task 15: Ruling: pages are loaded through the HTTP kernel with Inertia JSON headers (plus the deferred evolution/ability partial reload for the detail page) instead of `app()->handle()` HTML — the benchmark then needs no Vite build and measures the data path the cache affects; cost if wrong: Blade shell rendering (a few ms) is not in the numbers.
Task 15: Ruling: the command switches `session.driver` to `array` for its own run — otherwise every benchmark request would write a row into the user's `sessions` table and add DB time to the numbers; cost if wrong: none.
Task 15: Ruling: added an outbound-request count (cold → warm) and a request column on the fetch comparison, counted from `RequestSending` events — beyond the plan's table but it is what explains the speed-up, and a test cross-checks it against the HTTP recorder; cost if wrong: one extra column.
Task 15: Ruling: the generated section sits between `<!-- pokedex:benchmark:start/end -->` markers, so re-running replaces only its own tables and keeps notes written around them (Task 16 appends browser numbers to the same file); a file with no markers gets the section appended. Cost if wrong: someone who deletes the markers gets a second section appended on the next run.
Task 15: Ruling: README.md did not exist at the project root, so I created it instead of appending; it names the seeded demo account but does not print its password (points at UserFactory); cost if wrong: none.
Task 15: Ruling: the real benchmark run deleted the user's cached `pokeapi:*` rows from the database cache (only those keys) and made ~110 requests to the live PokéAPI; cost if wrong: the first page loads afterwards were slow once.
Task 15: Ruling: plan Task 16 step 4 ("with the cache warm, set POKEAPI_BASE_URL unreachable → confirm the stale banner") would only ever serve fresh copies and show no banner; docs/testing.md therefore tells people to expire just the fresh copies first (tinker one-liner) — to be proven in the Task 16 failure pass; cost if wrong: the doc's steps need adjusting.
Task 16: Ruling: the failure pass used a second throwaway dev server on :8001 with `POKEAPI_BASE_URL` set only in that process's environment (and then stopped), instead of editing the user's `.env` as the plan's step 4 says — `.env` was never touched, nothing to restore; cost if wrong: none (docs/testing.md explains both ways).
Task 16: Ruling: the pause means recovery can lag up to 10 s, so the existing test "the stale flag does not leak into the next request" now travels past the pause before asserting a fresh request (its intent — the flag is per request — is unchanged), and the banner's Retry button sends `X-Pokedex-Retry: 1`, which `HandleInertiaRequests::share()` turns into `PokeApiService::resume()` so Retry really retries (test + mutation-checked; verified in the browser: pause opened via :8001, :8000 showed the banner, Retry cleared it). Cost if wrong: a user who reloads (not Retry) within 10 s of a blip sees saved data a little longer; the pause is global because it lives in the shared cache.
Task 16: DEFECT FOUND AND FIXED — the landing page rendered a blank page when PokéAPI was down and nothing was cached: `EmptyState`'s `withDefaults({ icon: SearchX })` — Vue cannot infer a runtime type for the imported `LucideIcon` alias, so it called the function default as a factory (`SearchX(props)` → "Cannot destructure property 'slots' of 'undefined'"). Only Welcome's empty state relied on the default (every other call site passes :icon), which is why it never showed. Fix: no `withDefaults`, `icon ?? SearchX` in the template; Welcome now passes `CloudOff`. Verified in the browser at :8001 (outage, empty cache): page renders, empty state + type fallback copy shown, no new console errors. No JS test runner exists in this project, so this is covered by the browser check only (Ruling: no JS unit-test infra was added for one component; cost if wrong: a regression here is only caught by a manual or Final-review pass).
