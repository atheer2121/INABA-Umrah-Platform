import 'dart:math' as math;
import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../requester/models/requester_notification_model.dart';
import '../services/supervisor_service.dart';

/// Tab 4: Field Supervisor Notifications Center (الإشعارات)
/// Connects directly to authenticated /api/v1/notifications/ endpoints with
/// live unread tracking, filtering, server-side pagination, pull-to-refresh,
/// read/unread mutations, and role-aware navigation to Assignments and Reviews.
class SupervisorNotificationsTab extends StatefulWidget {
  final SupervisorService service;
  final ValueChanged<int>? onNavigateToTab;
  final ValueChanged<int>? onUnreadCountChanged;

  const SupervisorNotificationsTab({
    super.key,
    required this.service,
    this.onNavigateToTab,
    this.onUnreadCountChanged,
  });

  @override
  State<SupervisorNotificationsTab> createState() => SupervisorNotificationsTabState();
}

class SupervisorNotificationsTabState extends State<SupervisorNotificationsTab> {
  final ScrollController _scrollController = ScrollController();

  List<RequesterNotificationModel> _items = [];
  int _unreadCount = 0;
  String _activeFilter = 'all'; // 'all', 'unread', 'read'
  int _currentPage = 1;
  int _totalPages = 1;

  bool _isLoading = true;
  bool _isLoadingMore = false;
  bool _isMarkingAll = false;
  String? _errorMessage;

  // Request sequence counter to discard stale out-of-order responses
  int _requestSeq = 0;

  @override
  void initState() {
    super.initState();
    _scrollController.addListener(_onScroll);
    _loadData(page: 1);
  }

  @override
  void dispose() {
    _scrollController.removeListener(_onScroll);
    _scrollController.dispose();
    super.dispose();
  }

  /// Exposed for re-tap refresh from SupervisorShellScreen
  void refresh() {
    _loadData(page: 1, isRefresh: true);
  }

  void _onScroll() {
    if (_scrollController.position.pixels >= _scrollController.position.maxScrollExtent - 200) {
      if (_currentPage < _totalPages && !_isLoadingMore && !_isLoading) {
        _loadMore();
      }
    }
  }

  Future<void> _loadData({int page = 1, bool isRefresh = false}) async {
    final seq = ++_requestSeq;

    if (!isRefresh && page == 1) {
      setState(() {
        _isLoading = true;
        _errorMessage = null;
      });
    }

    try {
      final results = await Future.wait([
        widget.service.getNotifications(
          page: page,
          perPage: 15,
          filter: _activeFilter,
        ),
        widget.service.getNotificationsUnreadCount(),
      ]);

      if (!mounted || seq != _requestSeq) return;

      final pageData = results[0] as RequesterNotificationsPageModel;
      final serverUnread = results[1] as int;

      setState(() {
        _items = pageData.items;
        _unreadCount = serverUnread;
        _currentPage = pageData.currentPage;
        _totalPages = pageData.totalPages;
        _isLoading = false;
        _errorMessage = null;
      });

      widget.onUnreadCountChanged?.call(_unreadCount);
    } catch (e) {
      if (!mounted || seq != _requestSeq) return;
      setState(() {
        _isLoading = false;
        _errorMessage = e.toString();
      });
    }
  }

