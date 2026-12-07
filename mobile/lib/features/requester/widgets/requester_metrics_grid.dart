import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../models/requester_dashboard_model.dart';

/// Request Statistics Overview for Requester Dashboard (Section 7)
///
/// Features:
/// - Section header: "نظرة عامة على طلباتك" with action "عرض جميع الطلبات"
/// - 4 statistics cards with exact approved color palettes:
///   1. Total Requests: Neutral silver-gray card
///   2. Active Requests: Soft mint-green card
///   3. Completed Requests: Soft jade-green card
///   4. Requires Action: Soft warm-gold card
/// - Strictly bound to live counts from [RequesterCounts]
class RequesterMetricsGrid extends StatelessWidget {
  final RequesterCounts counts;
  final VoidCallback? onViewAll;

  const RequesterMetricsGrid({
    super.key,
    required this.counts,
    this.onViewAll,
  });

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;
    final isDark = theme.brightness == Brightness.dark;
    final isRtl = Directionality.of(context) == TextDirection.rtl;

    // 1. Total Requests: Neutral Silver-Gray
    final totalCard = _MetricCardConfig(
      title: loc.get('req_metric_total'),
      count: counts.total,
      icon: Icons.all_inbox_rounded,
      iconColor: isDark ? const Color(0xFF94A3B8) : const Color(0xFF475569),
      countColor: isDark ? Colors.white : const Color(0xFF1E293B),
      bgColor: isDark ? const Color(0xFF1E293B) : const Color(0xFFF1F5F9),
      borderColor: isDark ? const Color(0xFF334155) : const Color(0xFFE2E8F0),
      iconBadgeBg: isDark ? const Color(0xFF334155) : const Color(0xFFE2E8F0),
    );

    // 2. Active Requests: Soft Mint-Green
    final activeCard = _MetricCardConfig(
      title: loc.get('req_metric_active'),
      count: counts.active,
      icon: Icons.hourglass_top_rounded,
      iconColor: isDark ? const Color(0xFF34D399) : const Color(0xFF059669),
      countColor: isDark ? const Color(0xFF6EE7B7) : const Color(0xFF065F46),
      bgColor: isDark ? const Color(0xFF064E3B).withValues(alpha: 0.35) : const Color(0xFFECFDF5),
      borderColor: isDark ? const Color(0xFF047857) : const Color(0xFFA7F3D0),
      iconBadgeBg: isDark ? const Color(0xFF065F46) : const Color(0xFFD1FAE5),
    );

    // 3. Completed Requests: Soft Jade-Green
    final completedCard = _MetricCardConfig(
      title: loc.get('req_metric_completed'),
      count: counts.completed,
      icon: Icons.check_circle_outline_rounded,
      iconColor: isDark ? const Color(0xFF34D399) : const Color(0xFF0E4D34),
      countColor: isDark ? const Color(0xFFA7F3D0) : const Color(0xFF0E4D34),
      bgColor: isDark ? const Color(0xFF064E3B).withValues(alpha: 0.55) : const Color(0xFFD1FAE5),
      borderColor: isDark ? const Color(0xFF059669) : const Color(0xFF6EE7B7),
      iconBadgeBg: isDark ? const Color(0xFF047857) : const Color(0xFFA7F3D0),
    );

    // 4. Requires Action: Soft Warm-Gold
    final needsActionCard = _MetricCardConfig(
      title: loc.get('req_metric_needs_action'),
      count: counts.needsUpdate,
      icon: Icons.warning_amber_rounded,
      iconColor: isDark ? const Color(0xFFFCD34D) : const Color(0xFFD97706),
      countColor: isDark ? const Color(0xFFFDE68A) : const Color(0xFF92400E),
      bgColor: isDark ? const Color(0xFF78350F).withValues(alpha: 0.35) : const Color(0xFFFEF3C7),
      borderColor: isDark ? const Color(0xFFB45309) : const Color(0xFFFDE68A),
      iconBadgeBg: isDark ? const Color(0xFF92400E) : const Color(0xFFFDE68A),
    );

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        // -----------------------------------------------------------------
        // SECTION HEADER: "نظرة عامة على طلباتك" & "عرض جميع الطلبات"
        // -----------------------------------------------------------------
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 4.0, vertical: 4.0),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                loc.get('req_stats_overview_title'),
                style: TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.bold,
                  color: isDark ? AppTheme.darkTextMain : colorScheme.onSurface,
                  letterSpacing: -0.2,
                ),
              ),
              if (onViewAll != null)
                TextButton(
                  onPressed: onViewAll,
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
        // 2x2 METRICS GRID
        // -----------------------------------------------------------------
        Row(
          children: [
            Expanded(child: _buildMetricTile(totalCard)),
            const SizedBox(width: 12),
            Expanded(child: _buildMetricTile(activeCard)),
          ],
        ),
        const SizedBox(height: 12),
        Row(
          children: [
            Expanded(child: _buildMetricTile(completedCard)),
            const SizedBox(width: 12),
            Expanded(child: _buildMetricTile(needsActionCard)),
          ],
        ),
      ],
    );
  }

  Widget _buildMetricTile(_MetricCardConfig cfg) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
      decoration: BoxDecoration(
        color: cfg.bgColor,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: cfg.borderColor,
          width: 1,
        ),
        boxShadow: const [
          BoxShadow(
            color: Colors.black12,
            blurRadius: 4,
            offset: Offset(0, 1.5),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            crossAxisAlignment: CrossAxisAlignment.center,
            children: [
              // Icon Badge
              Container(
                padding: const EdgeInsets.all(7),
                decoration: BoxDecoration(
                  color: cfg.iconBadgeBg,
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Icon(
                  cfg.icon,
                  size: 20,
                  color: cfg.iconColor,
                ),
              ),

              // Numerical Count
              Text(
                '${cfg.count}',
                style: TextStyle(
                  fontSize: 23,
                  fontWeight: FontWeight.bold,
                  color: cfg.countColor,
                  letterSpacing: -0.5,
                  height: 1.1,
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),

          // Localized Title
          Text(
            cfg.title,
            style: TextStyle(
              fontSize: 12,
              fontWeight: FontWeight.w600,
              color: cfg.countColor.withValues(alpha: 0.9),
              height: 1.2,
            ),
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
          ),
        ],
      ),
    );
  }
}

class _MetricCardConfig {
  final String title;
  final int count;
  final IconData icon;
  final Color iconColor;
  final Color countColor;
  final Color bgColor;
  final Color borderColor;
  final Color iconBadgeBg;

  const _MetricCardConfig({
    required this.title,
    required this.count,
    required this.icon,
    required this.iconColor,
    required this.countColor,
    required this.bgColor,
    required this.borderColor,
    required this.iconBadgeBg,
  });
}
