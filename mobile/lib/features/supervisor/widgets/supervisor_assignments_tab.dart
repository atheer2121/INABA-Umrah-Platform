import 'dart:async';
import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../../core/errors/exceptions.dart';
import '../models/supervisor_assignment_models.dart';
import '../screens/supervisor_assignment_details_screen.dart';
import '../services/supervisor_service.dart';
import '../utils/supervisor_formatters.dart';

/// Tab 2: Supervisor Field Assignments Management & Ritual Tracking Workspace
class SupervisorAssignmentsTab extends StatefulWidget {
  final SupervisorService service;
  final VoidCallback? onNavigateToReviews;

  const SupervisorAssignmentsTab({
    super.key,
    required this.service,
    this.onNavigateToReviews,
  });

  @override
  State<SupervisorAssignmentsTab> createState() => SupervisorAssignmentsTabState();
}

class SupervisorAssignmentsTabState extends State<SupervisorAssignmentsTab> {
  final ScrollController _scrollController = ScrollController();
  final TextEditingController _searchController = TextEditingController();

  Timer? _searchDebounce;
  int _requestSequence = 0;

  bool _isInitialLoading = true;
  bool _isLoadingMore = false;
  bool _isRefreshing = false;
  String? _errorMessage;

  List<SupervisorAssignmentItem> _items = [];
  SupervisorAssignmentsMetrics? _metrics;

  int _currentPage = 1;
  int _totalPages = 1;
  int _totalCount = 0;
  bool _hasMore = false;

  String? _selectedStatus; // null means all
  String _selectedSort = 'newest';
  String _searchQuery = '';

  @override
  void initState() {
    super.initState();
    _scrollController.addListener(_onScroll);
    _loadAssignments(page: 1, resetList: true);
  }

  @override
  void dispose() {
    _searchDebounce?.cancel();
    _scrollController.dispose();
    _searchController.dispose();
    super.dispose();
  }

  void _onScroll() {
    if (_scrollController.position.pixels >=
        _scrollController.position.maxScrollExtent - 250) {
      if (!_isLoadingMore && !_isInitialLoading && _hasMore && _currentPage < _totalPages) {
        _loadAssignments(page: _currentPage + 1, resetList: false);
      }
    }
  }

  void _onSearchInputChanged(String val) {
    _searchDebounce?.cancel();
    _searchDebounce = Timer(const Duration(milliseconds: 400), () {
      if (!mounted) return;
      setState(() {
        _searchQuery = val.trim();
      });
      _loadAssignments(page: 1, resetList: true);
    });
  }

  void _clearSearch() {
    _searchController.clear();
    _searchDebounce?.cancel();
    setState(() {
      _searchQuery = '';
    });
    _loadAssignments(page: 1, resetList: true);
  }

  void _onStatusSelected(String? status) {
    if (_selectedStatus == status) return;
    setState(() {
      _selectedStatus = status;
    });
    _loadAssignments(page: 1, resetList: true);
  }

  void _onSortChanged(String sort) {
    if (_selectedSort == sort) return;
    setState(() {
      _selectedSort = sort;
    });
    _loadAssignments(page: 1, resetList: true);
  }

  Future<void> refresh() async {
    if (_isRefreshing || _isLoadingMore) return;
    await _loadAssignments(page: 1, resetList: true, isRefresh: true);
  }

