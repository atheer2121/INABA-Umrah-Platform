import 'dart:async';
import 'dart:developer' as developer;
import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../../core/errors/exceptions.dart';
import '../models/admin_review_model.dart';
import '../screens/admin_performer_application_details_screen.dart';
import '../services/admin_service.dart';
import '../utils/admin_formatters.dart';

/// Tab 4: Operational Reviews & Performer Qualification Workspace (Phase 4 Full Production Implementation)
class AdminReviewsTab extends StatefulWidget {
  final VoidCallback? onBackToHome;

  const AdminReviewsTab({super.key, this.onBackToHome});

  @override
  State<AdminReviewsTab> createState() => _AdminReviewsTabState();
}

class _AdminReviewsTabState extends State<AdminReviewsTab> {
  final AdminService _adminService = AdminService();
  final ScrollController _scrollController = ScrollController();
  final TextEditingController _searchController = TextEditingController();

  int _selectedSection = 0; // 0: Qualification, 1: Ritual Oversight, 2: Decision History

  // Debounce & State for Section A (Performer Applications)
  Timer? _debounceTimer;
  int _searchSequence = 0;

  bool _isLoading = true;
  bool _isLoadingMore = false;
  String? _errorMessage;

  String _selectedStatus = 'all';
  final String _selectedSort = 'newest';
  String _searchQuery = '';

  int _currentPage = 1;
  int _totalPages = 1;

  AdminPerformerApplicationMetrics _perfMetrics = const AdminPerformerApplicationMetrics(
    total: 0,
    pendingReview: 0,
    approved: 0,
    rejected: 0,
    suspended: 0,
  );
  final List<AdminPerformerApplicationItem> _applications = [];

  // Data for Section B (Ritual Oversight) & Section C (Decision History)
  AdminReviewsOverviewModel? _overviewData;
  bool _isLoadingOverview = false;

  @override
  void initState() {
    super.initState();
    _scrollController.addListener(_onScroll);
    _loadAllData();
  }

  @override
  void dispose() {
    _scrollController.dispose();
    _searchController.dispose();
    _debounceTimer?.cancel();
    super.dispose();
  }

  void _onScroll() {
    if (_selectedSection == 0 &&
        _scrollController.position.pixels >= _scrollController.position.maxScrollExtent - 200) {
      if (!_isLoading && !_isLoadingMore && _currentPage < _totalPages) {
        _fetchApplications(page: _currentPage + 1, append: true);
      }
    }
  }

  Future<void> _loadAllData() async {
    await Future.wait([
      _fetchApplications(page: 1, reset: true),
      _fetchOverview(),
    ]);
  }

  Future<void> _fetchOverview() async {
    try {
      setState(() => _isLoadingOverview = true);
      final overview = await _adminService.getReviewsOverview();
      if (mounted) {
        setState(() {
          _overviewData = overview;
          _isLoadingOverview = false;
        });
      }
    } catch (e) {
      developer.log('Error fetching reviews overview: $e', name: 'AdminReviewsTab');
      if (mounted) {
        setState(() => _isLoadingOverview = false);
      }
    }
  }

  Future<void> _fetchApplications({
    required int page,
    bool reset = false,
    bool append = false,
  }) async {
    final currentSeq = ++_searchSequence;

    if (reset) {
      setState(() {
        _isLoading = true;
        _errorMessage = null;
        _currentPage = 1;
      });
    } else if (append) {
      setState(() => _isLoadingMore = true);
    }

    try {
      final pageData = await _adminService.getPerformerApplications(
        page: page,
        perPage: 15,
        query: _searchQuery,
        status: _selectedStatus == 'all' ? null : _selectedStatus,
        sort: _selectedSort,
      );

      if (currentSeq != _searchSequence || !mounted) return;

      setState(() {
        if (reset) {
          _applications.clear();
        }
        _applications.addAll(pageData.items);
        _perfMetrics = pageData.metrics;
        _currentPage = pageData.page;
        _totalPages = pageData.totalPages;
        _isLoading = false;
        _isLoadingMore = false;
      });
    } on ApiException catch (e) {
      if (currentSeq != _searchSequence || !mounted) return;
      setState(() {
        _errorMessage = e.message;
        _isLoading = false;
        _isLoadingMore = false;
      });
    } catch (e) {
      if (currentSeq != _searchSequence || !mounted) return;
      developer.log('Unexpected error fetching applications: $e', name: 'AdminReviewsTab');
      setState(() {
        _errorMessage = e.toString();
        _isLoading = false;
        _isLoadingMore = false;
      });
    }
  }

