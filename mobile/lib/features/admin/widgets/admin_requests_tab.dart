import 'dart:async';
import 'dart:developer' as developer;
import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../../core/errors/exceptions.dart';
import '../models/admin_request_model.dart';
import '../screens/admin_request_details_screen.dart';
import '../services/admin_service.dart';

/// Tab 1: Umrah Requests Management Workspace (Phase 2 Full Production Implementation)
class AdminRequestsTab extends StatefulWidget {
  final VoidCallback? onBackToHome;

  const AdminRequestsTab({super.key, this.onBackToHome});

  @override
  State<AdminRequestsTab> createState() => _AdminRequestsTabState();
}

class _AdminRequestsTabState extends State<AdminRequestsTab> {
  final AdminService _adminService = AdminService();
  final ScrollController _scrollController = ScrollController();
  final TextEditingController _searchController = TextEditingController();

  Timer? _debounceTimer;
  int _searchSequence = 0;

  bool _isLoading = true;
  bool _isLoadingMore = false;
  String? _errorMessage;

  String _selectedStatus = 'all';
  String _searchQuery = '';

  int _currentPage = 1;
  int _totalPages = 1;

  AdminRequestsMetrics _metrics = const AdminRequestsMetrics();
  final List<AdminRequestListItem> _requests = [];

  @override
  void initState() {
    super.initState();
    _scrollController.addListener(_onScroll);
    _fetchRequests(page: 1, reset: true);
  }

  @override
  void dispose() {
    _scrollController.dispose();
    _searchController.dispose();
    _debounceTimer?.cancel();
    super.dispose();
  }

  void _onScroll() {
    if (_scrollController.position.pixels >= _scrollController.position.maxScrollExtent - 200) {
      if (!_isLoading && !_isLoadingMore && _currentPage < _totalPages) {
        _fetchRequests(page: _currentPage + 1, reset: false);
      }
    }
  }

  void _onSearchChanged(String value) {
    _debounceTimer?.cancel();
    _debounceTimer = Timer(const Duration(milliseconds: 400), () {
      if (_searchQuery != value.trim()) {
        setState(() {
          _searchQuery = value.trim();
        });
        _fetchRequests(page: 1, reset: true);
      }
    });
  }

  void _onStatusFilterSelected(String statusKey) {
    if (_selectedStatus == statusKey) return;
    setState(() {
      _selectedStatus = statusKey;
    });
    _fetchRequests(page: 1, reset: true);
  }

