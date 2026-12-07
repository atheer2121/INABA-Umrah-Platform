import 'dart:async';
import 'dart:developer' as developer;
import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../../core/errors/exceptions.dart';
import '../models/admin_more_models.dart';
import '../services/admin_service.dart';
import '../utils/admin_formatters.dart';

/// Full-screen Field Assignments Management Workspace
class AdminAssignmentsScreen extends StatefulWidget {
  const AdminAssignmentsScreen({super.key});

  @override
  State<AdminAssignmentsScreen> createState() => _AdminAssignmentsScreenState();
}

class _AdminAssignmentsScreenState extends State<AdminAssignmentsScreen> {
  final AdminService _adminService = AdminService();
  final ScrollController _scrollController = ScrollController();
  final TextEditingController _searchController = TextEditingController();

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

  AdminAssignmentsMetrics _metrics = const AdminAssignmentsMetrics();
  final List<AdminAssignmentItem> _assignments = [];

  @override
  void initState() {
    super.initState();
    _scrollController.addListener(_onScroll);
    _fetchAssignments(page: 1, reset: true);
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
        _fetchAssignments(page: _currentPage + 1, append: true);
      }
    }
  }

  Future<void> _fetchAssignments({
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
      final pageData = await _adminService.getAssignments(
        page: page,
        perPage: 15,
        query: _searchQuery,
        status: _selectedStatus == 'all' ? null : _selectedStatus,
        sort: _selectedSort,
      );

      if (currentSeq != _searchSequence || !mounted) return;

      setState(() {
        if (reset) {
          _assignments.clear();
        }
        _assignments.addAll(pageData.items);
        _metrics = pageData.metrics;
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
      developer.log('Unexpected error fetching assignments: $e', name: 'AdminAssignmentsScreen');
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
        _fetchAssignments(page: 1, reset: true);
      }
    });
  }

  void _onStatusFilterSelected(String status) {
    if (_selectedStatus != status) {
      setState(() {
        _selectedStatus = status;
      });
      _fetchAssignments(page: 1, reset: true);
    }
  }

  Color _getStatusColor(String status) {
    switch (status.toLowerCase()) {
      case 'in_progress':
        return const Color(0xFF0284C7);
      case 'accepted':
        return const Color(0xFF059669);
      case 'completed':
        return const Color(0xFF10B981);
      case 'declined':
      case 'cancelled':
        return const Color(0xFFDC2626);
      case 'reassigned':
        return const Color(0xFF8B5CF6);
      case 'assigned':
      default:
        return const Color(0xFFD97706);
    }
  }

  String _getStatusLabel(String status, AppLocalizations loc) {
    return AdminFormatters.formatAssignmentStatus(loc, status);
  }

  Future<void> _showAssignmentDetails(int assignmentId) async {
    final loc = AppLocalizations.of(context);
    final isDark = Theme.of(context).brightness == Brightness.dark;

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => _AssignmentDetailsModal(
        assignmentId: assignmentId,
        adminService: _adminService,
        loc: loc,
        isDark: isDark,
        onReassigned: () {
          Navigator.of(ctx).pop();
          _fetchAssignments(page: 1, reset: true);
        },
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final colorScheme = theme.colorScheme;

    return Scaffold(
      backgroundColor: isDark ? const Color(0xFF071E15) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: isDark ? const Color(0xFF07291B) : AppTheme.primary,
        foregroundColor: Colors.white,
        elevation: 0,
        title: Text(
          loc.get('admin_module_assignments'),
          style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
        ),
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh_rounded),
            onPressed: () => _fetchAssignments(page: 1, reset: true),
            tooltip: loc.get('btn_refresh'),
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: () => _fetchAssignments(page: 1, reset: true),
        color: AppTheme.accentGold,
        child: ListView(
          controller: _scrollController,
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
          children: [
            // KPI Summary Row
            _buildKpis(loc, isDark),
            const SizedBox(height: 14),

            // Search
            Container(
              decoration: BoxDecoration(
                color: isDark ? const Color(0xFF0F2E22) : Colors.white,
                borderRadius: BorderRadius.circular(14),
                border: Border.all(color: colorScheme.outlineVariant.withValues(alpha: 0.3)),
              ),
              child: TextField(
                controller: _searchController,
                onChanged: _onSearchChanged,
                decoration: InputDecoration(
                  hintText: loc.get('admin_assign_search_hint'),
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
            ),
            const SizedBox(height: 12),

            // Filter Chips
            _buildFilterChips(loc, isDark),
            const SizedBox(height: 14),

            // List Items
            if (_isLoading)
              const Padding(
                padding: EdgeInsets.symmetric(vertical: 40),
                child: Center(child: CircularProgressIndicator(color: AppTheme.accentGold)),
              )
            else if (_errorMessage != null)
              _buildErrorView(loc)
            else if (_assignments.isEmpty)
              _buildEmptyView(loc, colorScheme)
            else
              ..._assignments.map((item) => _buildAssignmentCard(item, loc, isDark, colorScheme)),

            if (_isLoadingMore)
              const Padding(
                padding: EdgeInsets.symmetric(vertical: 16),
                child: Center(child: CircularProgressIndicator(color: AppTheme.accentGold)),
              ),
          ],
        ),
      ),
    );
  }

  Widget _buildKpis(AppLocalizations loc, bool isDark) {
    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      child: Row(
        children: [
          _buildKpiCard(
            title: loc.get('admin_assign_status_in_progress'),
            value: _metrics.inProgress.toString(),
            color: const Color(0xFF0284C7),
            icon: Icons.directions_walk_rounded,
            isDark: isDark,
            onTap: () => _onStatusFilterSelected('in_progress'),
          ),
          const SizedBox(width: 8),
          _buildKpiCard(
            title: loc.get('admin_assign_status_accepted'),
            value: _metrics.accepted.toString(),
            color: const Color(0xFF059669),
            icon: Icons.thumb_up_alt_rounded,
            isDark: isDark,
            onTap: () => _onStatusFilterSelected('accepted'),
          ),
          const SizedBox(width: 8),
          _buildKpiCard(
            title: loc.get('admin_assign_status_assigned'),
            value: _metrics.assigned.toString(),
            color: const Color(0xFFD97706),
            icon: Icons.schedule_rounded,
            isDark: isDark,
            onTap: () => _onStatusFilterSelected('assigned'),
          ),
          const SizedBox(width: 8),
          _buildKpiCard(
            title: loc.get('admin_assign_status_completed'),
            value: _metrics.completed.toString(),
            color: const Color(0xFF10B981),
            icon: Icons.task_alt_rounded,
            isDark: isDark,
            onTap: () => _onStatusFilterSelected('completed'),
          ),
          const SizedBox(width: 8),
          _buildKpiCard(
            title: loc.get('admin_filter_all'),
            value: _metrics.total.toString(),
            color: AppTheme.primary,
            icon: Icons.route_rounded,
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
    required Color color,
    required IconData icon,
    required bool isDark,
    required VoidCallback onTap,
  }) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(14),
      child: Container(
        width: 105,
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 10),
        decoration: BoxDecoration(
          color: color.withValues(alpha: isDark ? 0.16 : 0.08),
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: color.withValues(alpha: 0.25)),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Icon(icon, color: color, size: 18),
            const SizedBox(height: 6),
            Text(value, style: TextStyle(fontSize: 17, fontWeight: FontWeight.bold, color: color)),
            const SizedBox(height: 2),
            Text(
              title,
              style: TextStyle(fontSize: 10.5, color: isDark ? Colors.white70 : Colors.black87),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildFilterChips(AppLocalizations loc, bool isDark) {
    final filters = [
      {'key': 'all', 'label': loc.get('admin_filter_all')},
      {'key': 'in_progress', 'label': loc.get('admin_assign_status_in_progress')},
      {'key': 'accepted', 'label': loc.get('admin_assign_status_accepted')},
      {'key': 'assigned', 'label': loc.get('admin_assign_status_assigned')},
      {'key': 'completed', 'label': loc.get('admin_assign_status_completed')},
      {'key': 'declined', 'label': loc.get('admin_assign_status_declined')},
      {'key': 'cancelled', 'label': loc.get('admin_assign_status_cancelled')},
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
                fontSize: 11.5,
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

  Widget _buildAssignmentCard(
    AdminAssignmentItem item,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    final statusColor = _getStatusColor(item.assignmentStatus);

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF0F2E22) : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: colorScheme.outlineVariant.withValues(alpha: 0.3)),
      ),
      child: InkWell(
        onTap: () => _showAssignmentDetails(item.assignmentId),
        borderRadius: BorderRadius.circular(16),
        child: Padding(
          padding: const EdgeInsets.all(16),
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
                      color: statusColor.withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(8),
                      border: Border.all(color: statusColor.withValues(alpha: 0.3)),
                    ),
                    child: Text(
                      _getStatusLabel(item.assignmentStatus, loc),
                      style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: statusColor),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 10),
              Text(
                '${loc.get('admin_sec_beneficiary')}: ${item.beneficiaryName}',
                style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.bold),
              ),
              const SizedBox(height: 4),
              Row(
                children: [
                  Container(
                    width: 26,
                    height: 26,
                    decoration: BoxDecoration(
                      shape: BoxShape.circle,
                      color: AppTheme.primary.withValues(alpha: 0.15),
                      border: Border.all(color: AppTheme.accentGold.withValues(alpha: 0.4)),
                    ),
                    child: ClipOval(
                      child: item.performerAvatar != null && item.performerAvatar!.isNotEmpty
                          ? Image.network(
                              item.performerAvatar!,
                              width: 26,
                              height: 26,
                              fit: BoxFit.cover,
                              errorBuilder: (context, error, stackTrace) => Center(
                                child: Text(
                                  item.performerName.isNotEmpty ? item.performerName[0].toUpperCase() : 'P',
                                  style: const TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: AppTheme.accentGold),
                                ),
                              ),
                            )
                          : Center(
                              child: Text(
                                item.performerName.isNotEmpty ? item.performerName[0].toUpperCase() : 'P',
                                style: const TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: AppTheme.accentGold),
                              ),
                            ),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      '${loc.get('role_performer')}: ${item.performerName} (${item.performerPhone})',
                      style: TextStyle(fontSize: 12, color: colorScheme.onSurfaceVariant),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 10),
              const Divider(height: 1),
              const SizedBox(height: 8),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        '${loc.get('admin_assign_date')}: ${AdminFormatters.formatDate(loc, item.assignedAt)}',
                        style: TextStyle(fontSize: 11, color: colorScheme.onSurfaceVariant),
                      ),
                      if (item.approvedExecutionDate.isNotEmpty)
                        Text(
                          '${loc.get('admin_assign_col_approved_date')}: ${AdminFormatters.formatDate(loc, item.approvedExecutionDate)}',
                          style: const TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: AppTheme.accentGold),
                        ),
                    ],
                  ),
                  Text(
                    loc.get('admin_view_details'),
                    style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.bold, color: AppTheme.accentGold),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildErrorView(AppLocalizations loc) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 40),
      child: Column(
        children: [
          const Icon(Icons.error_outline_rounded, color: Colors.red, size: 40),
          const SizedBox(height: 10),
          Text(_errorMessage!, textAlign: TextAlign.center),
          const SizedBox(height: 14),
          ElevatedButton.icon(
            onPressed: () => _fetchAssignments(page: 1, reset: true),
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
          Icon(Icons.assignment_late_outlined, size: 48, color: Colors.grey.shade500),
          const SizedBox(height: 12),
          Text(
            loc.get('admin_assign_empty'),
            style: TextStyle(fontSize: 13.5, color: colorScheme.onSurfaceVariant),
            textAlign: TextAlign.center,
          ),
        ],
      ),
    );
  }
}

