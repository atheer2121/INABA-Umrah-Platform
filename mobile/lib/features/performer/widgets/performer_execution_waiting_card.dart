import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';

/// Professional Waiting State Card displayed when an accepted Umrah assignment
/// is locked pending the administrator-approved execution date.
///
/// Features:
/// - Warm gold and deep emerald styling strictly adhering to the INABA visual identity
/// - Two distinct sub-states:
///   1. Approved Date in future: Remaining days badge, approved date, Makkah time reminder
///   2. Awaiting Admin Confirmation: Informational state awaiting administrator date approval
/// - LTR isolation for numbers and dates to ensure flawless RTL / LTR layout
class PerformerExecutionWaitingCard extends StatelessWidget {
  final String? approvedExecutionDate;
  final int? daysRemaining;
  final String? executionWaitingReason;
  final EdgeInsetsGeometry? margin;

  const PerformerExecutionWaitingCard({
    super.key,
    required this.approvedExecutionDate,
    this.daysRemaining,
    this.executionWaitingReason,
    this.margin,
  });

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;

    const goldColor = Color(0xFFC5A059);
    const deepGold = Color(0xFF9A7B38);
    final goldBg = isDark
        ? const Color(0xFF2A2415)
        : const Color(0xFFFBF7EE);
    final goldBorder = goldColor.withValues(alpha: isDark ? 0.45 : 0.4);

    final hasApprovedDate = approvedExecutionDate != null && approvedExecutionDate!.trim().isNotEmpty;

    // Remaining days badge text
    String badgeText;
    if (hasApprovedDate) {
      final days = daysRemaining;
      if (days == 0) {
        badgeText = loc.get('perf_days_remaining_today');
      } else if (days == 1) {
        badgeText = loc.get('perf_days_remaining_one');
      } else if (days != null && days > 1) {
        badgeText = loc.get('perf_days_remaining').replaceAll(':count', days.toString());
      } else {
        badgeText = approvedExecutionDate!;
      }
    } else {
      badgeText = loc.get('perf_awaiting_admin_date_confirmation');
    }

    final cardTitle = hasApprovedDate
        ? loc.get('perf_waiting_for_execution_date')
        : loc.get('perf_awaiting_admin_date_confirmation');

    final cardDesc = hasApprovedDate
        ? loc.get('perf_execution_locked_banner_desc').replaceAll(':date', approvedExecutionDate!)
        : loc.get('perf_execution_awaiting_conf_banner_desc');

    return Container(
      margin: margin ?? const EdgeInsets.symmetric(vertical: 12),
      decoration: BoxDecoration(
        color: goldBg,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: goldBorder, width: 1.2),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.25 : 0.04),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Top Row: Icon + Title + Remaining Days Badge
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Container(
                  width: 38,
                  height: 38,
                  decoration: BoxDecoration(
                    color: goldColor.withValues(alpha: 0.18),
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(color: goldColor.withValues(alpha: 0.35)),
                  ),
                  child: Icon(
                    hasApprovedDate ? Icons.lock_clock_outlined : Icons.hourglass_top_rounded,
                    color: isDark ? goldColor : deepGold,
                    size: 20,
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        cardTitle,
                        style: TextStyle(
                          fontSize: 14,
                          fontWeight: FontWeight.bold,
                          color: isDark ? Colors.amber[200] : const Color(0xFF6B5115),
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        loc.get('perf_execution_locked_banner_title'),
                        style: TextStyle(
                          fontSize: 11,
                          color: isDark ? Colors.white70 : const Color(0xFF856E3B),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),

            const SizedBox(height: 12),

            // Badge Pill (Remaining Days / Awaiting)
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
              decoration: BoxDecoration(
                color: goldColor.withValues(alpha: isDark ? 0.25 : 0.15),
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: goldColor.withValues(alpha: 0.4)),
              ),
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Icon(
                    Icons.event_available_outlined,
                    size: 14,
                    color: isDark ? goldColor : deepGold,
                  ),
                  const SizedBox(width: 6),
                  Directionality(
                    textDirection: TextDirection.ltr,
                    child: Text(
                      badgeText,
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                        color: isDark ? goldColor : deepGold,
                      ),
                    ),
                  ),
                ],
              ),
            ),

            const SizedBox(height: 10),

            // Description Body
            Text(
              cardDesc,
              style: TextStyle(
                fontSize: 12.5,
                height: 1.45,
                color: isDark ? Colors.white.withValues(alpha: 0.85) : const Color(0xFF3B2E12),
              ),
            ),

            // Target Date Highlight Row (if date is set)
            if (hasApprovedDate) ...[
              const SizedBox(height: 10),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                decoration: BoxDecoration(
                  color: isDark ? Colors.black26 : Colors.white.withValues(alpha: 0.8),
                  borderRadius: BorderRadius.circular(8),
                  border: Border.all(
                    color: isDark ? Colors.white12 : const Color(0xFFE8DCC2),
                  ),
                ),
                child: Row(
                  children: [
                    const Icon(
                      Icons.calendar_month_outlined,
                      size: 16,
                      color: AppTheme.primary,
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        loc.get('perf_approved_execution_date'),
                        style: TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
                          color: isDark ? Colors.white70 : Colors.black87,
                        ),
                      ),
                    ),
                    Directionality(
                      textDirection: TextDirection.ltr,
                      child: Text(
                        approvedExecutionDate!,
                        style: const TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.bold,
                          color: AppTheme.primary,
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
    );
  }
}
