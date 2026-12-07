import 'dart:async';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

/// Secure Token Storage Layer
/// Uses Android Keystore, iOS Keychain, and Web Storage mechanism.
/// Strictly persists only the session token and minimal safe identifiers.
/// NEVER stores passwords or sensitive credentials.
class SecureStorageService {
  static final SecureStorageService _instance = SecureStorageService._internal();
  factory SecureStorageService() => _instance;
  SecureStorageService._internal();

  static const String _keyAuthToken = 'inaba_auth_token';

  final FlutterSecureStorage _storage = const FlutterSecureStorage(
    aOptions: AndroidOptions(
      encryptedSharedPreferences: true,
    ),
    iOptions: IOSOptions(
      accessibility: KeychainAccessibility.first_unlock,
    ),
  );

  /// Retrieve persisted session Bearer token
  Future<String?> getAuthToken() async {
    try {
      return await _storage.read(key: _keyAuthToken);
    } catch (_) {
      return null;
    }
  }

  /// Persist session Bearer token upon successful authentication
  Future<void> saveAuthToken(String token) async {
    try {
      await _storage.write(key: _keyAuthToken, value: token);
    } catch (_) {}
  }

  /// Wipe session Bearer token on logout or HTTP 401
  Future<void> clearAuthToken() async {
    try {
      await _storage.delete(key: _keyAuthToken);
    } catch (_) {}
  }
}
