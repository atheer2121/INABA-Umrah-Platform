import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../models/admin_more_models.dart';
import '../services/admin_service.dart';

class AdminNotificationsScreen extends StatefulWidget {
  const AdminNotificationsScreen({super.key});

  @override
  State<AdminNotificationsScreen> createState() => _AdminNotificationsScreenState();
}

class _AdminNotificationsScreenState extends State<AdminNotificationsScreen> with SingleTickerProviderStateMixin {
  final AdminService _adminService = AdminService();
  late TabController _tabController;

  // Platform Notification Logs state
  bool _isLoadingLogs = true;
  String? _logsError;
  AdminNotificationLogResponse? _logsResponse;
  int _logsPage = 1;

  // Admin In-App Notifications state
  bool _isLoadingMy = true;
  String? _myError;
  List<dynamic> _myNotifications = [];
  int _unreadCount = 0;

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: 2, vsync: this);
    _loadMyNotifications();
    _loadNotificationLogs();
  }

  @override
  void dispose() {
    _tabController.dispose();
    super.dispose();
  }

  Future<void> _loadMyNotifications() async {
    setState(() {
      _isLoadingMy = true;
      _myError = null;
    });

    try {
      final res = await _adminService.getAdminPersonalNotifications();
      if (mounted) {
        if (res['success'] == true) {
          final data = res['data'] ?? {};
          final list = (data['notifications'] as List?) ?? [];
          setState(() {
            _myNotifications = list;
            _unreadCount = (data['unread_count'] as num?)?.toInt() ?? 0;
            _isLoadingMy = false;
          });
        } else {
          setState(() {
            _myError = res['message']?.toString() ?? 'Failed to load notifications';
            _isLoadingMy = false;
          });
        }
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _myError = e.toString();
          _isLoadingMy = false;
        });
      }
    }
  }

  Future<void> _markAsRead(int notificationId) async {
    try {
      final res = await _adminService.markNotificationRead(notificationId);
      if (res['success'] == true) {
        _loadMyNotifications();
      }
    } catch (_) {}
  }

  Future<void> _markAllAsRead() async {
    try {
      final res = await _adminService.markAllNotificationsRead();
      if (res['success'] == true) {
        _loadMyNotifications();
      }
    } catch (_) {}
  }

  Future<void> _loadNotificationLogs({int page = 1}) async {
    setState(() {
      _isLoadingLogs = true;
      _logsError = null;
    });

    try {
      final res = await _adminService.getPlatformNotificationLogs(page: page);
      if (mounted) {
        if (res.success) {
          setState(() {
            _logsResponse = res;
            _logsPage = res.page;
            _isLoadingLogs = false;
          });
        } else {
          setState(() {
            _logsError = res.message;
            _isLoadingLogs = false;
          });
        }
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _logsError = e.toString();
          _isLoadingLogs = false;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);

    return Scaffold(
      appBar: AppBar(
        title: Text(
          l10n.translate('notifications_title'),
          style: const TextStyle(fontWeight: FontWeight.bold),
        ),
        backgroundColor: AppTheme.primary,
        foregroundColor: Colors.white,
        elevation: 0,
        bottom: TabBar(
          controller: _tabController,
          indicatorColor: AppTheme.accentGold,
          indicatorWeight: 3,
          labelColor: Colors.white,
          unselectedLabelColor: Colors.white70,
          tabs: [
            Tab(
              child: Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Text(l10n.translate('my_notifications')),
                  if (_unreadCount > 0) ...[
                    const SizedBox(width: 6),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                      decoration: BoxDecoration(
                        color: Colors.redAccent,
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: Text(
                        '$_unreadCount',
                        style: const TextStyle(fontSize: 11, color: Colors.white, fontWeight: FontWeight.bold),
                      ),
                    ),
                  ],
                ],
              ),
            ),
            Tab(text: l10n.translate('platform_notification_logs')),
          ],
        ),
      ),
      body: TabBarView(
        controller: _tabController,
        children: [
          _buildMyNotificationsTab(l10n),
          _buildPlatformLogsTab(l10n),
        ],
      ),
    );
  }

  Widget _buildMyNotificationsTab(AppLocalizations l10n) {
    if (_isLoadingMy) {
      return const Center(child: CircularProgressIndicator(color: AppTheme.primary));
    }

    if (_myError != null) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(Icons.error_outline, color: Colors.red, size: 48),
              const SizedBox(height: 12),
              Text(_myError!, textAlign: TextAlign.center),
              const SizedBox(height: 16),
              ElevatedButton.icon(
                onPressed: _loadMyNotifications,
                icon: const Icon(Icons.refresh),
                label: Text(l10n.translate('retry')),
              ),
            ],
          ),
        ),
      );
    }

    return Column(
      children: [
        if (_unreadCount > 0)
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
            color: AppTheme.primary.withAlpha(20),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(
                  '$_unreadCount ${l10n.translate('unread_notifications')}',
                  style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13, color: AppTheme.primary),
                ),
                TextButton.icon(
                  onPressed: _markAllAsRead,
                  icon: const Icon(Icons.done_all, size: 16, color: AppTheme.primary),
                  label: Text(
                    l10n.translate('mark_all_read'),
                    style: const TextStyle(fontSize: 12, color: AppTheme.primary),
                  ),
                ),
              ],
            ),
          ),
        Expanded(
          child: _myNotifications.isEmpty
              ? Center(
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(Icons.notifications_none, size: 54, color: Colors.grey.shade400),
                      const SizedBox(height: 12),
                      Text(
                        l10n.translate('no_notifications_found'),
                        style: TextStyle(color: Colors.grey.shade600, fontSize: 14),
                      ),
                    ],
                  ),
                )
              : RefreshIndicator(
                  onRefresh: _loadMyNotifications,
                  color: AppTheme.primary,
                  child: ListView.builder(
                    padding: const EdgeInsets.all(12),
                    itemCount: _myNotifications.length,
                    itemBuilder: (context, idx) {
                      final notif = _myNotifications[idx] as Map<String, dynamic>;
                      final isRead = notif['is_read'] == true || notif['is_read'] == 1;
                      final id = (notif['id'] as num?)?.toInt() ?? 0;
                      final title = notif['title']?.toString() ?? '-';
                      final body = notif['body']?.toString() ?? notif['message']?.toString() ?? '';
                      final createdAt = notif['created_at']?.toString() ?? '';

                      return Card(
                        margin: const EdgeInsets.only(bottom: 8),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(12),
                          side: BorderSide(
                            color: isRead ? Colors.grey.withAlpha(25) : AppTheme.accentGold.withAlpha(120),
                            width: isRead ? 1 : 1.5,
                          ),
                        ),
                        color: isRead ? Theme.of(context).cardColor : AppTheme.primary.withAlpha(10),
                        child: ListTile(
                          contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
                          leading: CircleAvatar(
                            backgroundColor: isRead ? Colors.grey.shade200 : AppTheme.primary.withAlpha(30),
                            child: Icon(
                              isRead ? Icons.notifications_none : Icons.notifications_active,
                              color: isRead ? Colors.grey.shade600 : AppTheme.primary,
                              size: 20,
                            ),
                          ),
                          title: Text(
                            title,
                            style: TextStyle(
                              fontWeight: isRead ? FontWeight.w600 : FontWeight.bold,
                              fontSize: 14,
                            ),
                          ),
                          subtitle: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              if (body.isNotEmpty) ...[
                                const SizedBox(height: 4),
                                Text(body, style: const TextStyle(fontSize: 12)),
                              ],
                              const SizedBox(height: 4),
                              Text(
                                createdAt,
                                style: TextStyle(fontSize: 10, color: Colors.grey.shade500),
                              ),
                            ],
                          ),
                          trailing: !isRead && id > 0
                              ? IconButton(
                                  icon: const Icon(Icons.check, size: 20, color: AppTheme.primary),
                                  tooltip: l10n.translate('mark_read'),
                                  onPressed: () => _markAsRead(id),
                                )
                              : null,
                        ),
                      );
                    },
                  ),
                ),
        ),
      ],
    );
  }

  Widget _buildPlatformLogsTab(AppLocalizations l10n) {
    if (_isLoadingLogs) {
      return const Center(child: CircularProgressIndicator(color: AppTheme.primary));
    }

    if (_logsError != null) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(Icons.error_outline, color: Colors.red, size: 48),
              const SizedBox(height: 12),
              Text(_logsError!, textAlign: TextAlign.center),
              const SizedBox(height: 16),
              ElevatedButton.icon(
                onPressed: () => _loadNotificationLogs(page: _logsPage),
                icon: const Icon(Icons.refresh),
                label: Text(l10n.translate('retry')),
              ),
            ],
          ),
        ),
      );
    }

    final res = _logsResponse;
    if (res == null || res.notifications.isEmpty) {
      return Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(Icons.list_alt, size: 54, color: Colors.grey.shade400),
            const SizedBox(height: 12),
            Text(
              l10n.translate('no_notifications_found'),
              style: TextStyle(color: Colors.grey.shade600, fontSize: 14),
            ),
          ],
        ),
      );
    }

    return RefreshIndicator(
      onRefresh: () => _loadNotificationLogs(page: 1),
      color: AppTheme.primary,
      child: Column(
        children: [
          Container(
            padding: const EdgeInsets.all(12),
            color: Colors.grey.withAlpha(20),
            child: Row(
              children: [
                Expanded(
                  child: _buildLogMetric(
                    l10n.translate('total_dispatched'),
                    res.metrics.total.toString(),
                    Icons.send,
                    AppTheme.primary,
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: _buildLogMetric(
                    l10n.translate('unread_status'),
                    res.metrics.unread.toString(),
                    Icons.mark_email_unread,
                    Colors.orange,
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: _buildLogMetric(
                    l10n.translate('read_status'),
                    res.metrics.read.toString(),
                    Icons.drafts,
                    Colors.green,
                  ),
                ),
              ],
            ),
          ),
          Expanded(
            child: ListView.builder(
              padding: const EdgeInsets.all(12),
              itemCount: res.notifications.length,
              itemBuilder: (context, idx) {
                final item = res.notifications[idx];
                return Card(
                  margin: const EdgeInsets.only(bottom: 8),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  elevation: 1,
                  child: Padding(
                    padding: const EdgeInsets.all(12),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Row(
                              children: [
                                Container(
                                  padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                  decoration: BoxDecoration(
                                    color: AppTheme.primary.withAlpha(20),
                                    borderRadius: BorderRadius.circular(4),
                                  ),
                                  child: Text(
                                    item.role.isEmpty ? 'USER' : item.role.toUpperCase(),
                                    style: const TextStyle(
                                      fontSize: 10,
                                      fontWeight: FontWeight.bold,
                                      color: AppTheme.primary,
                                    ),
                                  ),
                                ),
                                const SizedBox(width: 6),
                                Text(
                                  item.recipientName,
                                  style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
                                ),
                              ],
                            ),
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                              decoration: BoxDecoration(
                                color: item.isRead ? Colors.green.withAlpha(20) : Colors.orange.withAlpha(20),
                                borderRadius: BorderRadius.circular(6),
                              ),
                              child: Text(
                                item.isRead ? l10n.translate('read_status') : l10n.translate('unread_status'),
                                style: TextStyle(
                                  color: item.isRead ? Colors.green.shade800 : Colors.orange.shade800,
                                  fontSize: 11,
                                  fontWeight: FontWeight.bold,
                                ),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 6),
                        Text(
                          item.title,
                          style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13),
                        ),
                        if (item.message.isNotEmpty) ...[
                          const SizedBox(height: 2),
                          Text(
                            item.message,
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(fontSize: 12, color: Colors.grey.shade600),
                          ),
                        ],
                        const SizedBox(height: 6),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Text(
                              item.type,
                              style: TextStyle(fontSize: 11, color: Colors.grey.shade500),
                            ),
                            Text(
                              item.createdAt,
                              style: TextStyle(fontSize: 11, color: Colors.grey.shade500),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                );
              },
            ),
          ),
          if (res.totalPages > 1)
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
              decoration: BoxDecoration(
                color: Theme.of(context).cardColor,
                border: Border(top: BorderSide(color: Colors.grey.withAlpha(40))),
              ),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  IconButton(
                    icon: const Icon(Icons.chevron_left),
                    onPressed: _logsPage > 1 ? () => _loadNotificationLogs(page: _logsPage - 1) : null,
                  ),
                  Text('$_logsPage / ${res.totalPages}', style: const TextStyle(fontWeight: FontWeight.bold)),
                  IconButton(
                    icon: const Icon(Icons.chevron_right),
                    onPressed: _logsPage < res.totalPages ? () => _loadNotificationLogs(page: _logsPage + 1) : null,
                  ),
                ],
              ),
            ),
        ],
      ),
    );
  }

  Widget _buildLogMetric(String label, String value, IconData icon, Color color) {
    return Container(
      padding: const EdgeInsets.all(8),
      decoration: BoxDecoration(
        color: Theme.of(context).cardColor,
        borderRadius: BorderRadius.circular(8),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(icon, size: 14, color: color),
              const SizedBox(width: 4),
              Expanded(
                child: Text(
                  label,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(fontSize: 10, color: Colors.grey.shade600),
                ),
              ),
            ],
          ),
          const SizedBox(height: 2),
          Text(
            value,
            style: TextStyle(fontWeight: FontWeight.bold, fontSize: 14, color: color),
          ),
        ],
      ),
    );
  }
}