class _AssignmentDetailsModal extends StatefulWidget {
  final int assignmentId;
  final AdminService adminService;
  final AppLocalizations loc;
  final bool isDark;
  final VoidCallback onReassigned;

  const _AssignmentDetailsModal({
    required this.assignmentId,
    required this.adminService,
    required this.loc,
    required this.isDark,
    required this.onReassigned,
  });

  @override
  State<_AssignmentDetailsModal> createState() => _AssignmentDetailsModalState();
}

class _AssignmentDetailsModalState extends State<_AssignmentDetailsModal> {
  bool _isLoading = true;
  String? _error;
  AdminAssignmentDetailsModel? _details;
  bool _isReassigning = false;

  @override
  void initState() {
    super.initState();
    _loadDetails();
  }

  Future<void> _loadDetails() async {
    setState(() {
      _isLoading = true;
      _error = null;
    });
    try {
      final res = await widget.adminService.getAssignmentDetails(widget.assignmentId);
      if (mounted) {
        setState(() {
          _details = res;
          _isLoading = false;
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _error = e.toString();
          _isLoading = false;
        });
      }
    }
  }

  Future<void> _handleReassign() async {
    final eligible = _details?.eligiblePerformers ?? [];
    if (eligible.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(widget.loc.get('admin_assign_no_eligible_performers'))),
      );
      return;
    }

    int? selectedPerformerId = eligible.first.userId;
    final reasonController = TextEditingController();
    final formKey = GlobalKey<FormState>();

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDialogState) => AlertDialog(
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
          title: Text(widget.loc.get('admin_assign_reassign_title'), style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
          content: Form(
            key: formKey,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text(widget.loc.get('admin_assign_reassign_msg'), style: const TextStyle(fontSize: 13)),
                const SizedBox(height: 14),
                DropdownButtonFormField<int>(
                  initialValue: selectedPerformerId,
                  decoration: InputDecoration(
                    labelText: widget.loc.get('admin_assign_select_new_performer'),
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                  items: eligible.map((p) {
                    return DropdownMenuItem<int>(
                      value: p.userId,
                      child: Text('${p.fullName} (${p.experienceYears}y exp)'),
                    );
                  }).toList(),
                  onChanged: (val) {
                    if (val != null) {
                      setDialogState(() => selectedPerformerId = val);
                    }
                  },
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: reasonController,
                  maxLines: 2,
                  validator: (v) => (v == null || v.trim().length < 3) ? widget.loc.get('admin_assign_reason_required') : null,
                  decoration: InputDecoration(
                    labelText: widget.loc.get('admin_assign_reassign_reason'),
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                ),
              ],
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(ctx).pop(false),
              child: Text(widget.loc.get('btn_cancel')),
            ),
            FilledButton(
              style: FilledButton.styleFrom(backgroundColor: AppTheme.primary),
              onPressed: () {
                if (formKey.currentState?.validate() == true) {
                  Navigator.of(ctx).pop(true);
                }
              },
              child: Text(widget.loc.get('btn_confirm')),
            ),
          ],
        ),
      ),
    );

    if (confirmed != true || selectedPerformerId == null) return;

    setState(() => _isReassigning = true);

    try {
      await widget.adminService.reassignAssignment(
        assignmentId: widget.assignmentId,
        newPerformerId: selectedPerformerId!,
        reason: reasonController.text.trim(),
      );
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(widget.loc.get('admin_assign_success_reassigned')),
            backgroundColor: const Color(0xFF059669),
          ),
        );
        widget.onReassigned();
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(e.toString()), backgroundColor: Colors.red),
        );
        setState(() => _isReassigning = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Container(
      decoration: BoxDecoration(
        color: widget.isDark ? const Color(0xFF1E293B) : Colors.white,
        borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
      ),
      padding: const EdgeInsets.all(20),
      child: _isLoading
          ? const Center(child: Padding(padding: EdgeInsets.all(40), child: CircularProgressIndicator(color: AppTheme.accentGold)))
          : _error != null
              ? Center(child: Text(_error!))
              : _buildContent(),
    );
  }

  Widget _buildContent() {
    final d = _details!;
    final a = d.assignment;
    final permitted = d.permittedActions;

    return SingleChildScrollView(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        mainAxisSize: MainAxisSize.min,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text('#${a['request_number']}', style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold, color: AppTheme.accentGold)),
              IconButton(icon: const Icon(Icons.close_rounded), onPressed: () => Navigator.of(context).pop()),
            ],
          ),
          const SizedBox(height: 10),
          Text('${widget.loc.get('admin_sec_beneficiary')}: ${a['beneficiary_name']}', style: const TextStyle(fontSize: 14, fontWeight: FontWeight.bold)),
          Text('${widget.loc.get('role_performer')}: ${a['performer_name']} (${a['performer_phone']})', style: const TextStyle(fontSize: 13)),
          Text('${widget.loc.get('admin_sec_requester')}: ${a['requester_name']} (${a['requester_email']})', style: const TextStyle(fontSize: 13)),
          const SizedBox(height: 14),
          const Divider(),
          const SizedBox(height: 10),
          Text(widget.loc.get('admin_assign_timeline'), style: const TextStyle(fontSize: 14, fontWeight: FontWeight.bold)),
          const SizedBox(height: 8),
          _buildTimelineRow(widget.loc.get('admin_assign_status_assigned'), a['assigned_at']),
          if (a['approved_execution_date'] != null && a['approved_execution_date'].toString().isNotEmpty)
            _buildTimelineRow(widget.loc.get('admin_assign_col_approved_date'), a['approved_execution_date']),
          if (a['accepted_at'] != null && a['accepted_at'].toString().isNotEmpty)
            _buildTimelineRow(widget.loc.get('admin_assign_status_accepted'), a['accepted_at']),
          if (a['started_at'] != null && a['started_at'].toString().isNotEmpty)
            _buildTimelineRow(widget.loc.get('admin_assign_status_in_progress'), a['started_at']),
          if (a['completed_at'] != null && a['completed_at'].toString().isNotEmpty)
            _buildTimelineRow(widget.loc.get('admin_assign_status_completed'), a['completed_at']),
          const SizedBox(height: 20),
          if (permitted.contains('reassign'))
            FilledButton.icon(
              style: FilledButton.styleFrom(backgroundColor: const Color(0xFF8B5CF6), padding: const EdgeInsets.symmetric(vertical: 14)),
              onPressed: _isReassigning ? null : _handleReassign,
              icon: const Icon(Icons.swap_horiz_rounded),
              label: Text(widget.loc.get('admin_assign_btn_reassign')),
            ),
        ],
      ),
    );
  }

  Widget _buildTimelineRow(String label, dynamic date) {
    final formattedDate = date != null && date.toString().isNotEmpty
        ? AdminFormatters.formatDateTime(widget.loc, date.toString())
        : '—';
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 3),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(label, style: const TextStyle(fontSize: 12.5)),
          Text(formattedDate, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600)),
        ],
      ),
    );
  }
}
