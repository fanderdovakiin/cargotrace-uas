# CargoTrace

**Global Shipment Visibility & Tracking Platform**

CargoTrace is a Laravel-based web application for managing shipments and monitoring their progress. It supports three user roles: Admin, Logistics Operator, and Customer.

## Main Features

- Role-based login and access control.
- Shipment and carrier management.
- Shipment items, including quantity and weight totals.
- Tracking events and shipment timeline with status-transition validation.
- ETA, delay, and shipment-exception management.
- Shipment map using Leaflet and OpenStreetMap.
- REST API protected with Laravel Sanctum.
- Open-Meteo geocoding search API and current-weather information on shipment details.
- Dashboard and public tracking lookup.

## Technology

- PHP 8.3+
- Laravel
- Blade, Tailwind CSS, JavaScript, and Vite
- MySQL (deployment) / SQLite (automated tests or local use)
- Laravel Sanctum and Laravel HTTP Client
- Leaflet, OpenStreetMap, and Open-Meteo
- PHPUnit

## User Roles

| Role | Main permissions |
|---|---|
| Admin | Manage users and carriers; view and manage application data |
| Logistics Operator | Manage operational shipments, tracking events, and exceptions |
| Customer | View their own shipments, tracking history, map, and related information |

All access restrictions must be enforced on the server, not only by hiding buttons in the interface.

## Requirements

- PHP 8.3 or newer
- Composer
- Node.js and npm
- MySQL or SQLite

## Local Installation

1. Clone the repository and open the project directory.
2. Install PHP dependencies:

   ```bash
   composer install
   ```

3. Copy `.env.example` to `.env` and configure the database connection.
4. Generate the application key:

   ```bash
   php artisan key:generate
   ```

5. Create the configured database, then run migrations and demo seed data on a **new/empty development database**:

   ```bash
   php artisan migrate --seed
   ```

6. Install frontend dependencies and build assets:

   ```bash
   npm ci
   npm run build
   ```

7. Start the local server:

   ```bash
   php artisan serve
   ```

8. Open `http://127.0.0.1:8000` in a browser.

> The project includes a Windows helper script, `JALANKAN-CARGOTRACE.bat`. It assumes PHP is installed at `C:\xampp83\php`. Update that path in the script if your XAMPP/PHP installation is elsewhere. The script is for local Windows use; it is not used by Railway.

> **Seeder caution:** Run `php artisan migrate --seed` only against a new/empty development database. Review `DatabaseSeeder` before re-running it on a database containing data you need to keep.

## Automated Tests

Run the Feature test suite:

```bash
php artisan test --testsuite=Feature
```

**Last verified local result (6 December 2026): 135 passed, 429 assertions, 0 failed.** Re-run the tests against the exact code revision being submitted or deployed if the source code changes.

## API

The REST API is available under `/api`. Protected endpoints use Laravel Sanctum. Examples include:

- `POST /api/login` — obtain an API token.
- `POST /api/logout` — revoke the current token.
- `GET /api/shipments` — list accessible shipments.
- `GET /api/shipments/{shipment}` — view a shipment.
- `POST /api/shipments/{shipment}/trackings` — add a tracking event.
- `GET /api/shipments/{shipment}/weather` — retrieve weather information for an authorized shipment.
- `GET /api/geocoding/search?name=Jakarta` — search for a location (permitted roles only).

Use `Accept: application/json` and `Authorization: Bearer <token>` for protected API requests. See `docs/CargoTrace.postman_collection.json` for the available Postman requests; review it against the current routes before treating it as a complete API specification.

## Configuration and Security

- Keep `.env`, production credentials, and `APP_KEY` out of GitHub.
- Commit `.env.example`, `composer.lock`, and `package-lock.json`.
- Configure production database credentials and `APP_KEY` in the hosting provider's environment-variable settings.
- Set `APP_ENV=production` and `APP_DEBUG=false` in production.
- Keep map and Open-Meteo attribution visible where their services are used.

## Known Limitations

- In-app notifications and audit-log functionality are not included in the current implementation.
- Location create/update UI and a user-facing geocoding form are not included; geocoding search is available through the API.
- Shipment search/filter options are not yet as extensive as the full project brief requests.
- Weather information is supplementary and does not automatically determine shipment delay.

## Credits

- Laravel and Laravel Sanctum
- Leaflet and OpenStreetMap contributors
- Open-Meteo for geocoding and weather data

Retain required third-party attribution and comply with each provider's terms.
