import 'dart:async';
import 'dart:convert';
import 'dart:typed_data';
import 'package:http/http.dart' as http;
import 'package:http_parser/http_parser.dart';
import '../config/api_config.dart';
import '../errors/exceptions.dart';

/// Central Reusable Cross-Platform REST API Client
/// Built on top of the standard `http` package for seamless Android, iOS, and Web compatibility.
/// Strictly decouples the application from platform-specific `dart:io`.
class ApiClient {
  static final ApiClient _instance = ApiClient._internal();
  factory ApiClient() => _instance;
  ApiClient._internal();

  final http.Client _client = http.Client();

  String? _sessionToken;
  String _currentLocale = 'ar';
  void Function()? _onUnauthorized;

  /// Register 401 callback for automatic session invalidation in AuthState
  void setOnUnauthorized(void Function()? callback) {
    _onUnauthorized = callback;
  }

  /// Assign active session token
  void setAuthToken(String? token) {
    _sessionToken = token;
  }

  void setLocale(String localeCode) {
    _currentLocale = localeCode;
  }

  String? get currentToken => _sessionToken;

  /// Generic GET request
  Future<Map<String, dynamic>> get(
    String path, {
    Map<String, String>? queryParams,
    Map<String, String>? headers,
  }) async {
    return _send('GET', path, queryParams: queryParams, headers: headers);
  }

  /// Generic GET request for binary data (PDF downloads, media streams)
  Future<Uint8List> getBinary(
    String path, {
    Map<String, String>? queryParams,
    Map<String, String>? headers,
  }) async {
    try {
      final uri = _buildUri(path, queryParams);
      final requestHeaders = _buildHeaders(headers);
      requestHeaders['Accept'] = 'image/*, application/pdf, application/octet-stream, */*';

      final response = await _client
          .get(uri, headers: requestHeaders)
          .timeout(ApiConfig.timeoutDuration);

      if (response.statusCode >= 200 && response.statusCode < 300) {
        return response.bodyBytes;
      }

      String? customMsg;
      try {
        final decoded = jsonDecode(response.body);
        if (decoded is Map<String, dynamic> && decoded['message'] != null) {
          customMsg = decoded['message'].toString();
        }
      } catch (_) {}

      if (response.statusCode == 401) {
        _onUnauthorized?.call();
        throw UnauthorizedException(message: customMsg ?? 'انتهت صلاحية الجلسة. يرجى تسجيل الدخول مجدداً.');
      }

      if (response.statusCode == 403) {
        throw ForbiddenException(message: customMsg ?? 'تم رفض تنزيل الملف (403). ليس لديك الصلاحية المطلوبة.');
      }

      if (response.statusCode == 404) {
        throw NotFoundException(
          endpoint: uri.path,
          message: customMsg ?? 'الملف المطلوب غير موجود أو غير متاح على الخادم (404).',
        );
      }

      if (response.statusCode >= 500) {
        throw ServerException(
          statusCode: response.statusCode,
          message: customMsg ?? 'فشل تنزيل الملف بسبب خطأ في الخادم (${response.statusCode}).',
        );
      }

      throw ApiException(
        message: customMsg ?? 'فشل تحميل الملف من الخادم (${response.statusCode})',
        statusCode: response.statusCode,
      );
    } catch (e) {
      throw _mapTransportException(e, _buildUri(path, queryParams));
    }
  }

  /// Generic POST request
  Future<Map<String, dynamic>> post(
    String path, {
    dynamic body,
    Map<String, String>? queryParams,
    Map<String, String>? headers,
  }) async {
    return _send('POST', path, body: body, queryParams: queryParams, headers: headers);
  }

  /// Generic PUT request
  Future<Map<String, dynamic>> put(
    String path, {
    dynamic body,
    Map<String, String>? queryParams,
    Map<String, String>? headers,
  }) async {
    return _send('PUT', path, body: body, queryParams: queryParams, headers: headers);
  }

  /// Generic PATCH request
  Future<Map<String, dynamic>> patch(
    String path, {
    dynamic body,
    Map<String, String>? queryParams,
    Map<String, String>? headers,
  }) async {
    return _send('PATCH', path, body: body, queryParams: queryParams, headers: headers);
  }

  /// Generic DELETE request
  Future<Map<String, dynamic>> delete(
    String path, {
    dynamic body,
    Map<String, String>? queryParams,
    Map<String, String>? headers,
  }) async {
    return _send('DELETE', path, body: body, queryParams: queryParams, headers: headers);
  }

