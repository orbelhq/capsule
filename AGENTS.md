# AGENTS.md

`orbel/capsule` adds `orbel capsule install` to Orbel projects: it writes `compose.yaml` and the `.env`
keys for the chosen PHP version and database.

## Layout

| Path | Role |
| --- | --- |
| `src/InstallCommand.php` | The `capsule install` command: reads `--php` and `--with`, validates them, writes the files |
| `src/Compose.php` | Builds `compose.yaml`: the `api` stub, then the chosen database and its named volume |
| `src/Environment.php` | Lists the `.env` keys of a PHP version and its database, and writes them in the file |
| `stubs/<service>.yaml` | One compose service per file (`api`, `postgres`, `mysql`), copied as is |
| `runtime/postgres.sql`, `runtime/mysql.sql` | Create the database of the tests, mounted in the service, which runs them on a new volume |
| `tests/InstallCommandTest.php` | Runs the command in a temporary project and reads the written files |

The core finds the command without any code in it: `composer.json` lists the class under `extra.orbel.commands`, and
`orbel` builds it with the project path. The image is not here: the `api` service builds the `Dockerfile` of the
project, which comes with `orbel/php`.

## Add a database

1. Add `stubs/<name>.yaml` with a named volume, and `runtime/<name>.sql`, which creates the database of the tests. The
   name is also the host and the scheme of `DATABASE_URL`.
2. Add the name to `InstallCommand::DATABASES`.
3. Add a test in `tests/`, add the database to the table of `README.md`, then run `composer check`.

## Support a PHP version

1. Add it to `InstallCommand::PHP_VERSIONS` and to the PHP matrix of `.github/workflows/ci.yml`.
2. Check that a `dunglas/frankenphp:1-php<version>` image exists, then update the `--php` row of `README.md`.

## Try a change in a project

In a project created from `orbel/php`, point Composer to your clone, then run the command:

```bash
composer config repositories.capsule path ../capsule
composer require orbel/capsule:@dev --dev
orbel capsule install --with=postgres && orbel up
```

## Rules

- Same rules as the core, applied by `orbel check`: PHPStan max with the rules of Orbel, its style, PHP 8.4.
- Keep it small: no option or service that the core does not use.
- A task is finished only when `composer check` passes. A pull request holds exactly one commit.
