import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../../core/models/user_model.dart';

/// Premium Welcome Hero Card for Requester Home Dashboard (Section 4)
///
/// Features:
/// - Wide landscape card with large rounded corners (22px)
/// - Authentic Kaaba / Masjid al-Haram background photo (`inaba_landing_background.webp`)
/// - Deep emerald gradient overlay ensuring readable text on the right and prominent Kaaba on the left (in Arabic RTL)
/// - Refined gold border and subtle ornamental accents
/// - Approved Arabic heading and reassuring supporting text
class RequesterHeroCard extends StatelessWidget {
  final UserModel? user;

  const RequesterHeroCard({
    super.key,
    this.user,
  });

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final isRtl = Directionality.of(context) == TextDirection.rtl;

    return Container(
      width: double.infinity,
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(22),
        border: Border.all(
          color: AppTheme.accentGold.withValues(alpha: 0.4),
          width: 1.2,
        ),
        boxShadow: [
          BoxShadow(
            color: AppTheme.primaryDark.withValues(alpha: 0.18),
            blurRadius: 16,
            offset: const Offset(0, 6),
          ),
        ],
      ),
      child: ClipRRect(
        borderRadius: BorderRadius.circular(21),
        child: Stack(
          children: [
            // -------------------------------------------------------------
            // 1. Kaaba / Masjid al-Haram Background Image
            // -------------------------------------------------------------
            Positioned.fill(
              child: Image.asset(
                'assets/images/inaba_landing_background.webp',
                fit: BoxFit.cover,
                // In RTL, the Kaaba is aligned towards the left so it stays prominently visible
                alignment: isRtl ? const Alignment(-0.65, -0.06) : const Alignment(0.65, -0.06),
              ),
            ),

            // -------------------------------------------------------------
            // 2. Emerald Gradient Overlay (Preserves Kaaba on one side)
            // -------------------------------------------------------------
            Positioned.fill(
              child: DecoratedBox(
                decoration: BoxDecoration(
                  gradient: LinearGradient(
                    begin: isRtl ? Alignment.centerRight : Alignment.centerLeft,
                    end: isRtl ? Alignment.centerLeft : Alignment.centerRight,
                    colors: const [
                      Color(0xF507291B), // 96% dark emerald on text side
                      Color(0xE00E4D34), // 88% emerald mid-way
                      Color(0x3007291B), // 19% light tint on Kaaba side so it remains clearly visible
                    ],
                    stops: const [0.0, 0.58, 1.0],
                  ),
                ),
              ),
            ),

            // -------------------------------------------------------------
            // 3. Subtle Islamic Decorative Pattern Overlay
            // -------------------------------------------------------------
            PositionedDirectional(
              top: -24,
              start: -24,
              child: Container(
                width: 90,
                height: 90,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  gradient: RadialGradient(
                    colors: [
                      AppTheme.accentGold.withValues(alpha: 0.22),
                      AppTheme.accentGold.withValues(alpha: 0.0),
                    ],
                  ),
                ),
              ),
            ),

            // -------------------------------------------------------------
            // 4. Hero Content (Heading & Supporting Copy)
            // -------------------------------------------------------------
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 20.0, vertical: 22.0),
              child: Row(
                children: [
                  // Text Section takes ~62% width on the text side
                  Expanded(
                    flex: 62,
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        // Subtle Tag
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3),
                          decoration: BoxDecoration(
                            color: AppTheme.accentGold.withValues(alpha: 0.18),
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(
                              color: AppTheme.accentGold.withValues(alpha: 0.55),
                              width: 0.8,
                            ),
                          ),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Icon(
                                Icons.auto_awesome,
                                size: 12,
                                color: AppTheme.accentGold,
                              ),
                              const SizedBox(width: 5),
                              Text(
                                loc.appName,
                                style: const TextStyle(
                                  fontSize: 10.5,
                                  fontWeight: FontWeight.bold,
                                  color: AppTheme.accentGold,
                                  letterSpacing: 0.2,
                                ),
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(height: 10),

                        // Main Heading: مرحبًا بك في إنابة
                        Text(
                          loc.get('req_welcome_hero_title'),
                          style: const TextStyle(
                            fontSize: 18.5,
                            fontWeight: FontWeight.bold,
                            color: Colors.white,
                            letterSpacing: -0.3,
                            height: 1.3,
                            shadows: [
                              Shadow(
                                color: Colors.black45,
                                offset: Offset(0, 1.5),
                                blurRadius: 4,
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(height: 8),

                        // Supporting text
                        Text(
                          loc.get('req_welcome_hero_desc'),
                          style: TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w400,
                            color: Colors.white.withValues(alpha: 0.92),
                            height: 1.45,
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

                  // Open space on the end side so the Kaaba shines through
                  const Expanded(
                    flex: 38,
                    child: SizedBox.shrink(),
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
