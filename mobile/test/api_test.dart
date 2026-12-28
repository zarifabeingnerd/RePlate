import 'dart:convert';
import 'dart:typed_data';

import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:replate/core/api.dart';

void main() {
  http.Response json(Object body, int status) => http.Response(jsonEncode(body), status, headers: {'content-type': 'application/json'});

  Future<ApiException> failure(int status, Object body, {String? token}) async {
    final api = ApiClient(client: MockClient((_) async => json(body, status)))..token = token;
    try {
      await api.get('/x');
    } on ApiException catch (e) {
      return e;
    }
    fail('expected an ApiException');
  }

  test('sends the token and drops empty filters', () async {
    late http.BaseRequest seen;
    final api = ApiClient(
      client: MockClient((r) async {
        seen = r;
        return json({'data': []}, 200);
      }),
    )..token = 'abc';
    await api.get('/recipient/food', query: {'q': 'rice', 'category': ''});
    expect(seen.headers['Authorization'], 'Bearer abc');
    expect(seen.url.path, '/api/v1/recipient/food');
    expect(seen.url.queryParameters, {'q': 'rice'});
  });

  test('validation errors are kept per field', () async {
    final e = await failure(422, {
      'message': 'The title field is required.',
      'errors': {
        'title': ['The title field is required.'],
      },
    });
    expect(e.fields['title'], 'The title field is required.');
  });

  test('messages stay readable for every status', () async {
    expect((await failure(500, {'message': 'SQLSTATE[HY000]'})).message, isNot(contains('SQLSTATE')));
    expect((await failure(429, {})).message, contains('Too many'));
    expect((await failure(403, {})).message, contains('access'));
    expect((await failure(404, {'message': 'No query results for model [App\\Models\\X] 1'})).message, isNot(contains('model')));
  });

  test('an expired token signs the person out', () async {
    var out = 0;
    final api = ApiClient(client: MockClient((_) async => json({}, 401)))
      ..token = 'old'
      ..onUnauthorized = () => out++;
    await expectLater(api.get('/me'), throwsA(isA<ApiException>()));
    expect(out, 1);
  });

  test('no connection is reported as such', () async {
    final api = ApiClient(client: MockClient((_) => throw http.ClientException('refused')));
    await expectLater(api.get('/me'), throwsA(isA<ApiException>().having((e) => e.isNetwork, 'isNetwork', true)));
  });

  test('uploads send files, booleans, lists and cleared lists the way Laravel reads them', () async {
    late String body;
    final api = ApiClient(
      client: MockClient((r) async {
        body = latin1.decode(r.bodyBytes);
        return json({'data': {}}, 200);
      }),
    );
    await api.upload(
      '/donor/listings/1',
      {
        'needs_delivery': false,
        'days': [1, 3],
        'dietary_tags': <String>[],
      },
      [
        UploadFile('images[]', 'a.jpg', Uint8List.fromList([1, 2])),
      ],
      override: 'PUT',
    );
    expect(body, contains('name="_method"\r\n\r\nPUT'));
    expect(body, contains('name="needs_delivery"\r\n\r\n0'));
    expect(body, contains('name="days[1]"\r\n\r\n3'));
    expect(body, matches(RegExp(r'name="dietary_tags"(?:(?!--dart).)*?\r\n\r\n\r\n--', dotAll: true)));
    expect(body, contains('filename="a.jpg"'));
  });
}
