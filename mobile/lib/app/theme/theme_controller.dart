import 'package:flutter/material.dart';
import '../../core/storage/preferences_service.dart';

/// Central INABA Theme Mode Controller
/// Supports: System default, Light, and Dark modes with local persistence.
class InabaThemeController extends ChangeNotifier {
  ThemeMode _themeMode = ThemeMode.system;
  final PreferencesService _prefs = PreferencesService();

  InabaThemeController() {
    _loadSavedThemeMode();
  }

  ThemeMode get themeMode => _themeMode;

  Future<void> _loadSavedThemeMode() async {
    final savedMode = await _prefs.getThemeMode();
    if (savedMode != null && savedMode.isNotEmpty) {
      switch (savedMode.toLowerCase()) {
        case 'light':
          _themeMode = ThemeMode.light;
          break;
        case 'dark':
          _themeMode = ThemeMode.dark;
          break;
        case 'system':
        default:
          _themeMode = ThemeMode.system;
          break;
      }
      notifyListeners();
    }
  }

  void setThemeMode(ThemeMode mode) {
    if (_themeMode != mode) {
      _themeMode = mode;
      final modeStr = mode == ThemeMode.light
          ? 'light'
          : (mode == ThemeMode.dark ? 'dark' : 'system');
      _prefs.saveThemeMode(modeStr);
      notifyListeners();
    }
  }

  void toggleTheme() {
    if (_themeMode == ThemeMode.dark) {
      setThemeMode(ThemeMode.light);
    } else {
      setThemeMode(ThemeMode.dark);
    }
  }
}

/// InheritedWidget providing theme state down the widget tree
class ThemeScope extends InheritedNotifier<InabaThemeController> {
  const ThemeScope({
    super.key,
    required InabaThemeController controller,
    required super.child,
  }) : super(notifier: controller);

  static InabaThemeController of(BuildContext context) {
    final scope = context.dependOnInheritedWidgetOfExactType<ThemeScope>();
    assert(scope != null, 'No ThemeScope found in context');
    return scope!.notifier!;
  }
}
