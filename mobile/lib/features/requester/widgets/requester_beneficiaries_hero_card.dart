import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';

/// Premium Landscape Hero Card for "Beneficiaries" Screen (Section 4)
///
/// Features:
/// - Wide landscape card with 22px rounded corners
/// - Kaaba / Masjid al-Haram background photo (`inaba_landing_background.webp`)
/// - Deep emerald gradient overlay ensuring high contrast for Arabic text on the right
///   and clear visibility of the Kaaba on the left (RTL)
/// - Radiant gold pill accent at bottom right
/// - Heading: "المستفيدون"
/// - Subtitle: "أضف المستفيدين وتابع بياناتهم بكل سهولة واطمئنان."
class RequesterBeneficiariesHeroCard extends StatelessWidget {
  const RequesterBeneficiariesHeroCard({super.key});

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final isRtl = Directionality.of(context) == TextDirection.rtl;

    return Container(
      width: double.infinity,
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(22),
        border: Border.all(
          color: AppTheme.accentGold.withValues(alpha: 0.35),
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
                      Color(0x2807291B), // 16% light tint on Kaaba side so it remains clearly visible
                    ],
                    stops: const [0.0, 0.55, 1.0],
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
            // 4. Hero Content (Heading, Supporting Copy, Radiant Gold Pill)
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
                        // Main Heading: المستفيدون
                        Text(
                          loc.get('beneficiaries_hero_title'),
                          style: const TextStyle(
                            fontSize: 22,
                            fontWeight: FontWeight.bold,
                            color: Colors.white,
                            letterSpacing: -0.3,
                            height: 1.25,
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
                          loc.get('beneficiaries_hero_desc'),
                          style: TextStyle(
                            fontSize: 12.5,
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
                        const SizedBox(height: 12),

                        // Radiant Gold Accent Line
                        Container(
                          width: 32,
                          height: 3.5,
                          decoration: BoxDecoration(
                            color: AppTheme.accentGold,
                            borderRadius: BorderRadius.circular(2),
                            boxShadow: [
                              BoxShadow(
                                color: AppTheme.accentGold.withValues(alpha: 0.5),
                                blurRadius: 6,
                                offset: const Offset(0, 1),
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
