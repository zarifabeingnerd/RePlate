# RePlate

RePlate is a food donation and redistribution platform that connects food donors with recipients through volunteers, reducing food waste and addressing food insecurity through technology.

Restaurants, shops, caterers and households list surplus food. RePlate matches it to nearby recipients, shares it out fairly, arranges volunteer delivery, checks each handover with a QR or six-digit code, and records the impact (meals saved, kg rescued, CO₂e avoided).

One Laravel backend serves both interfaces:

- **Website**: server-rendered pages for all roles
- **Mobile app**: a Flutter app in [`mobile/`](mobile/README.md) that uses the JSON API under `/api/v1`

## User roles

| Role | What they can do |
|---|---|
| **Donor** | List food (single, bulk or repeating), follow requests, confirm handovers, see impact, download certificates |
| **Recipient** | Browse nearby food, request it, follow the delivery, confirm receipt, rate and report |
| **Volunteer** | See new food and delivery tasks nearby, accept deliveries, confirm pickup and delivery, earn points and badges |
| **Admin** | Verify and manage accounts, oversee listings and deliveries, handle reports, send announcements, view analytics and CSR reports |

Volunteers are called `rider` in the code and database.

## Main features

- Location-based matching with maps
- Fair allocation: requests are ranked by need, distance and recent help received, not by who clicks first
- Food-safety checks, automatic expiry and allergen information
- Handover confirmation by QR or six-digit code
- Account verification, in-app notifications, chat, ratings and fraud reports
- Impact tracking and PDF certificates

The full list, with known limitations, is in [docs/FEATURES.md](docs/FEATURES.md).

## Technology

| Part | Used |
|---|---|
| Backend | PHP 8.3+, Laravel 13, Laravel Sanctum (app sign-in tokens), Dompdf, Bacon QR Code |
| Database | MySQL 8 |
| Website | Blade, Bootstrap 5, plain JavaScript, Leaflet with OpenStreetMap, Vite |
| Mobile app | Flutter 3.50, Dart 3.14, Provider, go_router, flutter_map |
| Tests and style | PHPUnit, Laravel Pint, flutter_test, flutter_lints |

## Project structure

```
app/            Backend: controllers, models, services (business rules), policies, notifications
config/         Settings; RePlate's own rules are in config/replate.php
database/       Migrations, factories and demo data
docs/           Architecture, database diagram, features, API, test results
mobile/         Flutter app (Android, iOS and web projects)
public/         Web root and static images
resources/      Website: Blade views, CSS and JavaScript
routes/         web.php (website), api.php (mobile API), console.php (scheduled jobs)
tests/          Backend, website and API tests
```

## Getting started

### Prerequisites

- PHP 8.3 or newer with `pdo_mysql`, `mbstring`, `gd`, `intl` and `zip`
- Composer 2
- Node.js 22.13 or newer, with npm
- MySQL 8
- For the app: Flutter 3.50 or newer. Android also needs the Android SDK and Java 17; iOS needs a Mac with Xcode.

On macOS with Homebrew: `brew install php composer node mysql@8.4 && brew services start mysql@8.4`.

### 1. Install

```bash
git clone <repository-url> replate
cd replate
composer install
npm install
npm run build
```

### 2. Configure the environment

```bash
cp .env.example .env
php artisan key:generate
```

Then edit `.env`. It holds secrets, so Git ignores it; never commit it.

| Variable | Purpose |
|---|---|
| `APP_URL` | Address of the website, `http://localhost:8000` locally |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Your MySQL database and login |
| `MAIL_MAILER` | `log` writes emails to `storage/logs`; set an SMTP mailer to send them |
| `SMS_DRIVER` | `log` writes messages to the log; no SMS provider is included |
| `REPLATE_*` | Business rules such as the claim window and matching radius |

On a public server also set `APP_ENV=production` and `APP_DEBUG=false`.

### 3. Create the database

```bash
mysql -uroot -p -e "CREATE DATABASE replate CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
                    CREATE DATABASE replate_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

php artisan migrate --seed     # tables, categories, badges and demo data
php artisan storage:link       # public addresses for food photos
```

