# AGENTS.md

`orbel/capsule` adds `orbel capsule install` to Orbel projects: it writes `compose.yaml` and the `.env`
keys for the chosen PHP version and services.

## Layout

| Path | Role |
| --- | --- |
| `src/InstallCommand.php` | The `capsule install` command: reads `--php` and `--with`, validates them, writes the files |
| `src/Compose.php` | Builds `compose.yaml`: the `api` stub, then each chosen service and its named volume |
| `src/Environment.php` | Lists the `.env` keys of a PHP version and its services, appends the missing ones and points the ones that name a container to this run |
| `stubs/<service>.yaml` | One compose service per file (`api`, `postgres`, `mysql`, `redis`), copied as is |
| `runtime/Dockerfile` | The FrankenPHP image used by the `api` service: targets `dev` and `prod`, version from `PHP_VERSION` |
| `runtime/postgres.sql`, `runtime/mysql.sql` | Create the database of the tests, mounted in the service, which runs them on a new volume |
| `tests/InstallCommandTest.php` | Runs the command in a temporary project and reads the written files |

The core finds the command without any code in it: `composer.json` lists the class under
`extra.orbel.commands`, and `orbel` builds it with the project path. Projects never copy the
Dockerfile: `compose.yaml` points to `vendor/orbel/capsule/runtime/Dockerfile`.

## Add a service

1. Add `stubs/<service>.yaml` with a named volume when it stores data.
2. Add the name to `InstallCommand::SERVICES`, and to `DATABASES` for a database, its keys to `Environment::keys()`,
   and the key that names its container (its host) to `Environment::FOLLOWED`.
3. Add a test in `tests/`, add the service to the table of `README.md`, then run `composer check`.

## Support a PHP version

1. Add it to `InstallCommand::PHP_VERSIONS` and to the PHP matrix of `.github/workflows/ci.yml`.
2. Check that a `dunglas/frankenphp:1-php<version>` image exists, then update the `--php` row of `README.md`.

## Change the image

Extensions, the Caddy configuration and the `dev`/`prod` differences live in `runtime/Dockerfile` only.
Build both targets from a project before opening the pull request:
`docker build -f vendor/orbel/capsule/runtime/Dockerfile --target prod .`

## Try a change in a project

In a project created from `orbel/php`, point Composer to your clone, then run the command:

```bash
composer config repositories.capsule path ../capsule
composer require orbel/capsule:@dev --dev
orbel capsule install --with=postgres && orbel up
```

## Rules

- Same rules as the core: PHPStan max, PER-CS 3.0, a blank line before each block and each exit, PHP 8.4.
- Keep it small: no option or service that nobody uses yet.
- A task is finished only when `composer check` passes. A pull request holds exactly one commit.
