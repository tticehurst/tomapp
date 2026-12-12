# tomapp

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

tomapp is a Laravel application for managing LDAP-backed users and rooms. It provides a role-based administration interface, LDAP directory integration, room assignments, activity logging, and PDF/CSV reports.

## Features

- **LDAP authentication and directory integration** for Active Directory and OpenLDAP
- **First-run setup** that verifies the LDAP connection and creates the initial administrator
- **User administration** with search, role management, account deletion, and room assignments
- **Room synchronization** from LDAP, scheduled hourly
- **Role and permission management** backed by Spatie Laravel Permission
- **Activity logs** for administrative and application actions
- **Reports** with role or permission-based access and PDF/CSV export
- **Redis-backed cache, sessions, and queues** in the production Docker stack
- **Scheduled LDAP health checks** every five minutes
- **Unit, feature, browser, visual, and Docker smoke testing**

## Technology

| Area | Technology |
| --- | --- |
| Application | PHP 8.4+, Laravel 13 |
| Web server | FrankenPHP / Laravel Octane |
| Frontend | Blade, Alpine.js, Tailwind CSS, daisyUI, Vite |
| Database | SQLite by default |
| Cache/session/queue | Redis in Docker; configurable for local development |
| Directory | LDAP via LDAPRecord |
| Authorization | Spatie Laravel Permission |
| Reports | tc-lib-pdf and Simple Excel |
| Tests | Pest, PHPUnit, Pest Browser, and Playwright |

## Requirements

### Docker deployment

- Docker Engine or Docker Desktop
- Docker Compose

### Local development

- PHP 8.4 or newer
- Composer
- Node.js 24 and pnpm 10
- SQLite support for PHP
- Docker (for the mock LDAP server and full test suite)
- `ldap-utils` for LDAP test commands

## Quick start with Docker

The default Compose stack runs tomapp on `http://localhost:5444`, with Redis and a persistent SQLite database.

1. Clone the repository:

   ```bash
   git clone https://github.com/tticehurst/tomapp.git
   cd tomapp
   ```

2. Create the deployment environment file and application key:

   ```bash
   mkdir -p docker_data
   cp .env.production docker_data/.env
   php -r 'echo "base64:".base64_encode(random_bytes(32)).PHP_EOL;'
   ```

   Add the generated value to `.env` in the repository root:

   ```dotenv
   APP_KEY=base64:...
   APP_URL=http://localhost:5444
   ```

   > Generate a unique key for each deployment. Never reuse development or production keys.

3. Build and start the stack:

   ```bash
   docker compose up -d --build
   ```

4. Open `http://localhost:5444`.

On startup, the container runs migrations, caches configuration/routes/views/events, synchronizes configured roles and permissions, and starts Laravel Octane. The scheduler container:

- checks LDAP connectivity every five minutes
- imports or updates LDAP rooms hourly

### Persistent data

Docker stores the application database and runtime environment under `docker_data/`:

```text
docker_data/
├── database.sqlite
└── .env
```

Keep `docker_data/` on persistent storage and include it in backups along with the application environment file.

### Docker operations

```bash
# View service status
docker compose ps

# Follow application logs
docker compose logs -f app

# Open an application shell
docker compose exec app sh

# Restart the stack
docker compose restart

# Stop the stack
docker compose down
```

## Local development

1. Install dependencies:

   ```bash
   composer install
   pnpm install
   ```

2. Create your local environment and database:

   ```bash
   cp .env.development .env
   mkdir -p database
   touch database/database.sqlite
   php artisan key:generate
   php artisan migrate
   php artisan tomapp:sync-permissions-and-roles
   ```

3. Start the full development processes:

   ```bash
   composer dev
   ```

   This runs the Laravel server, queue listener, Pail log viewer, and Vite development server. Alternatively, run `php artisan serve` and `pnpm dev` in separate terminals.

4. Open `http://localhost:8000` and complete first-run setup.

## First-run setup

The setup page creates the initial administrator account and saves the LDAP directory configuration. A single LDAPS or StartTLS connection mode must be selected.

Required LDAP details are:

