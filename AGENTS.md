# AGENTS.md

`orbel/capsule` adds `orbel capsule:install` to Orbel projects: it writes `compose.yaml` and the `.env`
keys for the chosen PHP version and services.

## Layout

- `runtime/Dockerfile`: the FrankenPHP image, targets `dev` and `prod`, version from `PHP_VERSION`.
- `stubs/*.yaml`: one compose service per file (`api`, `postgres`, `mysql`, `redis`).
- `src/InstallCommand.php`: the command, declared in `composer.json` under `extra.orbel.commands`.
- `src/Compose.php` builds `compose.yaml`; `src/Environment.php` merges the `.env` keys.

## Add a service

1. Add `stubs/<service>.yaml` with a named volume when it stores data.
2. Add the name to `InstallCommand::SERVICES` and its keys to `Environment::keys()`.
3. Add a test in `tests/`, then run `composer check`.

## Rules

- Same rules as the core: PHPStan max, PER-CS 2.0, a blank line before each block and each exit, PHP 8.2.
- Keep it small: no option or service that nobody uses yet.
- A task is finished only when `composer check` passes. A pull request holds exactly one commit.
