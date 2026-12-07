import 'package:flutter/material.dart';
import '../../app/localization/app_localizations.dart';
import '../../app/router/app_router.dart';
import '../../core/auth/auth_state.dart';
import '../../core/models/user_model.dart';

/// Modal dialog allowing multi-role users to switch between eligible mobile workspaces.
///
/// Under INABA Mobile Policy (M1.2):
/// - Only mobile-interactive roles (Requester & Performer) are selectable.
/// - Admin & Supervisor are web-first roles and do NOT appear as operational mobile workspaces.
/// - If the user holds administrative or supervisory roles, an informational notice is displayed
///   explaining that those functions are managed through the INABA Web Portal.
/// - Selecting a role updates [AuthState.activeRole], closes the dialog, and immediately routes
///   to that role's mobile shell, clearing the previous shell to prevent desync.
class RoleSelectorDialog extends StatelessWidget {
  const RoleSelectorDialog({super.key});

  static Future<UserRole?> show(BuildContext context) {
    final user = AuthState().currentUser;
    if (user == null || !user.hasMobileRole) {
      return Future.value(null);
    }
    return showDialog<UserRole>(
      context: context,
      builder: (ctx) => const RoleSelectorDialog(),
    );
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;
    final authState = AuthState();
    final user = authState.currentUser;
    final activeRole = authState.activeRole;

    if (user == null) {
      return const SizedBox.shrink();
    }

    final selectableMobileRoles = user.mobileRoles;
    final hasWebFirstRoles = user.webFirstRoles.isNotEmpty;

    return AlertDialog(
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
      title: Row(
        children: [
          Icon(Icons.swap_horiz, color: colorScheme.primary),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              loc.get('role_select_title'),
              style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
            ),
          ),
        ],
      ),
      content: SizedBox(
        width: double.maxFinite,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              loc.get('role_select_desc'),
              style: TextStyle(
                color: colorScheme.onSurfaceVariant,
                fontSize: 13,
              ),
            ),
            const SizedBox(height: 16),

            // Selectable Mobile Roles (Requester & Performer ONLY)
            ...selectableMobileRoles.map((role) {
              final isSelected = role == activeRole;
              final roleTitle = loc.isAr ? role.titleAr : role.titleEn;
              final icon = _roleIcon(role);

              return Container(
                margin: const EdgeInsets.only(bottom: 8),
                decoration: BoxDecoration(
                  color: isSelected
                      ? colorScheme.primary.withValues(alpha: 0.12)
                      : colorScheme.surface,
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(
                    color: isSelected
                        ? colorScheme.primary
                        : colorScheme.outlineVariant,
                    width: isSelected ? 1.5 : 1,
                  ),
                ),
                child: ListTile(
                  dense: true,
                  leading: Icon(
                    icon,
                    color: isSelected
                        ? colorScheme.primary
                        : colorScheme.onSurfaceVariant,
                  ),
                  title: Text(
                    roleTitle,
                    style: TextStyle(
                      color: isSelected
                          ? colorScheme.primary
                          : colorScheme.onSurface,
                      fontWeight: isSelected ? FontWeight.bold : FontWeight.w500,
                    ),
                  ),
                  trailing: isSelected
                      ? Icon(Icons.check_circle, color: colorScheme.primary, size: 20)
                      : null,
                  onTap: () {
                    final navigator = Navigator.of(context);
                    authState.setActiveRole(role);
                    navigator.pop(role);

                    final targetRoute = role == UserRole.admin
                        ? AppRoutes.adminDashboard
                        : (role == UserRole.performer
                            ? AppRoutes.performerDashboard
                            : AppRoutes.requesterDashboard);

                    // Immediately navigate to selected role shell, clearing old shell from stack
                    navigator.pushNamedAndRemoveUntil(targetRoute, (route) => false);
                  },
                ),
              );
            }),

            // Informational Notice for Accounts with Field Supervisory Roles
            if (hasWebFirstRoles) ...[
              const SizedBox(height: 10),
              Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: colorScheme.secondary.withValues(alpha: 0.08),
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(
                    color: colorScheme.secondary.withValues(alpha: 0.35),
                  ),
                ),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Icon(
                      Icons.laptop_chromebook,
                      size: 20,
                      color: colorScheme.secondary,
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Text(
                        loc.get('web_first_supervisor_note'),
                        style: TextStyle(
                          fontSize: 11.5,
                          height: 1.45,
                          color: colorScheme.onSurface,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ],
        ),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.of(context).pop(),
          child: Text(loc.get('btn_cancel')),
        ),
      ],
    );
  }

  IconData _roleIcon(UserRole role) {
    switch (role) {
      case UserRole.admin:
        return Icons.admin_panel_settings_rounded;
      case UserRole.performer:
        return Icons.directions_walk;
      case UserRole.supervisor:
        return Icons.verified_user_rounded;
      case UserRole.requester:
        return Icons.person_outline;
    }
  }
}
