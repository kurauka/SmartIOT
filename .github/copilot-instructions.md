# ESP8266 IoT Control Center

- PHP 8.2 application with PostgreSQL via PDO; public document root is `public/`.
- Keep secrets out of the repository. Use `.env` locally and Render environment variables in production.
- Database schema lives in `database/migrations/`; run `php bin/migrate.php` then `php bin/create-user.php`.
- Dashboard UI is plain PHP, CSS, and vanilla JavaScript; preserve hardware-confirmed LED state behavior.
- Firmware project is under `firmware/` and uses PlatformIO with the Arduino ESP8266 framework.
- Validate PHP with `php -l`; firmware builds using PlatformIO (`pio run`).
