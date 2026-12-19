# AGENTS.md

Instructions for AI coding agents in the EonX easy-monorepo. This file lists only the facts that the code does not show.

## Repository

- This is a monorepo of PHP packages. Each package is in `packages/<PackageName>/` (for example `packages/EasyUtils/`).
- Every push to `master` splits each package into its own repository (`https://github.com/eonx-com/easy-*`).
- `master` is the current major version. `6.x` is the maintenance branch of the previous major version. A fix for both versions needs a second PR into `6.x`.
- Package layout: `src/` (code), `bundle/` (Symfony integration), `laravel/` (Laravel integration), `tests/`, `docs/` and `readme.md`. Not all packages have all folders.
- The architecture rules for packages, folders and class names are in [.github/CONTRIBUTING.md](.github/CONTRIBUTING.md). Read them before you add or move a class.

## Setup

Run `composer install` in two places before you run any check or test:

```bash
composer install
composer install --working-dir=quality
```

- Install the PHP extensions that CI uses: `pdo_sqlite`, `openswoole` and `pkcs11`. Without them, `check-phpstan-latest` and `check-phpstan-lowest` fail.
- Use GNU Make 4 or later. The `make` of macOS is too old for `make check-all`. On macOS, install GNU Make with `brew install make` and run `gmake`.
- Run all commands on the host from the repository root. The repository has no Docker setup.

## Make targets

| Command | What it does |
|---------|--------------|
| `make check-all` | Runs `check-composer`, `check-ecs`, `check-monorepo`, `check-phpstan-latest`, `check-rector`, `check-packages-architecture` and `check-security`. |
| `make check-ecs` | Checks the coding standard with ECS (`quality/ecs.php`). |
| `make check-phpstan-latest` | Runs PHPStan with `quality/phpstan.latest.neon`. |
| `make check-phpstan-lowest` | Runs PHPStan with `quality/phpstan.lowest.neon`. |
| `make check-rector` | Runs Rector in dry-run mode (`quality/rector.php`). |
| `make check-packages-architecture` | Runs the `Architecture` test suite of `quality/phpunit.xml`. |
| `make check-composer` | Validates `composer.json`. |
| `make check-monorepo` | Validates the monorepo with monorepo-builder. |
| `make check-security` | Checks the packages for known vulnerabilities with `composer audit`. |
| `make fix-ecs` | Fixes the ECS issues. |
| `make fix-rector` | Applies the Rector changes. |
| `make test` | Runs `bin/run_tests.sh`. The script runs `vendor/bin/phpunit` once for each package that has a `tests` folder. |
| `make test-package package=<PackageName>` | Runs `vendor/bin/phpunit packages/<PackageName>/tests`. |
| `make merge` | Builds the root `composer.json` (`require`, `autoload`) from the `composer.json` of each package. |

## Rules for code

- Write the Symfony and Laravel configuration of packages in PHP files, not in YAML.
- After you change the `composer.json` of a package, run `make merge`. CI does not find a dependency or autoload entry that is missing from the root `composer.json`.
- Do not use `\assert()`.
- Write tests in the Arrange-Act-Assert pattern. Put one blank line between the sections. Do not add comments to mark the sections.
- Do not change the coverage exclusions in `phpunit.xml`.
- Remove unused code.
- Debug only against an isolated test database. Remove the data that you add.
- Suppress a warning only when you give the reason in the suppression. Never weaken the quality configs in `quality/`.

## Before you finish

For PHP changes, run these commands. Run the tests for each package that you changed. CI runs them with `--fail-on-deprecation`. Both commands must pass. If a check does not finish, say which one.

```bash
make check-all
vendor/bin/phpunit --fail-on-deprecation packages/<PackageName>/tests
```

## Pull requests

- PR title: `[<PackageName>] <Title>`. Use `[Monorepo]` for changes in the root.
- Make one PR for each package. A change that is the same in many packages (for example a docs or dependency update) can be one PR with the `[Monorepo]` title.
- The PR must pass the checks before the merge.

## Rules for docs

- Each `readme.md` and `docs/*.md` file starts with a `---eonx_docs---` front matter block. Keep it.
- Do not link to a doc that has `ignore: true` in its front matter. The file is on GitHub, but the docs site does not publish it.
- Each package `readme.md` has a `## Features` list with one line for each module. When you add, remove or change a module, update the list in the same PR.
- In a package, write links to files of the same package relative to the file that holds the link, and never link out of the package folder. The release splits each package into its own repository.
- Link to another package with its `https://github.com/eonx-com/easy-*` URL. Do not use a relative path out of the package.
- Never edit the root `readme.md` between `<!-- monorepo-packages -->` and `<!-- end-monorepo-packages -->`. The release generates that list from the `description` of each package `composer.json`.
- The [packages.eonx.com](https://github.com/eonx-com/packages.eonx.com) project builds the docs site `packages.eonx.com` from the `readme.md` file and the `docs/` folder of each package. The site shows released versions only.
- The site renders raw HTML only for these tags: `br`, `p`, `div`, `h1`, `details` and `summary`. It keeps only the `align` and `style` attributes. `align` accepts `left`, `center`, `right` and `justify`. `style` accepts only the `display` and `text-align` properties with values containing lowercase letters and hyphens.
- The site does not run Vue `{{ }}` expressions. File includes are off.
- The site loads images only from `https:` URLs.
