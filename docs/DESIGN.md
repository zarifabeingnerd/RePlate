# Design systems and screen checklist

Both interfaces follow the two supplied screenshots: [web](design/web-reference.png) and
[mobile](design/mobile-reference.png). They are related but separate designs, so the app is not a
narrow version of the website.

Colours and sizes were read from the screenshots, not from a design file. Treat them as close, not exact.

## Tokens

| | Website (`resources/css/app.css`) | Mobile app (`mobile/lib/core/theme.dart`) |
|---|---|---|
| Main colour | Deep green `#41704b` | Leaf green `#779D58`, dark `#4C6B33` |
| Accent | Amber `#e4a34e`, coral `#ed7445` | Amber `#F4BE62` |
| Page / card | `#fbf9f5` / white | Cream `#FDF7EE` / `#FEF9EC` |
| Soft fills | Sage `#e8ecde`, mint `#eaf5e2` | Sage `#E8ECDE`, mint `#E6F6E4` |
| Text | `#1f2f26`, muted `#66706a` | Brown `#4A3228`, ink `#3B342E` |
| Headings / body | Fraunces / DM Sans | Fraunces / DM Sans |
| Navigation | Green sidebar; menu button on phones | Floating pill bar with four tabs |
| Main button | Pill, amber or green | Rounded rectangle, green or amber |

The screenshots do not name their fonts. Fraunces and DM Sans (both open licence) are the closest
match found. Illustrations and the logo were redrawn as SVG, because the originals were not supplied.

## Website screens

| Area | Screens | Source |
|---|---|---|
| Public | Home | Reference |
| Account | Login, register, waiting for approval | Reference |
| Account | Reset password, profile, notifications, reports | Inferred |
| Donor | Home, new listing, matches, pickup, impact | Reference |
| Donor | Listing table, bulk, repeating donations, certificates | Inferred |
| Recipient | Home, nearby food, details, claim, tracking and code | Reference |
| Recipient | Map view, history | Inferred |
| Volunteer | Home, delivery request, delivery in progress | Reference |
| Volunteer | History, rewards | Inferred |
| Administrator | Login, home, verification queue, review, approve, reject, request information, results, user directory, user profile, suspend, CSR reports | [Admin reference](design/admin-reference.png) |
| Administrator | Donations, deliveries, disputes, categories, announcements, analytics, profile | Inferred |

## Mobile screens

| Area | Screens | Source |
|---|---|---|
| Start | Introduction, role choice, create account, verification, login | Reference |
| Start | Reset password | Inferred |
| Donor | Home, new listing, matching splash, best matches, pickup, impact, profile | Reference |
| Donor | Listing list and details, bulk form, repeating donations, pickup list | Inferred |
| Supershop | Home, reservations, CSR report, profile | Reference |
| Recipient | Home, details, how to collect, tracking, received, history | Reference |
| Recipient | Search filters, map | Inferred |
| Volunteer | Home, delivery request, go to pickup, go to drop-off, complete, history | Reference |
| Shared | QR code, 6-digit code, enter code, chat | Reference |
| Shared | Scanner, notifications, reports, edit profile, password | Inferred |
| Administrator | Overview, people, account, donations, reports, announcements | Inferred |

"Inferred" screens have no picture in the screenshots. They reuse the parts of the referenced ones.

## Where the build differs from the screenshots

| Screenshot | Build | Why |
|---|---|---|
| Emergency food request form | Opens food that ends within 2 hours, which is given out instantly | The backend has no emergency request |
| 4-digit code | 6-digit code | The backend issues 6 digits |
| "Notify" button per match | Matches are listed as already notified | The server notifies them when the food is listed |
| Customer quotes on the home page | Live totals from the database | No real quotes exist |
| Supershop as its own role | A donor whose organization type is grocery | The backend has four roles |
| Email or phone at login | Email | The backend signs in by email |
| Document upload inside registration (mobile) | Next screen after registering | The upload needs an account |
| Volunteer schedule | Deliveries in progress | The backend has no shift calendar |

### Administration

The admin reference shows each screen at about 124 × 80 pixels. Layout and colours could be read from it, but
most wording could not, so the wording is ours. Admin styles in `app.css` start at the "Administration" heading.

| Screenshot | Build | Why |
|---|---|---|
| Send an information request, then a "requested" page | Opens an email draft; no result page | The backend has no "information requested" status and does not record requests |
| Temporary suspension with a number of days | Suspended until an administrator reinstates | The backend stores no end date |
| Option to notify the user of a suspension | Always notified | The backend always notifies |
| Score per user | Average rating, on the profile | No trust or risk score exists |
| CSR report builder with formats | Donor impact certificate as PDF, plus CSV export | These are the report types the backend has |
| Short and long user profile | One profile page | Same content |
| Four menu items | The same four, then an "Operations" group | Keeps the existing admin tools reachable |

White text on the mobile leaf green has a contrast of about 3.1:1, as in the screenshot. That is below the
4.5:1 that WCAG AA asks for small text. Changing button fills to `#4C6B33` would fix it.
