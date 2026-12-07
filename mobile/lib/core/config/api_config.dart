import 'package:flutter/foundation.dart';
import '../storage/preferences_service.dart';

/// INABA API & Environment Configuration
/// Central authoritative point for backend communication. Never hardcodes machine-specific IPs.
///
/// PORTABLE ENVIRONMENT CONFIGURATION:
/// ----------------------------------------------------
/// 1. Compile-Time Environment Injection (Primary & Recommended):
///    - Full URL:  `--dart-define=INABA_API_BASE_URL=http://<LAN_IP>/INABA-PROJECT/api/v1`
///    - Host shorthand: `--dart-define=INABA_HOST=<LAN_IP>` (e.g. 192.168.1.7)
///    - Web:       `--dart-define=INABA_API_BASE_URL=http://localhost/INABA-PROJECT/api/v1`
///    - Emulator:  `--dart-define=INABA_API_BASE_URL=http://10.0.2.2/INABA-PROJECT/api/v1`
///    - Production:`--dart-define=INABA_API_BASE_URL=https://REAL_DOMAIN/api/v1`
///
/// 2. Persisted Runtime Configuration:
///    - Physical Android devices can set the LAN IP or server URL in runtime settings,
///      which is persisted in secure preferences across application restarts without recompiling.
///
/// 3. Automatic Fallbacks:
///    - Flutter Web defaults to `http://localhost/INABA-PROJECT/api/v1`.
///    - Android Studio Emulator defaults to `http://10.0.2.2/INABA-PROJECT/api/v1`.
///    - Release builds strictly disallow unencrypted localhost loopbacks.
/// ----------------------------------------------------
class ApiConfig {
  ApiConfig._();

  /// Compile-time full URL injected via --dart-define=INABA_API_BASE_URL=...
  static const String _envApiBaseUrl = String.fromEnvironment(
    'INABA_API_BASE_URL',
    defaultValue: '',
  );

  /// Compile-time host shorthand injected via --dart-define=INABA_HOST=... (e.g. 192.168.1.7)
  static const String _envApiHost = String.fromEnvironment(
    'INABA_HOST',
    defaultValue: '',
  );

  /// Compile-time host shorthand injected via --dart-define=INABA_LAN_HOST=...
  static const String _envApiLanHost = String.fromEnvironment(
    'INABA_LAN_HOST',
    defaultValue: '',
  );

  /// Preset Candidates (Strictly generic; no machine-specific hardcoded IPs)
  static const String defaultAndroidEmulatorUrl = 'http://10.0.2.2/INABA-PROJECT/api/v1';
  static const String defaultLocalhostUrl       = 'http://localhost/INABA-PROJECT/api/v1';

  /// Production endpoint constant for official verified production releases.
  /// Overridable at compile time via `--dart-define=INABA_API_BASE_URL=https://novacore.blog/api/v1`.
  static const String defaultProductionUrl = 'https://novacore.blog/api/v1';

  /// Resolves the initial base URL based on build mode, environment flags, and platform
  static String _resolveInitialBaseUrl() {
    // 1. Release Mode Guard: Prevent accidental production builds pointing to localhost
    if (kReleaseMode) {
      if (_envApiBaseUrl.isNotEmpty) {
        final sanitized = _sanitizeUrl(_envApiBaseUrl);
        if (_isLoopbackOrLocalhost(sanitized)) {
          throw StateError(
            'Security Violation: Production release build cannot point to a local loopback ($sanitized). '
            'Please build with a secure HTTPS domain via --dart-define=INABA_API_BASE_URL=https://...',
          );
        }
        return sanitized;
      }
      if (defaultProductionUrl.isNotEmpty) {
        return _sanitizeUrl(defaultProductionUrl);
      }
      // If no production domain is yet configured in release mode, keep defaultProductionUrl
      return defaultProductionUrl;
    }

    // 2. Explicit compile-time base URL
    if (_envApiBaseUrl.isNotEmpty) {
      return _sanitizeUrl(_envApiBaseUrl);
    }

    // 3. Compile-time host shorthand
    final hostShorthand = _envApiHost.isNotEmpty ? _envApiHost : _envApiLanHost;
    if (hostShorthand.isNotEmpty) {
      return _buildUrlFromHost(hostShorthand);
    }

    // 4. Platform defaults for development
    if (kIsWeb) {
      return defaultLocalhostUrl;
    }
    if (defaultTargetPlatform == TargetPlatform.android) {
      return defaultAndroidEmulatorUrl;
    }
    return defaultLocalhostUrl;
  }

