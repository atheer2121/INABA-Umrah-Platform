import 'dart:async';
import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../../core/errors/exceptions.dart';
import '../models/performer_assignment_model.dart';
import '../models/performer_dashboard_model.dart';
import '../services/performer_service.dart';
import '../utils/performer_formatters.dart';
import 'performer_assignment_details_sheet.dart';

/// Production-Grade Performer Assignments Screen (Phase 2.5 Premium Redesign)
/// Tab 1: التكليفات (Assignments)
/// Real server-side filtered, debounced searched, paginated, and actionable assignments view.
class PerformerAssignmentsTab extends StatefulWidget {
  final ValueChanged<int>? onNavigateToTab;

  const PerformerAssignmentsTab({
    super.key,
    this.onNavigateToTab,
  });

  @override
  State<PerformerAssignmentsTab> createState() => _PerformerAssignmentsTabState();
}

class _PerformerAssignmentsTabState extends State<PerformerAssignmentsTab> {
  final PerformerService _performerService = PerformerService();
  final TextEditingController _searchController = TextEditingController();

  Timer? _debounceTimer;
  int _activeRequestId = 0;

  String _selectedStatus = 'all'; // all, assigned, accepted, in_progress, completed
  String _searchQuery = '';
  int _currentPage = 1;
  bool _isLoading = true;
  bool _isLoadingMore = false;
  bool _isSearching = false;
  String? _errorMessage;

  PerformerAssignmentsPageModel _pageData = const PerformerAssignmentsPageModel.empty();
  List<PerformerAssignmentItemModel> _items = [];

  @override
  void initState() {
    super.initState();
    _fetchAssignments(refresh: true);
  }

  @override
  void dispose() {
    _debounceTimer?.cancel();
    _searchController.dispose();
    super.dispose();
  }

  Future<void> _fetchAssignments({bool refresh = false}) async {
    final currentRequestId = ++_activeRequestId;

    if (refresh) {
      setState(() {
        _isLoading = true;
        _errorMessage = null;
        _currentPage = 1;
      });
    } else {
      setState(() => _isLoadingMore = true);
    }

    try {
      final pageToLoad = refresh ? 1 : _currentPage + 1;
      final result = await _performerService.getAssignments(
        status: _selectedStatus == 'all' ? null : _selectedStatus,
        query: _searchQuery.isEmpty ? null : _searchQuery,
        page: pageToLoad,
        perPage: 15,
        sort: 'newest',
      );

      if (!mounted || currentRequestId != _activeRequestId) return;

      setState(() {
        _pageData = result;
        if (refresh) {
          _items = List.from(result.items);
          _currentPage = 1;
        } else {
          _items.addAll(result.items);
          _currentPage = pageToLoad;
        }
        _isLoading = false;
        _isLoadingMore = false;
        _isSearching = false;
      });
    } catch (e) {
      if (!mounted || currentRequestId != _activeRequestId) return;
      setState(() {
        _isLoading = false;
        _isLoadingMore = false;
        _isSearching = false;
        _errorMessage = e is ApiException ? e.message : e.toString();
      });
    }
  }

  void _onFilterChanged(String status) {
    if (_selectedStatus == status) return;
    setState(() {
      _selectedStatus = status;
    });
    _fetchAssignments(refresh: true);
  }

  void _onSearchChanged(String val) {
    _debounceTimer?.cancel();
    setState(() {
      _isSearching = val.trim().isNotEmpty;
    });

    _debounceTimer = Timer(const Duration(milliseconds: 450), () {
      if (!mounted) return;
      final trimmed = val.trim();
      if (trimmed != _searchQuery) {
        setState(() {
          _searchQuery = trimmed;
        });
        _fetchAssignments(refresh: true);
      } else {
        setState(() => _isSearching = false);
      }
    });
  }

  void _onSearchSubmitted(String val) {
    _debounceTimer?.cancel();
    final trimmed = val.trim();
    if (trimmed != _searchQuery) {
      setState(() {
        _searchQuery = trimmed;
        _isSearching = false;
      });
      _fetchAssignments(refresh: true);
    }
  }

