import 'package:flutter/material.dart';
import '../../../app/theme/app_theme.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../core/auth/auth_state.dart';
import '../../../core/widgets/inaba_app_bar.dart';
import '../../../core/widgets/role_selector_dialog.dart';
import '../../../app/router/app_router.dart';

class AccountScreen extends StatelessWidget {
  const AccountScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final authState = AuthState();
    final user = authState.currentUser;

    if (user == null) {
      return Scaffold(
        appBar: InabaAppBar(
          title: loc.get('nav_account'),
          showBack: true,
        ),
        body: Center(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(loc.get('state_error')),
              const SizedBox(height: 12),
              ElevatedButton(
                onPressed: () => Navigator.of(context).pushReplacementNamed(AppRoutes.login),
                child: Text(loc.get('nav_login')),
              ),
            ],
          ),
        ),
      );
    }

    return Scaffold(
      appBar: InabaAppBar(
        title: loc.get('nav_account'),
        showBack: true,
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // Welcome Card
            Container(
              padding: const EdgeInsets.all(20),
              decoration: BoxDecoration(
                gradient: const LinearGradient(
                  colors: [AppTheme.primary, AppTheme.primaryDark],
                  begin: Alignment.topCenter,
                  end: Alignment.bottomCenter,
                ),
                borderRadius: BorderRadius.circular(14),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                    decoration: BoxDecoration(
                      color: AppTheme.accent.withValues(alpha: 0.25),
                      borderRadius: BorderRadius.circular(20),
                    ),
                    child: Text(
                      '✓ ${loc.get("status_active")}',
                      style: const TextStyle(color: AppTheme.accentLight, fontSize: 12, fontWeight: FontWeight.bold),
                    ),
                  ),
                  const SizedBox(height: 12),
                  Text(
                    user.fullName,
                    style: const TextStyle(color: Colors.white, fontSize: 20, fontWeight: FontWeight.bold),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    '${loc.get("auth_identifier_label")}: ${user.identityNumber} (${user.identityIssuingCountryCode})',
                    style: TextStyle(color: Colors.white.withValues(alpha: 0.85), fontSize: 12),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 16),

            // Profile Details Card
            Card(
              child: Padding(
                padding: const EdgeInsets.all(16.0),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      loc.get('account_details_heading'),
                      style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16, color: AppTheme.primary),
                    ),
                    const Divider(height: 20),
                    _buildInfoRow(loc.get('auth_full_name_label'), user.fullName),
                    _buildInfoRow(loc.get('auth_email_label'), user.email),
                    _buildInfoRow(loc.get('auth_phone_label'), user.phoneNumber),
                    _buildInfoRow(loc.get('auth_identity_number_label'), '${user.identityNumber} (${user.identityIssuingCountryCode})'),
                    _buildInfoRow(loc.get('auth_identity_type_label'), user.identityType),
                    _buildInfoRow(loc.get('status_active'), user.accountStatus),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 16),

            // RBAC Roles Card
            Card(
              child: Padding(
                padding: const EdgeInsets.all(16.0),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Text(
                          loc.get('account_roles_heading'),
                          style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16, color: AppTheme.primary),
                        ),
                        if (user.hasMultipleMobileRoles)
                          TextButton.icon(
                            onPressed: () => RoleSelectorDialog.show(context),
                            icon: const Icon(Icons.swap_horiz, size: 16),
                            label: Text(loc.get('role_switch'), style: const TextStyle(fontSize: 12)),
                          ),
                      ],
                    ),
                    const Divider(height: 20),
                    ...user.roles.map((role) {
                      final title = loc.isAr ? role.titleAr : role.titleEn;
                      final isActive = role == authState.activeRole;
                      return Container(
                        margin: const EdgeInsets.only(bottom: 8),
                        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                        decoration: BoxDecoration(
                          color: isActive ? AppTheme.primaryLight : AppTheme.bgSubtle,
                          borderRadius: BorderRadius.circular(8),
                          border: Border.all(
                            color: isActive ? AppTheme.primary : AppTheme.borderColor,
                          ),
                        ),
                        child: Row(
                          children: [
                            Icon(
                              isActive ? Icons.check_circle : Icons.radio_button_unchecked,
                              size: 18,
                              color: isActive ? AppTheme.primary : AppTheme.textMuted,
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              child: Text(
                                title,
                                style: TextStyle(
                                  fontWeight: isActive ? FontWeight.bold : FontWeight.w500,
                                  color: isActive ? AppTheme.primary : AppTheme.textMain,
                                ),
                              ),
                            ),
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                              decoration: BoxDecoration(
                                color: Colors.white,
                                borderRadius: BorderRadius.circular(4),
                                border: Border.all(color: AppTheme.borderColor),
                              ),
                              child: Text(
                                role.code,
                                style: const TextStyle(fontSize: 11, color: AppTheme.textMuted),
                              ),
                            ),
                          ],
                        ),
                      );
                    }),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 24),

            // Logout Button
            OutlinedButton.icon(
              onPressed: authState.isLoggingOut
                  ? null
                  : () async {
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
                      if (confirm == true) {
                        await authState.logout();
                        if (context.mounted) {
                          Navigator.of(context).pushNamedAndRemoveUntil(AppRoutes.login, (r) => false);
                        }
                      }
                    },
              icon: authState.isLoggingOut
                  ? SizedBox(
                      width: 18,
                      height: 18,
                      child: CircularProgressIndicator(
                        strokeWidth: 2,
                        color: Theme.of(context).colorScheme.error,
                      ),
                    )
                  : Icon(Icons.logout, size: 18, color: Theme.of(context).colorScheme.error),
              label: Text(
                authState.isLoggingOut ? loc.get('logout_processing') : loc.get('nav_logout'),
                style: TextStyle(color: Theme.of(context).colorScheme.error),
              ),
              style: OutlinedButton.styleFrom(
                side: BorderSide(color: Theme.of(context).colorScheme.error),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildInfoRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 12.0),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(label, style: const TextStyle(color: AppTheme.textMuted, fontSize: 11)),
          const SizedBox(height: 2),
          Text(value, style: const TextStyle(color: AppTheme.textMain, fontSize: 14, fontWeight: FontWeight.w600)),
        ],
      ),
    );
  }
}
