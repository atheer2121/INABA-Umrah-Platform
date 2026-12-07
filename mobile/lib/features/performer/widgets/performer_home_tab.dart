import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../../core/auth/auth_state.dart';
import '../../../core/errors/exceptions.dart';
import '../../../core/models/user_model.dart';
import '../models/performer_dashboard_model.dart';
import '../services/performer_service.dart';
import '../utils/performer_formatters.dart';
import '../screens/performer_achievements_screen.dart';
import 'performer_assignment_details_sheet.dart';

/// Premium Performer Home Dashboard (Final Approved Production Implementation)
/// Matches authoritative visual reference with real backend data integration.
class PerformerHomeTab extends StatefulWidget {
  final ValueChanged<int> onNavigateToTab;
  final ValueChanged<int>? onUnreadCountChanged;

  const PerformerHomeTab({
    super.key,
    required this.onNavigateToTab,
    this.onUnreadCountChanged,
  });

  @override
  State<PerformerHomeTab> createState() => _PerformerHomeTabState();
}

class _PerformerHomeTabState extends State<PerformerHomeTab> {
  final PerformerService _performerService = PerformerService();
  PerformerDashboardModel? _dashboard;
  bool _isLoading = true;
  String? _errorMessage;

  @override
  void initState() {
    super.initState();
    _fetchDashboardData();
  }

