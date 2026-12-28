# RePlate database (MySQL 8)

All tables use `BIGINT` auto-increment keys and foreign keys with explicit `ON DELETE` behaviour. Enumerations are stored as short strings and validated by PHP backed enums in `app/Enums` (portable and easy to extend). Migrations: `database/migrations`.

```mermaid
erDiagram
    users ||--o| organizations : owns
    users ||--o| donor_profiles : has
    users ||--o| recipient_profiles : has
    users ||--o| rider_profiles : has
    organizations ||--o{ donor_profiles : ""
    organizations ||--o{ recipient_profiles : ""
    users ||--o{ verification_requests : submits

    users ||--o{ food_listings : "donates (donor_id)"
    food_categories ||--o{ food_listings : categorises
    recurring_donations ||--o{ food_listings : generates
    users ||--o{ recurring_donations : schedules
    food_listings ||--o{ food_images : has

    food_listings ||--o{ claims : receives
    users ||--o{ claims : "requests (recipient_id)"
    claims ||--o| allocations : "granted as"
    food_listings ||--o{ allocations : ""
    allocations ||--o| delivery_tasks : "delivered by"
    users ||--o{ delivery_tasks : "rides (rider_id)"
    delivery_tasks ||--o{ task_rejections : declined
    allocations ||--o{ otp_codes : "handover codes"

    allocations ||--o{ messages : thread
    allocations ||--o{ ratings : ""
    users ||--o{ fraud_reports : reports
    food_listings ||--o{ donation_events : "audit trail"

    users ||--o{ badge_user : earns
    badges ||--o{ badge_user : ""
    users ||--o{ certificates : "issued to"
    users ||--o{ announcements : authors
    users ||--o{ notifications : "notifiable (morph)"

    users {
        bigint id PK
        string email UK
        string phone UK
        string role "donor|recipient|rider|admin"
        string status "pending|active|suspended|rejected"
        decimal latitude
        decimal longitude
        bool notify_sms
    }
    organizations {
        bigint id PK
        bigint owner_id FK,UK
        string name
        string type "restaurant|grocery|caterer|ngo|shelter"
        timestamp verified_at
    }
    recipient_profiles {
        bigint user_id FK,UK
        int daily_capacity "meals/day"
        tinyint priority_level "1-5, set by admin"
        bool can_self_pickup
        json preferred_category_ids
    }
    rider_profiles {
        bigint user_id FK,UK
        bool is_available
        decimal current_latitude
        int service_radius_km
        int points
    }
    food_categories {
        bigint id PK
        decimal kg_per_serving
        decimal co2_per_kg
        int max_shelf_hours "food safety"
    }
    food_listings {
        bigint id PK
        bigint donor_id FK
        uuid batch_id "bulk donations"
        int quantity
        int quantity_remaining
        string unit
        string storage_condition
        timestamp expires_at
        timestamp claim_window_ends_at
        string status
    }
    claims {
        bigint id PK
        bigint food_listing_id FK
        bigint recipient_id FK
        int quantity_requested
        decimal priority_score
        string status
    }
    allocations {
        bigint id PK
        bigint claim_id FK,UK
        int quantity
        string fulfillment_method
        string status
        timestamp pickup_deadline
        int meals_saved "impact snapshot"
        decimal weight_kg
        decimal co2_kg
    }
    delivery_tasks {
        bigint id PK
        bigint allocation_id FK,UK
        bigint rider_id FK
        string status
        int points_awarded
    }
    otp_codes {
        bigint id PK
        bigint allocation_id FK
        string purpose "self_pickup|rider_pickup|rider_delivery"
        bigint holder_id FK
        text code "encrypted"
        string qr_token UK
        tinyint attempts
        timestamp expires_at
    }
```

## Key constraints and indexes

| Table | Constraint / index | Why |
|---|---|---|
| `claims` | `UNIQUE(food_listing_id, recipient_id)` | No duplicate claims |
| `allocations` | `UNIQUE(claim_id)` | One grant per claim |
| `delivery_tasks` | `UNIQUE(allocation_id)` | One task per delivery |
| `otp_codes` | `UNIQUE(allocation_id, purpose)`, `UNIQUE(qr_token)` | One code per handover step |
| `ratings` | `UNIQUE(allocation_id, rater_id, ratee_id)` | Rate each party once per donation |
| `task_rejections` | `UNIQUE(delivery_task_id, rider_id)` | Declined tasks are not offered again |
| `food_listings` | `(status, expires_at)`, `(latitude, longitude)`, `(donor_id, status)` | Live feed, nearby box queries, donor history |
| `users` | `(role, status)` | Matching and admin filters |

## Notes on normalisation

- Donation and transaction history is the append-only `donation_events` table plus the claim, allocation and task records. There is no separate copy of the data.
- Impact is snapshotted onto `allocations` when a handover completes, so historical figures stay stable if category factors change later. Dashboards aggregate those columns. Nothing is precomputed or hard-coded.
- Sensitive data: passwords are hashed (bcrypt), OTP codes are encrypted at rest (`APP_KEY`), and verification documents sit on the private `local` disk, streamed only to admins.
