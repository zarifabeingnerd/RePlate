import 'package:flutter/foundation.dart';

/// Where the Laravel server is. Override for a real phone:
/// `flutter run --dart-define=API_HOST=http://192.168.0.10:8000`
class AppConfig {
  static const _host = String.fromEnvironment('API_HOST');

  static final String host = _host.isNotEmpty
      ? _host.replaceFirst(RegExp(r'/+$'), '')
      // The Android emulator reaches the computer it runs on through 10.0.2.2.
      : (!kIsWeb && defaultTargetPlatform == TargetPlatform.android ? 'http://10.0.2.2:8000' : 'http://localhost:8000');

  static String get api => '$host/api/v1';

  static const packageName = 'bd.replate.replate';
}