  void _onSearchChanged(String query) {
    _debounceTimer?.cancel();
    _debounceTimer = Timer(const Duration(milliseconds: 350), () {
      if (_searchQuery != query) {
        _searchQuery = query;
        _fetchApplications(page: 1, reset: true);
      }
    });
  }

  void _onStatusFilterSelected(String status) {
    if (_selectedStatus != status) {
      setState(() {
        _selectedStatus = status;
      });
      _fetchApplications(page: 1, reset: true);
    }
  }

  Color _getStatusColor(String status) {
    switch (status.toLowerCase()) {
      case 'approved':
        return const Color(0xFF059669);
      case 'suspended':
        return const Color(0xFFDC2626);
      case 'rejected':
        return const Color(0xFFE11D48);
      case 'pending_review':
      default:
        return const Color(0xFFD97706);
    }
  }

  IconData _getStatusIcon(String status) {
    switch (status.toLowerCase()) {
      case 'approved':
        return Icons.verified_user_rounded;
      case 'suspended':
        return Icons.block_rounded;
      case 'rejected':
        return Icons.cancel_rounded;
      case 'pending_review':
      default:
        return Icons.hourglass_top_rounded;
    }
  }

  String _getStatusLabel(String status, AppLocalizations loc) {
    switch (status.toLowerCase()) {
      case 'approved':
        return loc.get('admin_perf_status_approved');
      case 'pending_review':
        return loc.get('admin_perf_status_pending');
      case 'rejected':
        return loc.get('admin_perf_status_rejected');
      case 'suspended':
        return loc.get('admin_perf_status_suspended');
      default:
        return status;
    }
  }

  // -------------------------------------------------------------
  // UI Builders
  // -------------------------------------------------------------

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final colorScheme = theme.colorScheme;

