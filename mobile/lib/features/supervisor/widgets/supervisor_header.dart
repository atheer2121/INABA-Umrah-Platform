import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/router/app_router.dart';
import '../../../app/theme/app_theme.dart';
import '../../../app/theme/theme_controller.dart';
import '../../../core/auth/auth_state.dart';
import '../../../core/models/user_model.dart';
import '../../../core/widgets/role_selector_dialog.dart';

/// Unified Reusable Header for Field Supervisor (المشرف المراجع)
///
/// Arabic RTL Layout:
/// [Title & Subtitle: المشرف المراجع] (Far Right) — Flexible Space — [Notification Bell] — [Supervisor Photo with Gold Ring] (Far Left)
class SupervisorHeader extends StatelessWidget implements PreferredSizeWidget {
  final String title;
  final int unreadNotificationsCount;
  final VoidCallback? onNotificationTap;
  final VoidCallback? onRefresh;

  const SupervisorHeader({
    super.key,
    required this.title,
    this.unreadNotificationsCount = 0,
    this.onNotificationTap,
    this.onRefresh,
  });

  @override
  Size get preferredSize => const Size.fromHeight(68);

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final locCtrl = LocalizationScope.of(context);
    final themeCtrl = ThemeScope.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final colorScheme = theme.colorScheme;
    final authState = AuthState();
    final user = authState.currentUser;
    final hasMultipleRoles = user?.roles.length != null && (user!.roles.length > 1);