  Future<void> _loadMore() async {
    if (_isLoadingMore || _currentPage >= _totalPages) return;
    setState(() => _isLoadingMore = true);

    final nextPage = _currentPage + 1;
    final seq = _requestSeq;

    try {
      final pageData = await widget.service.getNotifications(
        page: nextPage,
        perPage: 15,
        filter: _activeFilter,
      );

      if (!mounted || seq != _requestSeq) return;

      final existingIds = _items.map((i) => i.id).toSet();
      final newItems = pageData.items.where((i) => !existingIds.contains(i.id)).toList();

      setState(() {
        _items.addAll(newItems);
        _currentPage = pageData.currentPage;
        _totalPages = pageData.totalPages;
        _isLoadingMore = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() => _isLoadingMore = false);
    }
  }

  void _switchFilter(String filter) {
    if (_activeFilter == filter) return;
    setState(() {
      _activeFilter = filter;
    });
    _loadData(page: 1);
  }

  // ===========================================================================
  // MARK READ ACTIONS
  // ===========================================================================
  Future<void> _handleMarkOneRead(RequesterNotificationModel item) async {
    if (!item.isUnread) return;

    // Optimistic local update
    final idx = _items.indexWhere((n) => n.id == item.id);
    if (idx >= 0) {
      setState(() {
        _items[idx] = item.copyWith(isRead: true);
        _unreadCount = math.max(0, _unreadCount - 1);
      });
      widget.onUnreadCountChanged?.call(_unreadCount);
    }

    try {
      final success = await widget.service.markNotificationRead(item.id);
      if (!success && mounted) {
        // Revert on backend failure
        setState(() {
          if (idx >= 0 && idx < _items.length) {
            _items[idx] = item.copyWith(isRead: false);
            _unreadCount += 1;
          }
        });
        widget.onUnreadCountChanged?.call(_unreadCount);
      }
    } catch (_) {
      if (mounted) {
        setState(() {
          if (idx >= 0 && idx < _items.length) {
            _items[idx] = item.copyWith(isRead: false);
            _unreadCount += 1;
          }
        });
        widget.onUnreadCountChanged?.call(_unreadCount);
      }
    }
  }

  Future<void> _confirmMarkAllRead(BuildContext context, AppLocalizations loc, bool isDark) async {
    if (_unreadCount == 0 || _isMarkingAll) return;

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        backgroundColor: isDark ? AppTheme.darkBgCard : Colors.white,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        title: Text(
          loc.get('notif_mark_all_read'),
          style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
        ),
        content: Text(
          loc.get('supervisor_notif_mark_all_prompt'),
          style: const TextStyle(fontSize: 13, height: 1.4),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: Text(loc.get('btn_cancel')),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(
              backgroundColor: AppTheme.primary,
              foregroundColor: Colors.white,
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
            ),
            onPressed: () => Navigator.pop(ctx, true),
            child: Text(loc.get('notif_mark_all_read')),
          ),
        ],
      ),
    );

    if (!context.mounted) return;
    if (confirmed == true && mounted) {
      _executeMarkAllRead(context, loc);
    }
  }

  Future<void> _executeMarkAllRead(BuildContext context, AppLocalizations loc) async {
    setState(() => _isMarkingAll = true);

    final prevItems = List<RequesterNotificationModel>.from(_items);
    final prevUnread = _unreadCount;

    // Optimistically mark all read
    setState(() {
      _unreadCount = 0;
      if (_activeFilter == 'unread') {
        _items = [];
      } else {
        _items = _items.map((i) => i.copyWith(isRead: true)).toList();
      }
    });
    widget.onUnreadCountChanged?.call(0);

    try {
      final success = await widget.service.markAllNotificationsRead();
      if (!mounted) return;
      setState(() => _isMarkingAll = false);

      if (!context.mounted) return;

      if (success) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(loc.get('notif_all_marked_read')),
            backgroundColor: AppTheme.primary,
            behavior: SnackBarBehavior.floating,
            duration: const Duration(seconds: 2),
          ),
        );
      } else {
        // Revert on failure
        setState(() {
          _items = prevItems;
          _unreadCount = prevUnread;
        });
        widget.onUnreadCountChanged?.call(_unreadCount);
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              loc.isAr
                  ? 'تعذر إكمال العملية، يرجى المحاولة لاحقاً'
                  : 'Operation failed, please try again',
            ),
            backgroundColor: Colors.red,
            behavior: SnackBarBehavior.floating,
          ),
        );
      }
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _isMarkingAll = false;
        _items = prevItems;
        _unreadCount = prevUnread;
      });
      widget.onUnreadCountChanged?.call(_unreadCount);
      if (!context.mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            loc.isAr
                ? 'تعذر إكمال العملية، يرجى المحاولة لاحقاً'
                : 'Operation failed, please try again',
          ),
          backgroundColor: Colors.red,
          behavior: SnackBarBehavior.floating,
        ),
      );
    }
  }

  // ===========================================================================
  // ITEM TAP & SMART NAVIGATION
  // ===========================================================================
  void _handleItemTap(BuildContext context, AppLocalizations loc, bool isDark, RequesterNotificationModel item) {
    if (item.isUnread) {
      _handleMarkOneRead(item);
    }
    _showDetailsModal(context, loc, isDark, item);
  }

  void _showDetailsModal(
    BuildContext context,
    AppLocalizations loc,
    bool isDark,
    RequesterNotificationModel item,
  ) {
    final colorScheme = Theme.of(context).colorScheme;
    final catLabel = _getCategoryLabel(loc, item.notificationType);
    final accent = _getCategoryColor(item.notificationType);

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: isDark ? AppTheme.darkBgCard : Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (ctx) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 12, 20, 24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              // Drag handle
              Center(
                child: Container(
                  width: 40,
                  height: 4,
                  margin: const EdgeInsets.only(bottom: 16),
                  decoration: BoxDecoration(
                    color: colorScheme.outlineVariant.withAlpha(90),
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ),

              // Category Badge & Relative Time
              Row(
                children: [
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                    decoration: BoxDecoration(
                      color: accent.withAlpha(isDark ? 40 : 25),
                      borderRadius: BorderRadius.circular(8),
                      border: Border.all(color: accent.withAlpha(isDark ? 90 : 60)),
                    ),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Icon(_getCategoryIcon(item.notificationType), size: 14, color: accent),
                        const SizedBox(width: 6),
                        Text(
                          catLabel,
                          style: TextStyle(
                            fontSize: 11,
                            fontWeight: FontWeight.bold,
                            color: accent,
                          ),
                        ),
                      ],
                    ),
                  ),
                  const Spacer(),
                  Text(
                    _formatRelativeTime(item.createdAt, loc),
                    style: TextStyle(
                      fontSize: 11.5,
                      color: isDark ? Colors.white60 : Colors.black45,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 14),

              // Notification Title
              Text(
                item.title,
                style: const TextStyle(
                  fontSize: 17,
                  fontWeight: FontWeight.bold,
                  height: 1.3,
                ),
              ),
              const SizedBox(height: 10),

              // Full Message
              Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: isDark ? const Color(0xFF0F2E22) : AppTheme.bgSubtle,
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(color: colorScheme.outlineVariant.withAlpha(45)),
                ),
                child: Text(
                  item.message,
                  style: TextStyle(
                    fontSize: 13.5,
                    height: 1.5,
                    color: isDark ? Colors.white70 : const Color(0xFF1E293B),
                  ),
                ),
              ),
              const SizedBox(height: 14),

              // Linked Request Reference if present
              if (item.relatedRequestId != null && item.relatedRequestId! > 0) ...[
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                  decoration: BoxDecoration(
                    color: AppTheme.accentGold.withAlpha(isDark ? 25 : 18),
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(color: AppTheme.accentGold.withAlpha(60)),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      const Icon(Icons.tag_rounded, size: 16, color: AppTheme.accentGold),
                      const SizedBox(width: 6),
                      Text(
                        '${loc.get('supervisor_notif_linked_request')}: #${item.relatedRequestId}',
                        style: const TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.bold,
                          color: AppTheme.accentGold,
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 16),
              ],

              // Role-Aware Action Buttons
              if (item.notificationType == 'assignment') ...[
                ElevatedButton.icon(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: AppTheme.primary,
                    foregroundColor: Colors.white,
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    padding: const EdgeInsets.symmetric(vertical: 13),
                  ),
                  onPressed: () {
                    Navigator.pop(ctx);
                    widget.onNavigateToTab?.call(1); // Switch to Tab 1 (Assignments)
                  },
                  icon: const Icon(Icons.alt_route_rounded, size: 18),
                  label: Text(
                    loc.get('supervisor_notif_nav_assignments'),
                    style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
                  ),
                ),
                const SizedBox(height: 8),
              ] else if (item.notificationType == 'document_review') ...[
                ElevatedButton.icon(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: AppTheme.primary,
                    foregroundColor: Colors.white,
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    padding: const EdgeInsets.symmetric(vertical: 13),
                  ),
                  onPressed: () {
                    Navigator.pop(ctx);
                    widget.onNavigateToTab?.call(2); // Switch to Tab 2 (Reviews)
                  },
                  icon: const Icon(Icons.fact_check_rounded, size: 18),
                  label: Text(
                    loc.get('supervisor_notif_nav_reviews'),
                    style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
                  ),
                ),
                const SizedBox(height: 8),
              ] else if (item.notificationType == 'status_update') ...[
                ElevatedButton.icon(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: AppTheme.primary,
                    foregroundColor: Colors.white,
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    padding: const EdgeInsets.symmetric(vertical: 13),
                  ),
                  onPressed: () {
                    Navigator.pop(ctx);
                    widget.onNavigateToTab?.call(1); // Switch to Tab 1 (Assignments)
                  },
                  icon: const Icon(Icons.alt_route_rounded, size: 18),
                  label: Text(
                    loc.get('supervisor_notif_nav_assignments'),
                    style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
                  ),
                ),
                const SizedBox(height: 8),
              ],

              // Close Button
              OutlinedButton(
                style: OutlinedButton.styleFrom(
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  padding: const EdgeInsets.symmetric(vertical: 11),
                ),
                onPressed: () => Navigator.pop(ctx),
                child: Text(loc.get('btn_close')),
              ),
            ],
          ),
        ),
      ),
    );
  }

  // ===========================================================================
  // MAIN BUILD
  // ===========================================================================
  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final colorScheme = theme.colorScheme;

    return RefreshIndicator(
      color: AppTheme.accentGold,
      onRefresh: () => _loadData(page: 1, isRefresh: true),
      child: CustomScrollView(
        controller: _scrollController,
        physics: const AlwaysScrollableScrollPhysics(),
        slivers: [
          // 1. Overview Emerald Card
          SliverToBoxAdapter(
            child: Padding(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 10),
              child: _buildOverviewCard(context, loc, isDark),
            ),
          ),

          // 2. Filter Pills
          SliverToBoxAdapter(
            child: Padding(
              padding: const EdgeInsets.fromLTRB(16, 4, 16, 12),
              child: _buildFilterBar(loc, isDark, colorScheme),
            ),
          ),

          // 3. Error Banner if fetch failed
          if (_errorMessage != null)
            SliverToBoxAdapter(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(16, 0, 16, 12),
                child: _buildErrorBanner(loc, isDark),
              ),
            ),

          // 4. Notifications List or States
          if (_isLoading && _items.isEmpty)
            const SliverFillRemaining(
              hasScrollBody: false,
              child: Center(
                child: CircularProgressIndicator(color: AppTheme.accentGold),
              ),
            )
          else if (_items.isEmpty)
            SliverFillRemaining(
              hasScrollBody: false,
              child: _buildEmptyState(loc, isDark),
            )
          else
            SliverPadding(
              padding: const EdgeInsets.fromLTRB(16, 0, 16, 24),
              sliver: SliverList(
                delegate: SliverChildBuilderDelegate(
                  (context, index) {
                    if (index == _items.length) {
                      return _isLoadingMore
                          ? const Padding(
                              padding: EdgeInsets.symmetric(vertical: 16),
                              child: Center(
                                child: SizedBox(
                                  width: 24,
                                  height: 24,
                                  child: CircularProgressIndicator(
                                    strokeWidth: 2.2,
                                    color: AppTheme.accentGold,
                                  ),
                                ),
                              ),
                            )
                          : const SizedBox.shrink();
                    }

                    final item = _items[index];
                    return Padding(
                      padding: const EdgeInsets.only(bottom: 10),
                      child: _buildNotificationCard(context, loc, isDark, colorScheme, item),
                    );
                  },
                  childCount: _items.length + (_isLoadingMore ? 1 : 0),
                ),
              ),
            ),
        ],
      ),
    );
  }

  // ===========================================================================
  // 1. OVERVIEW EMERALD CARD
  // ===========================================================================
  Widget _buildOverviewCard(BuildContext context, AppLocalizations loc, bool isDark) {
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
        borderRadius: BorderRadius.circular(20),
        boxShadow: [
          BoxShadow(
            color: const Color(0xFF0E4D34).withAlpha(isDark ? 80 : 40),
            blurRadius: 12,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                width: 48,
                height: 48,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  color: Colors.white.withAlpha(22),
                  border: Border.all(color: AppTheme.accentGold, width: 1.8),
                ),
                child: const Center(
                  child: Icon(Icons.notifications_active_rounded, color: AppTheme.accentGold, size: 24),
                ),
              ),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      loc.get('supervisor_tab_notifications'),
                      style: const TextStyle(
                        color: Colors.white,
                        fontWeight: FontWeight.bold,
                        fontSize: 17,
                        letterSpacing: -0.2,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      loc.get('supervisor_notif_center_desc'),
                      style: TextStyle(
                        color: Colors.white.withAlpha(200),
                        fontSize: 11.5,
                        height: 1.35,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),

          // Bottom info row: unread badge + mark all as read action
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(
                  color: AppTheme.accentGold.withAlpha(35),
                  borderRadius: BorderRadius.circular(8),
                  border: Border.all(color: AppTheme.accentGold, width: 0.9),
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Icon(Icons.mark_email_unread_rounded, size: 14, color: AppTheme.accentGold),
                    const SizedBox(width: 6),
                    Text(
                      _unreadCount > 0
                          ? '$_unreadCount ${loc.get(_unreadCount == 1 ? 'supervisor_notif_badge_unread' : 'supervisor_notif_badge_unread_plural')}'
                          : loc.get('notif_empty_unread'),
                      style: const TextStyle(
                        color: AppTheme.accentGold,
                        fontWeight: FontWeight.bold,
                        fontSize: 11.5,
                      ),
                    ),
                  ],
                ),
              ),

              if (_unreadCount > 0)
                Material(
                  color: Colors.transparent,
                  child: InkWell(
                    borderRadius: BorderRadius.circular(8),
                    onTap: _isMarkingAll ? null : () => _confirmMarkAllRead(context, loc, isDark),
                    child: Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                      child: _isMarkingAll
                          ? const SizedBox(
                              width: 16,
                              height: 16,
                              child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                            )
                          : Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                const Icon(Icons.done_all_rounded, size: 15, color: Colors.white70),
                                const SizedBox(width: 5),
                                Text(
                                  loc.get('notif_mark_all_read'),
                                  style: const TextStyle(
                                    color: Colors.white,
                                    fontSize: 11.5,
                                    fontWeight: FontWeight.w600,
                                    decoration: TextDecoration.underline,
                                  ),
                                ),
                              ],
                            ),
                    ),
                  ),
                ),
            ],
          ),
        ],
      ),
    );
  }

  // ===========================================================================
  // 2. FILTER PILLS BAR
  // ===========================================================================
  Widget _buildFilterBar(AppLocalizations loc, bool isDark, ColorScheme colorScheme) {
    return Container(
      padding: const EdgeInsets.all(4),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF0F2E22) : AppTheme.bgSubtle,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: colorScheme.outlineVariant.withAlpha(50)),
      ),
      child: Row(
        children: [
          Expanded(child: _buildFilterTab(loc.get('notif_tab_all'), 'all', isDark)),
          Expanded(
            child: _buildFilterTab(
              loc.get('notif_tab_unread'),
              'unread',
              isDark,
              badgeCount: _unreadCount > 0 ? _unreadCount : null,
            ),
          ),
          Expanded(child: _buildFilterTab(loc.get('notif_tab_read'), 'read', isDark)),
        ],
      ),
    );
  }

  Widget _buildFilterTab(String label, String filterKey, bool isDark, {int? badgeCount}) {
    final isSelected = _activeFilter == filterKey;

    return Material(
      color: Colors.transparent,
      child: InkWell(
        borderRadius: BorderRadius.circular(10),
        onTap: () => _switchFilter(filterKey),
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 200),
          padding: const EdgeInsets.symmetric(vertical: 8),
          decoration: BoxDecoration(
            color: isSelected
                ? (isDark ? AppTheme.primaryDark : AppTheme.primary)
                : Colors.transparent,
            borderRadius: BorderRadius.circular(10),
            boxShadow: isSelected
                ? [
                    BoxShadow(
                      color: AppTheme.primary.withAlpha(isDark ? 80 : 35),
                      blurRadius: 4,
                      offset: const Offset(0, 2),
                    ),
                  ]
                : null,
          ),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Text(
                label,
                style: TextStyle(
                  fontSize: 12,
                  fontWeight: isSelected ? FontWeight.bold : FontWeight.w600,
                  color: isSelected
                      ? Colors.white
                      : (isDark ? Colors.white60 : Colors.black54),
                ),
              ),
              if (badgeCount != null) ...[
                const SizedBox(width: 5),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 1),
                  decoration: BoxDecoration(
                    color: isSelected ? AppTheme.accentGold : Colors.red,
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Text(
                    '$badgeCount',
                    style: TextStyle(
                      fontSize: 10,
                      fontWeight: FontWeight.bold,
                      color: isSelected ? AppTheme.primaryDark : Colors.white,
                    ),
                  ),
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }

  // ===========================================================================
  // 3. ERROR BANNER
  // ===========================================================================
  Widget _buildErrorBanner(AppLocalizations loc, bool isDark) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      decoration: BoxDecoration(
        color: Colors.red.withAlpha(isDark ? 35 : 20),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: Colors.red.withAlpha(isDark ? 80 : 50)),
      ),
      child: Row(
        children: [
          const Icon(Icons.error_outline_rounded, color: Colors.red, size: 20),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              _errorMessage ?? '',
              style: const TextStyle(fontSize: 12, color: Colors.red, height: 1.3),
            ),
          ),
          const SizedBox(width: 8),
          TextButton.icon(
            style: TextButton.styleFrom(
              foregroundColor: Colors.red,
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
            ),
            onPressed: () => _loadData(page: 1),
            icon: const Icon(Icons.refresh_rounded, size: 16),
            label: Text(
              loc.get('retry'),
              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold),
            ),
          ),
        ],
      ),
    );
  }

  // ===========================================================================
  // 4. EMPTY STATE
  // ===========================================================================
  Widget _buildEmptyState(AppLocalizations loc, bool isDark) {
    String title;
    switch (_activeFilter) {
      case 'unread':
        title = loc.get('notif_empty_unread');
        break;
      case 'read':
        title = loc.get('notif_empty_read');
        break;
      case 'all':
      default:
        title = loc.get('notif_empty_all');
        break;
    }

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 32, vertical: 40),
      child: Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: 72,
              height: 72,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                color: isDark ? const Color(0xFF0F2E22) : AppTheme.bgSubtle,
                border: Border.all(color: AppTheme.accentGold.withAlpha(60), width: 1.5),
              ),
              child: const Center(
                child: Icon(Icons.notifications_none_rounded, color: AppTheme.accentGold, size: 36),
              ),
            ),
            const SizedBox(height: 16),
            Text(
              title,
              textAlign: TextAlign.center,
              style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
            ),
            const SizedBox(height: 8),
            Text(
              loc.get('supervisor_notif_empty_desc'),
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: 12.5,
                color: isDark ? Colors.white60 : Colors.black45,
                height: 1.45,
              ),
            ),
          ],
        ),
      ),
    );
  }

  // ===========================================================================
  // 5. NOTIFICATION CARD
  // ===========================================================================
  Widget _buildNotificationCard(
    BuildContext context,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
    RequesterNotificationModel item,
  ) {
    final isUnread = item.isUnread;
    final catColor = _getCategoryColor(item.notificationType);
    final catLabel = _getCategoryLabel(loc, item.notificationType);

    return Container(
      decoration: BoxDecoration(
        color: isUnread
            ? (isDark ? const Color(0xFF14382A) : const Color(0xFFF7FAF8))
            : (isDark ? const Color(0xFF0F2E22) : Colors.white),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: isUnread
              ? AppTheme.accentGold.withAlpha(isDark ? 90 : 70)
              : colorScheme.outlineVariant.withAlpha(50),
          width: isUnread ? 1.4 : 1.0,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withAlpha(isDark ? 30 : 10),
            blurRadius: 6,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          borderRadius: BorderRadius.circular(16),
          onTap: () => _handleItemTap(context, loc, isDark, item),
          child: Padding(
            padding: const EdgeInsets.all(14),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // Category Icon with Status Dot
                Stack(
                  clipBehavior: Clip.none,
                  children: [
                    Container(
                      width: 42,
                      height: 42,
                      decoration: BoxDecoration(
                        color: catColor.withAlpha(isDark ? 40 : 25),
                        shape: BoxShape.circle,
                        border: Border.all(color: catColor.withAlpha(isDark ? 80 : 50), width: 1.2),
                      ),
                      child: Center(
                        child: Icon(_getCategoryIcon(item.notificationType), size: 20, color: catColor),
                      ),
                    ),
                    if (isUnread)
                      Positioned(
                        top: 0,
                        right: 0,
                        child: Container(
                          width: 10,
                          height: 10,
                          decoration: BoxDecoration(
                            color: AppTheme.accentGold,
                            shape: BoxShape.circle,
                            border: Border.all(
                              color: isDark ? const Color(0xFF14382A) : Colors.white,
                              width: 1.5,
                            ),
                          ),
                        ),
                      ),
                  ],
                ),
                const SizedBox(width: 12),

                // Content
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      // Header: Category label + Relative timestamp
                      Row(
                        children: [
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                            decoration: BoxDecoration(
                              color: catColor.withAlpha(isDark ? 30 : 18),
                              borderRadius: BorderRadius.circular(6),
                            ),
                            child: Text(
                              catLabel,
                              style: TextStyle(
                                fontSize: 10,
                                fontWeight: FontWeight.bold,
                                color: catColor,
                              ),
                            ),
                          ),
                          const Spacer(),
                          Text(
                            _formatRelativeTime(item.createdAt, loc),
                            style: TextStyle(
                              fontSize: 10.5,
                              color: isDark ? Colors.white54 : Colors.black45,
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 6),

                      // Title
                      Text(
                        item.title,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          fontSize: 13.5,
                          fontWeight: isUnread ? FontWeight.bold : FontWeight.w600,
                          color: isDark ? Colors.white : const Color(0xFF0F172A),
                        ),
                      ),
                      const SizedBox(height: 4),

                      // Message snippet
                      Text(
                        item.message,
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          fontSize: 11.5,
                          height: 1.4,
                          color: isDark ? Colors.white70 : Colors.black54,
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 8),

                // Arrow indicator
                Padding(
                  padding: const EdgeInsets.only(top: 14),
                  child: Icon(
                    Icons.chevron_left_rounded,
                    size: 20,
                    color: isDark ? Colors.white38 : Colors.black26,
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  // ===========================================================================
  // HELPERS
  // ===========================================================================
  IconData _getCategoryIcon(String type) {
    switch (type) {
      case 'assignment':
        return Icons.alt_route_rounded;
      case 'document_review':
        return Icons.fact_check_rounded;
      case 'status_update':
        return Icons.published_with_changes_rounded;
      case 'certificate':
        return Icons.workspace_premium_rounded;
      case 'reminder':
        return Icons.alarm_rounded;
      case 'system':
      default:
        return Icons.notifications_active_rounded;
    }
  }

  Color _getCategoryColor(String type) {
    switch (type) {
      case 'assignment':
        return AppTheme.accentGold;
      case 'document_review':
        return const Color(0xFF16A34A);
      case 'status_update':
        return const Color(0xFF0284C7);
      case 'certificate':
        return const Color(0xFFD97706);
      case 'reminder':
        return const Color(0xFFEA580C);
      case 'system':
      default:
        return AppTheme.primary;
    }
  }

  String _getCategoryLabel(AppLocalizations loc, String type) {
    switch (type) {
      case 'assignment':
        return loc.get('notif_type_assignment');
      case 'document_review':
        return loc.get('notif_type_document_review');
      case 'status_update':
        return loc.get('notif_type_status_update');
      case 'certificate':
        return loc.get('notif_type_certificate');
      case 'reminder':
        return loc.get('notif_type_reminder');
      case 'system':
      default:
        return loc.get('notif_type_system');
    }
  }

  String _formatRelativeTime(String? rawDate, AppLocalizations loc) {
    if (rawDate == null || rawDate.isEmpty) return '';
    try {
      final normalized = rawDate.contains('T') ? rawDate : rawDate.replaceFirst(' ', 'T');
      final dt = DateTime.tryParse(normalized);
      if (dt == null) return rawDate;

      final diff = DateTime.now().difference(dt);
      if (diff.inSeconds < 60) {
        return loc.isAr ? 'الآن' : 'Just now';
      }
      if (diff.inMinutes < 60) {
        final m = diff.inMinutes;
        return loc.isAr ? 'منذ $m دقيقة' : '$m min ago';
      }
      if (diff.inHours < 24) {
        final h = diff.inHours;
        return loc.isAr ? 'منذ $h ساعة' : '$h h ago';
      }
      if (diff.inDays < 7) {
        final d = diff.inDays;
        return loc.isAr ? 'منذ $d يوم' : '$d d ago';
      }
      return '${dt.year}-${dt.month.toString().padLeft(2, '0')}-${dt.day.toString().padLeft(2, '0')}';
    } catch (_) {
      return rawDate;
    }
  }
}
