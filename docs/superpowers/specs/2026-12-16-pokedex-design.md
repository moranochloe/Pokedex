# Pokédex Web Application — Design

Date: 2026-12-16
Status: draft for approval
Project: IT 110 Final Project, built on the existing Laravel + Vue + Inertia starter kit in this folder.

## 1. Intent

Build a complete, working Pokédex on top of the existing project: browse and search real Pokémon data from PokéAPI, read detailed profiles, and — once logged in — save favorites, organise Pokémon into personal collections and keep private notes. The app is graded against the IT 110 checklist, so it must visibly demonstrate: real public-API integration with caching and error handling, authentication and authorization, full CRUD, Inertia navigation, responsive UI/UX, and performance work that can be measured before and after.

## 2. Goals / non-goals / anti-goals

**Goals**
- Every Pokémon fact shown comes from PokéAPI through a Laravel service (24 h cache, timeouts, stale fallback).
- All buttons, forms, navigation and CRUD actually work end-to-end against PostgreSQL.
- Premium, modern SaaS-style look with Pokémon red accents, type colours, skeleton loaders, empty states, smooth transitions; works from phone to desktop with no horizontal overflow.
- Tests for API failure handling and CRUD/ownership; a repeatable before/after load-time measurement.

**Non-goals**
- No user-uploaded images, social features (sharing, following), trading/battle mechanics, or admin area.
- No mirroring of PokéAPI into our database. We store only user-generated rows keyed by Pokémon id.
- The starter kit's 2FA, passkeys, password reset and settings pages stay as they are (not extended, not removed).

**Anti-goals (would be a failure even if it "works")**
- Hardcoded Pokémon data standing in for the API.
- Breaking the starter's existing auth/settings behaviour or its lint/type/test pipeline (`php artisan test`, `vue-tsc --noEmit`, `vp check`, `phpstan` must stay green).
- One user being able to read or change another user's collections, notes or favorites.

## 3. Constraints and findings from the existing project

- Laravel 13, PHP 8.5, Inertia 3 (`@inertiajs/vue3` 3), Vue 3.5 + TypeScript, Tailwind 4, reka-ui/shadcn-style components in `resources/js/components/ui`, Wayfinder for typed routes (`@/routes`, `@/actions`), Pest 5, Fortify 1.45 for auth, `vite-plus` (`vp`) as the build tool.
- Auth (register/login/logout/session) already exists via Fortify; `config/fortify.php` has `home => /dashboard`. Email verification is enabled and `routes/web.php` uses the `verified` middleware, but mail is the `log` driver, so verification cannot be completed in dev.
- `.env` currently uses SQLite; PostgreSQL 19 is running locally and `pdo_pgsql` is loaded. The `postgres` password is unknown to the builder; the user is setting it in `.env`.
- Cache store and session driver are `database` (works on Postgres; no Redis needed).
- `phpunit.xml` runs tests on in-memory SQLite with `CACHE_STORE=array`. Migrations and queries must therefore stay portable across SQLite and PostgreSQL.
- Layouts: `app.ts` maps `Welcome` → no layout, `auth/*` → `AuthLayout`, `settings/*` → `[AppLayout, SettingsLayout]`, everything else → `AppLayout` (sidebar). The sidebar layout is dashboard-shaped and not right for public Pokédex pages.
- PokéAPI is reachable from the dev machine (HTTP 200, ~0.8 s).

## 4. Approaches considered

1. **Live API through a cached Laravel service, whole index cached once (chosen).** Cache the full name/id index (~1025 entries) plus the type→ids lists for 24 h; search, type filter and pagination run in PHP against the cached index; only the 24 Pokémon on the current page are hydrated from `/pokemon/{id}` (concurrently with `Http::pool`, each cached 24 h). Detail page fetches pokemon + species + evolution chain + ability descriptions, all cached.
   - Trade-off: first cold load of the Pokédex page costs one index request plus up to 24 pooled requests; afterwards everything is served from cache. That cold/warm gap is also exactly what the before/after measurement shows.
2. **Proxy every request straight to PokéAPI's own `?limit&offset` pagination.** Simpler code, but PokéAPI has no search or multi-field filter; name/number search and type filter would need client-side hacks or many requests. Rejected: weak search, slower, harder to fall back to cache.
3. **Import PokéAPI into PostgreSQL via a seeder.** Fastest pages and trivial search, but it turns "integrate with the API" into "copy the API once" and risks being judged as relying on stored data. Rejected: conflicts with the requirement and the anti-goal.

Chosen: approach 1 (user approved the approach in conversation).

## 5. Scope of data