  Future<void> _loadAssignments({
    required int page,
    required bool resetList,
    bool isRefresh = false,
  }) async {
    final currentSeq = ++_requestSequence;

    if (resetList) {
      setState(() {
        if (isRefresh) {
          _isRefreshing = true;
        } else {
          _isInitialLoading = true;
        }
        _errorMessage = null;
      });
    } else {
      setState(() {
        _isLoadingMore = true;
      });
    }

    try {
      final response = await widget.service.getAssignments(
        page: page,
        perPage: 15,
        query: _searchQuery.isNotEmpty ? _searchQuery : null,
        status: _selectedStatus,
        sort: _selectedSort,
      );

      // Protect against stale async responses
      if (!mounted || currentSeq != _requestSequence) return;

      setState(() {
        if (resetList) {
          _items = response.items;
          _isInitialLoading = false;
          _isRefreshing = false;
        } else {
          _items.addAll(response.items);
          _isLoadingMore = false;
        }

        _metrics = response.metrics;
        _currentPage = response.pagination.page;
        _totalPages = response.pagination.totalPages;
        _totalCount = response.pagination.total;
        _hasMore = response.pagination.hasMore;
        _errorMessage = null;
      });
    } on ApiException catch (e) {
      if (!mounted || currentSeq != _requestSequence) return;
      setState(() {
        _errorMessage = e.message;
        _isInitialLoading = false;
        _isLoadingMore = false;
        _isRefreshing = false;
      });
    } catch (e) {
      if (!mounted || currentSeq != _requestSequence) return;
      setState(() {
        _errorMessage = e.toString();
        _isInitialLoading = false;
        _isLoadingMore = false;
        _isRefreshing = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final colorScheme = theme.colorScheme;

    return RefreshIndicator(
      color: AppTheme.accentGold,
      backgroundColor: isDark ? AppTheme.darkBgSurface : Colors.white,
      onRefresh: refresh,
      child: CustomScrollView(
        controller: _scrollController,
        physics: const AlwaysScrollableScrollPhysics(),
        slivers: [
          // Operational Metrics Overview
          SliverToBoxAdapter(
            child: Padding(
              padding: const EdgeInsets.fromLTRB(16, 16, 16, 8),
              child: _buildMetricsHeader(context, loc, isDark, colorScheme),
            ),
          ),

          // Search Bar & Filter Controls
          SliverToBoxAdapter(
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
              child: _buildSearchAndFilterControls(context, loc, isDark, colorScheme),
            ),
          ),

          // Status Filter Chips
          SliverToBoxAdapter(
            child: Padding(
              padding: const EdgeInsets.only(bottom: 12),
              child: _buildStatusFilterChips(context, loc, isDark, colorScheme),
            ),
          ),

          // Content States: Loading, Error, Empty, or List of Cards
          if (_isInitialLoading)
            const SliverFillRemaining(
              hasScrollBody: false,
              child: Center(
                child: CircularProgressIndicator(color: AppTheme.accentGold),
              ),
            )
          else if (_errorMessage != null)
            SliverFillRemaining(
              hasScrollBody: false,
              child: _buildErrorState(context, loc, isDark, colorScheme),
            )
          else if (_items.isEmpty)
            SliverFillRemaining(
              hasScrollBody: false,
              child: _buildEmptyState(context, loc, isDark, colorScheme),
            )
          else ...[
            // Items count info banner
            SliverToBoxAdapter(
              child: Padding(
                padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 4),
                child: Row(
                  children: [
                    Text(
                      '${loc.get('admin_kpi_assignments')} ($_totalCount)',
                      style: TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w600,
                        color: colorScheme.onSurfaceVariant,
                      ),
                    ),
                    const Spacer(),
                    if (_selectedStatus != null || _searchQuery.isNotEmpty)
                      GestureDetector(
                        onTap: () {
                          _searchController.clear();
                          setState(() {
                            _searchQuery = '';
                            _selectedStatus = null;
                          });
                          _loadAssignments(page: 1, resetList: true);
                        },
                        child: Text(
                          loc.get('close'),
                          style: const TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w600,
                            color: AppTheme.accentGold,
                          ),
                        ),
                      ),
                  ],
                ),
              ),
            ),

            // Assignment Cards List
            SliverPadding(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
              sliver: SliverList(
                delegate: SliverChildBuilderDelegate(
                  (context, index) {
                    final item = _items[index];
                    return Padding(
                      padding: const EdgeInsets.only(bottom: 14),
                      child: _buildAssignmentCard(
                        context,
                        item,
                        loc,
                        isDark,
                        colorScheme,
                      ),
                    );
                  },
                  childCount: _items.length,
                ),
              ),
            ),

            // Pagination Loading More Indicator
            if (_isLoadingMore)
              const SliverToBoxAdapter(
                child: Padding(
                  padding: EdgeInsets.symmetric(vertical: 20),
                  child: Center(
                    child: SizedBox(
                      width: 26,
                      height: 26,
                      child: CircularProgressIndicator(
                        strokeWidth: 2.5,
                        color: AppTheme.accentGold,
                      ),
                    ),
                  ),
                ),
              ),

            // Bottom safe padding
            const SliverToBoxAdapter(
              child: SizedBox(height: 32),
            ),
          ],
        ],
      ),
    );
  }

  // =========================================================================
  // METRICS OVERVIEW CARDS
  // =========================================================================
  Widget _buildMetricsHeader(
    BuildContext context,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    final m = _metrics;
    final total = m?.total ?? 0;
    final inProgress = m?.inProgress ?? 0;
    final awaitingReview = m?.awaitingReview ?? 0;
    final completed = m?.completed ?? 0;

    return LayoutBuilder(
      builder: (context, constraints) {
        final isWide = constraints.maxWidth >= 600;

        if (isWide) {
          return Row(
            children: [
              Expanded(
                child: _buildMetricCard(
                  context,
                  label: loc.get('total'),
                  count: total,
                  icon: Icons.assignment_outlined,
                  color: AppTheme.primary,
                  isSelected: _selectedStatus == null && _searchQuery.isEmpty,
                  onTap: () => _onStatusSelected(null),
                  isDark: isDark,
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: _buildMetricCard(
                  context,
                  label: loc.get('in_progress'),
                  count: inProgress,
                  icon: Icons.run_circle_outlined,
                  color: const Color(0xFFD97706),
                  isSelected: _selectedStatus == 'in_progress',
                  onTap: () => _onStatusSelected('in_progress'),
                  isDark: isDark,
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: _buildMetricCard(
                  context,
                  label: loc.get('supervisor_metric_pending_reviews'),
                  count: awaitingReview,
                  icon: Icons.rate_review_outlined,
                  color: const Color(0xFFE11D48),
                  isSelected: _selectedStatus == 'awaiting_review',
                  onTap: () => _onStatusSelected('awaiting_review'),
                  isDark: isDark,
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: _buildMetricCard(
                  context,
                  label: loc.get('status_completed'),
                  count: completed,
                  icon: Icons.check_circle_outline_rounded,
                  color: const Color(0xFF10B981),
                  isSelected: _selectedStatus == 'completed',
                  onTap: () => _onStatusSelected('completed'),
                  isDark: isDark,
                ),
              ),
            ],
          );
        }

        return Column(
          children: [
            Row(
              children: [
                Expanded(
                  child: _buildMetricCard(
                    context,
                    label: loc.get('total'),
                    count: total,
                    icon: Icons.assignment_outlined,
                    color: AppTheme.primary,
                    isSelected: _selectedStatus == null && _searchQuery.isEmpty,
                    onTap: () => _onStatusSelected(null),
                    isDark: isDark,
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: _buildMetricCard(
                    context,
                    label: loc.get('in_progress'),
                    count: inProgress,
                    icon: Icons.run_circle_outlined,
                    color: const Color(0xFFD97706),
                    isSelected: _selectedStatus == 'in_progress',
                    onTap: () => _onStatusSelected('in_progress'),
                    isDark: isDark,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 8),
            Row(
              children: [
                Expanded(
                  child: _buildMetricCard(
                    context,
                    label: loc.get('supervisor_metric_pending_reviews'),
                    count: awaitingReview,
                    icon: Icons.rate_review_outlined,
                    color: const Color(0xFFE11D48),
                    isSelected: _selectedStatus == 'awaiting_review',
                    onTap: () => _onStatusSelected('awaiting_review'),
                    isDark: isDark,
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: _buildMetricCard(
                    context,
                    label: loc.get('status_completed'),
                    count: completed,
                    icon: Icons.check_circle_outline_rounded,
                    color: const Color(0xFF10B981),
                    isSelected: _selectedStatus == 'completed',
                    onTap: () => _onStatusSelected('completed'),
                    isDark: isDark,
                  ),
                ),
              ],
            ),
          ],
        );
      },
    );
  }

  Widget _buildMetricCard(
    BuildContext context, {
    required String label,
    required int count,
    required IconData icon,
    required Color color,
    required bool isSelected,
    required VoidCallback onTap,
    required bool isDark,
  }) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(12),
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 200),
        padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 8),
        decoration: BoxDecoration(
          color: isSelected
              ? color.withAlpha(isDark ? 55 : 35)
              : (isDark ? const Color(0xFF14241C) : Colors.white),
          borderRadius: BorderRadius.circular(12),
          border: Border.all(
            color: isSelected ? color : (isDark ? Colors.white10 : Colors.black12),
            width: isSelected ? 1.5 : 1,
          ),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withAlpha(isDark ? 30 : 8),
              blurRadius: 4,
              offset: const Offset(0, 2),
            ),
          ],
        ),
        child: Column(
          children: [
            Icon(icon, size: 20, color: color),
            const SizedBox(height: 6),
            Text(
              '$count',
              style: TextStyle(
                fontSize: 16,
                fontWeight: FontWeight.bold,
                color: isDark ? Colors.white : AppTheme.primaryDark,
              ),
            ),
            const SizedBox(height: 2),
            Text(
              label,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: 10,
                color: isDark ? Colors.white70 : Colors.black54,
                fontWeight: FontWeight.w500,
              ),
            ),
          ],
        ),
      ),
    );
  }

  // =========================================================================
  // SEARCH & SORT CONTROLS
  // =========================================================================
  Widget _buildSearchAndFilterControls(
    BuildContext context,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    return Row(
      children: [
        // Search Input Field
        Expanded(
          child: Container(
            height: 46,
            decoration: BoxDecoration(
              color: isDark ? const Color(0xFF14241C) : Colors.white,
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: colorScheme.outlineVariant.withAlpha(80)),
            ),
            child: TextField(
              controller: _searchController,
              onChanged: _onSearchInputChanged,
              textInputAction: TextInputAction.search,
              decoration: InputDecoration(
                hintText: loc.get('search'),
                hintStyle: TextStyle(
                  fontSize: 13,
                  color: colorScheme.onSurfaceVariant.withAlpha(160),
                ),
                prefixIcon: const Icon(
                  Icons.search_rounded,
                  size: 20,
                  color: AppTheme.accentGold,
                ),
                suffixIcon: _searchController.text.isNotEmpty
                    ? IconButton(
                        icon: const Icon(Icons.clear_rounded, size: 18),
                        onPressed: _clearSearch,
                      )
                    : null,
                border: InputBorder.none,
                contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 11),
              ),
            ),
          ),
        ),
        const SizedBox(width: 10),

        // Sort Options Menu
        Container(
          height: 46,
          padding: const EdgeInsets.symmetric(horizontal: 8),
          decoration: BoxDecoration(
            color: isDark ? const Color(0xFF14241C) : Colors.white,
            borderRadius: BorderRadius.circular(12),
            border: Border.all(color: colorScheme.outlineVariant.withAlpha(80)),
          ),
          child: DropdownButtonHideUnderline(
            child: DropdownButton<String>(
              value: _selectedSort,
              icon: const Icon(Icons.sort_rounded, size: 20, color: AppTheme.primary),
              borderRadius: BorderRadius.circular(12),
              dropdownColor: isDark ? const Color(0xFF14241C) : Colors.white,
              items: const [
                DropdownMenuItem(
                  value: 'newest',
                  child: Text('الأحدث', style: TextStyle(fontSize: 12)),
                ),
                DropdownMenuItem(
                  value: 'oldest',
                  child: Text('الأقدم', style: TextStyle(fontSize: 12)),
                ),
              ],
              onChanged: (val) {
                if (val != null) _onSortChanged(val);
              },
            ),
          ),
        ),
      ],
    );
  }

  // =========================================================================
  // HORIZONTAL STATUS FILTER CHIPS
  // =========================================================================
  Widget _buildStatusFilterChips(
    BuildContext context,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    final chips = <({String? status, String label})>[
      (status: null, label: loc.get('total')),
      (status: 'in_progress', label: loc.get('in_progress')),
      (status: 'awaiting_review', label: loc.get('supervisor_metric_pending_reviews')),
      (status: 'accepted', label: loc.get('status_accepted')),
      (status: 'assigned', label: loc.get('status_assigned')),
      (status: 'completed', label: loc.get('status_completed')),
      (status: 'declined', label: loc.get('status_declined')),
    ];

    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      padding: const EdgeInsets.symmetric(horizontal: 16),
      child: Row(
        children: chips.map((c) {
          final isSelected = _selectedStatus == c.status;

          return Padding(
            padding: const EdgeInsetsDirectional.only(end: 8),
            child: ChoiceChip(
              label: Text(
                c.label,
                style: TextStyle(
                  fontSize: 12,
                  fontWeight: isSelected ? FontWeight.bold : FontWeight.normal,
                  color: isSelected
                      ? Colors.white
                      : (isDark ? Colors.white70 : AppTheme.primaryDark),
                ),
              ),
              selected: isSelected,
              selectedColor: AppTheme.primary,
              backgroundColor: isDark ? const Color(0xFF14241C) : Colors.grey.shade100,
              side: BorderSide(
                color: isSelected
                    ? AppTheme.primary
                    : (isDark ? Colors.white12 : Colors.grey.shade300),
              ),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
              onSelected: (_) => _onStatusSelected(c.status),
            ),
          );
        }).toList(),
      ),
    );
  }

  // =========================================================================
  // ASSIGNMENT CARD
  // =========================================================================
  Widget _buildAssignmentCard(
    BuildContext context,
    SupervisorAssignmentItem item,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    final statusColor = _getStatusColor(item.assignmentStatus);
    final statusLabel = _getStatusLabel(item.assignmentStatus, loc);
    final progress = item.ritualProgress;
    final hasPendingReview = progress.pendingEvidencesCount > 0;

    return Material(
      color: isDark ? const Color(0xFF0F261B) : Colors.white,
      borderRadius: BorderRadius.circular(16),
      elevation: isDark ? 2 : 1,
      shadowColor: Colors.black.withAlpha(25),
      child: InkWell(
        onTap: () => _openDetailsScreen(context, item),
        borderRadius: BorderRadius.circular(16),
        child: Container(
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(16),
            border: Border.all(
              color: hasPendingReview
                  ? AppTheme.accentGold.withAlpha(120)
                  : colorScheme.outlineVariant.withAlpha(70),
              width: hasPendingReview ? 1.5 : 1,
            ),
          ),
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Top Row: Request Number & Localized Status Pill
              Row(
                crossAxisAlignment: CrossAxisAlignment.center,
                children: [
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                    decoration: BoxDecoration(
                      color: AppTheme.primary.withAlpha(isDark ? 40 : 20),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Text(
                      item.requestNumber,
                      style: const TextStyle(
                        fontFamily: 'monospace',
                        fontWeight: FontWeight.bold,
                        fontSize: 13,
                        color: AppTheme.primary,
                      ),
                    ),
                  ),
                  const Spacer(),

                  // Status Pill
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                    decoration: BoxDecoration(
                      color: statusColor.withAlpha(isDark ? 45 : 25),
                      borderRadius: BorderRadius.circular(20),
                      border: Border.all(color: statusColor.withAlpha(120)),
                    ),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Container(
                          width: 6,
                          height: 6,
                          decoration: BoxDecoration(
                            shape: BoxShape.circle,
                            color: statusColor,
                          ),
                        ),
                        const SizedBox(width: 6),
                        Text(
                          statusLabel,
                          style: TextStyle(
                            fontSize: 11,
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

              // Middle: Performer & Beneficiary Information
              Row(
                children: [
                  Container(
                    width: 42,
                    height: 42,
                    decoration: BoxDecoration(
                      color: AppTheme.primary.withAlpha(35),
                      shape: BoxShape.circle,
                    ),
                    child: ClipOval(
                      child: (item.performer.avatarUrl != null && item.performer.avatarUrl!.isNotEmpty)
                          ? Image.network(
                              item.performer.avatarUrl!,
                              width: 42,
                              height: 42,
                              fit: BoxFit.cover,
                              errorBuilder: (context, error, stackTrace) => Center(
                                child: Text(
                                  item.performer.fullName.isNotEmpty
                                      ? item.performer.fullName.characters.first.toUpperCase()
                                      : 'P',
                                  style: const TextStyle(
                                    fontWeight: FontWeight.bold,
                                    color: AppTheme.primary,
                                    fontSize: 16,
                                  ),
                                ),
                              ),
                            )
                          : Center(
                              child: Text(
                                item.performer.fullName.isNotEmpty
                                    ? item.performer.fullName.characters.first.toUpperCase()
                                    : 'P',
                                style: const TextStyle(
                                  fontWeight: FontWeight.bold,
                                  color: AppTheme.primary,
                                  fontSize: 16,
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
                          item.performer.fullName,
                          style: const TextStyle(
                            fontWeight: FontWeight.bold,
                            fontSize: 14,
                          ),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                        const SizedBox(height: 3),
                        Text(
                          '${loc.get('beneficiary_name')}: ${item.beneficiary.fullName.isNotEmpty ? item.beneficiary.fullName : "—"}',
                          style: TextStyle(
                            fontSize: 12,
                            color: colorScheme.onSurfaceVariant,
                          ),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 14),

              // Ritual Stage Progression Bar
              Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Text(
                        loc.get('supervisor_overall_progress'),
                        style: TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.w600,
                          color: colorScheme.onSurfaceVariant,
                        ),
                      ),
                      const Spacer(),
                      // Current Stage Badge
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                        decoration: BoxDecoration(
                          color: _getStageColor(progress.currentStageOrder).withAlpha(30),
                          borderRadius: BorderRadius.circular(6),
                        ),
                        child: Text(
                          progress.getLocalizedStageName(loc.isRtl),
                          style: TextStyle(
                            fontSize: 10,
                            fontWeight: FontWeight.bold,
                            color: _getStageColor(progress.currentStageOrder),
                          ),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Text(
                        '${progress.percentage}% (${progress.completedSteps}/${progress.totalSteps})',
                        style: const TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.bold,
                          color: AppTheme.primary,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 6),
                  ClipRRect(
                    borderRadius: BorderRadius.circular(4),
                    child: LinearProgressIndicator(
                      value: (progress.percentage / 100.0).clamp(0.0, 1.0),
                      backgroundColor: isDark ? Colors.white10 : Colors.grey.shade200,
                      valueColor: AlwaysStoppedAnimation<Color>(
                        progress.percentage == 100
                            ? const Color(0xFF10B981)
                            : AppTheme.accentGold,
                      ),
                      minHeight: 6,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 12),

              // Divider
              Divider(height: 1, color: colorScheme.outlineVariant.withAlpha(40)),
              const SizedBox(height: 10),

              // Bottom Row: Date, Pending Reviews badge, and Action
              Wrap(
                alignment: WrapAlignment.spaceBetween,
                crossAxisAlignment: WrapCrossAlignment.center,
                spacing: 8,
                runSpacing: 8,
                children: [
                  Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(
                        Icons.calendar_today_outlined,
                        size: 13,
                        color: colorScheme.onSurfaceVariant,
                      ),
                      const SizedBox(width: 5),
                      Text(
                        SupervisorFormatters.formatDate(loc, item.assignedAt),
                        style: TextStyle(
                          fontSize: 11,
                          color: colorScheme.onSurfaceVariant,
                        ),
                      ),
                      if (item.approvedExecutionDate.isNotEmpty) ...[
                        const SizedBox(width: 8),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                          decoration: BoxDecoration(
                            color: AppTheme.accentGold.withAlpha(25),
                            borderRadius: BorderRadius.circular(6),
                            border: Border.all(color: AppTheme.accentGold.withAlpha(80)),
                          ),
                          child: Text(
                            '${loc.get('perf_approved_execution_date')}: ${SupervisorFormatters.formatDate(loc, item.approvedExecutionDate)}',
                            style: const TextStyle(
                              fontSize: 10,
                              fontWeight: FontWeight.bold,
                              color: AppTheme.accentGold,
                            ),
                          ),
                        ),
                      ],
                    ],
                  ),
                  Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      if (hasPendingReview) ...[
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                          decoration: BoxDecoration(
                            color: const Color(0xFFE11D48).withAlpha(20),
                            borderRadius: BorderRadius.circular(8),
                            border: Border.all(color: const Color(0xFFE11D48).withAlpha(80)),
                          ),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              const Icon(
                                Icons.mark_email_unread_outlined,
                                size: 12,
                                color: Color(0xFFE11D48),
                              ),
                              const SizedBox(width: 4),
                              Text(
                                '${progress.pendingEvidencesCount} ${loc.get('supervisor_metric_pending_reviews')}',
                                style: const TextStyle(
                                  fontSize: 10,
                                  fontWeight: FontWeight.bold,
                                  color: Color(0xFFE11D48),
                                ),
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(width: 8),
                      ],
                      Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Text(
                            loc.get('assignment_details'),
                            style: const TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.bold,
                              color: AppTheme.primary,
                            ),
                          ),
                          const SizedBox(width: 2),
                          const Icon(
                            Icons.arrow_forward_ios_rounded,
                            size: 11,
                            color: AppTheme.primary,
                          ),
                        ],
                      ),
                    ],
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }

  // =========================================================================
  // EMPTY & ERROR STATES
  // =========================================================================
  Widget _buildEmptyState(
    BuildContext context,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    final isFiltered = _searchQuery.isNotEmpty || _selectedStatus != null;

    return Center(
      child: Padding(
        padding: const EdgeInsets.all(32),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              padding: const EdgeInsets.all(20),
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                color: AppTheme.primary.withAlpha(isDark ? 40 : 20),
              ),
              child: Icon(
                isFiltered ? Icons.search_off_rounded : Icons.assignment_turned_in_outlined,
                size: 48,
                color: AppTheme.primary,
              ),
            ),
            const SizedBox(height: 16),
            Text(
              isFiltered
                  ? 'لم يتم العثور على تكليفات مطابقة لمعايير البحث'
                  : 'لا توجد تكليفات مسندة حالياً في هذا النطاق',
              textAlign: TextAlign.center,
              style: const TextStyle(
                fontWeight: FontWeight.bold,
                fontSize: 15,
              ),
            ),
            const SizedBox(height: 8),
            Text(
              isFiltered
                  ? 'يرجى تجربة كلمات بحث أخرى أو تغيير تصفية الحالة'
                  : 'التكليفات المعتمدة للمؤدين ستظهر هنا فور إسنادها وتوزيعها',
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: 13,
                color: colorScheme.onSurfaceVariant,
              ),
            ),
            if (isFiltered) ...[
              const SizedBox(height: 18),
              OutlinedButton.icon(
                style: OutlinedButton.styleFrom(
                  foregroundColor: AppTheme.primary,
                  side: const BorderSide(color: AppTheme.primary),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                ),
                onPressed: () {
                  _searchController.clear();
                  setState(() {
                    _searchQuery = '';
                    _selectedStatus = null;
                  });
                  _loadAssignments(page: 1, resetList: true);
                },
                icon: const Icon(Icons.clear_all_rounded, size: 18),
                label: Text(loc.get('close')),
              ),
            ],
          ],
        ),
      ),
    );
  }

  Widget _buildErrorState(
    BuildContext context,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(Icons.error_outline_rounded, color: Colors.redAccent, size: 48),
            const SizedBox(height: 14),
            Text(
              _errorMessage ?? 'حدث خطأ أثناء تحميل التكليفات',
              textAlign: TextAlign.center,
              style: const TextStyle(fontSize: 14),
            ),
            const SizedBox(height: 18),
            ElevatedButton.icon(
              style: ElevatedButton.styleFrom(
                backgroundColor: AppTheme.primary,
                foregroundColor: Colors.white,
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                padding: const EdgeInsets.symmetric(horizontal: 22, vertical: 10),
              ),
              onPressed: () => _loadAssignments(page: 1, resetList: true),
              icon: const Icon(Icons.refresh_rounded, size: 18),
              label: Text(loc.get('retry')),
            ),
          ],
        ),
      ),
    );
  }

  // =========================================================================
  // NAVIGATION & HELPERS
  // =========================================================================
  void _openDetailsScreen(BuildContext context, SupervisorAssignmentItem item) {
    Navigator.push(
      context,
      MaterialPageRoute(
        builder: (_) => SupervisorAssignmentDetailsScreen(
          assignmentId: item.id,
          requestNumber: item.requestNumber,
        ),
      ),
    ).then((_) {
      // Keep filters and silently refresh list when returning
      _loadAssignments(page: 1, resetList: true, isRefresh: true);
    });
  }

  Color _getStatusColor(String status) {
    switch (status.toLowerCase()) {
      case 'in_progress':
        return const Color(0xFFD97706);
      case 'accepted':
        return AppTheme.primary;
      case 'assigned':
        return const Color(0xFF0284C7);
      case 'completed':
        return const Color(0xFF10B981);
      case 'declined':
      case 'cancelled':
        return const Color(0xFFE11D48);
      default:
        return Colors.grey;
    }
  }

  String _getStatusLabel(String status, AppLocalizations loc) {
    switch (status.toLowerCase()) {
      case 'in_progress':
        return loc.get('in_progress');
      case 'accepted':
        return loc.get('status_accepted');
      case 'assigned':
        return loc.get('status_assigned');
      case 'completed':
        return loc.get('status_completed');
      case 'declined':
        return loc.get('status_declined');
      case 'cancelled':
        return loc.get('status_cancelled');
      default:
        return status;
    }
  }

  Color _getStageColor(int stage) {
    switch (stage) {
      case 1:
        return AppTheme.primary;
      case 2:
        return const Color(0xFFD97706);
      case 3:
        return const Color(0xFF0284C7);
      case 4:
        return const Color(0xFF7C3AED);
      default:
        return AppTheme.primary;
    }
  }
}