    return AppBar(
      automaticallyImplyLeading: false,
      elevation: 0,
      scrolledUnderElevation: 1,
      centerTitle: false,
      toolbarHeight: 68,
      titleSpacing: 16,
      backgroundColor: colorScheme.surface,
      surfaceTintColor: colorScheme.surface,
      title: Row(
        children: [
          // 1. Title & Subtitle: المشرف المراجع (Far Right in RTL)
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  title,
                  style: TextStyle(
                    fontSize: 18,
                    fontWeight: FontWeight.bold,
                    color: colorScheme.onSurface,
                    letterSpacing: -0.2,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
                const SizedBox(height: 2),
                Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Container(
                      width: 6,
                      height: 6,
                      margin: const EdgeInsetsDirectional.only(end: 5),
                      decoration: const BoxDecoration(
                        color: AppTheme.accentGold,
                        shape: BoxShape.circle,
                      ),
                    ),
                    Flexible(
                      child: Text(
                        loc.get('supervisor_title'),
                        style: TextStyle(
                          fontSize: 11.5,
                          fontWeight: FontWeight.w600,
                          color: colorScheme.secondary,
                        ),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
          const SizedBox(width: 10),

          // 2. Notification Bell (immediately right of photo in RTL)
          _buildNotificationBell(context, colorScheme, isDark),
          const SizedBox(width: 10),

          // 3. Supervisor Circular Avatar with Gold Ring (Far Left in RTL)
          _buildProfileAvatar(
            context,
            loc,
            locCtrl,
            themeCtrl,
            colorScheme,
            isDark,
            user,
            hasMultipleRoles,
          ),
        ],
      ),
    );
  }

  Widget _buildNotificationBell(BuildContext context, ColorScheme colorScheme, bool isDark) {
    final hasUnread = unreadNotificationsCount > 0;

    return Container(
      width: 44,
      height: 44,
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        color: isDark ? colorScheme.surfaceContainerHighest : AppTheme.bgSubtle,
        border: Border.all(
          color: colorScheme.outlineVariant.withValues(alpha: 0.5),
          width: 1,
        ),
      ),
      child: Material(
        color: Colors.transparent,
        shape: const CircleBorder(),
        child: InkWell(
          customBorder: const CircleBorder(),
          onTap: onNotificationTap,
          child: Center(
            child: Badge(
              isLabelVisible: hasUnread,
              label: Text(
                '$unreadNotificationsCount',
                style: const TextStyle(fontSize: 10, fontWeight: FontWeight.bold),
              ),
              backgroundColor: AppTheme.accentGold,
              textColor: AppTheme.primaryDark,
              child: Icon(
                hasUnread ? Icons.notifications_active_outlined : Icons.notifications_outlined,
                size: 22,
                color: hasUnread ? AppTheme.accentGold : colorScheme.onSurfaceVariant,
              ),
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildProfileAvatar(
    BuildContext context,
    AppLocalizations loc,
    InabaLocalizationController locCtrl,
    InabaThemeController themeCtrl,
    ColorScheme colorScheme,
    bool isDark,
    UserModel? user,
    bool hasMultipleRoles,
  ) {
    final avatarUrl = user?.resolvedAvatarUrl;

    return Container(
      width: 46,
      height: 46,
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        border: Border.all(
          color: AppTheme.accentGold,
          width: 2,
        ),
        boxShadow: [
          BoxShadow(
            color: AppTheme.accentGold.withValues(alpha: 0.22),
            blurRadius: 6,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Material(
        color: Colors.transparent,
        shape: const CircleBorder(),
        child: InkWell(
          customBorder: const CircleBorder(),
          onTap: () => _showUserMenu(
            context,
            loc,
            locCtrl,
            themeCtrl,
            colorScheme,
            isDark,
            user,
            hasMultipleRoles,
          ),
          child: Container(
            width: 40,
            height: 40,
            decoration: BoxDecoration(
              color: isDark ? AppTheme.primaryDark : AppTheme.primary,
              shape: BoxShape.circle,
            ),
            child: ClipOval(
              child: (avatarUrl != null && avatarUrl.isNotEmpty)
                  ? Image.network(
                      avatarUrl,
                      width: 40,
                      height: 40,
                      fit: BoxFit.cover,
                      errorBuilder: (context, error, stackTrace) => Center(
                        child: Text(
                          user?.fullName.isNotEmpty == true
                              ? user!.fullName.characters.first.toUpperCase()
                              : 'S',
                          style: const TextStyle(
                            color: AppTheme.accentGold,
                            fontWeight: FontWeight.bold,
                            fontSize: 16,
                          ),
                        ),
                      ),
                    )
                  : Center(
                      child: Text(
                        user?.fullName.isNotEmpty == true
                            ? user!.fullName.characters.first.toUpperCase()
                            : 'S',
                        style: const TextStyle(
                          color: AppTheme.accentGold,
                          fontWeight: FontWeight.bold,
                          fontSize: 16,
                        ),
                      ),
                    ),
            ),
          ),
        ),
      ),
    );
  }

  void _showUserMenu(
    BuildContext context,
    AppLocalizations loc,
    InabaLocalizationController locCtrl,
    InabaThemeController themeCtrl,
    ColorScheme colorScheme,
    bool isDark,
    UserModel? user,
    bool hasMultipleRoles,
  ) {
    showModalBottomSheet(
      context: context,
      backgroundColor: isDark ? const Color(0xFF0F261B) : Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (ctx) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 12, 20, 20),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              // Sleek Drag Handle
              Center(
                child: Container(
                  width: 42,
                  height: 4,
                  margin: const EdgeInsets.only(bottom: 16),
                  decoration: BoxDecoration(
                    color: colorScheme.outlineVariant.withAlpha(90),
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ),

              // Supervisor Identity Card
              Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  gradient: LinearGradient(
                    colors: isDark
                        ? [const Color(0xFF0E4D34), const Color(0xFF07291B)]
                        : [const Color(0xFFF0FDF4), const Color(0xFFE6F4EA)],
                    begin: Alignment.topLeft,
                    end: Alignment.bottomRight,
                  ),
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(
                    color: AppTheme.accentGold.withAlpha(isDark ? 80 : 60),
                    width: 1.2,
                  ),
                ),
                child: Row(
                  children: [
                    Container(
                      width: 50,
                      height: 50,
                      decoration: BoxDecoration(
                        shape: BoxShape.circle,
                        border: Border.all(color: AppTheme.accentGold, width: 2),
                      ),
                      child: ClipOval(
                        child: (user?.resolvedAvatarUrl != null && user!.resolvedAvatarUrl!.isNotEmpty)
                            ? Image.network(
                                user.resolvedAvatarUrl!,
                                width: 50,
                                height: 50,
                                fit: BoxFit.cover,
                                errorBuilder: (context, error, stackTrace) => Center(
                                  child: Text(
                                    user.fullName.isNotEmpty
                                        ? user.fullName.characters.first.toUpperCase()
                                        : 'S',
                                    style: const TextStyle(
                                      color: AppTheme.accentGold,
                                      fontWeight: FontWeight.bold,
                                      fontSize: 20,
                                    ),
                                  ),
                                ),
                              )
                            : Center(
                                child: Text(
                                  user?.fullName.isNotEmpty == true
                                      ? user!.fullName.characters.first.toUpperCase()
                                      : 'S',
                                  style: const TextStyle(
                                    color: AppTheme.accentGold,
                                    fontWeight: FontWeight.bold,
                                    fontSize: 20,
                                  ),
                                ),
                              ),
                      ),
                    ),
                    const SizedBox(width: 14),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            user?.fullName ?? loc.get('supervisor_title'),
                            style: TextStyle(
                              fontWeight: FontWeight.bold,
                              fontSize: 16,
                              color: isDark ? Colors.white : AppTheme.primaryDark,
                            ),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                          ),
                          const SizedBox(height: 3),
                          Row(
                            children: [
                              Container(
                                padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                                decoration: BoxDecoration(
                                  color: AppTheme.accentGold.withAlpha(isDark ? 40 : 30),
                                  borderRadius: BorderRadius.circular(6),
                                  border: Border.all(color: AppTheme.accentGold.withAlpha(120), width: 0.8),
                                ),
                                child: Text(
                                  loc.get('supervisor_title'),
                                  style: const TextStyle(
                                    color: AppTheme.accentGold,
                                    fontSize: 10.5,
                                    fontWeight: FontWeight.bold,
                                  ),
                                ),
                              ),
                              if (user?.email.isNotEmpty == true) ...[
                                const SizedBox(width: 8),
                                Flexible(
                                  child: Text(
                                    user!.email,
                                    style: TextStyle(
                                      fontSize: 11,
                                      color: isDark ? Colors.white60 : Colors.black54,
                                    ),
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                  ),
                                ),
                              ],
                            ],
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 12),

              // Multi-Role Switcher (if authorized)
              if (hasMultipleRoles) ...[
                ListTile(
                  dense: true,
                  leading: const Icon(Icons.swap_horiz_rounded, color: AppTheme.accentGold),
                  title: Text(loc.get('role_switch'), style: const TextStyle(fontWeight: FontWeight.w600)),
                  subtitle: Text(
                    user!.roles.map((r) => r.titleAr).join(' • '),
                    style: const TextStyle(fontSize: 11),
                  ),
                  trailing: const Icon(Icons.arrow_forward_ios_rounded, size: 13),
                  onTap: () {
                    Navigator.pop(ctx);
                    showDialog(
                      context: context,
                      builder: (_) => const RoleSelectorDialog(),
                    );
                  },
                ),
                const Divider(height: 8),
              ],

              // Language selector
              ListTile(
                dense: true,
                leading: const Icon(Icons.language_rounded, color: AppTheme.primary),
                title: Text(loc.get('language_setting_title'), style: const TextStyle(fontWeight: FontWeight.w600)),
                trailing: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(
                      locCtrl.language.label,
                      style: TextStyle(
                        color: colorScheme.primary,
                        fontWeight: FontWeight.bold,
                        fontSize: 12,
                      ),
                    ),
                    const SizedBox(width: 4),
                    const Icon(Icons.arrow_forward_ios_rounded, size: 12),
                  ],
                ),
                onTap: () {
                  Navigator.pop(ctx);
                  _showLanguageModal(context, locCtrl, loc);
                },
              ),

              // Theme mode switch
              ListTile(
                dense: true,
                leading: Icon(
                  isDark ? Icons.dark_mode_rounded : Icons.light_mode_rounded,
                  color: AppTheme.accentGold,
                ),
                title: Text(loc.get('theme_setting_title'), style: const TextStyle(fontWeight: FontWeight.w600)),
                trailing: Switch(
                  value: isDark,
                  activeThumbColor: AppTheme.accentGold,
                  onChanged: (_) {
                    themeCtrl.toggleTheme();
                    Navigator.pop(ctx);
                  },
                ),
              ),
              const SizedBox(height: 8),

              // Destructive Styled Logout Container
              Container(
                decoration: BoxDecoration(
                  color: Colors.red.withAlpha(isDark ? 30 : 15),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: Colors.red.withAlpha(isDark ? 80 : 50)),
                ),
                child: ListTile(
                  dense: true,
                  leading: const Icon(Icons.logout_rounded, color: Colors.red),
                  title: Text(
                    loc.get('logout'),
                    style: const TextStyle(color: Colors.red, fontWeight: FontWeight.bold),
                  ),
                  onTap: () async {
                    Navigator.pop(ctx);
                    await AuthState().logout();
                    if (context.mounted) {
                      Navigator.of(context).pushNamedAndRemoveUntil(
                        AppRouter.login,
                        (route) => false,
                      );
                    }
                  },
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  void _showLanguageModal(
    BuildContext context,
    InabaLocalizationController locCtrl,
    AppLocalizations loc,
  ) {
    showModalBottomSheet(
      context: context,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.symmetric(vertical: 16),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(
                loc.get('choose_language_title'),
                style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
              ),
              const SizedBox(height: 12),
              ...AppLanguage.values.map((lang) {
                final isSelected = locCtrl.language == lang;
                return ListTile(
                  leading: isSelected
                      ? const Icon(Icons.check_circle_rounded, color: AppTheme.primary)
                      : const Icon(Icons.radio_button_unchecked, color: Colors.grey),
                  title: Text(
                    lang.label,
                    style: TextStyle(
                      fontWeight: isSelected ? FontWeight.bold : FontWeight.normal,
                    ),
                  ),
                  subtitle: Text(lang.code.toUpperCase(), style: const TextStyle(fontSize: 11)),
                  onTap: () {
                    locCtrl.switchLanguage(lang);
                    Navigator.pop(ctx);
                  },
                );
              }),
            ],
          ),
        ),
      ),
    );
  }
}
