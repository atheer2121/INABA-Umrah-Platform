import 'dart:developer' as developer;
import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../../core/errors/exceptions.dart';
import '../models/admin_more_models.dart';
import '../services/admin_service.dart';
import '../utils/admin_formatters.dart';

/// Full-screen Admin Payments & Escrow Management Workspace
class AdminPaymentsScreen extends StatefulWidget {
  const AdminPaymentsScreen({super.key});

  @override
  State<AdminPaymentsScreen> createState() => _AdminPaymentsScreenState();
}

class _AdminPaymentsScreenState extends State<AdminPaymentsScreen> {
  final AdminService _adminService = AdminService();
  final ScrollController _scrollController = ScrollController();
  final TextEditingController _searchController = TextEditingController();

  bool _isLoading = true;
  bool _isLoadingMore = false;
  String? _errorMessage;

  String _selectedStatus = 'all';
  String _selectedCurrency = 'all';
  String _searchQuery = '';
  final String _selectedSort = 'newest';

  int _currentPage = 1;
  int _totalPages = 1;

  AdminPaymentsMetrics _metrics = const AdminPaymentsMetrics();
  final List<AdminPaymentItem> _payments = [];
  List<dynamic> _currencies = [];

  @override
  void initState() {
    super.initState();
    _scrollController.addListener(_onScroll);
    _fetchPayments(page: 1, reset: true);
  }

  @override
  void dispose() {
    _scrollController.dispose();
    _searchController.dispose();
    super.dispose();
  }

  void _onScroll() {
    if (_scrollController.position.pixels >= _scrollController.position.maxScrollExtent - 200) {
      if (!_isLoading && !_isLoadingMore && _currentPage < _totalPages) {
        _fetchPayments(page: _currentPage + 1, append: true);
      }
    }
  }

