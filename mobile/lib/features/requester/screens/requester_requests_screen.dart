import 'dart:async';
import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../../core/auth/auth_state.dart';
import '../../../core/widgets/common_states.dart';
import '../models/requester_dashboard_model.dart';
import '../models/requester_request_item_model.dart';
import '../services/requester_service.dart';
import '../widgets/requester_request_card.dart';
import '../widgets/requester_requests_hero_card.dart';
import '../widgets/requester_requests_top_header.dart';
import 'requester_new_request_screen.dart';
import 'requester_notifications_screen.dart';
import 'requester_request_details_screen.dart';
import '../controllers/requester_notification_controller.dart';

/// Full "My Requests" Screen for Requester (Sections 1-13)
///
/// Features:
/// - Replicates the approved visual reference with pixel-level fidelity
/// - Top header with user greeting & circular action buttons (Notifications / Profile)
/// - Landscape Kaaba hero banner with emerald gradient & gold pill accent
/// - Prominent search bar ("ابحث برقم الطلب أو اسم المستفيد") + "تصفية" filter action
/// - Horizontal status filter chips with live numerical count badges
/// - High-fidelity request cards with landmark thumbnail, status badge & milestones
/// - Real backend data matching GET /api/v1/requester/requests.php
/// - Debounced search, sorting, infinite scroll pagination, pull-to-refresh
/// - Resilient empty, loading, and error states
class RequesterRequestsScreen extends StatefulWidget {
  final void Function(int requestId)? onNavigateToDetails;
  final bool isEmbeddedInShell;
  final ValueChanged<int>? onSelectTab;
  final RequesterCounts? counts;

  const RequesterRequestsScreen({
    super.key,
    this.onNavigateToDetails,
    this.isEmbeddedInShell = true,
    this.onSelectTab,
    this.counts,
  });

  @override
  State<RequesterRequestsScreen> createState() => _RequesterRequestsScreenState();
}

class _RequesterRequestsScreenState extends State<RequesterRequestsScreen> {
  final RequesterService _requesterService = RequesterService();
  final ScrollController _scrollController = ScrollController();
  final TextEditingController _searchController = TextEditingController();

  Timer? _debounceTimer;

  // Query state
  String _searchQuery = '';
  String? _selectedStatus; // null = All, 'active', 'completed', 'needs_attention'
  String _selectedSort = 'newest';

  // Pagination state
  int _currentPage = 1;
  int _totalPages = 1;
  int _totalRecords = 0;
  bool _isLoadingInitial = true;
  bool _isLoadingMore = false;
  Object? _initialError;

  final List<RequesterRequestItemModel> _items = [];
  RequesterCounts? _counts;

  @override
  void initState() {
    super.initState();
    _counts = widget.counts;
    _scrollController.addListener(_onScroll);
    _fetchInitial();
    if (_counts == null) {
      _fetchCounts();
    }
  }

  @override
  void didUpdateWidget(covariant RequesterRequestsScreen oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (widget.counts != null && widget.counts != _counts) {
      _counts = widget.counts;
    }
  }

  @override
  void dispose() {
    _debounceTimer?.cancel();
    _scrollController.removeListener(_onScroll);
    _scrollController.dispose();
    _searchController.dispose();
    super.dispose();
  }

  void _onScroll() {
    if (!_scrollController.hasClients) return;
    final maxScroll = _scrollController.position.maxScrollExtent;
    final currentScroll = _scrollController.position.pixels;

    // Trigger load more when 200px from the bottom
    if (currentScroll >= maxScroll - 200) {
      if (!_isLoadingMore && !_isLoadingInitial && _currentPage < _totalPages) {
        _fetchNextPage();
      }
    }
  }

  Future<void> _fetchCounts() async {
    try {
      final dashboardData = await _requesterService.getDashboard();
      if (mounted) {
        setState(() {
          _counts = dashboardData.counts;
        });
      }
    } catch (_) {
      // Non-blocking; counts will fallback to item-based or totalRecords
    }
  }

  Future<void> _fetchInitial() async {
    setState(() {
      _isLoadingInitial = true;
      _initialError = null;
      _currentPage = 1;
    });

    try {
      final pageData = await _requesterService.getRequests(
        page: 1,
        perPage: 15,
        status: _selectedStatus,
        query: _searchQuery.isNotEmpty ? _searchQuery : null,
        sort: _selectedSort,
      );

      if (!mounted) return;
      setState(() {
        _items.clear();
        _items.addAll(pageData.items);
        _currentPage = pageData.pagination.page;
        _totalPages = pageData.pagination.totalPages;
        _totalRecords = pageData.pagination.totalRecords;
        _isLoadingInitial = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _initialError = e;
        _isLoadingInitial = false;
      });
    }
  }

