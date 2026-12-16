# Testing

## Run everything

```powershell
php artisan test
vendor/bin/pint --test
vendor/bin/phpstan analyse
npm run types:check
npm run check
npm run build
```

The suite runs on in-memory SQLite with array cache and session drivers, so it never touches PostgreSQL. It also never reaches PokéAPI: `tests/Pest.php` calls `Http::preventStrayRequests()`, and every test that loads Pokémon data installs `tests/Support/PokeApiFake.php`, a stand-in for the API with a small roster (Pokémon 1–56 and 133–136). The fake can also be switched to fail (`failing()`), time out (`timingOut()`) or serve a single odd response (`override()`), which is how the failure cases below are tested.

## API failure handling

`PokeApiService` is the only code that talks to PokéAPI. Each response is kept twice: a fresh copy for 24 hours and a stale copy for 30 days. Requests time out after 8 s (3 s to connect) and are retried twice before the service gives up.

| Case | What the user sees | Simulate it by hand | Automated tests |
|---|---|---|---|
| **Fresh cache hit** (copy under 24 h old) | Page loads from the cache. No request leaves the app and there is no banner. | Load `/pokedex` twice, or run `php artisan pokedex:benchmark` and read the warm column (`→ 0` requests). | `second call is served from cache`, `fresh cache hits do not flag stale data` (PokeApiServiceTest). `apiStatus is not stale on a normal request` (SharedPropsTest). `reports exactly the PokéAPI requests the HTTP client made, and none on warm runs` (BenchmarkCommandTest) |
| **Stale fallback + banner** (API down, fresh copy expired, stale copy kept) | The page still renders from the last good copy, in about a second. A "Showing saved data" banner explains it. After one failed request the app pauses PokéAPI for 10 seconds (`services.pokeapi.circuit_seconds`) and serves saved copies straight away, so an outage costs one retry cycle, not one per card. The banner's Retry button skips the pause and asks PokéAPI again. | 1. Browse the pages you want to keep, so they are cached. 2. Expire only the fresh copies: `php artisan tinker --execute="DB::table('cache')->where('key', 'like', '%pokeapi:fresh:%')->delete();"` 3. Make PokéAPI unreachable (see below) and reload. | `timeout falls back to the stale copy and flags it`, `server error with a stale copy falls back to it`, `stale copy expires after 30 days`, `pokemonMany serves expired ids from the stale copy when the api is down` (PokeApiServiceTest). `keeps serving the list from the stale copy when the api goes down` (PokedexIndexTest). `after one failed call, other expired resources are served from their saved copy without more requests` (run for server errors and for timeouts), `a whole page of expired pokemon costs one pool and one retry cycle during an outage, not one cycle each`, `pokemonMany skips the pool while PokéAPI is known to be down`, `PokéAPI is tried again once the pause has passed`, `flush also ends the pause`, `a resource with no saved copy is still requested during the pause, and a success ends the pause`, `a 404 is an answer, not an outage: it does not pause PokéAPI` (PokeApiServiceTest). `apiStatus is stale when the page was served from the stale copy`, `the stale flag does not leak into the next request`, `right after a failure a plain reload still shows saved data, so an outage stays fast`, `the banner's Retry header skips the pause and asks PokéAPI again` (SharedPropsTest) |
| **No cache, API down** | A friendly 503 page, "The Pokédex is taking a nap", with a Try again button. No stack trace. The landing page does not fail: it shows empty states for the featured Pokémon and the type list. | Make PokéAPI unreachable (see below), run `php artisan cache:clear` and reload `/pokedex` or `/pokedex/25`. For a slow failure use an address that never answers, such as `http://10.255.255.1/` (3 attempts of 3 s each). | `server error with no cache throws unavailable`, `timeout with no cache throws unavailable`, `retries twice before giving up` (PokeApiServiceTest). `shows a friendly 503 error page when the api is down and nothing is cached` (PokedexIndexTest). `shows the friendly 503 page when core data is unavailable and uncached` (PokemonShowTest). `still renders when PokéAPI is down and nothing is cached`, `still renders when PokéAPI times out and nothing is cached` (HomeTest) |
| **Unknown Pokémon (404)** | "Wild Pokémon not found". A 404 is a real answer, so it is never retried and never treated as an outage. | Open `/pokedex/0`, `/pokedex/1026` or `/pokedex/not-a-mon`. A name needs the Pokémon list to be looked up, so with PokéAPI down and nothing saved `/pokedex/not-a-mon` shows the 503 page instead. A number outside 1..1025 is a 404 without asking PokéAPI. | `404 is not found, not unavailable, and is not retried` (PokeApiServiceTest). `invalid ids and unknown names are 404` (PokemonShowTest) |
| **Partial detail failure** (evolution chain or ability text fails to load) | The rest of the Pokémon page stays intact. Only the evolution section shows its own error state. | Needs just those two endpoints to fail, so it is covered by the automated tests rather than by hand. | `a page failing to load the evolution chain does not break the rest`, `missing english flavor text gives a null description and the page still renders`, `null official artwork still gives an image url` (PokemonShowTest) |

