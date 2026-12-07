import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../models/admin_more_models.dart';
import '../services/admin_service.dart';

class AdminReportsScreen extends StatefulWidget {
  const AdminReportsScreen({super.key});

  @override
  State<AdminReportsScreen> createState() => _AdminReportsScreenState();
}

class _AdminReportsScreenState extends State<AdminReportsScreen> {
  final AdminService _adminService = AdminService();

  bool _isLoading = true;
  String? _errorMessage;
  AdminReportsResponse? _reports;

  @override
  void initState() {
    super.initState();
    _loadReports();
  }

  Future<void> _loadReports() async {
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final res = await _adminService.getReportsOverview();
      if (mounted) {
        if (res.success) {
          setState(() {
            _reports = res;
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

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);

    return Scaffold(
      appBar: AppBar(
        title: Text(
          l10n.translate('reports_analytics_title'),
          style: const TextStyle(fontWeight: FontWeight.bold),
        ),
        backgroundColor: AppTheme.primary,
        foregroundColor: Colors.white,
        elevation: 0,
      ),
      body: _buildBody(l10n),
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
                onPressed: _loadReports,
                icon: const Icon(Icons.refresh),
                label: Text(l10n.translate('retry')),
              ),
            ],
          ),
        ),
      );
    }

    final data = _reports!;
    return RefreshIndicator(
      onRefresh: _loadReports,
      color: AppTheme.primary,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          _buildFinancialSimulatedCard(data.financial, l10n),
          const SizedBox(height: 16),
          _buildRequestsBreakdownCard(data.requests, l10n),
          const SizedBox(height: 16),
          _buildPerformersBreakdownCard(data.performers, l10n),
          const SizedBox(height: 16),
          _buildAssignmentsBreakdownCard(data.assignments, l10n),
          const SizedBox(height: 16),
          _buildCertificatesOverviewCard(data.certificates, l10n),
          const SizedBox(height: 24),
        ],
      ),
    );
  }

  Widget _buildFinancialSimulatedCard(ReportFinancialOverview f, AppLocalizations l10n) {
    return Card(
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: BorderSide(color: AppTheme.accentGold.withAlpha(100), width: 1.5),
      ),
      elevation: 2,
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                const Icon(Icons.account_balance_wallet, color: AppTheme.accentGold, size: 24),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    l10n.translate('finance_overview'),
                    style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
                  ),
                ),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                    color: Colors.amber.withAlpha(40),
                    borderRadius: BorderRadius.circular(6),
                    border: Border.all(color: Colors.amber.shade700),
                  ),
                  child: Text(
                    l10n.translate('simulated_badge'),
                    style: TextStyle(
                      fontSize: 10,
                      fontWeight: FontWeight.bold,
                      color: Colors.amber.shade900,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: Colors.amber.withAlpha(15),
                borderRadius: BorderRadius.circular(8),
              ),
              child: Text(
                l10n.translate('simulation_disclaimer'),
                style: TextStyle(fontSize: 11, color: Colors.amber.shade900),
              ),
            ),
            const SizedBox(height: 16),
            Row(
              children: [
                Expanded(
                  child: _buildStatBox(
                    l10n.translate('total_volume'),
                    '${f.totalAmount.toStringAsFixed(0)} ${f.currency}',
                    AppTheme.primary,
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: _buildStatBox(
                    l10n.translate('held_in_escrow'),
                    '${f.heldInEscrow.toStringAsFixed(0)} ${f.currency}',
                    Colors.orange.shade800,
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: _buildStatBox(
                    l10n.translate('released_funds'),
                    '${f.releasedToPerformer.toStringAsFixed(0)} ${f.currency}',
                    Colors.green.shade800,
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildRequestsBreakdownCard(ReportRequestsOverview r, AppLocalizations l10n) {
    final total = r.total > 0 ? r.total : 1;

    return Card(
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
      elevation: 2,
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                const Icon(Icons.assignment, color: AppTheme.primary, size: 22),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    l10n.translate('requests_overview'),
                    style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
                  ),
                ),
                Text(
                  '${r.total} ${l10n.translate('total')}',
                  style: const TextStyle(fontWeight: FontWeight.bold, color: AppTheme.primary),
                ),
              ],
            ),
            const SizedBox(height: 14),
            _buildProgressBar(l10n.translate('status_completed'), r.completed, total, Colors.green),
            const SizedBox(height: 8),
            _buildProgressBar(l10n.translate('in_progress'), r.inProgress, total, Colors.blue),
            const SizedBox(height: 8),
            _buildProgressBar(l10n.translate('pending_approval'), r.pendingApproval, total, Colors.orange),
            const SizedBox(height: 8),
            _buildProgressBar(l10n.translate('status_cancelled'), r.cancelled, total, Colors.redAccent),
          ],
        ),
      ),
    );
  }

  Widget _buildPerformersBreakdownCard(ReportPerformersOverview p, AppLocalizations l10n) {
    final total = p.total > 0 ? p.total : 1;

    return Card(
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
      elevation: 2,
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                const Icon(Icons.people_alt, color: AppTheme.primary, size: 22),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    l10n.translate('performers_overview'),
                    style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
                  ),
                ),
                Text(
                  '${p.total} ${l10n.translate('total')}',
                  style: const TextStyle(fontWeight: FontWeight.bold, color: AppTheme.primary),
                ),
              ],
            ),
            const SizedBox(height: 14),
            _buildProgressBar(l10n.translate('status_approved'), p.approved, total, Colors.green),
            const SizedBox(height: 8),
            _buildProgressBar(l10n.translate('status_under_review'), p.underReview, total, Colors.blue),
            const SizedBox(height: 8),
            _buildProgressBar(l10n.translate('status_pending'), p.pending, total, Colors.amber.shade800),
            const SizedBox(height: 8),
            _buildProgressBar(l10n.translate('status_rejected'), p.rejected, total, Colors.red),
          ],
        ),
      ),
    );
  }

  Widget _buildAssignmentsBreakdownCard(ReportAssignmentsOverview a, AppLocalizations l10n) {
    return Card(
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
      elevation: 2,
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                const Icon(Icons.route, color: AppTheme.primary, size: 22),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    l10n.translate('assignments_overview'),
                    style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
                  ),
                ),
                Text(
                  '${a.total} ${l10n.translate('total')}',
                  style: const TextStyle(fontWeight: FontWeight.bold, color: AppTheme.primary),
                ),
              ],
            ),
            const SizedBox(height: 14),
            Row(
              children: [
                Expanded(child: _buildStatBox(l10n.translate('in_progress'), a.inProgress.toString(), Colors.blue)),
                const SizedBox(width: 8),
                Expanded(child: _buildStatBox(l10n.translate('status_completed'), a.completed.toString(), Colors.green)),
                const SizedBox(width: 8),
                Expanded(child: _buildStatBox(l10n.translate('status_accepted'), a.accepted.toString(), AppTheme.primary)),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildCertificatesOverviewCard(ReportCertificatesOverview c, AppLocalizations l10n) {
    return Card(
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
      elevation: 2,
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Row(
          children: [
            const Icon(Icons.workspace_premium, color: AppTheme.accentGold, size: 32),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    l10n.translate('certificates_title'),
                    style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 15),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    '${c.active} ${l10n.translate('status_valid')} • ${c.revoked} ${l10n.translate('status_revoked')}',
                    style: TextStyle(fontSize: 12, color: Colors.grey.shade600),
                  ),
                ],
              ),
            ),
            Text(
              '${c.total}',
              style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 20, color: AppTheme.primary),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildStatBox(String label, String value, Color color) {
    return Container(
      padding: const EdgeInsets.all(10),
      decoration: BoxDecoration(
        color: color.withAlpha(15),
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: color.withAlpha(40)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            label,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: TextStyle(fontSize: 10, color: Colors.grey.shade600),
          ),
          const SizedBox(height: 4),
          Text(
            value,
            style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold, color: color),
          ),
        ],
      ),
    );
  }

  Widget _buildProgressBar(String label, int value, int total, Color color) {
    final double pct = (value / total).clamp(0.0, 1.0);
    final String pctStr = '${(pct * 100).toStringAsFixed(0)}%';

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Text(label, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w500)),
            Text('$value ($pctStr)', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: color)),
          ],
        ),
        const SizedBox(height: 4),
        ClipRRect(
          borderRadius: BorderRadius.circular(4),
          child: LinearProgressIndicator(
            value: pct,
            backgroundColor: Colors.grey.withAlpha(30),
            valueColor: AlwaysStoppedAnimation<Color>(color),
            minHeight: 6,
          ),
        ),
      ],
    );
  }
}
