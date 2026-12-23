<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset=".github/art/orbel-logotype-reverse.svg">
    <img src=".github/art/orbel-logotype.svg" alt="Orbel" width="260">
  </picture>
</p>

<p align="center"><strong>Production APIs, domain by domain.</strong></p>

<p align="center">
  <a href="https://github.com/orbelhq/capsule/actions/workflows/ci.yml"><img src="https://github.com/orbelhq/capsule/actions/workflows/ci.yml/badge.svg" alt="CI"></a>
  <a href="https://packagist.org/packages/orbel/capsule"><img src="https://img.shields.io/packagist/v/orbel/capsule" alt="Latest version"></a>
  <a href="LICENSE"><img src="https://img.shields.io/badge/license-MIT-blue" alt="License"></a>
</p>

## About Capsule

Capsule is the Docker environment of [Orbel](https://github.com/orbelhq/php-framework) projects.
One command picks your PHP version and adds the services you need, such as PostgreSQL, MySQL or Redis.
Docker is the only thing to install on your machine. The guide is on
[orbelhq.com](https://orbelhq.com/php/2.x/docker).

## Getting Started

Install Capsule in your project, describe your environment, then start it:

```bash
composer require orbel/capsule --dev
orbel capsule install --php=8.4 --with=postgres,redis
orbel up
```

Your API answers on http://localhost:8000.

## What `capsule install` Does

- It writes `compose.yaml` with the `api` service, FrankenPHP in worker mode with your code mounted and
  reloaded on every change, plus the services you asked for.
- It adds the matching keys to `.env` and `.env.example`: `PHP_VERSION`, `DATABASE_URL` and `DB_PASSWORD` for a database,
  `REDIS_HOST` for Redis. `PHP_VERSION`, `DATABASE_URL` and `REDIS_HOST` follow the services of this run. The keys of a
  service you no longer ask for stay: remove them yourself. Your password and your other keys stay as they are, and
  `.env.example` never holds the password.

| Option | Values | Default |
| --- | --- | --- |
| `--php` | `8.4`, `8.5` | `8.4` |
| `--with` | `postgres` or `mysql`, and `redis`, separated by commas | none |
| `--json` | Machine-readable output | off |

Run the command again at any time to change the services: `compose.yaml` is written again.

## Services

| Service | Image | Connection from the API |
| --- | --- | --- |
| PostgreSQL | `postgres:17-alpine` | host `postgres`, port 5432 |
| MySQL | `mysql:8.4` | host `mysql`, port 3306 |
| Redis | `redis:7-alpine` | host `redis`, port 6379 |

Data is kept in Docker volumes, so it survives a restart. The host `postgres` or `mysql` is known inside the containers
only, so create the tables from there: `docker compose exec api php orbel migrate`.

### The database of the tests

A new volume of PostgreSQL or MySQL holds two databases: `orbel`, for the API, and `orbel_test`, which `orbel check` erases
before each test. Run the tests from the container: `docker compose exec api php orbel check`.

A volume that an older Capsule created has only the first one. Add the other, once:

```bash
docker compose exec -T postgres psql -U orbel < vendor/orbel/capsule/runtime/postgres.sql
docker compose exec -T mysql sh -c 'mysql -p"$MYSQL_ROOT_PASSWORD"' < vendor/orbel/capsule/runtime/mysql.sql
```

## Changing the PHP Version

Set `PHP_VERSION` in `.env`, then rebuild the image:

```bash
docker compose build api
orbel up
```

## Production Image

The same Dockerfile has a `prod` target: no development tools, an optimised autoloader and no root user.

```bash
docker build -f vendor/orbel/capsule/runtime/Dockerfile --target prod --build-arg PHP_VERSION=8.4 -t my-api .
```

## Contributing

Thank you for considering contributing to Orbel! Read the [contribution guide](CONTRIBUTING.md). Questions, bugs and
ideas go to the [issues of php-framework](https://github.com/orbelhq/php-framework/issues), whatever the tool.

## Code of Conduct

To keep the Orbel community welcoming to all, please read and respect the
[Code of Conduct](https://github.com/orbelhq/.github/blob/main/CODE_OF_CONDUCT.md).

## Security Vulnerabilities

Please do not open a public issue for a security problem: follow the
[security policy](https://github.com/orbelhq/php-framework/security/policy).

## License

Orbel is open source software licensed under the [MIT license](LICENSE).