  /// Core HTTP execution pipeline
  Future<Map<String, dynamic>> _send(
    String method,
    String path, {
    dynamic body,
    Map<String, String>? queryParams,
    Map<String, String>? headers,
  }) async {
    final uri = _buildUri(path, queryParams);
    try {
      final requestHeaders = _buildHeaders(headers);

      http.Response response;
      switch (method) {
        case 'GET':
          response = await _client
              .get(uri, headers: requestHeaders)
              .timeout(ApiConfig.timeoutDuration);
          break;
        case 'POST':
          response = await _client
              .post(
                uri,
                headers: requestHeaders,
                body: body != null ? jsonEncode(body) : null,
              )
              .timeout(ApiConfig.timeoutDuration);
          break;
        case 'PUT':
          response = await _client
              .put(
                uri,
                headers: requestHeaders,
                body: body != null ? jsonEncode(body) : null,
              )
              .timeout(ApiConfig.timeoutDuration);
          break;
        case 'PATCH':
          response = await _client
              .patch(
                uri,
                headers: requestHeaders,
                body: body != null ? jsonEncode(body) : null,
              )
              .timeout(ApiConfig.timeoutDuration);
          break;
        case 'DELETE':
          response = await _client
              .delete(
                uri,
                headers: requestHeaders,
                body: body != null ? jsonEncode(body) : null,
              )
              .timeout(ApiConfig.timeoutDuration);
          break;
        default:
          throw ApiException(message: 'Unsupported HTTP method: $method');
      }

      return _processResponse(response.statusCode, response.body, uri);
    } catch (e) {
      throw _mapTransportException(e, uri);
    }
  }

  /// Multipart File Upload (Supporting Performer Documents / Step Evidence)
  Future<Map<String, dynamic>> uploadMultipart(
    String path, {
    required Map<String, String> fields,
    required List<MultipartFileEntry> files,
    Map<String, String>? queryParams,
  }) async {
    final uri = _buildUri(path, queryParams);
    try {
      final request = http.MultipartRequest('POST', uri);

      request.headers.addAll({
        'Accept': 'application/json',
        'Accept-Language': _currentLocale,
        'X-Requested-With': 'XMLHttpRequest',
      });

      if (_sessionToken != null && _sessionToken!.isNotEmpty) {
        request.headers['Authorization'] = 'Bearer $_sessionToken';
      }

      // Append textual fields
      request.fields.addAll(fields);

      // Append multipart byte files
      for (final f in files) {
        MediaType? contentType;
        if (f.mimeType.isNotEmpty) {
          try {
            contentType = MediaType.parse(f.mimeType);
          } catch (_) {}
        }
        final multipartFile = http.MultipartFile.fromBytes(
          f.fieldName,
          f.bytes,
          filename: f.fileName,
          contentType: contentType,
        );
        request.files.add(multipartFile);
      }

      final streamedResponse = await _client.send(request).timeout(ApiConfig.timeoutDuration);
      final response = await http.Response.fromStream(streamedResponse);

      return _processResponse(response.statusCode, response.body, uri);
    } catch (e) {
      throw _mapTransportException(e, uri);
    }
  }

  Map<String, String> _buildHeaders(Map<String, String>? customHeaders) {
    final defaultHeaders = <String, String>{
      'Content-Type': 'application/json; charset=utf-8',
      'Accept': 'application/json',
      'Accept-Language': _currentLocale,
      'X-Requested-With': 'XMLHttpRequest',
    };

    if (_sessionToken != null && _sessionToken!.isNotEmpty) {
      defaultHeaders['Authorization'] = 'Bearer $_sessionToken';
    }

    if (customHeaders != null) {
      defaultHeaders.addAll(customHeaders);
    }

    return defaultHeaders;
  }

  Uri _buildUri(String path, Map<String, String>? queryParams) {
    final String fullUrl;
    if (path.startsWith('http://') || path.startsWith('https://')) {
      fullUrl = ApiConfig.resolveAssetUrl(path) ?? path;
    } else {
      final base = ApiConfig.baseUrl;
      fullUrl = '$base$path';
    }
    final parsed = Uri.parse(fullUrl);
    if (queryParams == null || queryParams.isEmpty) {
      return parsed;
    }
    return parsed.replace(queryParameters: {
      ...parsed.queryParameters,
      ...queryParams,
    });
  }

