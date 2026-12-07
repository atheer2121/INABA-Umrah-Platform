/// Comprehensive System Error Exceptions
/// Standardized across all INABA Mobile REST communications.
class ApiException implements Exception {
  final String message;
  final int? statusCode;
  final Map<String, dynamic>? errors;

  ApiException({
    required this.message,
    this.statusCode,
    this.errors,
  });

  @override
  String toString() => 'ApiException: $message (status: $statusCode)';
}

/// Generic base class for all network-layer transport failures.
class NetworkException extends ApiException {
  NetworkException({super.message = 'تعذر الاتصال بالخادم. يرجى التحقق من اتصال الإنترنت.'})
      : super(statusCode: 0);
}

/// Connection or read/write timeout (exceeded configured duration).
class ConnectionTimeoutException extends NetworkException {
  ConnectionTimeoutException({
    super.message = 'انتهت مهلة الاتصال بالخادم. يرجى التحقق من تشغيل الخادم واستقرار الشبكة.',
  });
}

/// Host machine or server cannot be reached (e.g. SocketException, Connection Refused, Firewall drop).
class ServerUnreachableException extends NetworkException {
  final String? targetUrl;

  ServerUnreachableException({
    super.message = 'تعذر الوصول إلى الخادم. يرجى التأكد من تشغيل Apache (XAMPP) وسماح الجدار الناري بالاتصال.',
    this.targetUrl,
  });
}

/// Hostname cannot be resolved via DNS.
class DnsResolutionException extends NetworkException {
  final String? hostname;

  DnsResolutionException({
    super.message = 'فشل التعرف على عنوان الخادم (DNS). تحقق من صحة عنوان IP أو اسم المضيف.',
    this.hostname,
  });
}

/// HTTP 401: Unauthorized (Invalid credentials on login, or expired session token).
class UnauthorizedException extends ApiException {
  UnauthorizedException({super.message = 'بيانات الاعتماد غير صحيحة أو انتهت صلاحية الجلسة.'})
      : super(statusCode: 401);
}

/// HTTP 403: Forbidden (Authenticated user lacks required role/permission).
class ForbiddenException extends ApiException {
  ForbiddenException({super.message = 'تم رفض الوصول (403). ليس لديك الصلاحية المطلوبة لهذا الإجراء.'})
      : super(statusCode: 403);
}

/// HTTP 404: Not Found (Requested API endpoint or resource does not exist).
class NotFoundException extends ApiException {
  final String? endpoint;

  NotFoundException({
    super.message = 'نقطة النهاية المطلوبة غير موجودة على الخادم (404 Not Found).',
    this.endpoint,
  }) : super(statusCode: 404);
}

/// HTTP 422: Unprocessable Entity (Field validation failure).
class ValidationException extends ApiException {
  ValidationException({
    required super.message,
    super.errors,
  }) : super(statusCode: 422);
}

/// HTTP 5xx: Backend Server Error (Fatal PHP error, SQL failure, or 500 status code).
class ServerException extends ApiException {
  ServerException({
    super.message = 'حدث خطأ داخلي في الخادم (500). يرجى مراجعة سجلات الخادم.',
    super.statusCode = 500,
  });
}


/// Server returned a non-JSON response body (e.g. Apache HTML error page, PHP notice/warning dump).
class InvalidResponseException extends ApiException {
  final String? rawBody;

  InvalidResponseException({
    super.message = 'استجابة غير صالحة من الخادم (ليست بصيغة JSON). يرجى التحقق من مخرجات PHP.',
    super.statusCode,
    this.rawBody,
  });
}

