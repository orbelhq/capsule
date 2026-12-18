# Contributing to Orbel Capsule

The rules, the branch model and the review process are those of the core: read
[its contributing guide](https://github.com/orbelhq/php-framework/blob/0.x/CONTRIBUTING.md).
Issues are open on the core only: mention that Capsule is concerned.

```bash
git clone https://github.com/<you>/capsule.git && cd capsule
git remote add upstream https://github.com/orbelhq/capsule.git
git switch -c fix/redis-port upstream/0.x
composer install && composer check
git commit -s -m "fix(redis): expose the port from REDIS_PORT"
git push -u origin fix/redis-port
```

A pull request targets `0.x`, holds exactly one commit, passes `composer check` and the CI, and is merged
after the approval of the maintainer named in `.github/CODEOWNERS`.
