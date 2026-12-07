import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../../core/auth/auth_state.dart';
import '../../../core/models/user_model.dart';

import 'requester_profile_dropdown.dart';

/// Premium Top Header for Requester Home Dashboard (Section 3)
///
/// Features:
/// - Right side (RTL): "مرحبًا بك" greeting + authenticated user's real full name
/// - Left side (RTL): Two circular action buttons for Notifications and User Profile
/// - Real unread indicator support (no fabricated count badges)
/// - Theme-aware, responsive, and resilient to long names
class RequesterHomeTopHeader extends StatelessWidget {
  final UserModel? user;
  final VoidCallback? onProfileTap;
  final VoidCallback onNotificationsTap;
  final bool hasUnreadNotifications;
  final int unreadCount;

  const RequesterHomeTopHeader({
    super.key,
    required this.user,
    this.onProfileTap,
    required this.onNotificationsTap,
    this.hasUnreadNotifications = false,
    this.unreadCount = 0,
  });

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;

    final effectiveUser = AuthState().currentUser ?? user;
    final rawName = effectiveUser?.fullName.trim() ?? '';
    final displayName = rawName.isNotEmpty ? rawName : loc.get('role_requester');

    final buttonBg = isDark ? AppTheme.darkBgCard : Colors.white;
    final buttonBorder = isDark ? AppTheme.darkBorder : AppTheme.borderColor;

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 4.0, vertical: 8.0),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          // ---------------------------------------------------------------
          // RIGHT SIDE (in RTL): User Greeting & Full Name
          // ---------------------------------------------------------------
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  loc.get('req_welcome_greeting'),
                  style: TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w500,
                    color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted,
                    height: 1.2,
                  ),
                ),
                const SizedBox(height: 3),
                Text(
                  displayName,
                  style: TextStyle(
                    fontSize: 19,
                    fontWeight: FontWeight.bold,
                    color: isDark ? AppTheme.darkTextMain : AppTheme.primary,
                    letterSpacing: -0.3,
                    height: 1.25,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ],
            ),
          ),

          const SizedBox(width: 12),

          // ---------------------------------------------------------------
          // LEFT SIDE (in RTL): Notifications & Profile Circular Buttons
          // ---------------------------------------------------------------
          Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              // Circular Notifications Button
              _CircularHeaderButton(
                onTap: onNotificationsTap,
                backgroundColor: buttonBg,
                borderColor: buttonBorder,
                tooltip: loc.get('notifications_title'),
                child: Stack(
                  alignment: Alignment.center,
                  children: [
                    Icon(
                      Icons.notifications_none_rounded,
                      size: 21,
                      color: isDark ? AppTheme.darkTextMain : AppTheme.textMain,
                    ),
                    if (unreadCount > 0 || hasUnreadNotifications)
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

              const SizedBox(width: 10),

              // Circular User Profile Button
              RequesterProfileAvatarButton(onTap: onProfileTap),
            ],
          ),
        ],
      ),
    );
  }
}

class _CircularHeaderButton extends StatelessWidget {
  final VoidCallback onTap;
  final Widget child;
  final Color backgroundColor;
  final Color borderColor;
  final String tooltip;

  const _CircularHeaderButton({
    required this.onTap,
    required this.child,
    required this.backgroundColor,
    required this.borderColor,
    required this.tooltip,
  });

  @override
  Widget build(BuildContext context) {
    return Tooltip(
      message: tooltip,
      child: Material(
        color: backgroundColor,
        shape: CircleBorder(
          side: BorderSide(color: borderColor, width: 1.2),
        ),
        clipBehavior: Clip.antiAlias,
        elevation: 0,
        child: InkWell(
          onTap: onTap,
          customBorder: const CircleBorder(),
          splashColor: AppTheme.accent.withValues(alpha: 0.15),
          highlightColor: AppTheme.primary.withValues(alpha: 0.05),
          child: SizedBox(
            width: 42,
            height: 42,
            child: Center(child: child),
          ),
        ),
      ),
    );
  }
}
