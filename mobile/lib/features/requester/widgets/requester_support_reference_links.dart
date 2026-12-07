import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../public/screens/contact_screen.dart';
import '../../public/screens/faq_screen.dart';
import '../../public/screens/privacy_screen.dart';
import '../../public/screens/terms_screen.dart';
import '../../public/screens/verify_certificate_screen.dart';

/// Related Help & Reference Links Component (Section 9)
///
/// Features:
/// - Horizontal scrollable/responsive compact cards
/// - Sourced directly from verified existing screens:
///   1. تواصل معنا / طلب مساعدة (ContactScreen)
///   2. الأسئلة الشائعة العامة (FaqScreen)
///   3. التحقق من شهادة العمرة (VerifyCertificateScreen)
///   4. الشروط والأحكام (TermsScreen)
///   5. سياسة الخصوصية (PrivacyScreen)
/// - Themed icon in pastel rounded squircle, gold accents, and subtle borders
class RequesterSupportReferenceLinks extends StatelessWidget {
  const RequesterSupportReferenceLinks({super.key});

  void _navigate(BuildContext context, Widget screen) {
    Navigator.of(context).push(
      MaterialPageRoute(builder: (_) => screen),
    );
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;

    final links = [
      _LinkItem(
        title: loc.get('support_link_contact'),
        icon: Icons.chat_bubble_outline_rounded,
        iconColor: const Color(0xFF1976D2),
        bgColor: const Color(0xFFE3F2FD),
        onTap: () => _navigate(context, const ContactScreen()),
      ),
      _LinkItem(
        title: loc.get('support_link_public_faq'),
        icon: Icons.help_outline_rounded,
        iconColor: const Color(0xFFB45309),
        bgColor: const Color(0xFFFEF3C7),
        onTap: () => _navigate(context, const FaqScreen()),
      ),
      _LinkItem(
        title: loc.get('support_link_verify_cert'),
        icon: Icons.verified_outlined,
        iconColor: const Color(0xFF0E4D34),
        bgColor: const Color(0xFFE8F7F0),
        onTap: () => _navigate(context, const VerifyCertificateScreen()),
      ),
      _LinkItem(
        title: loc.get('support_link_terms'),
        icon: Icons.article_outlined,
        iconColor: const Color(0xFFD97706),
        bgColor: const Color(0xFFFFFBEB),
        onTap: () => _navigate(context, const TermsScreen()),
      ),
      _LinkItem(
        title: loc.get('support_link_privacy'),
        icon: Icons.privacy_tip_outlined,
        iconColor: const Color(0xFFB45309),
        bgColor: const Color(0xFFFEF3C7),
        onTap: () => _navigate(context, const PrivacyScreen()),
      ),
    ];

    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      physics: const BouncingScrollPhysics(),
      child: Row(
        children: links.map((link) {
          return Padding(
            padding: const EdgeInsetsDirectional.only(end: 10.0),
            child: Material(
              color: isDark ? AppTheme.darkBgCard : Colors.white,
              borderRadius: BorderRadius.circular(14),
              child: InkWell(
                onTap: link.onTap,
                borderRadius: BorderRadius.circular(14),
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(
                      color: isDark ? AppTheme.darkBorder : const Color(0xFFE2E9E5),
                      width: 1.0,
                    ),
                    boxShadow: [
                      BoxShadow(
                        color: Colors.black.withValues(alpha: isDark ? 0.2 : 0.03),
                        blurRadius: 6,
                        offset: const Offset(0, 2),
                      ),
                    ],
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Container(
                        padding: const EdgeInsets.all(6),
                        decoration: BoxDecoration(
                          color: isDark ? link.bgColor.withValues(alpha: 0.15) : link.bgColor,
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: Icon(link.icon, size: 16, color: link.iconColor),
                      ),
                      const SizedBox(width: 8),
                      Text(
                        link.title,
                        style: TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
                          color: isDark ? AppTheme.darkTextMain : AppTheme.primaryDark,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          );
        }).toList(),
      ),
    );
  }
}

class _LinkItem {
  final String title;
  final IconData icon;
  final Color iconColor;
  final Color bgColor;
  final VoidCallback onTap;

  const _LinkItem({
    required this.title,
    required this.icon,
    required this.iconColor,
    required this.bgColor,
    required this.onTap,
  });
}
