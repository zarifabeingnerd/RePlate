import 'dart:async';

import 'package:flutter/widgets.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

import 'api.dart';
import 'models.dart';

/// Small key-value store, replaceable in tests.
abstract class TokenStore {
  Future<String?> read(String key);
  Future<void> write(String key, String? value);
}

/// Android Keystore / iOS Keychain.
class SecureTokenStore implements TokenStore {
  static const _storage = FlutterSecureStorage();

  @override
  Future<String?> read(String key) => _storage.read(key: key);

  @override
  Future<void> write(String key, String? value) => value == null ? _storage.delete(key: key) : _storage.write(key: key, value: value);
}

enum Phase { loading, offline, signedOut, signedIn }

/// Who is signed in, form options, and the unread notification count.
class Session extends ChangeNotifier with WidgetsBindingObserver {
  Session(this.api, this.store) {
    api.onUnauthorized = () => unawaited(_clear(expired: true));
  }

  final ApiClient api;
  final TokenStore store;

  Phase phase = Phase.loading;
  AppUser? _user;
  Meta? _meta;
  bool seenIntro = false;
  bool expired = false;
  final unread = ValueNotifier<int>(0);
  Timer? _poll;

  AppUser get user => _user!;
  AppUser? get userOrNull => _user;
  Meta get meta => _meta!;

  Future<void> start() async {
    phase = Phase.loading;
    notifyListeners();
    try {
      seenIntro = await store.read('seen_intro') != null;
      api.token = await store.read('token');
    } on Exception {
      // Unreadable keystore (for example a restored backup): start signed out.
      api.token = null;
    }
    try {
      _meta = Meta((await api.get('/meta'))['data']);
      if (api.token == null) {
        phase = Phase.signedOut;
      } else {
        _user = AppUser((await api.get('/me'))['data']);
        _enter();
      }
    } on ApiException catch (e) {
      if (e.status == 401) return; // onUnauthorized already signed out
      phase = Phase.offline;
    }
    notifyListeners();
  }

  Future<void> login(String email, String password) async =>
      _accept(await api.post('/auth/login', {'email': email, 'password': password, 'device_name': 'RePlate app'}));

  Future<void> register(Json data) async => _accept(await api.post('/auth/register', {...data, 'device_name': 'RePlate app'}));

  Future<void> changePassword(Json data) async => _accept(await api.put('/auth/password', data));

  Future<void> _accept(Json r) async {
    api.token = r['token'];
    await store.write('token', r['token']);
    _user = AppUser(r['user']);
    _enter();
    notifyListeners();
  }

  void _enter() {
    expired = false;
    phase = Phase.signedIn;
    _poll?.cancel();
    _poll = Timer.periodic(const Duration(seconds: 30), (_) => refreshUnread());
    unawaited(refreshUnread());
  }

  Future<void> refreshUser() async {
    _user = AppUser((await api.get('/me'))['data']);
    notifyListeners();
  }

  void setUser(Json json) {
    _user = AppUser(json);
    notifyListeners();
  }

  Future<void> refreshUnread() async {
    final state = WidgetsBinding.instance.lifecycleState;
    if (_user == null || (state != null && state != AppLifecycleState.resumed)) return;
    try {
      unread.value = (await api.get('/notifications/unread'))['unread'];
    } on ApiException {
      // Background refresh: the next one will try again.
    }
  }

  Future<void> finishIntro() async {
    seenIntro = true;
    await store.write('seen_intro', '1');
  }

  Future<void> logout() async {
    try {
      await api.post('/auth/logout');
    } on ApiException {
      // Offline: still forget the token on this phone.
    }
    await _clear();
  }

  Future<void> forgetAccount() => _clear();

  Future<void> _clear({bool expired = false}) async {
    if (_user == null && api.token == null) return;
    api.token = null;
    _user = null;
    _poll?.cancel();
    unread.value = 0;
    this.expired = expired;
    phase = Phase.signedOut;
    notifyListeners();
    await store.write('token', null);
  }

  @override
  void dispose() {
    _poll?.cancel();
    unread.dispose();
    super.dispose();
  }
}