### Making PokéAPI unreachable without touching `.env`

Start a second server on port 8001 whose PokéAPI address goes nowhere. Port 9 refuses connections at once, so failures are instant. The normal server on port 8000 is not affected, and nothing in `.env` changes:

```powershell
cd public
$env:POKEAPI_BASE_URL = 'http://127.0.0.1:9/'
php -S 127.0.0.1:8001 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
```

Open <http://127.0.0.1:8001/pokedex>. Both servers share the same cache, and so the same 10-second pause. Press Ctrl+C to stop the server and close the window. The alternative is to put `POKEAPI_BASE_URL=http://127.0.0.1:9/` in `.env` and run `php artisan config:clear`. Remove the line and clear the config again afterwards.

## CRUD test cases

Every row is a Pest test. Run one group with, for example, `php artisan test tests/Feature/Collections`.

### Favorites (`tests/Feature/Favorites/FavoriteTest.php`)

| Operation | Case | Test |
|---|---|---|
| Create | Favorite a Pokémon and return to the same page | `a user can favorite a pokemon and goes back where they were` |
| Create | No duplicate favorites | `favoriting twice is idempotent` |
| Create | Id must be 1..1025 | `pokemon_id must be an integer between 1 and 1025` |
| Read | Only my favorites, newest first | `the favorites page lists only my favorites, newest first` |
| Read | 24 per page, odd page numbers clamped | `the favorites page paginates 24 per page and clamps odd pages` |
| Read | Empty state | `an empty favorites page renders with no rows` |
| Delete | Remove a favorite | `a user can remove a favorite` |
| Delete | Removing a missing favorite is not an error | `removing a favorite that no longer exists is a no-op, not an error` |
| Delete | Out-of-range id | `removing an out of range id is a validation error` |
| Ownership | Only my own row is touched | `removing only affects the authenticated user's own row` |
| Access | Guests are sent to login | `guests are redirected to login for every favorites route` |

### Collections (`tests/Feature/Collections/CollectionTest.php`)

