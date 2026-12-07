import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../../core/auth/auth_state.dart';
import '../../../core/models/user_model.dart';
import '../../requester/screens/requester_notifications_screen.dart';
import 'performer_profile_dropdown.dart';

/// Unified Premium Header for Performer Shell
///
/// Final Approved Arabic RTL Layout (Right to Left):
/// [Title / Subtitle: مؤدي العمرة] — Flexible Space — [Notification Bell] — [Profile Photo]
///
/// In LTR (English / Indonesian): naturally mirrored:
/// [Title / Subtitle] — Flexible Space — [Notification Bell] — [Profile Photo]
class PerformerAppBar extends StatelessWidget implements PreferredSizeWidget {
  final String title;
  final VoidCallback? onAccountTap;
  final int unreadNotificationsCount;
  final VoidCallback? onRefreshNotifications;

  const PerformerAppBar({
    super.key,
    required this.title,
    this.onAccountTap,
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
    final authState = AuthState();
    final user = authState.currentUser;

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
          // 1. Far Right in RTL / Far Left in LTR: Title & Subtitle (مؤدي العمرة)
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
                Text(
                  loc.get('role_performer'),
                  style: TextStyle(
                    fontSize: 12.5,
                    fontWeight: FontWeight.w500,
                    color: colorScheme.secondary,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ],
            ),
          ),
          const SizedBox(width: 12),

          // 2. Notification Bell (44px touch target)
          _buildNotificationBell(context, colorScheme, isDark),
          const SizedBox(width: 10),

          // 3. Authenticated Performer Circular Profile Photo (44-46px)
          _buildProfileAvatar(
            context,
            colorScheme,
            user,
          ),
        ],
      ),
    );
  }

  /// Modern Notification Bell with real badge count and navigation to existing Notifications screen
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

  /// Circular Profile Avatar with real image fallback and anchored floating dropdown menu
  Widget _buildProfileAvatar(
    BuildContext context,
    ColorScheme colorScheme,
    UserModel? user,
  ) {
    return Builder(
      builder: (avatarCtx) {
        return Container(
          width: 46,
          height: 46,
          decoration: BoxDecoration(
            shape: BoxShape.circle,
            border: Border.all(
              color: AppTheme.accentGold.withValues(alpha: 0.6),
              width: 1.5,
            ),
            boxShadow: [
              BoxShadow(
                color: colorScheme.shadow.withValues(alpha: 0.08),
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
              onTap: () {
                PerformerProfileDropdown.show(
                  context,
                  anchorContext: avatarCtx,
                  onAccountTap: onAccountTap,
                );
              },
              child: ListenableBuilder(
                listenable: AuthState(),
                builder: (context, _) {
                  final currentUser = AuthState().currentUser ?? user;
                  final avatarUrl = currentUser?.resolvedAvatarUrl;

                  final fallbackWidget = Container(
                    width: 40,
                    height: 40,
                    decoration: BoxDecoration(
                      shape: BoxShape.circle,
                      color: colorScheme.primary.withValues(alpha: 0.12),
                    ),
                    child: Center(
                      child: Text(
                        (currentUser?.fullName.isNotEmpty == true)
                            ? currentUser!.fullName.characters.first.toUpperCase()
                            : 'م',
                        style: TextStyle(
                          fontSize: 15,
                          fontWeight: FontWeight.bold,
                          color: colorScheme.primary,
                        ),
                      ),
                    ),
                  );

                  return Stack(
                    clipBehavior: Clip.none,
                    alignment: Alignment.center,
                    children: [
                      ClipOval(
                        child: SizedBox(
                          width: 40,
                          height: 40,
                          child: (avatarUrl != null && avatarUrl.isNotEmpty)
                              ? Image.network(
                                  avatarUrl,
                                  fit: BoxFit.cover,
                                  errorBuilder: (context, error, stackTrace) => fallbackWidget,
                                )
                              : fallbackWidget,
                        ),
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
