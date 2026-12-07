import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../controllers/requester_notification_controller.dart';
import '../screens/requester_notifications_screen.dart';
import 'requester_profile_dropdown.dart';

/// Unified Modern Top Header for Requester Reference & Support Sub-Screens
///
/// Features:
/// - Reuses approved Requester header architecture, styling, and authentication state
/// - Right side (Arabic RTL) / Left side (LTR): Back navigation arrow + Screen title
/// - Left side (Arabic RTL) / Right side (LTR): Real unread notification bell + Profile avatar
/// - Profile avatar reactively updates and opens the approved [RequesterProfileDropdown]
/// - Notification bell shows real unread badge count and opens [RequesterNotificationsScreen]
/// - Theme-aware (light/dark) and fully mirrored across RTL/LTR locales
class RequesterSubPageHeader extends StatelessWidget implements PreferredSizeWidget {
  final String title;
  final VoidCallback? onBack;

  const RequesterSubPageHeader({
    super.key,
    required this.title,
    this.onBack,
  });

  @override
  Size get preferredSize => const Size.fromHeight(64.0);

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final isRtl = Directionality.of(context) == TextDirection.rtl;

    final headerBg = isDark ? AppTheme.darkBgMain : AppTheme.bgMain;
    final buttonBg = isDark ? AppTheme.darkBgCard : Colors.white;
    final buttonBorder = isDark ? AppTheme.darkBorder : AppTheme.borderColor;

    return Container(
      color: headerBg,
      child: SafeArea(
        bottom: false,
        child: Container(
          height: 64.0,
          padding: const EdgeInsets.symmetric(horizontal: 14.0, vertical: 8.0),
          decoration: BoxDecoration(
            color: headerBg,
            border: Border(
              bottom: BorderSide(
                color: isDark
                    ? AppTheme.darkBorder.withValues(alpha: 0.6)
                    : AppTheme.borderColor.withValues(alpha: 0.8),
                width: 1.0,
              ),
            ),
          ),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.center,
            children: [
              // -------------------------------------------------------------
              // START SIDE (Physical Right in RTL, Physical Left in LTR):
              // Back Navigation Arrow & Current Page Title
              // -------------------------------------------------------------
              Tooltip(
                message: loc.get('btn_back'),
                child: Material(
                  color: buttonBg,
                  shape: CircleBorder(
                    side: BorderSide(color: buttonBorder, width: 1.2),
                  ),
                  clipBehavior: Clip.antiAlias,
                  child: InkWell(
                    onTap: onBack ?? () => Navigator.of(context).maybePop(),
                    customBorder: const CircleBorder(),
                    splashColor: AppTheme.accent.withValues(alpha: 0.15),
                    highlightColor: AppTheme.primary.withValues(alpha: 0.05),
                    child: SizedBox(
                      width: 42,
                      height: 42,
                      child: Center(
                        child: Icon(
                          isRtl ? Icons.arrow_forward_rounded : Icons.arrow_back_rounded,
                          size: 20,
                          color: isDark ? AppTheme.darkTextMain : AppTheme.primary,
                        ),
                      ),
                    ),
                  ),
                ),
              ),

              const SizedBox(width: 12),

              Expanded(
                child: Text(
                  title,
                  style: TextStyle(
                    fontSize: 17.0,
                    fontWeight: FontWeight.bold,
                    color: isDark ? AppTheme.darkTextMain : AppTheme.primary,
                    letterSpacing: -0.3,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ),

              const SizedBox(width: 10),

              // -------------------------------------------------------------
              // END SIDE (Physical Left in RTL, Physical Right in LTR):
              // Notification Bell (Live Badge) & Profile Avatar Button
              // -------------------------------------------------------------
              const RequesterHeaderNotificationButton(),

              const SizedBox(width: 8),

              const RequesterProfileAvatarButton(),
            ],
          ),
        ),
      ),
    );
  }
}

/// Circular Requester Header Notification Button (42x42)
/// Reactively displays the unread badge and opens [RequesterNotificationsScreen].
class RequesterHeaderNotificationButton extends StatelessWidget {
  const RequesterHeaderNotificationButton({super.key});

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final buttonBg = isDark ? AppTheme.darkBgCard : Colors.white;
    final buttonBorder = isDark ? AppTheme.darkBorder : AppTheme.borderColor;

    return ListenableBuilder(
      listenable: RequesterNotificationController(),
      builder: (context, _) {
        final notifCtrl = RequesterNotificationController();
        final unreadCount = notifCtrl.unreadCount;
        final hasUnread = notifCtrl.hasUnread;

        return Tooltip(
          message: loc.get('notifications_title'),
          child: Material(
            color: buttonBg,
            shape: CircleBorder(
              side: BorderSide(color: buttonBorder, width: 1.2),
            ),
            clipBehavior: Clip.antiAlias,
            elevation: 0,
            child: InkWell(
              onTap: () {
                Navigator.of(context).push(
                  MaterialPageRoute(
                    builder: (_) => const RequesterNotificationsScreen(),
                  ),
                );
              },
              customBorder: const CircleBorder(),
              splashColor: AppTheme.accent.withValues(alpha: 0.15),
              highlightColor: AppTheme.primary.withValues(alpha: 0.05),
              child: SizedBox(
                width: 42,
                height: 42,
                child: Stack(
                  alignment: Alignment.center,
                  children: [
                    Icon(
                      Icons.notifications_none_rounded,
                      size: 21,
                      color: isDark ? AppTheme.darkTextMain : AppTheme.textMain,
                    ),
                    if (unreadCount > 0 || hasUnread)
                      Positioned(
                        top: 4,
                        right: 4,
                        child: Container(
                          padding: unreadCount > 0
                              ? const EdgeInsets.symmetric(horizontal: 4, vertical: 1)
                              : EdgeInsets.zero,
                          constraints: BoxConstraints(
                            minWidth: unreadCount > 0 ? 15 : 8,
                            minHeight: unreadCount > 0 ? 15 : 8,
                          ),
                          decoration: BoxDecoration(
                            color: AppTheme.accentGold,
                            borderRadius: BorderRadius.circular(8),
                          ),
                          child: unreadCount > 0
                              ? Center(
                                  child: Text(
                                    unreadCount > 99 ? '99+' : '$unreadCount',
                                    style: const TextStyle(
                                      color: Colors.white,
                                      fontSize: 9,
                                      fontWeight: FontWeight.bold,
                                      height: 1.0,
                                    ),
                                  ),
                                )
                              : null,
                        ),
                      ),
                  ],
                ),
              ),
            ),
          ),
        );
      },
    );
  }
}
