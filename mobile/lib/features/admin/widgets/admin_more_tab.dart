import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/router/app_router.dart';
import '../../../app/theme/app_theme.dart';
import '../../../app/theme/theme_controller.dart';
import '../../../core/auth/auth_state.dart';
import '../../../core/models/user_model.dart';
import '../screens/admin_assignments_screen.dart';
import '../screens/admin_certificates_screen.dart';
import '../screens/admin_messages_inbox_screen.dart';
import '../screens/admin_notifications_screen.dart';
import '../screens/admin_payments_screen.dart';

/// Tab 5: Administrative Operations & Management Workspace (More / المزيد)
/// Sourced directly from website/admin/ canonical modules & services.
class AdminMoreTab extends StatelessWidget {
  final void Function(int tabIndex)? onNavigateToTab;

  const AdminMoreTab({super.key, this.onNavigateToTab});

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final colorScheme = theme.colorScheme;
    final authUser = AuthState().currentUser;

    return SingleChildScrollView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          // 0. Authenticated Admin Profile Card & Platform Status
          _buildAdminProfileCard(context, authUser, loc, colorScheme, isDark),
          const SizedBox(height: 20),

          // Group 1: Operations (العمليات الميدانية والتشغيل)
          _buildSectionHeader(
            icon: Icons.alt_route_rounded,
            title: loc.get('admin_group_operations'),
            color: const Color(0xFF0E4D34),
            colorScheme: colorScheme,
          ),
          const SizedBox(height: 10),
          _buildModuleCard(
            context: context,
            title: loc.get('admin_module_assignments'),
            subtitle: loc.get('admin_module_assignments_desc'),
            icon: Icons.route_rounded,
            color: const Color(0xFF0E4D34),
            badgeText: loc.get('admin_badge_live'),
            badgeColor: const Color(0xFF0E4D34),
            onTap: () => Navigator.of(context).push(
              MaterialPageRoute(builder: (_) => const AdminAssignmentsScreen()),
            ),
            colorScheme: colorScheme,
            isDark: isDark,
          ),
          _buildModuleCard(
            context: context,
            title: loc.get('admin_module_requests'),
            subtitle: loc.get('admin_module_requests_desc'),
            icon: Icons.assignment_rounded,
            color: const Color(0xFF0284C7),
            badgeText: loc.get('admin_shortcut_badge'),
            badgeColor: const Color(0xFF0284C7),
            onTap: () => onNavigateToTab?.call(1),
            colorScheme: colorScheme,
            isDark: isDark,
          ),
          _buildModuleCard(
            context: context,
            title: loc.get('admin_module_performers'),
            subtitle: loc.get('admin_module_performers_desc'),
            icon: Icons.how_to_reg_rounded,
            color: const Color(0xFFD4AF37),
            badgeText: loc.get('admin_shortcut_badge'),
            badgeColor: const Color(0xFFD4AF37),
            onTap: () => onNavigateToTab?.call(3),
            colorScheme: colorScheme,
            isDark: isDark,
          ),
          const SizedBox(height: 18),

          // Group 2: Finance & Documentation (المالية والتوثيق)
          _buildSectionHeader(
            icon: Icons.account_balance_wallet_rounded,
            title: loc.get('admin_group_finance_docs'),
            color: const Color(0xFFF59E0B),
            colorScheme: colorScheme,
          ),
          const SizedBox(height: 10),
          _buildModuleCard(
            context: context,
            title: loc.get('admin_module_payments'),
            subtitle: loc.get('admin_module_payments_desc'),
            icon: Icons.account_balance_wallet_rounded,
            color: const Color(0xFFF59E0B),
            badgeText: loc.get('admin_badge_escrow'),
            badgeColor: const Color(0xFFF59E0B),
            onTap: () => Navigator.of(context).push(
              MaterialPageRoute(builder: (_) => const AdminPaymentsScreen()),
            ),
            colorScheme: colorScheme,
            isDark: isDark,
          ),
          _buildModuleCard(
            context: context,
            title: loc.get('admin_module_certificates'),
            subtitle: loc.get('admin_module_certificates_desc'),
            icon: Icons.workspace_premium_rounded,
            color: const Color(0xFF8B5CF6),
            badgeText: loc.get('admin_badge_verified'),
            badgeColor: const Color(0xFF8B5CF6),
            onTap: () => Navigator.of(context).push(
              MaterialPageRoute(builder: (_) => const AdminCertificatesScreen()),
            ),
            colorScheme: colorScheme,
            isDark: isDark,
          ),
          const SizedBox(height: 18),

