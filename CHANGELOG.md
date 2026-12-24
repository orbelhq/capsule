# Changelog

All notable changes to `orbel/capsule` are documented here, following
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and [Semantic Versioning](https://semver.org).

## [Unreleased]

### Changed

- README.md says that the ports are open on this computer only, names the limits that the image of `orbel/php` 3.4 sets,
  and tells how an earlier project gets them. `compose.yaml` is the same as in 3.0.0.

## [3.0.0] - 2026-12-23

The number follows the one of `orbel/framework`, whose 3.0 it needs: there is no 2.x.

### Added

- PostgreSQL and MySQL start with a second database, `orbel_test`, which the tests of the project erase. A volume that
  exists already does not have it: README.md gives the command that creates it.

### Changed

- **Breaking:** requires `orbel/framework` 3.0. A project on 1.2 or 2.x keeps Capsule 1.3.
- **Breaking:** the image is the `Dockerfile` of the project, which `orbel/php` 3.0 holds: `runtime/Dockerfile` is gone.
  A project made from an earlier version copies
  [that one](https://github.com/orbelhq/php/blob/3.x/Dockerfile) to its root.
- **Breaking:** the answer of `--json` holds `database`, a name or `null`, in place of the list `services`.
- `composer check` runs `orbel check`, then `composer audit`.
- The command is `orbel capsule install`, in words like the others.
- `capsule install --with=postgres` or `--with=mysql` writes one setting, `DATABASE_URL`, which follows the service of the
  run, and `DB_PASSWORD`, which the container reads. The `DB_CONNECTION`, `DB_HOST`, `DB_DATABASE` and `DB_USERNAME` of an
  earlier run are no longer read: remove them.

### Removed

- **Breaking:** `--with=redis` and `REDIS_HOST`: nothing in Orbel reads Redis. Add the service to `compose.yaml`
  yourself if your code does.

### Fixed

- `capsule:install --with=postgres,mysql` is refused: `.env` names one database server, so the second one ran unused,
  and both took the port of `DB_PORT`.

## [1.3.1] - 2026-12-22

### Fixed

- `capsule:install --with=mysql` after `--with=postgres` points `.env` to MySQL: `DB_CONNECTION`, `DB_HOST` and
  `REDIS_HOST` follow the services of the run, like `PHP_VERSION`, where they kept `postgres`. A SQLite path in
  `DB_DATABASE` is replaced by `orbel`: it was kept as the name of the server's database.

### Changed

- A `DB_HOST` or `REDIS_HOST` set by hand, such as `db.internal`, is replaced by the name of the container when
  `capsule:install` installs that service.

## [1.3.0] - 2026-12-21

With `orbel/framework` 1.2 or 2.x.

### Changed

- Also installs with `orbel/framework` 2.x (`^1.2 || ^2.0`): `capsule:install` uses only `Command`, `Arguments` and
  `Output`, whose positional calls are the same in 2.0.

## [1.2.0] - 2026-12-21

With `orbel/framework` 1.2.

### Changed

- Requires PHP 8.4 or later and `orbel/framework` `^1.2`. `capsule:install --php` takes `8.4` or `8.5`: the image
  runs the PHP version that the project requires. CI runs on PHP 8.4 and 8.5; the code follows PER Coding Style 3.0.

### Security

- `capsule:install` no longer copies the database password it draws into `.env.example`, a file kept in git: there
  it writes `DB_PASSWORD=` empty, and only `.env` holds the password.

## [1.0.0] - 2026-12-20

The first stable version, with `orbel/framework` 1.0.

### Changed

- Requires `orbel/framework` `^1.0`. `1.x` is the default branch, `main` is `2.x-dev`.

## [0.7.0] - 2026-12-19

### Changed

- Requires `orbel/framework` `^0.7`.

## [0.6.0] - 2026-12-19

### Changed

- Requires `orbel/framework` `^0.6`.

## [0.5.1] - 2026-12-19

### Security

- Every service publishes its port on `127.0.0.1` only: the API, the database and Redis of a prototype are
  no longer reachable from the local network.
- `capsule:install` writes a random `DB_PASSWORD` (32 hex characters) instead of `secret`, and the database
  services refuse to start without one.
- Caddy no longer sends the `Server` header.

## [0.5.0] - 2026-12-19

### Changed

- Requires `orbel/framework` ^0.5.
- The `api` service has a Docker health check on `GET /health`, so `docker compose ps` shows when the API
  answers.

## [0.4.1] - 2026-12-19

### Fixed

- Requires `orbel/framework` ^0.4, so that projects on Orbel 0.4 can install Capsule (0.4.0 still
  required ^0.3).

## [0.4.0] - 2026-12-19

### Changed

- Tagged before the change of its requirement: use 0.4.1.

## [0.3.0] - 2026-12-19

### Changed

- Requires `orbel/framework` ^0.3, so that projects on Orbel 0.3 can install Capsule.

## [0.2.1] - 2026-12-18

### Fixed

- Requires `orbel/framework` ^0.2: the 0.2.0 tag was published on an earlier commit and still required ^0.1.

## [0.2.0] - 2026-12-18

### Added

- `orbel capsule:install --php=8.2|8.3|8.4|8.5 --with=postgres,mysql,redis`: writes `compose.yaml` and the `.env` keys.
- FrankenPHP image in worker mode with `dev` and `prod` targets, PHP version from `PHP_VERSION`.
- PostgreSQL 17, MySQL 8.4 and Redis 7 services.
- Requires `orbel/framework` ^0.2, which runs the commands declared by installed packages.

[Unreleased]: https://github.com/orbelhq/capsule/compare/v3.0.0...HEAD
[3.0.0]: https://github.com/orbelhq/capsule/compare/v1.3.1...v3.0.0
[1.3.1]: https://github.com/orbelhq/capsule/compare/v1.3.0...v1.3.1
[1.3.0]: https://github.com/orbelhq/capsule/compare/v1.2.0...v1.3.0
[1.2.0]: https://github.com/orbelhq/capsule/compare/v1.0.0...v1.2.0
[1.0.0]: https://github.com/orbelhq/capsule/compare/v0.7.0...v1.0.0
[0.7.0]: https://github.com/orbelhq/capsule/compare/v0.6.0...v0.7.0
[0.6.0]: https://github.com/orbelhq/capsule/compare/v0.5.1...v0.6.0
[0.5.1]: https://github.com/orbelhq/capsule/compare/v0.5.0...v0.5.1
[0.5.0]: https://github.com/orbelhq/capsule/compare/v0.4.1...v0.5.0
[0.4.1]: https://github.com/orbelhq/capsule/compare/v0.4.0...v0.4.1
[0.4.0]: https://github.com/orbelhq/capsule/compare/v0.3.0...v0.4.0
[0.3.0]: https://github.com/orbelhq/capsule/compare/v0.2.1...v0.3.0
[0.2.1]: https://github.com/orbelhq/capsule/compare/v0.2.0...v0.2.1
[0.2.0]: https://github.com/orbelhq/capsule/releases/tag/v0.2.0