  /// Active base URL (dynamic, can be updated at runtime and persisted)
  static String _activeBaseUrl = _resolveInitialBaseUrl();

  /// Change notifier for dynamic runtime URL updates
  static final ValueNotifier<String> baseUrlNotifier = ValueNotifier<String>(_activeBaseUrl);

  /// Dynamic getter for all HTTP consumers
  static String get baseUrl => _activeBaseUrl;

  /// Whether the current base URL was supplied by an explicit --dart-define compile-time flag
  static bool get isConfiguredFromEnvironment =>
      _envApiBaseUrl.isNotEmpty || _envApiHost.isNotEmpty || _envApiLanHost.isNotEmpty;

  /// Whether current active URL is the Android Studio emulator loopback (10.0.2.2)
  static bool get isEmulatorLoopback => _activeBaseUrl.contains('10.0.2.2');

  /// Whether current active URL is localhost / 127.0.0.1
  static bool get isLocalhost => _isLoopbackOrLocalhost(_activeBaseUrl);

  /// Initialize and load any persisted custom API URL (e.g. from physical device settings)
  static Future<void> init() async {
    // In production release builds, or if explicitly configured via compile-time --dart-define,
    // environment takes highest precedence and persisted runtime overrides are disabled.
    if (kReleaseMode || isConfiguredFromEnvironment) {
      return;
    }

    try {
      final savedUrl = await PreferencesService().getCustomApiBaseUrl();
      if (savedUrl != null && savedUrl.trim().isNotEmpty) {
        _activeBaseUrl = _sanitizeUrl(savedUrl);
        baseUrlNotifier.value = _activeBaseUrl;
      }
    } catch (_) {
      // Preferences failure fallback
    }
  }

  /// Set base URL dynamically at runtime with optional persistence across app restarts
  static Future<void> setBaseUrl(String url, {bool persist = true}) async {
    if (kReleaseMode) {
      // Security Guard: Dynamic API endpoint switching is strictly forbidden in Release mode
      return;
    }
    final sanitized = _sanitizeUrl(url);
    _activeBaseUrl = sanitized;
    baseUrlNotifier.value = sanitized;
    if (persist) {
      try {
        await PreferencesService().saveCustomApiBaseUrl(sanitized);
      } catch (_) {}
    }
  }

  /// Helper to configure base URL by IP or Hostname without typing the API path
  static Future<void> setHost(
    String hostOrIp, {
    int port = 80,
    bool persist = true,
    bool isHttps = false,
  }) async {
    if (kReleaseMode) {
      return;
    }
    final url = _buildUrlFromHost(hostOrIp, port: port, isHttps: isHttps);
    await setBaseUrl(url, persist: persist);
  }

  /// Clear any custom persisted base URL and reset to environment/platform default
  static Future<void> resetToDefault() async {
    if (kReleaseMode) {
      return;
    }
    try {
      await PreferencesService().saveCustomApiBaseUrl(null);
    } catch (_) {}
    _activeBaseUrl = _resolveInitialBaseUrl();
    baseUrlNotifier.value = _activeBaseUrl;
  }

  /// Runtime preset helpers
  static void useAndroidStudioEmulator() => setBaseUrl(defaultAndroidEmulatorUrl);
  static void useLocalhost()             => setBaseUrl(defaultLocalhostUrl);
  static void useLan(String hostOrIp)    => setHost(hostOrIp);

