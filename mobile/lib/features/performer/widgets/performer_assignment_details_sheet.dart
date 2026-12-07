import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../../core/errors/exceptions.dart';
import '../models/performer_assignment_model.dart';
import '../services/performer_service.dart';
import '../utils/evidence_picker_helper.dart';
import '../utils/performer_formatters.dart';
import 'performer_execution_waiting_card.dart';

/// Modal bottom sheet displaying complete authorized assignment details,
/// beneficiary requirements, ritual progress, and real accept/decline actions.
class PerformerAssignmentDetailsSheet extends StatefulWidget {
  final int? assignmentId;
  final int? requestId;
  final VoidCallback? onAssignmentUpdated;
  final ValueChanged<int>? onNavigateToTab;

  const PerformerAssignmentDetailsSheet({
    super.key,
    this.assignmentId,
    this.requestId,
    this.onAssignmentUpdated,
    this.onNavigateToTab,
  }) : assert(assignmentId != null || requestId != null, 'Either assignmentId or requestId must be provided');

  static Future<void> show(
    BuildContext context, {
    int? assignmentId,
    int? requestId,
    VoidCallback? onAssignmentUpdated,
    ValueChanged<int>? onNavigateToTab,
  }) {
    return showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => PerformerAssignmentDetailsSheet(
        assignmentId: assignmentId,
        requestId: requestId,
        onAssignmentUpdated: onAssignmentUpdated,
        onNavigateToTab: onNavigateToTab,
      ),
    );
  }

  @override
  State<PerformerAssignmentDetailsSheet> createState() => _PerformerAssignmentDetailsSheetState();
}

class _PerformerAssignmentDetailsSheetState extends State<PerformerAssignmentDetailsSheet> {
  final PerformerService _performerService = PerformerService();
  PerformerAssignmentDetailsModel? _details;
  bool _isLoading = true;
  bool _isActionInProgress = false;
  String? _errorMessage;

  @override
  void initState() {
    super.initState();
    _fetchDetails();
  }

