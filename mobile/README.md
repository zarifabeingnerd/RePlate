# RePlate mobile app

Flutter app for donors, supershops, recipients, volunteers and administrators. It uses the Laravel API in the
parent folder ([docs/MOBILE-API.md](../docs/MOBILE-API.md)); there is no mock data.

## Run it

Needs Flutter 3.50 or newer. Android builds also need the Android SDK and Java 17. iPhone builds need Xcode.

1. Start the backend from the parent folder: `php artisan serve --host=0.0.0.0`, and `php artisan schedule:work` in a second terminal
2. Here, run `flutter pub get`.
3. Start the app with the server address that fits your device:

| Device | Command |
|---|---|
| Android emulator | `flutter run` |
| iPhone simulator | `flutter run` |
| Real phone, same Wi-Fi | `flutter run --dart-define=API_HOST=http://<computer-ip>:8000` |
| Browser preview | `flutter run -d chrome --dart-define=API_HOST=http://localhost:8000` |

Demo accounts are in the main [README](../README.md).

## Build

```bash
flutter build apk --debug                                            # local testing, allows http
flutter build appbundle --release --dart-define=API_HOST=https://…   # Play Store, https only
```

Before publishing, replace the debug signing in `android/app/build.gradle.kts` with your own key.

## Test

```bash
flutter analyze
flutter test
```

## Layout

| Folder | Content |
|---|---|
| `lib/core` | Theme, API client, session, router, data types, text formats |
| `lib/widgets` | Shared parts: buttons, cards, forms, maps, bottom bar |
| `lib/screens` | One folder per role, plus `auth` and `shared` |
| `assets` | Fonts and illustrations |

## Packages

| Package | Use |
|---|---|
| `provider`, `go_router` | Signed-in state; navigation and access per account state |
| `http`, `flutter_secure_storage` | API calls; the token is kept in the Android Keystore or iOS Keychain |
| `flutter_map`, `latlong2`, `geolocator` | OpenStreetMap maps and position |
| `mobile_scanner`, `qr_flutter` | Scan and show handover codes |
| `image_picker`, `file_picker` | Food photos and verification documents |
| `flutter_svg`, `intl`, `url_launcher`, `share_plus`, `material_ui` | Illustrations, dates, calls and directions, PDF sharing, Material widgets |