  /// Activates production API configuration.
  /// Fails clearly with a StateError if no real production URL has been configured.
  static void useProduction() {
    if (defaultProductionUrl.isEmpty) {
      throw StateError(
        'INABA Production API URL is not configured. '
        'Please launch with --dart-define=INABA_API_BASE_URL=https://REAL_DOMAIN/api/v1 '
        'or set defaultProductionUrl in ApiConfig when a verified production domain is provisioned.',
      );
    }
    setBaseUrl(defaultProductionUrl);
  }

  static String _buildUrlFromHost(String hostOrIp, {int port = 80, bool isHttps = false}) {
    var cleanHost = hostOrIp.trim();
    if (cleanHost.startsWith('http://')) {
      cleanHost = cleanHost.substring(7);
    } else if (cleanHost.startsWith('https://')) {
      cleanHost = cleanHost.substring(8);
      isHttps = true;
    }
    // Remove trailing slashes or paths if user pasted a full URL
    final slashIdx = cleanHost.indexOf('/');
    if (slashIdx != -1) {
      cleanHost = cleanHost.substring(0, slashIdx);
    }

    final scheme = isHttps ? 'https' : 'http';
    final hasExplicitPort = cleanHost.contains(':');
    final portSuffix = (!hasExplicitPort && ((!isHttps && port != 80) || (isHttps && port != 443)))
        ? ':$port'
        : '';

    return '$scheme://$cleanHost$portSuffix/INABA-PROJECT/api/v1';
  }

  static bool _isLoopbackOrLocalhost(String url) {
    final lower = url.toLowerCase();
    return lower.contains('localhost') ||
        lower.contains('127.0.0.1') ||
        lower.contains('10.0.2.2') ||
        lower.contains('0.0.0.0');
  }

  /// Sanitize trailing slash
  static String _sanitizeUrl(String url) {
    var trimmed = url.trim();
    if (trimmed.endsWith('/')) {
      trimmed = trimmed.substring(0, trimmed.length - 1);
    }
    return trimmed;
  }


