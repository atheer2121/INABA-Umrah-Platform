import 'package:flutter/material.dart';
import '../../../app/theme/app_theme.dart';

/// Data model representing a Quick Help Category item
class SupportCategoryItem {
  final String id;
  final IconData icon;
  final Color iconColor;
  final Color bgColor;
  final String titleKey;
  final String descKey;
  final List<int> relatedFaqIds;

  const SupportCategoryItem({
    required this.id,
    required this.icon,
    required this.iconColor,
    required this.bgColor,
    required this.titleKey,
    required this.descKey,
    required this.relatedFaqIds,
  });
}

/// Category Card for the 2-Column Quick Help Grid (Section 7)
///
/// Features:
/// - Exactly two equal-width cards per row
/// - Premium squircle icon container with themed pastel tint
/// - RTL-aware layout:
///   - RIGHT: Themed Icon
///   - CENTER: Topic Title & Short Description
///   - LEFT: Directional chevron indicator
/// - 16px rounded corners, soft shadow, subtle border
/// - Natural multi-line text wrapping without clipping
class RequesterSupportCategoryCard extends StatelessWidget {
  final SupportCategoryItem item;
  final String title;
  final String description;
  final VoidCallback onTap;

  const RequesterSupportCategoryCard({
    super.key,
    required this.item,
    required this.title,
    required this.description,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final isRtl = Directionality.of(context) == TextDirection.rtl;

    final cardBg = isDark ? AppTheme.darkBgCard : Colors.white;
    final cardBorder = isDark ? AppTheme.darkBorder : const Color(0xFFEBEBEB);

    return Container(
      decoration: BoxDecoration(
        color: cardBg,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: cardBorder,
          width: 1.0,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.25 : 0.035),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Material(
        color: Colors.transparent,
        borderRadius: BorderRadius.circular(16),
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(16),
          splashColor: item.iconColor.withValues(alpha: 0.1),
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 10.0, vertical: 12.0),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.center,
              children: [
                // Squircle Themed Icon (Physical RIGHT in RTL, Physical LEFT in LTR)
                Container(
                  width: 44,
                  height: 44,
                  decoration: BoxDecoration(
                    color: isDark ? item.bgColor.withValues(alpha: 0.18) : item.bgColor,
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(
                      color: item.iconColor.withValues(alpha: isDark ? 0.35 : 0.22),
                      width: 1.0,
                    ),
                  ),
                  child: Center(
                    child: Icon(
                      item.icon,
                      size: 22,
                      color: isDark ? item.iconColor.withValues(alpha: 0.95) : item.iconColor,
                    ),
                  ),
                ),

                const SizedBox(width: 8),

                // Center Content: Title & Description
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      Text(
                        title,
                        style: TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.bold,
                          color: isDark ? AppTheme.darkTextMain : AppTheme.primaryDark,
                          height: 1.25,
                        ),
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                      ),
                      const SizedBox(height: 3),
                      Text(
                        description,
                        style: TextStyle(
                          fontSize: 10.5,
                          fontWeight: FontWeight.w400,
                          color: isDark ? AppTheme.darkTextMuted : const Color(0xFF73847C),
                          height: 1.3,
                        ),
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ],
                  ),
                ),

                const SizedBox(width: 8),

                // Directional Action Indicator (Physical LEFT in RTL, Physical RIGHT in LTR)
                Container(
                  width: 26,
                  height: 26,
                  decoration: BoxDecoration(
                    color: isDark ? AppTheme.darkBgSubtle : const Color(0xFFF4F6F5),
                    shape: BoxShape.circle,
                  ),
                  child: Center(
                    child: Icon(
                      isRtl ? Icons.chevron_left_rounded : Icons.chevron_right_rounded,
                      size: 16,
                      color: isDark ? AppTheme.darkTextMuted : const Color(0xFF6B7A73),
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
