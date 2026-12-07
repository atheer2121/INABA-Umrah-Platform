import 'package:flutter/material.dart';
import '../../app/theme/app_theme.dart';
import '../../app/theme/theme_controller.dart';
import '../../app/localization/app_localizations.dart';
import '../../core/auth/auth_state.dart';
import '../../core/widgets/role_selector_dialog.dart';
import '../../app/router/app_router.dart';

/// Top bar used across public, requester, performer, supervisor, and admin shells
/// Theme-aware: Adapts colors to light/dark themes and provides 4-language & theme pickers.
class InabaAppBar extends StatelessWidget implements PreferredSizeWidget {
  final String title;
  final bool showBack;
  final List<Widget>? extraActions;

  const InabaAppBar({
    super.key,
    required this.title,
    this.showBack = false,
    this.extraActions,
  });

  @override
  Size get preferredSize => const Size.fromHeight(kToolbarHeight);

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final locCtrl = LocalizationScope.of(context);
    final themeCtrl = ThemeScope.of(context);
    final authState = AuthState();
    final user = authState.currentUser;
    final isMultiRole = user?.hasMultipleMobileRoles ?? false;
    final isDark = Theme.of(context).brightness == Brightness.dark;

    final primaryActionColor = isDark ? AppTheme.accentGold : AppTheme.primary;

    return AppBar(
      title: Text(
        title,
        style: TextStyle(
          color: isDark ? AppTheme.darkTextMain : AppTheme.primary,
          fontSize: 17,
          fontWeight: FontWeight.bold,
        ),
      ),
      leading: showBack
          ? IconButton(
              icon: Icon(Icons.arrow_back, color: primaryActionColor),
              onPressed: () => Navigator.of(context).pop(),
            )
          : null,
      actions: [
        if (extraActions != null) ...extraActions!,

        // Multi-role switch button
        if (authState.isAuthenticated && isMultiRole)
          IconButton(
            tooltip: loc.get('role_switch'),
            icon: const Icon(Icons.swap_horiz, color: AppTheme.accent),
            onPressed: () => RoleSelectorDialog.show(context),
          ),

        // 4-Language Selector Menu
        PopupMenuButton<AppLanguage>(
          tooltip: loc.get('nav_switch_language'),
          icon: Icon(Icons.language, color: primaryActionColor, size: 22),
          onSelected: (lang) => locCtrl.switchLanguage(lang),
          itemBuilder: (context) => [
            _buildLangItem(AppLanguage.arabic, locCtrl.language == AppLanguage.arabic),
            _buildLangItem(AppLanguage.english, locCtrl.language == AppLanguage.english),
            _buildLangItem(AppLanguage.urdu, locCtrl.language == AppLanguage.urdu),
            _buildLangItem(AppLanguage.indonesian, locCtrl.language == AppLanguage.indonesian),
          ],
        ),

        // Theme Mode Toggle Dialog / Menu
        PopupMenuButton<ThemeMode>(
          tooltip: loc.get('theme_mode'),
          icon: Icon(_getThemeIcon(themeCtrl.themeMode), color: primaryActionColor, size: 21),
          onSelected: (mode) => themeCtrl.setThemeMode(mode),
          itemBuilder: (context) => [
            PopupMenuItem(
              value: ThemeMode.system,
              child: Row(
                children: [
                  const Icon(Icons.brightness_auto, size: 18),
                  const SizedBox(width: 10),
                  Text(loc.get('theme_system')),
                  if (themeCtrl.themeMode == ThemeMode.system) ...[
                    const Spacer(),
                    const Icon(Icons.check, size: 16, color: AppTheme.accent),
                  ],
                ],
              ),
            ),
            PopupMenuItem(
              value: ThemeMode.light,
              child: Row(
                children: [
                  const Icon(Icons.light_mode, size: 18),
                  const SizedBox(width: 10),
                  Text(loc.get('theme_light')),
                  if (themeCtrl.themeMode == ThemeMode.light) ...[
                    const Spacer(),
                    const Icon(Icons.check, size: 16, color: AppTheme.accent),
                  ],
                ],
              ),
            ),
            PopupMenuItem(
              value: ThemeMode.dark,
              child: Row(
                children: [
                  const Icon(Icons.dark_mode, size: 18),
                  const SizedBox(width: 10),
                  Text(loc.get('theme_dark')),
                  if (themeCtrl.themeMode == ThemeMode.dark) ...[
                    const Spacer(),
                    const Icon(Icons.check, size: 16, color: AppTheme.accent),
                  ],
                ],
              ),
            ),
          ],
        ),

        // Auth / Profile Action
        if (authState.isAuthenticated) ...[
          IconButton(
            tooltip: loc.get('nav_account'),
            icon: Icon(Icons.account_circle_outlined, color: primaryActionColor),
            onPressed: () => Navigator.of(context).pushNamed(AppRouter.account),
          ),
          IconButton(
            tooltip: loc.get('nav_logout'),
            icon: authState.isLoggingOut
                ? SizedBox(
                    width: 18,
                    height: 18,
                    child: CircularProgressIndicator(
                      strokeWidth: 2,
                      color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted,
                    ),
                  )
                : Icon(Icons.logout, color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted, size: 20),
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
                        Navigator.of(context).pushNamedAndRemoveUntil(
                          AppRouter.login,
                          (route) => false,
                        );
                      }
                    }
                  },
          ),
        ] else
          TextButton.icon(
            onPressed: () => Navigator.of(context).pushNamed(AppRouter.login),
            icon: Icon(Icons.login, size: 16, color: primaryActionColor),
            label: Text(
              loc.get('nav_login'),
              style: TextStyle(color: primaryActionColor, fontWeight: FontWeight.bold),
            ),
          ),

        const SizedBox(width: 4),
      ],
    );
  }

  PopupMenuItem<AppLanguage> _buildLangItem(AppLanguage lang, bool isSelected) {
    return PopupMenuItem<AppLanguage>(
      value: lang,
      child: Row(
        children: [
          Text(lang.label, style: TextStyle(fontWeight: isSelected ? FontWeight.bold : FontWeight.normal)),
          if (isSelected) ...[
            const Spacer(),
            const Icon(Icons.check, size: 16, color: AppTheme.accent),
          ],
        ],
      ),
    );
  }

  IconData _getThemeIcon(ThemeMode mode) {
    switch (mode) {
      case ThemeMode.light:
        return Icons.light_mode_outlined;
      case ThemeMode.dark:
        return Icons.dark_mode_outlined;
      case ThemeMode.system:
        return Icons.brightness_auto_outlined;
    }
  }
}