  Future<void> _fetchRequests({required int page, required bool reset}) async {
    final currentSeq = ++_searchSequence;

    if (reset) {
      setState(() {
        _isLoading = true;
        _errorMessage = null;
        _currentPage = 1;
      });
    } else {
      setState(() {
        _isLoadingMore = true;
      });
    }

    try {
      final result = await _adminService.getRequests(
        page: page,
        perPage: 15,
        query: _searchQuery.isNotEmpty ? _searchQuery : null,
        status: _selectedStatus != 'all' ? _selectedStatus : null,
      );

      // Guard against stale asynchronous responses
      if (currentSeq != _searchSequence || !mounted) return;

      setState(() {
        if (reset) {
          _requests.clear();
        }
        _requests.addAll(result.items);
        _metrics = result.metrics;
        _currentPage = result.page;
        _totalPages = result.totalPages;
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
      developer.log('Unexpected error loading requests: $e', name: 'AdminRequestsTab');
      if (currentSeq != _searchSequence || !mounted) return;
      setState(() {
        _errorMessage = e.toString();
        _isLoading = false;
        _isLoadingMore = false;
      });
    }
  }

  Color _getStatusColor(String status) {
    switch (status.toLowerCase()) {
      case 'new':
        return const Color(0xFF3B82F6);
      case 'under_review':
        return const Color(0xFFD97706);
      case 'approved':
        return const Color(0xFF059669);
      case 'performer_assigned':
        return const Color(0xFF0D9488);
      case 'in_progress':
        return const Color(0xFF2563EB);
      case 'documentation_review':
        return const Color(0xFF7C3AED);
      case 'completed':
        return const Color(0xFF0E4D34);
      case 'needs_update':
        return const Color(0xFFEA580C);
      case 'rejected':
        return const Color(0xFFDC2626);
      case 'cancelled':
      default:
        return const Color(0xFF64748B);
    }
  }

  Future<void> _openRequestDetails(AdminRequestListItem item) async {
    final result = await Navigator.push<bool>(
      context,
      MaterialPageRoute(
        builder: (_) => AdminRequestDetailsScreen(
          requestId: item.id,
          initialRequestNumber: item.requestNumber,
        ),
      ),
    );

    // If an action was executed or details screen asks to reload
    if (result == true || mounted) {
      _fetchRequests(page: 1, reset: true);
    }
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;

    return RefreshIndicator(
      onRefresh: () => _fetchRequests(page: 1, reset: true),
      child: CustomScrollView(
        controller: _scrollController,
        physics: const AlwaysScrollableScrollPhysics(),
        slivers: [
          // Section: Header & Metrics Summary
          SliverToBoxAdapter(
            child: Padding(
              padding: const EdgeInsets.fromLTRB(16, 16, 16, 10),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  _buildHeaderTitle(loc, isDark),
                  const SizedBox(height: 14),
                  _buildMetricsRow(loc, isDark),
                  const SizedBox(height: 14),
                  _buildSearchBar(loc, isDark),
                  const SizedBox(height: 12),
                  _buildStatusFilterChips(loc, isDark),
                ],
              ),
            ),
          ),

          // Section: Content (Loading / Error / Empty / List)
          if (_isLoading)
            const SliverFillRemaining(
              hasScrollBody: false,
              child: Center(
                child: CircularProgressIndicator(),
              ),
            )
          else if (_errorMessage != null)
            SliverFillRemaining(
              hasScrollBody: false,
              child: _buildErrorWidget(loc, isDark),
            )
          else if (_requests.isEmpty)
            SliverFillRemaining(
              hasScrollBody: false,
              child: _buildEmptyWidget(loc, isDark),
            )
          else
            SliverPadding(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
              sliver: SliverList(
                delegate: SliverChildBuilderDelegate(
                  (context, index) {
                    final item = _requests[index];
                    return _buildRequestCard(item, loc, isDark);
                  },
                  childCount: _requests.length,
                ),
              ),
            ),

          // Pagination Loading Footer
          if (_isLoadingMore)
            const SliverToBoxAdapter(
              child: Padding(
                padding: EdgeInsets.symmetric(vertical: 20),
                child: Center(
                  child: SizedBox(
                    width: 24,
                    height: 24,
                    child: CircularProgressIndicator(strokeWidth: 2.5),
                  ),
                ),
              ),
            ),

          const SliverToBoxAdapter(
            child: SizedBox(height: 32),
          ),
        ],
      ),
    );
  }