- Server address
- Port
- Base/domain DN
- Bind username
- Bind password
- Directory type (Active Directory or OpenLDAP)
- LDAPS or StartTLS, with optional certificate verification disabled for trusted test environments

Only continue if the setup connection test succeeds. LDAP credentials are stored in the local database by the application.

## Configuration

### Environment

The two tracked environment templates are:

- `.env.development` for local development
- `.env.production` for containers

Important settings include:

| Variable | Purpose |
| --- | --- |
| `APP_URL` | Public application URL |
| `APP_KEY` | Laravel encryption key |
| `APP_ENV` / `APP_DEBUG` | Runtime environment and debug mode |
| `DB_CONNECTION` / `DB_DATABASE` | SQLite or other Laravel database configuration |
| `SESSION_DRIVER` | Session storage |
| `CACHE_STORE` | Cache storage |
| `QUEUE_CONNECTION` | Queue backend |
| `REDIS_HOST` / `REDIS_PORT` | Redis connection used by Docker |
| `MAIL_*` | Optional application mail configuration |

Debug routes under `/debug/*` are registered only while `APP_ENV=local`. Do not enable them in production.

### Roles and permissions

Edit `config/permissions.php` to change role and permission definitions. Synchronize them with:

```bash
php artisan tomapp:sync-permissions-and-roles
```

The default configuration provides:

- `admin`: all configured permissions
- `lecturer`: report access and lecturer-specific room/student reports

The synchronization command is idempotent and prunes roles and permissions no longer present in configuration unless `--no-prune` is supplied.

### Reports

Report definitions live in `config/reports.php`. Report generators live under `app/Reports/ReportDocuments/`, with PDF and CSV renderers in `app/Services/`.

Reports can be available to:

- all authenticated users
- users with a configured role
- users with a configured permission
- administrators (which receive report access through the admin role)

## Scheduled and maintenance commands

| Command | Purpose | Docker schedule |
| --- | --- | --- |
| `php artisan tomapp:check-connection` | Verify the configured LDAP connection | Every 5 minutes |
| `php artisan tomapp:import-ldap-rooms` | Import and update rooms from LDAP | Hourly |
| `php artisan tomapp:sync-permissions-and-roles` | Synchronize authorization configuration | At container startup |
| `php artisan migrate --force` | Apply database migrations | At container startup |

Run the LDAP room import manually:

```bash
php artisan tomapp:import-ldap-rooms
```

## Testing

The test commands start a mock LDAP server in Docker and stop it afterward.

```bash
# Unit and feature tests
composer test

# Browser and visual tests
composer test-browser

# Browser tests with a visible browser
composer test-browser:watch

# PHP static analysis
composer stan

# Pint formatting check
composer pint

# Dependency audit
composer audit
```

Browser tests run in Chromium and Firefox in CI. Visual baselines are stored as test artifacts. A pull request labelled `visual-changes-approved` regenerates visual snapshots instead of comparing against the master baseline.

## Database and ERD

The SQLite database is created through Laravel migrations. The entity relationship diagram is maintained in `graph.png` and generated through the `Generate ERD` GitHub Actions workflow.

The diagram below is included in the repository:

![tomapp entity relationship diagram](graph.png)

## Security

- Keep `APP_KEY` secret and stable for a deployment.
- Use LDAPS or StartTLS in production.
- Keep certificate verification enabled unless there is a well-understood test requirement to disable it.
- Restrict access to the LDAP service account and review its directory permissions.
- Back up `docker_data/database.sqlite` and `docker_data/.env`.
- Do not expose the `/debug/*` routes or Laravel debug output in production.
- Review `config/permissions.php` before deploying new roles or permissions.

## CI

GitHub Actions runs:

- unit and feature tests
- Chromium and Firefox browser tests
- visual snapshot comparison
- Composer dependency audit
- Laravel Pint
- Larastan
- Docker image build and HTTP smoke test
- entity relationship diagram generation

## Contributing

1. Create a feature branch from `master`.
2. Make focused changes and add or update Pest coverage.
3. Run `composer pint`, `composer stan`, and the relevant test suite.
4. Open a pull request and include any intentional visual snapshot changes in the description.
