# Pokémon CPT — WordPress Plugin & Child Theme

A WordPress implementation of a Pokémon Custom Post Type (CPT) with a PokéAPI importer, REST API, AJAX, TypeScript filter UI, and automated PHPUnit tests.

---

## Contents

- Custom plugin: `wp-content/plugins/pokemon-cpt/`
- Child theme: `wp-content/themes/understrap-child/` (Understrap + Bootstrap)
- REST API routes under `/wp-json/pokemon/v1/`
- `/random` and `/generate` custom routes
- PHPUnit 9.6 test suite with WP core test library bootstrap

---

## Prerequisites

- PHP 8.0 or higher
- WordPress 6.x
- A running MySQL / MariaDB database
- [Composer](https://getcomposer.org/) (for running tests locally)
- [Node.js + npm](https://nodejs.org/) (only if you want to rebuild the TypeScript assets)
- SVN (only needed the first time you run the test suite — it downloads the WP test library)

---

## Installation

### 1. Install the Understrap parent theme

1. In your WordPress admin go to **Appearance → Themes → Add New**.
2. Search for **Understrap** and click **Install**, then **Activate**.

> Alternatively, download it from [understrap.com](https://understrap.com) or the [WordPress theme directory](https://wordpress.org/themes/understrap/) and upload the zip via **Appearance → Themes → Add New → Upload Theme**.

---

### 2. Install the Understrap Child theme

1. In **Appearance → Themes → Add New → Upload Theme**, upload `understrap-child.zip`.
2. Once uploaded, click **Activate**.

---

### 3. Install the Pokémon CPT plugin

1. In **Plugins → Add New → Upload Plugin**, upload `pokemon-cpt.zip`.
2. Click **Install Now**, then **Activate Plugin**.

---

### 4. Flush rewrite rules

After activating the plugin, flush WordPress rewrite rules so the custom URLs work:

- Go to **Settings → Permalinks** and click **Save Changes** (no changes needed — just saving is enough).

> Without this step, the `/pokemon/`, `/random`, and `/generate` URLs will return 404.

---

### 5. Import the three starter Pokémon

Use the admin importer URL (requires Editor role or higher). Open each of these in your browser while logged in:

```
/wp-admin/admin-post.php?action=pokemon_import&name=bulbasaur
/wp-admin/admin-post.php?action=pokemon_import&name=charmander
/wp-admin/admin-post.php?action=pokemon_import&name=squirtle
```

Each request fetches live data from PokéAPI, creates a published Pokémon post with photo, types, description, Pokédex numbers, weight, and moves, and redirects you to the post edit screen.

Alternatively, if you have WP-CLI available:

```bash
wp pokemon import bulbasaur
wp pokemon import charmander
wp pokemon import squirtle
```

---

## Features & How to Test Them

### CPT Archive and Single Post

| URL | What you see |
|---|---|
| `/pokemon/` | Grid of all stored Pokémon, paginated at 6 per page |
| `/pokemon/bulbasaur/` | Full single-post template for Bulbasaur |

The single-post template shows: photo, name, description, types, newest Pokédex number + game version, an AJAX button (see below), and a moves table.

---

### AJAX — Oldest Pokédex Entry

On any single Pokémon page, click the **"Show oldest Pokédex (AJAX)"** button.

- A nonce-verified AJAX call (`wp_ajax_get_old_pokedex`) is made to WordPress.
- The oldest Pokédex number and version name appear inline next to the button without a page reload.

This tests the AJAX handler in the plugin and the compiled TypeScript script (`assets/js/pokemon.js`) in the child theme.

---

### REST API

**List all stored Pokémon** (the `id` field is the most recent Pokédex number):

```
GET /wp-json/pokemon/v1/list
```

**Get a single Pokémon by its most recent Pokédex number:**

```
GET /wp-json/pokemon/v1/pokemon/{id}
```

Response fields: `id`, `name`, `description`, `photo`, `types`, `weight`, `pokedex_old_number`, `pokedex_old_version`, `pokedex_new_number`, `pokedex_new_version`, `moves`.

You can test these with any HTTP client (browser, curl, Postman):

```bash
curl https://yoursite.local/wp-json/pokemon/v1/list
curl https://yoursite.local/wp-json/pokemon/v1/pokemon/1
```

---

### Random Pokémon Route

Visit `/random` — it redirects you to the permalink of a randomly selected published Pokémon.

```
GET /random
```

---

### Generate Route (requires login)

Visit `/generate` while logged in as a user with `publish_posts` capability. It picks a random Pokémon from the first generation (IDs 1–151), imports it from PokéAPI, stores it as a post, and redirects to it.

```
GET /generate
```

If you visit this URL while logged out, WordPress returns a 403 Forbidden error. That is expected behaviour.

---

### TypeScript Filter Grid

Add the `[pokemon_grid]` shortcode to any page or post.

- The grid fetches all stored Pokémon from the REST API.
- The first 5 types returned by PokéAPI appear as filter buttons above the grid.
- Clicking a filter hides Pokémon whose primary or secondary type doesn't match.
- Pagination shows 6 cards per page.

To test: create a page, add `[pokemon_grid]` in the content editor, publish, and visit it.

---

### Admin Importer

Import any Pokémon by name via the admin URL (requires Editor role or higher):

```
/wp-admin/admin-post.php?action=pokemon_import&name=pikachu
```

On success you are redirected to the new post's edit screen.

---

## Running the Tests

The test suite uses **PHPUnit 9.6** with the WordPress core testing library. It downloads the WP test library via SVN on the first run (network access required); subsequent runs use the local cache.

### 1. Install PHPUnit and the WP PHPUnit polyfills

```bash
composer require --dev phpunit/phpunit:^9.6 yoast/phpunit-polyfills
```

### 2. Set up the WordPress test environment

Create a `wp-tests-config.php` in the project root (same directory as `phpunit.xml`). Use the provided sample as a starting point and fill in your local database credentials:

```php
<?php
define( 'DB_NAME',     'wordpress_test' );   // a separate test DB — it will be wiped
define( 'DB_USER',     'root' );
define( 'DB_PASSWORD', '' );
define( 'DB_HOST',     'localhost' );
define( 'DB_CHARSET',  'utf8' );
define( 'DB_COLLATE',  '' );
define( 'WP_TESTS_DOMAIN',          'example.org' );
define( 'WP_TESTS_EMAIL',           'admin@example.org' );
define( 'WP_TESTS_TITLE',           'Test Blog' );
define( 'WP_PHP_BINARY',            'php' );
define( 'WPLANG',                   '' );
define( 'WP_DEBUG',                 true );
define( 'ABSPATH',                  '/tmp/wordpress/' );
```

> **Important:** use a dedicated test database. The test bootstrap drops and recreates its tables on every run.

### 3. Run the tests

From the project root (where `phpunit.xml` lives):

```bash
./vendor/bin/phpunit
```

Expected output:

```
PHPUnit 9.6.x by Sebastian Bergmann and contributors.

....  4 / 4 (100%)

OK (4 tests, 12 assertions)
```

### What is tested

| File | What it covers |
|---|---|
| `tests/test_cpt_registration.php` | The `pokemon` CPT is registered |
| `tests/test_taxonomy_registration.php` | The `pokemon_type` taxonomy is registered |
| `tests/test_importer.php` | `import_from_pokeapi()` creates a post with correct title, weight, types, Pokédex meta, and moves; all HTTP calls are mocked via `pre_http_request`. Also asserts a `RuntimeException` is thrown on a 404 API response. |

---

## Frontend Build (TypeScript)

The AJAX button on the single Pokémon template is written in TypeScript (`assets/ts/pokemon.ts`) and compiled with esbuild. The compiled output (`assets/js/pokemon.js`) is committed to the repository so you do not need to run a build step to evaluate the project.

If you modify the TypeScript source:

```bash
cd wp-content/themes/understrap-child
npm install
npm run build      # single build
npm run watch      # rebuild on file changes
```

---

## Project Structure

```
├── phpunit.xml
├── wp-tests-bootstrap.php
├── wp-tests-config.php           ← you create this (see Running the Tests above)
├── tests/
│   ├── test_cpt_registration.php
│   ├── test_importer.php
│   └── test_taxonomy_registration.php
└── wp-content/
    ├── plugins/
    │   └── pokemon-cpt/
    │       ├── pokemon-cpt.php
    │       └── public/
    │           └── pokemon-ajax.js
    └── themes/
        └── understrap-child/
            ├── functions.php
            ├── style.css
            ├── single-pokemon.php
            ├── archive-pokemon.php
            ├── package.json
            ├── tsconfig.json
            └── assets/
                ├── ts/
                │   └── pokemon.ts
                └── js/
                    ├── pokemon.js       # compiled from pokemon.ts
                    └── pokemon-grid.js
```

---

## Design Notes

### Optional Q9 — Integrating an alternative API (e.g. DAPI)

The importer is currently coupled to PokéAPI through direct `wp_remote_get` calls inside `import_from_pokeapi()`. To support an alternative API, I would introduce a thin interface layer:

1. **Define a `Pokemon_Data_Provider` interface** with a single method: `fetch( string $identifier ): array`. The returned array is a normalized DTO — the same shape regardless of source — covering name, types, weight, sprites, description, Pokédex entries, and moves.

2. **Create concrete implementations**: `Pokeapi_Provider` (current logic extracted) and `Dapi_Provider` (or any other source). Each class handles its own HTTP calls, response parsing, and field mapping.

3. **Inject the provider** into `import_from_pokeapi()` (or rename it to `import_from_provider( string $identifier, Pokemon_Data_Provider $provider )`). The rest of the import logic — creating the post, setting meta, assigning taxonomy terms, sideloading the image — stays unchanged.

4. **Register the active provider via a filter** (`pokemon_cpt_data_provider`) so it can be swapped from the theme, another plugin, or a test without touching the core class.

This keeps the WordPress layer completely ignorant of which API it's talking to, and makes each provider independently testable with a simple mock.

### Optional Q10 — Handling high traffic and heavy DB usage

As traffic grows, the main bottleneck would be repeated identical queries — the REST list endpoint and the single Pokémon page both hit the database on every request. Steps I would take, roughly in order of cost and impact:

1. **Object cache for meta and term queries.** Enable a persistent object cache (Redis via `wp-redis`, or Memcached). WordPress's internal object cache already deduplicates queries within a single request; a persistent backend extends that across requests. `get_post_meta` and `wp_get_post_terms` are both cache-aware out of the box.

2. **Transient caching on the REST endpoints.** Wrap the `rest_list_pokemon` query in a transient (e.g. 5-minute TTL). The Pokémon list changes rarely — there's no reason to rebuild it on every API call. Invalidate the transient on `save_post_pokemon` and `set_object_terms`.

3. **Full-page caching.** For the single Pokémon template (which is public and largely static), a reverse proxy cache (Nginx `proxy_cache`, Varnish, or a plugin like WP Super Cache) can serve the page without hitting PHP at all for the vast majority of requests.

4. **Read replica for the DB.** If write load is low but read load is high (typical for a content site), point WordPress reads at a replica using HyperDB or a similar drop-in. Writes go to the primary; reads for published content go to the replica.

5. **CDN for images.** Pokémon sprites are static and heavily repeated. Offloading them to a CDN (via Offload Media or similar) removes significant bandwidth and reduces server-side image processing.

The AJAX endpoint (`get_old_pokedex`) fetches only two meta keys by post ID — that query is already very fast and would benefit most from the object cache in step 1.

---

## License

MIT