  Future<void> _fetchDashboardData() async {
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final data = await _performerService.getDashboard();
      if (mounted) {
        setState(() {
          _dashboard = data;
          _isLoading = false;
        });
        widget.onUnreadCountChanged?.call(data.unreadNotificationsCount);
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _isLoading = false;
          _errorMessage = e is ApiException ? e.message : e.toString();
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final colorScheme = theme.colorScheme;
    final isRtl = loc.isAr || loc.isUr;
    final user = AuthState().currentUser;

    if (_isLoading) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(32.0),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              CircularProgressIndicator(color: colorScheme.primary),
              const SizedBox(height: 16),
              Text(
                loc.get('common_loading'),
                style: TextStyle(
                  fontSize: 13,
                  color: colorScheme.onSurfaceVariant,
                ),
              ),
            ],
          ),
        ),
      );
    }

    if (_errorMessage != null && _dashboard == null) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24.0),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Icon(Icons.cloud_off_outlined, size: 48, color: colorScheme.error),
              const SizedBox(height: 14),
              Text(
                loc.get('common_error_title'),
                style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
              ),
              const SizedBox(height: 8),
              Text(
                _errorMessage!,
                textAlign: TextAlign.center,
                style: TextStyle(fontSize: 12.5, color: colorScheme.onSurfaceVariant),
              ),
              const SizedBox(height: 18),
              ElevatedButton.icon(
                onPressed: _fetchDashboardData,
                icon: const Icon(Icons.refresh, size: 18),
                label: Text(loc.get('common_retry')),
                style: ElevatedButton.styleFrom(
                  backgroundColor: colorScheme.primary,
                  foregroundColor: Colors.white,
                ),
              ),
            ],
          ),
        ),
      );
    }

    final dashboard = _dashboard ?? PerformerDashboardModel.unprovisioned();

    return RefreshIndicator(
      onRefresh: _fetchDashboardData,
      color: colorScheme.primary,
      child: SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.symmetric(horizontal: 16.0, vertical: 12.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // -------------------------------------------------------------
            // 1. Kaaba-Themed Welcome Hero (Authorized Real Performer Greeting)
            // -------------------------------------------------------------
            _buildKaabaHeroCard(user, loc, isRtl, colorScheme),
            const SizedBox(height: 12),

            // -------------------------------------------------------------
            // 2. Performer Qualification & Operational Readiness Status Module
            // -------------------------------------------------------------
            _buildOperationalStatusModule(user, loc, isDark, colorScheme),
            const SizedBox(height: 14),

            // -------------------------------------------------------------
            // 3. Four Statistics Metric Cards Grid
            // -------------------------------------------------------------
            _buildFourMetricsGrid(dashboard.metrics, loc, isDark, colorScheme),
            const SizedBox(height: 16),

            // -------------------------------------------------------------
            // 4. Next Assignment Card (Real Beneficiary & Permitted Actions)
            // -------------------------------------------------------------
            _buildNextAssignmentSection(dashboard.nextAssignment, loc, isDark, colorScheme),
            const SizedBox(height: 16),

            // -------------------------------------------------------------
            // 5. Four Quick-Action Cards Grid
            // -------------------------------------------------------------
            _buildQuickActionsSection(loc, isDark, colorScheme),
            const SizedBox(height: 16),

            // -------------------------------------------------------------
            // 6. Recent Assignments Section (Real Backend Data)
            // -------------------------------------------------------------
            _buildRecentAssignmentsSection(dashboard.recentAssignments, loc, isDark, colorScheme),
            const SizedBox(height: 24),
          ],
        ),
      ),
    );
  }

  // =========================================================================
  // 1. Kaaba Welcome Hero Card
  // =========================================================================
  Widget _buildKaabaHeroCard(
    UserModel? user,
    AppLocalizations loc,
    bool isRtl,
    ColorScheme colorScheme,
  ) {
    final displayName = (user?.fullName.trim().isNotEmpty == true)
        ? user!.fullName.trim()
        : loc.get('role_performer');

    return Container(
      decoration: BoxDecoration(
        color: AppTheme.primaryDark,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(
          color: AppTheme.accentGold.withValues(alpha: 0.45),
          width: 1.2,
        ),
        boxShadow: [
          BoxShadow(
            color: AppTheme.primaryDark.withValues(alpha: 0.22),
            blurRadius: 14,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: ClipRRect(
        borderRadius: BorderRadius.circular(17),
        child: Stack(
          children: [
            // Kaaba Background Image
            Positioned.fill(
              child: Image.asset(
                'assets/images/inaba_landing_background.webp',
                fit: BoxFit.cover,
                alignment: isRtl ? const Alignment(-0.65, -0.06) : const Alignment(0.65, -0.06),
              ),
            ),
            // Deep Emerald Gradient Overlay
            Positioned.fill(
              child: DecoratedBox(
                decoration: BoxDecoration(
                  gradient: LinearGradient(
                    begin: isRtl ? Alignment.centerRight : Alignment.centerLeft,
                    end: isRtl ? Alignment.centerLeft : Alignment.centerRight,
                    colors: const [
                      Color(0xF807291B), // 97% midnight emerald
                      Color(0xEA0E4D34), // 92% deep emerald
                      Color(0x3007291B), // 19% light tint on Kaaba side
                    ],
                    stops: const [0.0, 0.62, 1.0],
                  ),
                ),
              ),
            ),
            // Hero Content
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // Performer Role & Verification Pill
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3.5),
                    decoration: BoxDecoration(
                      color: AppTheme.accentGold.withValues(alpha: 0.18),
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(
                        color: AppTheme.accentGold.withValues(alpha: 0.65),
                        width: 1,
                      ),
                    ),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        const Icon(
                          Icons.verified,
                          size: 13,
                          color: AppTheme.accentGold,
                        ),
                        const SizedBox(width: 5),
                        Text(
                          loc.get('perf_qualification_title'),
                          style: const TextStyle(
                            fontSize: 11,
                            fontWeight: FontWeight.bold,
                            color: AppTheme.accentGold,
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 10),

                  // Greeting Title with Shadow
                  Text(
                    '${loc.get('perf_greeting')} $displayName',
                    style: const TextStyle(
                      fontSize: 18.5,
                      fontWeight: FontWeight.bold,
                      color: Colors.white,
                      letterSpacing: -0.2,
                      shadows: [
                        Shadow(
                          color: Colors.black45,
                          blurRadius: 4,
                          offset: Offset(0, 1),
                        ),
                      ],
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                  const SizedBox(height: 4),

                  // Gold Accent Detail Rule
                  Container(
                    width: 28,
                    height: 2.2,
                    decoration: BoxDecoration(
                      color: AppTheme.accentGold,
                      borderRadius: BorderRadius.circular(2),
                    ),
                  ),
                  const SizedBox(height: 6),

                  // Supportive Prayer Subtitle
                  Text(
                    loc.get('perf_hero_subtitle'),
                    style: TextStyle(
                      fontSize: 12,
                      color: Colors.white.withValues(alpha: 0.88),
                      height: 1.35,
                    ),
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  // =========================================================================
  // 2. Performer Qualification & Operational Readiness Status Module
  // =========================================================================
  Widget _buildOperationalStatusModule(
    UserModel? user,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    final isApproved = _dashboard?.profile?.isApproved ?? false;
    final hasActiveTask = _dashboard?.nextAssignment?.isInProgress ?? false;

    final qualTitle = isApproved
        ? loc.get('perf_op_status_approved')
        : loc.get('perf_op_status_pending');
    final qualColor = isApproved ? AppTheme.accentGold : const Color(0xFFF59E0B);

    final availTitle = hasActiveTask
        ? loc.get('perf_busy_status')
        : loc.get('perf_ready_status');
    final availColor = hasActiveTask ? const Color(0xFF3B82F6) : AppTheme.statusSuccess;
    final availDesc = hasActiveTask
        ? loc.get('perf_op_busy_desc')
        : loc.get('perf_op_ready_desc');

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 13),
      decoration: BoxDecoration(
        color: isDark ? colorScheme.surface : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
          width: 1,
        ),
        boxShadow: [
          BoxShadow(
            color: colorScheme.shadow.withValues(alpha: 0.03),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          // Row 1: Approval Status & Availability Indicator
          Row(
            children: [
              Icon(
                isApproved ? Icons.verified : Icons.pending_outlined,
                size: 17,
                color: qualColor,
              ),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  qualTitle,
                  style: TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.bold,
                    color: colorScheme.onSurface,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
              // Availability Indicator Pill
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3.5),
                decoration: BoxDecoration(
                  color: availColor.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(
                    color: availColor.withValues(alpha: 0.35),
                    width: 0.8,
                  ),
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Container(
                      width: 7,
                      height: 7,
                      decoration: BoxDecoration(
                        color: availColor,
                        shape: BoxShape.circle,
                        boxShadow: [
                          BoxShadow(
                            color: availColor.withValues(alpha: 0.5),
                            blurRadius: 4,
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(width: 5),
                    Text(
                      availTitle,
                      style: TextStyle(
                        fontSize: 11,
                        fontWeight: FontWeight.bold,
                        color: availColor,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),

          // Row 2: Short Contextual Explanation
          Text(
            availDesc,
            style: TextStyle(
              fontSize: 12,
              color: colorScheme.onSurfaceVariant,
              height: 1.35,
            ),
          ),
        ],
      ),
    );
  }

  // =========================================================================
  // 3. Four Statistics Metric Cards Grid (Completed, In Progress, Accepted, Awaiting)
  // =========================================================================
  Widget _buildFourMetricsGrid(
    PerformerMetricsModel metrics,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Icon(Icons.query_stats_outlined, size: 18, color: colorScheme.secondary),
            const SizedBox(width: 6),
            Text(
              loc.get('perf_stats_heading'),
              style: TextStyle(
                fontSize: 13.5,
                fontWeight: FontWeight.bold,
                color: colorScheme.onSurface,
              ),
            ),
          ],
        ),
        const SizedBox(height: 10),
        Row(
          children: [
            // 1. Completed
            Expanded(
              child: _buildMetricTile(
                title: loc.get('perf_metric_completed'),
                count: metrics.completed,
                icon: Icons.task_alt_outlined,
                accentColor: const Color(0xFF10B981),
                bgTint: const Color(0xFF10B981).withValues(alpha: isDark ? 0.12 : 0.08),
                isDark: isDark,
                colorScheme: colorScheme,
              ),
            ),
            const SizedBox(width: 10),
            // 2. In Progress
            Expanded(
              child: _buildMetricTile(
                title: loc.get('perf_metric_in_progress'),
                count: metrics.inProgress,
                icon: Icons.directions_walk_outlined,
                accentColor: const Color(0xFF3B82F6),
                bgTint: const Color(0xFF3B82F6).withValues(alpha: isDark ? 0.12 : 0.08),
                isDark: isDark,
                colorScheme: colorScheme,
              ),
            ),
          ],
        ),
        const SizedBox(height: 10),
        Row(
          children: [
            // 3. Accepted
            Expanded(
              child: _buildMetricTile(
                title: loc.get('perf_metric_accepted'),
                count: metrics.accepted,
                icon: Icons.thumb_up_alt_outlined,
                accentColor: const Color(0xFF8B5CF6),
                bgTint: const Color(0xFF8B5CF6).withValues(alpha: isDark ? 0.12 : 0.08),
                isDark: isDark,
                colorScheme: colorScheme,
              ),
            ),
            const SizedBox(width: 10),
            // 4. Awaiting Response
            Expanded(
              child: _buildMetricTile(
                title: loc.get('perf_metric_assigned'),
                count: metrics.assigned,
                icon: Icons.hourglass_top_outlined,
                accentColor: const Color(0xFFF59E0B),
                bgTint: const Color(0xFFF59E0B).withValues(alpha: isDark ? 0.12 : 0.08),
                isDark: isDark,
                colorScheme: colorScheme,
              ),
            ),
          ],
        ),
      ],
    );
  }

  Widget _buildMetricTile({
    required String title,
    required int count,
    required IconData icon,
    required Color accentColor,
    required Color bgTint,
    required bool isDark,
    required ColorScheme colorScheme,
  }) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 13),
      decoration: BoxDecoration(
        color: isDark ? colorScheme.surface : Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
          width: 1,
        ),
        boxShadow: [
          BoxShadow(
            color: colorScheme.shadow.withValues(alpha: 0.02),
            blurRadius: 6,
            offset: const Offset(0, 2),
          ),
        ],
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
                  color: bgTint,
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Icon(icon, size: 18, color: accentColor),
              ),
              Text(
                '$count',
                style: TextStyle(
                  fontSize: 22,
                  fontWeight: FontWeight.bold,
                  color: colorScheme.onSurface,
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Text(
            title,
            style: TextStyle(
              fontSize: 12,
              fontWeight: FontWeight.w600,
              color: colorScheme.onSurfaceVariant,
            ),
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
          ),
        ],
      ),
    );
  }

  // =========================================================================
  // 4. Next Assignment Card
  // =========================================================================
  Widget _buildNextAssignmentSection(
    PerformerAssignmentItemModel? nextAssignment,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Icon(Icons.flag_outlined, size: 18, color: colorScheme.secondary),
            const SizedBox(width: 6),
            Text(
              loc.get('perf_next_assignment_title'),
              style: TextStyle(
                fontSize: 13.5,
                fontWeight: FontWeight.bold,
                color: colorScheme.onSurface,
              ),
            ),
          ],
        ),
        const SizedBox(height: 10),

        if (nextAssignment != null)
          _buildActiveAssignmentCard(nextAssignment, loc, isDark, colorScheme)
        else
          _buildNoAssignmentReadinessCard(loc, isDark, colorScheme),
      ],
    );
  }

  Widget _buildActiveAssignmentCard(
    PerformerAssignmentItemModel assignment,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    final statusColor = PerformerFormatters.statusColor(assignment.assignmentStatus);
    final statusLabel = PerformerFormatters.formatStatus(loc, assignment.assignmentStatus);
    final localizedCondition = PerformerFormatters.formatCondition(loc, assignment.beneficiaryCondition);

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: isDark ? colorScheme.surface : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: colorScheme.primary.withValues(alpha: 0.35),
          width: 1.2,
        ),
        boxShadow: [
          BoxShadow(
            color: colorScheme.primary.withValues(alpha: 0.05),
            blurRadius: 10,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          // Header: Request number & Status Pill
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                  color: colorScheme.primary.withValues(alpha: 0.08),
                  borderRadius: BorderRadius.circular(6),
                ),
                child: Text(
                  '${loc.get('perf_lbl_request')}: ${assignment.requestNumber}',
                  style: TextStyle(
                    fontSize: 11.5,
                    fontWeight: FontWeight.bold,
                    color: colorScheme.primary,
                  ),
                  textDirection: TextDirection.ltr,
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(
                  color: statusColor.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: statusColor.withValues(alpha: 0.3), width: 0.8),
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

          // Beneficiary Name & Localized Condition
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: const Color(0xFF3B82F6).withValues(alpha: 0.1),
                  shape: BoxShape.circle,
                ),
                child: const Icon(Icons.person, size: 20, color: Color(0xFF3B82F6)),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      assignment.beneficiaryName,
                      style: TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.bold,
                        color: colorScheme.onSurface,
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                    if (localizedCondition.isNotEmpty) ...[
                      const SizedBox(height: 3),
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 1.5),
                        decoration: BoxDecoration(
                          color: colorScheme.secondary.withValues(alpha: 0.1),
                          borderRadius: BorderRadius.circular(4),
                        ),
                        child: Text(
                          localizedCondition,
                          style: TextStyle(
                            fontSize: 11,
                            fontWeight: FontWeight.w600,
                            color: colorScheme.secondary,
                          ),
                        ),
                      ),
                    ],
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),

          // Location & Date Info
          Row(
            children: [
              Icon(Icons.place_outlined, size: 15, color: colorScheme.secondary),
              const SizedBox(width: 4),
              Expanded(
                child: Text(
                  assignment.city ?? loc.get('perf_makkah_location'),
                  style: TextStyle(fontSize: 12, color: colorScheme.onSurfaceVariant),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
              if (assignment.assignedAt != null) ...[
                Icon(Icons.calendar_today_outlined, size: 14, color: colorScheme.onSurfaceVariant),
                const SizedBox(width: 4),
                Text(
                  '${assignment.assignedAt!.year}-${assignment.assignedAt!.month.toString().padLeft(2, '0')}-${assignment.assignedAt!.day.toString().padLeft(2, '0')}',
                  style: TextStyle(fontSize: 11.5, color: colorScheme.onSurfaceVariant),
                  textDirection: TextDirection.ltr,
                ),
              ],
            ],
          ),
          const SizedBox(height: 14),
          const Divider(height: 1),
          const SizedBox(height: 12),

          // Permitted Action Buttons (Preserve details sheet & authorized transition)
          Row(
            children: [
              Expanded(
                child: OutlinedButton.icon(
                  onPressed: () {
                    PerformerAssignmentDetailsSheet.show(
                      context,
                      assignmentId: assignment.assignmentId,
                      onAssignmentUpdated: _fetchDashboardData,
                      onNavigateToTab: widget.onNavigateToTab,
                    );
                  },
                  icon: const Icon(Icons.visibility_outlined, size: 16),
                  label: Text(loc.get('perf_action_details')),
                  style: OutlinedButton.styleFrom(
                    foregroundColor: colorScheme.primary,
                    side: BorderSide(color: colorScheme.primary.withValues(alpha: 0.5)),
                    padding: const EdgeInsets.symmetric(vertical: 10),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: ElevatedButton.icon(
                  onPressed: () {
                    if (assignment.isInProgress || assignment.isAccepted) {
                      widget.onNavigateToTab(2);
                    } else {
                      // Status is 'assigned', open details sheet to review & accept
                      PerformerAssignmentDetailsSheet.show(
                        context,
                        assignmentId: assignment.assignmentId,
                        onAssignmentUpdated: _fetchDashboardData,
                        onNavigateToTab: widget.onNavigateToTab,
                      );
                    }
                  },
                  icon: Icon(
                    assignment.isInProgress
                        ? Icons.route_outlined
                        : (assignment.isAccepted ? Icons.play_arrow_outlined : Icons.check_circle_outline),
                    size: 17,
                  ),
                  label: Text(
                    assignment.isInProgress
                        ? loc.get('perf_action_continue_execution')
                        : (assignment.isAccepted
                            ? loc.get('perf_action_begin')
                            : loc.get('perf_action_review_accept')),
                  ),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: colorScheme.primary,
                    foregroundColor: Colors.white,
                    padding: const EdgeInsets.symmetric(vertical: 10),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildNoAssignmentReadinessCard(
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: isDark ? colorScheme.surface : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
          width: 1,
        ),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            padding: const EdgeInsets.all(10),
            decoration: BoxDecoration(
              color: colorScheme.primary.withValues(alpha: 0.1),
              borderRadius: BorderRadius.circular(12),
            ),
            child: Icon(Icons.assignment_turned_in_outlined, size: 24, color: colorScheme.primary),
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  loc.get('perf_next_assignment_none'),
                  style: TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.bold,
                    color: colorScheme.onSurface,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  loc.get('perf_next_assignment_none_desc'),
                  style: TextStyle(
                    fontSize: 12,
                    color: colorScheme.onSurfaceVariant,
                    height: 1.4,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  // =========================================================================
  // 5. Four Quick-Action Cards Grid
  // =========================================================================
  Widget _buildQuickActionsSection(
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    final actions = [
      _QuickNavAction(
        title: loc.get('perf_qa_nav_assignments'),
        subtitle: loc.get('perf_qa_nav_assignments_sub'),
        icon: Icons.assignment_outlined,
        tabIndex: 1,
        color: const Color(0xFF0E4D34),
      ),
      _QuickNavAction(
        title: loc.get('perf_qa_nav_execution'),
        subtitle: loc.get('perf_qa_nav_execution_sub'),
        icon: Icons.route_outlined,
        tabIndex: 2,
        color: const Color(0xFF1D4ED8),
      ),
      _QuickNavAction(
        title: loc.get('perf_qa_nav_evidence'),
        subtitle: loc.get('perf_qa_nav_evidence_sub'),
        icon: Icons.photo_library_outlined,
        tabIndex: 3,
        color: const Color(0xFF7C3AED),
      ),
      _QuickNavAction(
        title: loc.get('perf_qa_nav_achievements'),
        subtitle: loc.get('perf_qa_nav_achievements_sub'),
        icon: Icons.emoji_events_outlined,
        tabIndex: 4,
        color: const Color(0xFFC5A059),
      ),
    ];

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Icon(Icons.bolt_outlined, size: 18, color: colorScheme.secondary),
            const SizedBox(width: 6),
            Text(
              loc.get('perf_quick_actions'),
              style: TextStyle(
                fontSize: 13.5,
                fontWeight: FontWeight.bold,
                color: colorScheme.onSurface,
              ),
            ),
          ],
        ),
        const SizedBox(height: 10),
        GridView.builder(
          shrinkWrap: true,
          physics: const NeverScrollableScrollPhysics(),
          gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
            crossAxisCount: 2,
            crossAxisSpacing: 10,
            mainAxisSpacing: 10,
            childAspectRatio: 1.65,
          ),
          itemCount: actions.length,
          itemBuilder: (context, index) {
            final item = actions[index];
            return InkWell(
              onTap: () {
                if (item.tabIndex == 4) {
                  Navigator.of(context).push(
                    MaterialPageRoute(
                      builder: (_) => const PerformerAchievementsScreen(),
                    ),
                  );
                } else {
                  widget.onNavigateToTab(item.tabIndex);
                }
              },
              borderRadius: BorderRadius.circular(14),
              child: Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: isDark ? colorScheme.surface : Colors.white,
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(
                    color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
                    width: 1,
                  ),
                  boxShadow: [
                    BoxShadow(
                      color: colorScheme.shadow.withValues(alpha: 0.02),
                      blurRadius: 4,
                      offset: const Offset(0, 1),
                    ),
                  ],
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    Row(
                      children: [
                        Container(
                          padding: const EdgeInsets.all(7),
                          decoration: BoxDecoration(
                            color: item.color.withValues(alpha: 0.12),
                            borderRadius: BorderRadius.circular(8),
                          ),
                          child: Icon(item.icon, size: 18, color: item.color),
                        ),
                        const Spacer(),
                        Icon(
                          Icons.arrow_forward_ios,
                          size: 12,
                          color: colorScheme.onSurfaceVariant.withValues(alpha: 0.6),
                        ),
                      ],
                    ),
                    const SizedBox(height: 8),
                    Text(
                      item.title,
                      style: TextStyle(
                        fontSize: 12.5,
                        fontWeight: FontWeight.bold,
                        color: colorScheme.onSurface,
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                    const SizedBox(height: 2),
                    Text(
                      item.subtitle,
                      style: TextStyle(
                        fontSize: 10.5,
                        color: colorScheme.onSurfaceVariant,
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ],
                ),
              ),
            );
          },
        ),
      ],
    );
  }

  // =========================================================================
  // 6. Recent Assignments Section (Real Backend Data)
  // =========================================================================
  Widget _buildRecentAssignmentsSection(
    List<PerformerAssignmentItemModel> assignments,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Row(
              children: [
                Icon(Icons.history_outlined, size: 18, color: colorScheme.secondary),
                const SizedBox(width: 6),
                Text(
                  loc.get('perf_recent_assignments_title'),
                  style: TextStyle(
                    fontSize: 13.5,
                    fontWeight: FontWeight.bold,
                    color: colorScheme.onSurface,
                  ),
                ),
              ],
            ),
            TextButton(
              onPressed: () => widget.onNavigateToTab(1),
              style: TextButton.styleFrom(
                visualDensity: VisualDensity.compact,
                padding: const EdgeInsets.symmetric(horizontal: 8),
              ),
              child: Text(
                loc.get('perf_btn_view_all'),
                style: TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.bold,
                  color: colorScheme.secondary,
                ),
              ),
            ),
          ],
        ),
        const SizedBox(height: 8),

        if (assignments.isNotEmpty)
          ListView.separated(
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            itemCount: assignments.length,
            separatorBuilder: (context, index) => const SizedBox(height: 8),
            itemBuilder: (context, index) {
              final item = assignments[index];
              return _buildRecentAssignmentRow(item, loc, isDark, colorScheme);
            },
          )
        else
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 24),
            decoration: BoxDecoration(
              color: isDark ? colorScheme.surface : Colors.white,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(
                color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
                width: 1,
              ),
            ),
            child: Column(
              children: [
                Icon(
                  Icons.assignment_outlined,
                  size: 36,
                  color: colorScheme.onSurfaceVariant.withValues(alpha: 0.5),
                ),
                const SizedBox(height: 10),
                Text(
                  loc.get('perf_assignments_empty_title'),
                  style: TextStyle(
                    fontSize: 13.5,
                    fontWeight: FontWeight.bold,
                    color: colorScheme.onSurface,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  loc.get('perf_assignments_empty_desc'),
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontSize: 11.5,
                    color: colorScheme.onSurfaceVariant,
                    height: 1.4,
                  ),
                ),
              ],
            ),
          ),
      ],
    );
  }

  Widget _buildRecentAssignmentRow(
    PerformerAssignmentItemModel item,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    final statusColor = PerformerFormatters.statusColor(item.assignmentStatus);
    final statusLabel = PerformerFormatters.formatStatus(loc, item.assignmentStatus);
    final localizedCondition = PerformerFormatters.formatCondition(loc, item.beneficiaryCondition);

    return InkWell(
      borderRadius: BorderRadius.circular(12),
      onTap: () {
        PerformerAssignmentDetailsSheet.show(
          context,
          assignmentId: item.assignmentId,
          onAssignmentUpdated: _fetchDashboardData,
          onNavigateToTab: widget.onNavigateToTab,
        );
      },
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
        decoration: BoxDecoration(
          color: isDark ? colorScheme.surface : Colors.white,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(
            color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
            width: 1,
          ),
        ),
        child: Row(
          children: [
            Container(
              padding: const EdgeInsets.all(8),
              decoration: BoxDecoration(
                color: colorScheme.primary.withValues(alpha: 0.08),
                borderRadius: BorderRadius.circular(8),
              ),
              child: Icon(Icons.assignment_outlined, size: 20, color: colorScheme.primary),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Flexible(
                        child: Text(
                          item.beneficiaryName,
                          style: TextStyle(
                            fontSize: 13.5,
                            fontWeight: FontWeight.bold,
                            color: colorScheme.onSurface,
                          ),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                      const SizedBox(width: 6),
                      Text(
                        item.requestNumber,
                        style: TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.w600,
                          color: colorScheme.onSurfaceVariant,
                        ),
                        textDirection: TextDirection.ltr,
                      ),
                    ],
                  ),
                  const SizedBox(height: 3),
                  if (localizedCondition.isNotEmpty)
                    Text(
                      localizedCondition,
                      style: TextStyle(
                        fontSize: 11,
                        color: colorScheme.secondary,
                        fontWeight: FontWeight.w500,
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    )
                  else
                    Text(
                      '${loc.get('perf_lbl_request')}: ${item.requestNumber}',
                      style: TextStyle(
                        fontSize: 11,
                        color: colorScheme.onSurfaceVariant,
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                ],
              ),
            ),
            const SizedBox(width: 8),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
              decoration: BoxDecoration(
                color: statusColor.withValues(alpha: 0.12),
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: statusColor.withValues(alpha: 0.3), width: 0.8),
              ),
              child: Text(
                statusLabel,
                style: TextStyle(
                  fontSize: 10.5,
                  fontWeight: FontWeight.bold,
                  color: statusColor,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _QuickNavAction {
  final String title;
  final String subtitle;
  final IconData icon;
  final int tabIndex;
  final Color color;

  const _QuickNavAction({
    required this.title,
    required this.subtitle,
    required this.icon,
    required this.tabIndex,
    required this.color,
  });
}