          // Group 3: Communication (الاتصال والمراسلات)
          _buildSectionHeader(
            icon: Icons.forum_rounded,
            title: loc.get('admin_group_communication'),
            color: const Color(0xFF06B6D4),
            colorScheme: colorScheme,
          ),
          const SizedBox(height: 10),
          _buildModuleCard(
            context: context,
            title: loc.get('admin_module_notifications'),
            subtitle: loc.get('admin_module_notifications_desc'),
            icon: Icons.notifications_active_rounded,
            color: const Color(0xFFEC4899),
            badgeText: loc.get('admin_badge_live'),
            badgeColor: const Color(0xFFEC4899),
            onTap: () => Navigator.of(context).push(
              MaterialPageRoute(builder: (_) => const AdminNotificationsScreen()),
            ),
            colorScheme: colorScheme,
            isDark: isDark,
          ),
          _buildModuleCard(
            context: context,
            title: loc.get('admin_module_messages'),
            subtitle: loc.get('admin_module_messages_desc'),
            icon: Icons.mark_chat_unread_rounded,
            color: const Color(0xFF06B6D4),
            badgeText: loc.get('admin_badge_inbox'),
            badgeColor: const Color(0xFF06B6D4),
            onTap: () => Navigator.of(context).push(
              MaterialPageRoute(builder: (_) => const AdminMessagesInboxScreen()),
            ),
            colorScheme: colorScheme,
            isDark: isDark,
          ),
          const SizedBox(height: 18),

          // Group 4: Preferences (اللغة والمظهر)
          _buildSectionHeader(
            icon: Icons.settings_suggest_rounded,
            title: loc.get('admin_group_preferences'),
            color: const Color(0xFFD4AF37),
            colorScheme: colorScheme,
          ),
          const SizedBox(height: 10),
          _buildPreferencesCard(context, loc, colorScheme, isDark),
          const SizedBox(height: 18),

