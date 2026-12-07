import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../../core/errors/exceptions.dart';
import '../models/admin_dashboard_model.dart';
import '../screens/admin_assignments_screen.dart';
import '../screens/admin_certificates_screen.dart';
import '../screens/admin_payments_screen.dart';
import '../screens/admin_request_details_screen.dart';
import '../services/admin_service.dart';
import 'charts/admin_donut_chart.dart';
import 'charts/admin_trend_chart.dart';

/// Tab 0: Premium Admin Home Dashboard backed by live MariaDB/PHP Admin backend
class AdminHomeTab extends StatefulWidget {
  final void Function(int tabIndex)? onNavigateToTab;
  final ValueChanged<int>? onUnreadCountChanged;

  const AdminHomeTab({
    super.key,
    this.onNavigateToTab,
    this.onUnreadCountChanged,
  });

  @override
  State<AdminHomeTab> createState() => _AdminHomeTabState();
}

class _AdminHomeTabState extends State<AdminHomeTab> {
  final AdminService _adminService = AdminService();
  late Future<AdminDashboardModel> _dashboardFuture;

  @override
  void initState() {
    super.initState();
    _loadDashboard();
  }

  void _loadDashboard() {
    setState(() {
      _dashboardFuture = _adminService.getDashboard().then((data) {
        widget.onUnreadCountChanged?.call(data.notificationsUnreadCount);
        return data;
      });
    });
  }

