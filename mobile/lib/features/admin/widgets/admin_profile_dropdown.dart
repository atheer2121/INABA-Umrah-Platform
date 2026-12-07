import 'dart:math' as math;
import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/router/app_router.dart';
import '../../../app/theme/app_theme.dart';
import '../../../app/theme/theme_controller.dart';
import '../../../core/auth/auth_state.dart';
import '../../../core/widgets/role_selector_dialog.dart';

/// Interactive Anchored Profile Dropdown Menu for General Admin Experience
/// Pixel-consistent visual parity with the approved Requester & Performer Profile Dropdowns.
///
/// Features:
/// - Floating anchored dropdown positioned precisely below the tapped profile avatar
/// - Warm ivory surface with subtle premium shadow and thin gold border
/// - Responsive width and height with smooth scale/fade animations
/// - Responsive RTL / LTR layout mirroring
/// - Reactive identity section: 52px gold-bordered avatar, full name, and "مدير النظام" role badge
/// - Switch Role row if admin user holds multiple platform roles
/// - Single compact language selector row with current language pill and bottom sheet switcher
/// - Single compact Dark/Light mode toggle row with instant theme updates via ThemeScope
/// - Logout row with light red-tinted styling, confirmation dialog, and session teardown
class AdminProfileDropdown {
  AdminProfileDropdown._();

  static Future<void> show(
    BuildContext context, {
    GlobalKey? anchorKey,
    BuildContext? anchorContext,
    VoidCallback? onAccountTap,
  }) async {
    final ctx = anchorKey?.currentContext ?? anchorContext ?? context;
    final renderBox = ctx.findRenderObject() as RenderBox?;
    if (renderBox == null || !renderBox.hasSize) return;

    final offset = renderBox.localToGlobal(Offset.zero);
    final size = renderBox.size;

    await showGeneralDialog(
      context: context,
      barrierDismissible: true,
      barrierLabel: 'Admin Profile Dropdown',
      barrierColor: Colors.black.withValues(alpha: 0.3),
      transitionDuration: const Duration(milliseconds: 220),
      pageBuilder: (dialogContext, anim1, anim2) {
        final isRtl = Directionality.of(context) == TextDirection.rtl;
        final screenWidth = MediaQuery.of(dialogContext).size.width;

        final dropdownWidth = math.min(295.0, screenWidth - 24.0);

        // Position dropdown directly below avatar
        final topPosition = offset.dy + size.height + 8.0;

        // In RTL: avatar is on the left, so anchor to left with safe bounds
        // In LTR: avatar is on the right, so anchor to right with safe bounds
        double? leftPos;
        double? rightPos;

        if (isRtl) {
          leftPos = math.max(12.0, math.min(offset.dx - 6.0, screenWidth - dropdownWidth - 12.0));
        } else {
          rightPos = math.max(12.0, math.min(screenWidth - offset.dx - size.width - 6.0, screenWidth - dropdownWidth - 12.0));
        }

        return Stack(
          children: [
            Positioned(
              top: topPosition,
              left: leftPos,
              right: rightPos,
              width: dropdownWidth,
              child: Material(
                color: Colors.transparent,
                child: _DropdownCard(
                  anchorContext: context,
                  onAccountTap: onAccountTap,
                ),
              ),
            ),
          ],
        );
      },
      transitionBuilder: (dialogContext, anim1, anim2, child) {
        final isRtl = Directionality.of(context) == TextDirection.rtl;
        final curved = CurvedAnimation(parent: anim1, curve: Curves.easeOutCubic);
        return FadeTransition(
          opacity: curved,
          child: ScaleTransition(
            alignment: isRtl ? const Alignment(-0.85, -0.9) : const Alignment(0.85, -0.9),
            scale: Tween<double>(begin: 0.88, end: 1.0).animate(curved),
            child: child,
          ),
        );
      },
    );
  }
}

class _DropdownCard extends StatelessWidget {
  final BuildContext anchorContext;
  final VoidCallback? onAccountTap;

  const _DropdownCard({
    required this.anchorContext,
    this.onAccountTap,
  });

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final themeCtrl = ThemeScope.of(context);
    final locCtrl = LocalizationScope.of(context);
    final authState = AuthState();
    final currentUser = authState.currentUser;
    final hasMultipleRoles = (currentUser?.roles.length ?? 0) > 1;