  Future<void> _fetchNextPage() async {
    if (_isLoadingMore || _currentPage >= _totalPages) return;

    setState(() {
      _isLoadingMore = true;
    });

    try {
      final nextPage = _currentPage + 1;
      final pageData = await _requesterService.getRequests(
        page: nextPage,
        perPage: 15,
        status: _selectedStatus,
        query: _searchQuery.isNotEmpty ? _searchQuery : null,
        sort: _selectedSort,
      );

      if (!mounted) return;
      setState(() {
        // Prevent duplicate IDs
        final existingIds = _items.map((i) => i.id).toSet();
        for (final item in pageData.items) {
          if (!existingIds.contains(item.id)) {
            _items.add(item);
          }
        }
        _currentPage = pageData.pagination.page;
        _totalPages = pageData.pagination.totalPages;
        _totalRecords = pageData.pagination.totalRecords;
        _isLoadingMore = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _isLoadingMore = false;
      });
    }
  }

  void _onSearchChanged(String value) {
    _debounceTimer?.cancel();
    _debounceTimer = Timer(const Duration(milliseconds: 400), () {
      if (_searchQuery != value.trim()) {
        setState(() {
          _searchQuery = value.trim();
        });
        _fetchInitial();
      }
    });
  }

  void _onClearSearch() {
    _searchController.clear();
    if (_searchQuery.isNotEmpty) {
      setState(() {
        _searchQuery = '';
      });
      _fetchInitial();
    }
  }

  void _onSelectStatus(String? status) {
    if (_selectedStatus != status) {
      setState(() {
        _selectedStatus = status;
      });
      _fetchInitial();
    }
  }

  void _onClearAllFilters() {
    _searchController.clear();
    setState(() {
      _searchQuery = '';
      _selectedStatus = null;
      _selectedSort = 'newest';
    });
    _fetchInitial();
  }

  void _openDetails(int requestId) {
    if (widget.onNavigateToDetails != null) {
      widget.onNavigateToDetails!(requestId);
    } else {
      Navigator.of(context).push(
        MaterialPageRoute(
          builder: (_) => RequesterRequestDetailsScreen(requestId: requestId),
        ),
      );
    }
  }

  Future<void> _openNewRequest() async {
    final result = await Navigator.of(context).push<bool>(
      MaterialPageRoute(
        builder: (_) => const RequesterNewRequestScreen(),
      ),
    );
    if (result == true && mounted) {
      _fetchInitial();
      _fetchCounts();
    }
  }

  void _openNotifications() {
    Navigator.of(context).push(
      MaterialPageRoute(
        builder: (_) => const RequesterNotificationsScreen(),
      ),
    );
  }

