import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../../app/theme/theme_controller.dart';
import '../../../core/auth/auth_state.dart';
import '../../../core/widgets/role_selector_dialog.dart';
import '../controllers/requester_notification_controller.dart';
import '../screens/requester_notifications_screen.dart';

/// Role-aware, premium AppBar for Requester Shell (Phase M1.3)
///
/// Features:
/// - Compact INABA branding treatment with Islamic motif
/// - Real-time role and session awareness
/// - Notification bell (no fake counts)
/// - Theme and Language quick controls
/// - Multi-role switcher (if user possesses multiple mobile roles)
/// - Account shortcut tap
class RequesterAppBar extends StatelessWidget implements PreferredSizeWidget {
  final String title;
  final VoidCallback? onAccountTap;

  const RequesterAppBar({
    super.key,
    required this.title,
    this.onAccountTap,
  });

  @override
  Size get preferredSize => const Size.fromHeight(kToolbarHeight);

  void _showNotifications(BuildContext context) {
    Navigator.of(context).push(
      MaterialPageRoute(
        builder: (_) => const RequesterNotificationsScreen(),
      ),
    );
  }


  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final locCtrl = LocalizationScope.of(context);
    final themeCtrl = ThemeScope.of(context);
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;
    final authState = AuthState();
    final user = authState.currentUser;
    final hasMultipleRoles = user?.hasMultipleMobileRoles ?? false;

