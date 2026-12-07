import 'dart:ui';
import 'package:flutter/material.dart';

import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../../app/theme/theme_controller.dart';

/// Translucent glass-style Light / Dark Mode segmented toggle for the INABA Landing Screen.
///
/// Features:
/// - Visual format: rounded glass pill containing Sun icon and Moon icon
/// - Fixed physical placement on the upper-right of the landing screen
/// - Sun: sets ThemeMode.light
/// - Moon: sets ThemeMode.dark
/// - High-contrast visual active highlight indicating currently active mode
/// - Integrated directly with InabaThemeController / ThemeScope
class LandingThemeToggle extends StatelessWidget {
  const LandingThemeToggle({super.key});

  @override
  Widget build(BuildContext context) {
    final themeController = ThemeScope.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final loc = AppLocalizations.of(context);

    return Semantics(
      label: loc.get('theme_toggle'),
      child: ClipRRect(
        borderRadius: BorderRadius.circular(24),
        child: BackdropFilter(
          filter: ImageFilter.blur(sigmaX: 12, sigmaY: 12),
          child: Container(
            height: 38,
            padding: const EdgeInsets.all(3),
            decoration: BoxDecoration(
              color: isDark
                  ? Colors.black.withValues(alpha: 0.35)
                  : Colors.black.withValues(alpha: 0.28),
              borderRadius: BorderRadius.circular(24),
              border: Border.all(
                color: Colors.white.withValues(alpha: 0.28),
                width: 1.0,
              ),
              boxShadow: [
                BoxShadow(
                  color: Colors.black.withValues(alpha: 0.15),
                  blurRadius: 10,
                  offset: const Offset(0, 2),
                ),
              ],
            ),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                // Light Mode (Sun) Segment
                Semantics(
                  button: true,
                  label: loc.get('theme_light'),
                  selected: !isDark,
                  child: Material(
                    color: Colors.transparent,
                    child: InkWell(
                      onTap: () {
                        if (themeController.themeMode != ThemeMode.light) {
                          themeController.setThemeMode(ThemeMode.light);
                        }
                      },
                      borderRadius: BorderRadius.circular(20),
                      child: AnimatedContainer(
                        duration: const Duration(milliseconds: 220),
                        curve: Curves.easeInOut,
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                        decoration: BoxDecoration(
                          color: !isDark
                              ? AppTheme.accentGold.withValues(alpha: 0.85)
                              : Colors.transparent,
                          borderRadius: BorderRadius.circular(20),
                          boxShadow: !isDark
                              ? [
                                  BoxShadow(
                                    color: AppTheme.accentGold.withValues(alpha: 0.35),
                                    blurRadius: 6,
                                    offset: const Offset(0, 1),
                                  ),
                                ]
                              : null,
                        ),
                        child: Icon(
                          Icons.wb_sunny_rounded,
                          size: 16,
                          color: !isDark
                              ? AppTheme.primaryDark
                              : const Color(0xFFFAF5EB).withValues(alpha: 0.75),
                        ),
                      ),
                    ),
                  ),
                ),

                const SizedBox(width: 2),

                // Dark Mode (Moon) Segment
                Semantics(
                  button: true,
                  label: loc.get('theme_dark'),
                  selected: isDark,
                  child: Material(
                    color: Colors.transparent,
                    child: InkWell(
                      onTap: () {
                        if (themeController.themeMode != ThemeMode.dark) {
                          themeController.setThemeMode(ThemeMode.dark);
                        }
                      },
                      borderRadius: BorderRadius.circular(20),
                      child: AnimatedContainer(
                        duration: const Duration(milliseconds: 220),
                        curve: Curves.easeInOut,
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                        decoration: BoxDecoration(
                          color: isDark
                              ? AppTheme.accentGold.withValues(alpha: 0.85)
                              : Colors.transparent,
                          borderRadius: BorderRadius.circular(20),
                          boxShadow: isDark
                              ? [
                                  BoxShadow(
                                    color: AppTheme.accentGold.withValues(alpha: 0.35),
                                    blurRadius: 6,
                                    offset: const Offset(0, 1),
                                  ),
                                ]
                              : null,
                        ),
                        child: Icon(
                          Icons.nightlight_round,
                          size: 16,
                          color: isDark
                              ? AppTheme.primaryDark
                              : const Color(0xFFFAF5EB).withValues(alpha: 0.75),
                        ),
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
