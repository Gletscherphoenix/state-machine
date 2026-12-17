# Contributing

Thanks for helping out. Bug reports, ideas and pull requests are welcome.

## Setup

Requirements: PHP 8.3+ with the `pdo_sqlite` extension, Composer 2.

```bash
git clone <repository-url> state-machine
cd state-machine
composer install
```

There is no `composer.lock` in the repository: as a library, the package is tested against fresh
dependency resolutions (see CI below).

## Checks

| Command               | What it does                                   |
|-----------------------|------------------------------------------------|
| `composer test`       | Pest test suite (Orchestra Testbench, SQLite in memory) |
| `composer lint`       | Fix code style with Pint                       |
| `composer lint:check` | Check code style without changing files        |
| `composer refactor`   | Apply Rector refactorings (run `composer lint` afterwards) |
| `composer refactor:check` | Check for pending Rector refactorings      |
| `composer analyse`    | PHPStan / Larastan, level 10                   |

All checks must pass before a pull request is merged.

Tests live in `tests/Unit` and `tests/Feature`, their models and enums in `tests/Fixtures`, the table in
`tests/database/migrations`.

## Trying it out manually: the workbench

`workbench/` holds a small Laravel app (via [Orchestra Testbench](https://packages.tools/testbench))
that uses the package: an `Order` model with an `OrderStatus` state machine, a page to transition,
force or directly assign states, and a log of the dispatched `StateTransitioned` events.

```bash
composer serve              # builds the workbench (fresh SQLite DB + seed) and serves it
                            # open http://127.0.0.1:8000
composer build              # only rebuild / reset the database
vendor/bin/testbench tinker # REPL inside the workbench app
vendor/bin/testbench migrate:fresh --seeder='Workbench\Database\Seeders\DatabaseSeeder'
```

`vendor/bin/testbench` works like `php artisan` for the workbench app. Its configuration is in
`testbench.yaml`; put personal overrides in `testbench.local.yaml` (git-ignored).

## AI agents (Laravel Boost)

[Laravel Boost](https://laravel.com/docs/boost) is installed as a dev dependency and runs against the
workbench app. `.mcp.json` (Claude Code) and `.codex/config.toml` (Codex) start its MCP server with
`php vendor/bin/testbench boost:mcp`, giving agents documentation search, database schema/queries
and logs of the workbench. Guidelines (`AGENTS.md`) and skills (`.claude/`, `.agents/`) are
generated; refresh them after dependency updates:

```bash
vendor/bin/testbench boost:update
```

Edit `boost.json` to change agents or skills, and `.ai/guidelines/` for this project's own guidelines,
not the generated files.

## CI

Forgejo Actions (`.forgejo/workflows/`) run on pushes to `main` and on pull requests:

- `tests.yml`: Pest on every combination of PHP 8.3, 8.4, 8.5 and Laravel 12 (Testbench 10),
  Laravel 13 (Testbench 11).
- `lint.yml`: Rector, Pint and PHPStan on PHP 8.5.

To reproduce a matrix entry locally:

```bash
composer require --dev "laravel/framework:12.*" "orchestra/testbench:10.*" --no-update
composer update
composer test
git checkout composer.json && composer update   # back to the default
```

## Pull requests

1. Branch off `main` (`feature/...`, `fix/...`).
2. Add or update tests for every behavior change.
3. Update `README.md` for user facing changes and add an entry under `Unreleased` in `CHANGELOG.md`.
4. Make sure `composer test`, `composer refactor:check`, `composer lint:check` and `composer analyse` pass.
5. Open the pull request against `main` and describe what changed and why.

## Code style

- `declare(strict_types=1);` in every file, final classes, strict comparisons (enforced by Pint).
  Classes stay `final`; users extend the package through the extension points listed in the README.
- Pint's `mb_str_functions` rule can swap in `mb_*` functions that only exist on PHP 8.4 or later
  (`mb_trim()`, `mb_ucfirst()`, ...). PHP 8.3 is supported, so check Pint's changes for those.
- The package requires the `illuminate/*` components it uses, not `laravel/framework`. Add the
  component to `require` when you use a new one; Foundation classes and helpers (`app()`, `event()`,
  `Illuminate\Foundation\...`) are not available to users of the components alone.
- Keep the public API small; public methods get a docblock explaining the behavior.
- Supported versions follow the table in the README. Dropping a PHP or Laravel version is a
  breaking change.

## Releases

Versions follow [Semantic Versioning](https://semver.org/) and come from Git tags (`v1.2.3`); the
`version` field is deliberately absent from `composer.json`. Move the `Unreleased` changelog entries
under the new version before tagging.
