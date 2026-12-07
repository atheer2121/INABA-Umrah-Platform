import 'dart:developer' as developer;
import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../../core/errors/exceptions.dart';
import '../models/admin_more_models.dart' hide AdminAssignmentItem;
import '../models/admin_request_model.dart';
import '../services/admin_service.dart';
import '../utils/admin_formatters.dart';
import '../widgets/admin_secure_document_dialog.dart';

/// Full-screen Admin Umrah Request Details & Governance Workspace
class AdminRequestDetailsScreen extends StatefulWidget {
  final int requestId;
  final String? initialRequestNumber;

  const AdminRequestDetailsScreen({
    super.key,
    required this.requestId,
    this.initialRequestNumber,
  });

  @override
  State<AdminRequestDetailsScreen> createState() => _AdminRequestDetailsScreenState();
}

class _AdminRequestDetailsScreenState extends State<AdminRequestDetailsScreen> {
  final AdminService _adminService = AdminService();

  bool _isLoading = true;
  bool _isActionExecuting = false;
  String? _errorMessage;
  AdminRequestDetailsModel? _details;

  @override
  void initState() {
    super.initState();
    _loadDetails();
  }

  Future<void> _loadDetails() async {
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final details = await _adminService.getRequestDetails(widget.requestId);
      if (mounted) {
        setState(() {
          _details = details;
          _isLoading = false;
        });
      }
    } on ApiException catch (e) {
      if (mounted) {
        setState(() {
          _errorMessage = e.message;
          _isLoading = false;
        });
      }
    } catch (e) {
      developer.log('Unexpected error loading request details: $e', name: 'AdminRequestDetails');
      if (mounted) {
        setState(() {
          _errorMessage = e.toString();
          _isLoading = false;
        });
      }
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

  Future<void> _handleActionPrompt(String action) async {
    final loc = AppLocalizations.of(context);
    final requiresReason = action == 'needs_update' || action == 'reject';

    String title;
    String actionLabel;
    IconData iconData;
    Color actionColor;

    switch (action) {
      case 'start_review':
        title = loc.get('admin_action_start_review');
        actionLabel = loc.get('admin_action_start_review');
        iconData = Icons.rate_review_rounded;
        actionColor = AppTheme.primary;
        break;
      case 'approve':
        title = loc.get('admin_action_approve');
        actionLabel = loc.get('admin_action_approve');
        iconData = Icons.check_circle_rounded;
        actionColor = const Color(0xFF059669);
        break;
      case 'needs_update':
        title = loc.get('admin_action_needs_update');
        actionLabel = loc.get('admin_action_needs_update');
        iconData = Icons.warning_amber_rounded;
        actionColor = const Color(0xFFEA580C);
        break;
      case 'reject':
        title = loc.get('admin_action_reject');
        actionLabel = loc.get('admin_action_reject');
        iconData = Icons.cancel_rounded;
        actionColor = const Color(0xFFDC2626);
        break;
      case 'reopen_review':
        title = loc.get('admin_action_reopen');
        actionLabel = loc.get('admin_action_reopen');
        iconData = Icons.restore_page_rounded;
        actionColor = const Color(0xFF2563EB);
        break;
      default:
        title = loc.get('admin_confirm_action_title');
        actionLabel = loc.get('admin_confirm_action_title');
        iconData = Icons.settings_rounded;
        actionColor = AppTheme.primary;
    }

    final notesController = TextEditingController();
    final formKey = GlobalKey<FormState>();

    final confirmed = await showDialog<bool>(
      context: context,
      barrierDismissible: false,
      builder: (dialogCtx) {
        final theme = Theme.of(dialogCtx);
        final isDark = theme.brightness == Brightness.dark;

        return AlertDialog(
          backgroundColor: isDark ? const Color(0xFF13201B) : Colors.white,
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
          title: Row(
            children: [
              Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: actionColor.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Icon(iconData, color: actionColor, size: 22),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Text(
                  title,
                  style: TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.bold,
                    color: isDark ? Colors.white : AppTheme.textMain,
                  ),
                ),
              ),
            ],
          ),
          content: Form(
            key: formKey,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text(
                  loc.get('admin_confirm_action_msg'),
                  style: TextStyle(
                    fontSize: 13,
                    color: isDark ? Colors.white70 : AppTheme.textSecondary,
                  ),
                ),
                const SizedBox(height: 16),
                TextFormField(
                  controller: notesController,
                  maxLines: 3,
                  validator: (val) {
                    if (requiresReason) {
                      if (val == null || val.trim().length < 3) {
                        return loc.get('admin_reason_dialog_hint');
                      }
                    }
                    return null;
                  },
                  decoration: InputDecoration(
                    labelText: loc.get('admin_reason_dialog_title'),
                    hintText: loc.get('admin_reason_dialog_hint'),
                    hintStyle: TextStyle(
                      fontSize: 12,
                      color: isDark ? Colors.white38 : Colors.black38,
                    ),
                    filled: true,
                    fillColor: isDark ? const Color(0xFF1E332B) : const Color(0xFFF8FAF8),
                    border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(12),
                      borderSide: BorderSide(
                        color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),
          actionsPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(dialogCtx, false),
              child: Text(
                loc.get('btn_cancel'),
                style: TextStyle(
                  color: isDark ? Colors.white60 : Colors.black54,
                ),
              ),
            ),
            ElevatedButton(
              onPressed: () {
                if (formKey.currentState?.validate() ?? false) {
                  Navigator.pop(dialogCtx, true);
                }
              },
              style: ElevatedButton.styleFrom(
                backgroundColor: actionColor,
                foregroundColor: Colors.white,
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
              ),
              child: Text(actionLabel),
            ),
          ],
        );
      },
    );

    if (confirmed == true) {
      await _executeAction(action, notesController.text.trim());
    }
  }

