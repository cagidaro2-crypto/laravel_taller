import 'dart:async';
import 'dart:convert';
import 'dart:io';

class ApiError implements Exception {
  final String message;
  final int status;
  ApiError(this.message, [this.status = 0]);
  @override
  String toString() => message;
}

class TallerApi {
  static const base = String.fromEnvironment(
    'API_URL',
    defaultValue: 'http://10.0.2.2:8000',
  );
  final _client = HttpClient()..connectionTimeout = const Duration(seconds: 8);
  final Map<String, Cookie> _cookies = {};
  String? _csrf;

  Future<Map<String, dynamic>> call(
    String path, [
    Map<String, dynamic>? data,
  ]) async {
    try {
      final uri = Uri.parse('$base/api/v1/cliente/$path');
      final req = await _client.openUrl(data == null ? 'GET' : 'POST', uri);
      req.followRedirects = false;
      req.headers.set('Accept', 'application/json');
      req.cookies.addAll(_cookies.values);
      if (data != null) {
        req.headers.contentType = ContentType.json;
        if (_csrf != null) req.headers.set('X-CSRF-TOKEN', _csrf!);
        req.write(jsonEncode(data));
      }
      final res = await req.close().timeout(const Duration(seconds: 20));
      for (final cookie in res.cookies) {
        _cookies[cookie.name] = Cookie(cookie.name, cookie.value);
      }
      final raw = await utf8.decoder
          .bind(res)
          .join()
          .timeout(const Duration(seconds: 20));
      final body = raw.isEmpty
          ? <String, dynamic>{}
          : jsonDecode(raw) as Map<String, dynamic>;
      if (res.statusCode >= 300) {
        final errors = body['errors'];
        final message = errors is Map && errors.isNotEmpty
            ? errors.values.first.first
            : body['message'];
        throw ApiError(
          res.statusCode >= 500
              ? 'El taller no pudo completar la solicitud.'
              : message?.toString() ?? 'Error de conexión.',
          res.statusCode,
        );
      }
      if (body['csrf'] is String) _csrf = body['csrf'];
      return body;
    } on ApiError {
      rethrow;
    } on TimeoutException {
      throw ApiError(
        'El taller tardó en responder. Actualiza tus citas antes de repetir una reserva.',
      );
    } on IOException {
      throw ApiError(
        'No se pudo conectar con el taller. Revisa la red y la dirección del servidor.',
      );
    } on FormatException {
      throw ApiError(
        'El servidor no devolvió una respuesta de la API del taller.',
      );
    }
  }

  Future<String> login(String correo, String password) async {
    clear();
    await call('sesion');
    return (await call('login', {
          'correo': correo,
          'password': password,
        }))['nombre']
        as String;
  }

  void clear() {
    _cookies.clear();
    _csrf = null;
  }
}
