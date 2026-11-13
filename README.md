<div align="center">

[![Generate ERD](https://github.com/tticehurst/tomapp/actions/workflows/erd.yml/badge.svg)](https://github.com/tticehurst/tomapp/actions/workflows/erd.yml)
&nbsp;
[![Laravel Tests](https://github.com/tticehurst/tomapp/actions/workflows/tests.yml/badge.svg)](https://github.com/tticehurst/tomapp/actions/workflows/tests.yml)
&nbsp;
[![Audit and Lint](https://github.com/tticehurst/tomapp/actions/workflows/auditlint.yml/badge.svg)](https://github.com/tticehurst/tomapp/actions/workflows/auditlint.yml)
&nbsp;
[![Docker Smoke Test](https://github.com/tticehurst/tomapp/actions/workflows/docker-test.yml/badge.svg)](https://github.com/tticehurst/tomapp/actions/workflows/docker-test.yml)

[![Dependabot Updates](https://github.com/tticehurst/tomapp/actions/workflows/dependabot/dependabot-updates/badge.svg)](https://github.com/tticehurst/tomapp/actions/workflows/dependabot/dependabot-updates)

</div>

---

# Tomapp

Tomapp is a Laravel application for managing rooms, users, permissions, LDAP
connections, reports, and administrative activity.

## Documentation

This branch contains the Sphinx documentation source in `docs/`.

Build the HTML documentation with:

```sh
sphinx-build -b html docs docs/_build/html
```

Open `docs/_build/html/index.html` after the build completes.

## Deploy

To deploy the app, pull down the repository and fill out the fields in
`compose.yaml`.

Set `APP_KEY` to a value generated with:

```sh
php artisan key:generate --show
```

Set `APP_URL` to the host address and port used to access the application.

![ERD](graph.png)
