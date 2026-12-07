import 'dart:async';
import 'package:flutter/foundation.dart';
import 'package:flutter/painting.dart';
import '../api/api_client.dart';
import '../config/api_config.dart';
import '../errors/exceptions.dart';
import '../models/user_model.dart';
import '../storage/secure_storage_service.dart';
import '../widgets/common_states.dart';

/// Structured result returned by AuthState.register()
class RegistrationResult {
  final bool success;
  final String message;
  final Map<String, dynamic>? data;
  final Map<String, dynamic>? fieldErrors;

  const RegistrationResult({
    required this.success,
    required this.message,
    this.data,
    this.fieldErrors,
  });
}

/// Authentication State Enum
enum AuthStatus {
  uninitialized,
  authenticating,
  authenticated,
  unauthenticated,
}

/// Core Authentication State Provider
/// Handles real secure token persistence, startup session restoration,
/// multi-role workspace switching, and HTTP 401 invalidation.
class AuthState extends ChangeNotifier {
  static final AuthState _instance = AuthState._internal();
  factory AuthState() => _instance;

  AuthState._internal() {
    // Connect HTTP 401 callback for immediate auto-logout on expired session
    _apiClient.setOnUnauthorized(() {
      _handleUnauthorizedSession();
    });
  }

  final ApiClient _apiClient = ApiClient();
  final SecureStorageService _storage = SecureStorageService();

  AuthStatus _status = AuthStatus.uninitialized;
  UserModel? _currentUser;
  UserRole? _activeRole;
  String? _token;
  String? _lastError;
  bool _isLoggingOut = false;
  bool _isBootstrapping = false;
  bool _isHandling401 = false;
  bool _sessionExpiredNoticePending = false;
  InabaErrorType? _bootstrapError;
  bool _isRetryingCheckAuth = false;
  void Function()? _onSessionExpiredRedirect;

  AuthStatus get status => _status;
  UserModel? get currentUser => _currentUser;
  UserModel? get user => _currentUser;
  UserRole? get activeRole => _activeRole;
  String? get token => _token;
  String? get lastError => _lastError;
  bool get isLoggingOut => _isLoggingOut;
  bool get isBootstrapping => _isBootstrapping;
  bool get sessionExpiredNoticePending => _sessionExpiredNoticePending;
  InabaErrorType? get bootstrapError => _bootstrapError;
  bool get isRetryingCheckAuth => _isRetryingCheckAuth;
  bool get isAuthenticated => _status == AuthStatus.authenticated && _currentUser != null;

  /// Register navigation callback for safe global 401 session expiration
  void setOnSessionExpiredRedirect(void Function()? callback) {
    _onSessionExpiredRedirect = callback;
  }

  /// Clear session expired pending notice once acknowledged by UI
  void clearSessionExpiredNotice() {
    _sessionExpiredNoticePending = false;
  }

  /// Bootstrap authentication check: Restores session from secure storage.
  /// Strictly preserves saved Bearer token on transient network/server failures;
  /// only confirmed authentication failures (HTTP 401 / UnauthorizedException)
  /// destroy the stored session credentials.
  Future<void> checkAuth() async {
    _isBootstrapping = true;
    _bootstrapError = null;

    final savedToken = await _storage.getAuthToken();
    if (savedToken == null || savedToken.isEmpty) {
      _clearSessionInMemory();
      _status = AuthStatus.unauthenticated;
      _isBootstrapping = false;
      notifyListeners();
      return;
    }

    _token = savedToken;
    _apiClient.setAuthToken(savedToken);

    try {
      final response = await _apiClient.get(ApiConfig.authMe);
      if (response['success'] == true && response['data']?['user'] != null) {
        _currentUser = UserModel.fromJson(response['data']['user'] as Map<String, dynamic>);
        _status = AuthStatus.authenticated;
        _bootstrapError = null;
        _resolveDefaultRole();
      } else {
        // Confirmed backend invalid/unauthenticated payload
        await _clearCompleteSession();
        _status = AuthStatus.unauthenticated;
        _bootstrapError = null;
      }
    } on UnauthorizedException {
      // Confirmed auth failure: token is definitively invalid / expired
      await _clearCompleteSession();
      _status = AuthStatus.unauthenticated;
      _bootstrapError = null;
    } on NetworkException {
      // Network failure: DO NOT delete token or invalidate local session
      _bootstrapError = InabaErrorType.network;
      // Stored token is preserved for retry
    } on ServerException {
      // Server failure (5xx): DO NOT delete token
      _bootstrapError = InabaErrorType.server;
      // Stored token is preserved for retry
    } on ApiException catch (e) {
      if (e.statusCode == 401) {
        await _clearCompleteSession();
        _status = AuthStatus.unauthenticated;
        _bootstrapError = null;
      } else if (e.statusCode != null && e.statusCode! >= 500) {
        _bootstrapError = InabaErrorType.server;
      } else {
        _bootstrapError = InabaErrorType.generic;
      }
    } catch (_) {
      // Unknown non-auth error: DO NOT delete token
      _bootstrapError = InabaErrorType.generic;
    } finally {
      _isBootstrapping = false;
    }
    notifyListeners();
  }