  Future<void> _fetchPayments({
    required int page,
    bool reset = false,
    bool append = false,
  }) async {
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
      final res = await _adminService.getPayments(
        page: page,
        perPage: 15,
        query: _searchQuery,
        status: _selectedStatus == 'all' ? null : _selectedStatus,
        currency: _selectedCurrency == 'all' ? null : _selectedCurrency,
        sort: _selectedSort,
      );

      if (!mounted) return;

      setState(() {
        if (reset) _payments.clear();
        _payments.addAll(res.items);
        _metrics = res.metrics;
        _currencies = res.currencies;
        _currentPage = res.page;
        _totalPages = res.totalPages;
        _isLoading = false;
        _isLoadingMore = false;
      });
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _errorMessage = e.message;
        _isLoading = false;
        _isLoadingMore = false;
      });
    } catch (e) {
      if (!mounted) return;
      developer.log('Error fetching payments: $e', name: 'AdminPaymentsScreen');
      setState(() {
        _errorMessage = e.toString();
        _isLoading = false;
        _isLoadingMore = false;
      });
    }
  }

  Color _getStatusColor(String status) {
    switch (status.toLowerCase()) {
      case 'paid_held_in_escrow':
        return const Color(0xFF0284C7);
      case 'released_to_performer':
        return const Color(0xFF059669);
      case 'refunded':
        return const Color(0xFFDC2626);
      case 'pending':
      default:
        return const Color(0xFFD97706);
    }
  }

  String _getStatusLabel(String status, AppLocalizations loc) {
    return AdminFormatters.formatPaymentStatus(loc, status);
  }

  Future<void> _handleConfirmBankTransfer(AdminPaymentItem item) async {
    final loc = AppLocalizations.of(context);
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(loc.get('admin_pay_confirm_transfer_title'), style: const TextStyle(fontWeight: FontWeight.bold)),
        content: Text(loc.get('admin_pay_confirm_transfer_msg')),
        actions: [
          TextButton(onPressed: () => Navigator.of(ctx).pop(false), child: Text(loc.get('btn_cancel'))),
          FilledButton(
            style: FilledButton.styleFrom(backgroundColor: const Color(0xFF0284C7)),
            onPressed: () => Navigator.of(ctx).pop(true),
            child: Text(loc.get('btn_confirm')),
          ),
        ],
      ),
    );

    if (confirmed != true) return;

    try {
      await _adminService.confirmBankTransfer(item.id);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(loc.get('admin_pay_confirm_success')), backgroundColor: const Color(0xFF059669)),
        );
        _fetchPayments(page: 1, reset: true);
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString()), backgroundColor: Colors.red));
      }
    }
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
          loc.get('admin_module_payments'),
          style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
        ),
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh_rounded),
            onPressed: () => _fetchPayments(page: 1, reset: true),
            tooltip: loc.get('btn_refresh'),
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: () => _fetchPayments(page: 1, reset: true),
        color: AppTheme.accentGold,
        child: ListView(
          controller: _scrollController,
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
          children: [
            // Prominent Academic Simulation Disclaimer Banner
            Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: const Color(0xFFD97706).withValues(alpha: 0.12),
                borderRadius: BorderRadius.circular(14),
                border: Border.all(color: const Color(0xFFD97706).withValues(alpha: 0.35)),
              ),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Icon(Icons.science_rounded, color: Color(0xFFD97706), size: 22),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          loc.get('admin_pay_simulation_badge'),
                          style: const TextStyle(
                            fontSize: 12.5,
                            fontWeight: FontWeight.bold,
                            color: Color(0xFFD97706),
                          ),
                        ),
                        const SizedBox(height: 3),
                        Text(
                          loc.get('admin_pay_simulation_desc'),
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
            const SizedBox(height: 14),

            // Summary Metrics Row
            _buildEscrowMetrics(loc, isDark),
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
                onSubmitted: (val) {
                  _searchQuery = val.trim();
                  _fetchPayments(page: 1, reset: true);
                },
                decoration: InputDecoration(
                  hintText: loc.get('admin_pay_search_hint'),
                  hintStyle: TextStyle(fontSize: 12.5, color: colorScheme.onSurfaceVariant),
                  prefixIcon: const Icon(Icons.search_rounded, size: 20),
                  suffixIcon: _searchController.text.isNotEmpty
                      ? IconButton(
                          icon: const Icon(Icons.clear_rounded, size: 18),
                          onPressed: () {
                            _searchController.clear();
                            _searchQuery = '';
                            _fetchPayments(page: 1, reset: true);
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
            _buildStatusFilters(loc, isDark),
            if (_currencies.isNotEmpty) ...[
              const SizedBox(height: 8),
              _buildCurrencyFilters(loc, isDark),
            ],
            const SizedBox(height: 14),

            // Payment Cards
            if (_isLoading)
              const Padding(
                padding: EdgeInsets.symmetric(vertical: 40),
                child: Center(child: CircularProgressIndicator(color: AppTheme.accentGold)),
              )
            else if (_errorMessage != null)
              _buildErrorView(loc)
            else if (_payments.isEmpty)
              _buildEmptyView(loc, colorScheme)
            else
              ..._payments.map((p) => _buildPaymentCard(p, loc, isDark, colorScheme)),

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

  Widget _buildEscrowMetrics(AppLocalizations loc, bool isDark) {
    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      child: Row(
        children: [
          _buildMetricTile(
            title: loc.get('admin_pay_metric_held'),
            count: _metrics.heldCount,
            amount: _metrics.heldAmount,
            color: const Color(0xFF0284C7),
            icon: Icons.shield_rounded,
            isDark: isDark,
            onTap: () {
              setState(() => _selectedStatus = 'paid_held_in_escrow');
              _fetchPayments(page: 1, reset: true);
            },
          ),
          const SizedBox(width: 8),
          _buildMetricTile(
            title: loc.get('admin_pay_metric_released'),
            count: _metrics.releasedCount,
            amount: _metrics.releasedAmount,
            color: const Color(0xFF059669),
            icon: Icons.check_circle_rounded,
            isDark: isDark,
            onTap: () {
              setState(() => _selectedStatus = 'released_to_performer');
              _fetchPayments(page: 1, reset: true);
            },
          ),
          const SizedBox(width: 8),
          _buildMetricTile(
            title: loc.get('admin_pay_metric_pending'),
            count: _metrics.pendingCount,
            amount: _metrics.pendingAmount,
            color: const Color(0xFFD97706),
            icon: Icons.schedule_rounded,
            isDark: isDark,
            onTap: () {
              setState(() => _selectedStatus = 'pending');
              _fetchPayments(page: 1, reset: true);
            },
          ),
          const SizedBox(width: 8),
          _buildMetricTile(
            title: loc.get('admin_filter_all'),
            count: _metrics.totalCount,
            amount: _metrics.totalAmount,
            color: AppTheme.primary,
            icon: Icons.account_balance_wallet_rounded,
            isDark: isDark,
            onTap: () {
              setState(() => _selectedStatus = 'all');
              _fetchPayments(page: 1, reset: true);
            },
          ),
        ],
      ),
    );
  }

  Widget _buildMetricTile({
    required String title,
    required int count,
    required String amount,
    required Color color,
    required IconData icon,
    required bool isDark,
    required VoidCallback onTap,
  }) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(14),
      child: Container(
        width: 120,
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: color.withValues(alpha: isDark ? 0.16 : 0.08),
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: color.withValues(alpha: 0.25)),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Icon(icon, color: color, size: 18),
                Text(count.toString(), style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold, color: color)),
              ],
            ),
            const SizedBox(height: 6),
            Text(
              amount,
              style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.bold, color: color),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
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

  Widget _buildStatusFilters(AppLocalizations loc, bool isDark) {
    final filters = [
      {'key': 'all', 'label': loc.get('admin_filter_all')},
      {'key': 'paid_held_in_escrow', 'label': loc.get('admin_pay_status_held')},
      {'key': 'released_to_performer', 'label': loc.get('admin_pay_status_released')},
      {'key': 'pending', 'label': loc.get('admin_pay_status_pending')},
      {'key': 'refunded', 'label': loc.get('admin_pay_status_refunded')},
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
              onSelected: (_) {
                setState(() => _selectedStatus = f['key']!);
                _fetchPayments(page: 1, reset: true);
              },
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

  Widget _buildCurrencyFilters(AppLocalizations loc, bool isDark) {
    final currencyCodes = <String>['all', ..._currencies.map((c) => c.toString()).toSet()];
    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      child: Row(
        children: currencyCodes.map((curr) {
          final isSelected = _selectedCurrency == curr;
          return Padding(
            padding: const EdgeInsets.only(left: 6),
            child: ChoiceChip(
              label: Text(curr == 'all' ? loc.get('admin_filter_all') : curr),
              selected: isSelected,
              onSelected: (_) {
                setState(() => _selectedCurrency = curr);
                _fetchPayments(page: 1, reset: true);
              },
              selectedColor: AppTheme.accentGold,
              labelStyle: TextStyle(
                fontSize: 11.5,
                fontWeight: isSelected ? FontWeight.bold : FontWeight.normal,
                color: isSelected ? Colors.black87 : (isDark ? Colors.white70 : Colors.black87),
              ),
              backgroundColor: isDark ? const Color(0xFF0F2E22) : const Color(0xFFF1F5F9),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
            ),
          );
        }).toList(),
      ),
    );
  }

  Widget _buildPaymentCard(
    AdminPaymentItem item,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    final statusColor = _getStatusColor(item.paymentStatus);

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
                item.amountFormatted,
                style: const TextStyle(
                  fontSize: 16,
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
                  _getStatusLabel(item.paymentStatus, loc),
                  style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: statusColor),
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),
          Text(
            '${loc.get('admin_pay_request_ref')}: #${item.requestNumber}',
            style: const TextStyle(fontSize: 13, fontWeight: FontWeight.bold),
          ),
          Text(
            '${loc.get('admin_sec_requester')}: ${item.requesterName} (${item.requesterEmail})',
            style: TextStyle(fontSize: 12, color: colorScheme.onSurfaceVariant),
          ),
          const SizedBox(height: 10),
          const Divider(height: 1),
          const SizedBox(height: 8),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Expanded(
                child: Wrap(
                  spacing: 6,
                  crossAxisAlignment: WrapCrossAlignment.center,
                  children: [
                    Text(
                      '${loc.get('admin_pay_method')}: ${AdminFormatters.formatPaymentMethod(loc, item.paymentMethod)}',
                      style: TextStyle(fontSize: 11.5, color: colorScheme.onSurfaceVariant),
                    ),
                    if (item.paymentMethod.toLowerCase() == 'card_simulation' ||
                        item.paymentMethod.toLowerCase().contains('simulation'))
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 1.5),
                        decoration: BoxDecoration(
                          color: const Color(0xFFEA580C).withValues(alpha: 0.12),
                          borderRadius: BorderRadius.circular(4),
                          border: Border.all(color: const Color(0xFFEA580C).withValues(alpha: 0.4)),
                        ),
                        child: Text(
                          loc.get('admin_financial_simulated_badge'),
                          style: const TextStyle(
                            fontSize: 9.5,
                            fontWeight: FontWeight.bold,
                            color: Color(0xFFEA580C),
                          ),
                        ),
                      ),
                  ],
                ),
              ),
              Text(
                AdminFormatters.formatDate(loc, item.createdAt),
                style: TextStyle(fontSize: 11.5, color: colorScheme.onSurfaceVariant),
              ),
            ],
          ),
          if (item.permittedActions.contains('confirm_bank_transfer')) ...[
            const SizedBox(height: 10),
            FilledButton.icon(
              style: FilledButton.styleFrom(backgroundColor: const Color(0xFF0284C7)),
              onPressed: () => _handleConfirmBankTransfer(item),
              icon: const Icon(Icons.check_circle_rounded, size: 16),
              label: Text(loc.get('admin_pay_btn_confirm_transfer')),
            ),
          ],
        ],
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
            onPressed: () => _fetchPayments(page: 1, reset: true),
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
          Icon(Icons.payment_rounded, size: 48, color: Colors.grey.shade500),
          const SizedBox(height: 12),
          Text(
            loc.get('admin_pay_empty'),
            style: TextStyle(fontSize: 13.5, color: colorScheme.onSurfaceVariant),
            textAlign: TextAlign.center,
          ),
        ],
      ),
    );
  }
}
