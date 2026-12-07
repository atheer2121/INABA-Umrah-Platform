import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../../core/constants/status_constants.dart';
import '../models/requester_dashboard_model.dart';
import '../utils/requester_formatters.dart';

/// Recent Requests Section for Requester Home Dashboard (Section 8)
///
/// Features:
/// - Section header: "أحدث الطلبات" with action "عرض جميع الطلبات"
/// - Premium white request cards with soft rounded corners and subtle shadows
/// - Right-aligned Arabic typography, canonical colored status badges
/// - Displays request reference number, beneficiary name, condition, date
/// - Soft pill-shaped "عرض التفاصيل" action button
/// - Connects to [onTapRequest] for the request details view
/// - Dignified, reassuring empty state
class RequesterRecentRequests extends StatelessWidget {
  final List<DashboardRecentRequestItem> requests;
  final VoidCallback onSeeAll;
  final void Function(int requestId)? onTapRequest;

  const RequesterRecentRequests({
    super.key,
    required this.requests,
    required this.onSeeAll,
    this.onTapRequest,
  });

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;
    final isDark = theme.brightness == Brightness.dark;
    final isRtl = Directionality.of(context) == TextDirection.rtl;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        // -----------------------------------------------------------------
        // SECTION HEADER: "أحدث الطلبات" & "عرض جميع الطلبات"
        // -----------------------------------------------------------------
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 4.0, vertical: 4.0),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                loc.get('req_recent_title'),
                style: TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.bold,
                  color: isDark ? AppTheme.darkTextMain : colorScheme.onSurface,
                  letterSpacing: -0.2,
                ),
              ),
              if (requests.isNotEmpty)
                TextButton(
                  onPressed: onSeeAll,
                  style: TextButton.styleFrom(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                    visualDensity: VisualDensity.compact,
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Text(
                        loc.get('req_stats_view_all'),
                        style: TextStyle(
                          fontSize: 12.5,
                          fontWeight: FontWeight.bold,
                          color: isDark ? AppTheme.accentGold : colorScheme.primary,
                        ),
                      ),
                      const SizedBox(width: 4),
                      Icon(
                        isRtl ? Icons.chevron_left_rounded : Icons.chevron_right_rounded,
                        size: 16,
                        color: isDark ? AppTheme.accentGold : colorScheme.primary,
                      ),
                    ],
                  ),
                ),
            ],
          ),
        ),
        const SizedBox(height: 8),

        // -----------------------------------------------------------------
        // LIST OR EMPTY STATE
        // -----------------------------------------------------------------
        if (requests.isEmpty)
          Container(
            padding: const EdgeInsets.symmetric(vertical: 28, horizontal: 20),
            decoration: BoxDecoration(
              color: isDark ? AppTheme.darkBgCard : Colors.white,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(
                color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
                width: 1,
              ),
              boxShadow: const [
                BoxShadow(
                  color: Colors.black12,
                  blurRadius: 6,
                  offset: Offset(0, 2),
                ),
              ],
            ),
            child: Column(
              children: [
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: colorScheme.primary.withValues(alpha: 0.08),
                    shape: BoxShape.circle,
                  ),
                  child: Icon(
                    Icons.assignment_late_outlined,
                    size: 32,
                    color: isDark ? AppTheme.accentGold : colorScheme.primary,
                  ),
                ),
                const SizedBox(height: 12),
                Text(
                  loc.get('req_empty_requests'),
                  style: TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.bold,
                    color: isDark ? AppTheme.darkTextMain : colorScheme.onSurface,
                  ),
                  textAlign: TextAlign.center,
                ),
                const SizedBox(height: 6),
                Text(
                  loc.get('req_empty_sub'),
                  style: TextStyle(
                    fontSize: 12,
                    color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted,
                    height: 1.4,
                  ),
                  textAlign: TextAlign.center,
                ),
              ],
            ),
          )
        else
          ListView.separated(
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            itemCount: requests.length,
            separatorBuilder: (context, index) => const SizedBox(height: 12),
            itemBuilder: (context, index) {
              final item = requests[index];
              return _buildRequestCard(context, item, loc, colorScheme, isDark, isRtl);
            },
          ),
      ],
    );
  }

  Widget _buildRequestCard(
    BuildContext context,
    DashboardRecentRequestItem item,
    AppLocalizations loc,
    ColorScheme colorScheme,
    bool isDark,
    bool isRtl,
  ) {
    final status = UmrahRequestStatus.fromCode(item.currentStatus);
    final statusLabel = status.localizedName(loc);
    final statusColor = status.badgeColor;

    final conditionLabel = RequesterFormatters.formatCondition(item.beneficiaryCondition, loc);
    final displayDate = item.createdAt.isNotEmpty ? item.createdAt.split(' ').first : '';

    final cardBg = isDark ? AppTheme.darkBgCard : Colors.white;
    final cardBorder = isDark ? AppTheme.darkBorder : AppTheme.borderColor;

    return Container(
      decoration: BoxDecoration(
        color: cardBg,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: cardBorder,
          width: 1,
        ),
        boxShadow: const [
          BoxShadow(
            color: Colors.black12,
            blurRadius: 8,
            offset: Offset(0, 2),
          ),
        ],
      ),
      child: Material(
        color: Colors.transparent,
        borderRadius: BorderRadius.circular(16),
        child: InkWell(
          onTap: () => onTapRequest?.call(item.id),
          borderRadius: BorderRadius.circular(16),
          splashColor: AppTheme.accentGold.withValues(alpha: 0.1),
          highlightColor: colorScheme.primary.withValues(alpha: 0.04),
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // ---------------------------------------------------------
                // 1. Reference Number & Canonical Status Badge
                // ---------------------------------------------------------
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    // Reference Number
                    Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Icon(
                          Icons.tag,
                          size: 16,
                          color: isDark ? AppTheme.accentGold : AppTheme.primary,
                        ),
                        const SizedBox(width: 4),
                        Text(
                          item.requestNumber,
                          style: TextStyle(
                            fontWeight: FontWeight.bold,
                            fontSize: 14,
                            color: isDark ? AppTheme.accentGold : AppTheme.primary,
                            letterSpacing: 0.3,
                          ),
                        ),
                      ],
                    ),

                    // Status Badge
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                      decoration: BoxDecoration(
                        color: statusColor.withValues(alpha: 0.12),
                        borderRadius: BorderRadius.circular(20),
                        border: Border.all(
                          color: statusColor.withValues(alpha: 0.35),
                          width: 0.8,
                        ),
                      ),
                      child: Text(
                        statusLabel,
                        style: TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.bold,
                          color: statusColor,
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 12),
                Divider(
                  height: 1,
                  color: isDark ? AppTheme.darkBorder : AppTheme.borderColor.withValues(alpha: 0.8),
                ),
                const SizedBox(height: 12),

                // ---------------------------------------------------------
                // 2. Beneficiary Details Row
                // ---------------------------------------------------------
                Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.all(6),
                      decoration: BoxDecoration(
                        color: colorScheme.primary.withValues(alpha: 0.08),
                        shape: BoxShape.circle,
                      ),
                      child: Icon(
                        Icons.person_outline_rounded,
                        size: 17,
                        color: isDark ? AppTheme.accentGold : colorScheme.primary,
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        item.beneficiaryName.isNotEmpty
                            ? item.beneficiaryName
                            : loc.get('beneficiary_label'),
                        style: TextStyle(
                          fontSize: 13.5,
                          fontWeight: FontWeight.bold,
                          color: isDark ? AppTheme.darkTextMain : colorScheme.onSurface,
                        ),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                    if (conditionLabel.isNotEmpty) ...[
                      const SizedBox(width: 8),
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                        decoration: BoxDecoration(
                          color: isDark ? AppTheme.darkBgSubtle : AppTheme.bgMuted,
                          borderRadius: BorderRadius.circular(6),
                          border: Border.all(
                            color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
                            width: 0.6,
                          ),
                        ),
                        child: Text(
                          conditionLabel,
                          style: TextStyle(
                            fontSize: 11,
                            fontWeight: FontWeight.w600,
                            color: isDark ? AppTheme.darkTextSecondary : AppTheme.textSecondary,
                          ),
                        ),
                      ),
                    ],
                  ],
                ),
                const SizedBox(height: 14),

                // ---------------------------------------------------------
                // 3. Request Date & Soft Pill "عرض التفاصيل" Button
                // ---------------------------------------------------------
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    // Date
                    if (displayDate.isNotEmpty)
                      Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Icon(
                            Icons.calendar_today_outlined,
                            size: 13,
                            color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted,
                          ),
                          const SizedBox(width: 5),
                          Text(
                            displayDate,
                            style: TextStyle(
                              fontSize: 11.5,
                              color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted,
                            ),
                          ),
                        ],
                      )
                    else
                      const SizedBox.shrink(),

                    // Soft Pill-Shaped View Button
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 5),
                      decoration: BoxDecoration(
                        color: isDark
                            ? AppTheme.accentGold.withValues(alpha: 0.12)
                            : colorScheme.primary.withValues(alpha: 0.08),
                        borderRadius: BorderRadius.circular(20),
                        border: Border.all(
                          color: isDark
                              ? AppTheme.accentGold.withValues(alpha: 0.4)
                              : colorScheme.primary.withValues(alpha: 0.25),
                          width: 0.8,
                        ),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Text(
                            loc.get('btn_view_details'),
                            style: TextStyle(
                              fontSize: 11.5,
                              fontWeight: FontWeight.bold,
                              color: isDark ? AppTheme.accentGold : colorScheme.primary,
                            ),
                          ),
                          const SizedBox(width: 4),
                          Icon(
                            isRtl ? Icons.chevron_left_rounded : Icons.chevron_right_rounded,
                            size: 14,
                            color: isDark ? AppTheme.accentGold : colorScheme.primary,
                          ),
                        ],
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
