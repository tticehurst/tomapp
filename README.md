<div align="center">

[![Generate ERD](https://github.com/tticehurst/tomapp/actions/workflows/erd.yml/badge.svg)](https://github.com/tticehurst/tomapp/actions/workflows/erd.yml)
&nbsp;
[![Laravel Tests](https://github.com/tticehurst/tomapp/actions/workflows/tests.yml/badge.svg)](https://github.com/tticehurst/tomapp/actions/workflows/tests.yml)
&nbsp;
[![Larastan](https://github.com/tticehurst/tomapp/actions/workflows/larastan.yml/badge.svg)](https://github.com/tticehurst/tomapp/actions/workflows/larastan.yml)

[![Deploy to caprover](https://github.com/tticehurst/tomapp/actions/workflows/deploy.yml/badge.svg)](https://github.com/tticehurst/tomapp/actions/workflows/deploy.yml)
&nbsp;
[![Docker Smoke Test](https://github.com/tticehurst/tomapp/actions/workflows/docker-test.yml/badge.svg)](https://github.com/tticehurst/tomapp/actions/workflows/docker-test.yml)

[![Dependabot Updates](https://github.com/tticehurst/tomapp/actions/workflows/dependabot/dependabot-updates/badge.svg)](https://github.com/tticehurst/tomapp/actions/workflows/dependabot/dependabot-updates)

</div>

---

# ERD

![ERD](graph.png)

# Deploy

To deploy the app pull down the git repo and fill out the fields in the `compose.yaml` file.

Fill out `APP_KEY=` with an app key generated from `php artisan key:generate --show`

Fill out `APP_URL=` with your local machine's IP and the port you specify mapped to port `80`