  /// Safe cold-boot retry for read-only session restoration.
  /// Reuses the existing stored Bearer token without calling login or generating new tokens.
  Future<void> retryCheckAuth() async {
    if (_isRetryingCheckAuth || _isBootstrapping) return;
    _isRetryingCheckAuth = true;
    _bootstrapError = null;
    notifyListeners();

    try {
      await checkAuth();
    } finally {
      _isRetryingCheckAuth = false;
      notifyListeners();
    }
  }

  /// Perform login against backend API and persist token securely
  Future<bool> login(String loginIdentifier, String password) async {
    _lastError = null;
    _status = AuthStatus.authenticating;
    notifyListeners();

    try {
      final response = await _apiClient.post(
        ApiConfig.authLogin,
        body: {
          'login_identifier': loginIdentifier,
          'password': password,
        },
      );

      if (response['success'] == true && response['data'] != null) {
        final data = response['data'] as Map<String, dynamic>;
        final token = data['token']?.toString();

        if (token != null && token.isNotEmpty && data['user'] != null) {
          _token = token;
          _apiClient.setAuthToken(token);
          // Persist token in secure storage
          await _storage.saveAuthToken(token);

          _currentUser = UserModel.fromJson(data['user'] as Map<String, dynamic>);
          _status = AuthStatus.authenticated;
          _resolveDefaultRole();
          notifyListeners();
          return true;
        }
      }
      _lastError = response['message']?.toString() ?? 'فشل تسجيل الدخول';
      _status = AuthStatus.unauthenticated;
      notifyListeners();
      return false;
    } on UnauthorizedException catch (e) {
      _lastError = e.message.isNotEmpty ? e.message : 'بيانات الاعتماد غير صحيحة. تأكد من صحة رقم الهوية وكلمة المرور.';
      _status = AuthStatus.unauthenticated;
      notifyListeners();
      return false;
    } on ValidationException catch (e) {
      _lastError = e.message;
      _status = AuthStatus.unauthenticated;
      notifyListeners();
      return false;
    } on ForbiddenException catch (e) {
      _lastError = e.message;
      _status = AuthStatus.unauthenticated;
      notifyListeners();
      return false;
    } on NotFoundException catch (e) {
      _lastError = e.message;
      _status = AuthStatus.unauthenticated;
      notifyListeners();
      return false;
    } on NetworkException catch (e) {
      _lastError = e.message;
      _status = AuthStatus.unauthenticated;
      notifyListeners();
      return false;
    } on ServerException catch (e) {
      _lastError = e.message;
      _status = AuthStatus.unauthenticated;
      notifyListeners();
      return false;
    } on ApiException catch (e) {
      _lastError = e.message;
      _status = AuthStatus.unauthenticated;
      notifyListeners();
      return false;
    } catch (_) {
      _lastError = 'حدث خطأ غير متوقع. حاول مرة أخرى.';
      _status = AuthStatus.unauthenticated;
      notifyListeners();
      return false;
    }
  }

  /// Bridge to register a new user without modifying current session state.
  /// Sends payload to authRegister endpoint, preserves typed exceptions,
  /// returns a safe structured result, and does NOT store tokens or auto-login.
  Future<RegistrationResult> register(Map<String, dynamic> payload) async {
    try {
      final response = await _apiClient.post(
        ApiConfig.authRegister,
        body: payload,
      );

      final isSuccess = response['success'] == true;
      final message = response['message']?.toString() ??
          (isSuccess ? 'تم إنشاء الحساب بنجاح' : 'فشل إنشاء الحساب');
      final data = response['data'] is Map<String, dynamic>
          ? response['data'] as Map<String, dynamic>
          : null;

      return RegistrationResult(
        success: isSuccess,
        message: message,
        data: data,
      );
    } on ValidationException catch (e) {
      return RegistrationResult(
        success: false,
        message: e.message,
        fieldErrors: e.errors,
      );
    } on NetworkException catch (e) {
      return RegistrationResult(
        success: false,
        message: e.message,
      );
    } on ServerException catch (e) {
      return RegistrationResult(
        success: false,
        message: e.message,
      );
    } on ApiException catch (e) {
      return RegistrationResult(
        success: false,
        message: e.message,
        fieldErrors: e.errors,
      );
    } catch (_) {
      return const RegistrationResult(
        success: false,
        message: 'حدث خطأ غير متوقع. حاول مرة أخرى.',
      );
    }
  }

