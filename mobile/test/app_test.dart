import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:material_ui/material_ui.dart';
import 'package:replate/core/api.dart';
import 'package:replate/core/session.dart';
import 'package:replate/main.dart';

class MemoryStore implements TokenStore {
  MemoryStore([Map<String, String>? seed]) : values = {...?seed};
  final Map<String, String> values;

  @override
  Future<String?> read(String key) async => values[key];

  @override
  Future<void> write(String key, String? value) async => value == null ? values.remove(key) : values[key] = value;
}

const meta = {
  'categories': [
    {'id': 1, 'name': 'Cooked meals', 'max_shelf_hours': 6},
  ],
  'units': {'servings': 'Servings'},
  'storage': {'ambient': 'Room temperature'},
  'dietary_tags': {'halal': 'Halal'},
  'match_radius_km': 10,
  'max_images': 5,
  'document_types': {'nid': 'National ID'},
  'map': {'default_lat': 23.78, 'default_lng': 90.4},
};

Json user(String role, {String status = 'active'}) => {
  'id': 1,
  'name': 'Rafi Khan',
  'display_name': 'Rafi Khan',
  'email': 'rafi@example.com',
  'role': role,
  'role_label': role,
  'status': status,
  'status_label': status,
  'latitude': 23.78,
  'longitude': 90.4,
  'address': 'Dhaka',
  'verifications': <Object>[],
  'documents': <Object>[],
};

/// Runs the whole app against canned API answers and records the calls.
Future<(Session, MemoryStore, List<String>)> launch(
  WidgetTester tester, {
  Map<String, String> stored = const {},
  required Map<String, (int, Object)> answers,
}) async {
  tester.view.physicalSize = const Size(390, 844);
  tester.view.devicePixelRatio = 1;
  addTearDown(tester.view.reset);
  final calls = <String>[];
  final api = ApiClient(
    client: MockClient((r) async {
      final key = '${r.method} ${r.url.path.replaceFirst('/api/v1', '')}';
      calls.add(key);
      final (status, body) = answers[key] ?? (key == 'GET /meta' ? (200, {'data': meta}) : (200, {'data': <String, dynamic>{}, 'unread': 0}));
      return http.Response(jsonEncode(body), status, headers: {'content-type': 'application/json; charset=utf-8'});
    }),
  );
  final store = MemoryStore(stored);
  final session = Session(api, store);
  await tester.pumpWidget(RePlateApp(session: session));
  await session.start();
  await settle(tester);
  addTearDown(session.dispose);
  return (session, store, calls);
}

// Screens poll, so pumpAndSettle would never return.
Future<void> settle(WidgetTester tester) async {
  for (var i = 0; i < 8; i++) {
    await tester.pump(const Duration(milliseconds: 120));
  }
}

const riderHome = {
  'data': {
    'stats': {'deliveries': 7, 'km': 12, 'points': 90, 'active': 0, 'meals': 80},
    'is_available': false,
    'max_active': 3,
    'active': <Object>[],
    'available': <Object>[],
  },
};

void main() {
  testWidgets('a new visitor sees the introduction, not a dashboard', (tester) async {
    await launch(tester, answers: {});
    expect(find.text('Get started'), findsOneWidget);
    await tester.pumpWidget(const SizedBox());
  });

  testWidgets('a stored token opens the dashboard of that role', (tester) async {
    final (_, _, calls) = await launch(
      tester,
      stored: {'token': 't'},
      answers: {
        'GET /me': (200, {'data': user('rider')}),
        'GET /rider/home': (200, riderHome),
      },
    );
    expect(find.textContaining('Hi Rafi'), findsOneWidget);
    expect(find.text('Go online'), findsOneWidget);
    expect(find.text('No requests nearby'), findsOneWidget);
    expect(calls, isNot(contains('GET /donor/home')));
    await tester.pumpWidget(const SizedBox());
  });

  testWidgets('a volunteer sees food as soon as a donor lists it', (tester) async {
    final listing = {
      'id': 5,
      'title': 'Bread 40',
      'quantity': 40,
      'quantity_remaining': 40,
      'unit': 'pieces',
      'status': 'available',
      'status_label': 'Available',
      'expires_at': DateTime.now().add(const Duration(hours: 5)).toUtc().toIso8601String(),
      'pickup_address': 'Road 11, Banani',
      'images': <String>[],
      'distance_km': 0.8,
      'donor': {'id': 2, 'name': 'Banani Kitchen'},
      'pending_claims': 0,
    };
    await launch(
      tester,
      stored: {'token': 't'},
      answers: {
        'GET /me': (200, {'data': user('rider')}),
        'GET /rider/home': (
          200,
          {
            'data': {
              ...riderHome['data']!,
              'food': [listing],
            },
          },
        ),
      },
    );
    await tester.scrollUntilVisible(find.text('Waiting for a recipient'), 200, scrollable: find.byType(Scrollable).first);
    expect(find.text('Bread 40'), findsOneWidget);
    expect(find.text('Road 11, Banani'), findsOneWidget);
    expect(find.textContaining('40 of 40 pieces left'), findsOneWidget);
    await tester.pumpWidget(const SizedBox());
  });

  testWidgets('an unverified account is kept on the verification screen', (tester) async {
    final (_, _, calls) = await launch(
      tester,
      stored: {'token': 't'},
      answers: {
        'GET /me': (200, {'data': user('donor', status: 'pending')}),
        'GET /account/verification': (200, {'data': <Object>[]}),
      },
    );
    expect(find.text('New food listing'), findsNothing);
    expect(calls, isNot(contains('GET /donor/home')));
    await tester.pumpWidget(const SizedBox());
  });

  testWidgets('an expired token returns to login and is forgotten', (tester) async {
    final (session, store, _) = await launch(
      tester,
      stored: {'token': 'old'},
      answers: {
        'GET /me': (401, {'message': 'Unauthenticated.'}),
      },
    );
    await settle(tester);
    expect(session.phase, Phase.signedOut);
    expect(store.values.containsKey('token'), isFalse);
    expect(find.text('Log in'), findsOneWidget);
    await tester.pumpWidget(const SizedBox());
  });

  testWidgets('a failed screen offers another try', (tester) async {
    await launch(
      tester,
      stored: {'token': 't'},
      answers: {
        'GET /me': (200, {'data': user('rider')}),
        'GET /rider/home': (500, {'message': 'SQLSTATE'}),
      },
    );
    expect(find.text('Try again'), findsOneWidget);
    expect(find.textContaining('SQLSTATE'), findsNothing);
    await tester.pumpWidget(const SizedBox());
  });
}
