import 'dart:async';
import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;

import 'config.dart';

typedef Json = Map<String, dynamic>;

/// A failure the user can read. [fields] holds Laravel validation errors.
class ApiException implements Exception {
  ApiException(this.message, {this.status = 0, this.fields = const {}});

  final String message;
  final int status;
  final Map<String, String> fields;

  bool get isNetwork => status == 0;

  @override
  String toString() => message;
}

class UploadFile {
  const UploadFile(this.field, this.name, this.bytes);

  final String field;
  final String name;
  final Uint8List bytes;
}

class ApiClient {
  ApiClient({http.Client? client}) : _client = client ?? http.Client();

  final http.Client _client;
  static const _timeout = Duration(seconds: 20);

  String? token;

  /// Called when the server no longer accepts the token.
  VoidCallback? onUnauthorized;

  Map<String, String> get headers => {'Accept': 'application/json', if (token != null) 'Authorization': 'Bearer $token'};

  Uri _uri(String path, [Map<String, String?>? query]) {
    final q = {
      for (final e in (query ?? const <String, String?>{}).entries)
        if (e.value != null && e.value!.isNotEmpty) e.key: e.value!,
    };
    return Uri.parse('${AppConfig.api}$path').replace(queryParameters: q.isEmpty ? null : q);
  }

  Future<Json> get(String path, {Map<String, String?>? query}) => _send('GET', path, query: query);

  Future<Json> post(String path, [Json body = const {}]) => _send('POST', path, body: body);

  Future<Json> patch(String path, [Json body = const {}]) => _send('PATCH', path, body: body);

  Future<Json> put(String path, [Json body = const {}]) => _send('PUT', path, body: body);

  Future<Json> delete(String path, [Json body = const {}]) => _send('DELETE', path, body: body);

  Future<Json> _send(String method, String path, {Json? body, Map<String, String?>? query}) async {
    final request = http.Request(method, _uri(path, query))..headers.addAll(headers);
    if (body != null) {
      request.headers['Content-Type'] = 'application/json';
      request.body = jsonEncode(body);
    }
    return _decode(await _run(request));
  }

  /// Multipart POST. Laravel reads [override] as the real method (PUT uploads).
  Future<Json> upload(String path, Json fields, List<UploadFile> files, {String? override}) async {
    final request = http.MultipartRequest('POST', _uri(path))..headers.addAll(headers);
    if (override != null) request.fields['_method'] = override;
    fields.forEach((key, value) {
      if (value == null) return;
      if (value is List) {
        if (value.isEmpty) request.fields[key] = ''; // Laravel reads this as null, which clears the list
        for (var i = 0; i < value.length; i++) {
          request.fields['$key[$i]'] = '${value[i]}';
        }
      } else {
        request.fields[key] = value is bool ? (value ? '1' : '0') : '$value';
      }
    });
    for (final f in files) {
      request.files.add(http.MultipartFile.fromBytes(f.field, f.bytes, filename: f.name));
    }
    return _decode(await _run(request));
  }

  Future<Uint8List> bytes(String path) async {
    final response = await _run(http.Request('GET', _uri(path))..headers.addAll(headers));
    if (response.statusCode >= 400) _decode(response);
    return response.bodyBytes;
  }

  Future<http.Response> _run(http.BaseRequest request) async {
    try {
      return await http.Response.fromStream(await _client.send(request).timeout(_timeout)).timeout(_timeout);
    } on TimeoutException {
      throw ApiException('The server took too long to answer. Try again.');
    } on http.ClientException {
      throw ApiException('Cannot reach RePlate. Check your connection and try again.');
    } on Exception catch (e) {
      // dart:io SocketException, which cannot be named in code shared with the web build.
      debugPrint('Network error: $e');
      throw ApiException('Cannot reach RePlate. Check your connection and try again.');
    }
  }

  Json _decode(http.Response r) {
    Json body = {};
    try {
      final decoded = r.body.isEmpty ? null : jsonDecode(utf8.decode(r.bodyBytes));
      if (decoded is Json) body = decoded;
    } on FormatException {
      // An HTML error page: fall through to the generic message.
    }
    if (r.statusCode < 400) return body;

    if (r.statusCode == 401 && token != null) onUnauthorized?.call();
    final fields = <String, String>{
      if (body['errors'] is Map)
        for (final e in (body['errors'] as Map).entries) '${e.key}': '${(e.value as List).first}',
    };
    final message = switch (r.statusCode) {
      401 => token == null ? '${body['message'] ?? 'Log in to continue.'}' : 'Your session has ended. Log in again.',
      429 => 'Too many attempts. Wait a minute and try again.',
      403 => _plain(body['message']) ?? 'Your account does not have access to this.',
      404 => _plain(body['message']) ?? 'We could not find that. It may have been removed.',
      >= 500 => 'Something went wrong on the server. Try again.',
      _ => fields.values.firstOrNull ?? _plain(body['message']) ?? 'That did not work. Try again.',
    };
    throw ApiException(message, status: r.statusCode, fields: fields);
  }

  /// Hide framework messages such as "No query results for model [...]".
  String? _plain(Object? message) {
    final m = message?.toString() ?? '';
    return m.isEmpty || m.contains('model [') || m.startsWith('The route') ? null : m;
  }
}