  void _clearSearch() {
    _debounceTimer?.cancel();
    _searchController.clear();
    if (_searchQuery.isNotEmpty) {
      setState(() {
        _searchQuery = '';
        _isSearching = false;
      });
      _fetchAssignments(refresh: true);
    } else {
      setState(() => _isSearching = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final colorScheme = theme.colorScheme;

    return RefreshIndicator(
      onRefresh: () => _fetchAssignments(refresh: true),
      color: colorScheme.primary,
      child: Column(
        children: [
          // -------------------------------------------------------------
          // Top Controls: Compact Intro + Search + Status Filter Chips
          // -------------------------------------------------------------
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 10),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                // A. Compact Section Context (no duplicate heading)
                _buildCompactContext(loc, isDark, colorScheme),
                const SizedBox(height: 10),

                // B. Premium Search Bar with Debounce & Real Feedback
                _buildSearchBar(loc, isDark, colorScheme),
                const SizedBox(height: 10),

                // C. Status Filter Chips with Dynamic Real Counts
                _buildFilterChips(loc, isDark, colorScheme),
              ],
            ),
          ),
          Divider(
            height: 1,
            color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
          ),

          // -------------------------------------------------------------
          // Assignments List / States
          // -------------------------------------------------------------
          Expanded(
            child: _buildListBody(loc, isDark, colorScheme),
          ),
        ],
      ),
    );
  }

  /// A. Compact Section Introduction
  /// Localized explanation without duplicating the Header title
  Widget _buildCompactContext(AppLocalizations loc, bool isDark, ColorScheme colorScheme) {
    final totalCount = _pageData.total;

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 9),
      decoration: BoxDecoration(
        color: isDark
            ? colorScheme.surfaceContainerHighest.withValues(alpha: 0.5)
            : AppTheme.bgSubtle,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
          width: 0.9,
        ),
      ),
      child: Row(
        children: [
          Container(
            padding: const EdgeInsets.all(5.5),
            decoration: BoxDecoration(
              color: colorScheme.primary.withValues(alpha: 0.1),
              borderRadius: BorderRadius.circular(7),
            ),
            child: Icon(
              Icons.assignment_outlined,
              color: colorScheme.primary,
              size: 16,
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              loc.get('perf_assignments_desc'),
              style: TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.w500,
                color: colorScheme.onSurfaceVariant,
                height: 1.25,
              ),
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
            ),
          ),
          if (!_isLoading && totalCount > 0) ...[
            const SizedBox(width: 8),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
              decoration: BoxDecoration(
                color: colorScheme.primary.withValues(alpha: 0.08),
                borderRadius: BorderRadius.circular(8),
                border: Border.all(
                  color: colorScheme.primary.withValues(alpha: 0.2),
                  width: 0.8,
                ),
              ),
              child: Text(
                '$totalCount',
                style: TextStyle(
                  fontSize: 11.5,
                  fontWeight: FontWeight.bold,
                  color: colorScheme.primary,
                ),
                textDirection: TextDirection.ltr,
              ),
            ),
          ],
        ],
      ),
    );
  }

  /// B. Premium Search Bar with instant debounce, clear action, and indicator
  Widget _buildSearchBar(AppLocalizations loc, bool isDark, ColorScheme colorScheme) {
    return Container(
      decoration: BoxDecoration(
        color: isDark ? colorScheme.surface : Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: _searchQuery.isNotEmpty
              ? colorScheme.primary.withValues(alpha: 0.6)
              : (isDark ? AppTheme.darkBorder : AppTheme.borderColor),
          width: _searchQuery.isNotEmpty ? 1.2 : 1,
        ),
        boxShadow: [
          BoxShadow(
            color: colorScheme.shadow.withValues(alpha: 0.03),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: TextField(
        controller: _searchController,
        textInputAction: TextInputAction.search,
        onChanged: _onSearchChanged,
        onSubmitted: _onSearchSubmitted,
        style: TextStyle(fontSize: 13.5, color: colorScheme.onSurface),
        decoration: InputDecoration(
          hintText: loc.get('perf_search_hint'),
          hintStyle: TextStyle(
            fontSize: 13,
            color: colorScheme.onSurfaceVariant.withValues(alpha: 0.7),
          ),
          prefixIcon: Icon(
            Icons.search_rounded,
            color: _searchQuery.isNotEmpty ? colorScheme.primary : colorScheme.onSurfaceVariant,
            size: 20,
          ),
          suffixIcon: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              if (_isSearching)
                Padding(
                  padding: const EdgeInsetsDirectional.only(end: 8),
                  child: SizedBox(
                    width: 16,
                    height: 16,
                    child: CircularProgressIndicator(
                      strokeWidth: 2,
                      color: colorScheme.primary,
                    ),
                  ),
                ),
              if (_searchController.text.isNotEmpty)
                IconButton(
                  icon: const Icon(Icons.cancel_rounded, size: 18),
                  color: colorScheme.onSurfaceVariant,
                  tooltip: loc.get('common_cancel'),
                  onPressed: _clearSearch,
                ),
            ],
          ),
          border: InputBorder.none,
          contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
        ),
      ),
    );
  }

  /// C. Status Filter Chips with real server counts and deep emerald selected state
  Widget _buildFilterChips(AppLocalizations loc, bool isDark, ColorScheme colorScheme) {
    final counts = _pageData.countsByStatus;

    final filters = [
      _FilterOption('all', loc.get('perf_filter_all'), counts['all'] ?? 0),
      _FilterOption('assigned', loc.get('perf_filter_assigned'), counts['assigned'] ?? 0),
      _FilterOption('accepted', loc.get('perf_filter_accepted'), counts['accepted'] ?? 0),
      _FilterOption('in_progress', loc.get('perf_filter_in_progress'), counts['in_progress'] ?? 0),
      _FilterOption('completed', loc.get('perf_filter_completed'), counts['completed'] ?? 0),
    ];

    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      physics: const BouncingScrollPhysics(),
      child: Row(
        children: filters.map((f) {
          final isSelected = _selectedStatus == f.key;
          return Padding(
            padding: const EdgeInsetsDirectional.only(end: 8),
            child: ChoiceChip(
              selected: isSelected,
              showCheckmark: false,
              label: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Text(f.label),
                  if (f.count > 0) ...[
                    const SizedBox(width: 6),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 1.5),
                      decoration: BoxDecoration(
                        color: isSelected
                            ? AppTheme.accentGold
                            : colorScheme.primary.withValues(alpha: 0.1),
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: Text(
                        '${f.count}',
                        style: TextStyle(
                          fontSize: 10.5,
                          fontWeight: FontWeight.bold,
                          color: isSelected ? AppTheme.primaryDark : colorScheme.primary,
                        ),
                      ),
                    ),
                  ],
                ],
              ),
              selectedColor: AppTheme.primary,
              backgroundColor: isDark ? colorScheme.surface : Colors.white,
              labelStyle: TextStyle(
                fontSize: 12,
                fontWeight: isSelected ? FontWeight.bold : FontWeight.w500,
                color: isSelected ? Colors.white : colorScheme.onSurface,
              ),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(12),
                side: BorderSide(
                  color: isSelected
                      ? AppTheme.accentGold.withValues(alpha: 0.5)
                      : (isDark ? AppTheme.darkBorder : AppTheme.borderColor),
                  width: isSelected ? 1.2 : 1,
                ),
              ),
              onSelected: (_) => _onFilterChanged(f.key),
            ),
          );
        }).toList(),
      ),
    );
  }

  /// List Body orchestrating distinct Loading, Error, Empty, and Success states
  Widget _buildListBody(AppLocalizations loc, bool isDark, ColorScheme colorScheme) {
    if (_isLoading) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(32.0),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              CircularProgressIndicator(color: colorScheme.primary),
              const SizedBox(height: 14),
              Text(
                loc.get('common_loading'),
                style: TextStyle(fontSize: 13, color: colorScheme.onSurfaceVariant),
              ),
            ],
          ),
        ),
      );
    }

    if (_errorMessage != null && _items.isEmpty) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24.0),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: colorScheme.error.withValues(alpha: 0.1),
                  shape: BoxShape.circle,
                ),
                child: Icon(Icons.cloud_off_rounded, size: 40, color: colorScheme.error),
              ),
              const SizedBox(height: 16),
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
                onPressed: () => _fetchAssignments(refresh: true),
                icon: const Icon(Icons.refresh_rounded, size: 16),
                label: Text(loc.get('common_retry')),
                style: ElevatedButton.styleFrom(
                  backgroundColor: colorScheme.primary,
                  foregroundColor: Colors.white,
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                  padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 11),
                ),
              ),
            ],
          ),
        ),
      );
    }

    if (_items.isEmpty) {
      final isSearching = _searchQuery.isNotEmpty;
      final isFiltered = _selectedStatus != 'all';

      return Center(
        child: SingleChildScrollView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.all(32.0),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                padding: const EdgeInsets.all(18),
                decoration: BoxDecoration(
                  color: isDark
                      ? colorScheme.surfaceContainerHighest
                      : AppTheme.bgSubtle,
                  shape: BoxShape.circle,
                ),
                child: Icon(
                  isSearching
                      ? Icons.search_off_rounded
                      : (isFiltered ? Icons.filter_list_off_rounded : Icons.assignment_outlined),
                  size: 44,
                  color: colorScheme.onSurfaceVariant.withValues(alpha: 0.6),
                ),
              ),
              const SizedBox(height: 16),
              Text(
                isSearching
                    ? loc.get('support_search_no_results')
                    : (isFiltered
                        ? loc.get('perf_no_assignments_filter')
                        : loc.get('perf_assignments_empty_title')),
                style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.bold),
                textAlign: TextAlign.center,
              ),
              const SizedBox(height: 8),
              Text(
                isSearching
                    ? loc.get('support_search_no_results_desc')
                    : (isFiltered
                        ? loc.get('perf_assignments_desc')
                        : loc.get('perf_assignments_empty_desc')),
                style: TextStyle(
                  fontSize: 12.5,
                  color: colorScheme.onSurfaceVariant,
                  height: 1.35,
                ),
                textAlign: TextAlign.center,
              ),
              const SizedBox(height: 18),
              if (isSearching)
                OutlinedButton.icon(
                  onPressed: _clearSearch,
                  icon: const Icon(Icons.clear_rounded, size: 16),
                  label: Text(loc.get('common_cancel')),
                  style: OutlinedButton.styleFrom(
                    foregroundColor: colorScheme.primary,
                    side: BorderSide(color: colorScheme.primary.withValues(alpha: 0.3)),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                )
              else if (isFiltered)
                FilledButton.tonalIcon(
                  onPressed: () => _onFilterChanged('all'),
                  icon: const Icon(Icons.all_inclusive_rounded, size: 16),
                  label: Text(loc.get('perf_filter_all')),
                  style: FilledButton.styleFrom(
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                ),
            ],
          ),
        ),
      );
    }

    return ListView.separated(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      itemCount: _items.length + (_pageData.hasMore ? 1 : 0),
      separatorBuilder: (context, index) => const SizedBox(height: 12),
      itemBuilder: (context, index) {
        if (index == _items.length) {
          // Pagination loader / Load More Button
          return Center(
            child: Padding(
              padding: const EdgeInsets.symmetric(vertical: 14),
              child: _isLoadingMore
                  ? CircularProgressIndicator(color: colorScheme.primary, strokeWidth: 2.5)
                  : OutlinedButton.icon(
                      onPressed: () => _fetchAssignments(refresh: false),
                      icon: const Icon(Icons.keyboard_arrow_down_rounded, size: 18),
                      label: Text(loc.get('common_view_more')),
                      style: OutlinedButton.styleFrom(
                        foregroundColor: colorScheme.primary,
                        side: BorderSide(color: colorScheme.primary.withValues(alpha: 0.3)),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                        padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 10),
                      ),
                    ),
            ),
          );
        }

        final item = _items[index];
        return _buildAssignmentCard(item, loc, isDark, colorScheme);
      },
    );
  }

  /// D. Premium Assignment Card matching Approved Reference
  /// Displays request reference, status badge, beneficiary name (WITHOUT redundant circular avatar),
  /// localized condition pill, assigned date, and contextual View Details action.
  Widget _buildAssignmentCard(
    PerformerAssignmentItemModel item,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    final statusColor = PerformerFormatters.statusColor(item.assignmentStatus);
    final statusLabel = PerformerFormatters.formatStatus(loc, item.assignmentStatus);
    final localizedCondition = PerformerFormatters.formatCondition(loc, item.beneficiaryCondition);

    return Container(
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
            blurRadius: 10,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          borderRadius: BorderRadius.circular(16),
          onTap: () => _openDetailsSheet(item.assignmentId),
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // Top Row: Request Reference & Localized Status Badge
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3.5),
                      decoration: BoxDecoration(
                        color: colorScheme.primary.withValues(alpha: 0.08),
                        borderRadius: BorderRadius.circular(8),
                        border: Border.all(
                          color: colorScheme.primary.withValues(alpha: 0.2),
                          width: 0.8,
                        ),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Icon(
                            Icons.tag_rounded,
                            size: 13,
                            color: colorScheme.primary,
                          ),
                          const SizedBox(width: 3),
                          Text(
                            item.requestNumber,
                            style: TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.bold,
                              color: colorScheme.primary,
                              letterSpacing: 0.2,
                            ),
                            textDirection: TextDirection.ltr,
                          ),
                        ],
                      ),
                    ),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                      decoration: BoxDecoration(
                        color: statusColor.withValues(alpha: 0.12),
                        borderRadius: BorderRadius.circular(20),
                        border: Border.all(
                          color: statusColor.withValues(alpha: 0.35),
                          width: 0.9,
                        ),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Container(
                            width: 6.5,
                            height: 6.5,
                            decoration: BoxDecoration(
                              color: statusColor,
                              shape: BoxShape.circle,
                            ),
                          ),
                          const SizedBox(width: 6),
                          Text(
                            statusLabel,
                            style: TextStyle(
                              fontSize: 11.5,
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

                // Primary Title: Beneficiary Full Name (NO redundant circular avatar)
                Text(
                  item.beneficiaryName,
                  style: TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.bold,
                    color: colorScheme.onSurface,
                    height: 1.25,
                  ),
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                ),

                // Beneficiary Condition & Secondary Info
                if (localizedCondition.isNotEmpty || (item.city != null && item.city!.isNotEmpty)) ...[
                  const SizedBox(height: 7),
                  Wrap(
                    spacing: 6,
                    runSpacing: 4,
                    children: [
                      if (localizedCondition.isNotEmpty)
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2.5),
                          decoration: BoxDecoration(
                            color: colorScheme.secondary.withValues(alpha: 0.1),
                            borderRadius: BorderRadius.circular(6),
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
                      if (item.city != null && item.city!.isNotEmpty)
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2.5),
                          decoration: BoxDecoration(
                            color: colorScheme.onSurfaceVariant.withValues(alpha: 0.08),
                            borderRadius: BorderRadius.circular(6),
                          ),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Icon(
                                Icons.location_on_outlined,
                                size: 12,
                                color: colorScheme.onSurfaceVariant,
                              ),
                              const SizedBox(width: 3),
                              Text(
                                item.city!,
                                style: TextStyle(
                                  fontSize: 11,
                                  color: colorScheme.onSurfaceVariant,
                                ),
                              ),
                            ],
                          ),
                        ),
                    ],
                  ),
                ],

                const SizedBox(height: 12),
                Divider(
                  height: 1,
                  color: isDark ? AppTheme.darkBorderLight : AppTheme.borderLight,
                ),
                const SizedBox(height: 10),

                // Bottom Row: Assignment Date & Contextual "View Details" Action
                Row(
                  children: [
                    if (item.assignedAt != null) ...[
                      Icon(
                        Icons.calendar_today_outlined,
                        size: 13.5,
                        color: colorScheme.onSurfaceVariant,
                      ),
                      const SizedBox(width: 5),
                      Text(
                        '${item.assignedAt!.year}-${item.assignedAt!.month.toString().padLeft(2, '0')}-${item.assignedAt!.day.toString().padLeft(2, '0')}',
                        style: TextStyle(
                          fontSize: 11.5,
                          color: colorScheme.onSurfaceVariant,
                          fontWeight: FontWeight.w500,
                        ),
                        textDirection: TextDirection.ltr,
                      ),
                    ],
                    const Spacer(),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                      decoration: BoxDecoration(
                        color: colorScheme.primary.withValues(alpha: 0.08),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Text(
                            loc.get('perf_action_details'),
                            style: TextStyle(
                              fontSize: 11.5,
                              fontWeight: FontWeight.bold,
                              color: colorScheme.primary,
                            ),
                          ),
                          const SizedBox(width: 4),
                          Icon(
                            Icons.arrow_forward_ios_rounded,
                            size: 10.5,
                            color: colorScheme.primary,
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

  void _openDetailsSheet(int assignmentId) {
    PerformerAssignmentDetailsSheet.show(
      context,
      assignmentId: assignmentId,
      onAssignmentUpdated: () => _fetchAssignments(refresh: true),
      onNavigateToTab: widget.onNavigateToTab,
    );
  }
}

class _FilterOption {
  final String key;
  final String label;
  final int count;

  const _FilterOption(this.key, this.label, this.count);
}
