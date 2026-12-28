# Test results

Run on 28 December 2026, macOS, PHP 8.6, MySQL 8.4, Flutter 3.50.

## Automated

| Suite | Command | Result |
|---|---|---|
| Backend, website and API | `php artisan test` | 121 passed |
| PHP code style | `vendor/bin/pint --test` | Passed |
| App code analysis | `cd mobile && flutter analyze` | No issues |
| App tests | `cd mobile && flutter test` | 19 passed |

## In a browser

Every website page was opened for every role at 1440 px and 390 px. There were no script errors, failed requests or
sideways scrolling.

The mobile app was run as a browser build at phone width, against the real backend with demo data. A script tapped
through the screens as each role:

| Flow | Result |
|---|---|
| Register a volunteer, upload a document, wait for approval | Works; empty fields and a used phone number are refused |
| Donor lists food with a photo, sees matches | Works |
| Self-pickup: recipient claims, donor types the code | Works; a wrong code is refused and counted |
| Volunteer delivery: accept, pickup code, delivery code, all three see it completed | Works |
| Donor lists food; it appears on a volunteer's open website page within 15 s without a reload, then request, scheduler, accept, pickup and delivery, with the donor's page correct at each step (Chrome, three separate logins) | Works |
| Edit and cancel a listing, repeating donation, certificate PDF | Works |
| Chat, reports, notifications, profile, log out | Works |
| Food filters, volunteer online and offline | Works |
| Administrator: approve an account, answer a report, send an announcement | Works |
| Administrator on the website: approve, reject, suspend, reinstate, email draft, CSR report PDF (Chrome; all admin sections checked at 1440, 820 and 390 px) | Works |

The website then showed the same completed handovers and new listing.

## On Android

The app was built (debug and release) and the debug build was run on an Android 15 emulator against the real backend.
Login, live home screen, map, QR code, camera permission, certificate PDF in the share sheet, and staying signed in
after a restart all worked, with no crashes. The release build was compiled but not run, because it needs an https server.

## Not tested

- Scanning a QR code with a real camera. The emulator has no usable camera picture. Typing the code was tested, and the
  server's scan endpoint has automated tests.
- A physical phone.
- iPhone: needs Xcode. The iOS project and permission texts are in place.
- Real SMS and email delivery. Both are written to the log in development.