  /// Resolves an asset or profile photo path into an absolute URL using the active backend base host
  static String? resolveAssetUrl(String? rawPath, {String? overrideBaseUrl}) {
    if (rawPath == null || rawPath.trim().isEmpty) return null;
    var clean = rawPath.trim().replaceAll(r'\', '/');

    final base = overrideBaseUrl ?? _activeBaseUrl;
    final uri = Uri.tryParse(base);
    if (uri == null || !uri.hasScheme || !uri.hasAuthority) {
      return clean;
    }

    final origin = '${uri.scheme}://${uri.authority}';

    // Determine the project base path from activeBaseUrl (e.g., "/INABA-PROJECT" from "/INABA-PROJECT/api/v1")
    var projectBasePath = uri.path;
    if (projectBasePath.endsWith('/api/v1')) {
      projectBasePath = projectBasePath.substring(0, projectBasePath.length - '/api/v1'.length);
    } else if (projectBasePath.endsWith('/api')) {
      projectBasePath = projectBasePath.substring(0, projectBasePath.length - '/api'.length);
    }
    projectBasePath = projectBasePath.replaceAll(RegExp(r'/+$'), '');
    final isRootDomain = projectBasePath.isEmpty;

    // If already absolute: rewrite any local loopback host to match the active host when on Android/network
    if (clean.startsWith('http://') || clean.startsWith('https://')) {
      final parsed = Uri.tryParse(clean);
      if (parsed != null) {
        if ((parsed.host == 'localhost' || parsed.host == '127.0.0.1') &&
            uri.host != 'localhost' &&
            uri.host != '127.0.0.1') {
          var rewrittenPath = parsed.path;
          if (isRootDomain) {
            rewrittenPath = rewrittenPath
                .replaceFirst('/INABA-PROJECT/website', '')
                .replaceFirst('/INABA-PROJECT', '')
                .replaceFirst('/website', '');
          }
          if (!rewrittenPath.startsWith('/')) rewrittenPath = '/$rewrittenPath';
          return '$origin$rewrittenPath${parsed.hasQuery ? '?${parsed.query}' : ''}';
        }
        if (isRootDomain && (clean.contains('/INABA-PROJECT/website/') || clean.contains('/INABA-PROJECT/'))) {
          var path = parsed.path
              .replaceFirst('/INABA-PROJECT/website', '')
              .replaceFirst('/INABA-PROJECT', '')
              .replaceFirst('/website', '');
          if (!path.startsWith('/')) path = '/$path';
          return '$origin$path${parsed.hasQuery ? '?${parsed.query}' : ''}';
        }
      }
      return clean;
    }

    // Ensure leading slash for uniform matching
    if (!clean.startsWith('/')) {
      clean = '/$clean';
    }

    // Eliminate duplicate segments
    clean = clean.replaceAll('/INABA-PROJECT/INABA-PROJECT', '/INABA-PROJECT');
    clean = clean.replaceAll('/website/website', '/website');
    clean = clean.replaceAll('/website/api/', '/api/');

    if (isRootDomain) {
      // Production or Root Domain environment (e.g. https://novacore.blog)
      // Normalize any legacy XAMPP paths by stripping /INABA-PROJECT and /website
      clean = clean
          .replaceFirst('/INABA-PROJECT/website', '')
          .replaceFirst('/INABA-PROJECT', '')
          .replaceFirst('/website', '');
      if (!clean.startsWith('/')) {
        clean = '/$clean';
      }
      return '$origin$clean';
    } else {
      // Subdirectory development environment (e.g. XAMPP http://10.0.2.2/INABA-PROJECT)
      if (clean.startsWith('$projectBasePath/website/')) {
        return '$origin$clean';
      }
      if (clean.startsWith('$projectBasePath/')) {
        final afterProject = clean.substring(projectBasePath.length + 1);
        if (afterProject.startsWith('website/') || afterProject.startsWith('api/')) {
          return '$origin$clean';
        }
        return '$origin$projectBasePath/website/$afterProject';
      }
      if (clean.startsWith('/api/')) {
        return '$origin$projectBasePath$clean';
      }
      if (clean.startsWith('/website/')) {
        return '$origin$projectBasePath$clean';
      }
      final pathWithoutSlash = clean.startsWith('/') ? clean.substring(1) : clean;
      return '$origin$projectBasePath/website/$pathWithoutSlash';
    }
  }

  // Network Timeout settings
  static const Duration timeoutDuration = Duration(seconds: 20);

  // Core API Endpoints (matching backend /api/v1/)
  static const String authLogin               = '/auth/login.php';
  static const String authLogout              = '/auth/logout.php';
  static const String authMe                  = '/auth/me.php';
  static const String authRegister            = '/auth/register.php';
  static const String userProfile             = '/user/profile.php';
  static const String userChangePassword      = '/user/change-password.php';
  static const String userAvatar              = '/user/avatar.php';
  static const String requesterDashboard      = '/requester/dashboard.php';
  static const String requesterRequests       = '/requester/requests.php';
  static const String requesterRequestDetails = '/requester/request-details.php';
  static const String requesterBeneficiaries   = '/requester/beneficiaries.php';
  static const String requesterNewRequest      = '/requester/new-request.php';
  static const String requesterEvidence        = '/requester/evidence.php';
  static const String requesterCertificate     = '/requester/certificate.php';
  static const String requesterPayment         = '/requester/payment.php';
  static const String contact                  = '/contact.php';
  static const String verifyCertificate        = '/verify-certificate.php';
  static const String notifications           = '/notifications/index.php';
  static const String notificationsUnreadCount = '/notifications/unread-count.php';
  static const String notificationsMarkRead   = '/notifications/mark-read.php';

  // Admin API Endpoints (matching backend /api/v1/admin/ contract)
  static const String adminDashboard                  = '/admin/dashboard.php';
  static const String adminRequests                   = '/admin/requests.php';
  static const String adminRequestDetails             = '/admin/request-details.php';
  static const String adminUsers                      = '/admin/users.php';
  static const String adminUserDetails                = '/admin/user-details.php';
  static const String adminPerformerApplications      = '/admin/performer-applications.php';
  static const String adminPerformerApplicationDetails = '/admin/performer-application-details.php';
  static const String adminReviewsOverview             = '/admin/reviews-overview.php';
  static const String adminAssignments                = '/admin/assignments.php';
  static const String adminAssignmentDetails           = '/admin/assignment-details.php';
  static const String adminPayments                    = '/admin/payments.php';
  static const String adminCertificates                = '/admin/certificates.php';
  static const String adminMessages                    = '/admin/messages.php';
  static const String adminAuditLogs                   = '/admin/audit-logs.php';
  static const String adminReports                     = '/admin/reports.php';
  static const String adminSettings                    = '/admin/settings.php';
  static const String adminNotifications               = '/admin/notifications.php';

  // Supervisor API Endpoints (matching backend /api/v1/supervisor/ contract)
  static const String supervisorDashboard              = '/supervisor/dashboard.php';
  static const String supervisorAssignments            = '/supervisor/assignments.php';
  static const String supervisorAssignmentDetails      = '/supervisor/assignment-details.php';
  static const String supervisorReviews                = '/supervisor/reviews.php';
  static const String supervisorReviewDetails          = '/supervisor/review-details.php';
  static const String supervisorVerifyStep             = '/supervisor/verify-step.php';
  static const String supervisorReviewFinal            = '/supervisor/review-final.php';
  static const String supervisorReviewHistory          = '/supervisor/review-history.php';
  static const String supervisorEvidenceStream         = '/supervisor/evidence-stream.php';

  // Performer API Endpoints (matching backend /api/v1/performer/ contract)
  static const String performerDashboard          = '/performer/dashboard.php';
  static const String performerAssignments        = '/performer/assignments.php';
  static const String performerAssignmentDetails  = '/performer/assignment-details.php';
  static const String performerAcceptAssignment   = '/performer/accept-assignment.php';
  static const String performerDeclineAssignment  = '/performer/decline-assignment.php';
  static const String performerExecution          = '/performer/execution.php';
  static const String performerStartExecution      = '/performer/start-execution.php';
  static const String performerStepAction          = '/performer/step-action.php';
  static const String performerEvidence            = '/performer/evidence.php';
  static const String performerUploadEvidence      = '/performer/upload-evidence.php';
  static const String performerReplaceEvidence     = '/performer/replace-evidence.php';
  static const String performerAchievements        = '/performer/achievements.php';

  /// Resolves the authenticated evidence stream URL for a given evidence ID
  static String getEvidenceStreamUrl(int evidenceId) {
    return '$_activeBaseUrl/performer/evidence.php?action=stream&id=$evidenceId';
  }

  /// Resolves the canonical website certificate view URL for a given request ID
  static String getCertificateWebUrl(int requestId) {
    final uri = Uri.tryParse(_activeBaseUrl);
    if (uri != null && uri.hasScheme && uri.hasAuthority) {
      final origin = '${uri.scheme}://${uri.authority}';
      var projectBasePath = uri.path;
      if (projectBasePath.endsWith('/api/v1')) {
        projectBasePath = projectBasePath.substring(0, projectBasePath.length - '/api/v1'.length);
      } else if (projectBasePath.endsWith('/api')) {
        projectBasePath = projectBasePath.substring(0, projectBasePath.length - '/api'.length);
      }
      projectBasePath = projectBasePath.replaceAll(RegExp(r'/+$'), '');
      final base = projectBasePath.isNotEmpty ? projectBasePath : '/INABA-PROJECT';
      return '$origin$base/website/requester/certificate.php?request_id=$requestId';
    }
    return '/INABA-PROJECT/website/requester/certificate.php?request_id=$requestId';
  }
}
