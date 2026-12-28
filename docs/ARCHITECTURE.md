# RePlate architecture

## Layers

```
routes/web.php            Route groups per role: auth → active → role:<name>
routes/api.php            Same groups under /api/v1, with Sanctum tokens
app/Http/Middleware       EnsureRole (role:…), EnsureAccountActive (active)
app/Http/Controllers      Thin: validate → authorize → call a service → respond
  Donor/ Recipient/ Rider/ Admin/   one folder per module
  Api/                    JSON versions for the mobile app, same services
app/Http/Requests         ListingRequest (food-safety validation), ProfileUpdateRequest
app/Policies              FoodListingPolicy, AllocationPolicy, DeliveryTaskPolicy
app/Services              All business logic (below)
app/Models + app/Enums    Eloquent models, string-backed enums with labels
app/Notifications         Database notifications plus an optional SMS channel
resources/views           Blade: layouts, components, one folder per module
resources/js/app.js       Leaflet maps, location picker, countdowns, polling
mobile/                   Flutter app (see mobile/README.md)
```

Business-rule violations throw `App\Exceptions\DomainRuleException`. `bootstrap/app.php` renders it as a flash error for web requests or as JSON 422 for AJAX, so controllers don't need try/catch.

## Services

| Service | Responsibility |
|---|---|
| `RegistrationService` | Account, role profile and organization; new accounts start pending |
| `AccountService` | Approve, reject, suspend and reinstate (suspending withdraws live listings and tasks) |
| `ListingService` | Create, bulk-create, edit (before allocation) and cancel listings; derives weight and meals; sets the claim window |
| `MatchingService` | Nearby listings with filters; ranks recipients for a listing; priority score; capacity |
| `AllocationService` | Claims, fair-window allocation, instant allocation, cancellation and release |
| `OtpService` | Issue and verify handover codes; QR SVG |
| `HandoverService` | Entry point for typed or scanned confirmations |
| `DeliveryService` | Rider task lifecycle: open → accepted → picked_up → delivered |
| `CompletionService` | Impact snapshot, listing closure, rewards trigger |
| `ExpiryService` | Auto-expiry of listings, claims and overdue allocations |
| `RecurringDonationService` | Next-run calculation and publishing due templates |
| `RewardService` | Rider points; badge evaluation for riders and donors |
| `ImpactService` | Every dashboard and analytics number |
| `CertificateService` | Verifiable PDF impact certificates |
| `MessagingService` | Per-donation conversation |
| `DonationEventLogger` | Audit trail |

## Core workflow

```mermaid
sequenceDiagram
    participant D as Donor
    participant S as RePlate
    participant R as Recipient
    participant V as Rider
    D->>S: Create listing (expiry, storage, location, photos)
    S->>R: Notify best-matched nearby recipients
    S-->>V: Shown as new food nearby (read only)
    R->>S: Claim quantity (one tap)
    alt inside claim window
        S-->>R: Pending; ranked when the window closes
    else urgent or window closed
        S-->>R: Allocated instantly
    end
    S->>R: Allocation + pickup code (QR/OTP)
    alt self-pickup
        R->>D: Show QR / code
        D->>S: Verify code → completed
    else rider delivery
        S->>V: Task broadcast to available riders in range
        V->>S: Accept
        D->>V: Show donor's pickup code
        V->>S: Verify → in transit
        R->>V: Show delivery code
        V->>S: Verify → delivered → completed, points and badges
    end
    S->>D: Impact recorded (meals, kg, CO₂e), rating prompt
```

## Fair allocation

1. **Claim window.** A new listing collects requests for `claim_window_minutes` (default 10) so the fastest clicker doesn't automatically win. Listings expiring within `urgent_threshold_minutes` (default 120) skip the window, because speed matters more there.
2. **Validation at request time**, under a row lock on the listing: claimable status, not expired, positive remaining quantity, no existing claim by this recipient, quantity ≤ remaining, and the request (converted to meals) ≤ the recipient's remaining **daily capacity**.
3. **Priority score** (0–100) when the window closes:
   - priority level (1–5, set by admins at verification): weight 30
   - distance (closer is better, within the match radius): weight 25
   - fairness, `1 / (1 + meals received in the last 7 days ÷ daily capacity)`: weight 30
   - waiting, the share of the window elapsed before the request (earlier is higher; near-simultaneous requests score about the same): weight 15
4. **Greedy allocation** in score order. Each grant is `min(requested, remaining, capacity left)`. Claims left with nothing are rejected, and the recipient is told why.
5. **No over-allocation.** Every quantity change runs in a transaction holding `SELECT … FOR UPDATE` on the listing row, and the `(listing, recipient)` unique key stops duplicate claims.
6. **No-shows.** Allocations not collected by `pickup_deadline`, which is never later than food expiry, fail automatically. Their quantity returns to the listing if the food is still safe.

## Handover verification (QR/OTP)

| Step | Code holder | Verifier |
|---|---|---|
| Self-pickup | Recipient | Donor |
| Rider pickup | Donor | Assigned rider |
| Rider delivery | Recipient | Assigned rider |

Codes are six digits from `random_int`, encrypted at rest and compared with `hash_equals`. They expire at the pickup deadline plus a grace period and lock after five wrong attempts. The attempt counter is committed before the error is raised, so it can't be rolled back. The QR encodes `/handover/{token}`. Scanning it as the right counterpart opens a one-tap confirmation that runs the same checks as typing the code. Verification endpoints are rate-limited (`throttle:otp`).

## Real-time behaviour

The proposal's stack has no WebSocket server, so "real-time" uses:
- instant server-side matching and notifications when listings, claims and statuses change;
- light polling: notification bell every 20 s, chat every 8 s, allocation status every 15 s (the page reloads on change), browse map every 30 s, volunteer home and task pages every 15 s (only the changed part is replaced);
- client-side countdowns for expiry, claim windows and pickup deadlines;
- scheduler jobs every minute for window closing and expiry.

The polling endpoints (`/live/...`) return JSON. They could later be swapped for Laravel Reverb broadcasting without changing the services.

## Notifications and SMS

Every notification extends `ReplateNotification` (title, body, URL, icon) and is stored in the `notifications` table. Important events (allocation, new task, cancellations, account status, nearby food) also go to `SmsChannel` when the user opts in and has a phone number. `SmsChannel` sends through the `App\Contracts\SmsGateway` interface. The shipped `LogSmsGateway` writes to the log; a Bangladeshi SMS aggregator can be plugged in by implementing the interface (see `AppServiceProvider`).

## Security

- Breeze session auth: bcrypt hashing, session regeneration on login, CSRF on every form, login throttling.
- Mobile sign-in uses Sanctum bearer tokens, stored hashed, valid for 30 days, and deleted on password change, logout and account deletion. The phone keeps its token in the Keystore or Keychain.
- Role middleware plus policies on every route group. Pending, rejected and suspended users can only reach the account-status page.
- Server-side validation on every input. Mass assignment is restricted (`$fillable`; status, quantities and ownership are never mass-assigned).
- Uploads: images limited by MIME type and size, stored on the public disk under a listing folder. Verification documents go on the private disk and are streamed to admins only.
- Rate limiting: OTP, claims, messages, uploads and the live endpoints.
- Eloquent and the query builder throughout, so all SQL is parameterised.
- Output is escaped by Blade; chat JSON is escaped server-side; CSV exports guard against formula injection.
- Food safety: expiry is required (30 minutes to 72 hours ahead); category shelf-life limits are enforced from preparation time; expired food can't be claimed; pickup deadlines never exceed expiry.