  /// Update profile details (full_name, email, phone_number) via supported /api/v1/user/profile.php
  Future<Map<String, dynamic>> updateProfile({
    required String fullName,
    required String email,
    required String phoneNumber,
  }) async {
    try {
      final response = await _apiClient.post(
        ApiConfig.userProfile,
        body: {
          'full_name': fullName,
          'email': email,
          'phone_number': phoneNumber,
        },
      );

      final isSuccess = response['success'] == true;
      if (isSuccess && response['data']?['user'] != null) {
        final userData = response['data']['user'] as Map<String, dynamic>;
        // Preserve existing roles if not included in profile payload
        if (userData['roles'] == null && _currentUser != null) {
          userData['roles'] = _currentUser!.roles.map((r) => r.code).toList();
        }
        _currentUser = UserModel.fromJson(userData);
        notifyListeners();
      }

      return {
        'success': isSuccess,
        'message': response['message']?.toString() ??
            (isSuccess ? 'تم تحديث البيانات الشخصية بنجاح.' : 'فشل تحديث البيانات.'),
        'errors': response['errors'],
      };
    } on ValidationException catch (e) {
      return {
        'success': false,
        'message': e.message,
        'errors': e.errors,
      };
    } on NetworkException catch (e) {
      return {
        'success': false,
        'message': e.message,
      };
    } on ServerException catch (e) {
      return {
        'success': false,
        'message': e.message,
      };
    } on ApiException catch (e) {
      return {
        'success': false,
        'message': e.message,
        'errors': e.errors,
      };
    } catch (_) {
      return {
        'success': false,
        'message': 'حدث خطأ غير متوقع أثناء تحديث البيانات.',
      };
    }
  }

  /// Change password for authenticated user via supported /api/v1/user/change-password.php
  Future<Map<String, dynamic>> changePassword({
    required String currentPassword,
    required String newPassword,
    required String newPasswordConfirmation,
  }) async {
    try {
      final response = await _apiClient.post(
        ApiConfig.userChangePassword,
        body: {
          'current_password': currentPassword,
          'new_password': newPassword,
          'new_password_confirmation': newPasswordConfirmation,
        },
      );

      final isSuccess = response['success'] == true;
      return {
        'success': isSuccess,
        'message': response['message']?.toString() ??
            (isSuccess ? 'تم تغيير كلمة المرور بنجاح.' : 'تعذر تغيير كلمة المرور.'),
        'errors': response['errors'],
      };
    } on ValidationException catch (e) {
      return {
        'success': false,
        'message': e.message,
        'errors': e.errors,
      };
    } on NetworkException catch (e) {
      return {
        'success': false,
        'message': e.message,
      };
    } on ServerException catch (e) {
      return {
        'success': false,
        'message': e.message,
      };
    } on ApiException catch (e) {
      return {
        'success': false,
        'message': e.message,
        'errors': e.errors,
      };
    } catch (_) {
      return {
        'success': false,
        'message': 'حدث خطأ غير متوقع أثناء تغيير كلمة المرور.',
      };
    }
  }

  /// Upload and update user profile avatar via supported /api/v1/user/avatar.php
  Future<Map<String, dynamic>> uploadAvatar({
    required List<int> bytes,
    required String fileName,
    String mimeType = 'image/jpeg',
  }) async {
    try {
      final response = await _apiClient.uploadMultipart(
        ApiConfig.userAvatar,
        fields: {},
        files: [
          MultipartFileEntry(
            fieldName: 'profile_photo',
            fileName: fileName,
            mimeType: mimeType,
            bytes: bytes,
          ),
        ],
      );

      final isSuccess = response['success'] == true;
      if (isSuccess) {
        final newAvatarUrl = response['data']?['avatar_url']?.toString();
        final newProfileImagePath = response['data']?['profile_image_path']?.toString();
        // Clear cached image memory so new avatar displays immediately everywhere
        PaintingBinding.instance.imageCache.clear();
        PaintingBinding.instance.imageCache.clearLiveImages();
        if (_currentUser != null) {
          _currentUser = _currentUser!.copyWith(
            avatarUrl: newAvatarUrl,
            profileImagePath: newProfileImagePath ?? newAvatarUrl,
          );
          notifyListeners();
        }
        await refreshCurrentUser();
      }

      return {
        'success': isSuccess,
        'message': response['message']?.toString() ??
            (isSuccess ? 'تم تحديث الصورة الشخصية بنجاح.' : 'تعذر تحديث الصورة الشخصية.'),
        'avatar_url': response['data']?['avatar_url'],
        'errors': response['errors'],
      };
    } on ValidationException catch (e) {
      return {
        'success': false,
        'message': e.message,
        'errors': e.errors,
      };
    } on NetworkException catch (e) {
      return {
        'success': false,
        'message': e.message,
      };
    } on ServerException catch (e) {
      return {
        'success': false,
        'message': e.message,
      };
    } on ApiException catch (e) {
      return {
        'success': false,
        'message': e.message,
        'errors': e.errors,
      };
    } catch (_) {
      return {
        'success': false,
        'message': 'حدث خطأ غير متوقع أثناء رفع الصورة.',
      };
    }
  }

