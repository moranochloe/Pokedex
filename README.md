# Pokédex

A Pokédex web app built for the IT 110 final project. Browse every Pokémon from PokéAPI, search and filter them, read their stats and evolution chains, and keep your own favorites, collections and private notes.

**Stack:** Laravel 13, Vue 3 with Inertia.js, Tailwind CSS 4, PostgreSQL, Laravel Fortify for sign-in, and [PokéAPI](https://pokeapi.co/) for all Pokémon data. No Pokémon data is hard-coded.

## Features

- **Pokédex.** All 1,025 Pokémon with official artwork, search by name or number, type filter and pagination. Detail pages show types, abilities, base stats, the Pokédex entry and the full evolution chain, branches included.
- **Accounts.** Register, log in and log out. Favorites, collections and notes are private to their owner, and every route and policy checks ownership.
- **Favorites.** One tap on any card or detail page. A favorite can't be added twice.
- **Collections.** Create, rename and delete your own collections, then add Pokémon to them from the detail page. A Pokémon appears once per collection.
- **Notes.** One private note per Pokémon, saved in PostgreSQL.
- **Resilient by design.** PokéAPI answers are cached for 24 hours and kept as a stale copy for 30 days. If the API goes down the app serves the saved copy with a "Showing saved data" banner, and shows a friendly page when there is nothing saved. See [docs/testing.md](docs/testing.md).

## Setup

You need PHP 8.3 or newer, Composer, Node.js with npm, and a running PostgreSQL server.

1. **Create an empty PostgreSQL database**, for example `pokedex`.

2. **Install and configure.**

    ```powershell
    composer install
    copy .env.example .env
    php artisan key:generate
    ```

    Open `.env` and set the database values for your server: `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD`. `DB_CONNECTION=pgsql` is already set. Keep your real `.env` private; it is not part of the repository. The same file sets the site name, so change `APP_NAME` if you want a different one in the browser tab.

3. **Create the tables and a demo account.**

    ```powershell
    php artisan migrate --seed
    ```

    The seeder adds one demo user, `test@example.com`; its password is the default in `database/factories/UserFactory.php`. Or skip it and register your own account in the app.

4. **Build the front end and start the server.**

    ```powershell
    npm install
    npm run build
    php artisan serve
    ```

    Open <http://127.0.0.1:8000>. While developing, `composer dev` runs the server and Vite together with hot reload.

PokéAPI needs no key. To point the app somewhere else, set `POKEAPI_BASE_URL` in `.env`.

## Tests and checks

```powershell
php artisan test
vendor/bin/pint --test
vendor/bin/phpstan analyse
npm run types:check
npm run check
```

Tests use an in-memory SQLite database and a fake PokéAPI, so they need neither PostgreSQL nor internet access. [docs/testing.md](docs/testing.md) lists the API-failure cases with how to simulate each by hand, and maps every create, read, update and delete case to its test.

## Performance

```powershell
php artisan pokedex:benchmark --runs=3
```

The command loads the Pokédex list and a detail page with an empty and then a warm cache, compares fetching 24 Pokémon one by one against in parallel, prints the results and writes them to [docs/performance.md](docs/performance.md). It clears the PokéAPI cache first, so pages you open afterwards are slow once while the cache refills. It talks to the real PokéAPI, so it needs internet access.

## Where things are

| Path                               | What lives there                                                                     |
| ---------------------------------- | ------------------------------------------------------------------------------------ |
| `app/Services/PokeApi/`            | The PokéAPI client, its caching and the search and filter query                      |
| `app/Http/Controllers/`            | Pokédex, Pokémon, favorites, collections and notes controllers                       |
| `app/Policies/`                    | Ownership rules for collections                                                      |
| `resources/js/pages/`              | Inertia pages: landing, Pokédex, detail, favorites, collections, auth                |
| `resources/js/components/pokedex/` | Reusable Pokédex components: cards, type badges, stat bars, evolution chain, dialogs |
| `tests/Support/PokeApiFake.php`    | The fake API every test uses                                                         |
| `docs/`                            | Testing guide and performance results                                                |
