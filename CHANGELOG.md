# Changelog

All notable changes to `orbel/capsule` are documented here, following
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and [Semantic Versioning](https://semver.org).

## [Unreleased]

### Added

- `orbel capsule:install --php=8.2|8.3|8.4|8.5 --with=postgres,mysql,redis`: writes `compose.yaml` and the `.env` keys.
- FrankenPHP image in worker mode with `dev` and `prod` targets, PHP version from `PHP_VERSION`.
- PostgreSQL 17, MySQL 8.4 and Redis 7 services.
