import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../requester/widgets/requester_sub_page_header.dart';
import 'terms_screen.dart';
import 'privacy_screen.dart';

/// About INABA Screen (عن تطبيق إنابة)
///
/// Features:
/// - Official INABA logo & branding (INABA — إنابة)
/// - Sourced strictly from verified canonical platform data (website/about.php & backend/lang/*.php)
/// - Real application version & build info (v1.0.0 Build 1 from project metadata)
/// - Verified Academic Graduation Project disclosure notice
/// - Mission & Vision structured cards
/// - Four core verified services (Vetted Performers, Live Media Proof, Sharia Supervision, Escrow)
/// - Direct navigation links to Terms & Conditions and Privacy Policy
/// - Theme-aware (Deep Emerald, Ivory, Gold) & 4-language support (ar, en, ur, id)
/// - Approved RequesterSubPageHeader with profile avatar, dropdown, notifications, and back action
class AboutScreen extends StatelessWidget {
  const AboutScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final isRtl = Directionality.of(context) == TextDirection.rtl;

    final pageTitle = loc.get('settings_about_label').isNotEmpty
        ? loc.get('settings_about_label')
        : loc.get('about_title');

    return Scaffold(
      backgroundColor: isDark ? AppTheme.darkBgMain : AppTheme.bgMain,
      appBar: RequesterSubPageHeader(
        title: pageTitle,
      ),
      body: SingleChildScrollView(
        physics: const BouncingScrollPhysics(),
        padding: const EdgeInsets.symmetric(horizontal: 16.0, vertical: 16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // 1. BRAND & IDENTITY HERO CARD
            _buildHeroCard(context, loc, isDark),
            const SizedBox(height: 14),

            // 2. ACADEMIC GRADUATION PROJECT NOTICE
            _buildAcademicNoticeCard(loc, isDark),
            const SizedBox(height: 14),

            // 3. INTRODUCTION / ABOUT PLATFORM
            _buildIntroCard(loc, isDark),
            const SizedBox(height: 14),

            // 4. MISSION & VISION
            _buildMissionVisionSection(loc, isDark),
            const SizedBox(height: 14),

            // 5. FOUR APPROVED SERVICE PILLARS
            _buildServicesCard(loc, isDark),
            const SizedBox(height: 14),

            // 6. POLICIES & LEGAL LINKS (TERMS & PRIVACY)
            _buildLegalLinksCard(context, loc, isDark, isRtl),
            const SizedBox(height: 20),

            // 7. FOOTER / COPYRIGHT
            Center(
              child: Text(
                loc.get('about_copyright'),
                textAlign: TextAlign.center,
                style: TextStyle(
                  fontSize: 12,
                  color: (isDark ? AppTheme.darkTextMuted : AppTheme.textMuted).withValues(alpha: 0.8),
                  height: 1.5,
                ),
              ),
            ),
            const SizedBox(height: 20),
          ],
        ),
      ),
    );
  }

  // ---------------------------------------------------------------------------
  // 1. BRAND & IDENTITY HERO CARD
  // ---------------------------------------------------------------------------
  Widget _buildHeroCard(BuildContext context, AppLocalizations loc, bool isDark) {
    final cardBg = isDark ? AppTheme.darkBgCard : Colors.white;
    final borderColor = isDark ? AppTheme.darkBorder : AppTheme.borderColor;

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 22),
      decoration: BoxDecoration(
        color: cardBg,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: borderColor, width: 1.0),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.3 : 0.04),
            blurRadius: 10,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Column(
        children: [
          // App Logo with subtle gold ring
          Container(
            width: 76,
            height: 76,
            decoration: BoxDecoration(
              borderRadius: BorderRadius.circular(20),
              border: Border.all(
                color: AppTheme.accentGold.withValues(alpha: 0.6),
                width: 2.0,
              ),
              boxShadow: [
                BoxShadow(
                  color: AppTheme.primary.withValues(alpha: 0.15),
                  blurRadius: 12,
                  offset: const Offset(0, 4),
                ),
              ],
            ),
            child: ClipRRect(
              borderRadius: BorderRadius.circular(18),
              child: Image.asset(
                'assets/icons/inaba_app_icon.png',
                fit: BoxFit.cover,
                errorBuilder: (_, _, _) => Container(
                  color: AppTheme.primary,
                  child: const Center(
                    child: Icon(Icons.mosque_rounded, size: 38, color: AppTheme.accentGold),
                  ),
                ),
              ),
            ),
          ),
          const SizedBox(height: 14),

          // App Name
          Text(
            'INABA — إنابة',
            style: TextStyle(
              fontSize: 22,
              fontWeight: FontWeight.bold,
              letterSpacing: 0.3,
              color: isDark ? AppTheme.darkTextMain : AppTheme.primary,
            ),
          ),
          const SizedBox(height: 6),

          // Subtitle / Tagline
          Text(
            loc.get('about_subtitle'),
            textAlign: TextAlign.center,
            style: TextStyle(
              fontSize: 13,
              color: isDark ? AppTheme.darkTextMuted : AppTheme.textSecondary,
              height: 1.45,
            ),
          ),
          const SizedBox(height: 12),

          // Version Badge (from project metadata: 1.0.0+1)
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 5),
            decoration: BoxDecoration(
              color: isDark
                  ? AppTheme.accentGold.withValues(alpha: 0.15)
                  : const Color(0xFFFBF4E2),
              borderRadius: BorderRadius.circular(20),
              border: Border.all(
                color: AppTheme.accentGold.withValues(alpha: 0.5),
                width: 1.0,
              ),
            ),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                const Icon(
                  Icons.verified_rounded,
                  size: 15,
                  color: AppTheme.accentGold,
                ),
                const SizedBox(width: 6),
                Text(
                  loc.get('about_app_version'),
                  style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w600,
                    color: isDark ? AppTheme.accentGold : const Color(0xFF8A6200),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  // ---------------------------------------------------------------------------
  // 2. ACADEMIC GRADUATION PROJECT NOTICE
  // ---------------------------------------------------------------------------
  Widget _buildAcademicNoticeCard(AppLocalizations loc, bool isDark) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF1E281F) : const Color(0xFFF4F8F5),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: AppTheme.primary.withValues(alpha: isDark ? 0.4 : 0.2),
          width: 1.0,
        ),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 36,
            height: 36,
            decoration: BoxDecoration(
              color: AppTheme.primary.withValues(alpha: 0.12),
              borderRadius: BorderRadius.circular(10),
            ),
            child: const Center(
              child: Icon(
                Icons.school_outlined,
                size: 20,
                color: AppTheme.primary,
              ),
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  loc.academicNotice,
                  style: TextStyle(
                    fontSize: 12.5,
                    height: 1.5,
                    fontWeight: FontWeight.w500,
                    color: isDark ? AppTheme.darkTextMain : AppTheme.primary,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  // ---------------------------------------------------------------------------
  // 3. INTRODUCTION / ABOUT PLATFORM
  // ---------------------------------------------------------------------------
  Widget _buildIntroCard(AppLocalizations loc, bool isDark) {
    final cardBg = isDark ? AppTheme.darkBgCard : Colors.white;
    final borderColor = isDark ? AppTheme.darkBorder : AppTheme.borderColor;

    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: cardBg,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: borderColor, width: 1.0),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.3 : 0.04),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Eyebrow tag
          Row(
            children: [
              const Icon(Icons.star_rounded, size: 16, color: AppTheme.accentGold),
              const SizedBox(width: 6),
              Text(
                loc.get('about_hero_eyebrow'),
                style: const TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.bold,
                  color: AppTheme.accentGold,
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),

          // Main Headline
          Text(
            '${loc.get('about_hero_headline_1')} — ${loc.get('about_hero_headline_2')}',
            style: TextStyle(
              fontSize: 15.5,
              fontWeight: FontWeight.bold,
              height: 1.4,
              color: isDark ? AppTheme.darkTextMain : AppTheme.primary,
            ),
          ),
          const SizedBox(height: 10),

          // Description
          Text(
            loc.get('about_hero_desc'),
            style: TextStyle(
              fontSize: 13,
              color: isDark ? AppTheme.darkTextMuted : AppTheme.textMain,
              height: 1.6,
            ),
          ),
        ],
      ),
    );
  }

  // ---------------------------------------------------------------------------
  // 4. MISSION & VISION
  // ---------------------------------------------------------------------------
  Widget _buildMissionVisionSection(AppLocalizations loc, bool isDark) {
    final cardBg = isDark ? AppTheme.darkBgCard : Colors.white;
    final borderColor = isDark ? AppTheme.darkBorder : AppTheme.borderColor;

    return Column(
      children: [
        // Mission Card
        Container(
          width: double.infinity,
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: cardBg,
            borderRadius: BorderRadius.circular(16),
            border: Border.all(color: borderColor, width: 1.0),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withValues(alpha: isDark ? 0.25 : 0.03),
                blurRadius: 6,
                offset: const Offset(0, 2),
              ),
            ],
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Container(
                    width: 32,
                    height: 32,
                    decoration: BoxDecoration(
                      color: AppTheme.primary.withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: const Center(
                      child: Icon(Icons.flag_outlined, size: 18, color: AppTheme.primary),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Text(
                    loc.get('about_mission_title'),
                    style: TextStyle(
                      fontSize: 15,
                      fontWeight: FontWeight.bold,
                      color: isDark ? AppTheme.darkTextMain : AppTheme.primary,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 8),
              Text(
                loc.get('about_mission_card_desc'),
                style: TextStyle(
                  fontSize: 12.5,
                  height: 1.55,
                  color: isDark ? AppTheme.darkTextMuted : AppTheme.textSecondary,
                ),
              ),
            ],
          ),
        ),

        const SizedBox(height: 10),

        // Vision Card
        Container(
          width: double.infinity,
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: cardBg,
            borderRadius: BorderRadius.circular(16),
            border: Border.all(color: borderColor, width: 1.0),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withValues(alpha: isDark ? 0.25 : 0.03),
                blurRadius: 6,
                offset: const Offset(0, 2),
              ),
            ],
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Container(
                    width: 32,
                    height: 32,
                    decoration: BoxDecoration(
                      color: AppTheme.accentGold.withValues(alpha: 0.15),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: const Center(
                      child: Icon(Icons.visibility_outlined, size: 18, color: AppTheme.accentGold),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Text(
                    loc.get('about_vision_title'),
                    style: TextStyle(
                      fontSize: 15,
                      fontWeight: FontWeight.bold,
                      color: isDark ? AppTheme.darkTextMain : AppTheme.primary,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 8),
              Text(
                loc.get('about_vision_card_desc'),
                style: TextStyle(
                  fontSize: 12.5,
                  height: 1.55,
                  color: isDark ? AppTheme.darkTextMuted : AppTheme.textSecondary,
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }

  // ---------------------------------------------------------------------------
  // 5. FOUR APPROVED SERVICE PILLARS
  // ---------------------------------------------------------------------------
  Widget _buildServicesCard(AppLocalizations loc, bool isDark) {
    final cardBg = isDark ? AppTheme.darkBgCard : Colors.white;
    final borderColor = isDark ? AppTheme.darkBorder : AppTheme.borderColor;

    final pillars = [
      {
        'icon': Icons.verified_user_outlined,
        'color': AppTheme.primary,
        'title': loc.get('about_feat_workflow_title'),
        'desc': loc.get('about_feat_workflow_desc'),
      },
      {
        'icon': Icons.videocam_outlined,
        'color': const Color(0xFF1976D2),
        'title': loc.get('about_feat_tracking_title'),
        'desc': loc.get('about_feat_tracking_desc'),
      },
      {
        'icon': Icons.gavel_rounded,
        'color': const Color(0xFFB45309),
        'title': loc.get('about_feat_governance_title'),
        'desc': loc.get('about_feat_governance_desc'),
      },
      {
        'icon': Icons.account_balance_wallet_outlined,
        'color': AppTheme.accentGold,
        'title': loc.get('about_feat_privacy_title'),
        'desc': loc.get('about_feat_privacy_desc'),
      },
    ];

    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: cardBg,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: borderColor, width: 1.0),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.3 : 0.04),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            loc.get('about_section_services'),
            style: TextStyle(
              fontSize: 15.5,
              fontWeight: FontWeight.bold,
              color: isDark ? AppTheme.darkTextMain : AppTheme.primary,
            ),
          ),
          const SizedBox(height: 14),

          ...pillars.asMap().entries.map((entry) {
            final idx = entry.key;
            final item = entry.value;
            final isLast = idx == pillars.length - 1;

            return Column(
              children: [
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Container(
                      width: 36,
                      height: 36,
                      decoration: BoxDecoration(
                        color: (item['color'] as Color).withValues(alpha: 0.12),
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: Center(
                        child: Icon(
                          item['icon'] as IconData,
                          size: 20,
                          color: item['color'] as Color,
                        ),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            item['title'] as String,
                            style: TextStyle(
                              fontSize: 13.5,
                              fontWeight: FontWeight.bold,
                              color: isDark ? AppTheme.darkTextMain : AppTheme.textMain,
                            ),
                          ),
                          const SizedBox(height: 4),
                          Text(
                            item['desc'] as String,
                            style: TextStyle(
                              fontSize: 12,
                              height: 1.45,
                              color: isDark ? AppTheme.darkTextMuted : AppTheme.textSecondary,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                if (!isLast)
                  Padding(
                    padding: const EdgeInsets.symmetric(vertical: 12),
                    child: Divider(
                      height: 1,
                      thickness: 0.8,
                      color: (isDark ? AppTheme.darkBorder : AppTheme.borderColor).withValues(alpha: 0.7),
                    ),
                  ),
              ],
            );
          }),
        ],
      ),
    );
  }

  // ---------------------------------------------------------------------------
  // 6. POLICIES & LEGAL LINKS (TERMS & PRIVACY)
  // ---------------------------------------------------------------------------
  Widget _buildLegalLinksCard(BuildContext context, AppLocalizations loc, bool isDark, bool isRtl) {
    final cardBg = isDark ? AppTheme.darkBgCard : Colors.white;
    final borderColor = isDark ? AppTheme.darkBorder : AppTheme.borderColor;

    return Container(
      decoration: BoxDecoration(
        color: cardBg,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: borderColor, width: 1.0),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.3 : 0.04),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 8),
            child: Text(
              loc.get('about_legal_section'),
              style: TextStyle(
                fontSize: 15,
                fontWeight: FontWeight.bold,
                color: isDark ? AppTheme.darkTextMain : AppTheme.primary,
              ),
            ),
          ),

          // Terms & Conditions row
          Material(
            color: Colors.transparent,
            child: InkWell(
              onTap: () {
                Navigator.of(context).push(
                  MaterialPageRoute(builder: (_) => const TermsScreen()),
                );
              },
              child: Padding(
                padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                child: Row(
                  children: [
                    Container(
                      width: 36,
                      height: 36,
                      decoration: BoxDecoration(
                        color: const Color(0xFFD97706).withValues(alpha: 0.12),
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: const Center(
                        child: Icon(
                          Icons.article_outlined,
                          size: 20,
                          color: Color(0xFFD97706),
                        ),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            loc.get('settings_terms_label').isNotEmpty
                                ? loc.get('settings_terms_label')
                                : loc.get('support_link_terms'),
                            style: TextStyle(
                              fontSize: 13.5,
                              fontWeight: FontWeight.w600,
                              color: isDark ? AppTheme.darkTextMain : AppTheme.textMain,
                            ),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            loc.get('settings_terms_sub'),
                            style: TextStyle(
                              fontSize: 11.5,
                              color: isDark ? AppTheme.darkTextMuted : AppTheme.textSecondary,
                            ),
                          ),
                        ],
                      ),
                    ),
                    Icon(
                      isRtl ? Icons.chevron_left_rounded : Icons.chevron_right_rounded,
                      size: 20,
                      color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted,
                    ),
                  ],
                ),
              ),
            ),
          ),

          Divider(
            height: 1,
            thickness: 0.8,
            color: (isDark ? AppTheme.darkBorder : AppTheme.borderColor).withValues(alpha: 0.7),
          ),

          // Privacy Policy row
          Material(
            color: Colors.transparent,
            child: InkWell(
              borderRadius: const BorderRadius.only(
                bottomLeft: Radius.circular(18),
                bottomRight: Radius.circular(18),
              ),
              onTap: () {
                Navigator.of(context).push(
                  MaterialPageRoute(builder: (_) => const PrivacyScreen()),
                );
              },
              child: Padding(
                padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                child: Row(
                  children: [
                    Container(
                      width: 36,
                      height: 36,
                      decoration: BoxDecoration(
                        color: const Color(0xFFB45309).withValues(alpha: 0.12),
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: const Center(
                        child: Icon(
                          Icons.privacy_tip_outlined,
                          size: 20,
                          color: Color(0xFFB45309),
                        ),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            loc.get('settings_privacy_label').isNotEmpty
                                ? loc.get('settings_privacy_label')
                                : loc.get('support_link_privacy'),
                            style: TextStyle(
                              fontSize: 13.5,
                              fontWeight: FontWeight.w600,
                              color: isDark ? AppTheme.darkTextMain : AppTheme.textMain,
                            ),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            loc.get('settings_privacy_sub'),
                            style: TextStyle(
                              fontSize: 11.5,
                              color: isDark ? AppTheme.darkTextMuted : AppTheme.textSecondary,
                            ),
                          ),
                        ],
                      ),
                    ),
                    Icon(
                      isRtl ? Icons.chevron_left_rounded : Icons.chevron_right_rounded,
                      size: 20,
                      color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted,
                    ),
                  ],
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