    // Warm ivory surface in light mode; elegant card background in dark mode
    final bgColor = isDark ? AppTheme.darkBgCard : const Color(0xFFFAF7F0);
    final borderColor = AppTheme.accentGold.withValues(alpha: isDark ? 0.5 : 0.45);

    return Container(
      decoration: BoxDecoration(
        color: bgColor,
        borderRadius: BorderRadius.circular(22),
        border: Border.all(color: borderColor, width: 1.2),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.55 : 0.12),
            blurRadius: 24,
            offset: const Offset(0, 8),
          ),
          BoxShadow(
            color: AppTheme.accentGold.withValues(alpha: isDark ? 0.15 : 0.08),
            blurRadius: 10,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          // -----------------------------------------------------------------
          // 1. TOP IDENTITY SECTION (AVATAR, NAME, ROLE BADGE)
          // -----------------------------------------------------------------
          _DropdownUserIdentityTile(
            anchorContext: anchorContext,
            isDark: isDark,
            loc: loc,
            onAccountTap: onAccountTap,
          ),

          const SizedBox(height: 10),
          Divider(
            color: (isDark ? AppTheme.darkBorder : AppTheme.borderColor).withValues(alpha: 0.7),
            height: 1,
            thickness: 1,
          ),
          const SizedBox(height: 8),

          // -----------------------------------------------------------------
          // 2. SWITCH ROLE ROW (IF MULTI-ROLE ACCOUNT)
          // -----------------------------------------------------------------
          if (hasMultipleRoles) ...[
            Material(
              color: Colors.transparent,
              borderRadius: BorderRadius.circular(12),
              child: InkWell(
                onTap: () {
                  Navigator.of(context).pop();
                  RoleSelectorDialog.show(anchorContext);
                },
                borderRadius: BorderRadius.circular(12),
                child: Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 8),
                  child: Row(
                    children: [
                      Container(
                        width: 32,
                        height: 32,
                        decoration: BoxDecoration(
                          color: isDark ? AppTheme.darkBgSubtle : const Color(0xFFF1E9DB),
                          shape: BoxShape.circle,
                        ),
                        child: const Center(
                          child: Icon(
                            Icons.swap_horiz_rounded,
                            size: 19,
                            color: AppTheme.accentGold,
                          ),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: Text(
                          loc.get('switch_role'),
                          style: TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.w600,
                            color: isDark ? AppTheme.darkTextMain : AppTheme.textMain,
                          ),
                        ),
                      ),
                      Icon(
                        Directionality.of(context) == TextDirection.rtl
                            ? Icons.chevron_left_rounded
                            : Icons.chevron_right_rounded,
                        size: 16,
                        color: AppTheme.accentGold,
                      ),
                    ],
                  ),
                ),
              ),
            ),
            const SizedBox(height: 4),
          ],

          // -----------------------------------------------------------------
          // 3. LANGUAGE SELECTOR ROW
          // -----------------------------------------------------------------
          Material(
            color: Colors.transparent,
            borderRadius: BorderRadius.circular(12),
            child: InkWell(
              onTap: () {
                Navigator.of(context).pop();
                _showLanguagePicker(anchorContext, locCtrl, loc);
              },
              borderRadius: BorderRadius.circular(12),
              child: Padding(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 8),
                child: Row(
                  children: [
                    Container(
                      width: 32,
                      height: 32,
                      decoration: BoxDecoration(
                        color: isDark ? AppTheme.darkBgSubtle : const Color(0xFFE8F1EC),
                        shape: BoxShape.circle,
                      ),
                      child: const Center(
                        child: Icon(
                          Icons.language_rounded,
                          size: 18,
                          color: AppTheme.primary,
                        ),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Text(
                        loc.get('settings_language'),
                        style: TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.w600,
                          color: isDark ? AppTheme.darkTextMain : AppTheme.textMain,
                        ),
                      ),
                    ),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                      decoration: BoxDecoration(
                        color: isDark ? AppTheme.darkBgSubtle : const Color(0xFFFAF5EB),
                        borderRadius: BorderRadius.circular(10),
                        border: Border.all(
                          color: AppTheme.accentGold.withValues(alpha: 0.4),
                          width: 0.8,
                        ),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Text(
                            locCtrl.language.label,
                            style: TextStyle(
                              fontSize: 11,
                              fontWeight: FontWeight.bold,
                              color: isDark ? AppTheme.accentGold : AppTheme.primary,
                            ),
                          ),
                          const SizedBox(width: 4),
                          Icon(
                            Icons.keyboard_arrow_down_rounded,
                            size: 15,
                            color: isDark ? AppTheme.accentGold : AppTheme.primary,
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),

          const SizedBox(height: 4),

          // -----------------------------------------------------------------
          // 4. APPEARANCE (LIGHT / DARK MODE) ROW
          // -----------------------------------------------------------------
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            child: Row(
              children: [
                Container(
                  width: 32,
                  height: 32,
                  decoration: BoxDecoration(
                    color: isDark ? AppTheme.darkBgSubtle : const Color(0xFFFAF5EB),
                    shape: BoxShape.circle,
                  ),
                  child: Center(
                    child: Icon(
                      isDark ? Icons.nightlight_round : Icons.wb_sunny_outlined,
                      size: 17,
                      color: AppTheme.accentGold,
                    ),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Text(
                    loc.get('settings_dark_mode'),
                    style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w600,
                      color: isDark ? AppTheme.darkTextMain : AppTheme.textMain,
                    ),
                  ),
                ),
                Transform.scale(
                  scale: 0.82,
                  child: Switch.adaptive(
                    value: isDark,
                    activeThumbColor: AppTheme.accentGold,
                    activeTrackColor: AppTheme.primary,
                    onChanged: (val) {
                      themeCtrl.setThemeMode(val ? ThemeMode.dark : ThemeMode.light);
                    },
                  ),
                ),
              ],
            ),
          ),

          const SizedBox(height: 6),
          Divider(
            color: (isDark ? AppTheme.darkBorder : AppTheme.borderColor).withValues(alpha: 0.7),
            height: 1,
            thickness: 1,
          ),
          const SizedBox(height: 8),

          // -----------------------------------------------------------------
          // 5. LOGOUT ROW (RED ACCENT & CONFIRMATION)
          // -----------------------------------------------------------------
          Material(
            color: isDark ? const Color(0xFF2C1515) : const Color(0xFFFDF0F0),
            borderRadius: BorderRadius.circular(12),
            child: InkWell(
              onTap: () {
                Navigator.of(context).pop();
                _handleLogout(anchorContext, loc);
              },
              borderRadius: BorderRadius.circular(12),
              splashColor: AppTheme.statusDanger.withValues(alpha: 0.15),
              child: Padding(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
                child: Row(
                  children: [
                    const Icon(
                      Icons.logout_rounded,
                      size: 18,
                      color: AppTheme.statusDanger,
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Text(
                        loc.get('settings_logout_title'),
                        style: const TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.bold,
                          color: AppTheme.statusDanger,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  void _showLanguagePicker(
    BuildContext context,
    InabaLocalizationController locCtrl,
    AppLocalizations loc,
  ) {
    showModalBottomSheet(
      context: context,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (ctx) {
        final isDark = Theme.of(ctx).brightness == Brightness.dark;
        return Padding(
          padding: const EdgeInsets.fromLTRB(20, 20, 20, 32),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Center(
                child: Container(
                  width: 40,
                  height: 4,
                  decoration: BoxDecoration(
                    color: Colors.grey.shade300,
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ),
              const SizedBox(height: 16),
              Row(
                children: [
                  const Icon(Icons.language_rounded, color: AppTheme.primary, size: 20),
                  const SizedBox(width: 8),
                  Text(
                    loc.get('settings_language'),
                    style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
                  ),
                ],
              ),
              const SizedBox(height: 14),
              ...AppLanguage.values.map((lang) {
                final isSelected = locCtrl.language == lang;
                return ListTile(
                  title: Text(
                    lang.label,
                    style: TextStyle(
                      fontWeight: isSelected ? FontWeight.bold : FontWeight.normal,
                      color: isSelected
                          ? AppTheme.primary
                          : (isDark ? AppTheme.darkTextMain : AppTheme.textMain),
                    ),
                  ),
                  trailing: isSelected
                      ? const Icon(Icons.check_circle_rounded, color: AppTheme.primary)
                      : null,
                  onTap: () {
                    locCtrl.switchLanguage(lang);
                    Navigator.of(ctx).pop();
                  },
                );
              }),
            ],
          ),
        );
      },
    );
  }

  Future<void> _handleLogout(BuildContext context, AppLocalizations loc) async {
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
              backgroundColor: AppTheme.statusDanger,
              foregroundColor: Colors.white,
            ),
            child: Text(loc.get('nav_logout')),
          ),
        ],
      ),
    );

    if (confirm == true) {
      await AuthState().logout();
      if (context.mounted) {
        Navigator.of(context).pushNamedAndRemoveUntil(AppRoutes.login, (r) => false);
      }
    }
  }
}

class _DropdownUserIdentityTile extends StatelessWidget {
  final BuildContext anchorContext;
  final bool isDark;
  final AppLocalizations loc;
  final VoidCallback? onAccountTap;

  const _DropdownUserIdentityTile({
    required this.anchorContext,
    required this.isDark,
    required this.loc,
    this.onAccountTap,
  });

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: AuthState(),
      builder: (context, _) {
        final currentUser = AuthState().currentUser;
        final rawName = currentUser?.fullName.trim() ?? '';
        final roleLabel = loc.get('admin_general_subtitle');
        final displayName = rawName.isNotEmpty ? rawName : roleLabel;
        final avatarUrl = currentUser?.resolvedAvatarUrl;

        final fallbackAvatar = Container(
          width: 52,
          height: 52,
          decoration: BoxDecoration(
            color: isDark ? AppTheme.darkBgSubtle : const Color(0xFFE8F1EC),
            shape: BoxShape.circle,
            border: Border.all(color: AppTheme.accentGold, width: 1.8),
          ),
          child: Center(
            child: Icon(
              Icons.admin_panel_settings_rounded,
              size: 26,
              color: isDark ? AppTheme.accentGold : AppTheme.primary,
            ),
          ),
        );

        return Material(
          color: Colors.transparent,
          borderRadius: BorderRadius.circular(16),
          child: InkWell(
            onTap: () {
              Navigator.of(context).pop();
              onAccountTap?.call();
            },
            borderRadius: BorderRadius.circular(16),
            splashColor: AppTheme.primary.withValues(alpha: 0.1),
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 6),
              child: Row(
                children: [
                  // Profile Avatar with thin gold border
                  if (avatarUrl != null && avatarUrl.isNotEmpty)
                    Container(
                      width: 52,
                      height: 52,
                      decoration: BoxDecoration(
                        shape: BoxShape.circle,
                        border: Border.all(color: AppTheme.accentGold, width: 1.8),
                      ),
                      child: ClipOval(
                        child: Image.network(
                          avatarUrl,
                          fit: BoxFit.cover,
                          width: 52,
                          height: 52,
                          errorBuilder: (_, _, _) => fallbackAvatar,
                        ),
                      ),
                    )
                  else
                    fallbackAvatar,

                  const SizedBox(width: 12),

                  // Name, Role subtitle, and navigation hint
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(
                          displayName,
                          style: TextStyle(
                            fontSize: 14.5,
                            fontWeight: FontWeight.bold,
                            color: isDark ? AppTheme.darkTextMain : AppTheme.primary,
                            height: 1.2,
                          ),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                        const SizedBox(height: 3),
                        Row(
                          children: [
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                              decoration: BoxDecoration(
                                color: isDark
                                    ? AppTheme.accentGold.withValues(alpha: 0.2)
                                    : const Color(0xFFFAF5EB),
                                borderRadius: BorderRadius.circular(6),
                                border: Border.all(
                                  color: AppTheme.accentGold.withValues(alpha: 0.5),
                                  width: 0.7,
                                ),
                              ),
                              child: Text(
                                roleLabel,
                                style: TextStyle(
                                  fontSize: 10,
                                  fontWeight: FontWeight.w600,
                                  color: isDark ? AppTheme.accentGold : AppTheme.accent,
                                ),
                              ),
                            ),
                            const Spacer(),
                            Icon(
                              Directionality.of(context) == TextDirection.rtl
                                  ? Icons.chevron_left_rounded
                                  : Icons.chevron_right_rounded,
                              size: 16,
                              color: AppTheme.accentGold,
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ),
        );
      },
    );
  }
}

