import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';

/// Premium Support Hero Header with Kaaba background, emerald gradient, and search bar (Section 4 & 5)
///
/// Features:
/// - Reuses official asset: `assets/images/inaba_landing_background.webp`
/// - Deep emerald gradient overlay ensuring high contrast for Arabic typography
/// - Top header with gold "الدعم" title and circular headset action button
/// - Title: "مركز المساعدة والأسئلة الشائعة"
/// - Subtitle: "دليلك الشامل لجميع خدمات إنابة والعمرة بالإنابة والضوابط الشرعية."
/// - Rounded search input field nestled at the base of the hero
class RequesterSupportHero extends StatelessWidget {
  final TextEditingController searchController;
  final ValueChanged<String> onSearchChanged;
  final VoidCallback onClearSearch;
  final VoidCallback onContactTap;

  const RequesterSupportHero({
    super.key,
    required this.searchController,
    required this.onSearchChanged,
    required this.onClearSearch,
    required this.onContactTap,
  });

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final isRtl = Directionality.of(context) == TextDirection.rtl;

    return Stack(
      clipBehavior: Clip.none,
      children: [
        // -----------------------------------------------------------------
        // 1. Hero Landscape Container with Curved Lower Boundary
        // -----------------------------------------------------------------
        Container(
          width: double.infinity,
          decoration: BoxDecoration(
            borderRadius: const BorderRadius.vertical(bottom: Radius.circular(32)),
            boxShadow: [
              BoxShadow(
                color: AppTheme.primaryDark.withValues(alpha: isDark ? 0.35 : 0.22),
                blurRadius: 18,
                offset: const Offset(0, 8),
              ),
            ],
          ),
          child: ClipRRect(
            borderRadius: const BorderRadius.vertical(bottom: Radius.circular(32)),
            child: Stack(
              children: [
                // Kaaba Background Image
                Positioned.fill(
                  child: Image.asset(
                    'assets/images/inaba_landing_background.webp',
                    fit: BoxFit.cover,
                    alignment: isRtl ? const Alignment(-0.65, -0.1) : const Alignment(0.65, -0.1),
                  ),
                ),

                // Deep Sanctuary Emerald Gradient Overlay
                Positioned.fill(
                  child: DecoratedBox(
                    decoration: BoxDecoration(
                      gradient: LinearGradient(
                        begin: isRtl ? Alignment.topRight : Alignment.topLeft,
                        end: isRtl ? Alignment.bottomLeft : Alignment.bottomRight,
                        colors: const [
                          Color(0xFA07291B), // 98% deep sanctuary emerald
                          Color(0xF00E4D34), // 94% emerald mid-tone
                          Color(0x7007291B), // Light tint so Kaaba remains visible
                        ],
                        stops: const [0.0, 0.58, 1.0],
                      ),
                    ),
                  ),
                ),

                // Subtle Islamic Golden Radial Accent
                PositionedDirectional(
                  top: -30,
                  start: -30,
                  child: Container(
                    width: 130,
                    height: 130,
                    decoration: BoxDecoration(
                      shape: BoxShape.circle,
                      gradient: RadialGradient(
                        colors: [
                          AppTheme.accentGold.withValues(alpha: 0.28),
                          AppTheme.accentGold.withValues(alpha: 0.0),
                        ],
                      ),
                    ),
                  ),
                ),

                // Content Padding (Leaves room at bottom for search field overlap)
                Padding(
                  padding: const EdgeInsets.fromLTRB(20, 16, 20, 42),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      // Top Row: Title & Circular Headset Action
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        crossAxisAlignment: CrossAxisAlignment.center,
                        children: [
                          // Start side: Back button (if canPop) & Heading
                          Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              if (Navigator.of(context).canPop()) ...[
                                Tooltip(
                                  message: loc.get('nav_back'),
                                  child: Material(
                                    color: Colors.white.withValues(alpha: 0.14),
                                    shape: CircleBorder(
                                      side: BorderSide(
                                        color: Colors.white.withValues(alpha: 0.35),
                                        width: 1.4,
                                      ),
                                    ),
                                    child: InkWell(
                                      onTap: () => Navigator.of(context).maybePop(),
                                      customBorder: const CircleBorder(),
                                      splashColor: AppTheme.accentGold.withValues(alpha: 0.2),
                                      child: SizedBox(
                                        width: 44,
                                        height: 44,
                                        child: Center(
                                          child: Icon(
                                            isRtl ? Icons.arrow_forward_rounded : Icons.arrow_back_rounded,
                                            size: 20,
                                            color: Colors.white,
                                          ),
                                        ),
                                      ),
                                    ),
                                  ),
                                ),
                                const SizedBox(width: 12),
                              ],
                              // Main Heading: الدعم
                              Text(
                                loc.get('support_header_title'),
                                style: const TextStyle(
                                  fontSize: 26,
                                  fontWeight: FontWeight.bold,
                                  color: AppTheme.accentGold,
                                  letterSpacing: -0.3,
                                  height: 1.1,
                                  shadows: [
                                    Shadow(
                                      color: Colors.black54,
                                      offset: Offset(0, 1.5),
                                      blurRadius: 3,
                                    ),
                                  ],
                                ),
                              ),
                            ],
                          ),

                          // Headset / Contact Circular Button
                          Tooltip(
                            message: loc.get('support_link_contact'),
                            child: Material(
                              color: Colors.white.withValues(alpha: 0.14),
                              shape: CircleBorder(
                                side: BorderSide(
                                  color: Colors.white.withValues(alpha: 0.35),
                                  width: 1.4,
                                ),
                              ),
                              child: InkWell(
                                onTap: onContactTap,
                                customBorder: const CircleBorder(),
                                splashColor: AppTheme.accentGold.withValues(alpha: 0.2),
                                child: const SizedBox(
                                  width: 44,
                                  height: 44,
                                  child: Center(
                                    child: Icon(
                                      Icons.headset_mic_outlined,
                                      size: 22,
                                      color: Colors.white,
                                    ),
                                  ),
                                ),
                              ),
                            ),
                          ),
                        ],
                      ),

                      const SizedBox(height: 10),

                      // Title: مركز المساعدة والأسئلة الشائعة
                      Text(
                        loc.get('support_hero_title'),
                        style: const TextStyle(
                          fontSize: 18,
                          fontWeight: FontWeight.bold,
                          color: Colors.white,
                          letterSpacing: -0.2,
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

                      const SizedBox(height: 6),

                      // Subtitle: دليلك الشامل لجميع خدمات إنابة...
                      Text(
                        loc.get('support_hero_desc'),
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
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),

        // -----------------------------------------------------------------
        // 2. Rounded Main Search Bar (Overlapping Hero bottom edge)
        // -----------------------------------------------------------------
        Positioned(
          left: 18,
          right: 18,
          bottom: -24,
          child: Container(
            height: 50,
            decoration: BoxDecoration(
              color: isDark ? AppTheme.darkBgCard : Colors.white,
              borderRadius: BorderRadius.circular(26),
              border: Border.all(
                color: isDark ? AppTheme.darkBorder : const Color(0xFFE2E9E5),
                width: 1.2,
              ),
              boxShadow: [
                BoxShadow(
                  color: Colors.black.withValues(alpha: isDark ? 0.35 : 0.08),
                  blurRadius: 16,
                  offset: const Offset(0, 6),
                ),
              ],
            ),
            child: TextField(
              controller: searchController,
              textInputAction: TextInputAction.search,
              onChanged: onSearchChanged,
              style: TextStyle(
                fontSize: 13.5,
                color: isDark ? AppTheme.darkTextMain : AppTheme.textMain,
              ),
              decoration: InputDecoration(
                hintText: loc.get('support_search_placeholder'),
                hintStyle: TextStyle(
                  fontSize: 12,
                  color: isDark ? AppTheme.darkTextMuted : const Color(0xFF8B9B93),
                ),
                prefixIcon: Icon(
                  Icons.search_rounded,
                  size: 21,
                  color: isDark ? AppTheme.darkTextMuted : const Color(0xFF5A6B63),
                ),
                suffixIcon: searchController.text.isNotEmpty
                    ? IconButton(
                        icon: const Icon(Icons.clear_rounded, size: 18),
                        color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted,
                        onPressed: onClearSearch,
                      )
                    : null,
                border: InputBorder.none,
                contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
              ),
            ),
          ),
        ),
      ],
    );
  }
}
