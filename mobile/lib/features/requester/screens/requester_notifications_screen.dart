import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../../core/auth/auth_state.dart';
import '../../../core/models/user_model.dart';
import '../../../core/widgets/common_states.dart';
import '../../performer/widgets/performer_assignment_details_sheet.dart';
import '../controllers/requester_notification_controller.dart';
import '../models/requester_notification_model.dart';
import '../utils/requester_formatters.dart';
import 'requester_request_details_screen.dart';

/// Production-grade Notifications Screen for the Requester application
/// Connects to existing INABAH notification endpoints with live unread counts,
/// tab filtering ('all', 'unread', 'read'), server pagination, and authorized
/// deep linking to Umrah Request Details.
class RequesterNotificationsScreen extends StatefulWidget {
  const RequesterNotificationsScreen({super.key});

  @override
  State<RequesterNotificationsScreen> createState() => _RequesterNotificationsScreenState();
}

class _RequesterNotificationsScreenState extends State<RequesterNotificationsScreen> {
  final RequesterNotificationController _controller = RequesterNotificationController();
  final ScrollController _scrollController = ScrollController();
  String _activeTab = 'all'; // 'all', 'unread', 'read'

  bool get _isPerformerUser {
    final active = AuthState().activeRole;
    if (active == UserRole.performer) return true;
    if (active != null && active != UserRole.performer) return false;
    return AuthState().currentUser?.hasRole(UserRole.performer) == true;
  }

