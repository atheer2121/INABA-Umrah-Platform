import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/router/app_router.dart';
import '../../../app/theme/app_theme.dart';
import '../screens/requester_beneficiaries_screen.dart';
import '../screens/requester_notifications_screen.dart';

/// Quick Access Cards for Requester Home Dashboard (Section 6)
///
/// Features:
/// - 4 horizontal cards in Arabic RTL order:
///   1. طلباتي (My Requests)
///   2. المستفيدون (Beneficiaries)
///   3. الدعم (Support)
///   4. الإشعارات (Notifications)
/// - Modern outlined icons, soft white/card surfaces, subtle shadows, light borders
/// - Small directional arrow / chevron indicator on each card
/// - Connected exclusively to real implemented destinations
class RequesterQuickActions extends StatelessWidget {
  final ValueChanged<int>? onSelectTab;
  final VoidCallback? onOpenNotifications;

  const RequesterQuickActions({
    super.key,
    this.onSelectTab,
    this.onOpenNotifications,
  });

  void _openBeneficiaries(BuildContext context) {
    if (onSelectTab != null) {
      onSelectTab!(2);
    } else {
      Navigator.of(context).push(
        MaterialPageRoute(
          builder: (_) => const RequesterBeneficiariesScreen(),
        ),
      );
    }
  }

  void _openSupport(BuildContext context) {
    if (onSelectTab != null) {
      onSelectTab!(3);
    } else {
      Navigator.of(context).pushNamed(AppRoutes.contact);
    }
  }

  void _showNotifications(BuildContext context, AppLocalizations loc, ColorScheme colorScheme) {
    if (onOpenNotifications != null) {
      onOpenNotifications!();
      return;
    }
    Navigator.of(context).push(
      MaterialPageRoute(
        builder: (_) => const RequesterNotificationsScreen(),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;
    final isDark = theme.brightness == Brightness.dark;
    final isRtl = Directionality.of(context) == TextDirection.rtl;

    final actions = [
      _QuickActionData(
        title: loc.get('req_qa_my_requests'),
        icon: Icons.assignment_outlined,
        onTap: () => onSelectTab?.call(1),
      ),
      _QuickActionData(
        title: loc.get('req_qa_beneficiaries'),
        icon: Icons.people_outline_rounded,
        onTap: () => _openBeneficiaries(context),
      ),
      _QuickActionData(
        title: loc.get('req_qa_support_short'),
        icon: Icons.headset_mic_outlined,
        onTap: () => _openSupport(context),
      ),
      _QuickActionData(
        title: loc.get('req_qa_notifications'),
        icon: Icons.notifications_none_rounded,
        onTap: () => _showNotifications(context, loc, colorScheme),
      ),
    ];

    final cardBg = isDark ? AppTheme.darkBgCard : Colors.white;
    final cardBorder = isDark ? AppTheme.darkBorder : AppTheme.borderColor;

    return Row(
      children: actions.map((act) {
        return Expanded(
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 4.0),
            child: Material(
              color: cardBg,
              elevation: 0,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(14),
                side: BorderSide(color: cardBorder, width: 1),
              ),
              child: InkWell(
                onTap: act.onTap,
                borderRadius: BorderRadius.circular(14),
                splashColor: AppTheme.accentGold.withValues(alpha: 0.12),
                highlightColor: colorScheme.primary.withValues(alpha: 0.04),
                child: Container(
                  padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 4),
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(14),
                    boxShadow: [
                      BoxShadow(
                        color: Colors.black.withValues(alpha: 0.02),
                        blurRadius: 6,
                        offset: const Offset(0, 2),
                      ),
                    ],
                  ),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      // Modern Outlined Icon inside soft emerald badge
                      Container(
                        padding: const EdgeInsets.all(8),
                        decoration: BoxDecoration(
                          color: colorScheme.primary.withValues(alpha: 0.08),
                          shape: BoxShape.circle,
                        ),
                        child: Icon(
                          act.icon,
                          size: 20,
                          color: isDark ? AppTheme.accentGold : colorScheme.primary,
                        ),
                      ),
                      const SizedBox(height: 7),

                      // Clear Arabic Label
                      Text(
                        act.title,
                        style: TextStyle(
                          fontSize: 11.5,
                          fontWeight: FontWeight.bold,
                          color: isDark ? AppTheme.darkTextMain : colorScheme.onSurface,
                          height: 1.2,
                        ),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        textAlign: TextAlign.center,
                      ),
                      const SizedBox(height: 3),

                      // Small directional arrow indicator
                      Icon(
                        isRtl ? Icons.chevron_left_rounded : Icons.chevron_right_rounded,
                        size: 15,
                        color: isDark
                            ? AppTheme.darkTextMuted.withValues(alpha: 0.6)
                            : colorScheme.onSurfaceVariant.withValues(alpha: 0.5),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),
        );
      }).toList(),
    );
  }
}

class _QuickActionData {
  final String title;
  final IconData icon;
  final VoidCallback onTap;

  const _QuickActionData({
    required this.title,
    required this.icon,
    required this.onTap,
  });
}