    return RefreshIndicator(
      onRefresh: _loadAllData,
      color: AppTheme.accentGold,
      child: ListView(
        controller: _scrollController,
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
        children: [
          // Section Navigation Selector
          _buildSectionSegmentedControl(loc, isDark),
          const SizedBox(height: 16),

          // Render active section
          if (_selectedSection == 0)
            _buildQualificationSection(loc, isDark, colorScheme)
          else if (_selectedSection == 1)
            _buildOversightSection(loc, isDark, colorScheme)
          else
            _buildDecisionHistorySection(loc, isDark, colorScheme),
        ],
      ),
    );
  }

  // Segmented Bar (3 Sub-Sections)
  Widget _buildSectionSegmentedControl(AppLocalizations loc, bool isDark) {
    return Container(
      padding: const EdgeInsets.all(4),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF0F2E22) : const Color(0xFFE2E8F0),
        borderRadius: BorderRadius.circular(16),
      ),
      child: Row(
        children: [
          Expanded(
            child: _buildSegmentButton(
              index: 0,
              title: loc.get('admin_tab_qualification'),
              badgeCount: _perfMetrics.pendingReview,
              isDark: isDark,
            ),
          ),
          Expanded(
            child: _buildSegmentButton(
              index: 1,
              title: loc.get('admin_tab_oversight'),
              badgeCount: _overviewData?.activeExecutions,
              isDark: isDark,
            ),
          ),
          Expanded(
            child: _buildSegmentButton(
              index: 2,
              title: loc.get('admin_tab_history'),
              isDark: isDark,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildSegmentButton({
    required int index,
    required String title,
    int? badgeCount,
    required bool isDark,
  }) {
    final isSelected = _selectedSection == index;

    return GestureDetector(
      onTap: () {
        if (_selectedSection != index) {
          setState(() => _selectedSection = index);
        }
      },
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 200),
        padding: const EdgeInsets.symmetric(vertical: 10),
        decoration: BoxDecoration(
          color: isSelected
              ? (isDark ? AppTheme.primary : Colors.white)
              : Colors.transparent,
          borderRadius: BorderRadius.circular(12),
          boxShadow: isSelected
              ? [
                  BoxShadow(
                    color: Colors.black.withValues(alpha: 0.08),
                    blurRadius: 4,
                    offset: const Offset(0, 2),
                  ),
                ]
              : null,
        ),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Flexible(
              child: Text(
                title,
                textAlign: TextAlign.center,
                style: TextStyle(
                  fontSize: 12.5,
                  fontWeight: isSelected ? FontWeight.bold : FontWeight.w600,
                  color: isSelected
                      ? (isDark ? Colors.white : AppTheme.primary)
                      : (isDark ? Colors.white70 : Colors.black54),
                ),
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
            ),
            if (badgeCount != null && badgeCount > 0) ...[
              const SizedBox(width: 4),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                decoration: BoxDecoration(
                  color: index == 0 ? const Color(0xFFD97706) : AppTheme.accentGold,
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Text(
                  badgeCount.toString(),
                  style: const TextStyle(
                    fontSize: 10,
                    fontWeight: FontWeight.bold,
                    color: Colors.white,
                  ),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  // =============================================================
  // SECTION A: Performer Qualification Queue
  // =============================================================

  Widget _buildQualificationSection(AppLocalizations loc, bool isDark, ColorScheme colorScheme) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        // KPI Metrics Carousel / Grid
        _buildQualificationKPIs(loc, isDark),
        const SizedBox(height: 14),

        // Search Box
        _buildSearchBox(loc, isDark, colorScheme),
        const SizedBox(height: 12),

        // Status Filter Chips
        _buildStatusFilterChips(loc, isDark),
        const SizedBox(height: 14),

        // Applications List
        if (_isLoading)
          const Padding(
            padding: EdgeInsets.symmetric(vertical: 40),
            child: Center(child: CircularProgressIndicator(color: AppTheme.accentGold)),
          )
        else if (_errorMessage != null)
          _buildErrorView(loc, colorScheme)
        else if (_applications.isEmpty)
          _buildEmptyView(loc, colorScheme)
        else
          ..._applications.map((app) => _buildApplicationCard(app, loc, isDark, colorScheme)),

        if (_isLoadingMore)
          const Padding(
            padding: EdgeInsets.symmetric(vertical: 16),
            child: Center(child: CircularProgressIndicator(color: AppTheme.accentGold)),
          ),
      ],
    );
  }

  Widget _buildQualificationKPIs(AppLocalizations loc, bool isDark) {
    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      child: Row(
        children: [
          _buildKpiCard(
            title: loc.get('admin_perf_status_pending'),
            value: _perfMetrics.pendingReview.toString(),
            icon: Icons.hourglass_top_rounded,
            color: const Color(0xFFD97706),
            isDark: isDark,
            onTap: () => _onStatusFilterSelected('pending_review'),
          ),
          const SizedBox(width: 8),
          _buildKpiCard(
            title: loc.get('admin_perf_status_approved'),
            value: _perfMetrics.approved.toString(),
            icon: Icons.verified_user_rounded,
            color: const Color(0xFF059669),
            isDark: isDark,
            onTap: () => _onStatusFilterSelected('approved'),
          ),
          const SizedBox(width: 8),
          _buildKpiCard(
            title: loc.get('admin_perf_status_suspended'),
            value: _perfMetrics.suspended.toString(),
            icon: Icons.block_rounded,
            color: const Color(0xFFDC2626),
            isDark: isDark,
            onTap: () => _onStatusFilterSelected('suspended'),
          ),
          const SizedBox(width: 8),
          _buildKpiCard(
            title: loc.get('admin_perf_status_rejected'),
            value: _perfMetrics.rejected.toString(),
            icon: Icons.cancel_rounded,
            color: const Color(0xFFE11D48),
            isDark: isDark,
            onTap: () => _onStatusFilterSelected('rejected'),
          ),
          const SizedBox(width: 8),
          _buildKpiCard(
            title: loc.get('admin_filter_all'),
            value: _perfMetrics.total.toString(),
            icon: Icons.groups_rounded,
            color: AppTheme.primary,
            isDark: isDark,
            onTap: () => _onStatusFilterSelected('all'),
          ),
        ],
      ),
    );
  }

  Widget _buildKpiCard({
    required String title,
    required String value,
    required IconData icon,
    required Color color,
    required bool isDark,
    required VoidCallback onTap,
  }) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(16),
      child: Container(
        width: 110,
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
        decoration: BoxDecoration(
          color: color.withValues(alpha: isDark ? 0.16 : 0.08),
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: color.withValues(alpha: 0.25)),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Icon(icon, color: color, size: 20),
            const SizedBox(height: 6),
            Text(
              value,
              style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold, color: color),
            ),
            const SizedBox(height: 2),
            Text(
              title,
              style: TextStyle(fontSize: 11, color: isDark ? Colors.white70 : Colors.black87),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildSearchBox(AppLocalizations loc, bool isDark, ColorScheme colorScheme) {
    return Container(
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF0F2E22) : Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: colorScheme.outlineVariant.withValues(alpha: 0.3)),
      ),
      child: TextField(
        controller: _searchController,
        onChanged: _onSearchChanged,
        decoration: InputDecoration(
          hintText: loc.get('admin_perf_search_hint'),
          hintStyle: TextStyle(fontSize: 12.5, color: colorScheme.onSurfaceVariant),
          prefixIcon: const Icon(Icons.search_rounded, size: 20),
          suffixIcon: _searchController.text.isNotEmpty
              ? IconButton(
                  icon: const Icon(Icons.clear_rounded, size: 18),
                  onPressed: () {
                    _searchController.clear();
                    _onSearchChanged('');
                  },
                )
              : null,
          border: InputBorder.none,
          contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
        ),
      ),
    );
  }

  Widget _buildStatusFilterChips(AppLocalizations loc, bool isDark) {
    final filters = [
      {'key': 'all', 'label': loc.get('admin_filter_all')},
      {'key': 'pending_review', 'label': loc.get('admin_perf_status_pending')},
      {'key': 'approved', 'label': loc.get('admin_perf_status_approved')},
      {'key': 'suspended', 'label': loc.get('admin_perf_status_suspended')},
      {'key': 'rejected', 'label': loc.get('admin_perf_status_rejected')},
    ];

    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      child: Row(
        children: filters.map((f) {
          final isSelected = _selectedStatus == f['key'];
          return Padding(
            padding: const EdgeInsets.only(left: 6),
            child: ChoiceChip(
              label: Text(f['label']!),
              selected: isSelected,
              onSelected: (_) => _onStatusFilterSelected(f['key']!),
              selectedColor: AppTheme.primary,
              labelStyle: TextStyle(
                fontSize: 12,
                fontWeight: isSelected ? FontWeight.bold : FontWeight.normal,
                color: isSelected ? Colors.white : (isDark ? Colors.white70 : Colors.black87),
              ),
              backgroundColor: isDark ? const Color(0xFF0F2E22) : const Color(0xFFF1F5F9),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
            ),
          );
        }).toList(),
      ),
    );
  }

  Widget _buildApplicationCard(
    AdminPerformerApplicationItem app,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    final statusColor = _getStatusColor(app.applicationStatus);
    final statusIcon = _getStatusIcon(app.applicationStatus);

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF0F2E22) : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: colorScheme.outlineVariant.withValues(alpha: 0.3)),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.2 : 0.04),
            blurRadius: 6,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: InkWell(
        onTap: () => _navigateToDetails(app.profileId, app.fullName),
        borderRadius: BorderRadius.circular(16),
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Row(
                children: [
                  Container(
                    width: 48,
                    height: 48,
                    decoration: BoxDecoration(
                      color: AppTheme.primary.withValues(alpha: 0.15),
                      shape: BoxShape.circle,
                    ),
                    child: ClipOval(
                      child: (app.avatarUrl != null && app.avatarUrl!.isNotEmpty)
                          ? Image.network(
                              app.avatarUrl!,
                              width: 48,
                              height: 48,
                              fit: BoxFit.cover,
                              errorBuilder: (_, _, _) => Center(
                                child: Text(
                                  app.fullName.isNotEmpty ? app.fullName[0] : 'P',
                                  style: const TextStyle(
                                    fontSize: 16,
                                    fontWeight: FontWeight.bold,
                                    color: AppTheme.accentGold,
                                  ),
                                ),
                              ),
                            )
                          : Center(
                              child: Text(
                                app.fullName.isNotEmpty ? app.fullName[0] : 'P',
                                style: const TextStyle(
                                  fontSize: 16,
                                  fontWeight: FontWeight.bold,
                                  color: AppTheme.accentGold,
                                ),
                              ),
                            ),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          app.fullName,
                          style: const TextStyle(fontSize: 15, fontWeight: FontWeight.bold),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          app.email,
                          style: TextStyle(fontSize: 11.5, color: colorScheme.onSurfaceVariant),
                        ),
                        Text(
                          app.phoneNumber,
                          style: TextStyle(fontSize: 11.5, color: colorScheme.onSurfaceVariant),
                        ),
                      ],
                    ),
                  ),
                  // Status Badge
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                    decoration: BoxDecoration(
                      color: statusColor.withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(color: statusColor.withValues(alpha: 0.3)),
                    ),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Icon(statusIcon, size: 14, color: statusColor),
                        const SizedBox(width: 4),
                        Text(
                          _getStatusLabel(app.applicationStatus, loc),
                          style: TextStyle(
                            fontSize: 10.5,
                            fontWeight: FontWeight.bold,
                            color: statusColor,
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 12),
              const Divider(height: 1),
              const SizedBox(height: 10),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    '${loc.get('admin_review_exp_years')}: ${app.experienceYears} ${loc.get('years')}',
                    style: TextStyle(fontSize: 11.5, color: colorScheme.onSurfaceVariant),
                  ),
                  Text(
                    '${loc.get('admin_review_applied_at')}: ${app.createdAt.split('T')[0]}',
                    style: TextStyle(fontSize: 11.5, color: colorScheme.onSurfaceVariant),
                  ),
                ],
              ),
              const SizedBox(height: 10),
              Align(
                alignment: Alignment.centerLeft,
                child: TextButton.icon(
                  onPressed: () => _navigateToDetails(app.profileId, app.fullName),
                  icon: const Icon(Icons.arrow_forward_rounded, size: 16),
                  label: Text(loc.get('admin_perf_btn_review')),
                  style: TextButton.styleFrom(
                    foregroundColor: AppTheme.accentGold,
                    padding: EdgeInsets.zero,
                    visualDensity: VisualDensity.compact,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  void _navigateToDetails(int profileId, String fullName) async {
    await Navigator.of(context).push(
      MaterialPageRoute(
        builder: (_) => AdminPerformerApplicationDetailsScreen(
          profileId: profileId,
          initialName: fullName,
        ),
      ),
    );
    // Refresh after return
    _fetchApplications(page: 1, reset: true);
    _fetchOverview();
  }

  // =============================================================
  // SECTION B: Ritual & Evidence Oversight (Read-Only)
  // =============================================================

  Widget _buildOversightSection(AppLocalizations loc, bool isDark, ColorScheme colorScheme) {
    final overview = _overviewData;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        // Role & Authority Enforcement Notice
        Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: const Color(0xFF0284C7).withValues(alpha: 0.1),
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: const Color(0xFF0284C7).withValues(alpha: 0.3)),
          ),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Icon(Icons.admin_panel_settings_rounded, color: Color(0xFF0284C7), size: 22),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      loc.get('admin_oversight_banner_title'),
                      style: const TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.bold,
                        color: Color(0xFF0284C7),
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      loc.get('admin_oversight_banner_desc'),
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
          ),
        ),
        const SizedBox(height: 16),

        // Summary Metric Cards
        if (overview != null)
          Row(
            children: [
              Expanded(
                child: _buildMetricBlock(
                  title: loc.get('admin_oversight_active_rituals'),
                  value: overview.activeExecutions.toString(),
                  icon: Icons.directions_walk_rounded,
                  color: const Color(0xFF059669),
                  isDark: isDark,
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: _buildMetricBlock(
                  title: loc.get('admin_oversight_evidences'),
                  value: overview.totalEvidences.toString(),
                  icon: Icons.camera_alt_rounded,
                  color: AppTheme.accentGold,
                  isDark: isDark,
                ),
              ),
            ],
          ),
        const SizedBox(height: 16),

        // Active Executions Header
        Text(
          loc.get('admin_oversight_active_rituals'),
          style: const TextStyle(fontSize: 15, fontWeight: FontWeight.bold),
        ),
        const SizedBox(height: 10),

        if (_isLoadingOverview)
          const Padding(
            padding: EdgeInsets.symmetric(vertical: 30),
            child: Center(child: CircularProgressIndicator(color: AppTheme.accentGold)),
          )
        else if (overview == null || overview.activeExecutionsList.isEmpty)
          Container(
            padding: const EdgeInsets.all(24),
            decoration: BoxDecoration(
              color: isDark ? const Color(0xFF0F2E22) : Colors.white,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: colorScheme.outlineVariant.withValues(alpha: 0.3)),
            ),
            child: Column(
              children: [
                Icon(Icons.done_all_rounded, size: 40, color: Colors.grey.shade500),
                const SizedBox(height: 10),
                Text(
                  loc.get('admin_oversight_no_active'),
                  style: TextStyle(fontSize: 13, color: colorScheme.onSurfaceVariant),
                  textAlign: TextAlign.center,
                ),
              ],
            ),
          )
        else
          ...overview.activeExecutionsList
              .map((item) => _buildOversightCard(item, loc, isDark, colorScheme)),
      ],
    );
  }

  Widget _buildMetricBlock({
    required String title,
    required String value,
    required IconData icon,
    required Color color,
    required bool isDark,
  }) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: color.withValues(alpha: isDark ? 0.15 : 0.08),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: color.withValues(alpha: 0.25)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, color: color, size: 20),
          const SizedBox(height: 6),
          Text(
            value,
            style: TextStyle(fontSize: 20, fontWeight: FontWeight.bold, color: color),
          ),
          const SizedBox(height: 2),
          Text(
            title,
            style: TextStyle(fontSize: 11, color: isDark ? Colors.white70 : Colors.black87),
          ),
        ],
      ),
    );
  }

  Widget _buildOversightCard(
    AdminRitualOversightItem item,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    final progress = item.totalSteps > 0 ? item.completedSteps / item.totalSteps : 0.0;
    final stageName = loc.isAr ? item.currentStageAr : item.currentStageEn;

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF0F2E22) : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: colorScheme.outlineVariant.withValues(alpha: 0.3)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                '#${item.requestNumber}',
                style: const TextStyle(
                  fontSize: 15,
                  fontWeight: FontWeight.bold,
                  color: AppTheme.accentGold,
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                decoration: BoxDecoration(
                  color: item.supervisorState == 'verified'
                      ? const Color(0xFF059669).withValues(alpha: 0.15)
                      : const Color(0xFFD97706).withValues(alpha: 0.15),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Text(
                  item.supervisorState == 'verified'
                      ? loc.get('admin_oversight_verified_sup')
                      : loc.get('admin_oversight_pending_sup'),
                  style: TextStyle(
                    fontSize: 10.5,
                    fontWeight: FontWeight.bold,
                    color: item.supervisorState == 'verified'
                        ? const Color(0xFF059669)
                        : const Color(0xFFD97706),
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),
          Text(
            '${loc.get('admin_sec_beneficiary')}: ${item.beneficiaryName}',
            style: const TextStyle(fontSize: 13, fontWeight: FontWeight.bold),
          ),
          Text(
            '${loc.get('role_performer')}: ${item.performerName} (${item.performerPhone})',
            style: TextStyle(fontSize: 12, color: colorScheme.onSurfaceVariant),
          ),
          const SizedBox(height: 12),
          // Ritual Stage Progress
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                '${loc.get('admin_oversight_stage')}: $stageName',
                style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold),
              ),
              Text(
                '${item.completedSteps}/${item.totalSteps}',
                style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold),
              ),
            ],
          ),
          const SizedBox(height: 6),
          ClipRRect(
            borderRadius: BorderRadius.circular(6),
            child: LinearProgressIndicator(
              value: progress,
              minHeight: 6,
              backgroundColor: isDark ? Colors.white12 : Colors.black12,
              valueColor: const AlwaysStoppedAnimation<Color>(AppTheme.accentGold),
            ),
          ),
          const SizedBox(height: 10),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                '${loc.get('admin_oversight_evidences')}: ${item.totalEvidences} (${item.verifiedEvidences} ${loc.get('admin_perf_status_approved')})',
                style: TextStyle(fontSize: 11, color: colorScheme.onSurfaceVariant),
              ),
              Text(
                item.startedAt.isNotEmpty ? item.startedAt.split('T')[0] : item.assignedAt.split('T')[0],
                style: TextStyle(fontSize: 11, color: colorScheme.onSurfaceVariant),
              ),
            ],
          ),
        ],
      ),
    );
  }

  // =============================================================
  // SECTION C: Decision History & Audit Records
  // =============================================================

  Widget _buildDecisionHistorySection(AppLocalizations loc, bool isDark, ColorScheme colorScheme) {
    final overview = _overviewData;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Text(
          loc.get('admin_tab_history'),
          style: const TextStyle(fontSize: 15, fontWeight: FontWeight.bold),
        ),
        const SizedBox(height: 10),
        if (_isLoadingOverview)
          const Padding(
            padding: EdgeInsets.symmetric(vertical: 30),
            child: Center(child: CircularProgressIndicator(color: AppTheme.accentGold)),
          )
        else if (overview == null || overview.recentHistory.isEmpty)
          Container(
            padding: const EdgeInsets.all(24),
            decoration: BoxDecoration(
              color: isDark ? const Color(0xFF0F2E22) : Colors.white,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: colorScheme.outlineVariant.withValues(alpha: 0.3)),
            ),
            child: Column(
              children: [
                Icon(Icons.history_toggle_off_rounded, size: 40, color: Colors.grey.shade500),
                const SizedBox(height: 10),
                Text(
                  loc.get('admin_history_empty'),
                  style: TextStyle(fontSize: 13, color: colorScheme.onSurfaceVariant),
                  textAlign: TextAlign.center,
                ),
              ],
            ),
          )
        else
          ...overview.recentHistory.map((h) => _buildHistoryCard(h, loc, isDark, colorScheme)),
      ],
    );
  }

  Widget _buildHistoryCard(
    AdminReviewDecisionAuditItem item,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF0F2E22) : Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: colorScheme.outlineVariant.withValues(alpha: 0.25)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Expanded(
                child: Text(
                  _formatActionTypeLabel(item.actionType, loc),
                  style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.bold),
                ),
              ),
              Text(
                item.createdAt.split('T')[0],
                style: TextStyle(fontSize: 11, color: colorScheme.onSurfaceVariant),
              ),
            ],
          ),
          const SizedBox(height: 4),
          Text(
            '${loc.get('admin_history_actor')} ${item.actorName} (${item.actorRole})',
            style: TextStyle(fontSize: 12, color: colorScheme.onSurfaceVariant),
          ),
          if (item.targetEntity.isNotEmpty) ...[
            const SizedBox(height: 2),
            Text(
              '${loc.get('admin_history_target')} ${item.targetEntity} #${item.targetId ?? ''}',
              style: TextStyle(fontSize: 11, color: colorScheme.onSurfaceVariant),
            ),
          ],
        ],
      ),
    );
  }

  String _formatActionTypeLabel(String actionType, AppLocalizations loc) {
    return AdminFormatters.formatAuditEvent(loc, actionType);
  }

  Widget _buildErrorView(AppLocalizations loc, ColorScheme colorScheme) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 30),
      child: Column(
        children: [
          const Icon(Icons.error_outline_rounded, color: Colors.red, size: 40),
          const SizedBox(height: 10),
          Text(_errorMessage!, textAlign: TextAlign.center),
          const SizedBox(height: 14),
          ElevatedButton.icon(
            onPressed: () => _fetchApplications(page: 1, reset: true),
            icon: const Icon(Icons.refresh_rounded, size: 16),
            label: Text(loc.get('btn_retry')),
          ),
        ],
      ),
    );
  }

  Widget _buildEmptyView(AppLocalizations loc, ColorScheme colorScheme) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 40),
      child: Column(
        children: [
          Icon(Icons.search_off_rounded, size: 48, color: Colors.grey.shade500),
          const SizedBox(height: 12),
          Text(
            loc.get('admin_perf_empty_applications'),
            style: TextStyle(fontSize: 13.5, color: colorScheme.onSurfaceVariant),
            textAlign: TextAlign.center,
          ),
        ],
      ),
    );
  }
}
