import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../models/admin_more_models.dart';
import '../services/admin_service.dart';

class AdminMessagesInboxScreen extends StatefulWidget {
  const AdminMessagesInboxScreen({super.key});

  @override
  State<AdminMessagesInboxScreen> createState() => _AdminMessagesInboxScreenState();
}

class _AdminMessagesInboxScreenState extends State<AdminMessagesInboxScreen> {
  final AdminService _adminService = AdminService();
  final TextEditingController _searchController = TextEditingController();

  bool _isLoading = true;
  String? _errorMessage;
  ContactMessageMetrics? _metrics;
  List<AdminContactMessageItem> _messages = [];
  int _currentPage = 1;
  int _totalPages = 1;
  String _selectedStatus = 'all';

  @override
  void initState() {
    super.initState();
    _loadMessages();
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  Future<void> _loadMessages({int page = 1}) async {
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final res = await _adminService.getContactMessages(
        page: page,
        status: _selectedStatus == 'all' ? null : _selectedStatus,
        search: _searchController.text.trim().isEmpty ? null : _searchController.text.trim(),
      );

      if (mounted) {
        if (res.success) {
          setState(() {
            _metrics = res.metrics;
            _messages = res.messages;
            _currentPage = res.page;
            _totalPages = res.totalPages;
            _isLoading = false;
          });
        } else {
          setState(() {
            _errorMessage = res.message;
            _isLoading = false;
          });
        }
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _errorMessage = e.toString();
          _isLoading = false;
        });
      }
    }
  }

  Future<void> _updateMessageStatus(int id, String newStatus, AppLocalizations l10n) async {
    final nav = Navigator.of(context);
    final scaffold = ScaffoldMessenger.of(context);
    try {
      final res = await _adminService.updateContactMessageStatus(id, newStatus);
      if (res['success'] == true) {
        nav.pop(); // close modal
        scaffold.showSnackBar(
          SnackBar(content: Text(l10n.translate('status_updated_successfully'))),
        );
        _loadMessages(page: _currentPage);
      } else {
        scaffold.showSnackBar(
          SnackBar(content: Text(res['message']?.toString() ?? 'Failed to update status')),
        );
      }
    } catch (e) {
      scaffold.showSnackBar(
        SnackBar(content: Text(e.toString())),
      );
    }
  }

  void _showMessageDetails(AdminContactMessageItem item, AppLocalizations l10n) {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) {
        return Container(
          decoration: BoxDecoration(
            color: Theme.of(context).cardColor,
            borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
          ),
          padding: const EdgeInsets.all(20),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Center(
                child: Container(
                  width: 44,
                  height: 4,
                  decoration: BoxDecoration(
                    color: Colors.grey.withAlpha(80),
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ),
              const SizedBox(height: 16),
              Row(
                children: [
                  const Icon(Icons.mail_outline, color: AppTheme.primary, size: 26),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Text(
                      item.subject.isEmpty ? l10n.translate('message_details') : item.subject,
                      style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
                    ),
                  ),
                  _buildStatusChip(item.status, l10n),
                ],
              ),
              const Divider(height: 24),
              _buildDetailRow(l10n.translate('sender_name'), item.name),
              _buildDetailRow(l10n.translate('sender_email'), item.email),
              if (item.phone.isNotEmpty)
                _buildDetailRow(l10n.translate('sender_phone'), item.phone),
              _buildDetailRow(l10n.translate('received_at'), item.createdAt),
              const SizedBox(height: 12),
              Text(
                l10n.translate('message_body'),
                style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
              ),
              const SizedBox(height: 6),
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: Colors.grey.withAlpha(18),
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(color: Colors.grey.withAlpha(40)),
                ),
                child: SelectableText(
                  item.message,
                  style: const TextStyle(fontSize: 13, height: 1.4),
                ),
              ),
              const SizedBox(height: 16),
              Row(
                children: [
                  if (item.status == 'new')
                    Expanded(
                      child: ElevatedButton.icon(
                        style: ElevatedButton.styleFrom(
                          backgroundColor: AppTheme.primary,
                          foregroundColor: Colors.white,
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                        ),
                        icon: const Icon(Icons.check, size: 18),
                        label: Text(l10n.translate('mark_read')),
                        onPressed: () => _updateMessageStatus(item.id, 'read', l10n),
                      ),
                    ),
                  if (item.status != 'archived') ...[
                    if (item.status == 'new') const SizedBox(width: 8),
                    Expanded(
                      child: OutlinedButton.icon(
                        style: OutlinedButton.styleFrom(
                          foregroundColor: Colors.grey.shade700,
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                        ),
                        icon: const Icon(Icons.archive_outlined, size: 18),
                        label: Text(l10n.translate('archive')),
                        onPressed: () => _updateMessageStatus(item.id, 'archived', l10n),
                      ),
                    ),
                  ],
                ],
              ),
              const SizedBox(height: 8),
            ],
          ),
        );
      },
    );
  }

  Widget _buildDetailRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 3),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 110,
            child: Text(
              label,
              style: TextStyle(fontSize: 12, color: Colors.grey.shade600),
            ),
          ),
          Expanded(
            child: Text(
              value,
              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildStatusChip(String status, AppLocalizations l10n) {
    Color bg;
    Color fg;
    String label;

    switch (status.toLowerCase()) {
      case 'new':
        bg = Colors.blue.withAlpha(25);
        fg = Colors.blue.shade700;
        label = l10n.translate('status_new');
        break;
      case 'read':
        bg = Colors.green.withAlpha(25);
        fg = Colors.green.shade700;
        label = l10n.translate('read_status');
        break;
      case 'archived':
        bg = Colors.grey.withAlpha(30);
        fg = Colors.grey.shade700;
        label = l10n.translate('archived_status');
        break;
      default:
        bg = Colors.grey.withAlpha(25);
        fg = Colors.grey.shade700;
        label = status;
    }

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: fg.withAlpha(50)),
      ),
      child: Text(
        label,
        style: TextStyle(color: fg, fontWeight: FontWeight.bold, fontSize: 11),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);

    return Scaffold(
      appBar: AppBar(
        title: Text(
          l10n.translate('messages_inbox_title'),
          style: const TextStyle(fontWeight: FontWeight.bold),
        ),
        backgroundColor: AppTheme.primary,
        foregroundColor: Colors.white,
        elevation: 0,
      ),
      body: RefreshIndicator(
        onRefresh: () => _loadMessages(page: 1),
        color: AppTheme.primary,
        child: Column(
          children: [
            if (_metrics != null) _buildMetricsHeader(l10n),
            _buildFiltersAndSearchBar(l10n),
            Expanded(child: _buildBody(l10n)),
            if (_totalPages > 1) _buildPaginationControls(),
          ],
        ),
      ),
    );
  }

  Widget _buildMetricsHeader(AppLocalizations l10n) {
    final m = _metrics!;
    return Container(
      color: AppTheme.primary,
      padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
      child: Row(
        children: [
          Expanded(
            child: _buildMetricTile(
              l10n.translate('total_messages'),
              m.total.toString(),
              Icons.mail,
              AppTheme.accentGold,
            ),
          ),
          const SizedBox(width: 8),
          Expanded(
            child: _buildMetricTile(
              l10n.translate('status_new'),
              m.newCount.toString(),
              Icons.mark_email_unread,
              Colors.lightBlueAccent,
            ),
          ),
          const SizedBox(width: 8),
          Expanded(
            child: _buildMetricTile(
              l10n.translate('read_status'),
              m.readCount.toString(),
              Icons.drafts,
              Colors.lightGreenAccent,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildMetricTile(String label, String value, IconData icon, Color color) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
      decoration: BoxDecoration(
        color: Colors.white.withAlpha(20),
        borderRadius: BorderRadius.circular(10),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(icon, color: color, size: 16),
              const SizedBox(width: 6),
              Expanded(
                child: Text(
                  label,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(color: Colors.white70, fontSize: 11),
                ),
              ),
            ],
          ),
          const SizedBox(height: 4),
          Text(
            value,
            style: const TextStyle(
              color: Colors.white,
              fontWeight: FontWeight.bold,
              fontSize: 16,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildFiltersAndSearchBar(AppLocalizations l10n) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: Theme.of(context).cardColor,
        boxShadow: [
          BoxShadow(
            color: Colors.black.withAlpha(10),
            blurRadius: 4,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        children: [
          Row(
            children: [
              Expanded(
                child: TextField(
                  controller: _searchController,
                  decoration: InputDecoration(
                    hintText: l10n.translate('search_messages_hint'),
                    prefixIcon: const Icon(Icons.search, size: 20),
                    contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                    border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(10),
                      borderSide: BorderSide(color: Colors.grey.withAlpha(60)),
                    ),
                    isDense: true,
                  ),
                  onSubmitted: (_) => _loadMessages(page: 1),
                ),
              ),
              const SizedBox(width: 8),
              ElevatedButton(
                style: ElevatedButton.styleFrom(
                  backgroundColor: AppTheme.primary,
                  foregroundColor: Colors.white,
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                  padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                ),
                onPressed: () => _loadMessages(page: 1),
                child: Text(l10n.translate('search')),
              ),
            ],
          ),
          const SizedBox(height: 8),
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: Row(
              children: [
                _buildFilterChip('all', l10n.translate('all_filter')),
                const SizedBox(width: 6),
                _buildFilterChip('new', l10n.translate('status_new')),
                const SizedBox(width: 6),
                _buildFilterChip('read', l10n.translate('read_status')),
                const SizedBox(width: 6),
                _buildFilterChip('archived', l10n.translate('archived_status')),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildFilterChip(String key, String label) {
    final isSelected = _selectedStatus == key;
    return ChoiceChip(
      label: Text(label),
      selected: isSelected,
      onSelected: (val) {
        if (val) {
          setState(() => _selectedStatus = key);
          _loadMessages(page: 1);
        }
      },
      selectedColor: AppTheme.primary.withAlpha(40),
      labelStyle: TextStyle(
        color: isSelected ? AppTheme.primary : Colors.grey.shade700,
        fontWeight: isSelected ? FontWeight.bold : FontWeight.normal,
        fontSize: 12,
      ),
    );
  }

  Widget _buildBody(AppLocalizations l10n) {
    if (_isLoading) {
      return const Center(child: CircularProgressIndicator(color: AppTheme.primary));
    }

    if (_errorMessage != null) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(Icons.error_outline, color: Colors.red, size: 48),
              const SizedBox(height: 12),
              Text(_errorMessage!, textAlign: TextAlign.center),
              const SizedBox(height: 16),
              ElevatedButton.icon(
                onPressed: () => _loadMessages(page: _currentPage),
                icon: const Icon(Icons.refresh),
                label: Text(l10n.translate('retry')),
              ),
            ],
          ),
        ),
      );
    }

    if (_messages.isEmpty) {
      return Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(Icons.inbox_outlined, size: 54, color: Colors.grey.shade400),
            const SizedBox(height: 12),
            Text(
              l10n.translate('no_messages_found'),
              style: TextStyle(color: Colors.grey.shade600, fontSize: 14),
            ),
          ],
        ),
      );
    }

    return ListView.builder(
      padding: const EdgeInsets.all(12),
      itemCount: _messages.length,
      itemBuilder: (context, idx) {
        final item = _messages[idx];
        final isNew = item.status == 'new';

        return Card(
          margin: const EdgeInsets.only(bottom: 10),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(14),
            side: BorderSide(
              color: isNew ? AppTheme.primary.withAlpha(80) : Colors.grey.withAlpha(30),
              width: isNew ? 1.5 : 1,
            ),
          ),
          elevation: isNew ? 2 : 1,
          child: InkWell(
            borderRadius: BorderRadius.circular(14),
            onTap: () => _showMessageDetails(item, l10n),
            child: Padding(
              padding: const EdgeInsets.all(14),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Expanded(
                        child: Text(
                          item.name,
                          style: TextStyle(
                            fontWeight: isNew ? FontWeight.bold : FontWeight.w600,
                            fontSize: 14,
                          ),
                        ),
                      ),
                      _buildStatusChip(item.status, l10n),
                    ],
                  ),
                  const SizedBox(height: 4),
                  Text(
                    item.subject.isEmpty ? '-' : item.subject,
                    style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    item.message,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(fontSize: 12, color: Colors.grey.shade600),
                  ),
                  const SizedBox(height: 8),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text(
                        item.email,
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
          ),
        );
      },
    );
  }

  Widget _buildPaginationControls() {
    return Container(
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
            onPressed: _currentPage > 1 ? () => _loadMessages(page: _currentPage - 1) : null,
          ),
          Text('$_currentPage / $_totalPages', style: const TextStyle(fontWeight: FontWeight.bold)),
          IconButton(
            icon: const Icon(Icons.chevron_right),
            onPressed: _currentPage < _totalPages ? () => _loadMessages(page: _currentPage + 1) : null,
          ),
        ],
      ),
    );
  }
}
