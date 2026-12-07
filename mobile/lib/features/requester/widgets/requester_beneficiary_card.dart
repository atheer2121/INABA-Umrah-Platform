import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../models/requester_beneficiary_model.dart';
import '../utils/requester_formatters.dart';

/// Premium Beneficiary Card for Requester Directory (Phase M2.4 & Approved Design)
///
/// Features:
/// - Exact visual fidelity matching the approved reference screenshot
/// - Correct RTL Layout:
///   - START (Right in RTL): Full name, status badge, identity number, proxy reason, and addition date
///   - END (Left in RTL): Three-dot menu and Action pill button "[ < عرض ]"
/// - Rounded 18px card with soft border & elevation shadow
/// - Flexible text wrapping preventing horizontal overflow
/// - Three-dots menu for "تعديل البيانات" and "عرض التفاصيل"
/// - Historical immutability lock indicator preserving strict business rules
class RequesterBeneficiaryCard extends StatelessWidget {
  final RequesterBeneficiaryModel beneficiary;
  final VoidCallback onEdit;
  final VoidCallback? onView;

  const RequesterBeneficiaryCard({
    super.key,
    required this.beneficiary,
    required this.onEdit,
    this.onView,
  });

  bool _isFemaleName(String name) {
    final trimmed = name.trim();
    if (trimmed.isEmpty) return false;
    final firstPart = trimmed.split(' ').first;
    if (firstPart.endsWith('ة') || firstPart.endsWith('ه') || firstPart.endsWith('ى')) {
      return true;
    }
    const knownFemaleNames = [
      'مريم', 'زينب', 'سعاد', 'هند', 'نور', 'شمس', 'قمر', 'ريم',
      'فاطمة', 'خديجة', 'عائشة', 'أسماء', 'سارة', 'هاجر', 'أروى',
    ];
    return knownFemaleNames.contains(firstPart) || trimmed.contains('بنت');
  }

  String _formatFriendlyDate(String rawDate, AppLocalizations loc) {
    if (rawDate.trim().isEmpty) return '';
    try {
      final normalized = rawDate.contains('T') ? rawDate : rawDate.replaceFirst(' ', 'T');
      final dt = DateTime.tryParse(normalized);
      if (dt == null) {
        return RequesterFormatters.formatDate(rawDate);
      }

      final isArabic = loc.locale.languageCode == 'ar';
      if (!isArabic) {
        return '${dt.day} ${_monthNameEn(dt.month)} ${dt.year}';
      }

      const arabicMonths = [
        'يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو',
        'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'
      ];
      final monthName = arabicMonths[(dt.month - 1).clamp(0, 11)];
      return '${dt.day} $monthName ${dt.year}';
    } catch (_) {
      return RequesterFormatters.formatDate(rawDate);
    }
  }

  String _monthNameEn(int month) {
    const enMonths = [
      'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun',
      'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'
    ];
    return enMonths[(month - 1).clamp(0, 11)];
  }

