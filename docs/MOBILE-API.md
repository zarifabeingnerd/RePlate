# Mobile API

JSON API for the Flutter app, under `/api/v1`. It adds no business rules: controllers in
`app/Http/Controllers/Api` call the same services, policies and validation as the website.

## Added to the backend

- `laravel/sanctum` for sign-in tokens, and its one table, `personal_access_tokens`.
- `routes/api.php`, API controllers, JSON resources, and `ForceJsonResponse` middleware.
- `User` now has API tokens. They are deleted when the password changes or the account is deleted.

Website routes, pages and existing tables are unchanged.

## Conventions

- Send `Accept: application/json` and `Authorization: Bearer <token>`.
- Success: `{ "data": …, "message": …, "meta": … }`. Lists with pages carry `meta`.
- Errors: 401 not signed in, 403 not allowed, 404 not found, 422 invalid (`errors` per field), 429 too many attempts.
- Times are ISO 8601 with an offset.
- Tokens last 30 days (`REPLATE_TOKEN_MINUTES`).

## Endpoints

| Area | Endpoints |
|---|---|
| Start | `GET meta` · `POST auth/login`, `auth/register`, `auth/forgot-password`, `auth/logout` · `PUT auth/password` · `GET me` |
| Account | `GET/POST account/verification` · `PATCH profile`, `profile/settings` · `DELETE profile` · `GET badges` |
| Notifications | `GET notifications`, `notifications/unread` · `POST notifications/read-all`, `notifications/{id}/read` |
| Handover | `GET allocations/{id}` · `GET/POST allocations/{id}/messages` · `POST allocations/{id}/ratings` · `GET/POST handover/{token}` |
| Reports | `GET/POST reports` |
| Donor | `GET donor/home` · `GET/POST donor/listings` · `POST donor/listings/bulk` · `GET/PUT donor/listings/{id}` · `POST …/cancel`, `…/allocate` · `donor/recurring` (list, create, update, delete, toggle) · `GET donor/handovers` · `POST donor/handovers/{id}/confirm` · `GET donor/impact` · `POST donor/certificates` · `GET donor/certificates/{id}/download` |
| Recipient | `GET recipient/home`, `recipient/food`, `recipient/food/{id}` · `POST recipient/food/{id}/claim` · `GET recipient/claims` · `POST recipient/claims/{id}/cancel` |
| Volunteer | `GET rider/home` (`food`: claimable listings nearby; `available`: open delivery tasks) · `POST rider/availability` · `GET rider/tasks/history`, `rider/tasks/{id}` · `POST rider/tasks/{id}/accept`, `reject`, `pickup`, `deliver` |
| Administrator | `GET admin/overview`, `admin/users`, `admin/users/{id}` · `POST admin/users/{id}/approve`, `reject`, `suspend`, `reinstate` · `GET admin/verifications/{id}/document` · `GET admin/listings`, `admin/deliveries`, `admin/reports`, `admin/announcements` · `POST admin/listings/{id}/cancel`, `admin/deliveries/{id}/cancel`, `admin/announcements` · `PATCH admin/reports/{id}` |

`php artisan route:list --path=api` prints the exact list.

## Missing endpoints

These were not added, because they need new tables or rules.

| Feature | What it needs |
|---|---|
| Push notifications when the app is closed | A device token table, a Firebase account and a push channel. Today the app checks every 30 seconds while open. |
| Emergency food request | A table, matching rules and a donor-side answer. |
| Live volunteer position on the map | Regular position updates. The map shows pickup and drop-off, and the status steps update by themselves. |

Website only: food categories, changing a role, CSV exports and listing disputes.
