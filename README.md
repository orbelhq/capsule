# Orbel Capsule

Docker environment for [Orbel](https://github.com/orbelhq/php-framework) projects. Pick the PHP version,
add PostgreSQL, MySQL or Redis, and start everything with one command. Docker is the only requirement.

## Install

```bash
composer require orbel/capsule --dev
./orbel capsule:install --php=8.4 --with=postgres,redis
./orbel up
```

The API answers on http://localhost:8000.

## What `capsule:install` does

- Writes `compose.yaml`: the `api` service (FrankenPHP in worker mode, code mounted, workers restarted on
  every change) and the services named in `--with`.
- Adds the matching keys to `.env` and `.env.example` (`PHP_VERSION`, `DB_*`, `REDIS_HOST`) without touching
  the others.

| Option | Values | Default |
| --- | --- | --- |
| `--php` | `8.2`, `8.3`, `8.4`, `8.5` | `8.4` |
| `--with` | `postgres`, `mysql`, `redis`, comma separated | none |
| `--json` | machine readable output | off |

Run the command again to change the services; `compose.yaml` is rewritten.

## Change the PHP version

Set `PHP_VERSION` in `.env`, then rebuild:

```bash
docker compose build api && ./orbel up
```

## Production image

The same Dockerfile has a `prod` target: dependencies without dev tools, optimised autoloader, no root user.

```bash
docker build -f vendor/orbel/capsule/runtime/Dockerfile --target prod --build-arg PHP_VERSION=8.4 -t my-api .
```

## Contributing

Read [CONTRIBUTING.md](CONTRIBUTING.md). Issues are open on
[orbelhq/php-framework](https://github.com/orbelhq/php-framework/issues).

## License

MIT
