import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/router/app_router.dart';
import '../../../core/auth/auth_state.dart';
import '../../../core/models/user_model.dart';
import '../../../core/widgets/inaba_app_bar.dart';

/// Premium Informational Screen for Web-First Roles (Admin & Supervisor)
///
/// In accordance with the INABA Mobile Policy (M1.2):
/// - Requester & Performer enjoy a full mobile experience.
/// - Admin & Supervisor are web-first roles whose operational tools
///   are managed via the desktop INABA Web Portal.
///
/// This screen provides a branded, theme-aware, localized explanation,
/// prevents fake mobile administration cards, offers a clean logout action,
/// and allows accounts with secondary mobile roles to switch to their mobile workspaces.
class WebFirstRoleScreen extends StatefulWidget {
  const WebFirstRoleScreen({super.key});

  @override
  State<WebFirstRoleScreen> createState() => _WebFirstRoleScreenState();
}

class _WebFirstRoleScreenState extends State<WebFirstRoleScreen> {
  bool _isLoggingOut = false;

  Future<void> _handleLogout() async {
    final authState = AuthState();
    if (_isLoggingOut || authState.isLoggingOut) return;

    final loc = AppLocalizations.of(context);
    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(loc.get('logout_confirm_title')),
        content: Text(loc.get('logout_confirm_desc')),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(false),
            child: Text(loc.get('btn_cancel')),
          ),
          ElevatedButton(
            onPressed: () => Navigator.of(ctx).pop(true),
            style: ElevatedButton.styleFrom(
              backgroundColor: Theme.of(ctx).colorScheme.error,
              foregroundColor: Theme.of(ctx).colorScheme.onError,
            ),
            child: Text(loc.get('nav_logout')),
          ),
        ],
      ),
    );

    if (confirm != true) return;

    setState(() {
      _isLoggingOut = true;
    });

    await authState.logout();

    if (!mounted) return;
    Navigator.of(context).pushNamedAndRemoveUntil(AppRoutes.login, (route) => false);
  }

  void _navigateToMobileRole(UserRole role) {
    final authState = AuthState();
    authState.setActiveRole(role);

    final targetRoute = role == UserRole.performer
        ? AppRoutes.performerDashboard
        : AppRoutes.requesterDashboard;

    Navigator.of(context).pushNamedAndRemoveUntil(targetRoute, (route) => false);
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;
    final authState = AuthState();
    final user = authState.currentUser;

    final isAdmin = user?.hasRole(UserRole.admin) ?? false;
    final isSupervisor = !isAdmin && (user?.hasRole(UserRole.supervisor) ?? false);

    final title = isAdmin
        ? loc.get('web_first_admin_title')
        : (isSupervisor ? loc.get('web_first_supervisor_title') : loc.get('web_first_title'));

    final description = isAdmin
        ? loc.get('web_first_admin_desc')
        : (isSupervisor ? loc.get('web_first_supervisor_desc') : loc.get('web_first_description'));

    final primaryRoleCode = isAdmin ? 'role_admin' : (isSupervisor ? 'role_supervisor' : 'web_first_badge');
    final roleName = loc.get(primaryRoleCode);

    final hasMobileRoles = user?.hasMobileRole ?? false;
    final mobileRoles = user?.mobileRoles ?? [];

    return Scaffold(
      appBar: InabaAppBar(
        title: loc.get('web_first_title'),
        showBack: false,
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 24),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.center,
            children: [
              const SizedBox(height: 12),

              // Hero Illustration Container (Pure Flutter Native UI)
              Container(
                width: 110,
                height: 110,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  gradient: LinearGradient(
                    colors: [
                      colorScheme.primary.withValues(alpha: 0.18),
                      colorScheme.secondary.withValues(alpha: 0.20),
                    ],
                    begin: Alignment.topLeft,
                    end: Alignment.bottomRight,
                  ),
                  border: Border.all(
                    color: colorScheme.secondary.withValues(alpha: 0.5),
                    width: 2,
                  ),
                ),
                child: Center(
                  child: Container(
                    width: 78,
                    height: 78,
                    decoration: BoxDecoration(
                      shape: BoxShape.circle,
                      color: colorScheme.surface,
                      boxShadow: [
                        BoxShadow(
                          color: colorScheme.primary.withValues(alpha: 0.12),
                          blurRadius: 16,
                          offset: const Offset(0, 6),
                        ),
                      ],
                    ),
                    child: Icon(
                      isAdmin ? Icons.admin_panel_settings_outlined : Icons.fact_check_outlined,
                      size: 42,
                      color: colorScheme.primary,
                    ),
                  ),
                ),
              ),

              const SizedBox(height: 20),

              // Role Badge
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 6),
                decoration: BoxDecoration(
                  color: colorScheme.secondary.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(20),
                  border: Border.all(color: colorScheme.secondary, width: 1),
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(Icons.workspace_premium, size: 16, color: colorScheme.secondary),
                    const SizedBox(width: 6),
                    Text(
                      roleName,
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.bold,
                        color: colorScheme.secondary,
                        letterSpacing: 0.3,
                      ),
                    ),
                  ],
                ),
              ),

              const SizedBox(height: 16),

              // Main Notice Title
              Text(
                title,
                textAlign: TextAlign.center,
                style: theme.textTheme.titleLarge?.copyWith(
                  fontWeight: FontWeight.bold,
                  fontSize: 20,
                  height: 1.35,
                ),
              ),

              const SizedBox(height: 12),

              // User Greeting
              if (user != null && user.fullName.isNotEmpty)
                Padding(
                  padding: const EdgeInsets.only(bottom: 8),
                  child: Text(
                    user.fullName,
                    textAlign: TextAlign.center,
                    style: TextStyle(
                      fontSize: 14,
                      fontWeight: FontWeight.w600,
                      color: colorScheme.onSurfaceVariant,
                    ),
                  ),
                ),

              // Explanatory Description
              Container(
                margin: const EdgeInsets.only(top: 8, bottom: 20),
                padding: const EdgeInsets.all(18),
                decoration: BoxDecoration(
                  color: colorScheme.surface,
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(
                    color: colorScheme.outlineVariant,
                  ),
                ),
                child: Column(
                  children: [
                    Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Icon(
                          Icons.laptop_chromebook,
                          color: colorScheme.primary,
                          size: 24,
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Text(
                            description,
                            style: TextStyle(
                              fontSize: 13,
                              height: 1.55,
                              color: colorScheme.onSurface,
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 14),
                    Divider(
                      height: 1,
                      color: colorScheme.outlineVariant,
                    ),
                    const SizedBox(height: 12),
                    Row(
                      children: [
                        Icon(
                          Icons.shield_outlined,
                          size: 16,
                          color: colorScheme.secondary,
                        ),
                        const SizedBox(width: 8),
                        Expanded(
                          child: Text(
                            loc.get('academic_notice'),
                            style: TextStyle(
                              fontSize: 11,
                              color: colorScheme.onSurfaceVariant,
                              height: 1.4,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),

              // Multi-Role Access Section (if account owns mobile roles)
              if (hasMobileRoles) ...[
                Align(
                  alignment: AlignmentDirectional.centerStart,
                  child: Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 8),
                    child: Text(
                      loc.get('web_first_mobile_roles_available'),
                      style: TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.bold,
                        color: colorScheme.onSurface,
                      ),
                    ),
                  ),
                ),
                const SizedBox(height: 4),
                ...mobileRoles.map((role) {
                  final isPerformer = role == UserRole.performer;
                  final buttonLabel = isPerformer
                      ? loc.get('web_first_enter_performer')
                      : loc.get('web_first_enter_requester');
                  final icon = isPerformer ? Icons.directions_walk : Icons.person_outline;

                  return Container(
                    margin: const EdgeInsets.only(bottom: 10),
                    width: double.infinity,
                    child: ElevatedButton.icon(
                      onPressed: () => _navigateToMobileRole(role),
                      icon: Icon(icon, size: 20),
                      label: Text(
                        buttonLabel,
                        style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14),
                      ),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: colorScheme.primary,
                        foregroundColor: colorScheme.onPrimary,
                        padding: const EdgeInsets.symmetric(vertical: 14, horizontal: 16),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(12),
                        ),
                        elevation: 1,
                      ),
                    ),
                  );
                }),
                const SizedBox(height: 16),
              ],

              // Logout Action
              SizedBox(
                width: double.infinity,
                child: OutlinedButton.icon(
                  onPressed: _isLoggingOut ? null : _handleLogout,
                  icon: _isLoggingOut
                      ? const SizedBox(
                          width: 16,
                          height: 16,
                          child: CircularProgressIndicator(strokeWidth: 2),
                        )
                      : const Icon(Icons.logout, size: 18),
                  label: Text(
                    loc.get('nav_logout'),
                    style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 14),
                  ),
                  style: OutlinedButton.styleFrom(
                    foregroundColor: colorScheme.error,
                    side: BorderSide(color: colorScheme.error, width: 1.2),
                    padding: const EdgeInsets.symmetric(vertical: 14),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                  ),
                ),
              ),

              const SizedBox(height: 24),
            ],
          ),
        ),
      ),
    );
  }
}