          // Group 6: Shared Platform & Reference Links (معلومات المنصة والتوثيق)
          _buildSectionHeader(
            icon: Icons.info_outline_rounded,
            title: loc.get('admin_shared_reference_title'),
            color: colorScheme.primary,
            colorScheme: colorScheme,
          ),
          const SizedBox(height: 10),
          _buildReferenceTile(
            context: context,
            title: loc.get('support_contact_title'),
            icon: Icons.headset_mic_rounded,
            onTap: () => Navigator.of(context).pushNamed(AppRouter.contact),
            colorScheme: colorScheme,
            isDark: isDark,
          ),
          _buildReferenceTile(
            context: context,
            title: loc.get('faq_title'),
            icon: Icons.help_outline_rounded,
            onTap: () => Navigator.of(context).pushNamed(AppRouter.faq),
            colorScheme: colorScheme,
            isDark: isDark,
          ),
          _buildReferenceTile(
            context: context,
            title: loc.get('terms_title'),
            icon: Icons.gavel_rounded,
            onTap: () => Navigator.of(context).pushNamed(AppRouter.terms),
            colorScheme: colorScheme,
            isDark: isDark,
          ),
          _buildReferenceTile(
            context: context,
            title: loc.get('privacy_title'),
            icon: Icons.privacy_tip_rounded,
            onTap: () => Navigator.of(context).pushNamed(AppRouter.privacy),
            colorScheme: colorScheme,
            isDark: isDark,
          ),
          _buildReferenceTile(
            context: context,
            title: loc.get('about_title'),
            icon: Icons.corporate_fare_rounded,
            onTap: () => Navigator.of(context).pushNamed(AppRouter.about),
            colorScheme: colorScheme,
            isDark: isDark,
          ),
          const SizedBox(height: 28),
        ],
      ),
    );
  }

  Widget _buildAdminProfileCard(
    BuildContext context,
    UserModel? authUser,
    AppLocalizations loc,
    ColorScheme colorScheme,
    bool isDark,
  ) {
    final name = authUser?.fullName ?? 'General Admin';
    final email = authUser?.email ?? 'admin@inaba.local';
    final role = (authUser != null && authUser.roles.isNotEmpty
            ? authUser.roles.first.code
            : 'admin')
        .toUpperCase();

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        gradient: LinearGradient(
          colors: isDark
              ? [const Color(0xFF0E4D34), const Color(0xFF07291B)]
              : [const Color(0xFF0E4D34), const Color(0xFF14532D)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(18),
        boxShadow: [
          BoxShadow(
            color: const Color(0xFF0E4D34).withAlpha(60),
            blurRadius: 10,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Row(
        children: [
          Container(
            width: 52,
            height: 52,
            decoration: BoxDecoration(
              shape: BoxShape.circle,
              color: Colors.white.withAlpha(25),
              border: Border.all(color: AppTheme.accentGold, width: 2),
            ),
            child: const Center(
              child: Icon(Icons.shield_rounded, color: AppTheme.accentGold, size: 28),
            ),
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  name,
                  style: const TextStyle(
                    color: Colors.white,
                    fontWeight: FontWeight.bold,
                    fontSize: 16,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  email,
                  style: const TextStyle(
                    color: Colors.white70,
                    fontSize: 12,
                  ),
                ),
                const SizedBox(height: 6),
                Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                      decoration: BoxDecoration(
                        color: AppTheme.accentGold.withAlpha(40),
                        borderRadius: BorderRadius.circular(6),
                        border: Border.all(color: AppTheme.accentGold.withAlpha(80)),
                      ),
                      child: Text(
                        role,
                        style: const TextStyle(
                          color: AppTheme.accentGold,
                          fontWeight: FontWeight.bold,
                          fontSize: 10,
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                      decoration: BoxDecoration(
                        color: Colors.white.withAlpha(20),
                        borderRadius: BorderRadius.circular(6),
                      ),
                      child: Row(
                        children: [
                          Container(
                            width: 6,
                            height: 6,
                            decoration: const BoxDecoration(
                              color: Colors.greenAccent,
                              shape: BoxShape.circle,
                            ),
                          ),
                          const SizedBox(width: 5),
                          Text(
                            loc.get('admin_system_connected'),
                            style: const TextStyle(
                              color: Colors.white,
                              fontSize: 10,
                              fontWeight: FontWeight.w500,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildSectionHeader({
    required IconData icon,
    required String title,
    required Color color,
    required ColorScheme colorScheme,
  }) {
    return Row(
      children: [
        Container(
          padding: const EdgeInsets.all(6),
          decoration: BoxDecoration(
            color: color.withAlpha(30),
            shape: BoxShape.circle,
          ),
          child: Icon(icon, size: 16, color: color),
        ),
        const SizedBox(width: 8),
        Text(
          title,
          style: TextStyle(
            fontSize: 14,
            fontWeight: FontWeight.bold,
            color: colorScheme.onSurface,
          ),
        ),
      ],
    );
  }

  Widget _buildModuleCard({
    required BuildContext context,
    required String title,
    required String subtitle,
    required IconData icon,
    required Color color,
    required String badgeText,
    required Color badgeColor,
    required VoidCallback onTap,
    required ColorScheme colorScheme,
    required bool isDark,
  }) {
    final isRtl = Directionality.of(context) == TextDirection.rtl;
    return Container(
      margin: const EdgeInsets.only(bottom: 8),
      decoration: BoxDecoration(
        color: isDark ? colorScheme.surface : Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: colorScheme.outlineVariant.withAlpha(90),
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withAlpha(isDark ? 50 : 8),
            blurRadius: 6,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(14),
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
            child: Row(
              children: [
                Container(
                  padding: const EdgeInsets.all(9),
                  decoration: BoxDecoration(
                    color: color.withAlpha(30),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Icon(icon, size: 22, color: color),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        title,
                        style: TextStyle(
                          fontSize: 13.5,
                          fontWeight: FontWeight.bold,
                          color: colorScheme.onSurface,
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        subtitle,
                        style: TextStyle(
                          fontSize: 11.5,
                          height: 1.3,
                          color: colorScheme.onSurfaceVariant,
                        ),
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 8),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                    color: badgeColor.withAlpha(25),
                    borderRadius: BorderRadius.circular(6),
                    border: Border.all(color: badgeColor.withAlpha(70)),
                  ),
                  child: Text(
                    badgeText,
                    style: TextStyle(
                      fontSize: 10,
                      fontWeight: FontWeight.bold,
                      color: badgeColor,
                    ),
                  ),
                ),
                const SizedBox(width: 6),
                Icon(
                  isRtl ? Icons.chevron_left_rounded : Icons.chevron_right_rounded,
                  size: 20,
                  color: colorScheme.onSurfaceVariant,
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildPreferencesCard(
    BuildContext context,
    AppLocalizations loc,
    ColorScheme colorScheme,
    bool isDark,
  ) {
    final locController = LocalizationScope.of(context);
    final themeController = ThemeScope.of(context);

    return Container(
      decoration: BoxDecoration(
        color: isDark ? colorScheme.surface : Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: colorScheme.outlineVariant.withAlpha(90)),
      ),
      child: Column(
        children: [
          // Language selector tile
          ListTile(
            dense: true,
            leading: const Icon(Icons.language_rounded, color: AppTheme.accentGold, size: 22),
            title: Text(
              loc.get('language_setting_title'),
              style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13),
            ),
            subtitle: Text(
              locController.language.label,
              style: TextStyle(fontSize: 11, color: colorScheme.primary, fontWeight: FontWeight.bold),
            ),
            trailing: const Icon(Icons.swap_horiz_rounded, size: 20),
            onTap: () => _showLanguageModal(context, locController, loc),
          ),
          Divider(height: 1, color: colorScheme.outlineVariant.withAlpha(60)),
          // Theme mode toggle tile
          ListTile(
            dense: true,
            leading: Icon(
              isDark ? Icons.dark_mode_rounded : Icons.light_mode_rounded,
              color: AppTheme.accentGold,
              size: 22,
            ),
            title: Text(
              loc.get('theme_setting_title'),
              style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13),
            ),
            subtitle: Text(
              isDark ? loc.get('theme_dark') : loc.get('theme_light'),
              style: TextStyle(fontSize: 11, color: colorScheme.onSurfaceVariant),
            ),
            trailing: Switch(
              value: isDark,
              activeThumbColor: AppTheme.accentGold,
              onChanged: (_) => themeController.toggleTheme(),
            ),
          ),
        ],
      ),
    );
  }

  void _showLanguageModal(
    BuildContext context,
    InabaLocalizationController controller,
    AppLocalizations loc,
  ) {
    showModalBottomSheet(
      context: context,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) {
        return SafeArea(
          child: Padding(
            padding: const EdgeInsets.symmetric(vertical: 16),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  loc.get('choose_language_title'),
                  style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
                ),
                const SizedBox(height: 12),
                ...AppLanguage.values.map((lang) {
                  final isSelected = controller.language == lang;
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
                      controller.switchLanguage(lang);
                      Navigator.pop(ctx);
                    },
                  );
                }),
              ],
            ),
          ),
        );
      },
    );
  }

  Widget _buildReferenceTile({
    required BuildContext context,
    required String title,
    required IconData icon,
    required VoidCallback onTap,
    required ColorScheme colorScheme,
    required bool isDark,
  }) {
    final isRtl = Directionality.of(context) == TextDirection.rtl;
    return Container(
      margin: const EdgeInsets.only(bottom: 6),
      decoration: BoxDecoration(
        color: isDark ? colorScheme.surface : Colors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: colorScheme.outlineVariant.withAlpha(75),
        ),
      ),
      child: Material(
        color: Colors.transparent,
        child: ListTile(
          dense: true,
          leading: Icon(icon, size: 20, color: colorScheme.primary),
          title: Text(
            title,
            style: TextStyle(
              fontSize: 13,
              fontWeight: FontWeight.w600,
              color: colorScheme.onSurface,
            ),
          ),
          trailing: Icon(
            isRtl ? Icons.chevron_left_rounded : Icons.chevron_right_rounded,
            size: 18,
          ),
          onTap: onTap,
        ),
      ),
    );
  }
}