  /// Remove profile photo and restore initials avatar
  Future<Map<String, dynamic>> removeAvatar() async {
    try {
      final response = await _apiClient.post(
        ApiConfig.userAvatar,
        body: {'action': 'remove'},
      );

      final isSuccess = response['success'] == true;
      if (isSuccess) {
        PaintingBinding.instance.imageCache.clear();
        PaintingBinding.instance.imageCache.clearLiveImages();
        if (_currentUser != null) {
          _currentUser = _currentUser!.copyWith(
            clearAvatar: true,
          );
          notifyListeners();
        }
        await refreshCurrentUser();
      }

      return {
        'success': isSuccess,
        'message': response['message']?.toString() ??
            (isSuccess ? 'تم حذف الصورة الشخصية بنجاح.' : 'تعذر حذف الصورة الشخصية.'),
      };
    } on ApiException catch (e) {
      return {
        'success': false,
        'message': e.message,
      };
    } catch (_) {
      return {
        'success': false,
        'message': 'حدث خطأ غير متوقع أثناء حذف الصورة.',
      };
    }
  }

  /// Refresh authenticated user record from backend API
  Future<void> refreshCurrentUser() async {
    try {
      final response = await _apiClient.get(ApiConfig.authMe);
      if (response['success'] == true && response['data']?['user'] != null) {
        _currentUser = UserModel.fromJson(response['data']['user'] as Map<String, dynamic>);
        notifyListeners();
      }
    } catch (_) {
      // Best-effort background sync
    }
  }

  /// Update current user instance in memory and notify listeners
  void updateCurrentUser(UserModel updated) {
    _currentUser = updated;
    notifyListeners();
  }

  /// Select active workspace role for multi-role accounts
  void setActiveRole(UserRole role) {
    if (_currentUser?.roles.contains(role) == true) {
      _activeRole = role;
      notifyListeners();
    }
  }

  /// Resolve default role upon authentication according to INABA Mobile Policy:
  /// 1. Performer (full mobile experience)
  /// 2. Requester (full mobile experience)
  /// 3. Admin / Supervisor (web-first notice flow for pure web roles)
  void _resolveDefaultRole() {
    if (_currentUser == null || _currentUser!.roles.isEmpty) {
      _activeRole = null;
      return;
    }

    if (_currentUser!.roles.contains(UserRole.performer)) {
      _activeRole = UserRole.performer;
    } else if (_currentUser!.roles.contains(UserRole.requester)) {
      _activeRole = UserRole.requester;
    } else if (_currentUser!.roles.contains(UserRole.admin)) {
      _activeRole = UserRole.admin;
    } else if (_currentUser!.roles.contains(UserRole.supervisor)) {
      _activeRole = UserRole.supervisor;
    } else {
      _activeRole = _currentUser!.roles.first;
    }
  }

  /// Perform logout: notifies backend and deletes token from secure storage.
  /// Guarded against duplicate taps or multiple concurrent logout requests.
  Future<void> logout() async {
    if (_isLoggingOut) return;
    _isLoggingOut = true;
    notifyListeners();

    try {
      if (_token != null && _token!.isNotEmpty) {
        await _apiClient.post(ApiConfig.authLogout);
      }
    } catch (_) {
      // Best-effort logout notification
    } finally {
      await _clearCompleteSession();
      _isLoggingOut = false;
      notifyListeners();
    }
  }

  /// Global HTTP 401 callback handler.
  /// - Silently clears invalid token during cold startup bootstrapping
  /// - Debounces concurrent 401 responses to prevent navigation storms / duplicate snackbars
  /// - Clears local session and triggers navigation back to login
  void _handleUnauthorizedSession() {
    if (_isBootstrapping) {
      _clearCompleteSession();
      return;
    }

    if (_isHandling401) return;
    if (_status == AuthStatus.unauthenticated && _token == null) return;

    _isHandling401 = true;
    _sessionExpiredNoticePending = true;

    _clearCompleteSession().then((_) {
      _isHandling401 = false;
      notifyListeners();
      _onSessionExpiredRedirect?.call();
    });
  }

  Future<void> _clearCompleteSession() async {
    _clearSessionInMemory();
    await _storage.clearAuthToken();
  }

  void _clearSessionInMemory() {
    _status = AuthStatus.unauthenticated;
    _currentUser = null;
    _activeRole = null;
    _token = null;
    _apiClient.setAuthToken(null);
  }
}
