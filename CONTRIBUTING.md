# Contributing to Orbel Capsule

The rules, the branch model and the review process are those of the core: read
[its contributing guide](https://github.com/orbelhq/php-framework/blob/3.x/CONTRIBUTING.md).
Issues are open on the core only: mention that Capsule is concerned.

[AGENTS.md](AGENTS.md) maps the code and gives the steps to add a database, support a PHP version
and try a change in a real project.

```bash
git clone https://github.com/<you>/capsule.git && cd capsule
git remote add upstream https://github.com/orbelhq/capsule.git
git switch -c fix/mysql-port upstream/3.x
composer install && composer check
git commit -s -m "fix(mysql): expose the port from DB_PORT"
git push -u origin fix/mysql-port
```

A pull request targets `3.x`, holds exactly one commit, passes `composer check` and the CI, and is merged
after the approval of the maintainer named in `.github/CODEOWNERS`.
