import 'package:flutter/material.dart';

/// INABA Core Theme & Design System
/// Aligned with the approved INABA Website Design Identity
class AppTheme {
  // Brand Palette
  static const Color primary = Color(0xFF0E4D34);
  static const Color primaryDark = Color(0xFF07291B);
  static const Color primaryLight = Color(0xFFE9F4EF);
  static const Color primarySubtle = Color(0xFFF2F8F5);

  static const Color accent = Color(0xFFC5A059);
  static const Color accentLight = Color(0xFFFAF5EB);
  static const Color accentGold = Color(0xFFD4AF37);

  // Surfaces & Backgrounds
  static const Color bgMain = Color(0xFFF8FAF8);
  static const Color bgSurface = Color(0xFFFFFFFF);
  static const Color bgMuted = Color(0xFFF0F4F2);
  static const Color bgSubtle = Color(0xFFF6F9F7);

  // Typography Colors
  static const Color textMain = Color(0xFF192520);
  static const Color textSecondary = Color(0xFF4A5B54);
  static const Color textMuted = Color(0xFF73847C);
  static const Color textLight = Color(0xFFFFFFFF);

  // Borders
  static const Color borderColor = Color(0xFFE2E9E5);
  static const Color borderLight = Color(0xFFEDF2F0);

  // Status Colors
  static const Color statusPending = Color(0xFFB45309);
  static const Color statusPendingBg = Color(0xFFFEF3C7);
  static const Color statusProgress = Color(0xFF1D4ED8);
  static const Color statusProgressBg = Color(0xFFDBEAFE);
  static const Color statusSuccess = Color(0xFF0E4D34);
  static const Color statusSuccessBg = Color(0xFFD1FAE5);

  static ThemeData get lightTheme {
    return ThemeData(
      useMaterial3: true,
      scaffoldBackgroundColor: bgMain,
      colorScheme: ColorScheme.fromSeed(
        seedColor: primary,
        primary: primary,
        secondary: accent,
        surface: bgSurface,
      ),
      appBarTheme: const AppBarTheme(
        backgroundColor: bgSurface,
        elevation: 0,
        scrolledUnderElevation: 1,
        centerTitle: false,
        iconTheme: IconThemeData(color: primary),
        titleTextStyle: TextStyle(
          color: primary,
          fontSize: 18,
          fontWeight: FontWeight.bold,
        ),
      ),
      cardTheme: CardThemeData(
        color: bgSurface,
        elevation: 0,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(14),
          side: const BorderSide(color: borderColor, width: 1),
        ),
      ),
      elevatedButtonTheme: ElevatedButtonThemeData(
        style: ElevatedButton.styleFrom(
          backgroundColor: primary,
          foregroundColor: textLight,
          elevation: 0,
          padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 12),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(10),
          ),
          textStyle: const TextStyle(
            fontSize: 15,
            fontWeight: FontWeight.bold,
          ),
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          foregroundColor: primary,
          side: const BorderSide(color: primary, width: 1.2),
          padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 12),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(10),
          ),
          textStyle: const TextStyle(
            fontSize: 14,
            fontWeight: FontWeight.bold,
          ),
        ),
      ),
    );
  }
}
