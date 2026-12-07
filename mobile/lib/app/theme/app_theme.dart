import 'package:flutter/material.dart';

/// INABA Core Theme & Design System
/// Enterprise-grade visual identity aligned with INABA Brand Guidelines:
/// Deep Emerald Green, Desert Gold, Refined Off-White, and Dark Mode.
class AppTheme {
  AppTheme._();

  // =========================================================================
  // BRAND COLOR PALETTE
  // =========================================================================
  static const Color primary = Color(0xFF0E4D34);         // Deep Emerald Green
  static const Color primaryDark = Color(0xFF07291B);     // Midnight Forest
  static const Color primaryLight = Color(0xFFE9F4EF);    // Soft Emerald Mist
  static const Color primarySubtle = Color(0xFFF2F8F5);   // Emerald Tint

  static const Color accent = Color(0xFFC5A059);          // Desert Gold
  static const Color accentLight = Color(0xFFFAF5EB);     // Warm Cream
  static const Color accentGold = Color(0xFFD4AF37);      // Radiant Gold

  // Light Mode Surfaces & Text
  static const Color bgMain = Color(0xFFF8FAF8);
  static const Color bgSurface = Color(0xFFFFFFFF);
  static const Color bgMuted = Color(0xFFF0F4F2);
  static const Color bgSubtle = Color(0xFFF6F9F7);

  static const Color textMain = Color(0xFF192520);
  static const Color textSecondary = Color(0xFF4A5B54);
  static const Color textMuted = Color(0xFF73847C);
  static const Color textLight = Color(0xFFFFFFFF);

  static const Color borderColor = Color(0xFFE2E9E5);
  static const Color borderLight = Color(0xFFEDF2F0);

  // Dark Mode Surfaces & Text
  static const Color darkBgMain = Color(0xFF0C1411);       // Deep Obsidian Forest
  static const Color darkBgSurface = Color(0xFF13201B);    // Elevated Emerald Surface
  static const Color darkBgCard = Color(0xFF182822);       // Card Container
  static const Color darkBgSubtle = Color(0xFF1E332B);     // Interactive Surface

  static const Color darkTextMain = Color(0xFFF0F5F2);
  static const Color darkTextSecondary = Color(0xFFB4C8BF);
  static const Color darkTextMuted = Color(0xFF7A9488);

  static const Color darkBorder = Color(0xFF263C33);
  static const Color darkBorderLight = Color(0xFF1F322A);

  // Status Colors (Light Mode)
  static const Color statusPending = Color(0xFFB45309);
  static const Color statusPendingBg = Color(0xFFFEF3C7);
  static const Color statusProgress = Color(0xFF1D4ED8);
  static const Color statusProgressBg = Color(0xFFDBEAFE);
  static const Color statusSuccess = Color(0xFF0E4D34);
  static const Color statusSuccessBg = Color(0xFFD1FAE5);
  static const Color statusDanger = Color(0xFFB91C1C);
  static const Color statusDangerBg = Color(0xFFFEE2E2);

  // Status Colors (Dark Mode)
  static const Color darkStatusPending = Color(0xFFFBBF24);
  static const Color darkStatusPendingBg = Color(0xFF2D1B05);
  static const Color darkStatusProgress = Color(0xFF60A5FA);
  static const Color darkStatusProgressBg = Color(0xFF0D2347);
  static const Color darkStatusSuccess = Color(0xFF34D399);
  static const Color darkStatusSuccessBg = Color(0xFF092A1D);
  static const Color darkStatusDanger = Color(0xFFF87171);
  static const Color darkStatusDangerBg = Color(0xFF330E0E);

  // =========================================================================
  // LIGHT THEME CONFIGURATION
  // =========================================================================
  static ThemeData get lightTheme {
    return ThemeData(
      useMaterial3: true,
      brightness: Brightness.light,
      scaffoldBackgroundColor: bgMain,
      colorScheme: ColorScheme.fromSeed(
        seedColor: primary,
        brightness: Brightness.light,
        primary: primary,
        secondary: accent,
        surface: bgSurface,
        onSurface: textMain,
        error: statusDanger,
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
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: bgSurface,
        contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(10),
          borderSide: const BorderSide(color: borderColor),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(10),
          borderSide: const BorderSide(color: borderColor),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(10),
          borderSide: const BorderSide(color: primary, width: 1.5),
        ),
        errorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(10),
          borderSide: const BorderSide(color: statusDanger),
        ),
      ),
      elevatedButtonTheme: ElevatedButtonThemeData(
        style: ElevatedButton.styleFrom(
          backgroundColor: primary,
          foregroundColor: textLight,
          elevation: 0,
          padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 13),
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
      bottomNavigationBarTheme: const BottomNavigationBarThemeData(
        backgroundColor: bgSurface,
        selectedItemColor: primary,
        unselectedItemColor: textMuted,
        elevation: 8,
        type: BottomNavigationBarType.fixed,
      ),
      dividerTheme: const DividerThemeData(
        color: borderColor,
        thickness: 1,
      ),
    );
  }

  // =========================================================================
  // DARK THEME CONFIGURATION
  // =========================================================================
  static ThemeData get darkTheme {
    return ThemeData(
      useMaterial3: true,
      brightness: Brightness.dark,
      scaffoldBackgroundColor: darkBgMain,
      colorScheme: ColorScheme.fromSeed(
        seedColor: primary,
        brightness: Brightness.dark,
        primary: const Color(0xFF166B49),
        secondary: accentGold,
        surface: darkBgSurface,
        onSurface: darkTextMain,
        error: darkStatusDanger,
      ),
      appBarTheme: const AppBarTheme(
        backgroundColor: darkBgSurface,
        elevation: 0,
        scrolledUnderElevation: 1,
        centerTitle: false,
        iconTheme: IconThemeData(color: accentGold),
        titleTextStyle: TextStyle(
          color: darkTextMain,
          fontSize: 18,
          fontWeight: FontWeight.bold,
        ),
      ),
      cardTheme: CardThemeData(
        color: darkBgCard,
        elevation: 0,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(14),
          side: const BorderSide(color: darkBorder, width: 1),
        ),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: darkBgCard,
        contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(10),
          borderSide: const BorderSide(color: darkBorder),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(10),
          borderSide: const BorderSide(color: darkBorder),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(10),
          borderSide: const BorderSide(color: accentGold, width: 1.5),
        ),
        errorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(10),
          borderSide: const BorderSide(color: darkStatusDanger),
        ),
      ),
      elevatedButtonTheme: ElevatedButtonThemeData(
        style: ElevatedButton.styleFrom(
          backgroundColor: const Color(0xFF166B49),
          foregroundColor: darkTextMain,
          elevation: 0,
          padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 13),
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
          foregroundColor: accentGold,
          side: const BorderSide(color: accentGold, width: 1.2),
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
      bottomNavigationBarTheme: const BottomNavigationBarThemeData(
        backgroundColor: darkBgSurface,
        selectedItemColor: accentGold,
        unselectedItemColor: darkTextMuted,
        elevation: 8,
        type: BottomNavigationBarType.fixed,
      ),
      dividerTheme: const DividerThemeData(
        color: darkBorder,
        thickness: 1,
      ),
    );
  }
}