  Future<void> _fetchDetails() async {
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final details = await _performerService.getAssignmentDetails(
        widget.assignmentId,
        requestId: widget.requestId,
      );
      if (mounted) {
        setState(() {
          _details = details;
          _isLoading = false;
        });
      }
    } catch (e) {
      if (mounted) {
        final loc = AppLocalizations.of(context);
        String msg;
        if (e is ApiException) {
          msg = e.message;
        } else {
          final raw = e.toString().replaceAll('Exception:', '').trim();
          msg = raw.isNotEmpty ? raw : loc.get('perf_err_action_failed');
        }
        setState(() {
          _isLoading = false;
          _errorMessage = msg;
        });
      }
    }
  }

  Future<void> _confirmAndAccept(AppLocalizations loc) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Row(
          children: [
            const Icon(Icons.check_circle_outline, color: Color(0xFF10B981), size: 24),
            const SizedBox(width: 8),
            Flexible(child: Text(loc.get('perf_confirm_accept_title'))),
          ],
        ),
        content: Text(
          loc.get('perf_confirm_accept_desc'),
          style: const TextStyle(fontSize: 13, height: 1.45),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(false),
            child: Text(loc.get('common_cancel')),
          ),
          ElevatedButton(
            onPressed: () => Navigator.of(ctx).pop(true),
            style: ElevatedButton.styleFrom(
              backgroundColor: const Color(0xFF10B981),
              foregroundColor: Colors.white,
            ),
            child: Text(loc.get('perf_btn_accept')),
          ),
        ],
      ),
    );

    if (confirmed != true) return;

    final asgId = _details?.assignmentId ?? widget.assignmentId ?? 0;
    if (asgId <= 0) return;

    setState(() => _isActionInProgress = true);
    try {
      final res = await _performerService.acceptAssignment(asgId);
      if (!mounted) return;

      final message = res['message']?.toString() ?? loc.get('perf_msg_accept_success');
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(message),
          backgroundColor: const Color(0xFF10B981),
        ),
      );

      widget.onAssignmentUpdated?.call();
      await _fetchDetails();
    } catch (e) {
      if (!mounted) return;
      final errorMsg = e is ApiException ? e.message : e.toString();
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(errorMsg),
          backgroundColor: Theme.of(context).colorScheme.error,
        ),
      );
    } finally {
      if (mounted) setState(() => _isActionInProgress = false);
    }
  }

  Future<void> _confirmAndDecline(AppLocalizations loc) async {
    final reasonController = TextEditingController();

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Row(
          children: [
            Icon(Icons.warning_amber_rounded, color: Theme.of(context).colorScheme.error, size: 24),
            const SizedBox(width: 8),
            Flexible(child: Text(loc.get('perf_confirm_decline_title'))),
          ],
        ),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              loc.get('perf_confirm_decline_desc'),
              style: const TextStyle(fontSize: 13, height: 1.45),
            ),
            const SizedBox(height: 14),
            TextField(
              controller: reasonController,
              maxLines: 2,
              decoration: InputDecoration(
                hintText: loc.get('perf_decline_reason_hint'),
                border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(false),
            child: Text(loc.get('common_cancel')),
          ),
          ElevatedButton(
            onPressed: () => Navigator.of(ctx).pop(true),
            style: ElevatedButton.styleFrom(
              backgroundColor: Theme.of(context).colorScheme.error,
              foregroundColor: Colors.white,
            ),
            child: Text(loc.get('perf_btn_decline')),
          ),
        ],
      ),
    );

    final reasonText = reasonController.text.trim();
    reasonController.dispose();

    if (confirmed != true) return;

    final asgId = _details?.assignmentId ?? widget.assignmentId ?? 0;
    if (asgId <= 0) return;

    setState(() => _isActionInProgress = true);
    try {
      final res = await _performerService.declineAssignment(
        asgId,
        reason: reasonText,
      );
      if (!mounted) return;

      final message = res['message']?.toString() ?? loc.get('perf_msg_decline_success');
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(message),
          backgroundColor: const Color(0xFFF59E0B),
        ),
      );

      widget.onAssignmentUpdated?.call();
      Navigator.of(context).pop();
    } catch (e) {
      if (!mounted) return;
      final errorMsg = e is ApiException ? e.message : e.toString();
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(errorMsg),
          backgroundColor: Theme.of(context).colorScheme.error,
        ),
      );
    } finally {
      if (mounted) setState(() => _isActionInProgress = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final colorScheme = theme.colorScheme;
    final maxH = MediaQuery.of(context).size.height * 0.9;

    return Container(
      constraints: BoxConstraints(maxHeight: maxH),
      decoration: BoxDecoration(
        color: isDark ? AppTheme.darkBgSurface : Colors.white,
        borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.15),
            blurRadius: 20,
            offset: const Offset(0, -4),
          ),
        ],
      ),
      child: Column(
        children: [
          // Drag handle
          Container(
            margin: const EdgeInsets.only(top: 12, bottom: 8),
            width: 44,
            height: 4,
            decoration: BoxDecoration(
              color: colorScheme.outlineVariant,
              borderRadius: BorderRadius.circular(2),
            ),
          ),

          // Header
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 8),
            child: Row(
              children: [
                Icon(Icons.assignment_outlined, color: colorScheme.primary, size: 24),
                const SizedBox(width: 10),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        loc.get('perf_details_title'),
                        style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
                      ),
                      if (_details != null)
                        Text(
                          '${loc.get('perf_lbl_request')}: ${_details!.requestNumber}',
                          style: TextStyle(
                            fontSize: 12,
                            color: colorScheme.secondary,
                            fontWeight: FontWeight.w600,
                          ),
                          textDirection: TextDirection.ltr,
                        ),
                    ],
                  ),
                ),
                IconButton(
                  icon: const Icon(Icons.close),
                  onPressed: () => Navigator.of(context).pop(),
                ),
              ],
            ),
          ),
          const Divider(height: 1),

          // Content body
          Expanded(
            child: _buildBody(loc, isDark, colorScheme),
          ),

          // Bottom Action Bar
          if (_details != null)
            _buildActionBar(loc, colorScheme),
        ],
      ),
    );
  }

  Widget _buildBody(AppLocalizations loc, bool isDark, ColorScheme colorScheme) {
    if (_isLoading) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(32.0),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              CircularProgressIndicator(color: colorScheme.primary),
              const SizedBox(height: 14),
              Text(loc.get('common_loading'), style: TextStyle(color: colorScheme.onSurfaceVariant)),
            ],
          ),
        ),
      );
    }

    if (_errorMessage != null) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24.0),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Icon(Icons.error_outline, size: 44, color: colorScheme.error),
              const SizedBox(height: 12),
              Text(
                loc.get('common_error_title'),
                style: const TextStyle(fontSize: 15, fontWeight: FontWeight.bold),
              ),
              const SizedBox(height: 6),
              Text(
                _errorMessage!,
                textAlign: TextAlign.center,
                style: TextStyle(fontSize: 12.5, color: colorScheme.onSurfaceVariant),
              ),
              const SizedBox(height: 16),
              ElevatedButton.icon(
                onPressed: _fetchDetails,
                icon: const Icon(Icons.refresh, size: 16),
                label: Text(loc.get('common_retry')),
                style: ElevatedButton.styleFrom(backgroundColor: colorScheme.primary, foregroundColor: Colors.white),
              ),
            ],
          ),
        ),
      );
    }

    final d = _details!;
    Color badgeColor;
    String badgeText;
    if (d.isCompleted) {
      badgeColor = const Color(0xFF10B981);
      badgeText = loc.get('perf_filter_completed');
    } else if (d.isInProgress) {
      badgeColor = const Color(0xFF3B82F6);
      badgeText = loc.get('perf_filter_in_progress');
    } else if (d.isAccepted) {
      badgeColor = const Color(0xFF8B5CF6);
      badgeText = loc.get('perf_filter_accepted');
    } else if (d.assignmentStatus == 'reassigned') {
      badgeColor = const Color(0xFFEF4444);
      badgeText = loc.isAr ? 'تمت إعادة الإسناد' : 'Reassigned';
    } else if (d.assignmentStatus == 'declined') {
      badgeColor = const Color(0xFF6B7280);
      badgeText = loc.isAr ? 'تم الاعتذار' : 'Declined';
    } else if (d.assignmentStatus == 'cancelled') {
      badgeColor = const Color(0xFFEF4444);
      badgeText = loc.isAr ? 'ملغي' : 'Cancelled';
    } else {
      badgeColor = const Color(0xFFF59E0B);
      badgeText = loc.get('perf_filter_assigned');
    }

    return SingleChildScrollView(
      padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Status and Date Banner
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: badgeColor.withValues(alpha: 0.08),
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: badgeColor.withValues(alpha: 0.25)),
            ),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Row(
                  children: [
                    Container(
                      width: 10,
                      height: 10,
                      decoration: BoxDecoration(color: badgeColor, shape: BoxShape.circle),
                    ),
                    const SizedBox(width: 8),
                    Text(
                      badgeText,
                      style: TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.bold,
                        color: badgeColor,
                      ),
                    ),
                  ],
                ),
                if (d.assignedAt != null)
                  Text(
                    '${d.assignedAt!.year}-${d.assignedAt!.month.toString().padLeft(2, '0')}-${d.assignedAt!.day.toString().padLeft(2, '0')}',
                    style: TextStyle(fontSize: 12, color: colorScheme.onSurfaceVariant),
                    textDirection: TextDirection.ltr,
                  ),
              ],
            ),
          ),
          if (d.assignmentStatus == 'reassigned') ...[
            const SizedBox(height: 12),
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: const Color(0xFFEF4444).withValues(alpha: 0.1),
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: const Color(0xFFEF4444).withValues(alpha: 0.3)),
              ),
              child: Row(
                children: [
                  const Icon(Icons.info_outline, color: Color(0xFFEF4444), size: 20),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Text(
                      loc.isAr
                          ? 'تمت إعادة إسناد هذا التكليف لمؤدٍ آخر أو تعديل إسناده من قبل الإدارة.'
                          : 'This assignment was reassigned to another performer or updated by administration.',
                      style: const TextStyle(fontSize: 12, color: Color(0xFFB91C1C), height: 1.4),
                    ),
                  ),
                ],
              ),
            ),
          ],
          if (d.assignmentStatus == 'declined') ...[
            const SizedBox(height: 12),
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: const Color(0xFF6B7280).withValues(alpha: 0.1),
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: const Color(0xFF6B7280).withValues(alpha: 0.3)),
              ),
              child: Row(
                children: [
                  const Icon(Icons.info_outline, color: Color(0xFF6B7280), size: 20),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Text(
                      loc.isAr
                          ? 'لقد قمت بالاعتذار عن قبول هذا التكليف مسبقاً.'
                          : 'You have previously declined this assignment.',
                      style: const TextStyle(fontSize: 12, color: Color(0xFF374151), height: 1.4),
                    ),
                  ),
                ],
              ),
            ),
          ],
          if (d.isAccepted && !d.isExecutionUnlocked) ...[
            const SizedBox(height: 12),
            PerformerExecutionWaitingCard(
              approvedExecutionDate: d.approvedExecutionDate,
              daysRemaining: d.daysRemaining,
              executionWaitingReason: d.executionWaitingReason,
              margin: EdgeInsets.zero,
            ),
          ],
          const SizedBox(height: 16),

          // 1. Beneficiary Info Card
          _buildSectionHeader(Icons.person_outline, loc.get('perf_lbl_beneficiary'), colorScheme),
          const SizedBox(height: 8),
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: isDark ? colorScheme.surface : AppTheme.bgSubtle,
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: colorScheme.outlineVariant),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  d.beneficiaryName,
                  style: const TextStyle(fontSize: 15, fontWeight: FontWeight.bold),
                ),
                if (d.beneficiaryCondition != null && d.beneficiaryCondition!.isNotEmpty) ...[
                  const SizedBox(height: 6),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                    decoration: BoxDecoration(
                      color: const Color(0xFF3B82F6).withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(6),
                    ),
                    child: Text(
                      PerformerFormatters.formatCondition(loc, d.beneficiaryCondition),
                      style: const TextStyle(fontSize: 11.5, color: Color(0xFF1D4ED8), fontWeight: FontWeight.w600),
                    ),
                  ),
                ],
                if (d.proxyReason != null && d.proxyReason!.isNotEmpty) ...[
                  const SizedBox(height: 8),
                  Text(
                    '${loc.get('perf_proxy_reason_lbl')}: ${d.proxyReason}',
                    style: TextStyle(fontSize: 12.5, color: colorScheme.onSurfaceVariant),
                  ),
                ],
                if (d.specialSupplications != null && d.specialSupplications!.isNotEmpty) ...[
                  const SizedBox(height: 8),
                  Text(
                    '${loc.get('perf_supplications_lbl')}: ${d.specialSupplications}',
                    style: TextStyle(fontSize: 12.5, color: colorScheme.onSurfaceVariant, fontStyle: FontStyle.italic),
                  ),
                ],
              ],
            ),
          ),
          const SizedBox(height: 16),

          // 2. Requester Info Card
          _buildSectionHeader(Icons.account_circle_outlined, loc.get('perf_requester_info'), colorScheme),
          const SizedBox(height: 8),
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: isDark ? colorScheme.surface : AppTheme.bgSubtle,
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: colorScheme.outlineVariant),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  d.requesterName,
                  style: const TextStyle(fontSize: 14, fontWeight: FontWeight.bold),
                ),
                if (d.relationshipToBeneficiary != null && d.relationshipToBeneficiary!.isNotEmpty) ...[
                  const SizedBox(height: 4),
                  Text(
                    '${loc.get('perf_relationship_lbl')}: ${PerformerFormatters.formatRelationship(loc, d.relationshipToBeneficiary)}',
                    style: TextStyle(fontSize: 12, color: colorScheme.onSurfaceVariant),
                  ),
                ],
                if (d.requesterPhone != null && d.requesterPhone!.isNotEmpty) ...[
                  const SizedBox(height: 4),
                  Row(
                    children: [
                      Icon(Icons.phone_outlined, size: 14, color: colorScheme.secondary),
                      const SizedBox(width: 4),
                      Text(
                        d.requesterPhone!,
                        style: TextStyle(fontSize: 12, color: colorScheme.onSurfaceVariant),
                        textDirection: TextDirection.ltr,
                      ),
                    ],
                  ),
                ],
              ],
            ),
          ),
          const SizedBox(height: 18),

          // 3. Ritual Progress Stages
          _buildSectionHeader(Icons.route_outlined, loc.get('perf_ritual_progress_title'), colorScheme),
          const SizedBox(height: 10),

          if (d.stepProgress.isNotEmpty)
            Column(
              children: d.stepProgress.map((step) => _buildStepItem(step, loc, isDark, colorScheme)).toList(),
            )
          else
            Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: isDark ? colorScheme.surface : AppTheme.bgSubtle,
                borderRadius: BorderRadius.circular(12),
              ),
              child: Row(
                children: [
                  Icon(Icons.info_outline, size: 18, color: colorScheme.secondary),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Text(
                      loc.get('perf_step_pending'),
                      style: TextStyle(fontSize: 12, color: colorScheme.onSurfaceVariant),
                    ),
                  ),
                ],
              ),
            ),
          const SizedBox(height: 20),
        ],
      ),
    );
  }

  Widget _buildSectionHeader(IconData icon, String title, ColorScheme colorScheme) {
    return Row(
      children: [
        Icon(icon, size: 18, color: colorScheme.secondary),
        const SizedBox(width: 6),
        Text(
          title,
          style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.bold, color: colorScheme.onSurface),
        ),
      ],
    );
  }

  Widget _buildStepItem(
    RitualStepProgressModel step,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    Color stepColor;
    String stepLabel;
    IconData stepIcon;

    if (step.isCompleted) {
      stepColor = const Color(0xFF10B981);
      stepLabel = loc.get('perf_step_completed');
      stepIcon = Icons.check_circle;
    } else if (step.isInProgress) {
      stepColor = const Color(0xFF3B82F6);
      stepLabel = loc.get('perf_step_in_progress');
      stepIcon = Icons.play_circle_fill;
    } else {
      stepColor = colorScheme.outline;
      stepLabel = loc.get('perf_step_pending');
      stepIcon = Icons.radio_button_unchecked;
    }

    final stepName = loc.isAr ? step.stepNameAr : step.stepNameEn;
    final d = _details;
    final canUpload = d != null &&
        (d.assignmentStatus == 'in_progress' || d.canExecuteSteps) &&
        (step.isInProgress || step.isCompleted);

    return Container(
      margin: const EdgeInsets.only(bottom: 8),
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
      decoration: BoxDecoration(
        color: isDark ? colorScheme.surface : Colors.white,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(
          color: step.isInProgress
              ? stepColor.withValues(alpha: 0.5)
              : (isDark ? AppTheme.darkBorder : AppTheme.borderColor),
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(stepIcon, size: 20, color: stepColor),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      stepName.isNotEmpty ? stepName : 'مرحلة النسك ${step.stepOrder}',
                      style: const TextStyle(fontSize: 13, fontWeight: FontWeight.bold),
                    ),
                    if (step.evidencesCount > 0)
                      InkWell(
                        onTap: () => _showStepEvidences(step, loc, colorScheme),
                        borderRadius: BorderRadius.circular(4),
                        child: Padding(
                          padding: const EdgeInsets.only(top: 2),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Icon(Icons.attachment, size: 13, color: colorScheme.primary),
                              const SizedBox(width: 4),
                              Text(
                                '${step.evidencesCount} ${loc.get('perf_evidences_count')}',
                                style: TextStyle(
                                  fontSize: 11,
                                  fontWeight: FontWeight.w600,
                                  color: colorScheme.primary,
                                  decoration: TextDecoration.underline,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                  ],
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                  color: stepColor.withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(6),
                ),
                child: Text(
                  stepLabel,
                  style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.bold, color: stepColor),
                ),
              ),
            ],
          ),
          if (canUpload) ...[
            const SizedBox(height: 8),
            Row(
              mainAxisAlignment: MainAxisAlignment.end,
              children: [
                if (step.evidencesCount > 0) ...[
                  TextButton.icon(
                    onPressed: () => _showStepEvidences(step, loc, colorScheme),
                    icon: const Icon(Icons.visibility_outlined, size: 14),
                    label: Text(
                      loc.get('perf_view_evidences'),
                      style: const TextStyle(fontSize: 11),
                    ),
                    style: TextButton.styleFrom(
                      visualDensity: VisualDensity.compact,
                      foregroundColor: colorScheme.onSurfaceVariant,
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                    ),
                  ),
                  const SizedBox(width: 6),
                ],
                OutlinedButton.icon(
                  onPressed: _isActionInProgress ? null : () => _handleStepEvidenceUpload(step),
                  icon: const Icon(Icons.camera_alt_outlined, size: 15),
                  label: Text(
                    loc.get('perf_btn_attach_evidence'),
                    style: const TextStyle(fontSize: 11, fontWeight: FontWeight.bold),
                  ),
                  style: OutlinedButton.styleFrom(
                    visualDensity: VisualDensity.compact,
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                    side: BorderSide(color: colorScheme.primary),
                    foregroundColor: colorScheme.primary,
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                  ),
                ),
              ],
            ),
          ],
        ],
      ),
    );
  }

  Future<void> _handleStepEvidenceUpload(RitualStepProgressModel step) async {
    final d = _details;
    if (d == null) return;
    final loc = AppLocalizations.of(context);

    // Strict Date-Gating guard
    if (!d.isExecutionUnlocked) {
      final msg = d.approvedExecutionDate != null
          ? loc.get('perf_err_execution_date_not_reached').replaceAll(':date', d.approvedExecutionDate!)
          : loc.get('perf_err_awaiting_admin_date_confirmation');
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(msg),
          backgroundColor: Colors.amber.shade900,
        ),
      );
      return;
    }

    final picked = await EvidencePickerHelper.showMediaSourceSheet(
      context: context,
      stepOrder: step.stepOrder,
    );

    if (picked == null || !mounted) return;

    final caption = await _promptForCaption(context, loc, picked.fileName);
    if (!mounted) return;

    setState(() => _isActionInProgress = true);

    try {
      final response = await _performerService.uploadEvidence(
        assignmentId: d.assignmentId,
        stepOrder: step.stepOrder,
        stepId: step.stepId > 0 ? step.stepId : null,
        fileBytes: picked.bytes,
        fileName: picked.fileName,
        mimeType: picked.mimeType,
        caption: caption,
        capturedAt: picked.capturedAt.toIso8601String(),
      );

      if (mounted) {
        if (response['success'] == true) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(loc.get('perf_evidence_upload_success')),
              backgroundColor: const Color(0xFF0E4D34),
            ),
          );
          await _fetchDetails();
          widget.onAssignmentUpdated?.call();
        } else {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(response['message'] ?? loc.get('perf_evidence_upload_failed')),
              backgroundColor: Theme.of(context).colorScheme.error,
            ),
          );
        }
      }
    } catch (e) {
      if (mounted) {
        final errorMsg = e is ApiException ? e.message : e.toString().replaceAll('Exception:', '').trim();
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(errorMsg),
            backgroundColor: Theme.of(context).colorScheme.error,
          ),
        );
      }
    } finally {
      if (mounted) {
        setState(() => _isActionInProgress = false);
      }
    }
  }

  Future<String?> _promptForCaption(BuildContext context, AppLocalizations loc, String fileName) async {
    final controller = TextEditingController();
    return showDialog<String>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(loc.get('perf_evidence_upload_title')),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              fileName,
              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
            const SizedBox(height: 12),
            TextField(
              controller: controller,
              maxLines: 2,
              decoration: InputDecoration(
                hintText: loc.get('perf_evidence_notes_hint'),
                border: const OutlineInputBorder(),
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(null),
            child: Text(loc.get('common_cancel')),
          ),
          ElevatedButton(
            onPressed: () => Navigator.of(ctx).pop(controller.text.trim()),
            style: ElevatedButton.styleFrom(
              backgroundColor: const Color(0xFF0F5A47),
              foregroundColor: Colors.white,
            ),
            child: Text(loc.get('perf_evidence_upload_action')),
          ),
        ],
      ),
    );
  }

  void _showStepEvidences(RitualStepProgressModel step, AppLocalizations loc, ColorScheme colorScheme) {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => Container(
        constraints: BoxConstraints(
          maxHeight: MediaQuery.of(ctx).size.height * 0.7,
        ),
        decoration: BoxDecoration(
          color: colorScheme.surface,
          borderRadius: const BorderRadius.vertical(top: Radius.circular(20)),
        ),
        padding: const EdgeInsets.all(20),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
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
              children: [
                Icon(Icons.photo_library_outlined, color: colorScheme.primary),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    '${loc.isAr ? step.stepNameAr : step.stepNameEn} — ${loc.get('perf_evidence_list_title')}',
                    style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 15),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 16),
            if (step.evidences.isEmpty)
              Padding(
                padding: const EdgeInsets.symmetric(vertical: 24),
                child: Center(
                  child: Text(
                    loc.get('perf_evidence_empty_title'),
                    style: TextStyle(color: colorScheme.onSurfaceVariant),
                  ),
                ),
              )
            else
              Flexible(
                child: ListView.separated(
                  shrinkWrap: true,
                  itemCount: step.evidences.length,
                  separatorBuilder: (context, index) => const Divider(height: 16),
                  itemBuilder: (ctx, idx) {
                    final ev = step.evidences[idx];
                    final fileType = (ev is Map ? ev['file_type'] : null)?.toString() ?? 'image';
                    final caption = (ev is Map ? ev['caption'] : null)?.toString();
                    final status = (ev is Map ? ev['verification_status'] : null)?.toString() ?? 'pending';
                    final capturedAt = (ev is Map ? ev['captured_at'] : null)?.toString();

                    Color statusColor;
                    String statusLabel;
                    if (status == 'verified') {
                      statusColor = const Color(0xFF10B981);
                      statusLabel = 'معتمد';
                    } else if (status == 'rejected') {
                      statusColor = Colors.red;
                      statusLabel = 'مرفوض';
                    } else {
                      statusColor = Colors.orange;
                      statusLabel = 'قيد المراجعة';
                    }

                    return ListTile(
                      contentPadding: EdgeInsets.zero,
                      leading: Container(
                        width: 44,
                        height: 44,
                        decoration: BoxDecoration(
                          color: colorScheme.primary.withValues(alpha: 0.1),
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: Icon(
                          fileType == 'video'
                              ? Icons.videocam
                              : (fileType == 'audio' ? Icons.mic : Icons.image),
                          color: colorScheme.primary,
                        ),
                      ),
                      title: Text(
                        caption?.isNotEmpty == true ? caption! : '${loc.get('label_stage')} ${step.stepOrder} - #${idx + 1}',
                        style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                      subtitle: Text(
                        capturedAt != null && capturedAt.length >= 16 ? capturedAt.substring(0, 16) : fileType,
                        style: TextStyle(fontSize: 11, color: colorScheme.onSurfaceVariant),
                      ),
                      trailing: Container(
                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                        decoration: BoxDecoration(
                          color: statusColor.withValues(alpha: 0.1),
                          borderRadius: BorderRadius.circular(6),
                        ),
                        child: Text(
                          statusLabel,
                          style: TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: statusColor),
                        ),
                      ),
                    );
                  },
                ),
              ),
          ],
        ),
      ),
    );
  }

  Widget _buildActionBar(AppLocalizations loc, ColorScheme colorScheme) {
    final d = _details!;

    if (!d.canAccept && !d.canDecline && !d.canStartExecution && !d.canExecuteSteps) {
      return const SizedBox.shrink();
    }

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 14),
      decoration: BoxDecoration(
        color: Theme.of(context).brightness == Brightness.dark
            ? AppTheme.darkBgSurface
            : Colors.white,
        border: Border(top: BorderSide(color: colorScheme.outlineVariant)),
      ),
      child: SafeArea(
        top: false,
        child: _isActionInProgress
            ? const Center(child: CircularProgressIndicator())
            : Row(
                children: [
                  if (d.canDecline) ...[
                    Expanded(
                      flex: 2,
                      child: OutlinedButton(
                        onPressed: () => _confirmAndDecline(loc),
                        style: OutlinedButton.styleFrom(
                          foregroundColor: colorScheme.error,
                          side: BorderSide(color: colorScheme.error.withValues(alpha: 0.5)),
                          padding: const EdgeInsets.symmetric(vertical: 12),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                        ),
                        child: Text(loc.get('perf_btn_decline'), style: const TextStyle(fontSize: 13)),
                      ),
                    ),
                    const SizedBox(width: 10),
                  ],
                  if (d.canAccept) ...[
                    Expanded(
                      flex: 3,
                      child: ElevatedButton.icon(
                        onPressed: () => _confirmAndAccept(loc),
                        icon: const Icon(Icons.check, size: 18),
                        label: Text(loc.get('perf_btn_accept'), style: const TextStyle(fontSize: 13)),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: const Color(0xFF10B981),
                          foregroundColor: Colors.white,
                          padding: const EdgeInsets.symmetric(vertical: 12),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                        ),
                      ),
                    ),
                  ],
                  if (d.canStartExecution || d.canExecuteSteps) ...[
                    Expanded(
                      child: ElevatedButton.icon(
                        onPressed: () {
                          Navigator.of(context).pop();
                          widget.onNavigateToTab?.call(2);
                        },
                        icon: const Icon(Icons.play_arrow_outlined, size: 18),
                        label: Text(
                          d.canStartExecution ? loc.get('perf_action_begin') : loc.get('perf_qa_execution'),
                          style: const TextStyle(fontSize: 13),
                        ),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: colorScheme.primary,
                          foregroundColor: Colors.white,
                          padding: const EdgeInsets.symmetric(vertical: 12),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                        ),
                      ),
                    ),
                  ],
                ],
              ),
      ),
    );
  }
}
