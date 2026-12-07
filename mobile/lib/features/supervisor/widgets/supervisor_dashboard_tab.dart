import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../models/supervisor_dashboard_model.dart';
import '../services/supervisor_service.dart';
import '../utils/supervisor_formatters.dart';

/// Tab 1: Supervisor Operational Dashboard (الرئيسية)
class SupervisorDashboardTab extends StatefulWidget {
  final SupervisorService service;
  final Function(int tabIndex)? onNavigateTab;

  const SupervisorDashboardTab({
    super.key,
    required this.service,
    this.onNavigateTab,
  });

  @override
  State<SupervisorDashboardTab> createState() => SupervisorDashboardTabState();
}

class SupervisorDashboardTabState extends State<SupervisorDashboardTab> {
  bool _isLoading = true;
  String? _errorMessage;
  SupervisorDashboardData? _data;

  @override
  void initState() {
    super.initState();
    loadDashboard();
  }

  Future<void> loadDashboard() async {
    if (!mounted) return;
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final res = await widget.service.getDashboardData();
      if (!mounted) return;
      setState(() {
        _data = res;
        _isLoading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _errorMessage = e.toString();
        _isLoading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final colorScheme = theme.colorScheme;

    if (_isLoading) {
      return const Center(
        child: CircularProgressIndicator(color: AppTheme.accentGold),
      );
    }

    if (_errorMessage != null) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(Icons.error_outline_rounded, color: Colors.red, size: 52),
              const SizedBox(height: 14),
              Text(
                _errorMessage!,
                textAlign: TextAlign.center,
                style: const TextStyle(fontSize: 14),
              ),
              const SizedBox(height: 18),
              ElevatedButton.icon(
                style: ElevatedButton.styleFrom(
                  backgroundColor: AppTheme.primary,
                  foregroundColor: Colors.white,
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 12),
                ),
                onPressed: loadDashboard,
                icon: const Icon(Icons.refresh_rounded),
                label: Text(loc.get('retry')),
              ),
            ],
          ),
        ),
      );
    }

    final data = _data!;
    final metrics = data.metrics;
    final queue = data.priorityQueue;
    final activity = data.recentActivity;

    return RefreshIndicator(
      color: AppTheme.accentGold,
      onRefresh: loadDashboard,
      child: SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // 1. Supervisor Welcome Hero
            _buildWelcomeHero(context, loc, isDark),
            const SizedBox(height: 18),

            // 2. Operational Metrics (2x2 Grid)
            _buildMetricsGrid(context, metrics, loc, isDark, colorScheme),
            const SizedBox(height: 22),

            // 3. Priority Review Queue
            _buildSectionHeader(
              title: loc.get('supervisor_priority_queue'),
              count: queue.length,
              icon: Icons.fact_check_rounded,
              onViewAll: () => widget.onNavigateTab?.call(2), // Navigate to Reviews Tab (index 2)
              loc: loc,
            ),
            const SizedBox(height: 10),
            if (queue.isEmpty)
              _buildEmptyCard(
                icon: Icons.done_all_rounded,
                title: loc.get('supervisor_no_pending_reviews'),
                isDark: isDark,
              )
            else
              ...queue.take(5).map((item) => _buildQueueCard(context, item, loc, isDark, colorScheme)),

            const SizedBox(height: 22),

            // 4. Recent Oversight Activity
            _buildSectionHeader(
              title: loc.get('supervisor_recent_activity'),
              count: activity.length,
              icon: Icons.history_rounded,
              loc: loc,
            ),
            const SizedBox(height: 10),
            if (activity.isEmpty)
              _buildEmptyCard(
                icon: Icons.history_toggle_off_rounded,
                title: loc.get('supervisor_no_recent_activity'),
                isDark: isDark,
              )
            else
              ...activity.take(5).map((act) => _buildActivityCard(context, act, loc, isDark, colorScheme)),

            const SizedBox(height: 24),
          ],
        ),
      ),
    );
  }

  Widget _buildWelcomeHero(BuildContext context, AppLocalizations loc, bool isDark) {
    return Container(
      padding: const EdgeInsets.all(18),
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
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(
                  color: AppTheme.accentGold.withAlpha(40),
                  borderRadius: BorderRadius.circular(20),
                  border: Border.all(color: AppTheme.accentGold, width: 1),
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Icon(Icons.verified_user_rounded, color: AppTheme.accentGold, size: 14),
                    const SizedBox(width: 5),
                    Text(
                      loc.get('supervisor_title'),
                      style: const TextStyle(
                        color: AppTheme.accentGold,
                        fontSize: 11,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                  ],
                ),
              ),
              const Spacer(),
              const Icon(Icons.mosque_rounded, color: Colors.white30, size: 28),
            ],
          ),
          const SizedBox(height: 12),
          Text(
            loc.get('supervisor_hero_title'),
            style: const TextStyle(
              color: Colors.white,
              fontSize: 17,
              fontWeight: FontWeight.bold,
            ),
          ),
          const SizedBox(height: 5),
          Text(
            loc.get('supervisor_hero_subtitle'),
            style: const TextStyle(
              color: Colors.white70,
              fontSize: 12,
              height: 1.4,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildMetricsGrid(
    BuildContext context,
    SupervisorMetrics metrics,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    return LayoutBuilder(
      builder: (context, constraints) {
        final isWide = constraints.maxWidth >= 600;
        final crossAxisCount = isWide ? 4 : 2;
        final childAspectRatio = isWide ? 1.6 : 1.45;

        return GridView.count(
          crossAxisCount: crossAxisCount,
          crossAxisSpacing: 10,
          mainAxisSpacing: 10,
          shrinkWrap: true,
          physics: const NeverScrollableScrollPhysics(),
          childAspectRatio: childAspectRatio,
          children: [
            _buildMetricCard(
              title: loc.get('supervisor_metric_assigned'),
              count: metrics.assignedTasks,
              icon: Icons.alt_route_rounded,
              color: const Color(0xFF0E4D34),
              onTap: () => widget.onNavigateTab?.call(1), // Assignments tab
              isDark: isDark,
            ),
            _buildMetricCard(
              title: loc.get('supervisor_metric_pending_reviews'),
              count: metrics.pendingEvidenceReviews,
              icon: Icons.pending_actions_rounded,
              color: const Color(0xFFD97706),
              onTap: () => widget.onNavigateTab?.call(2), // Reviews tab
              isDark: isDark,
            ),
            _buildMetricCard(
              title: loc.get('supervisor_metric_pending_steps'),
              count: metrics.stagesAwaitingVerification,
              icon: Icons.hourglass_top_rounded,
              color: const Color(0xFF0284C7),
              onTap: () => widget.onNavigateTab?.call(2),
              isDark: isDark,
            ),
            _buildMetricCard(
              title: loc.get('supervisor_metric_completed'),
              count: metrics.completedReviews,
              icon: Icons.verified_rounded,
              color: const Color(0xFF059669),
              onTap: () => widget.onNavigateTab?.call(2),
              isDark: isDark,
            ),
          ],
        );
      },
    );
  }

  Widget _buildMetricCard({
    required String title,
    required int count,
    required IconData icon,
    required Color color,
    required VoidCallback onTap,
    required bool isDark,
  }) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(14),
      child: Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: isDark ? const Color(0xFF0F2E22) : Colors.white,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(
            color: color.withAlpha(isDark ? 60 : 40),
            width: 1.2,
          ),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withAlpha(isDark ? 40 : 10),
              blurRadius: 6,
              offset: const Offset(0, 2),
            ),
          ],
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Container(
                  padding: const EdgeInsets.all(7),
                  decoration: BoxDecoration(
                    color: color.withAlpha(30),
                    shape: BoxShape.circle,
                  ),
                  child: Icon(icon, color: color, size: 18),
                ),
                Text(
                  count.toString(),
                  style: TextStyle(
                    fontSize: 22,
                    fontWeight: FontWeight.bold,
                    color: color,
                  ),
                ),
              ],
            ),
            Text(
              title,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(
                fontSize: 11.5,
                fontWeight: FontWeight.w600,
                color: isDark ? Colors.white70 : Colors.black87,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildSectionHeader({
    required String title,
    required int count,
    required IconData icon,
    VoidCallback? onViewAll,
    required AppLocalizations loc,
  }) {
    return Row(
      children: [
        Icon(icon, size: 20, color: AppTheme.accentGold),
        const SizedBox(width: 8),
        Text(
          title,
          style: const TextStyle(fontSize: 15, fontWeight: FontWeight.bold),
        ),
        if (count > 0) ...[
          const SizedBox(width: 6),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
            decoration: BoxDecoration(
              color: AppTheme.accentGold.withAlpha(40),
              borderRadius: BorderRadius.circular(10),
            ),
            child: Text(
              '$count',
              style: const TextStyle(
                fontSize: 11,
                fontWeight: FontWeight.bold,
                color: AppTheme.accentGold,
              ),
            ),
          ),
        ],
        const Spacer(),
        if (onViewAll != null)
          TextButton(
            onPressed: onViewAll,
            child: Text(
              loc.get('all_filter'),
              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600),
            ),
          ),
      ],
    );
  }

  Widget _buildQueueCard(
    BuildContext context,
    SupervisorReviewQueueItem item,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    Color stageColor;
    switch (item.stepOrder) {
      case 1:
        stageColor = const Color(0xFF0E4D34); // Ihram
        break;
      case 2:
        stageColor = const Color(0xFFD97706); // Tawaf
        break;
      case 3:
        stageColor = const Color(0xFF0284C7); // Sa'i
        break;
      case 4:
      default:
        stageColor = const Color(0xFF7C3AED); // Halq
    }

    final stageName = loc.isAr ? item.stageNameAr : item.stageNameEn;

    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF0F2E22) : Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: colorScheme.outlineVariant.withAlpha(60)),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withAlpha(isDark ? 30 : 8),
            blurRadius: 4,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Header: Request Number & Ritual Stage Pill
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Row(
                children: [
                  const Icon(Icons.assignment_outlined, size: 16, color: AppTheme.accentGold),
                  const SizedBox(width: 5),
                  Text(
                    item.requestNumber,
                    style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
                  ),
                ],
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                  color: stageColor.withAlpha(25),
                  borderRadius: BorderRadius.circular(8),
                  border: Border.all(color: stageColor.withAlpha(80)),
                ),
                child: Text(
                  stageName.isNotEmpty ? stageName : 'Stage ${item.stepOrder}',
                  style: TextStyle(
                    fontSize: 10.5,
                    fontWeight: FontWeight.bold,
                    color: stageColor,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),

          // Performer & Beneficiary Info
          Row(
            children: [
              Container(
                width: 28,
                height: 28,
                decoration: const BoxDecoration(
                  color: AppTheme.primary,
                  shape: BoxShape.circle,
                ),
                child: ClipOval(
                  child: (item.performerAvatar != null && item.performerAvatar!.isNotEmpty)
                      ? Image.network(
                          item.performerAvatar!,
                          width: 28,
                          height: 28,
                          fit: BoxFit.cover,
                          errorBuilder: (context, error, stackTrace) => Center(
                            child: Text(
                              item.performerName.isNotEmpty
                                  ? item.performerName.characters.first.toUpperCase()
                                  : 'P',
                              style: const TextStyle(fontSize: 10, color: Colors.white, fontWeight: FontWeight.bold),
                            ),
                          ),
                        )
                      : Center(
                          child: Text(
                            item.performerName.isNotEmpty
                                ? item.performerName.characters.first.toUpperCase()
                                : 'P',
                            style: const TextStyle(fontSize: 10, color: Colors.white, fontWeight: FontWeight.bold),
                          ),
                        ),
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      item.performerName,
                      style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600),
                    ),
                    Text(
                      '${loc.get('beneficiary_name')}: ${item.beneficiaryName}',
                      style: TextStyle(fontSize: 11, color: isDark ? Colors.white60 : Colors.black54),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ],
                ),
              ),
              // Media tag
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                decoration: BoxDecoration(
                  color: colorScheme.surfaceContainerHighest,
                  borderRadius: BorderRadius.circular(6),
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(
                      item.fileType == 'video'
                          ? Icons.videocam_rounded
                          : item.fileType == 'audio'
                              ? Icons.mic_rounded
                              : Icons.image_rounded,
                      size: 13,
                      color: AppTheme.accentGold,
                    ),
                    const SizedBox(width: 3),
                    Text(
                      item.fileType.toUpperCase(),
                      style: const TextStyle(fontSize: 9.5, fontWeight: FontWeight.bold),
                    ),
                  ],
                ),
              ),
            ],
          ),

          if (item.caption.isNotEmpty) ...[
            const SizedBox(height: 6),
            Text(
              item.caption,
              style: TextStyle(fontSize: 11, fontStyle: FontStyle.italic, color: isDark ? Colors.white70 : Colors.black87),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
          ],

          const Divider(height: 16),

          // Footer: Timestamp and Inspect Button
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                SupervisorFormatters.formatDateTime(loc, item.submittedAt),
                style: TextStyle(fontSize: 10.5, color: isDark ? Colors.white38 : Colors.black38),
              ),
              InkWell(
                onTap: () => widget.onNavigateTab?.call(2), // Switch to Reviews tab
                borderRadius: BorderRadius.circular(8),
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                  decoration: BoxDecoration(
                    color: AppTheme.primary,
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      const Icon(Icons.remove_red_eye_rounded, size: 13, color: Colors.white),
                      const SizedBox(width: 4),
                      Text(
                        loc.get('supervisor_review_btn'),
                        style: const TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.bold,
                          color: Colors.white,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildActivityCard(
    BuildContext context,
    SupervisorActivityItem act,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    final isVerified = act.action == 'verified';
    final statusColor = isVerified ? const Color(0xFF059669) : const Color(0xFFDC2626);

    return Container(
      margin: const EdgeInsets.only(bottom: 8),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF0F2E22) : Colors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: colorScheme.outlineVariant.withAlpha(50)),
      ),
      child: Row(
        children: [
          Container(
            padding: const EdgeInsets.all(8),
            decoration: BoxDecoration(
              color: statusColor.withAlpha(25),
              shape: BoxShape.circle,
            ),
            child: Icon(
              isVerified ? Icons.check_circle_rounded : Icons.cancel_rounded,
              color: statusColor,
              size: 18,
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  '${act.requestNumber} • ${loc.isAr ? act.stepNameAr : act.stepNameEn}',
                  style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.bold),
                ),
                Text(
                  '${act.performerName} (${SupervisorFormatters.formatAction(loc, act.action)})',
                  style: TextStyle(fontSize: 11, color: isDark ? Colors.white60 : Colors.black54),
                ),
              ],
            ),
          ),
          Text(
            SupervisorFormatters.formatDate(loc, act.verifiedAt),
            style: TextStyle(fontSize: 10, color: isDark ? Colors.white38 : Colors.black38),
          ),
        ],
      ),
    );
  }

  Widget _buildEmptyCard({
    required IconData icon,
    required String title,
    required bool isDark,
  }) {
    return Container(
      padding: const EdgeInsets.symmetric(vertical: 24, horizontal: 16),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF0F2E22).withAlpha(120) : Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: Colors.grey.withAlpha(40)),
      ),
      child: Center(
        child: Column(
          children: [
            Icon(icon, size: 36, color: Colors.grey.shade400),
            const SizedBox(height: 8),
            Text(
              title,
              style: TextStyle(fontSize: 12.5, color: Colors.grey.shade500),
              textAlign: TextAlign.center,
            ),
          ],
        ),
      ),
    );
  }
}