| Operation | Case | Test |
|---|---|---|
| Create, read, update, delete | The whole lifecycle for the owner | `the owner can create, list, show, rename and delete a collection` |
| Create | Add the first Pokémon in the same request | `creating a collection can add the first pokemon in the same request` |
| Validation | Name required, trimmed, at most 60 characters | `name is required, trimmed and at most 60 characters` |
| Validation | Description at most 500 characters | `description is at most 500 characters` |
| Validation | Name unique per user, ignoring case | `names are unique per user ignoring case, but another user may reuse one` |
| Add Pokémon | Shows on the page, preview and count | `adding a pokemon shows it on the collection page, preview and count` |
| Add Pokémon | No duplicate entries | `adding the same pokemon twice is idempotent` |
| Add Pokémon | Id must be 1..1025 | `adding a pokemon id outside 1..1025 fails validation` |
| Remove Pokémon | Remove one, or one that is not there | `removing a pokemon works, and removing one that is not there is a no-op` |
| Delete | Entries go with the collection, other data stays | `deleting a collection removes its entries but not other collections' data` |
| Read | Only my collections, constant number of queries | `the index only shows my collections and uses a constant number of queries` |
| Read | Empty collection | `an empty collection page renders` |
| Ownership | Another user cannot view, update, delete, add to or remove from it | `another user cannot view, update, delete, add to or remove from my collection` |
| Ownership | Forbidden or missing collections show the friendly error page | `forbidden and missing collections render the friendly error page` |
| Access | Guests are sent to login | `guests are redirected from every collections route` |

### Notes (`tests/Feature/Notes/NoteTest.php`)

| Operation | Case | Test |
|---|---|---|
| Create, update | First save creates, second edits the same row | `the first save creates a note and the second edits the same row` |
| Validation | Body required (not just whitespace), at most 2000 characters | `body is required, not just whitespace, and at most 2000 characters` |
| Validation | Id must be 1..1025 | `the pokemon id must be 1..1025` |
| Delete | Deleting a missing note is not an error | `deleting a note that does not exist is a no-op, not an error` |
| Ownership | Separate notes per user, delete only your own | `users keep separate notes for the same pokemon and can only delete their own` |
| Access | Guests are sent to login | `guests are redirected` |

### Database rules (`tests/Feature/Schema/SchemaTest.php`)

| Rule | Test |
|---|---|
| One favorite per user and Pokémon | `favorites are unique per user and pokemon` |
| Two users may favorite the same Pokémon | `two users can favorite the same pokemon` |
| One entry per collection and Pokémon | `collection entries are unique per collection and pokemon` |
| One note per user and Pokémon | `notes are unique per user and pokemon` |
| Deleting a user removes all of their data | `deleting a user cascades favorites, collections, entries and notes` |
| Collection entry counts load in one query | `collections load entry counts in a single query` |

### Accounts and Pokédex data

* Registration, login, logout and the protected-route redirect: `tests/Feature/Auth`. After login users land on `/pokedex` (`fortify sends users to the pokedex after login`, SharedPropsTest).
* Searching, type filter, pagination and detail pages: `tests/Feature/Pokedex`. A user never sees another user's favorite, note or collections (`does not leak another user's favorite, note or collections`, PokemonShowTest).
* Landing page: `tests/Feature/Home`.

## Checked in the browser

On 2026-12-16 against the local dev server, in the Claude browser pane. These are manual checks; the automated tests above cover the same logic on the server side.

* **No horizontal overflow** at 360, 768, 1024 and 1440 px on the landing page, Pokédex, a Pokémon page, Favorites, Collections, a collection, Login and Register (40 page and width combinations, signed in and signed out). Touch targets at 360 px are at least 44 px high; the one exception is the 16 px checkbox graphic on Login, which sits inside a 44 px-high label.
* **A new user, end to end:** register and land on `/pokedex`, favorite and unfavorite (including from the Favorites page, ending in its empty state), create a collection from the Pokémon page and add to it, rename it, remove the Pokémon, delete it after confirming, write, reload, edit and delete a note, get the friendly 403 page on another user's collection, log out, and be redirected to login from `/favorites`, `/collections`, `/collections/1` and `/settings/profile`.
* **API failure:** the saved-data banner with 24 cards and the type filter, Retry clearing the banner once the API was reachable again, the 503 page with nothing saved, and the landing page with its empty states.

## Page-load measurements

`php artisan pokedex:benchmark` measures cold and warm page loads and sequential against pooled API requests. The latest results are in [performance.md](performance.md).