  /// Semantic error parser for transport-level failures (timeouts, DNS, connection refused)
  ApiException _mapTransportException(Object e, Uri uri) {
    if (e is TimeoutException) {
      return ConnectionTimeoutException(
        message: 'انتهت مهلة الاتصال بالخادم (${ApiConfig.timeoutDuration.inSeconds} ثانية). يرجى التحقق من تشغيل الخادم واستقرار الشبكة.',
      );
    }
    if (e is ApiException) return e;

    final errStr = e.toString().toLowerCase();

    // DNS resolution failure
    if (errStr.contains('failed host lookup') ||
        errStr.contains('no address associated with hostname') ||
        errStr.contains('nodename nor servname provided') ||
        errStr.contains('name or service not known')) {
      return DnsResolutionException(
        hostname: uri.host,
        message: 'فشل التعرف على عنوان الخادم (${uri.host}). يرجى التحقق من صحة عنوان IP أو اسم المضيف.',
      );
    }

    // Server Unreachable / Connection Refused / Firewall Block
    if (errStr.contains('connection refused') ||
        errStr.contains('network is unreachable') ||
        errStr.contains('connection reset') ||
        errStr.contains('connection closed') ||
        errStr.contains('connection timed out') ||
        errStr.contains('no route to host') ||
        errStr.contains('socketexception') ||
        errStr.contains('clientexception') ||
        errStr.contains('failed to connect')) {
      final hostPort = uri.hasPort ? '${uri.host}:${uri.port}' : uri.host;
      return ServerUnreachableException(
        targetUrl: uri.toString(),
        message: 'تعذر الوصول إلى الخادم على ($hostPort). يرجى التأكد من تشغيل Apache (XAMPP) وسماح الجدار الناري بالاتصال.',
      );
    }

    return NetworkException(message: 'خطأ في الاتصال بالشبكة: $e');
  }

  Map<String, dynamic> _processResponse(int statusCode, String responseBody, Uri uri) {
    Map<String, dynamic> data;
    try {
      final decoded = jsonDecode(responseBody);
      if (decoded is Map<String, dynamic>) {
        data = decoded;
      } else {
        throw const FormatException('Body is not a JSON object');
      }
    } catch (_) {
      // Non-JSON server response (e.g. Apache HTML error page, PHP fatal crash)
      if (statusCode == 404) {
        throw NotFoundException(
          endpoint: uri.path,
          message: 'نقطة النهاية المطلوبة غير موجودة على الخادم (404 Not Found).\nالمسار: ${uri.path}',
        );
      }
      if (statusCode == 403) {
        throw ForbiddenException(
          message: 'تم رفض الوصول من الخادم (403 Forbidden). تحقق من إعدادات وصلاحيات Apache.',
        );
      }
      if (statusCode >= 500) {
        throw ServerException(
          statusCode: statusCode,
          message: 'حدث خطأ داخلي في الخادم ($statusCode). يرجى التحقق من سجلات PHP/Apache.',
        );
      }
      throw InvalidResponseException(
        statusCode: statusCode,
        rawBody: responseBody.length > 200 ? '${responseBody.substring(0, 200)}...' : responseBody,
        message: 'استجابة غير صالحة من الخادم (ليست بصيغة JSON). قد يكون هناك خطأ برمجي في PHP أو مسار غير صحيح.',
      );
    }

    if (statusCode == 401) {
      _onUnauthorized?.call();
      throw UnauthorizedException(
        message: data['message'] ?? 'بيانات الاعتماد غير صحيحة أو انتهت صلاحية الجلسة.',
      );
    }

    if (statusCode == 403) {
      throw ForbiddenException(
        message: data['message'] ?? 'تم رفض الوصول (403). ليس لديك الصلاحية المطلوبة لهذا الإجراء.',
      );
    }

    if (statusCode == 404) {
      throw NotFoundException(
        endpoint: uri.path,
        message: data['message'] ?? 'نقطة النهاية المطلوبة غير موجودة على الخادم (404 Not Found).',
      );
    }

    if (statusCode == 422) {
      throw ValidationException(
        message: data['message'] ?? 'يرجى مراجعة البيانات المدخلة.',
        errors: data['errors'] is Map<String, dynamic> ? data['errors'] : null,
      );
    }

    if (statusCode >= 500) {
      throw ServerException(
        statusCode: statusCode,
        message: data['message'] ?? 'حدث خطأ في الخادم ($statusCode). يرجى المحاولة لاحقاً.',
      );
    }

    if (statusCode >= 400) {
      throw ApiException(
        message: data['message'] ?? 'فشل طلب الخادم ($statusCode)',
        statusCode: statusCode,
        errors: data['errors'] is Map<String, dynamic> ? data['errors'] : null,
      );
    }

    return data;
  }

}

/// Helper model for multipart file transmissions
class MultipartFileEntry {
  final String fieldName;
  final String fileName;
  final String mimeType;
  final List<int> bytes;

  MultipartFileEntry({
    required this.fieldName,
    required this.fileName,
    required this.mimeType,
    required this.bytes,
  });
}