  Widget _buildHeaderTitle(AppLocalizations loc, bool isDark) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Container(
              padding: const EdgeInsets.all(8),
              decoration: BoxDecoration(
                color: AppTheme.primary.withValues(alpha: 0.1),
                borderRadius: BorderRadius.circular(10),
              ),
              child: const Icon(Icons.assignment_rounded, color: AppTheme.primary, size: 22),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    loc.get('admin_requests_title'),
                    style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    loc.get('admin_requests_subtitle'),
                    style: TextStyle(
                      fontSize: 12,
                      color: isDark ? Colors.white60 : AppTheme.textSecondary,
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ],
    );
  }

  Widget _buildMetricsRow(AppLocalizations loc, bool isDark) {
    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      physics: const BouncingScrollPhysics(),
      child: Row(
        children: [
          _buildMetricBadge(
            label: loc.get('admin_filter_all'),
            value: _metrics.total,
            color: AppTheme.primary,
            isDark: isDark,
          ),
          const SizedBox(width: 8),
          _buildMetricBadge(
            label: loc.get('admin_filter_under_review'),
            value: _metrics.pending,
            color: const Color(0xFFD97706),
            isDark: isDark,
          ),
          const SizedBox(width: 8),
          _buildMetricBadge(
            label: loc.get('admin_filter_in_progress'),
            value: _metrics.inProgress,
            color: const Color(0xFF2563EB),
            isDark: isDark,
          ),
          const SizedBox(width: 8),
          _buildMetricBadge(
            label: loc.get('admin_filter_completed'),
            value: _metrics.completed,
            color: const Color(0xFF059669),
            isDark: isDark,
          ),
          const SizedBox(width: 8),
          _buildMetricBadge(
            label: loc.get('admin_filter_cancelled'),
            value: _metrics.cancelled,
            color: const Color(0xFF64748B),
            isDark: isDark,
          ),
        ],
      ),
    );
  }

  Widget _buildMetricBadge({
    required String label,
    required int value,
    required Color color,
    required bool isDark,
  }) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF13201B) : Colors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
        ),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Container(
            width: 8,
            height: 8,
            decoration: BoxDecoration(color: color, shape: BoxShape.circle),
          ),
          const SizedBox(width: 8),
          Text(
            label,
            style: TextStyle(
              fontSize: 12,
              color: isDark ? Colors.white70 : AppTheme.textSecondary,
            ),
          ),
          const SizedBox(width: 8),
          Text(
            '$value',
            style: const TextStyle(fontSize: 13, fontWeight: FontWeight.bold),
          ),
        ],
      ),
    );
  }

  Widget _buildSearchBar(AppLocalizations loc, bool isDark) {
    return TextField(
      controller: _searchController,
      onChanged: _onSearchChanged,
      decoration: InputDecoration(
        hintText: loc.get('admin_search_requests_hint'),
        hintStyle: TextStyle(
          fontSize: 12.5,
          color: isDark ? Colors.white38 : Colors.black38,
        ),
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
        filled: true,
        fillColor: isDark ? const Color(0xFF13201B) : Colors.white,
        contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: BorderSide(
            color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
          ),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: BorderSide(
            color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
          ),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(
            color: AppTheme.primary,
            width: 1.5,
          ),
        ),
      ),
    );
  }

  Widget _buildStatusFilterChips(AppLocalizations loc, bool isDark) {
    final filters = [
      {'key': 'all', 'label': loc.get('admin_filter_all')},
      {'key': 'new', 'label': loc.get('admin_filter_new')},
      {'key': 'under_review', 'label': loc.get('admin_filter_under_review')},
      {'key': 'approved', 'label': loc.get('admin_filter_approved')},
      {'key': 'in_progress', 'label': loc.get('admin_filter_in_progress')},
      {'key': 'completed', 'label': loc.get('admin_filter_completed')},
      {'key': 'needs_update', 'label': loc.get('admin_filter_needs_update')},
      {'key': 'rejected', 'label': loc.get('admin_filter_rejected')},
      {'key': 'cancelled', 'label': loc.get('admin_filter_cancelled')},
    ];

    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      physics: const BouncingScrollPhysics(),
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
              backgroundColor: isDark ? const Color(0xFF13201B) : Colors.white,
              labelStyle: TextStyle(
                fontSize: 12,
                fontWeight: isSelected ? FontWeight.bold : FontWeight.normal,
                color: isSelected ? Colors.white : (isDark ? Colors.white70 : AppTheme.textSecondary),
              ),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(20),
                side: BorderSide(
                  color: isSelected
                      ? AppTheme.primary
                      : (isDark ? AppTheme.darkBorder : AppTheme.borderColor),
                ),
              ),
              showCheckmark: false,
            ),
          );
        }).toList(),
      ),
    );
  }

  Widget _buildRequestCard(AdminRequestListItem item, AppLocalizations loc, bool isDark) {
    final statusColor = _getStatusColor(item.currentStatus);

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF13201B) : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.2 : 0.04),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: InkWell(
        onTap: () => _openRequestDetails(item),
        borderRadius: BorderRadius.circular(16),
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              // Top Bar: Request Number & Status Badge
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Row(
                    children: [
                      Container(
                        padding: const EdgeInsets.all(6),
                        decoration: BoxDecoration(
                          color: AppTheme.primary.withValues(alpha: 0.1),
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: const Icon(Icons.confirmation_number_outlined, size: 16, color: AppTheme.primary),
                      ),
                      const SizedBox(width: 8),
                      Text(
                        item.requestNumber,
                        style: const TextStyle(
                          fontSize: 14.5,
                          fontWeight: FontWeight.bold,
                          letterSpacing: 0.5,
                        ),
                      ),
                    ],
                  ),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                    decoration: BoxDecoration(
                      color: statusColor.withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(color: statusColor.withValues(alpha: 0.3)),
                    ),
                    child: Text(
                      item.statusLabel,
                      style: TextStyle(
                        fontSize: 11.5,
                        fontWeight: FontWeight.bold,
                        color: statusColor,
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 12),
              const Divider(height: 1),
              const SizedBox(height: 12),

              // Beneficiary & Requester Rows
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            const Icon(Icons.person_rounded, size: 15, color: AppTheme.accentGold),
                            const SizedBox(width: 6),
                            Expanded(
                              child: Text(
                                item.beneficiaryName,
                                style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13.5),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 3),
                        Text(
                          '${item.beneficiaryCondition} • ${item.beneficiaryCountry}',
                          style: TextStyle(
                            fontSize: 11.5,
                            color: isDark ? Colors.white60 : Colors.black54,
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Icon(Icons.badge_outlined, size: 15, color: isDark ? Colors.white70 : Colors.black54),
                            const SizedBox(width: 6),
                            Expanded(
                              child: Text(
                                item.requesterName,
                                style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 3),
                        Text(
                          item.createdAt,
                          style: TextStyle(
                            fontSize: 11.5,
                            color: isDark ? Colors.white60 : Colors.black54,
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),

              const SizedBox(height: 12),

              // Performer Assignment Footer Bar
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
                decoration: BoxDecoration(
                  color: isDark ? const Color(0xFF1E332B) : const Color(0xFFF8FAF8),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Row(
                  children: [
                    Icon(
                      item.performerName != null ? Icons.assignment_ind_rounded : Icons.person_off_outlined,
                      size: 16,
                      color: item.performerName != null ? const Color(0xFF059669) : Colors.orange,
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        item.performerName != null
                            ? '${loc.get('admin_req_assigned_to')} ${item.performerName}'
                            : loc.get('admin_req_unassigned'),
                        style: TextStyle(
                          fontSize: 12,
                          color: isDark ? Colors.white70 : AppTheme.textSecondary,
                          fontWeight: item.performerName != null ? FontWeight.w600 : FontWeight.normal,
                        ),
                      ),
                    ),
                    Text(
                      loc.get('admin_view_details'),
                      style: const TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.bold,
                        color: AppTheme.primary,
                      ),
                    ),
                    const SizedBox(width: 4),
                    const Icon(Icons.arrow_forward_ios_rounded, size: 11, color: AppTheme.primary),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildEmptyWidget(AppLocalizations loc, bool isDark) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: AppTheme.primary.withValues(alpha: 0.1),
                shape: BoxShape.circle,
              ),
              child: const Icon(Icons.inbox_rounded, size: 48, color: AppTheme.primary),
            ),
            const SizedBox(height: 16),
            Text(
              loc.get('admin_empty_requests'),
              style: const TextStyle(fontSize: 15, fontWeight: FontWeight.bold),
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: 16),
            OutlinedButton.icon(
              onPressed: () {
                _searchController.clear();
                _searchQuery = '';
                _selectedStatus = 'all';
                _fetchRequests(page: 1, reset: true);
              },
              icon: const Icon(Icons.refresh_rounded, size: 16),
              label: Text(loc.get('btn_retry')),
              style: OutlinedButton.styleFrom(
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildErrorWidget(AppLocalizations loc, bool isDark) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: const Color(0xFFDC2626).withValues(alpha: 0.1),
                shape: BoxShape.circle,
              ),
              child: const Icon(Icons.error_outline_rounded, size: 48, color: Color(0xFFDC2626)),
            ),
            const SizedBox(height: 16),
            Text(
              loc.get('admin_error_loading'),
              style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: 8),
            Text(
              _errorMessage ?? '',
              style: TextStyle(fontSize: 13, color: isDark ? Colors.white60 : Colors.black54),
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: 20),
            ElevatedButton.icon(
              onPressed: () => _fetchRequests(page: 1, reset: true),
              icon: const Icon(Icons.refresh_rounded),
              label: Text(loc.get('btn_retry')),
              style: ElevatedButton.styleFrom(
                backgroundColor: AppTheme.primary,
                foregroundColor: Colors.white,
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
