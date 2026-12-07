import 'dart:async';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

/// Local User Preferences Service for INABA Mobile
/// Handles non-sensitive user settings: Preferred Language, Theme Mode,
/// and Development API Base URL Overrides.
///
/// ARCHITECTURAL ISOLATION RULE:
/// ----------------------------------------------------
/// Authentication tokens MUST continue using [SecureStorageService].
/// Auth credentials and session tokens are NEVER stored in general preferences.
/// General preferences are segregated under `inaba_pref_*` keys.
/// ----------------------------------------------------
class PreferencesService {
  static final PreferencesService _instance = PreferencesService._internal();
  factory PreferencesService() => _instance;
  PreferencesService._internal();

  static const String _keyLanguage = 'inaba_pref_language';
  static const String _keyThemeMode = 'inaba_pref_theme_mode';
  static const String _keyApiBaseUrl = 'inaba_pref_api_base_url';

  final FlutterSecureStorage _storage = const FlutterSecureStorage(
    aOptions: AndroidOptions(encryptedSharedPreferences: true),
    iOptions: IOSOptions(accessibility: KeychainAccessibility.first_unlock),
  );

  /// Retrieve persisted language code ('ar', 'en', 'ur', 'id')
  Future<String?> getLanguage() async {
    try {
      return await _storage.read(key: _keyLanguage);
    } catch (_) {
      return null;
    }
  }

  /// Persist selected language code
  Future<void> saveLanguage(String code) async {
    try {
      await _storage.write(key: _keyLanguage, value: code.toLowerCase().trim());
    } catch (_) {}
  }

  /// Retrieve persisted theme mode ('system', 'light', 'dark')
  Future<String?> getThemeMode() async {
    try {
      return await _storage.read(key: _keyThemeMode);
    } catch (_) {
      return null;
    }
  }

  /// Persist selected theme mode
  Future<void> saveThemeMode(String mode) async {
    try {
      await _storage.write(key: _keyThemeMode, value: mode.toLowerCase().trim());
    } catch (_) {}
  }

  /// Retrieve persisted custom development API base URL
  Future<String?> getCustomApiBaseUrl() async {
    try {
      return await _storage.read(key: _keyApiBaseUrl);
    } catch (_) {
      return null;
    }
  }

  /// Persist or clear custom development API base URL
  Future<void> saveCustomApiBaseUrl(String? url) async {
    try {
      if (url == null || url.trim().isEmpty) {
        await _storage.delete(key: _keyApiBaseUrl);
      } else {
        await _storage.write(key: _keyApiBaseUrl, value: url.trim());
      }
    } catch (_) {}
  }

  /// Wipe all local preferences (e.g. factory reset or account wipe)
  Future<void> clearPreferences() async {
    try {
      await _storage.delete(key: _keyLanguage);
      await _storage.delete(key: _keyThemeMode);
      await _storage.delete(key: _keyApiBaseUrl);
    } catch (_) {}
  }
}