  @override
  void initState() {
    super.initState();
    _scrollController.addListener(_onScroll);
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _loadData();
    });
  }

  @override
  void dispose() {
    _scrollController.removeListener(_onScroll);
    _scrollController.dispose();
    super.dispose();
  }

  void _onScroll() {
    if (_scrollController.position.pixels >= _scrollController.position.maxScrollExtent - 200) {
      if (_controller.hasMorePages && !_controller.isLoadingMore && !_controller.isLoadingList) {
        _controller.loadNextPage();
      }
    }
  }

  Future<void> _loadData({bool isRefresh = false}) async {
    await _controller.fetchNotifications(
      page: 1,
      filter: _activeTab,
      isRefresh: isRefresh,
    );
  }

  void _switchTab(String tab) {
    if (_activeTab == tab) return;
    setState(() {
      _activeTab = tab;
    });
    _controller.fetchNotifications(page: 1, filter: tab);
  }

  Future<void> _handleMarkAllRead(BuildContext context, AppLocalizations loc) async {
    final success = await _controller.markAllAsRead();
    if (!context.mounted) return;

    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(
          success ? loc.get('notif_all_marked_read') : loc.get('operation_failed'),
        ),
        backgroundColor: success ? AppTheme.primary : AppTheme.statusDanger,
        behavior: SnackBarBehavior.floating,
        duration: const Duration(seconds: 2),
      ),
    );
  }

  Future<void> _handleNotificationTap(
    BuildContext context,
    RequesterNotificationModel item,
  ) async {
    // If unread, mark as read immediately
    if (item.isUnread) {
      _controller.markAsRead(item.id);
    }

    if (_isPerformerUser) {
      final asgId = item.relatedAssignmentId;
      final reqId = item.relatedRequestId;

      if ((asgId != null && asgId > 0) || (reqId != null && reqId > 0)) {
        await PerformerAssignmentDetailsSheet.show(
          context,
          assignmentId: asgId,
          requestId: reqId,
          onAssignmentUpdated: () => _controller.fetchNotifications(isRefresh: true),
        );
      } else {
        final loc = AppLocalizations.of(context);
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              loc.isAr
                  ? 'لا يوجد تكليف أو طلب مرتبط بهذا الإشعار'
                  : 'No assignment or request linked to this notification',
            ),
            behavior: SnackBarBehavior.floating,
          ),
        );
      }
      return;
    }

    // Requester workflow
    if (item.hasValidRequestReference) {
      Navigator.of(context).push(
        MaterialPageRoute(
          builder: (_) => RequesterRequestDetailsScreen(
            requestId: item.relatedRequestId!,
          ),
        ),
      );
    }
  }

  String _formatNotificationRelativeTime(
    String? rawDate,
    AppLocalizations loc,
  ) {
    if (rawDate == null || rawDate.isEmpty) return '';
    try {
      final normalized = rawDate.contains('T') ? rawDate : rawDate.replaceFirst(' ', 'T');
      final dt = DateTime.tryParse(normalized);
      if (dt == null) return RequesterFormatters.formatDate(rawDate);

      final now = DateTime.now();
      final diff = now.difference(dt);

      if (diff.inSeconds < 60) {
        return loc.isAr ? 'الآن' : 'Just now';
      }
      if (diff.inMinutes < 60) {
        final m = diff.inMinutes;
        return loc.isAr ? 'منذ $m دقيقة' : '$m min ago';
      }
      if (diff.inHours < 24) {
        final h = diff.inHours;
        return loc.isAr ? 'منذ $h ساعة' : '$h hr ago';
      }
      if (diff.inDays < 7) {
        final d = diff.inDays;
        return loc.isAr ? 'منذ $d يوم' : '$d d ago';
      }
      return RequesterFormatters.formatDate(rawDate, includeTime: true);
    } catch (_) {
      return RequesterFormatters.formatDate(rawDate);
    }
  }

  String _getLocalizedType(String type, AppLocalizations loc) {
    switch (type.toLowerCase()) {
      case 'status_update':
        return loc.get('notif_type_status_update');
      case 'assignment':
        return loc.get('notif_type_assignment');
      case 'document_review':
        return loc.get('notif_type_document_review');
      case 'certificate':
        return loc.get('notif_type_certificate');
      case 'reminder':
        return loc.get('notif_type_reminder');
      case 'system':
      default:
        return loc.get('notif_type_system');
    }
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;
    final isDark = theme.brightness == Brightness.dark;

    return Scaffold(
      backgroundColor: isDark ? AppTheme.darkBgMain : AppTheme.bgMain,
      appBar: AppBar(
        title: Text(
          loc.get('notifications_title'),
          style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 18),
        ),
        centerTitle: false,
        elevation: 0,
        scrolledUnderElevation: 1,
        actions: [
          ListenableBuilder(
            listenable: _controller,
            builder: (context, _) {
              if (_controller.unreadCount == 0) return const SizedBox.shrink();

              return TextButton.icon(
                onPressed: () => _handleMarkAllRead(context, loc),
                icon: const Icon(Icons.done_all_rounded, size: 18, color: AppTheme.accentGold),
                label: Text(
                  loc.get('notif_mark_all_read'),
                  style: const TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w600,
                    color: AppTheme.accentGold,
                  ),
                ),
              );
            },
          ),
          const SizedBox(width: 8),
        ],
      ),
      body: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 640),
          child: Column(
            children: [
              // -------------------------------------------------------------
              // 1. FILTER TABS BAR ('all', 'unread', 'read')
              // -------------------------------------------------------------
              Container(
                margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
                padding: const EdgeInsets.all(4),
                decoration: BoxDecoration(
                  color: isDark ? colorScheme.surfaceContainerHighest : colorScheme.surfaceContainerLowest,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(
                    color: isDark ? AppTheme.darkBorder : AppTheme.borderLight,
                  ),
                ),
                child: ListenableBuilder(
                  listenable: _controller,
                  builder: (context, _) {
                    return Row(
                      children: [
                        _buildFilterTab(
                          tabKey: 'all',
                          label: loc.get('notif_tab_all'),
                          isSelected: _activeTab == 'all',
                          colorScheme: colorScheme,
                          isDark: isDark,
                        ),
                        _buildFilterTab(
                          tabKey: 'unread',
                          label: loc.get('notif_tab_unread'),
                          isSelected: _activeTab == 'unread',
                          badgeCount: _controller.unreadCount,
                          colorScheme: colorScheme,
                          isDark: isDark,
                        ),
                        _buildFilterTab(
                          tabKey: 'read',
                          label: loc.get('notif_tab_read'),
                          isSelected: _activeTab == 'read',
                          colorScheme: colorScheme,
                          isDark: isDark,
                        ),
                      ],
                    );
                  },
                ),
              ),

              // -------------------------------------------------------------
              // 2. MAIN NOTIFICATIONS LIST WITH STATES
              // -------------------------------------------------------------
              Expanded(
                child: ListenableBuilder(
                  listenable: _controller,
                  builder: (context, _) {
                    if (_controller.isLoadingList && _controller.items.isEmpty) {
                      return const Center(child: InabaLoadingWidget());
                    }

                    if (_controller.error != null && _controller.items.isEmpty) {
                      return InabaErrorWidget.fromError(
                        error: _controller.error,
                        onRetry: () => _loadData(),
                      );
                    }

                    if (_controller.items.isEmpty) {
                      return _buildEmptyState(loc, colorScheme, isDark);
                    }

                    return RefreshIndicator(
                      onRefresh: () => _loadData(isRefresh: true),
                      color: AppTheme.primary,
                      child: ListView.separated(
                        controller: _scrollController,
                        physics: const AlwaysScrollableScrollPhysics(),
                        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
                        itemCount: _controller.items.length + (_controller.hasMorePages ? 1 : 0),
                        separatorBuilder: (_, _) => const SizedBox(height: 10),
                        itemBuilder: (context, index) {
                          if (index == _controller.items.length) {
                            return _buildLoadMoreIndicator(colorScheme);
                          }

                          final item = _controller.items[index];
                          return _buildNotificationCard(
                            context: context,
                            item: item,
                            loc: loc,
                            colorScheme: colorScheme,
                            isDark: isDark,
                          );
                        },
                      ),
                    );
                  },
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildFilterTab({
    required String tabKey,
    required String label,
    required bool isSelected,
    int? badgeCount,
    required ColorScheme colorScheme,
    required bool isDark,
  }) {
    return Expanded(
      child: GestureDetector(
        onTap: () => _switchTab(tabKey),
        behavior: HitTestBehavior.opaque,
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 200),
          curve: Curves.easeInOut,
          padding: const EdgeInsets.symmetric(vertical: 8),
          decoration: BoxDecoration(
            color: isSelected
                ? (isDark ? AppTheme.primary.withValues(alpha: 0.3) : AppTheme.primary)
                : Colors.transparent,
            borderRadius: BorderRadius.circular(9),
          ),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Text(
                label,
                style: TextStyle(
                  fontSize: 13,
                  fontWeight: isSelected ? FontWeight.bold : FontWeight.w500,
                  color: isSelected
                      ? Colors.white
                      : (isDark ? AppTheme.darkTextSecondary : AppTheme.textSecondary),
                ),
              ),
              if (badgeCount != null && badgeCount > 0) ...[
                const SizedBox(width: 6),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 1),
                  decoration: BoxDecoration(
                    color: isSelected
                        ? AppTheme.accentGold
                        : (isDark ? AppTheme.accentGold.withValues(alpha: 0.25) : AppTheme.accentGold.withValues(alpha: 0.18)),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Text(
                    badgeCount > 99 ? '99+' : '$badgeCount',
                    style: TextStyle(
                      fontSize: 10,
                      fontWeight: FontWeight.bold,
                      color: isSelected
                          ? Colors.white
                          : (isDark ? AppTheme.accentLight : AppTheme.accent),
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

  Widget _buildNotificationCard({
    required BuildContext context,
    required RequesterNotificationModel item,
    required AppLocalizations loc,
    required ColorScheme colorScheme,
    required bool isDark,
  }) {
    final isUnread = item.isUnread;

    return Material(
      color: Colors.transparent,
      child: InkWell(
        onTap: () => _handleNotificationTap(context, item),
        borderRadius: BorderRadius.circular(14),
        child: Container(
          decoration: BoxDecoration(
            color: isUnread
                ? (isDark
                    ? AppTheme.primary.withValues(alpha: 0.12)
                    : const Color(0xFFF6FBF8))
                : (isDark ? AppTheme.darkBgCard : colorScheme.surface),
            borderRadius: BorderRadius.circular(14),
            border: Border.all(
              color: isUnread
                  ? (isDark ? AppTheme.accentGold.withValues(alpha: 0.4) : AppTheme.primary.withValues(alpha: 0.3))
                  : (isDark ? AppTheme.darkBorder : AppTheme.borderLight),
              width: isUnread ? 1.3 : 1.0,
            ),
            boxShadow: isUnread
                ? [
                    BoxShadow(
                      color: AppTheme.primary.withValues(alpha: 0.04),
                      blurRadius: 8,
                      offset: const Offset(0, 2),
                    ),
                  ]
                : null,
          ),
          padding: const EdgeInsets.all(14),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Top Meta Row: Type Badge, Read/Unread Tag, Relative Time
              Row(
                children: [
                  // Icon badge
                  Container(
                    width: 32,
                    height: 32,
                    decoration: BoxDecoration(
                      color: item.iconBackgroundColor,
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Icon(
                      item.iconData,
                      size: 18,
                      color: item.accentColor,
                    ),
                  ),
                  const SizedBox(width: 10),

                  // Notification type chip
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                    decoration: BoxDecoration(
                      color: isDark
                          ? colorScheme.surfaceContainerHighest
                          : colorScheme.surfaceContainerLowest,
                      borderRadius: BorderRadius.circular(6),
                      border: Border.all(
                        color: isDark ? AppTheme.darkBorder : AppTheme.borderLight,
                      ),
                    ),
                    child: Text(
                      _getLocalizedType(item.notificationType, loc),
                      style: TextStyle(
                        fontSize: 11,
                        fontWeight: FontWeight.w600,
                        color: isDark ? AppTheme.darkTextSecondary : AppTheme.textSecondary,
                      ),
                    ),
                  ),

                  // Unread indicator dot
                  if (isUnread) ...[
                    const SizedBox(width: 8),
                    Container(
                      width: 7,
                      height: 7,
                      decoration: const BoxDecoration(
                        color: AppTheme.accentGold,
                        shape: BoxShape.circle,
                      ),
                    ),
                  ],

                  const Spacer(),

                  // Relative timestamp
                  Text(
                    _formatNotificationRelativeTime(item.createdAt, loc),
                    style: TextStyle(
                      fontSize: 11,
                      color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted,
                      fontWeight: FontWeight.w500,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 10),

              // Title
              Text(
                item.title,
                style: TextStyle(
                  fontSize: 14,
                  fontWeight: isUnread ? FontWeight.bold : FontWeight.w600,
                  color: isDark ? AppTheme.darkTextMain : AppTheme.textMain,
                  height: 1.3,
                ),
              ),
              const SizedBox(height: 5),

              // Message
              Text(
                item.message,
                style: TextStyle(
                  fontSize: 12.5,
                  color: isDark ? AppTheme.darkTextSecondary : AppTheme.textSecondary,
                  height: 1.45,
                ),
              ),
              const SizedBox(height: 12),

              // Bottom Actions Row
              Row(
                children: [
                  // Deep link to request / assignment details (if reference exists)
                  if (item.hasValidRequestReference || item.hasValidAssignmentReference) ...[
                    InkWell(
                      onTap: () => _handleNotificationTap(context, item),
                      borderRadius: BorderRadius.circular(8),
                      child: Container(
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                        decoration: BoxDecoration(
                          color: AppTheme.primary.withValues(alpha: isDark ? 0.2 : 0.08),
                          borderRadius: BorderRadius.circular(8),
                          border: Border.all(
                            color: AppTheme.primary.withValues(alpha: 0.3),
                          ),
                        ),
                        child: Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Icon(
                              _isPerformerUser ? Icons.assignment_outlined : Icons.receipt_long_outlined,
                              size: 14,
                              color: isDark ? AppTheme.accentGold : AppTheme.primary,
                            ),
                            const SizedBox(width: 5),
                            Text(
                              _isPerformerUser
                                  ? (item.hasValidAssignmentReference
                                      ? '${loc.isAr ? "تكليف العمرة" : "Umrah Assignment"} #${item.relatedAssignmentId}'
                                      : '${loc.isAr ? "تكليف لطلب العمرة" : "Assignment for Request"} #${item.relatedRequestId}')
                                  : '${loc.get('notif_umrah_request')} #${item.relatedRequestId}',
                              style: TextStyle(
                                fontSize: 11,
                                fontWeight: FontWeight.bold,
                                color: isDark ? AppTheme.accentGold : AppTheme.primary,
                              ),
                            ),
                            const SizedBox(width: 4),
                            Icon(
                              Icons.arrow_forward_ios,
                              size: 10,
                              color: isDark ? AppTheme.accentGold : AppTheme.primary,
                            ),
                          ],
                        ),
                      ),
                    ),
                  ],

                  const Spacer(),

                  // Mark as read action button (if unread)
                  if (isUnread) ...[
                    TextButton.icon(
                      onPressed: () => _controller.markAsRead(item.id),
                      style: TextButton.styleFrom(
                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                        minimumSize: Size.zero,
                        tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                      ),
                      icon: const Icon(Icons.check_circle_outline, size: 14, color: AppTheme.primary),
                      label: Text(
                        loc.get('notif_mark_read_btn'),
                        style: const TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.w600,
                          color: AppTheme.primary,
                        ),
                      ),
                    ),
                  ],
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildEmptyState(AppLocalizations loc, ColorScheme colorScheme, bool isDark) {
    String emptyTitle;
    if (_activeTab == 'unread') {
      emptyTitle = loc.get('notif_empty_unread');
    } else if (_activeTab == 'read') {
      emptyTitle = loc.get('notif_empty_read');
    } else {
      emptyTitle = loc.get('notif_empty_all');
    }

    return SingleChildScrollView(
      physics: const AlwaysScrollableScrollPhysics(),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 32, vertical: 60),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Container(
              width: 72,
              height: 72,
              decoration: BoxDecoration(
                color: isDark
                    ? colorScheme.surfaceContainerHighest
                    : AppTheme.primary.withValues(alpha: 0.08),
                shape: BoxShape.circle,
              ),
              child: Icon(
                Icons.notifications_none_rounded,
                size: 36,
                color: isDark ? AppTheme.accentGold : AppTheme.primary,
              ),
            ),
            const SizedBox(height: 18),
            Text(
              emptyTitle,
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: 16,
                fontWeight: FontWeight.bold,
                color: isDark ? AppTheme.darkTextMain : AppTheme.textMain,
              ),
            ),
            const SizedBox(height: 8),
            Text(
              loc.get('notif_empty_desc'),
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: 13,
                color: isDark ? AppTheme.darkTextSecondary : AppTheme.textSecondary,
                height: 1.45,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildLoadMoreIndicator(ColorScheme colorScheme) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 16),
      child: Center(
        child: SizedBox(
          width: 24,
          height: 24,
          child: CircularProgressIndicator(
            strokeWidth: 2.2,
            color: colorScheme.primary,
          ),
        ),
      ),
    );
  }
}