  Future<void> _executeAction(String action, String notes) async {
    final loc = AppLocalizations.of(context);
    setState(() => _isActionExecuting = true);

    try {
      await _adminService.executeRequestAction(
        widget.requestId,
        action,
        notes: notes.isNotEmpty ? notes : null,
      );

      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Row(
              children: [
                const Icon(Icons.check_circle_rounded, color: Colors.white, size: 20),
                const SizedBox(width: 10),
                Expanded(child: Text(loc.get('admin_action_success'))),
              ],
            ),
            backgroundColor: const Color(0xFF059669),
            behavior: SnackBarBehavior.floating,
          ),
        );
      }

      // Reload fresh details
      await _loadDetails();
    } on ApiException catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Row(
              children: [
                const Icon(Icons.error_outline_rounded, color: Colors.white, size: 20),
                const SizedBox(width: 10),
                Expanded(child: Text(e.message)),
              ],
            ),
            backgroundColor: const Color(0xFFDC2626),
            behavior: SnackBarBehavior.floating,
          ),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('${loc.get('admin_action_failed')}: $e'),
            backgroundColor: const Color(0xFFDC2626),
            behavior: SnackBarBehavior.floating,
          ),
        );
      }
    } finally {
      if (mounted) {
        setState(() => _isActionExecuting = false);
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
      backgroundColor: isDark ? AppTheme.darkBgMain : AppTheme.bgMain,
      appBar: AppBar(
        title: Text(
          loc.get('admin_request_details_title'),
          style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 17),
        ),
        centerTitle: false,
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh_rounded),
            tooltip: loc.get('btn_retry'),
            onPressed: _isLoading ? null : _loadDetails,
          ),
        ],
      ),
      body: Stack(
        children: [
          if (_isLoading)
            const Center(child: CircularProgressIndicator())
          else if (_errorMessage != null)
            _buildErrorState(loc, isDark)
          else if (_details != null)
            _buildContent(loc, isDark, colorScheme),
          if (_isActionExecuting)
            Container(
              color: Colors.black45,
              child: Center(
                child: Card(
                  child: Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 20),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        const CircularProgressIndicator(),
                        const SizedBox(height: 16),
                        Text(loc.get('admin_action_executing')),
                      ],
                    ),
                  ),
                ),
              ),
            ),
        ],
      ),
      bottomNavigationBar: (_details != null && _details!.permittedActions.isNotEmpty)
          ? _buildBottomActionBar(loc, isDark)
          : null,
    );
  }

  Widget _buildErrorState(AppLocalizations loc, bool isDark) {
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
              onPressed: _loadDetails,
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

  Widget _buildContent(AppLocalizations loc, bool isDark, ColorScheme colorScheme) {
    final d = _details!;
    final req = d.request;
    final statusColor = _getStatusColor(req.currentStatus);

    return RefreshIndicator(
      onRefresh: _loadDetails,
      child: SingleChildScrollView(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // Status Hero Banner
            _buildHeroStatusBanner(loc, req, statusColor, isDark),
            const SizedBox(height: 16),

            // Section 1: Request Overview
            _buildRequestOverviewCard(loc, req, isDark),
            const SizedBox(height: 16),

            // Section 2: Beneficiary Details
            _buildBeneficiaryCard(loc, d.beneficiary, isDark),
            const SizedBox(height: 16),

            // Section 3: Requester Details
            _buildRequesterCard(loc, d.requester, isDark),
            const SizedBox(height: 16),

            // Section 4: Escrow & Payment Details
            _buildPaymentCard(loc, d.payment, isDark),
            const SizedBox(height: 16),

            // Section 5: Performer Assignment
            _buildAssignmentCard(loc, d.assignments, isDark),
            const SizedBox(height: 16),

            // Section 6: Ritual Step Progress
            _buildStepProgressCard(loc, d.stepProgress, isDark),
            const SizedBox(height: 16),

            // Section 7: Supporting Documents
            _buildDocumentsCard(loc, d.documents, isDark),
            const SizedBox(height: 16),

            // Section 8: Certified Completion Certificate (if present)
            if (d.certificate != null) ...[
              _buildCertificateCard(loc, d.certificate!, isDark),
              const SizedBox(height: 16),
            ],

            // Section 9: Status History Timeline
            _buildHistoryCard(loc, d.history, isDark),
            const SizedBox(height: 32),
          ],
        ),
      ),
    );
  }

  Widget _buildHeroStatusBanner(AppLocalizations loc, AdminRequestSummaryDetail req, Color statusColor, bool isDark) {
    return Container(
      padding: const EdgeInsets.all(18),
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
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: statusColor.withValues(alpha: 0.12),
              borderRadius: BorderRadius.circular(14),
            ),
            child: Icon(Icons.assignment_turned_in_rounded, color: statusColor, size: 28),
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  req.requestNumber,
                  style: const TextStyle(
                    fontSize: 17,
                    fontWeight: FontWeight.bold,
                    letterSpacing: 0.5,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  AdminFormatters.formatDateTime(loc, req.createdAt),
                  style: TextStyle(
                    fontSize: 12,
                    color: isDark ? Colors.white60 : Colors.black54,
                  ),
                ),
              ],
            ),
          ),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
            decoration: BoxDecoration(
              color: statusColor.withValues(alpha: 0.12),
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: statusColor.withValues(alpha: 0.35)),
            ),
            child: Text(
              req.statusLabel,
              style: TextStyle(
                fontSize: 12.5,
                fontWeight: FontWeight.bold,
                color: statusColor,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildSectionCard({
    required String title,
    required IconData icon,
    required Widget child,
    required bool isDark,
  }) {
    return Container(
      padding: const EdgeInsets.all(18),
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
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(6),
                decoration: BoxDecoration(
                  color: AppTheme.primary.withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Icon(icon, size: 18, color: AppTheme.primary),
              ),
              const SizedBox(width: 10),
              Text(
                title,
                style: const TextStyle(
                  fontSize: 15,
                  fontWeight: FontWeight.bold,
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),
          const Divider(height: 1),
          const SizedBox(height: 14),
          child,
        ],
      ),
    );
  }

  Widget _buildDataRow(String label, String value, bool isDark) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 120,
            child: Text(
              label,
              style: TextStyle(
                fontSize: 12.5,
                color: isDark ? Colors.white60 : Colors.black54,
              ),
            ),
          ),
          const SizedBox(width: 8),
          Expanded(
            child: Text(
              value.isNotEmpty ? value : '—',
              style: const TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildRequestOverviewCard(AppLocalizations loc, AdminRequestSummaryDetail req, bool isDark) {
    return _buildSectionCard(
      title: loc.get('admin_sec_request_summary'),
      icon: Icons.info_outline_rounded,
      isDark: isDark,
      child: Column(
        children: [
          _buildDataRow(loc.get('label_relationship'), AdminFormatters.formatRelationship(loc, req.relationshipToBeneficiary), isDark),
          _buildDataRow(loc.get('label_proxy_reason'), req.proxyReason, isDark),
          _buildDataRow(loc.get('label_preferred_period'), AdminFormatters.formatPreferredPeriod(loc, req.preferredPeriod), isDark),
          if (req.preferredDate.isNotEmpty)
            _buildDataRow(loc.get('admin_assign_col_preferred_date'), AdminFormatters.formatDate(loc, req.preferredDate), isDark),
          if (req.specialSupplications.isNotEmpty)
            _buildDataRow(loc.get('admin_lbl_special_supplications'), req.specialSupplications, isDark),
          _buildDataRow(loc.get('admin_lbl_single_pledge'), req.pledgeSingleBeneficiary ? loc.get('admin_pledge_confirmed') : loc.get('admin_pledge_not_specified'), isDark),
          _buildDataRow(loc.get('admin_lbl_created_at'), AdminFormatters.formatDateTime(loc, req.createdAt), isDark),
          _buildDataRow(loc.get('admin_lbl_updated_at'), AdminFormatters.formatDateTime(loc, req.updatedAt), isDark),
        ],
      ),
    );
  }

  Widget _buildBeneficiaryCard(AppLocalizations loc, AdminBeneficiaryDetail ben, bool isDark) {
    return _buildSectionCard(
      title: loc.get('admin_sec_beneficiary'),
      icon: Icons.person_rounded,
      isDark: isDark,
      child: Column(
        children: [
          _buildDataRow(loc.get('beneficiary_name'), ben.name, isDark),
          _buildDataRow(loc.get('label_beneficiary_condition'), AdminFormatters.formatCondition(loc, ben.conditionType), isDark),
          _buildDataRow(loc.get('admin_lbl_country'), ben.country, isDark),
          _buildDataRow(loc.get('admin_lbl_city'), ben.city, isDark),
        ],
      ),
    );
  }

  Widget _buildRequesterCard(AppLocalizations loc, AdminRequesterDetail r, bool isDark) {
    return _buildSectionCard(
      title: loc.get('admin_sec_requester'),
      icon: Icons.badge_rounded,
      isDark: isDark,
      child: Column(
        children: [
          Row(
            children: [
              Container(
                width: 52,
                height: 52,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  color: AppTheme.primary.withValues(alpha: 0.12),
                  border: Border.all(color: AppTheme.accentGold.withValues(alpha: 0.5), width: 1.5),
                ),
                child: ClipOval(
                  child: r.avatarUrl != null && r.avatarUrl!.isNotEmpty
                      ? Image.network(
                          r.avatarUrl!,
                          width: 52,
                          height: 52,
                          fit: BoxFit.cover,
                          errorBuilder: (context, error, stackTrace) => Center(
                            child: Text(
                              r.name.isNotEmpty ? r.name[0].toUpperCase() : 'U',
                              style: const TextStyle(
                                fontSize: 20,
                                fontWeight: FontWeight.bold,
                                color: AppTheme.accentGold,
                              ),
                            ),
                          ),
                        )
                      : Center(
                          child: Text(
                            r.name.isNotEmpty ? r.name[0].toUpperCase() : 'U',
                            style: const TextStyle(
                              fontSize: 20,
                              fontWeight: FontWeight.bold,
                              color: AppTheme.accentGold,
                            ),
                          ),
                        ),
                ),
              ),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      r.name,
                      style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      r.email,
                      style: TextStyle(
                        fontSize: 12.5,
                        color: isDark ? Colors.white60 : Colors.black54,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          const Divider(height: 1),
          const SizedBox(height: 8),
          _buildDataRow(loc.get('admin_lbl_requester_name'), r.name, isDark),
          _buildDataRow(loc.get('admin_user_email'), r.email, isDark),
          _buildDataRow(loc.get('admin_user_phone'), '${r.countryCode} ${r.phone}', isDark),
          _buildDataRow(loc.get('admin_user_id_type'), AdminFormatters.formatIdentityType(loc, r.identityType), isDark),
          _buildDataRow(loc.get('admin_user_id_number'), r.identityNumber, isDark),
          _buildDataRow(loc.get('admin_user_status'), AdminFormatters.formatAccountStatus(loc, r.accountStatus), isDark),
        ],
      ),
    );
  }

  Widget _buildPaymentCard(AppLocalizations loc, AdminPaymentDetail? p, bool isDark) {
    if (p == null) {
      return _buildSectionCard(
        title: loc.get('admin_sec_payment'),
        icon: Icons.account_balance_wallet_rounded,
        isDark: isDark,
        child: Text(
          loc.get('admin_no_payment_info'),
          style: TextStyle(fontSize: 13, color: isDark ? Colors.white60 : Colors.black54),
        ),
      );
    }

    final isSimulated = p.paymentMethod.toLowerCase() == 'card_simulation' ||
        p.paymentMethod.toLowerCase().contains('simulation');

    return _buildSectionCard(
      title: loc.get('admin_sec_payment'),
      icon: Icons.account_balance_wallet_rounded,
      isDark: isDark,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          _buildDataRow(loc.get('admin_lbl_total_amount'), '${p.amount.toStringAsFixed(2)} ${p.currency}', isDark),
          _buildDataRow(loc.get('escrow_status'), AdminFormatters.formatEscrowStatus(loc, p.escrowStatus), isDark),
          _buildDataRow(loc.get('label_payment_status'), AdminFormatters.formatPaymentStatus(loc, p.paymentStatus), isDark),
          Padding(
            padding: const EdgeInsets.symmetric(vertical: 4),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                SizedBox(
                  width: 120,
                  child: Text(
                    loc.get('payment_method'),
                    style: TextStyle(
                      fontSize: 12.5,
                      color: isDark ? Colors.white60 : Colors.black54,
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: Wrap(
                    spacing: 6,
                    crossAxisAlignment: WrapCrossAlignment.center,
                    children: [
                      Text(
                        AdminFormatters.formatPaymentMethod(loc, p.paymentMethod),
                        style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600),
                      ),
                      if (isSimulated)
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                          decoration: BoxDecoration(
                            color: const Color(0xFFEA580C).withValues(alpha: 0.12),
                            borderRadius: BorderRadius.circular(6),
                            border: Border.all(color: const Color(0xFFEA580C).withValues(alpha: 0.4)),
                          ),
                          child: Text(
                            loc.get('admin_financial_simulated_badge'),
                            style: const TextStyle(
                              fontSize: 10,
                              fontWeight: FontWeight.bold,
                              color: Color(0xFFEA580C),
                            ),
                          ),
                        ),
                    ],
                  ),
                ),
              ],
            ),
          ),
          _buildDataRow(loc.get('admin_lbl_tx_ref'), p.transactionReference, isDark),
          _buildDataRow(loc.get('admin_lbl_paid_at'), AdminFormatters.formatDateTime(loc, p.paidAt), isDark),
          const SizedBox(height: 10),
          Container(
            padding: const EdgeInsets.all(10),
            decoration: BoxDecoration(
              color: AppTheme.primary.withValues(alpha: 0.08),
              borderRadius: BorderRadius.circular(8),
              border: Border.all(color: AppTheme.primary.withValues(alpha: 0.2)),
            ),
            child: Row(
              children: [
                const Icon(Icons.shield_outlined, size: 18, color: AppTheme.primary),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    loc.get('admin_assign_financial_security_note'),
                    style: TextStyle(
                      fontSize: 11.5,
                      color: isDark ? Colors.white70 : AppTheme.textSecondary,
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildAssignmentCard(AppLocalizations loc, List<AdminAssignmentItem> assignments, bool isDark) {
    final canAssign = _details?.request.currentStatus == 'approved' || assignments.isEmpty;

    return _buildSectionCard(
      title: loc.get('admin_sec_assignment'),
      icon: Icons.assignment_ind_rounded,
      isDark: isDark,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          if (assignments.isEmpty) ...[
            Row(
              children: [
                const Icon(Icons.info_outline_rounded, size: 18, color: Colors.orange),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    loc.get('admin_no_performer_assigned'),
                    style: TextStyle(
                      fontSize: 13,
                      color: isDark ? Colors.white70 : AppTheme.textSecondary,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
          ] else ...[
            ...assignments.map((a) {
              return Container(
                margin: const EdgeInsets.only(bottom: 8),
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: isDark ? const Color(0xFF1E332B) : const Color(0xFFF8FAF8),
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(
                    color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
                  ),
                ),
                child: Column(
                  children: [
                    Row(
                      children: [
                        Container(
                          width: 40,
                          height: 40,
                          decoration: BoxDecoration(
                            shape: BoxShape.circle,
                            color: AppTheme.primary.withValues(alpha: 0.12),
                            border: Border.all(color: AppTheme.accentGold.withValues(alpha: 0.5)),
                          ),
                          child: ClipOval(
                            child: a.performerAvatarUrl != null && a.performerAvatarUrl!.isNotEmpty
                                ? Image.network(
                                    a.performerAvatarUrl!,
                                    width: 40,
                                    height: 40,
                                    fit: BoxFit.cover,
                                    errorBuilder: (context, error, stackTrace) => Center(
                                      child: Text(
                                        a.performerName.isNotEmpty ? a.performerName[0].toUpperCase() : 'P',
                                        style: const TextStyle(fontWeight: FontWeight.bold, color: AppTheme.accentGold),
                                      ),
                                    ),
                                  )
                                : Center(
                                    child: Text(
                                      a.performerName.isNotEmpty ? a.performerName[0].toUpperCase() : 'P',
                                      style: const TextStyle(fontWeight: FontWeight.bold, color: AppTheme.accentGold),
                                    ),
                                  ),
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                a.performerName,
                                style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14),
                              ),
                              Text(
                                a.performerEmail,
                                style: TextStyle(
                                  fontSize: 12,
                                  color: isDark ? Colors.white60 : Colors.black54,
                                ),
                              ),
                            ],
                          ),
                        ),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                          decoration: BoxDecoration(
                            color: AppTheme.primary.withValues(alpha: 0.12),
                            borderRadius: BorderRadius.circular(8),
                          ),
                          child: Text(
                            AdminFormatters.formatAssignmentStatus(loc, a.assignmentStatus),
                            style: const TextStyle(
                              fontSize: 11,
                              fontWeight: FontWeight.bold,
                              color: AppTheme.primary,
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 10),
                    const Divider(height: 1),
                    const SizedBox(height: 8),
                    _buildDataRow(loc.get('admin_user_phone'), a.performerPhone, isDark),
                    _buildDataRow(loc.get('admin_lbl_assign_status'), AdminFormatters.formatAssignmentStatus(loc, a.assignmentStatus), isDark),
                    if (a.approvedExecutionDate.isNotEmpty)
                      _buildDataRow(loc.get('admin_assign_col_approved_date'), AdminFormatters.formatDate(loc, a.approvedExecutionDate), isDark),
                    _buildDataRow(loc.get('admin_lbl_assigned_at'), AdminFormatters.formatDateTime(loc, a.assignedAt), isDark),
                    if (a.completedAt.isNotEmpty)
                      _buildDataRow(loc.get('admin_lbl_completed_at'), AdminFormatters.formatDateTime(loc, a.completedAt), isDark),
                  ],
                ),
              );
            }),
            const SizedBox(height: 8),
          ],
          if (canAssign)
            ElevatedButton.icon(
              onPressed: () => _showAssignPerformerDialog(loc, isDark),
              icon: const Icon(Icons.person_add_alt_1_rounded, size: 18),
              label: Text(loc.get('admin_assign_btn_assign_performer')),
              style: ElevatedButton.styleFrom(
                backgroundColor: AppTheme.primary,
                foregroundColor: Colors.white,
                padding: const EdgeInsets.symmetric(vertical: 12),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
              ),
            ),
        ],
      ),
    );
  }

  Future<void> _showAssignPerformerDialog(AppLocalizations loc, bool isDark) async {
    List<AdminEligiblePerformerItem> eligiblePerformers = [];
    bool isLoadingEligible = true;
    String? loadError;

    DateTime selectedDate = DateTime.now().add(const Duration(days: 1));
    final prefDateStr = _details?.request.preferredDate;
    if (prefDateStr != null && prefDateStr.isNotEmpty) {
      final parsed = DateTime.tryParse(prefDateStr);
      if (parsed != null && !parsed.isBefore(DateTime.now().subtract(const Duration(days: 1)))) {
        selectedDate = parsed;
      }
    }

    AdminEligiblePerformerItem? selectedPerformer;
    final notesController = TextEditingController();

    await showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (modalCtx) {
        return StatefulBuilder(
          builder: (sheetCtx, setSheetState) {
            if (isLoadingEligible) {
              _adminService.getEligiblePerformers().then((list) {
                if (sheetCtx.mounted) {
                  setSheetState(() {
                    eligiblePerformers = list;
                    isLoadingEligible = false;
                    if (list.isNotEmpty) {
                      selectedPerformer = list.first;
                    }
                  });
                }
              }).catchError((err) {
                if (sheetCtx.mounted) {
                  setSheetState(() {
                    loadError = err.toString();
                    isLoadingEligible = false;
                  });
                }
              });
            }

            final dateFormatted = '${selectedDate.year.toString().padLeft(4, '0')}-${selectedDate.month.toString().padLeft(2, '0')}-${selectedDate.day.toString().padLeft(2, '0')}';

            return Padding(
              padding: EdgeInsets.only(
                bottom: MediaQuery.of(sheetCtx).viewInsets.bottom,
              ),
              child: Container(
                constraints: BoxConstraints(
                  maxHeight: MediaQuery.of(sheetCtx).size.height * 0.85,
                ),
                decoration: BoxDecoration(
                  color: isDark ? const Color(0xFF13201B) : Colors.white,
                  borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withValues(alpha: 0.25),
                      blurRadius: 16,
                      offset: const Offset(0, -4),
                    ),
                  ],
                ),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Center(
                      child: Container(
                        margin: const EdgeInsets.only(top: 12, bottom: 8),
                        width: 44,
                        height: 4,
                        decoration: BoxDecoration(
                          color: isDark ? Colors.white24 : Colors.black12,
                          borderRadius: BorderRadius.circular(2),
                        ),
                      ),
                    ),
                    Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 8),
                      child: Row(
                        children: [
                          Container(
                            padding: const EdgeInsets.all(8),
                            decoration: BoxDecoration(
                              color: AppTheme.accentGold.withValues(alpha: 0.15),
                              borderRadius: BorderRadius.circular(10),
                            ),
                            child: const Icon(Icons.assignment_ind_rounded, color: AppTheme.accentGold, size: 22),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Text(
                              loc.get('admin_assign_dialog_title'),
                              style: const TextStyle(fontSize: 17, fontWeight: FontWeight.bold),
                            ),
                          ),
                          IconButton(
                            icon: const Icon(Icons.close_rounded),
                            onPressed: () => Navigator.of(modalCtx).pop(),
                          ),
                        ],
                      ),
                    ),
                    const Divider(height: 1),
                    Flexible(
                      child: SingleChildScrollView(
                        padding: const EdgeInsets.all(20),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.stretch,
                          children: [
                            if (isLoadingEligible) ...[
                              const Center(
                                child: Padding(
                                  padding: EdgeInsets.all(32),
                                  child: CircularProgressIndicator(),
                                ),
                              ),
                            ] else if (loadError != null) ...[
                              Container(
                                padding: const EdgeInsets.all(12),
                                decoration: BoxDecoration(
                                  color: Colors.red.withValues(alpha: 0.1),
                                  borderRadius: BorderRadius.circular(10),
                                ),
                                child: Text(
                                  loadError!,
                                  style: const TextStyle(color: Colors.red, fontSize: 13),
                                ),
                              ),
                            ] else if (eligiblePerformers.isEmpty) ...[
                              Container(
                                padding: const EdgeInsets.all(16),
                                decoration: BoxDecoration(
                                  color: Colors.orange.withValues(alpha: 0.1),
                                  borderRadius: BorderRadius.circular(10),
                                ),
                                child: Text(
                                  loc.get('admin_assign_empty_eligible'),
                                  style: const TextStyle(color: Colors.orange, fontSize: 13),
                                ),
                              ),
                            ] else ...[
                              Text(
                                loc.get('admin_assign_select_performer'),
                                style: const TextStyle(fontSize: 13, fontWeight: FontWeight.bold),
                              ),
                              const SizedBox(height: 8),
                              Container(
                                padding: const EdgeInsets.symmetric(horizontal: 12),
                                decoration: BoxDecoration(
                                  color: isDark ? const Color(0xFF1E332B) : const Color(0xFFF8FAF8),
                                  borderRadius: BorderRadius.circular(10),
                                  border: Border.all(
                                    color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
                                  ),
                                ),
                                child: DropdownButtonHideUnderline(
                                  child: DropdownButton<AdminEligiblePerformerItem>(
                                    isExpanded: true,
                                    value: selectedPerformer,
                                    items: eligiblePerformers.map((p) {
                                      return DropdownMenuItem(
                                        value: p,
                                        child: Text(
                                          '${p.fullName} (${p.email})',
                                          overflow: TextOverflow.ellipsis,
                                          style: const TextStyle(fontSize: 13),
                                        ),
                                      );
                                    }).toList(),
                                    onChanged: (val) {
                                      if (val != null) {
                                        setSheetState(() => selectedPerformer = val);
                                      }
                                    },
                                  ),
                                ),
                              ),
                              const SizedBox(height: 16),
                              Text(
                                loc.get('admin_assign_approved_date_label'),
                                style: const TextStyle(fontSize: 13, fontWeight: FontWeight.bold),
                              ),
                              const SizedBox(height: 8),
                              InkWell(
                                onTap: () async {
                                  final picked = await showDatePicker(
                                    context: sheetCtx,
                                    initialDate: selectedDate,
                                    firstDate: DateTime.now().subtract(const Duration(days: 1)),
                                    lastDate: DateTime.now().add(const Duration(days: 365)),
                                  );
                                  if (picked != null) {
                                    setSheetState(() => selectedDate = picked);
                                  }
                                },
                                borderRadius: BorderRadius.circular(10),
                                child: Container(
                                  padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                                  decoration: BoxDecoration(
                                    color: isDark ? const Color(0xFF1E332B) : const Color(0xFFF8FAF8),
                                    borderRadius: BorderRadius.circular(10),
                                    border: Border.all(
                                      color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
                                    ),
                                  ),
                                  child: Row(
                                    children: [
                                      const Icon(Icons.calendar_today_rounded, size: 18, color: AppTheme.accentGold),
                                      const SizedBox(width: 10),
                                      Text(
                                        AdminFormatters.formatDate(loc, dateFormatted),
                                        style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w600),
                                      ),
                                    ],
                                  ),
                                ),
                              ),
                              const SizedBox(height: 16),
                              Text(
                                loc.get('admin_assign_notes_label'),
                                style: const TextStyle(fontSize: 13, fontWeight: FontWeight.bold),
                              ),
                              const SizedBox(height: 8),
                              TextField(
                                controller: notesController,
                                maxLines: 3,
                                decoration: InputDecoration(
                                  hintText: loc.get('admin_assign_notes_hint'),
                                  filled: true,
                                  fillColor: isDark ? const Color(0xFF1E332B) : const Color(0xFFF8FAF8),
                                  border: OutlineInputBorder(
                                    borderRadius: BorderRadius.circular(10),
                                    borderSide: BorderSide(
                                      color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
                                    ),
                                  ),
                                  contentPadding: const EdgeInsets.all(12),
                                ),
                              ),
                              const SizedBox(height: 20),
                              ElevatedButton(
                                onPressed: selectedPerformer == null
                                    ? null
                                    : () async {
                                        Navigator.of(modalCtx).pop();
                                        _submitAssignment(
                                          performerId: selectedPerformer!.id,
                                          approvedExecutionDate: dateFormatted,
                                          notes: notesController.text.trim(),
                                        );
                                      },
                                style: ElevatedButton.styleFrom(
                                  backgroundColor: AppTheme.primary,
                                  foregroundColor: Colors.white,
                                  padding: const EdgeInsets.symmetric(vertical: 14),
                                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                                ),
                                child: Text(
                                  loc.get('admin_assign_btn_confirm'),
                                  style: const TextStyle(fontSize: 15, fontWeight: FontWeight.bold),
                                ),
                              ),
                            ],
                          ],
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            );
          },
        );
      },
    );
  }

  Future<void> _submitAssignment({
    required int performerId,
    required String approvedExecutionDate,
    String? notes,
  }) async {
    setState(() => _isActionExecuting = true);
    final loc = AppLocalizations.of(context);

    try {
      final res = await _adminService.createAssignment(
        requestId: widget.requestId,
        performerId: performerId,
        approvedExecutionDate: approvedExecutionDate,
        notes: notes,
      );

      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['message'] ?? loc.get('admin_assign_success')),
            backgroundColor: const Color(0xFF059669),
          ),
        );
        _loadDetails();
      }
    } on ApiException catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(e.message),
            backgroundColor: const Color(0xFFDC2626),
          ),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(e.toString()),
            backgroundColor: const Color(0xFFDC2626),
          ),
        );
      }
    } finally {
      if (mounted) {
        setState(() => _isActionExecuting = false);
      }
    }
  }

  Widget _buildStepProgressCard(AppLocalizations loc, List<AdminStepProgressItem> steps, bool isDark) {
    return _buildSectionCard(
      title: loc.get('admin_sec_steps'),
      icon: Icons.timeline_rounded,
      isDark: isDark,
      child: steps.isEmpty
          ? Text(
              loc.get('admin_no_steps_yet'),
              style: TextStyle(fontSize: 13, color: isDark ? Colors.white60 : Colors.black54),
            )
          : Column(
              children: steps.map((s) {
                final isCompleted = s.stepStatus.toLowerCase() == 'completed';
                final isInProgress = s.stepStatus.toLowerCase() == 'in_progress';
                final color = isCompleted
                    ? const Color(0xFF059669)
                    : (isInProgress ? const Color(0xFF2563EB) : const Color(0xFF94A3B8));

                return Container(
                  margin: const EdgeInsets.only(bottom: 8),
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: isDark ? const Color(0xFF1E332B) : const Color(0xFFF8FAF8),
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(
                      color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
                    ),
                  ),
                  child: Row(
                    children: [
                      Container(
                        padding: const EdgeInsets.all(8),
                        decoration: BoxDecoration(
                          color: color.withValues(alpha: 0.12),
                          shape: BoxShape.circle,
                        ),
                        child: Icon(
                          isCompleted
                              ? Icons.check_circle_rounded
                              : (isInProgress ? Icons.hourglass_top_rounded : Icons.radio_button_unchecked_rounded),
                          color: color,
                          size: 20,
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              '${s.stepOrder}. ${s.stepNameAr}',
                              style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13.5),
                            ),
                            const SizedBox(height: 2),
                            Text(
                              '${loc.get('status')}: ${AdminFormatters.formatRequestStatus(loc, s.stepStatus)} • ${loc.get('nav_evidence')}: ${s.evidencesCount}',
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
                );
              }).toList(),
            ),
    );
  }

  Widget _buildDocumentsCard(AppLocalizations loc, List<AdminDocumentItem> docs, bool isDark) {
    return _buildSectionCard(
      title: loc.get('admin_sec_documents'),
      icon: Icons.folder_shared_rounded,
      isDark: isDark,
      child: docs.isEmpty
          ? Text(
              loc.get('admin_no_documents'),
              style: TextStyle(fontSize: 13, color: isDark ? Colors.white60 : Colors.black54),
            )
          : Column(
              children: docs.map((d) {
                return Material(
                  color: Colors.transparent,
                  borderRadius: BorderRadius.circular(10),
                  child: InkWell(
                    onTap: () => _showDocumentPreview(context, d, loc, isDark),
                    borderRadius: BorderRadius.circular(10),
                    child: Container(
                      margin: const EdgeInsets.only(bottom: 8),
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: isDark ? const Color(0xFF1E332B) : const Color(0xFFF8FAF8),
                        borderRadius: BorderRadius.circular(10),
                        border: Border.all(
                          color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
                        ),
                      ),
                      child: Row(
                        children: [
                          Icon(
                            d.isImage ? Icons.image_rounded : (d.isPdf ? Icons.picture_as_pdf_rounded : Icons.description_rounded),
                            size: 24,
                            color: d.isPdf ? const Color(0xFFDC2626) : AppTheme.primary,
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  d.fileName,
                                  style: const TextStyle(fontSize: 13, fontWeight: FontWeight.bold),
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                ),
                                const SizedBox(height: 2),
                                Text(
                                  '${AdminFormatters.formatDocumentType(loc, d.documentType)} • ${d.fileSizeKb} KB',
                                  style: TextStyle(
                                    fontSize: 11.5,
                                    color: isDark ? Colors.white60 : Colors.black54,
                                  ),
                                ),
                              ],
                            ),
                          ),
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                            decoration: BoxDecoration(
                              color: AppTheme.accentGold.withValues(alpha: 0.15),
                              borderRadius: BorderRadius.circular(8),
                            ),
                            child: Text(
                              AdminFormatters.formatVerificationStatus(loc, d.verificationStatus),
                              style: const TextStyle(
                                fontSize: 11,
                                fontWeight: FontWeight.bold,
                                color: AppTheme.accentGold,
                              ),
                            ),
                          ),
                          const SizedBox(width: 8),
                          Icon(
                            Icons.visibility_outlined,
                            size: 18,
                            color: isDark ? Colors.white70 : Colors.black45,
                          ),
                        ],
                      ),
                    ),
                  ),
                );
              }).toList(),
            ),
    );
  }

  void _showDocumentPreview(BuildContext context, AdminDocumentItem doc, AppLocalizations loc, bool isDark) {
    showDialog(
      context: context,
      builder: (ctx) => AdminSecureDocumentDialog(
        title: AdminFormatters.formatDocumentType(loc, doc.documentType),
        fileName: doc.fileName,
        resolvedFileUrl: doc.resolvedFileUrl,
        isPdf: doc.isPdf,
        isImage: doc.isImage,
        fileSizeKb: doc.fileSizeKb,
        verificationStatus: doc.verificationStatus,
        adminService: _adminService,
      ),
    );
  }

  Widget _buildCertificateCard(AppLocalizations loc, AdminCertificateSummary cert, bool isDark) {
    return _buildSectionCard(
      title: loc.get('admin_sec_certificate'),
      icon: Icons.verified_rounded,
      isDark: isDark,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          _buildDataRow(loc.get('certificate_number'), cert.certificateNumber, isDark),
          _buildDataRow(loc.get('perf_lbl_cert_issued_at'), AdminFormatters.formatDate(loc, cert.issuedAt), isDark),
          _buildDataRow(loc.get('admin_filter_issuer'), cert.issuerName, isDark),
          const SizedBox(height: 12),
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: AppTheme.accentGold.withValues(alpha: 0.1),
              borderRadius: BorderRadius.circular(10),
              border: Border.all(color: AppTheme.accentGold.withValues(alpha: 0.3)),
            ),
            child: Row(
              children: [
                const Icon(Icons.workspace_premium_rounded, color: AppTheme.accentGold, size: 24),
                const SizedBox(width: 10),
                Expanded(
                  child: Text(
                    loc.get('admin_cert_verified_note'),
                    style: TextStyle(
                      fontSize: 12.5,
                      fontWeight: FontWeight.w600,
                      color: isDark ? Colors.white : AppTheme.textMain,
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildHistoryCard(AppLocalizations loc, List<AdminStatusHistoryItem> history, bool isDark) {
    return _buildSectionCard(
      title: loc.get('admin_sec_history'),
      icon: Icons.history_rounded,
      isDark: isDark,
      child: history.isEmpty
          ? Text(
              loc.get('admin_no_history'),
              style: TextStyle(fontSize: 13, color: isDark ? Colors.white60 : Colors.black54),
            )
          : Column(
              children: history.map((h) {
                return Container(
                  margin: const EdgeInsets.only(bottom: 10),
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: isDark ? const Color(0xFF1E332B) : const Color(0xFFF8FAF8),
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(
                      color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
                    ),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Expanded(
                            child: Text(
                              AdminFormatters.formatStatusTransition(loc, h.oldStatus, h.newStatus, isRtl: loc.isRtl),
                              style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
                              softWrap: true,
                            ),
                          ),
                          const SizedBox(width: 8),
                          Text(
                            AdminFormatters.formatDateTime(loc, h.createdAt),
                            style: TextStyle(
                              fontSize: 11,
                              color: isDark ? Colors.white60 : Colors.black54,
                            ),
                          ),
                        ],
                      ),
                      if (h.notes.isNotEmpty) ...[
                        const SizedBox(height: 6),
                        Text(
                          h.notes,
                          style: TextStyle(
                            fontSize: 12,
                            color: isDark ? Colors.white70 : Colors.black87,
                          ),
                        ),
                      ],
                      const SizedBox(height: 4),
                      Text(
                        '${loc.get('responsible_officer')}: ${h.changerName} (${h.changerEmail})',
                        style: TextStyle(
                          fontSize: 11,
                          color: isDark ? Colors.white38 : Colors.black38,
                        ),
                      ),
                    ],
                  ),
                );
              }).toList(),
            ),
    );
  }

  Widget _buildBottomActionBar(AppLocalizations loc, bool isDark) {
    final actions = _details?.permittedActions ?? [];

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF13201B) : Colors.white,
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.3 : 0.08),
            blurRadius: 10,
            offset: const Offset(0, -3),
          ),
        ],
      ),
      child: SafeArea(
        child: Wrap(
          spacing: 8,
          runSpacing: 8,
          alignment: WrapAlignment.center,
          children: actions.map((act) {
            String label;
            Color btnColor;
            IconData icon;

            switch (act) {
              case 'start_review':
                label = loc.get('admin_action_start_review');
                btnColor = AppTheme.primary;
                icon = Icons.rate_review_rounded;
                break;
              case 'approve':
                label = loc.get('admin_action_approve');
                btnColor = const Color(0xFF059669);
                icon = Icons.check_circle_rounded;
                break;
              case 'needs_update':
                label = loc.get('admin_action_needs_update');
                btnColor = const Color(0xFFEA580C);
                icon = Icons.warning_amber_rounded;
                break;
              case 'reject':
                label = loc.get('admin_action_reject');
                btnColor = const Color(0xFFDC2626);
                icon = Icons.cancel_rounded;
                break;
              case 'reopen_review':
                label = loc.get('admin_action_reopen');
                btnColor = const Color(0xFF2563EB);
                icon = Icons.restore_page_rounded;
                break;
              default:
                label = act;
                btnColor = AppTheme.primary;
                icon = Icons.touch_app_rounded;
            }

            return ElevatedButton.icon(
              onPressed: _isActionExecuting ? null : () => _handleActionPrompt(act),
              icon: Icon(icon, size: 16),
              label: Text(label),
              style: ElevatedButton.styleFrom(
                backgroundColor: btnColor,
                foregroundColor: Colors.white,
                padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
              ),
            );
          }).toList(),
        ),
      ),
    );
  }
}