  void _showFilterSortSheet(BuildContext context, AppLocalizations loc, ColorScheme colorScheme) {
    final isDark = Theme.of(context).brightness == Brightness.dark;

    showModalBottomSheet<void>(
      context: context,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) {
        return StatefulBuilder(
          builder: (ctx, setModalState) {
            return SafeArea(
              child: Padding(
                padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 18),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Center(
                      child: Container(
                        width: 40,
                        height: 4,
                        decoration: BoxDecoration(
                          color: colorScheme.outlineVariant,
                          borderRadius: BorderRadius.circular(2),
                        ),
                      ),
                    ),
                    const SizedBox(height: 16),
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Text(
                          loc.get('filter_button_label'),
                          style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                        ),
                        TextButton(
                          onPressed: () {
                            Navigator.of(ctx).pop();
                            _onClearAllFilters();
                          },
                          child: Text(
                            loc.get('btn_clear_filters'),
                            style: TextStyle(color: colorScheme.error, fontSize: 13),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 12),
                    Text(
                      loc.get('sort_newest'),
                      style: TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.bold,
                        color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted,
                      ),
                    ),
                    const SizedBox(height: 8),
                    Row(
                      children: [
                        Expanded(
                          child: ChoiceChip(
                            label: Row(
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: [
                                const Icon(Icons.south_rounded, size: 15),
                                const SizedBox(width: 4),
                                Text(loc.get('sort_newest')),
                              ],
                            ),
                            selected: _selectedSort == 'newest',
                            onSelected: (val) {
                              if (val) {
                                setModalState(() => _selectedSort = 'newest');
                                setState(() => _selectedSort = 'newest');
                                _fetchInitial();
                              }
                            },
                            selectedColor: colorScheme.primary.withValues(alpha: 0.15),
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: ChoiceChip(
                            label: Row(
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: [
                                const Icon(Icons.north_rounded, size: 15),
                                const SizedBox(width: 4),
                                Text(loc.get('sort_oldest')),
                              ],
                            ),
                            selected: _selectedSort == 'oldest',
                            onSelected: (val) {
                              if (val) {
                                setModalState(() => _selectedSort = 'oldest');
                                setState(() => _selectedSort = 'oldest');
                                _fetchInitial();
                              }
                            },
                            selectedColor: colorScheme.primary.withValues(alpha: 0.15),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 20),
                    ElevatedButton(
                      onPressed: () => Navigator.of(ctx).pop(),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: colorScheme.primary,
                        foregroundColor: Colors.white,
                        padding: const EdgeInsets.symmetric(vertical: 14),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      ),
                      child: Text(
                        loc.get('btn_done'),
                        style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14),
                      ),
                    ),
                    const SizedBox(height: 8),
                  ],
                ),
              ),
            );
          },
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;
    final isDark = theme.brightness == Brightness.dark;
    final user = AuthState().currentUser;

    return Scaffold(
      backgroundColor: isDark ? AppTheme.darkBgMain : AppTheme.bgMain,
      body: SafeArea(
        bottom: false,
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 640),
            child: RefreshIndicator(
              onRefresh: () async {
                await Future.wait([
                  _fetchInitial(),
                  _fetchCounts(),
                ]);
              },
              color: colorScheme.primary,
              child: CustomScrollView(
                controller: _scrollController,
                physics: const AlwaysScrollableScrollPhysics(),
                slivers: [
                  // =======================================================
                  // SLIVER 1: TOP CONTROLS & HEADER
                  // =======================================================
                  SliverToBoxAdapter(
                    child: Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 16.0, vertical: 8.0),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          // 1. Top Header: Title & Circular Actions (Section 3)
                          ListenableBuilder(
                            listenable: RequesterNotificationController(),
                            builder: (context, _) {
                              final notifCtrl = RequesterNotificationController();
                              return RequesterRequestsTopHeader(
                                user: user,
                                onProfileTap: () => widget.onSelectTab?.call(4),
                                onNotificationsTap: _openNotifications,
                                hasUnreadNotifications: notifCtrl.hasUnread,
                                unreadCount: notifCtrl.unreadCount,
                              );
                            },
                          ),
                          const SizedBox(height: 10),

                          // 2. Landscape Hero Banner (Section 4)
                          const RequesterRequestsHeroCard(),
                          const SizedBox(height: 14),

                          // 3. Search Field & Filter Button (Section 5)
                          _buildSearchAndFilterBar(context, loc, colorScheme, isDark),
                          const SizedBox(height: 12),

                          // 4. Horizontal Status Filter Chips with Badges (Section 6)
                          _buildFilterChips(context, loc, colorScheme, isDark),
                          const SizedBox(height: 12),
                        ],
                      ),
                    ),
                  ),

                  // =======================================================
                  // SLIVER 2: REQUESTS LIST / STATES (Sections 7-10)
                  // =======================================================
                  if (_isLoadingInitial)
                    const SliverFillRemaining(
                      hasScrollBody: false,
                      child: Center(child: InabaLoadingWidget()),
                    )
                  else if (_initialError != null)
                    SliverFillRemaining(
                      hasScrollBody: false,
                      child: Center(
                        child: InabaErrorWidget.fromError(
                          error: _initialError,
                          onRetry: _fetchInitial,
                        ),
                      ),
                    )
                  else if (_items.isEmpty)
                    SliverFillRemaining(
                      hasScrollBody: false,
                      child: _buildEmptyState(context, loc, colorScheme),
                    )
                  else
                    SliverPadding(
                      padding: const EdgeInsets.fromLTRB(16, 0, 16, 24),
                      sliver: SliverList(
                        delegate: SliverChildBuilderDelegate(
                          (context, index) {
                            if (index == _items.length) {
                              return const Padding(
                                padding: EdgeInsets.symmetric(vertical: 20),
                                child: Center(
                                  child: SizedBox(
                                    width: 24,
                                    height: 24,
                                    child: CircularProgressIndicator(strokeWidth: 2.5),
                                  ),
                                ),
                              );
                            }

                            final item = _items[index];
                            return Padding(
                              padding: const EdgeInsets.only(bottom: 12.0),
                              child: RequesterRequestCard(
                                item: item,
                                onTap: () => _openDetails(item.id),
                              ),
                            );
                          },
                          childCount: _items.length + (_isLoadingMore ? 1 : 0),
                        ),
                      ),
                    ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }

  // =========================================================================
  // SEARCH & FILTER BAR (Section 5)
  // =========================================================================
  Widget _buildSearchAndFilterBar(
    BuildContext context,
    AppLocalizations loc,
    ColorScheme colorScheme,
    bool isDark,
  ) {
    final bg = isDark ? AppTheme.darkBgCard : Colors.white;
    final border = isDark ? AppTheme.darkBorder : AppTheme.borderColor;

    return Row(
      children: [
        // Filter Button: "تصفية"
        Material(
          color: bg,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(14),
            side: BorderSide(color: border, width: 1.2),
          ),
          child: InkWell(
            onTap: () => _showFilterSortSheet(context, loc, colorScheme),
            borderRadius: BorderRadius.circular(14),
            splashColor: AppTheme.accentGold.withValues(alpha: 0.15),
            child: Container(
              height: 48,
              padding: const EdgeInsets.symmetric(horizontal: 14),
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Icon(
                    Icons.tune_rounded,
                    size: 18,
                    color: isDark ? AppTheme.accentGold : colorScheme.primary,
                  ),
                  const SizedBox(width: 6),
                  Text(
                    loc.get('filter_button_label'),
                    style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.bold,
                      color: isDark ? AppTheme.darkTextMain : const Color(0xFF192520),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),

        const SizedBox(width: 10),

        // Search Text Field
        Expanded(
          child: Container(
            height: 48,
            decoration: BoxDecoration(
              color: bg,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(
                color: border,
                width: 1.2,
              ),
              boxShadow: const [
                BoxShadow(
                  color: Colors.black12,
                  blurRadius: 4,
                  offset: Offset(0, 1),
                ),
              ],
            ),
            child: TextField(
              controller: _searchController,
              onChanged: _onSearchChanged,
              textInputAction: TextInputAction.search,
              style: TextStyle(
                fontSize: 13,
                color: isDark ? AppTheme.darkTextMain : AppTheme.textMain,
              ),
              decoration: InputDecoration(
                hintText: loc.get('search_requests_hint_full'),
                hintStyle: TextStyle(
                  fontSize: 12,
                  color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted,
                ),
                suffixIcon: Icon(
                  Icons.search_rounded,
                  size: 20,
                  color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted,
                ),
                prefixIcon: _searchController.text.isNotEmpty
                    ? IconButton(
                        icon: const Icon(Icons.close_rounded, size: 18),
                        onPressed: _onClearSearch,
                      )
                    : null,
                border: InputBorder.none,
                contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
              ),
            ),
          ),
        ),
      ],
    );
  }

  // =========================================================================
  // REQUEST STATUS FILTER CHIPS (Section 6)
  // =========================================================================
  Widget _buildFilterChips(
    BuildContext context,
    AppLocalizations loc,
    ColorScheme colorScheme,
    bool isDark,
  ) {
    // Determine counts from real server counts
    final totalCount = _counts?.total ?? _totalRecords;
    final activeCount = _counts?.active ?? 0;
    final completedCount = _counts?.completed ?? 0;
    final needsActionCount = _counts?.needsUpdate ?? 0;

    final chips = [
      _FilterChipData(
        label: loc.get('filter_all'),
        value: null,
        count: totalCount,
        badgeColor: const Color(0xFFD4AF37), // Radiant Gold
        badgeTextColor: const Color(0xFF07291B),
      ),
      _FilterChipData(
        label: loc.get('filter_in_progress'),
        value: 'active',
        count: activeCount,
        badgeColor: const Color(0xFFDBEAFE), // Soft Blue
        badgeTextColor: const Color(0xFF1D4ED8),
      ),
      _FilterChipData(
        label: loc.get('filter_completed_short'),
        value: 'completed',
        count: completedCount,
        badgeColor: const Color(0xFFD1FAE5), // Soft Green
        badgeTextColor: const Color(0xFF065F46),
      ),
      _FilterChipData(
        label: loc.get('filter_needs_action_short'),
        value: 'needs_attention',
        count: needsActionCount,
        badgeColor: const Color(0xFFFEF3C7), // Soft Amber
        badgeTextColor: const Color(0xFF92400E),
      ),
    ];

    return SizedBox(
      height: 44,
      child: ListView.separated(
        scrollDirection: Axis.horizontal,
        itemCount: chips.length,
        separatorBuilder: (context, index) => const SizedBox(width: 8),
        itemBuilder: (context, index) {
          final chip = chips[index];
          final isSelected = _selectedStatus == chip.value;

          return Material(
            color: isSelected
                ? const Color(0xFF07291B) // Deep Sanctuary Green when selected
                : (isDark ? AppTheme.darkBgCard : Colors.white),
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(22),
              side: BorderSide(
                color: isSelected
                    ? AppTheme.accentGold.withValues(alpha: 0.6)
                    : (isDark ? AppTheme.darkBorder : AppTheme.borderColor),
                width: 1.2,
              ),
            ),
            elevation: 0,
            child: InkWell(
              onTap: () => _onSelectStatus(chip.value),
              borderRadius: BorderRadius.circular(22),
              splashColor: AppTheme.accentGold.withValues(alpha: 0.2),
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    // Count Badge
                    Container(
                      constraints: const BoxConstraints(minWidth: 24),
                      height: 24,
                      padding: const EdgeInsets.symmetric(horizontal: 6),
                      decoration: BoxDecoration(
                        color: isSelected ? AppTheme.accentGold : chip.badgeColor,
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: Center(
                        child: Text(
                          '${chip.count}',
                          style: TextStyle(
                            fontSize: 11.5,
                            fontWeight: FontWeight.bold,
                            color: isSelected
                                ? const Color(0xFF07291B)
                                : chip.badgeTextColor,
                            height: 1.1,
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),

                    // Label
                    Text(
                      chip.label,
                      style: TextStyle(
                        fontSize: 12.5,
                        fontWeight: isSelected ? FontWeight.bold : FontWeight.w600,
                        color: isSelected
                            ? Colors.white
                            : (isDark ? AppTheme.darkTextMain : const Color(0xFF192520)),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          );
        },
      ),
    );
  }

  // =========================================================================
  // EMPTY STATE (Section 10)
  // =========================================================================
  Widget _buildEmptyState(
    BuildContext context,
    AppLocalizations loc,
    ColorScheme colorScheme,
  ) {
    final isFiltered = _searchQuery.isNotEmpty || _selectedStatus != null;
    final isDark = Theme.of(context).brightness == Brightness.dark;

    return Padding(
      padding: const EdgeInsets.all(24.0),
      child: Center(
        child: Container(
          padding: const EdgeInsets.all(24),
          decoration: BoxDecoration(
            color: isDark ? AppTheme.darkBgCard : Colors.white,
            borderRadius: BorderRadius.circular(18),
            border: Border.all(
              color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
            ),
            boxShadow: const [
              BoxShadow(
                color: Colors.black12,
                blurRadius: 8,
                offset: Offset(0, 2),
              ),
            ],
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: colorScheme.primary.withValues(alpha: 0.08),
                  shape: BoxShape.circle,
                ),
                child: Icon(
                  isFiltered ? Icons.search_off_rounded : Icons.receipt_long_outlined,
                  size: 36,
                  color: isDark ? AppTheme.accentGold : colorScheme.primary,
                ),
              ),
              const SizedBox(height: 14),
              Text(
                isFiltered ? loc.get('no_search_results') : loc.get('req_requests_empty_title'),
                style: TextStyle(
                  fontSize: 15,
                  fontWeight: FontWeight.bold,
                  color: isDark ? AppTheme.darkTextMain : colorScheme.onSurface,
                ),
                textAlign: TextAlign.center,
              ),
              const SizedBox(height: 6),
              Text(
                isFiltered ? loc.get('err_no_matching_records') : loc.get('req_requests_empty_desc'),
                style: TextStyle(
                  fontSize: 12,
                  color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted,
                  height: 1.4,
                ),
                textAlign: TextAlign.center,
              ),
              const SizedBox(height: 18),
              if (isFiltered)
                TextButton.icon(
                  onPressed: _onClearAllFilters,
                  icon: const Icon(Icons.refresh_rounded, size: 16),
                  label: Text(loc.get('btn_clear_filters')),
                  style: TextButton.styleFrom(
                    foregroundColor: colorScheme.primary,
                  ),
                )
              else
                ElevatedButton.icon(
                  onPressed: _openNewRequest,
                  icon: const Icon(Icons.add, size: 18),
                  label: Text(loc.get('req_new_request')),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: colorScheme.primary,
                    foregroundColor: colorScheme.onPrimary,
                    padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 12),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                ),
            ],
          ),
        ),
      ),
    );
  }
}

class _FilterChipData {
  final String label;
  final String? value;
  final int count;
  final Color badgeColor;
  final Color badgeTextColor;

  const _FilterChipData({
    required this.label,
    required this.value,
    required this.count,
    required this.badgeColor,
    required this.badgeTextColor,
  });
}
