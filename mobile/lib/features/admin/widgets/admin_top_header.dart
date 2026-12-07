import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../../core/auth/auth_state.dart';
import '../../requester/screens/requester_notifications_screen.dart';
import 'admin_profile_dropdown.dart';

/// Unified Premium Header for INABA Admin Experience
///
/// Arabic RTL Layout:
/// [Title & Subtitle: الإدارة العامة] (Far Right) — Flexible Space — [Notification Bell] — [Admin Photo with Gold Ring] (Far Left)
///
/// Automatically mirrors in LTR (English / Indonesian / Urdu).
class AdminTopHeader extends StatelessWidget implements PreferredSizeWidget {
  final String title;
  final int unreadNotificationsCount;
  final VoidCallback? onRefreshNotifications;

  const AdminTopHeader({
    super.key,
    required this.title,
    this.unreadNotificationsCount = 0,
    this.onRefreshNotifications,
  });

  @override
  Size get preferredSize => const Size.fromHeight(68);

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final colorScheme = theme.colorScheme;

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
          // 1. Far Right in RTL / Far Left in LTR: Title & Subtitle (الإدارة العامة)
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  title,
                  style: TextStyle(
                    fontSize: 19,
                    fontWeight: FontWeight.bold,
                    color: colorScheme.onSurface,
                    letterSpacing: -0.3,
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
                        loc.get('admin_general_subtitle'),
                        style: TextStyle(
                          fontSize: 12,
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
          const SizedBox(width: 12),

          // 2. Notification Bell (immediately right of photo in RTL)
          _buildNotificationBell(context, colorScheme, isDark),
          const SizedBox(width: 10),

          // 3. Real Authenticated Admin Circular Profile Photo (Far Left in RTL)
          _buildProfileAvatar(
            context,
            colorScheme,
            isDark,
          ),
        ],
      ),
    );
  }

  /// Modern Notification Bell with real badge count from live backend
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
          onTap: () {
            Navigator.of(context)
                .push(
                  MaterialPageRoute(
                    builder: (_) => const RequesterNotificationsScreen(),
                  ),
                )
                .then((_) {
              onRefreshNotifications?.call();
            });
          },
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

  /// Circular Profile Avatar with radiant gold border and interactive anchored dropdown
  Widget _buildProfileAvatar(
    BuildContext context,
    ColorScheme colorScheme,
    bool isDark,
  ) {
    return Builder(
      builder: (avatarCtx) {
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
                blurRadius: 8,
                offset: const Offset(0, 2),
              ),
            ],
          ),
          child: Material(
            color: Colors.transparent,
            shape: const CircleBorder(),
            child: InkWell(
              customBorder: const CircleBorder(),
              onTap: () {
                AdminProfileDropdown.show(
                  context,
                  anchorContext: avatarCtx,
                );
              },
              child: ListenableBuilder(
                listenable: AuthState(),
                builder: (context, _) {
                  final user = AuthState().currentUser;
                  final avatarUrl = user?.resolvedAvatarUrl;

                  return Stack(
                    clipBehavior: Clip.none,
                    alignment: Alignment.center,
                    children: [
                      CircleAvatar(
                        radius: 20,
                        backgroundColor: colorScheme.primary.withValues(alpha: 0.12),
                        backgroundImage: (avatarUrl != null && avatarUrl.isNotEmpty)
                            ? NetworkImage(avatarUrl)
                            : null,
                        child: (avatarUrl == null || avatarUrl.isEmpty)
                            ? Text(
                                (user?.fullName.isNotEmpty == true)
                                    ? user!.fullName.characters.first.toUpperCase()
                                    : 'A',
                                style: TextStyle(
                                  fontSize: 16,
                                  fontWeight: FontWeight.bold,
                                  color: colorScheme.primary,
                                ),
                              )
                            : null,
                      ),
                      // Live active indicator
                      PositionedDirectional(
                        bottom: 1,
                        end: 1,
                        child: Container(
                          width: 10,
                          height: 10,
                          decoration: BoxDecoration(
                            color: AppTheme.statusSuccess,
                            shape: BoxShape.circle,
                            border: Border.all(
                              color: colorScheme.surface,
                              width: 1.8,
                            ),
                          ),
                        ),
                      ),
                    ],
                  );
                },
              ),
            ),
          ),
        );
      },
    );
  }
}
