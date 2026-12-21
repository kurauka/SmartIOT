# ESP8266 IoT Control Center

A PHP 8.2+ and PostgreSQL cloud dashboard for controlling an ESP8266 NodeMCU onboard LED. The browser only queues commands; the board polls the cloud API, applies a command and reports hardware state. The UI displays only the state reported by the board.

## Requirements

- PHP 8.2+ with `pdo_pgsql` and PostgreSQL 14+
- Docker for containerized deployment
- PlatformIO Core / VS Code PlatformIO extension for firmware
- A Render web service and PostgreSQL database for production

## Local setup

1. Copy `.env.example` to `.env`, set the local PostgreSQL connection values, and ensure `pdo_pgsql` is enabled. PHP loads this local file automatically; deployment environment variables take precedence. CLI migration/account tools securely prompt for a local database password if `DB_PASSWORD` is left blank. The web server cannot prompt, so for local browser sign-in set `DB_PASSWORD` in `.env`.
2. Create the database, then run `php bin/migrate.php`.
3. Create an operator login: `php bin/create-user.php "Admin Name" admin@example.com 'use-a-unique-12-character-password'`.
4. Serve the `public/` directory as the document root, for example with `php -S 127.0.0.1:8080 -t public`.
5. Open `/` and sign in. The default ESP8266-001 inventory entry has no token until configured; add/register a device from Device management and securely save the generated token.

Never commit `.env` or other secrets.

## Docker

Build and run with Docker after supplying PostgreSQL environment variables. The container's Apache document root is `public/`. `DATABASE_URL` can be used instead of discrete DB settings. Run `php bin/migrate.php` in the container against the target database, then create the initial user using `php bin/create-user.php`.

## Render deployment

1. Push this repository to a private or public GitHub repository.
2. Render Dashboard → New → Blueprint, select the repository, and review `render.yaml`.
3. Provision a managed PostgreSQL database in Render and bind its internal connection string to `DATABASE_URL` (recommended). The included Blueprint describes the web service; use Render's managed PostgreSQL rather than a local container database in production.
4. Set `PGSSLMODE=require`. The Blueprint enables `AUTO_MIGRATE=true`, so the idempotent database schema migration runs when the app connects; no Render Shell is required.
5. In the Render web service's Environment settings, add `INITIAL_ADMIN_NAME`, `INITIAL_ADMIN_EMAIL`, and `INITIAL_ADMIN_PASSWORD`. Use a password of at least 12 characters. Save changes to redeploy; the app creates that account only if the email does not already exist. After confirming you can sign in, remove `INITIAL_ADMIN_PASSWORD` from the service environment and save again. Never commit these values.
6. Verify the service's `/health.php` responds `{"status":"ok"}` and sign in at `/`. If health still reports `unavailable`, check that PostgreSQL is active and that `DATABASE_URL` is correctly connected; automatic migrations cannot repair an expired or unreachable database.
7. For GitHub-triggered deployments, open the Render web service settings and create a Deploy Hook. Add its URL in GitHub → Settings → Secrets and variables → Actions as the repository secret `RENDER_DEPLOY_HOOK_URL`. The GitHub Actions workflow validates PHP and requests a Render deployment on pushes to `main`; without this secret, it only runs validation and reports that deployment is not enabled. If Render auto-deploy is already enabled for the connected branch, the hook is optional.
8. Add the device in the dashboard and copy its token once. Configure Wi-Fi, service base URL and token in firmware build flags or a private `secrets.h` excluded from Git.

Render free instances may sleep, delaying polling and command delivery; a paid always-on web service is needed for lower-latency device control. Persistent application records belong in PostgreSQL, never the container filesystem.

## API flow

- Dashboard: `POST /api/command.php`, `GET /api/status.php`, `GET /api/logs.php`
- Device (HTTPS + `Authorization: Bearer <token>`): `GET /api/device-command.php`, `POST /api/device-status.php`, `POST /api/acknowledge.php`
- Dashboard writes require the PHP session and `X-CSRF-Token` from the page meta tag. JSON API responses include suitable HTTP errors. Device tokens are generated once and stored as password hashes with a token-ID lookup index.
- Device online state is derived from a last heartbeat within 90 seconds.

## Firmware configuration

`firmware/` is a PlatformIO Arduino ESP8266 project. Copy `firmware/src/secrets.h.example` to `firmware/src/secrets.h` and set `WIFI_SSID`, `WIFI_PASSWORD`, `API_BASE_URL`, `DEVICE_TOKEN`, `DEVICE_ID`, and `ROOT_CA_PEM`. The actual secrets header is gitignored. Configure the PEM CA certificate that validates the Render HTTPS certificate chain; TLS verification is enforced in firmware. `LED_BUILTIN` is active-low: LOW = ON and HIGH = OFF. Build with `pio run`, upload with `pio run -t upload`, monitor with `pio device monitor`.

## Security notes

- Configure secrets with environment variables; use TLS for public traffic.
- PDO prepared statements, password hashing, CSRF, bearer authentication, and database-backed rate limits are implemented.
- Use unique strong operator passwords and rotate device tokens if exposed.
- Restrict operator access and configure backups on the managed PostgreSQL database.