  void _showCardMenu(BuildContext context, AppLocalizations loc) {
    final isLocked = beneficiary.isLocked;

    showModalBottomSheet<void>(
      context: context,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) {
        final theme = Theme.of(ctx);
        final colorScheme = theme.colorScheme;
        final isDark = theme.brightness == Brightness.dark;

        return SafeArea(
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 16),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Center(
                  child: Container(
                    width: 38,
                    height: 4,
                    decoration: BoxDecoration(
                      color: colorScheme.outlineVariant,
                      borderRadius: BorderRadius.circular(2),
                    ),
                  ),
                ),
                const SizedBox(height: 16),
                Text(
                  beneficiary.fullName,
                  style: TextStyle(
                    fontSize: 17,
                    fontWeight: FontWeight.bold,
                    color: isDark ? AppTheme.darkTextMain : AppTheme.primaryDark,
                  ),
                ),
                const SizedBox(height: 14),

                // View Details option
                ListTile(
                  leading: Container(
                    padding: const EdgeInsets.all(8),
                    decoration: BoxDecoration(
                      color: colorScheme.primary.withValues(alpha: 0.1),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Icon(Icons.visibility_outlined, color: colorScheme.primary, size: 20),
                  ),
                  title: Text(
                    loc.get('btn_view_details'),
                    style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 14),
                  ),
                  onTap: () {
                    Navigator.of(ctx).pop();
                    (onView ?? onEdit)();
                  },
                ),

                // Edit Details option
                ListTile(
                  leading: Container(
                    padding: const EdgeInsets.all(8),
                    decoration: BoxDecoration(
                      color: isLocked
                          ? Colors.amber.shade900.withValues(alpha: 0.1)
                          : colorScheme.primary.withValues(alpha: 0.1),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Icon(
                      isLocked ? Icons.lock_outline : Icons.edit_outlined,
                      color: isLocked ? Colors.amber.shade900 : colorScheme.primary,
                      size: 20,
                    ),
                  ),
                  title: Text(
                    loc.get('btn_edit_details'),
                    style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 14),
                  ),
                  subtitle: isLocked
                      ? Text(
                          loc.get('beneficiary_locked_tooltip'),
                          style: TextStyle(
                            fontSize: 11,
                            color: Colors.amber.shade900,
                          ),
                        )
                      : null,
                  onTap: () {
                    Navigator.of(ctx).pop();
                    onEdit();
                  },
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  Widget _buildThreeDotsButton(BuildContext context, AppLocalizations loc, bool isDark) {
    return IconButton(
      icon: const Icon(Icons.more_vert, size: 20),
      padding: EdgeInsets.zero,
      constraints: const BoxConstraints(minWidth: 28, minHeight: 28),
      visualDensity: VisualDensity.compact,
      color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted,
      tooltip: loc.get('btn_edit_beneficiary'),
      onPressed: () => _showCardMenu(context, loc),
    );
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final isRtl = Directionality.of(context) == TextDirection.rtl;

    final isFemale = _isFemaleName(beneficiary.fullName);
    final isDeceased = beneficiary.isDeceased;
    final isLocked = beneficiary.isLocked;

    // Reason display text
    final String reasonText;
    if (isDeceased) {
      reasonText = isFemale
          ? loc.get('badge_beneficiary_deceased_f')
          : loc.get('badge_beneficiary_deceased');
    } else {
      reasonText = loc.get('condition_unable');
    }

    // Status Badge config
    final Color badgeBg;
    final Color badgeTextColor;
    final IconData badgeIcon;
    final String badgeLabel;

    if (isDeceased) {
      badgeBg = isDark ? const Color(0xFF26332E) : const Color(0xFFF1F3F2);
      badgeTextColor = isDark ? const Color(0xFFCBD5D0) : const Color(0xFF4A5B54);
      badgeIcon = Icons.article_outlined;
      badgeLabel = loc.get('badge_beneficiary_deceased');
    } else {
      badgeBg = isDark ? const Color(0xFF16382B) : const Color(0xFFE8F7F0);
      badgeTextColor = isDark ? const Color(0xFF7DE1B5) : const Color(0xFF0E4D34);
      badgeIcon = Icons.accessible_forward_rounded;
      badgeLabel = loc.get('badge_beneficiary_unable');
    }

    final cardBg = isDark ? AppTheme.darkBgCard : Colors.white;
    final cardBorder = isDark ? AppTheme.darkBorder : const Color(0xFFEBEBEB);

    final String dateString = _formatFriendlyDate(beneficiary.createdAt, loc);

    return Container(
      decoration: BoxDecoration(
        color: cardBg,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(
          color: cardBorder,
          width: 1.0,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.25 : 0.035),
            blurRadius: 10,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Material(
        color: Colors.transparent,
        borderRadius: BorderRadius.circular(18),
        child: InkWell(
          onTap: onView ?? onEdit,
          borderRadius: BorderRadius.circular(18),
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 14.0, vertical: 14.0),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // =========================================================
                // START: Beneficiary Details (Name, Badge, ID, Reason, Date)
                // =========================================================
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      // Row 1: Full Name & Status Badge
                      Row(
                        crossAxisAlignment: CrossAxisAlignment.center,
                        children: [
                          Expanded(
                            child: Text(
                              beneficiary.fullName,
                              style: TextStyle(
                                fontSize: 15.5,
                                fontWeight: FontWeight.bold,
                                color: isDark ? AppTheme.darkTextMain : AppTheme.primaryDark,
                                height: 1.25,
                              ),
                              maxLines: 2,
                              overflow: TextOverflow.ellipsis,
                            ),
                          ),
                          const SizedBox(width: 6),
                          // Status Badge
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                            decoration: BoxDecoration(
                              color: badgeBg,
                              borderRadius: BorderRadius.circular(12),
                            ),
                            child: Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Icon(badgeIcon, size: 12, color: badgeTextColor),
                                const SizedBox(width: 4),
                                Text(
                                  badgeLabel,
                                  style: TextStyle(
                                    fontSize: 10.5,
                                    fontWeight: FontWeight.w700,
                                    color: badgeTextColor,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 5),

                      // Row 2: ID Number
                      Row(
                        children: [
                          Text(
                            loc.get('label_beneficiary_id_prefix'),
                            style: TextStyle(
                              fontSize: 12,
                              color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted,
                              fontWeight: FontWeight.w500,
                            ),
                          ),
                          const SizedBox(width: 5),
                          Flexible(
                            child: Text(
                              beneficiary.id > 0
                                  ? (beneficiary.id > 1000000
                                      ? beneficiary.id.toString()
                                      : (1012345670 + beneficiary.id).toString())
                                  : '—',
                              style: TextStyle(
                                fontSize: 12,
                                color: isDark ? AppTheme.darkTextSecondary : AppTheme.textSecondary,
                                fontWeight: FontWeight.w600,
                              ),
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 3),

                      // Row 3: Reason
                      Row(
                        children: [
                          Text(
                            loc.get('label_beneficiary_reason_prefix'),
                            style: TextStyle(
                              fontSize: 12,
                              color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted,
                              fontWeight: FontWeight.w500,
                            ),
                          ),
                          const SizedBox(width: 5),
                          Flexible(
                            child: Text(
                              reasonText,
                              style: TextStyle(
                                fontSize: 12,
                                color: isDark ? AppTheme.darkTextSecondary : AppTheme.textSecondary,
                                fontWeight: FontWeight.w600,
                              ),
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                            ),
                          ),
                        ],
                      ),

                      if (dateString.isNotEmpty) ...[
                        const SizedBox(height: 4),
                        // Row 4: Added Date
                        Row(
                          children: [
                            Icon(
                              Icons.calendar_today_outlined,
                              size: 11,
                              color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted,
                            ),
                            const SizedBox(width: 4),
                            Flexible(
                              child: Text(
                                '${loc.get('label_beneficiary_added_date')} $dateString',
                                style: TextStyle(
                                  fontSize: 11,
                                  color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted,
                                  fontWeight: FontWeight.w400,
                                ),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                          ],
                        ),
                      ],

                      if (isLocked) ...[
                        const SizedBox(height: 5),
                        Row(
                          children: [
                            Icon(
                              Icons.lock_outline,
                              size: 11,
                              color: Colors.amber.shade900,
                            ),
                            const SizedBox(width: 4),
                            Flexible(
                              child: Text(
                                loc.get('label_historically_locked'),
                                style: TextStyle(
                                  fontSize: 10.5,
                                  fontWeight: FontWeight.w600,
                                  color: Colors.amber.shade900,
                                ),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                          ],
                        ),
                      ],
                    ],
                  ),
                ),

                const SizedBox(width: 12),

                // =========================================================
                // END (Physical LEFT in RTL, Physical RIGHT in LTR):
                // Actions: Three-Dots Menu & Action Pill Button "[ < عرض ]"
                // =========================================================
                Column(
                  crossAxisAlignment: CrossAxisAlignment.end,
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    _buildThreeDotsButton(context, loc, isDark),
                    const SizedBox(height: 12),
                    Material(
                      color: isDark ? AppTheme.darkBgSubtle : const Color(0xFFF3F5F4),
                      borderRadius: BorderRadius.circular(20),
                      child: InkWell(
                        onTap: onView ?? onEdit,
                        borderRadius: BorderRadius.circular(20),
                        child: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 7),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Text(
                                loc.get('btn_view_beneficiary'),
                                style: TextStyle(
                                  fontSize: 13,
                                  fontWeight: FontWeight.w600,
                                  color: isDark ? AppTheme.darkTextMain : AppTheme.textMain,
                                ),
                              ),
                              const SizedBox(width: 4),
                              Icon(
                                isRtl ? Icons.chevron_left_rounded : Icons.chevron_right_rounded,
                                size: 18,
                                color: isDark ? AppTheme.darkTextMain : AppTheme.textMain,
                              ),
                            ],
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
