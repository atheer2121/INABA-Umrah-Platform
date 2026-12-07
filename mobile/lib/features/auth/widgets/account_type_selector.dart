import 'package:flutter/material.dart';

import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';

/// Premium two-option Account Type selector for INABA Registration.
///
/// Options:
/// 1. Service Requester (طالب خدمة) — applyPerformer = false
/// 2. Umrah Performer (مؤدي عمرة) — applyPerformer = true
class AccountTypeSelector extends StatelessWidget {
  final bool isPerformer;
  final ValueChanged<bool> onTypeChanged;

  const AccountTypeSelector({
    super.key,
    required this.isPerformer,
    required this.onTypeChanged,
  });

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Icon(
              Icons.badge_outlined,
              size: 18,
              color: isDark ? AppTheme.accentGold : AppTheme.primary,
            ),
            const SizedBox(width: 8),
            Text(
              loc.get('account_type_title'),
              style: TextStyle(
                fontSize: 14,
                fontWeight: FontWeight.bold,
                color: isDark ? AppTheme.darkTextMain : AppTheme.primaryDark,
              ),
            ),
          ],
        ),
        const SizedBox(height: 10),
        Row(
          children: [
            // Option 1: Service Requester (طالب خدمة)
            Expanded(
              child: _buildOptionCard(
                context: context,
                title: loc.get('account_type_requester'),
                description: loc.get('account_type_requester_desc'),
                icon: Icons.handshake_outlined,
                isSelected: !isPerformer,
                onTap: () => onTypeChanged(false),
                isDark: isDark,
              ),
            ),
            const SizedBox(width: 12),
            // Option 2: Umrah Performer (مؤدي عمرة)
            Expanded(
              child: _buildOptionCard(
                context: context,
                title: loc.get('account_type_performer'),
                description: loc.get('account_type_performer_desc'),
                icon: Icons.verified_user_outlined,
                isSelected: isPerformer,
                onTap: () => onTypeChanged(true),
                isDark: isDark,
              ),
            ),
          ],
        ),
      ],
    );
  }

  Widget _buildOptionCard({
    required BuildContext context,
    required String title,
    required String description,
    required IconData icon,
    required bool isSelected,
    required VoidCallback onTap,
    required bool isDark,
  }) {
    final selectedBg = isDark
        ? AppTheme.accentGold.withValues(alpha: 0.16)
        : AppTheme.primarySubtle;

    final unselectedBg = isDark
        ? const Color(0xFF192A24)
        : const Color(0xFFFBF9F5);

    final borderColor = isSelected
        ? (isDark ? AppTheme.accentGold : AppTheme.primary)
        : (isDark ? const Color(0xFF2B443A) : const Color(0xFFE5DFD4));

    return Semantics(
      button: true,
      selected: isSelected,
      label: '$title, $description',
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(16),
          child: AnimatedContainer(
            duration: const Duration(milliseconds: 200),
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 14),
            decoration: BoxDecoration(
              color: isSelected ? selectedBg : unselectedBg,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(
                color: borderColor,
                width: isSelected ? 1.8 : 1.2,
              ),
              boxShadow: isSelected
                  ? [
                      BoxShadow(
                        color: (isDark ? AppTheme.accentGold : AppTheme.primary)
                            .withValues(alpha: 0.12),
                        blurRadius: 8,
                        offset: const Offset(0, 2),
                      ),
                    ]
                  : null,
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Container(
                      padding: const EdgeInsets.all(7),
                      decoration: BoxDecoration(
                        color: isSelected
                            ? (isDark
                                ? AppTheme.accentGold.withValues(alpha: 0.25)
                                : AppTheme.primary.withValues(alpha: 0.15))
                            : (isDark
                                ? Colors.white.withValues(alpha: 0.05)
                                : Colors.black.withValues(alpha: 0.04)),
                        shape: BoxShape.circle,
                      ),
                      child: Icon(
                        icon,
                        size: 18,
                        color: isSelected
                            ? (isDark ? AppTheme.accentGold : AppTheme.primary)
                            : (isDark ? AppTheme.darkTextMuted : AppTheme.textMuted),
                      ),
                    ),
                    Icon(
                      isSelected
                          ? Icons.check_circle_rounded
                          : Icons.radio_button_unchecked_rounded,
                      size: 20,
                      color: isSelected
                          ? (isDark ? AppTheme.accentGold : AppTheme.primary)
                          : (isDark ? AppTheme.darkBorder : AppTheme.borderColor),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                Text(
                  title,
                  style: TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.bold,
                    color: isSelected
                        ? (isDark ? AppTheme.accentGold : AppTheme.primaryDark)
                        : (isDark ? AppTheme.darkTextMain : AppTheme.textMain),
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  description,
                  style: TextStyle(
                    fontSize: 11,
                    height: 1.35,
                    color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted,
                  ),
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