  Future<void> _handleRefresh() async {
    try {
      final data = await _adminService.getDashboard();
      if (mounted) {
        widget.onUnreadCountChanged?.call(data.notificationsUnreadCount);
        setState(() {
          _dashboardFuture = Future.value(data);
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _dashboardFuture = Future.error(e);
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
    final isRtl = Directionality.of(context) == TextDirection.rtl;

    return FutureBuilder<AdminDashboardModel>(
      future: _dashboardFuture,
      builder: (context, snapshot) {
        // 1. Loading State
        if (snapshot.connectionState == ConnectionState.waiting) {
          return Center(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                const CircularProgressIndicator(
                  strokeWidth: 3,
                  valueColor: AlwaysStoppedAnimation<Color>(AppTheme.accentGold),
                ),
                const SizedBox(height: 16),
                Text(
                  loc.get('admin_loading_dashboard'),
                  style: TextStyle(
                    fontSize: 13,
                    color: colorScheme.onSurfaceVariant,
                  ),
                ),
              ],
            ),
          );
        }

        // 2. Error State with Retry
        if (snapshot.hasError) {
          final err = snapshot.error;
          final errorMsg = (err is ApiException)
              ? err.message
              : loc.get('admin_error_loading');

          return Center(
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 28),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Container(
                    padding: const EdgeInsets.all(18),
                    decoration: BoxDecoration(
                      color: colorScheme.error.withValues(alpha: 0.1),
                      shape: BoxShape.circle,
                    ),
                    child: Icon(Icons.cloud_off_rounded, size: 44, color: colorScheme.error),
                  ),
                  const SizedBox(height: 16),
                  Text(
                    loc.get('admin_conn_error_title'),
                    style: TextStyle(
                      fontSize: 17,
                      fontWeight: FontWeight.bold,
                      color: colorScheme.onSurface,
                    ),
                    textAlign: TextAlign.center,
                  ),
                  const SizedBox(height: 8),
                  Text(
                    errorMsg,
                    style: TextStyle(
                      fontSize: 13,
                      color: colorScheme.onSurfaceVariant,
                      height: 1.4,
                    ),
                    textAlign: TextAlign.center,
                  ),
                  const SizedBox(height: 20),
                  ElevatedButton.icon(
                    onPressed: _loadDashboard,
                    style: ElevatedButton.styleFrom(
                      backgroundColor: colorScheme.primary,
                      foregroundColor: Colors.white,
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      padding: const EdgeInsets.symmetric(horizontal: 22, vertical: 12),
                    ),
                    icon: const Icon(Icons.refresh_rounded, size: 18),
                    label: Text(loc.get('btn_retry')),
                  ),
                ],
              ),
            ),
          );
        }

        final data = snapshot.data ?? AdminDashboardModel.empty();

        return RefreshIndicator(
          onRefresh: _handleRefresh,
          color: AppTheme.accentGold,
          backgroundColor: colorScheme.surface,
          child: SingleChildScrollView(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                // ==========================================
                // SECTION A: WELCOME HERO (AUTHENTIC KAABA ASSET)
                // ==========================================
                _buildHeroCard(loc, colorScheme, isRtl),
                const SizedBox(height: 18),

                // ==========================================
                // SECTION B: SIX OPERATIONAL KPI CARDS
                // ==========================================
                _buildKpiSectionHeader(loc, colorScheme),
                const SizedBox(height: 12),
                _buildKpiGrid(data, loc, colorScheme, isDark),
                const SizedBox(height: 20),

                // ==========================================
                // SECTION C: OPERATIONAL ANALYTICS
                // ==========================================
                AdminDonutChart(
                  items: data.statusDistribution,
                  total: data.statusDistributionTotal,
                ),
                const SizedBox(height: 16),
                AdminTrendChart(
                  timeline: data.requestTrend,
                  maxCount: data.requestTrendMaxCount,
                ),
                const SizedBox(height: 22),

                // ==========================================
                // SECTION D: RECENT ADMINISTRATION ACTIVITY
                // ==========================================
                _buildRecentUmrahRequests(data.recentRequests, loc, colorScheme, isDark),
                const SizedBox(height: 18),
                _buildRecentPerformerApplications(data.recentPerformerApplications, loc, colorScheme, isDark),
                const SizedBox(height: 22),

                // ==========================================
                // SECTION E: QUICK ACTIONS
                // ==========================================
                _buildQuickActions(loc, colorScheme, isDark),
                const SizedBox(height: 24),
              ],
            ),
          ),
        );
      },
    );
  }

  // -------------------------------------------------------------
  // Section A: Welcome Hero Card with authentic Kaaba Imagery
  // -------------------------------------------------------------
  Widget _buildHeroCard(AppLocalizations loc, ColorScheme colorScheme, bool isRtl) {
    return Container(
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(20),
        boxShadow: [
          BoxShadow(
            color: const Color(0xFF07291B).withValues(alpha: 0.35),
            blurRadius: 16,
            offset: const Offset(0, 5),
          ),
        ],
      ),
      child: ClipRRect(
        borderRadius: BorderRadius.circular(20),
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
            // Midnight & Deep Emerald Gradient Overlay
            Positioned.fill(
              child: DecoratedBox(
                decoration: BoxDecoration(
                  gradient: LinearGradient(
                    begin: isRtl ? Alignment.centerRight : Alignment.centerLeft,
                    end: isRtl ? Alignment.centerLeft : Alignment.centerRight,
                    colors: const [
                      Color(0xFA07291B), // 98% midnight emerald
                      Color(0xEE0E4D34), // 93% deep emerald
                      Color(0x4007291B), // 25% tint on Kaaba side
                    ],
                    stops: const [0.0, 0.65, 1.0],
                  ),
                ),
              ),
            ),
            // Hero Content
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 18),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // Role & Authority Badge
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                    decoration: BoxDecoration(
                      color: AppTheme.accentGold.withValues(alpha: 0.18),
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(
                        color: AppTheme.accentGold.withValues(alpha: 0.7),
                        width: 1,
                      ),
                    ),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        const Icon(
                          Icons.admin_panel_settings_rounded,
                          size: 14,
                          color: AppTheme.accentGold,
                        ),
                        const SizedBox(width: 6),
                        Text(
                          loc.get('admin_hero_badge'),
                          style: const TextStyle(
                            fontSize: 11,
                            fontWeight: FontWeight.bold,
                            color: AppTheme.accentGold,
                            letterSpacing: 0.2,
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 12),

                  // Headline
                  Text(
                    loc.get('admin_hero_welcome'),
                    style: const TextStyle(
                      fontSize: 18,
                      fontWeight: FontWeight.bold,
                      color: Colors.white,
                      height: 1.25,
                    ),
                  ),
                  const SizedBox(height: 6),

                  // Subtext
                  Text(
                    loc.get('admin_hero_desc'),
                    style: TextStyle(
                      fontSize: 12,
                      color: Colors.white.withValues(alpha: 0.85),
                      height: 1.45,
                    ),
                  ),
                  const SizedBox(height: 12),

                  // Live Operational Status Indicator
                  Row(
                    children: [
                      Container(
                        width: 7,
                        height: 7,
                        decoration: const BoxDecoration(
                          color: AppTheme.statusSuccess,
                          shape: BoxShape.circle,
                        ),
                      ),
                      const SizedBox(width: 6),
                      Text(
                        loc.get('admin_system_operational'),
                        style: TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.w600,
                          color: Colors.white.withValues(alpha: 0.9),
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  // -------------------------------------------------------------
  // Section B: Six Operational KPI Cards
  // -------------------------------------------------------------
  Widget _buildKpiSectionHeader(AppLocalizations loc, ColorScheme colorScheme) {
    return Row(
      children: [
        Icon(Icons.dashboard_customize_rounded, size: 18, color: colorScheme.primary),
        const SizedBox(width: 8),
        Text(
          loc.get('admin_section_kpi_title'),
          style: TextStyle(
            fontSize: 15,
            fontWeight: FontWeight.bold,
            color: colorScheme.onSurface,
          ),
        ),
      ],
    );
  }

  Widget _buildKpiGrid(
    AdminDashboardModel data,
    AppLocalizations loc,
    ColorScheme colorScheme,
    bool isDark,
  ) {
    return Column(
      children: [
        // Row 1: Registered Users & Active Requests
        Row(
          children: [
            Expanded(
              child: _buildKpiCard(
                title: loc.get('admin_kpi_users'),
                value: data.totalUsers.formatted,
                subtext: loc.get('admin_kpi_users_sub'),
                icon: Icons.people_alt_rounded,
                iconColor: const Color(0xFF0284C7), // Blue
                colorScheme: colorScheme,
                isDark: isDark,
                onTap: () => widget.onNavigateToTab?.call(2),
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: _buildKpiCard(
                title: loc.get('admin_kpi_active_requests'),
                value: data.activeRequests.formatted,
                subtext: '${data.activeRequests.total} ${loc.get("admin_kpi_total_requests_sub")}',
                icon: Icons.assignment_turned_in_rounded,
                iconColor: const Color(0xFF0E4D34), // Emerald
                colorScheme: colorScheme,
                isDark: isDark,
                onTap: () => widget.onNavigateToTab?.call(1),
              ),
            ),
          ],
        ),
        const SizedBox(height: 10),

        // Row 2: Financial Escrow & Issued Certificates
        Row(
          children: [
            Expanded(
              child: _buildKpiCard(
                title: loc.get('admin_kpi_payments'),
                value: data.completedPayments.formatted,
                subtext: data.completedPayments.note ?? loc.get('admin_kpi_payments_escrow'),
                icon: Icons.account_balance_wallet_rounded,
                iconColor: AppTheme.accentGold,
                colorScheme: colorScheme,
                isDark: isDark,
                onTap: () => Navigator.of(context).push(
                  MaterialPageRoute(builder: (_) => const AdminPaymentsScreen()),
                ),
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: _buildKpiCard(
                title: loc.get('admin_kpi_certificates'),
                value: data.completionCertificates.formatted,
                subtext: loc.get('admin_kpi_certificates_sub'),
                icon: Icons.workspace_premium_rounded,
                iconColor: const Color(0xFF8B5CF6), // Purple
                colorScheme: colorScheme,
                isDark: isDark,
                onTap: () => Navigator.of(context).push(
                  MaterialPageRoute(builder: (_) => const AdminCertificatesScreen()),
                ),
              ),
            ),
          ],
        ),
        const SizedBox(height: 10),

        // Row 3: Performer Qualification & Field Assignments
        Row(
          children: [
            Expanded(
              child: _buildKpiCard(
                title: loc.get('admin_kpi_performers'),
                value: data.performerApplications.formatted,
                subtext: (data.performerApplications.pendingReview > 0)
                    ? '${data.performerApplications.pendingReview} ${loc.get("admin_pending_review")}'
                    : loc.get('admin_all_reviewed'),
                badgeHighlight: data.performerApplications.pendingReview > 0,
                icon: Icons.how_to_reg_rounded,
                iconColor: const Color(0xFFF59E0B), // Amber
                colorScheme: colorScheme,
                isDark: isDark,
                onTap: () => widget.onNavigateToTab?.call(3),
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: _buildKpiCard(
                title: loc.get('admin_kpi_assignments'),
                value: data.assignments.formatted,
                subtext: '${data.assignments.active} ${loc.get("admin_active_assignments")}',
                icon: Icons.route_rounded,
                iconColor: const Color(0xFF10B981), // Light Emerald
                colorScheme: colorScheme,
                isDark: isDark,
                onTap: () => Navigator.of(context).push(
                  MaterialPageRoute(builder: (_) => const AdminAssignmentsScreen()),
                ),
              ),
            ),
          ],
        ),
      ],
    );
  }

  Widget _buildKpiCard({
    required String title,
    required String value,
    required String subtext,
    required IconData icon,
    required Color iconColor,
    required ColorScheme colorScheme,
    required bool isDark,
    bool badgeHighlight = false,
    VoidCallback? onTap,
  }) {
    final cardContent = Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: isDark ? colorScheme.surface : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: badgeHighlight
              ? const Color(0xFFF59E0B).withValues(alpha: 0.5)
              : colorScheme.outlineVariant.withValues(alpha: 0.35),
          width: 1,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.2 : 0.03),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Stack(
        alignment: Alignment.topCenter,
        children: [
          if (badgeHighlight)
            PositionedDirectional(
              top: 0,
              end: 0,
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                decoration: BoxDecoration(
                  color: const Color(0xFFF59E0B).withValues(alpha: 0.15),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: const Text(
                  '!',
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color: Color(0xFFF59E0B),
                  ),
                ),
              ),
            ),
          Column(
            crossAxisAlignment: CrossAxisAlignment.center,
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: iconColor.withValues(alpha: 0.12),
                  shape: BoxShape.circle,
                ),
                child: Icon(icon, size: 20, color: iconColor),
              ),
              const SizedBox(height: 8),
              Text(
                value,
                textAlign: TextAlign.center,
                style: TextStyle(
                  fontSize: 22,
                  fontWeight: FontWeight.w900,
                  color: colorScheme.onSurface,
                  letterSpacing: -0.5,
                ),
              ),
              const SizedBox(height: 2),
              Text(
                title,
                textAlign: TextAlign.center,
                style: TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w600,
                  color: colorScheme.onSurface,
                ),
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
              const SizedBox(height: 3),
              Text(
                subtext,
                textAlign: TextAlign.center,
                style: TextStyle(
                  fontSize: 10.5,
                  fontWeight: badgeHighlight ? FontWeight.bold : FontWeight.normal,
                  color: badgeHighlight ? const Color(0xFFF59E0B) : colorScheme.onSurfaceVariant,
                ),
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
            ],
          ),
        ],
      ),
    );

    if (onTap != null) {
      return Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(16),
          splashColor: colorScheme.primary.withValues(alpha: 0.1),
          highlightColor: colorScheme.primary.withValues(alpha: 0.05),
          child: cardContent,
        ),
      );
    }

    return cardContent;
  }

  // -------------------------------------------------------------
  // Section D: Recent Administration Activity
  // -------------------------------------------------------------
  Widget _buildRecentUmrahRequests(
    List<AdminRecentRequestItem> requests,
    AppLocalizations loc,
    ColorScheme colorScheme,
    bool isDark,
  ) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: isDark ? colorScheme.surface : Colors.white,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(
          color: colorScheme.outlineVariant.withValues(alpha: 0.35),
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.2 : 0.04),
            blurRadius: 10,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Row(
                children: [
                  const Icon(Icons.history_rounded, size: 18, color: AppTheme.accentGold),
                  const SizedBox(width: 8),
                  Text(
                    loc.get('admin_recent_requests_title'),
                    style: TextStyle(
                      fontSize: 15,
                      fontWeight: FontWeight.bold,
                      color: colorScheme.onSurface,
                    ),
                  ),
                ],
              ),
              TextButton(
                onPressed: () => widget.onNavigateToTab?.call(1),
                style: TextButton.styleFrom(
                  padding: EdgeInsets.zero,
                  minimumSize: Size.zero,
                  tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                ),
                child: Text(
                  loc.get('view_all'),
                  style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.bold,
                    color: colorScheme.primary,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          if (requests.isEmpty)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 12),
              child: Center(
                child: Text(
                  loc.get('admin_no_recent_requests'),
                  style: TextStyle(fontSize: 12, color: colorScheme.onSurfaceVariant),
                ),
              ),
            )
          else
            ...requests.map((r) => _buildRecentRequestTile(r, loc, colorScheme, isDark)),
        ],
      ),
    );
  }

  Widget _buildRecentRequestTile(
    AdminRecentRequestItem item,
    AppLocalizations loc,
    ColorScheme colorScheme,
    bool isDark,
  ) {
    final statusColor = AdminDonutChart.getStatusColor(item.currentStatus);

    return Container(
      margin: const EdgeInsets.only(bottom: 8),
      decoration: BoxDecoration(
        color: isDark ? colorScheme.surfaceContainerHighest.withValues(alpha: 0.3) : const Color(0xFFF8FAFC),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: colorScheme.outlineVariant.withValues(alpha: 0.25),
        ),
      ),
      child: InkWell(
        onTap: () {
          Navigator.push(
            context,
            MaterialPageRoute(
              builder: (_) => AdminRequestDetailsScreen(
                requestId: item.id,
                initialRequestNumber: item.requestNumber,
              ),
            ),
          ).then((_) => _handleRefresh());
        },
        borderRadius: BorderRadius.circular(12),
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
          child: Row(
            children: [
          // Icon badge
          Container(
            padding: const EdgeInsets.all(7),
            decoration: BoxDecoration(
              color: statusColor.withValues(alpha: 0.12),
              shape: BoxShape.circle,
            ),
            child: Icon(Icons.assignment_outlined, size: 16, color: statusColor),
          ),
          const SizedBox(width: 10),
          // Info
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Text(
                      '#${item.requestNumber}',
                      style: const TextStyle(
                        fontSize: 12.5,
                        fontWeight: FontWeight.bold,
                        fontFamily: 'monospace',
                      ),
                    ),
                    const SizedBox(width: 6),
                    Expanded(
                      child: Text(
                        item.beneficiaryName,
                        style: TextStyle(
                          fontSize: 12,
                          color: colorScheme.onSurface,
                        ),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 2),
                Text(
                  item.createdAt,
                  style: TextStyle(
                    fontSize: 10.5,
                    color: colorScheme.onSurfaceVariant,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(width: 8),
          // Status Pill
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
            decoration: BoxDecoration(
              color: statusColor.withValues(alpha: 0.12),
              borderRadius: BorderRadius.circular(8),
              border: Border.all(color: statusColor.withValues(alpha: 0.3)),
            ),
            child: Text(
              item.currentStatus,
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
  ),
);
}

  Widget _buildRecentPerformerApplications(
    List<AdminRecentPerformerApplication> applications,
    AppLocalizations loc,
    ColorScheme colorScheme,
    bool isDark,
  ) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: isDark ? colorScheme.surface : Colors.white,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(
          color: colorScheme.outlineVariant.withValues(alpha: 0.35),
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.2 : 0.04),
            blurRadius: 10,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Row(
                children: [
                  const Icon(Icons.verified_user_rounded, size: 18, color: Color(0xFFF59E0B)),
                  const SizedBox(width: 8),
                  Text(
                    loc.get('admin_recent_performers_title'),
                    style: TextStyle(
                      fontSize: 15,
                      fontWeight: FontWeight.bold,
                      color: colorScheme.onSurface,
                    ),
                  ),
                ],
              ),
              TextButton(
                onPressed: () => widget.onNavigateToTab?.call(4),
                style: TextButton.styleFrom(
                  padding: EdgeInsets.zero,
                  minimumSize: Size.zero,
                  tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                ),
                child: Text(
                  loc.get('view_all'),
                  style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.bold,
                    color: colorScheme.primary,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          if (applications.isEmpty)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 12),
              child: Center(
                child: Text(
                  loc.get('admin_no_recent_performers'),
                  style: TextStyle(fontSize: 12, color: colorScheme.onSurfaceVariant),
                ),
              ),
            )
          else
            ...applications.map((p) => _buildRecentPerformerTile(p, loc, colorScheme, isDark)),
        ],
      ),
    );
  }

  Widget _buildRecentPerformerTile(
    AdminRecentPerformerApplication item,
    AppLocalizations loc,
    ColorScheme colorScheme,
    bool isDark,
  ) {
    final isPending = item.applicationStatus.toLowerCase().contains('pending') ||
        item.applicationStatus.toLowerCase().contains('review');
    final badgeColor = isPending ? const Color(0xFFF59E0B) : const Color(0xFF10B981);

    return Container(
      margin: const EdgeInsets.only(bottom: 8),
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      decoration: BoxDecoration(
        color: isDark ? colorScheme.surfaceContainerHighest.withValues(alpha: 0.3) : const Color(0xFFF8FAFC),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: colorScheme.outlineVariant.withValues(alpha: 0.25),
        ),
      ),
      child: Row(
        children: [
          CircleAvatar(
            radius: 16,
            backgroundColor: badgeColor.withValues(alpha: 0.15),
            child: Icon(Icons.person_outline_rounded, size: 16, color: badgeColor),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  item.applicantName,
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
                  item.createdAt,
                  style: TextStyle(
                    fontSize: 10.5,
                    color: colorScheme.onSurfaceVariant,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(width: 8),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
            decoration: BoxDecoration(
              color: badgeColor.withValues(alpha: 0.12),
              borderRadius: BorderRadius.circular(8),
              border: Border.all(color: badgeColor.withValues(alpha: 0.3)),
            ),
            child: Text(
              item.applicationStatus,
              style: TextStyle(
                fontSize: 10.5,
                fontWeight: FontWeight.bold,
                color: badgeColor,
              ),
            ),
          ),
        ],
      ),
    );
  }

  // -------------------------------------------------------------
  // Section E: Quick Actions
  // -------------------------------------------------------------
  Widget _buildQuickActions(AppLocalizations loc, ColorScheme colorScheme, bool isDark) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: isDark ? colorScheme.surface : Colors.white,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(
          color: colorScheme.outlineVariant.withValues(alpha: 0.35),
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.2 : 0.04),
            blurRadius: 10,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(Icons.bolt_rounded, size: 18, color: AppTheme.accentGold),
              const SizedBox(width: 8),
              Text(
                loc.get('admin_quick_actions_title'),
                style: TextStyle(
                  fontSize: 15,
                  fontWeight: FontWeight.bold,
                  color: colorScheme.onSurface,
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),
          Row(
            children: [
              Expanded(
                child: _buildQuickActionButton(
                  title: loc.get('admin_qa_requests'),
                  icon: Icons.assignment_rounded,
                  color: const Color(0xFF0E4D34),
                  onTap: () => widget.onNavigateToTab?.call(1),
                  colorScheme: colorScheme,
                  isDark: isDark,
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: _buildQuickActionButton(
                  title: loc.get('admin_qa_performers'),
                  icon: Icons.how_to_reg_rounded,
                  color: const Color(0xFFD4AF37),
                  onTap: () => widget.onNavigateToTab?.call(4),
                  colorScheme: colorScheme,
                  isDark: isDark,
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Row(
            children: [
              Expanded(
                child: _buildQuickActionButton(
                  title: loc.get('admin_qa_assignments'),
                  icon: Icons.route_rounded,
                  color: const Color(0xFF0284C7),
                  onTap: () => widget.onNavigateToTab?.call(4),
                  colorScheme: colorScheme,
                  isDark: isDark,
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: _buildQuickActionButton(
                  title: loc.get('admin_qa_certificates'),
                  icon: Icons.workspace_premium_rounded,
                  color: const Color(0xFF8B5CF6),
                  onTap: () => widget.onNavigateToTab?.call(4),
                  colorScheme: colorScheme,
                  isDark: isDark,
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildQuickActionButton({
    required String title,
    required IconData icon,
    required Color color,
    required VoidCallback onTap,
    required ColorScheme colorScheme,
    required bool isDark,
  }) {
    return Material(
      color: Colors.transparent,
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(12),
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 12),
          decoration: BoxDecoration(
            color: isDark ? colorScheme.surfaceContainerHighest.withValues(alpha: 0.35) : const Color(0xFFF8FAFC),
            borderRadius: BorderRadius.circular(12),
            border: Border.all(
              color: colorScheme.outlineVariant.withValues(alpha: 0.3),
            ),
          ),
          child: Row(
            children: [
              Container(
                padding: const EdgeInsets.all(7),
                decoration: BoxDecoration(
                  color: color.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Icon(icon, size: 16, color: color),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  title,
                  style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.bold,
                    color: colorScheme.onSurface,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