`replate_testing` is only used by the tests.

### 4. Run the backend and website

```bash
php artisan serve              # http://localhost:8000
php artisan schedule:work      # in a second terminal
```

Both are needed. Without the scheduler, requests stay pending and volunteers never get a delivery task. `composer dev` starts both in one terminal, together with Vite and the logs.

### 5. Run the mobile app

With the backend running:

```bash
cd mobile
flutter pub get
flutter run                    # Android emulator or iPhone simulator
```

For a real phone on the same Wi-Fi, start the backend with `php artisan serve --host=0.0.0.0` and run `flutter run --dart-define=API_HOST=http://<computer-ip>:8000`. See [mobile/README.md](mobile/README.md) for builds.

### Demo accounts (password: `password`)

| Role | Email | Notes |
|---|---|---|
| Admin | `admin@replate.test` | Log in at `/admin/login` |
| Donor | `donor@replate.test` | Gulshan Spice House (restaurant) |
| Donor | `grocer@replate.test`, `caterer@replate.test`, `bakery@replate.test` | Grocery, caterer, bakery |
| Recipient | `shelter@replate.test` | Shelter, priority 5, holds a live pickup code |
| Recipient | `ngo@replate.test`, `foodbank@replate.test`, `family@replate.test` | NGOs and an individual |
| Volunteer | `rider@replate.test` | Has a delivery in transit |
| Volunteer | `rider2@replate.test`, `rider3@replate.test` | |
| Pending | `pending.donor@replate.test`, `pending.ngo@replate.test` | Waiting for admin verification |

All organizations in the seed data are fictional. The demo history (about 6 months, 46 donations) is produced by running the real services under simulated time, so every dashboard number comes from real workflow records.

These accounts are for local use only. Never seed demo data on a public server.

## Tests

```bash
php artisan test            # 121 tests, 790 assertions, run against MySQL `replate_testing`
```

`phpunit.xml` points tests at the MySQL database `replate_testing`, so they run on the same engine as production. The suite covers registration and roles, access control, listing creation and food-safety validation, bulk and recurring donations, claim/allocation fairness, capacity, over-allocation and expiry, OTP/QR handover (including lockout), the full rider delivery flow, rewards, messaging, ratings, reports, notifications and SMS, admin operations, CSV export, certificates, a render check of every page for every role, and the mobile API.

The app has its own tests: `cd mobile && flutter test`. What was checked by hand and what was not is in [docs/TESTING.md](docs/TESTING.md).

## Scheduler

| Command | Frequency | Purpose |
|---|---|---|
| `replate:allocate` | every minute | Close ended claim windows and allocate by priority |
| `replate:expire` | every minute | Expire listings and stale claims; fail uncollected allocations (no-shows) and return safe food to the pool |
| `replate:recurring` | every minute | Publish due recurring donations |

In production add one cron entry: `* * * * * php /path/to/artisan schedule:run`.

## Documentation

- [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md): layers, workflows, allocation algorithm, security
- [docs/ER-DIAGRAM.md](docs/ER-DIAGRAM.md): database schema (Mermaid)
- [docs/DESIGN.md](docs/DESIGN.md): design systems, screen checklist, differences from the screenshots
- [docs/MOBILE-API.md](docs/MOBILE-API.md): API for the app, and what is missing
- [docs/TESTING.md](docs/TESTING.md): test results
- [docs/FEATURES.md](docs/FEATURES.md): implemented features, design decisions and known limitations

## Configuration

Business rules (claim window, priority weights, radii, OTP attempts, pickup window, impact factors) are in `config/replate.php`, and each can be overridden from `.env` (see `.env.example`). Impact factors per food category (kg per serving, kg CO₂e per kg, maximum shelf life) are edited by admins under **Food categories**.

Map tiles come from the public OpenStreetMap tile server, which suits development and low traffic. For production, use a tile provider or self-hosted tiles in line with the [OSM tile usage policy](https://operations.osmfoundation.org/policies/tiles/).
