import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';

/// Premium Settings Hero Header matching the approved visual specification (Section 4)
///
/// Features:
/// - Reuses official asset: `assets/images/inaba_landing_background.webp`
/// - Deep sanctuary emerald gradient overlay ensuring high contrast for Arabic typography
/// - Kaaba / Masjid al-Haram clearly visible on the left in Arabic RTL
/// - Title: "الإعدادات" in elegant Radiant Gold (#D4AF37)
/// - Subtitle: "إدارة حسابك وتخصيص تجربتك في إنابة" in crisp readable white
/// - Elegant curved lower transition into the overlapping profile card
class RequesterSettingsHero extends StatelessWidget {
  const RequesterSettingsHero({super.key});

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final isRtl = Directionality.of(context) == TextDirection.rtl;

    return Container(
      width: double.infinity,
      decoration: BoxDecoration(
        borderRadius: const BorderRadius.vertical(bottom: Radius.circular(32)),
        boxShadow: [
          BoxShadow(
            color: AppTheme.primaryDark.withValues(alpha: isDark ? 0.40 : 0.25),
            blurRadius: 18,
            offset: const Offset(0, 8),
          ),
        ],
      ),
      child: ClipRRect(
        borderRadius: const BorderRadius.vertical(bottom: Radius.circular(32)),
        child: Stack(
          children: [
            // -------------------------------------------------------------
            // 1. Kaaba Background Image
            // -------------------------------------------------------------
            Positioned.fill(
              child: Image.asset(
                'assets/images/inaba_landing_background.webp',
                fit: BoxFit.cover,
                alignment: isRtl ? const Alignment(-0.65, -0.15) : const Alignment(0.65, -0.15),
              ),
            ),

            // -------------------------------------------------------------
            // 2. Deep Sanctuary Emerald Gradient Overlay
            // -------------------------------------------------------------
            Positioned.fill(
              child: DecoratedBox(
                decoration: BoxDecoration(
                  gradient: LinearGradient(
                    begin: isRtl ? Alignment.topRight : Alignment.topLeft,
                    end: isRtl ? Alignment.bottomLeft : Alignment.bottomRight,
                    colors: const [
                      Color(0xFA07291B), // 98% deep sanctuary green (#07291B)
                      Color(0xF00E4D34), // 94% emerald green (#0E4D34)
                      Color(0x7507291B), // Transparent tint allowing Kaaba to shine clearly on the left
                    ],
                    stops: const [0.0, 0.55, 1.0],
                  ),
                ),
              ),
            ),

            // -------------------------------------------------------------
            // 3. Subtle Radiant Gold Radial Ornamentation
            // -------------------------------------------------------------
            PositionedDirectional(
              top: -32,
              start: -32,
              child: Container(
                width: 140,
                height: 140,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  gradient: RadialGradient(
                    colors: [
                      AppTheme.accentGold.withValues(alpha: 0.26),
                      AppTheme.accentGold.withValues(alpha: 0.0),
                    ],
                  ),
                ),
              ),
            ),

            // -------------------------------------------------------------
            // 4. Hero Content (Title, Subtitle, Spacing for Overlapping Card)
            // -------------------------------------------------------------
            Padding(
              padding: const EdgeInsets.fromLTRB(20, 20, 20, 56),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisSize: MainAxisSize.min,
                children: [
                  // Title: "الإعدادات"
                  Text(
                    loc.get('settings_screen_title'),
                    style: const TextStyle(
                      fontSize: 26,
                      fontWeight: FontWeight.w800,
                      color: AppTheme.accentGold,
                      letterSpacing: -0.4,
                      shadows: [
                        Shadow(
                          color: Colors.black45,
                          offset: Offset(0, 2),
                          blurRadius: 4,
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 6),

                  // Subtitle: "إدارة حسابك وتخصيص تجربتك في إنابة"
                  Text(
                    loc.get('settings_hero_subtitle'),
                    style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w400,
                      color: Colors.white.withValues(alpha: 0.95),
                      height: 1.4,
                      shadows: const [
                        Shadow(
                          color: Colors.black38,
                          offset: Offset(0, 1),
                          blurRadius: 2,
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