- **Pokémon covered:** National Pokédex ids 1–1025 (all species with official artwork). Alternate forms (ids > 10000) are excluded. *(builder's call)*
- **Pokémon id in URLs:** national dex number, e.g. `/pokedex/25`. Names are also accepted and redirect to the number. *(builder's call)*
- **Displayed per Pokémon:** official artwork, name, `#0025` number, types; on detail also height, weight, abilities (with short effect text), base stats with bars, English flavor text, and the evolution chain with links.
- **Artwork:** official artwork image URLs from the PokéAPI payload (`sprites.other.official-artwork.front_default`), with a sprite/placeholder fallback.

## 6. Architecture

### 6.1 Backend (Laravel)

- `app/Services/PokeApi/PokeApiService.php` — only place that talks to PokéAPI.
  - Laravel `Http` client, `baseUrl https://pokeapi.co/api/v2/`, 8 s timeout, 3 s connect timeout, 2 retries with short backoff, `User-Agent` set. Config in `config/services.php` (`pokeapi.base_url`, `timeout`, `ttl`, `stale_ttl`).
  - Every resource is cached under two keys: a **fresh** copy (24 h) and a **stale** copy (30 days). Request path: fresh hit → return; miss → call API → on success write both; on failure (timeout, connection error, 5xx, 429) → return the stale copy and flag the response as `stale`; no stale copy → throw `PokeApiUnavailableException`.
  - Methods: `index()`, `idsForType(string)`, `types()`, `pokemon(int)`, `pokemonMany(array)` (pooled), `species(int)`, `evolutionChain(int)`, `ability(string)`.
  - Exposes "was any data stale during this request" so controllers can show a banner. 404 from the API is treated as "not found", not as an outage.
- `app/Services/PokeApi/PokedexQuery.php` (or equivalent) — search (name substring, case-insensitive, or dex number), type filter, pagination (24 per page) over the cached index; returns the page of ids, then hydrates them.
- `app/Exceptions/PokeApiUnavailableException` — rendered by controllers as an Inertia error state (friendly message + retry), never a raw 500 page.
- Controllers (thin; all logic in services/policies/form requests):
  - `HomeController` (landing; featured Pokémon, type list), `PokedexController@index` (`/pokedex`), `PokemonController@show` (`/pokedex/{id}`), `FavoriteController` (index, store, destroy), `CollectionController` (index, create-in-place, show, update, destroy), `CollectionPokemonController` (store, destroy), `PokemonNoteController` (store/update, destroy).
- Form Requests validate every input (see 6.3).
- Authorization: `CollectionPolicy` (view/update/delete only for owner); favorites and notes are always queried through `$request->user()` relations so another user's rows are unreachable; collection-pokemon routes authorize the parent collection. Guests hitting protected routes are redirected to login.
- Shared Inertia props: `auth.user`, `favoriteIds` (array of the user's favorite Pokémon ids, for heart state on cards, empty for guests), flash messages (reuse the starter's `flashToast`), `apiStatus` (`stale` flag).
- Routing: public `/`, `/pokedex`, `/pokedex/{id}`; auth-protected `/favorites`, `/collections*`, note and favorite mutations. The starter's `/dashboard` page and its test are removed; `fortify.home` and the `dashboard` references are repointed to `/pokedex` *(builder's call)*. App routes use `auth` only, not `verified` *(user informed; see §3)*.

### 6.2 Database (PostgreSQL)

All user-owned tables cascade-delete with the user.

| table | columns | constraints |
|---|---|---|
| `favorites` | id, user_id → users, pokemon_id (unsignedInteger), timestamps | unique(user_id, pokemon_id) |
| `collections` | id, user_id → users, name (60), description (nullable, 500), timestamps | unique(user_id, lower(name)) enforced in the Form Request; index(user_id) |
| `collection_pokemon` | id, collection_id → collections, pokemon_id, timestamps | unique(collection_id, pokemon_id) |
| `pokemon_notes` | id, user_id → users, pokemon_id, body (text, ≤ 2000), timestamps | unique(user_id, pokemon_id) |

Models with relationships: `User` hasMany favorites/collections/notes; `Collection` belongsTo `User`, hasMany `CollectionPokemon`; counts via `withCount`. Favorites/collection pages must not run N+1 queries (eager load, `withCount`). `.env` and `.env.example` switch to `DB_CONNECTION=pgsql`, database `pokedex`; the builder creates the database. Migrations stay portable so the Pest suite keeps running on in-memory SQLite.

### 6.3 Validation rules (summary)

- `pokemon_id`: required integer 1–1025.
- Collection `name`: required, trimmed, ≤ 60, unique per user (case-insensitive); `description`: nullable ≤ 500.
- Note `body`: required, ≤ 2000. Saving an existing note updates it (one note per user per Pokémon); delete is an explicit action.
- Search `q` ≤ 50 chars; `type` must be one of the 18 PokéAPI types; `page` positive integer.
- Duplicate favorite / duplicate collection entry: handled idempotently (no error, no second row) and covered by DB unique indexes.

### 6.4 Frontend (Vue + Inertia, TypeScript)

- **Layout:** new `PublicLayout` — sticky top nav (logo, Pokédex, Favorites, Collections, auth/user menu, dark-mode toggle reuse), mobile slide-over menu (existing `Sheet`), footer. `app.ts` layout resolver updated so `Welcome` and the new pages use it; `auth/*` keeps `AuthLayout`, `settings/*` keeps the sidebar layout.
- **Pages** (`resources/js/pages`): `Welcome` (landing), `pokedex/Index`, `pokedex/Show`, `favorites/Index`, `collections/Index`, `collections/Show`, restyled `auth/Login` and `auth/Register`. Create/edit collection and the note editor are dialogs/inline editors, not separate pages.
- **Landing / narrative:** three titled sections with intro copy and scroll-in transitions — *Discover the Pokémon World* (hero + featured Pokémon from the API), *Explore and Learn* (type browser linking to filtered Pokédex; abilities/stats/evolutions explained with a live example), *Build Your Collection* (favorites/collections pitch with sign-up call to action).
- **Reusable components** (`resources/js/components/pokedex/`): `PokemonCard`, `PokemonGrid`, `PokemonCardSkeleton`, `TypeBadge`, `TypeFilter`, `SearchBar` (debounced, updates URL), `StatBar`, `EvolutionChain`, `FavoriteButton`, `CollectionPicker` (dialog), `NoteEditor`, `EmptyState`, `ErrorState`, `ApiStatusBanner`, `SectionHeading`, `Pagination`. Reuse existing `ui/` primitives (button, input, dialog, sheet, skeleton, select, sonner, tooltip).
- **Type colours:** one typed map (`resources/js/lib/pokemonTypes.ts`) for all 18 types used by cards, badges, stat bars and detail page gradients.
- **Loading states:** skeleton grid while Inertia navigates between search/filter/page states (`router` events, `preserveState`, `only`); heavy secondary data on the detail page (evolution chain, ability text) as Inertia deferred props with skeletons. Search input debounced; search/filter/page live in the URL (shareable, back-button safe).
- **Design language:** red primary (`#EF4444`-family, Pokéball accent), neutral surfaces, rounded-2xl cards, soft shadows, hover lift/scale, 150–300 ms transitions, respects `prefers-reduced-motion`, light and dark themes (existing appearance setting). Fonts: existing Instrument Sans plus one display face if needed *(builder's call)*.
- **Responsive:** mobile-first. Grid 1–2 columns on phones, 3 on tablet, 4–6 on laptop/desktop; touch targets ≥ 44 px; no horizontal scroll at 360 px width and up; filters collapse into a sheet on small screens.
- Routes referenced through Wayfinder (`@/routes`, `@/actions`), regenerated after adding routes.

## 7. Failure behaviour (what the user sees)

| situation | behaviour |
|---|---|
| Fresh cache hit | normal, fast render |
| API slow/down, stale copy exists | page renders from stale data + `ApiStatusBanner` ("Showing saved data — Pokémon service is temporarily unavailable") |
| API down, no cached copy | friendly `ErrorState` with retry; HTTP 503 for the Inertia response; no stack trace |
| Unknown Pokémon id/name | 404 page state |
| Detail partially unavailable (e.g. evolution chain fails) | rest of the page renders; that section shows an inline error with retry |

## 8. Testing and measurement

- **Pest feature tests** (`tests/Feature/...`), using `Http::fake()` and `Http::preventStrayRequests()`:
  - API service: success caches (second call makes no HTTP request), timeout/connection error falls back to stale data, 500 with no cache throws `PokeApiUnavailableException`, 404 handling, pooled hydration.
  - Pokédex: search by name and by number, type filter, pagination bounds, stale banner prop, error state.
  - CRUD: favorites add/remove/duplicate; collections create/read/update/delete; add/remove Pokémon with duplicate prevention; notes create/edit/delete; validation failures.
  - Authorization: guests redirected; user B cannot view/update/delete user A's collections, notes or favorites (403/404).
- Starter tests keep passing (dashboard test updated/removed along with the dashboard page).
- **Before/after load measurement:** `php artisan pokedex:benchmark` clears the PokéAPI cache then times (a) the Pokédex list page and (b) a detail page through the app's HTTP kernel cold, then warm, plus sequential vs pooled hydration of 24 Pokémon; prints a table and writes `docs/performance.md`. Browser-level numbers (navigation timing, page weight) are captured with the browser tools at the end and added to that file.
- **Manual test cases document:** `docs/testing.md` with a table of API-failure cases (how to simulate: bad base URL / network off) and CRUD cases with expected results.
- README gets setup, run, test and benchmark instructions.

## 9. Left to the builder

Exact file/class names beyond those listed, visual details (spacing scale, gradients, icons, the display font), copy for the narrative sections, the choice of 6 landing-page featured Pokémon (picked by date-seeded id, data still fetched from the API), pagination component style, and the specific shape of the pooled-request helper.

## 10. Done means

- Fresh clone + `.env` with Postgres creds + `php artisan migrate` + `npm run build` → app works at all six pages, logged in and out.
- `php artisan test`, `vue-tsc --noEmit`, `vp check`, and `phpstan` pass.
- Verified in a real browser at mobile, tablet, laptop and desktop widths: no horizontal overflow, all actions work, offline/failure states render.
- `docs/performance.md` and `docs/testing.md` exist with real numbers/results.
