# Implemented features, decisions and limitations

Status key: ✅ implemented and covered by automated tests · ☑️ implemented and render-tested (not exercised in a browser).

## Donor module
- ✅ Registration with organization or business details and a verification document upload
- ✅ Profile and organization management
- ✅ Food listings: category, title, description, quantity and unit, storage condition, dietary tags, allergens, preparation time, expiry, pickup address and pin, instructions, up to 4 photos
- ✅ Bulk donations (several items, one pickup, shared batch)
- ✅ Recurring donations (daily or weekly templates, published automatically)
- ✅ Suggested nearby recipients (matching ranking) on each listing; best matches notified automatically
- ✅ Donation tracking, status, history and per-listing audit timeline
- ✅ Notifications when food is claimed, allocated, picked up or completed
- ✅ Messaging with recipients and riders (per donation)
- ✅ Self-pickup confirmation by OTP or by scanning the recipient's QR code
- ✅ Impact analytics (meals, kg, CO₂e, recipients served, monthly chart, category breakdown)
- ✅ PDF impact certificates with public verification URLs
- ✅ Badges (first donation, 10 donations, 100 and 500 meals)

## Recipient module
- ✅ Registration as an individual, NGO or shelter; verification upload
- ✅ Capacity management (meals per day), people served, self-pickup ability, preferred categories
- ✅ Live nearby listings: list and map, search, filters (category, quantity, expiry window, dietary, delivery), sorting, 30 s live refresh
- ✅ Listing detail with food-safety panel and pickup information
- ✅ One-tap claim with fair-distribution window, priority allocation and capacity caps
- ✅ Allocation confirmation, pickup countdown, QR and OTP code
- ✅ Delivery status tracking (live status refresh)
- ✅ Messaging, two-way ratings, issue and fraud reports, claim history

## Rider / volunteer module
- ✅ Registration (vehicle, service radius), verification
- ✅ Availability toggle that shares the current GPS position
- ✅ New food nearby: the same claimable listings recipients see, read only, within the rider's radius; refreshes by itself
- ✅ Nearby open tasks (within the rider's radius, sorted by deadline); accept, decline, or hand back before pickup
- ✅ Task page with donor and recipient map, route line and OpenStreetMap directions links
- ✅ Pickup confirmation (donor's code) and delivery confirmation (recipient's code)
- ✅ Maximum of 3 concurrent tasks; a task can be taken only once
- ✅ Completed-task history, points (base + per km) and badges

## Admin module
- ✅ Platform dashboard (impact, users, listings, allocations, success rate, open reports, activity feed, top donors)
- ✅ User management: search and filter; approve (with recipient priority), reject, suspend (withdraws live listings and tasks), reinstate, change role
- ✅ Verification queue with private document viewer; separate pages to review, approve, reject and suspend, each with a result page
- ✅ CSR reports: issue a donor's impact certificate for any period and download the PDF
- ⚠️ Request information: opens an email draft; the backend has no status or record for it
- ✅ Listing moderation: filter by status, remove, open and resolve disputes
- ✅ Pickup and delivery monitoring (open, failed, completed); cancel stuck allocations
- ✅ Fraud reports and disputes workflow (open → investigating → resolved or dismissed, reporter notified)
- ✅ Food categories CRUD (impact factors, shelf life; categories in use are deactivated rather than deleted)
- ✅ Announcements to all users or a single role
- ✅ Analytics (12-month series, categories, top donors, average completion time) and CSV exports (donations, listings, users) with date filters

## Platform
- ✅ Role-based access control (middleware + policies), account status gate
- ✅ Auto-expiry, claim-window allocation and recurring jobs (scheduler)
- ✅ Notifications (database), bell with polling, SMS channel architecture with opt-in
- ✅ Impact snapshot per completed allocation
- ✅ Audit trail (`donation_events`)
- ✅ Rate limiting on sensitive endpoints
- ✅ Responsive website, checked in a browser at 1440 px and 390 px for every role
- ✅ Flutter mobile app for all roles, on the `/api/v1` JSON API

## Decisions made where the brief was ambiguous

| Topic | Decision |
|---|---|
| Design source | The two supplied screenshots. Screens they do not show are inferred; see DESIGN.md. |
| "Roles and permissions" tables | A single `role` column plus policies. The four roles have fixed, non-overlapping capabilities, so a permission matrix would add complexity without a use case. Admins can change roles. |
| "Real-time" | Polling plus a scheduler (no WebSocket server, keeping the proposed stack). See ARCHITECTURE.md. |
| "Nearby recipient requests" for donors | Shown as pending claims plus ranked suggested recipients per listing. Standalone recipient food requests are listed as *future scope* in the proposal. |
| One-tap claim vs fair distribution | Claim window plus priority scoring; urgent food is instant. |
| Re-claiming | One claim per recipient per listing, even after cancelling, to stop queue-gaming. |
| Rider delivery | Forced when the donor ticks "needs delivery" or the recipient can't self-collect. |
| Impact factors | Per-category kg per serving and kg CO₂e per kg (editable by admins); the seeded values are indicative estimates, not audited figures. |
| Email verification | Not enforced. Admin verification of identity and organization is the trust layer, and the Breeze email-verification routes remain available. |

## Known limitations / not yet done
- The iPhone app has not been built or run. That needs a Mac with Xcode.
- No push notifications in the app while it is closed; see MOBILE-API.md.
- Food categories, role changes and CSV exports are on the website only.
- No real SMS provider is integrated. The gateway interface is ready, and messages are logged.
- Turn-by-turn navigation is delegated to OpenStreetMap directions links. The map draws a straight route line between points.
- Listing photos can be added but not removed individually.
- Seed impact factors and coordinates are illustrative.