    return AppBar(
      elevation: 0,
      scrolledUnderElevation: 1,
      centerTitle: false,
      titleSpacing: 16,
      title: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Container(
            padding: const EdgeInsets.all(6),
            decoration: BoxDecoration(
              color: colorScheme.primary.withValues(alpha: 0.1),
              borderRadius: BorderRadius.circular(8),
              border: Border.all(
                color: colorScheme.secondary.withValues(alpha: 0.35),
                width: 1,
              ),
            ),
            child: Icon(
              Icons.mosque,
              size: 20,
              color: colorScheme.primary,
            ),
          ),
          const SizedBox(width: 10),
          Flexible(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  title,
                  style: TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.bold,
                    color: colorScheme.onSurface,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
                Text(
                  loc.get('role_requester'),
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w500,
                    color: colorScheme.secondary,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
      actions: [
        // Role Switcher (Shown ONLY if user has multiple mobile-interactive roles)
        if (hasMultipleRoles)
          IconButton(
            tooltip: loc.get('role_switch'),
            icon: Icon(Icons.swap_horiz, color: colorScheme.secondary),
            onPressed: () => RoleSelectorDialog.show(context),
          ),

        // Notifications Bell with live unread count
        ListenableBuilder(
          listenable: RequesterNotificationController(),
          builder: (context, _) {
            final unread = RequesterNotificationController().unreadCount;
            return IconButton(
              tooltip: loc.get('notifications_title'),
              icon: Stack(
                clipBehavior: Clip.none,
                children: [
                  Icon(Icons.notifications_none_outlined, color: colorScheme.onSurfaceVariant),
                  if (unread > 0)
                    Positioned(
                      top: -2,
                      right: -2,
                      child: Container(
                        padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 1),
                        constraints: const BoxConstraints(minWidth: 15, minHeight: 15),
                        decoration: BoxDecoration(
                          color: AppTheme.accentGold,
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: Center(
                          child: Text(
                            unread > 99 ? '99+' : '$unread',
                            style: const TextStyle(
                              color: Colors.white,
                              fontSize: 9,
                              fontWeight: FontWeight.bold,
                              height: 1.0,
                            ),
                          ),
                        ),
                      ),
                    ),
                ],
              ),
              onPressed: () => _showNotifications(context),
            );
          },
        ),

        // Language & Theme Settings Menu (Compact to avoid small-screen overflow)
        PopupMenuButton<String>(
          tooltip: loc.get('nav_switch_language'),
          icon: Icon(Icons.tune_outlined, color: colorScheme.onSurfaceVariant, size: 21),
          itemBuilder: (context) => [
            // Languages Header
            PopupMenuItem<String>(
              enabled: false,
              child: Text(
                loc.get('nav_switch_language'),
                style: TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.bold,
                  color: colorScheme.primary,
                ),
              ),
            ),
            PopupMenuItem<String>(
              value: 'lang_ar',
              onTap: () => locCtrl.switchLanguage(AppLanguage.arabic),
              child: Row(
                children: [
                  const Text('العربية'),
                  if (locCtrl.language == AppLanguage.arabic) ...[
                    const Spacer(),
                    Icon(Icons.check, size: 16, color: colorScheme.primary),
                  ],
                ],
              ),
            ),
            PopupMenuItem<String>(
              value: 'lang_en',
              onTap: () => locCtrl.switchLanguage(AppLanguage.english),
              child: Row(
                children: [
                  const Text('English'),
                  if (locCtrl.language == AppLanguage.english) ...[
                    const Spacer(),
                    Icon(Icons.check, size: 16, color: colorScheme.primary),
                  ],
                ],
              ),
            ),
            PopupMenuItem<String>(
              value: 'lang_ur',
              onTap: () => locCtrl.switchLanguage(AppLanguage.urdu),
              child: Row(
                children: [
                  const Text('اردو'),
                  if (locCtrl.language == AppLanguage.urdu) ...[
                    const Spacer(),
                    Icon(Icons.check, size: 16, color: colorScheme.primary),
                  ],
                ],
              ),
            ),
            PopupMenuItem<String>(
              value: 'lang_id',
              onTap: () => locCtrl.switchLanguage(AppLanguage.indonesian),
              child: Row(
                children: [
                  const Text('Bahasa Indonesia'),
                  if (locCtrl.language == AppLanguage.indonesian) ...[
                    const Spacer(),
                    Icon(Icons.check, size: 16, color: colorScheme.primary),
                  ],
                ],
              ),
            ),
            const PopupMenuDivider(),
            // Theme Mode Sub-header
            PopupMenuItem<String>(
              enabled: false,
              child: Text(
                loc.get('theme_mode'),
                style: TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.bold,
                  color: colorScheme.primary,
                ),
              ),
            ),
            PopupMenuItem<String>(
              value: 'theme_system',
              onTap: () => themeCtrl.setThemeMode(ThemeMode.system),
              child: Row(
                children: [
                  const Icon(Icons.brightness_auto, size: 18),
                  const SizedBox(width: 8),
                  Text(loc.get('theme_system')),
                  if (themeCtrl.themeMode == ThemeMode.system) ...[
                    const Spacer(),
                    Icon(Icons.check, size: 16, color: colorScheme.primary),
                  ],
                ],
              ),
            ),
            PopupMenuItem<String>(
              value: 'theme_light',
              onTap: () => themeCtrl.setThemeMode(ThemeMode.light),
              child: Row(
                children: [
                  const Icon(Icons.light_mode_outlined, size: 18),
                  const SizedBox(width: 8),
                  Text(loc.get('theme_light')),
                  if (themeCtrl.themeMode == ThemeMode.light) ...[
                    const Spacer(),
                    Icon(Icons.check, size: 16, color: colorScheme.primary),
                  ],
                ],
              ),
            ),
            PopupMenuItem<String>(
              value: 'theme_dark',
              onTap: () => themeCtrl.setThemeMode(ThemeMode.dark),
              child: Row(
                children: [
                  const Icon(Icons.dark_mode_outlined, size: 18),
                  const SizedBox(width: 8),
                  Text(loc.get('theme_dark')),
                  if (themeCtrl.themeMode == ThemeMode.dark) ...[
                    const Spacer(),
                    Icon(Icons.check, size: 16, color: colorScheme.primary),
                  ],
                ],
              ),
            ),
          ],
        ),

        // User Avatar Action
        if (onAccountTap != null)
          Padding(
            padding: const EdgeInsetsDirectional.only(end: 12, start: 4),
            child: InkWell(
              onTap: onAccountTap,
              borderRadius: BorderRadius.circular(18),
              child: CircleAvatar(
                radius: 16,
                backgroundColor: colorScheme.primary.withValues(alpha: 0.15),
                child: Text(
                  (user?.fullName.isNotEmpty == true)
                      ? user!.fullName.characters.first.toUpperCase()
                      : 'ق',
                  style: TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.bold,
                    color: colorScheme.primary,
                  ),
                ),
              ),
            ),
          ),
      ],
    );
  }
}
