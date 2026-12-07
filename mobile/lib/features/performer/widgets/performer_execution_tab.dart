import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../../core/errors/exceptions.dart';
import '../models/performer_assignment_model.dart';
import '../models/performer_execution_model.dart';
import '../services/performer_service.dart';
import '../utils/performer_formatters.dart';
import '../utils/evidence_picker_helper.dart';
import 'performer_execution_waiting_card.dart';

/// Production-Grade Performer Ritual Execution Workspace (Phase 3)
/// Tab 2: التنفيذ (Execution)
/// Real server-authoritative, atomic ritual stage workflow with live synchronization.
class PerformerExecutionTab extends StatefulWidget {
  final ValueChanged<int>? onNavigateToTab;
  final void Function(int tabIndex, {int? assignmentId, int? stepOrder})? onNavigateToTabWithContext;

  const PerformerExecutionTab({
    super.key,
    this.onNavigateToTab,
    this.onNavigateToTabWithContext,
  });

  @override
  State<PerformerExecutionTab> createState() => _PerformerExecutionTabState();
}

class _PerformerExecutionTabState extends State<PerformerExecutionTab> {
  final PerformerService _performerService = PerformerService();

  int _activeRequestId = 0;
  int? _selectedAssignmentId;
  int? _inspectedStepId;

  bool _isLoading = true;
  bool _isActionInProgress = false;
  String? _errorMessage;

  PerformerExecutionWorkspaceModel _workspace = const PerformerExecutionWorkspaceModel.empty();

  @override
  void initState() {
    super.initState();
    _fetchWorkspace();
  }

  Future<void> _fetchWorkspace({int? targetAssignmentId}) async {
    final currentRequestId = ++_activeRequestId;

    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final result = await _performerService.getExecutionWorkspace(
        assignmentId: targetAssignmentId ?? _selectedAssignmentId,
      );

      if (!mounted || currentRequestId != _activeRequestId) return;

      setState(() {
        _workspace = result;
        _isLoading = false;
        if (result.activeAssignment != null) {
          _selectedAssignmentId = result.activeAssignment!.assignmentId;
          // Default inspected step to current active/pending step
          _inspectedStepId = result.currentStep?.stepId ?? result.stepProgress.firstOrNull?.stepId;
        }
      });
    } catch (e) {
      if (!mounted || currentRequestId != _activeRequestId) return;
      setState(() {
        _isLoading = false;
        _errorMessage = e.toString();
      });
    }
  }

  void _onSwitchAssignment(int assignmentId) {
    if (_selectedAssignmentId == assignmentId || _isActionInProgress) return;
    setState(() {
      _selectedAssignmentId = assignmentId;
    });
    _fetchWorkspace(targetAssignmentId: assignmentId);
  }

  Future<void> _handleStartExecution() async {
    final assignment = _workspace.activeAssignment;
    if (assignment == null || _isActionInProgress) return;

    final loc = AppLocalizations.of(context);

    // Strict Date-Gating guard
    if (!assignment.isExecutionUnlocked || !assignment.canStartExecution) {
      final reason = assignment.approvedExecutionDate != null
          ? loc.get('perf_err_execution_date_not_reached').replaceAll(':date', assignment.approvedExecutionDate!)
          : loc.get('perf_err_awaiting_admin_date_confirmation');
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(reason), backgroundColor: Colors.amber[900]),
      );
      return;
    }

    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(loc.get('perf_exec_start_ritual')),
        content: Text(loc.get('perf_confirm_accept_desc')),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(false),
            child: Text(loc.get('common_cancel')),
          ),
          ElevatedButton(
            onPressed: () => Navigator.of(ctx).pop(true),
            style: ElevatedButton.styleFrom(
              backgroundColor: AppTheme.primary,
              foregroundColor: Colors.white,
            ),
            child: Text(loc.get('perf_action_begin')),
          ),
        ],
      ),
    );

    if (confirm != true || !mounted) return;

    setState(() => _isActionInProgress = true);
    try {
      await _performerService.startExecution(assignment.assignmentId);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(loc.get('perf_msg_start_execution_success')),
            backgroundColor: AppTheme.primary,
          ),
        );
        _fetchWorkspace(targetAssignmentId: assignment.assignmentId);
      }
    } catch (e) {
      if (mounted) {
        final errorMsg = e is ApiException ? e.message : e.toString();
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(errorMsg), backgroundColor: Theme.of(context).colorScheme.error),
        );
      }
    } finally {
      if (mounted) setState(() => _isActionInProgress = false);
    }
  }

  Future<void> _handleStartStep(int stepId) async {
    final assignment = _workspace.activeAssignment;
    if (assignment == null || _isActionInProgress) return;

    final loc = AppLocalizations.of(context);
    setState(() => _isActionInProgress = true);
    try {
      final res = await _performerService.startStep(assignment.assignmentId, stepId);
      if (mounted) {
        final msg = res['message']?.toString() ?? loc.get('perf_msg_start_step_success');
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(msg), backgroundColor: AppTheme.primary),
        );
        _fetchWorkspace(targetAssignmentId: assignment.assignmentId);
      }
    } catch (e) {
      if (mounted) {
        final errorMsg = e is ApiException ? e.message : e.toString();
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(errorMsg), backgroundColor: Theme.of(context).colorScheme.error),
        );
      }
    } finally {
      if (mounted) setState(() => _isActionInProgress = false);
    }
  }

  Future<void> _handleCompleteStep(int stepId) async {
    final assignment = _workspace.activeAssignment;
    if (assignment == null || _isActionInProgress) return;

    final loc = AppLocalizations.of(context);
    final notesController = TextEditingController();

    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(loc.get('perf_exec_confirm_complete_title')),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(loc.get('perf_exec_confirm_complete_desc')),
            const SizedBox(height: 14),
            TextField(
              controller: notesController,
              maxLines: 2,
              decoration: InputDecoration(
                hintText: loc.get('perf_exec_notes_hint'),
                hintStyle: const TextStyle(fontSize: 12),
                border: const OutlineInputBorder(),
                contentPadding: const EdgeInsets.all(10),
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
              backgroundColor: AppTheme.primary,
              foregroundColor: Colors.white,
            ),
            child: Text(loc.get('perf_exec_complete_step')),
          ),
        ],
      ),
    );

    final notesText = notesController.text.trim();
    notesController.dispose();

    if (confirm != true || !mounted) return;

    setState(() => _isActionInProgress = true);
    try {
      final res = await _performerService.completeStep(
        assignment.assignmentId,
        stepId,
        notes: notesText,
      );
      if (mounted) {
        final msg = res['message']?.toString() ?? loc.get('perf_msg_complete_step_success');
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(msg),
            backgroundColor: AppTheme.primary,
          ),
        );
        _fetchWorkspace(targetAssignmentId: assignment.assignmentId);
      }
    } catch (e) {
      if (mounted) {
        final errorMsg = e is ApiException ? e.message : e.toString();
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(errorMsg), backgroundColor: Theme.of(context).colorScheme.error),
        );
      }
    } finally {
      if (mounted) setState(() => _isActionInProgress = false);
    }
  }

  Future<void> _handleSubmitForReview() async {
    final assignment = _workspace.activeAssignment;
    if (assignment == null || _isActionInProgress) return;

    final loc = AppLocalizations.of(context);
    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(loc.get('perf_exec_confirm_submit_title')),
        content: Text(loc.get('perf_exec_confirm_submit_desc')),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(false),
            child: Text(loc.get('common_cancel')),
          ),
          ElevatedButton(
            onPressed: () => Navigator.of(ctx).pop(true),
            style: ElevatedButton.styleFrom(
              backgroundColor: AppTheme.accentGold,
              foregroundColor: AppTheme.primaryDark,
            ),
            child: Text(loc.get('perf_exec_submit_review')),
          ),
        ],
      ),
    );

    if (confirm != true || !mounted) return;

    setState(() => _isActionInProgress = true);
    try {
      final res = await _performerService.submitExecutionForReview(assignment.assignmentId);
      if (mounted) {
        final msg = res['message']?.toString() ?? loc.get('perf_msg_submit_review_success');
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(msg),
            backgroundColor: AppTheme.primary,
          ),
        );
        _fetchWorkspace(targetAssignmentId: assignment.assignmentId);
      }
    } catch (e) {
      if (mounted) {
        final errorMsg = e is ApiException ? e.message : e.toString();
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(errorMsg), backgroundColor: Theme.of(context).colorScheme.error),
        );
      }
    } finally {
      if (mounted) setState(() => _isActionInProgress = false);
    }
  }

  Future<void> _handleDirectEvidenceUpload(
    RitualStepProgressModel step,
    PerformerAssignmentDetailsModel assignment,
  ) async {
    final loc = AppLocalizations.of(context);

    // Strict Date-Gating guard
    if (!assignment.isExecutionUnlocked) {
      final msg = assignment.approvedExecutionDate != null
          ? loc.get('perf_err_execution_date_not_reached').replaceAll(':date', assignment.approvedExecutionDate!)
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
        assignmentId: assignment.assignmentId,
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
          await _fetchWorkspace(targetAssignmentId: assignment.assignmentId);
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
        title: Text(loc.isAr ? 'إرفاق دليل جديد' : loc.get('perf_evidence_upload_title')),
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
                hintText: loc.get('perf_evidence_caption_hint'),
                border: const OutlineInputBorder(),
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, null),
            child: Text(loc.get('common_cancel')),
          ),
          ElevatedButton(
            onPressed: () => Navigator.pop(ctx, controller.text.trim()),
            style: ElevatedButton.styleFrom(
              backgroundColor: AppTheme.primary,
              foregroundColor: Colors.white,
            ),
            child: Text(loc.isAr ? 'رفع' : loc.get('common_confirm')),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final colorScheme = theme.colorScheme;

    return RefreshIndicator(
      onRefresh: () => _fetchWorkspace(),
      color: colorScheme.primary,
      child: _buildBody(loc, isDark, colorScheme),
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
              Text(
                loc.get('common_loading'),
                style: TextStyle(fontSize: 13, color: colorScheme.onSurfaceVariant),
              ),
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
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: colorScheme.error.withValues(alpha: 0.1),
                  shape: BoxShape.circle,
                ),
                child: Icon(Icons.cloud_off_rounded, size: 40, color: colorScheme.error),
              ),
              const SizedBox(height: 16),
              Text(
                loc.get('common_error_title'),
                style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
              ),
              const SizedBox(height: 8),
              Text(
                _errorMessage!,
                textAlign: TextAlign.center,
                style: TextStyle(fontSize: 12.5, color: colorScheme.onSurfaceVariant),
              ),
              const SizedBox(height: 18),
              ElevatedButton.icon(
                onPressed: () => _fetchWorkspace(),
                icon: const Icon(Icons.refresh_rounded, size: 16),
                label: Text(loc.get('common_retry')),
                style: ElevatedButton.styleFrom(
                  backgroundColor: colorScheme.primary,
                  foregroundColor: Colors.white,
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                  padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 11),
                ),
              ),
            ],
          ),
        ),
      );
    }

    if (!_workspace.hasEligible || _workspace.activeAssignment == null) {
      return Center(
        child: SingleChildScrollView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.all(32.0),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                padding: const EdgeInsets.all(18),
                decoration: BoxDecoration(
                  color: isDark ? colorScheme.surfaceContainerHighest : AppTheme.bgSubtle,
                  shape: BoxShape.circle,
                ),
                child: Icon(
                  Icons.route_outlined,
                  size: 46,
                  color: colorScheme.onSurfaceVariant.withValues(alpha: 0.6),
                ),
              ),
              const SizedBox(height: 16),
              Text(
                loc.get('perf_exec_no_assignments_title'),
                style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
                textAlign: TextAlign.center,
              ),
              const SizedBox(height: 8),
              Text(
                loc.get('perf_exec_no_assignments_desc'),
                style: TextStyle(
                  fontSize: 12.5,
                  color: colorScheme.onSurfaceVariant,
                  height: 1.35,
                ),
                textAlign: TextAlign.center,
              ),
              const SizedBox(height: 20),
              ElevatedButton.icon(
                onPressed: () => widget.onNavigateToTab?.call(1), // Tab 1: Assignments
                icon: const Icon(Icons.assignment_outlined, size: 16),
                label: Text(loc.get('perf_tab_assignments')),
                style: ElevatedButton.styleFrom(
                  backgroundColor: colorScheme.primary,
                  foregroundColor: Colors.white,
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                  padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 11),
                ),
              ),
            ],
          ),
        ),
      );
    }

    final activeAssignment = _workspace.activeAssignment!;
    final eligibleList = _workspace.eligibleAssignments;
    final stepProgress = _workspace.stepProgress;
    final currentStep = _workspace.currentStep;

    // Find inspected step (default to active step)
    final inspected = stepProgress.firstWhere(
      (s) => s.stepId == _inspectedStepId,
      orElse: () => currentStep ?? stepProgress.first,
    );

    final isUnderReview = activeAssignment.requestStatus == 'documentation_review';

    return SingleChildScrollView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          // 1. Multiple Active Assignments Selector (if > 1)
          if (eligibleList.length > 1) ...[
            _buildAssignmentSelector(eligibleList, loc, isDark, colorScheme),
            const SizedBox(height: 12),
          ],

          // 2. Active Assignment Hero & Progress Card
          _buildActiveAssignmentHero(activeAssignment, loc, isDark, colorScheme),
          if (activeAssignment.isAccepted && !activeAssignment.isExecutionUnlocked) ...[
            const SizedBox(height: 14),
            PerformerExecutionWaitingCard(
              approvedExecutionDate: activeAssignment.approvedExecutionDate,
              daysRemaining: activeAssignment.daysRemaining,
              executionWaitingReason: activeAssignment.executionWaitingReason,
              margin: EdgeInsets.zero,
            ),
          ],
          const SizedBox(height: 14),

          // 3. Four Canonical Ritual Stages Stepper
          _buildRitualStagesStepper(stepProgress, inspected.stepId, loc, isDark, colorScheme),
          const SizedBox(height: 14),

          // 4. Inspected Stage Workspace Card
          _buildInspectedStageWorkspace(
            inspected,
            activeAssignment,
            isUnderReview,
            loc,
            isDark,
            colorScheme,
          ),
          const SizedBox(height: 24),
        ],
      ),
    );
  }

  /// 1. Professional Assignment Selector when multiple tasks exist
  Widget _buildAssignmentSelector(
    List<PerformerEligibleAssignmentModel> eligibleList,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Icon(Icons.swap_horiz_rounded, size: 16, color: colorScheme.secondary),
            const SizedBox(width: 6),
            Text(
              loc.get('perf_exec_select_assignment'),
              style: TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.bold,
                color: colorScheme.onSurfaceVariant,
              ),
            ),
          ],
        ),
        const SizedBox(height: 8),
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          physics: const BouncingScrollPhysics(),
          child: Row(
            children: eligibleList.map((asg) {
              final isSelected = asg.assignmentId == _selectedAssignmentId;
              final statusColor = asg.isInProgress ? const Color(0xFF3B82F6) : AppTheme.accentGold;

              return Padding(
                padding: const EdgeInsetsDirectional.only(end: 8),
                child: InkWell(
                  onTap: () => _onSwitchAssignment(asg.assignmentId),
                  borderRadius: BorderRadius.circular(12),
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                    decoration: BoxDecoration(
                      color: isSelected
                          ? colorScheme.primary.withValues(alpha: 0.12)
                          : (isDark ? colorScheme.surface : Colors.white),
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(
                        color: isSelected ? colorScheme.primary : colorScheme.outlineVariant,
                        width: isSelected ? 1.5 : 1,
                      ),
                    ),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Container(
                          width: 8,
                          height: 8,
                          decoration: BoxDecoration(
                            color: statusColor,
                            shape: BoxShape.circle,
                          ),
                        ),
                        const SizedBox(width: 8),
                        Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Text(
                              asg.beneficiaryName,
                              style: TextStyle(
                                fontSize: 12.5,
                                fontWeight: isSelected ? FontWeight.bold : FontWeight.w600,
                                color: colorScheme.onSurface,
                              ),
                            ),
                            Text(
                              '#${asg.requestNumber}',
                              style: TextStyle(
                                fontSize: 10.5,
                                color: colorScheme.onSurfaceVariant,
                              ),
                              textDirection: TextDirection.ltr,
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                ),
              );
            }).toList(),
          ),
        ),
      ],
    );
  }

  /// 2. Active Assignment Hero & Progress Card
  Widget _buildActiveAssignmentHero(
    PerformerAssignmentDetailsModel assignment,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    final statusColor = assignment.isInProgress
        ? const Color(0xFF3B82F6)
        : (assignment.isAccepted ? AppTheme.accentGold : const Color(0xFF10B981));
    final statusLabel = PerformerFormatters.formatStatus(loc, assignment.assignmentStatus);
    final percent = _workspace.progressPercent;
    final condition = PerformerFormatters.formatCondition(loc, assignment.beneficiaryCondition);

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: isDark ? colorScheme.surface : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
          width: 1,
        ),
        boxShadow: [
          BoxShadow(
            color: colorScheme.shadow.withValues(alpha: 0.03),
            blurRadius: 10,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Top Row: Request Badge & Status Pill
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3.5),
                decoration: BoxDecoration(
                  color: colorScheme.primary.withValues(alpha: 0.08),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Text(
                  '${loc.get('perf_lbl_request')}: ${assignment.requestNumber}',
                  style: TextStyle(
                    fontSize: 11.5,
                    fontWeight: FontWeight.bold,
                    color: colorScheme.primary,
                  ),
                  textDirection: TextDirection.ltr,
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3.5),
                decoration: BoxDecoration(
                  color: statusColor.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(color: statusColor.withValues(alpha: 0.35), width: 0.9),
                ),
                child: Text(
                  statusLabel,
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color: statusColor,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),

          // Beneficiary Full Name
          Text(
            assignment.beneficiaryName,
            style: const TextStyle(
              fontSize: 17,
              fontWeight: FontWeight.bold,
              height: 1.25,
            ),
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
          ),

          // Condition Tag
          if (condition.isNotEmpty) ...[
            const SizedBox(height: 6),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2.5),
              decoration: BoxDecoration(
                color: colorScheme.secondary.withValues(alpha: 0.1),
                borderRadius: BorderRadius.circular(6),
              ),
              child: Text(
                condition,
                style: TextStyle(
                  fontSize: 11,
                  fontWeight: FontWeight.w600,
                  color: colorScheme.secondary,
                ),
              ),
            ),
          ],
          const SizedBox(height: 14),

          // Progress Bar Header
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                loc.get('perf_exec_progress'),
                style: TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.bold,
                  color: colorScheme.onSurfaceVariant,
                ),
              ),
              Text(
                '$percent%',
                style: TextStyle(
                  fontSize: 12.5,
                  fontWeight: FontWeight.bold,
                  color: colorScheme.primary,
                ),
              ),
            ],
          ),
          const SizedBox(height: 6),

          // Progress Indicator
          ClipRRect(
            borderRadius: BorderRadius.circular(6),
            child: LinearProgressIndicator(
              value: percent / 100.0,
              minHeight: 7,
              backgroundColor: isDark
                  ? colorScheme.surfaceContainerHighest
                  : colorScheme.primary.withValues(alpha: 0.1),
              valueColor: AlwaysStoppedAnimation<Color>(
                percent == 100 ? const Color(0xFF10B981) : AppTheme.accentGold,
              ),
            ),
          ),
        ],
      ),
    );
  }

  /// 3. Four Canonical Ritual Stages Stepper
  Widget _buildRitualStagesStepper(
    List<RitualStepProgressModel> steps,
    int inspectedStepId,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      decoration: BoxDecoration(
        color: isDark ? colorScheme.surface : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
          width: 1,
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            loc.get('perf_ritual_progress_title'),
            style: const TextStyle(
              fontSize: 13,
              fontWeight: FontWeight.bold,
            ),
          ),
          const SizedBox(height: 12),
          Row(
            children: steps.asMap().entries.map((entry) {
              final idx = entry.key;
              final step = entry.value;
              final isInspected = step.stepId == inspectedStepId;
              final isCompleted = step.isCompleted;
              final isActive = step.isActive;

              Color stepColor;
              IconData stepIcon;
              if (isCompleted) {
                stepColor = const Color(0xFF10B981);
                stepIcon = Icons.check_circle_rounded;
              } else if (isActive) {
                stepColor = AppTheme.accentGold;
                stepIcon = Icons.radio_button_checked_rounded;
              } else {
                stepColor = colorScheme.outlineVariant;
                stepIcon = Icons.radio_button_unchecked_rounded;
              }

              return Expanded(
                child: InkWell(
                  onTap: () => setState(() => _inspectedStepId = step.stepId),
                  borderRadius: BorderRadius.circular(10),
                  child: Container(
                    padding: const EdgeInsets.symmetric(vertical: 6, horizontal: 4),
                    decoration: BoxDecoration(
                      color: isInspected
                          ? colorScheme.primary.withValues(alpha: 0.08)
                          : Colors.transparent,
                      borderRadius: BorderRadius.circular(10),
                      border: isInspected
                          ? Border.all(color: colorScheme.primary.withValues(alpha: 0.4), width: 1.2)
                          : null,
                    ),
                    child: Column(
                      children: [
                        Icon(stepIcon, size: 22, color: stepColor),
                        const SizedBox(height: 4),
                        Text(
                          '${idx + 1}',
                          style: TextStyle(
                            fontSize: 11,
                            fontWeight: isInspected || isActive ? FontWeight.bold : FontWeight.w500,
                            color: isInspected ? colorScheme.primary : colorScheme.onSurface,
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          step.stepNameAr,
                          style: TextStyle(
                            fontSize: 9.5,
                            fontWeight: isInspected || isActive ? FontWeight.bold : FontWeight.normal,
                            color: isInspected ? colorScheme.primary : colorScheme.onSurfaceVariant,
                          ),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          textAlign: TextAlign.center,
                        ),
                      ],
                    ),
                  ),
                ),
              );
            }).toList(),
          ),
        ],
      ),
    );
  }

  /// 4. Inspected Stage Workspace Card
  Widget _buildInspectedStageWorkspace(
    RitualStepProgressModel step,
    PerformerAssignmentDetailsModel assignment,
    bool isUnderReview,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    Color badgeColor;
    String badgeText;
    if (step.isCompleted) {
      badgeColor = const Color(0xFF10B981);
      badgeText = loc.get('perf_exec_stage_completed_badge');
    } else if (step.isActive) {
      badgeColor = AppTheme.accentGold;
      badgeText = loc.get('perf_exec_stage_active_badge');
    } else {
      badgeColor = colorScheme.outlineVariant;
      badgeText = loc.get('perf_exec_stage_pending_badge');
    }

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: isDark ? colorScheme.surface : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
          width: 1,
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          // Stage Title & Status Badge
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Expanded(
                child: Text(
                  step.stepNameAr,
                  style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3),
                decoration: BoxDecoration(
                  color: badgeColor.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: badgeColor.withValues(alpha: 0.35), width: 0.8),
                ),
                child: Text(
                  badgeText,
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color: badgeColor,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),

          // Stage Description / Guidance
          if (step.stepDescription.isNotEmpty) ...[
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: isDark
                    ? colorScheme.surfaceContainerHighest.withValues(alpha: 0.4)
                    : AppTheme.bgSubtle,
                borderRadius: BorderRadius.circular(10),
                border: Border.all(
                  color: isDark ? AppTheme.darkBorderLight : AppTheme.borderLight,
                ),
              ),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Icon(Icons.info_outline_rounded, size: 16, color: colorScheme.secondary),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      step.stepDescription,
                      style: TextStyle(
                        fontSize: 12,
                        color: colorScheme.onSurfaceVariant,
                        height: 1.35,
                      ),
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 12),
          ],

          // Special Supplications Context (for Tawaf / Sa'i)
          if (assignment.specialSupplications != null &&
              assignment.specialSupplications!.trim().isNotEmpty) ...[
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: AppTheme.accentLight.withValues(alpha: isDark ? 0.08 : 0.8),
                borderRadius: BorderRadius.circular(10),
                border: Border.all(
                  color: AppTheme.accentGold.withValues(alpha: 0.3),
                  width: 1,
                ),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      const Icon(Icons.favorite_outline_rounded, size: 15, color: AppTheme.accent),
                      const SizedBox(width: 6),
                      Text(
                        loc.get('perf_supplications_lbl'),
                        style: const TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.bold,
                          color: AppTheme.accent,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 6),
                  Text(
                    assignment.specialSupplications!,
                    style: TextStyle(
                      fontSize: 12.5,
                      color: isDark ? AppTheme.darkTextMain : AppTheme.textMain,
                      height: 1.3,
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 12),
          ],

          // Timestamps Section
          if (step.startedAt != null || step.completedAt != null) ...[
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
              decoration: BoxDecoration(
                color: isDark ? colorScheme.surfaceContainerHighest.withValues(alpha: 0.3) : AppTheme.bgSubtle,
                borderRadius: BorderRadius.circular(10),
              ),
              child: Column(
                children: [
                  if (step.startedAt != null)
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Text(
                          loc.get('perf_exec_started_at'),
                          style: TextStyle(fontSize: 11.5, color: colorScheme.onSurfaceVariant),
                        ),
                        Text(
                          '${step.startedAt!.year}-${step.startedAt!.month.toString().padLeft(2, '0')}-${step.startedAt!.day.toString().padLeft(2, '0')} ${step.startedAt!.hour.toString().padLeft(2, '0')}:${step.startedAt!.minute.toString().padLeft(2, '0')}',
                          style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.bold),
                          textDirection: TextDirection.ltr,
                        ),
                      ],
                    ),
                  if (step.completedAt != null) ...[
                    const SizedBox(height: 6),
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Text(
                          loc.get('perf_exec_completed_at'),
                          style: TextStyle(fontSize: 11.5, color: colorScheme.onSurfaceVariant),
                        ),
                        Text(
                          '${step.completedAt!.year}-${step.completedAt!.month.toString().padLeft(2, '0')}-${step.completedAt!.day.toString().padLeft(2, '0')} ${step.completedAt!.hour.toString().padLeft(2, '0')}:${step.completedAt!.minute.toString().padLeft(2, '0')}',
                          style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.bold),
                          textDirection: TextDirection.ltr,
                        ),
                      ],
                    ),
                  ],
                ],
              ),
            ),
            const SizedBox(height: 12),
          ],

          // Performer Notes
          if (step.performerNotes != null && step.performerNotes!.isNotEmpty) ...[
            Text(
              loc.get('perf_exec_notes_lbl'),
              style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: colorScheme.onSurfaceVariant),
            ),
            const SizedBox(height: 4),
            Text(
              step.performerNotes!,
              style: const TextStyle(fontSize: 12),
            ),
            const SizedBox(height: 12),
          ],

          // Evidence Summary & Link to Evidence Tab
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Row(
                children: [
                  Icon(Icons.photo_library_outlined, size: 16, color: colorScheme.secondary),
                  const SizedBox(width: 6),
                  Text(
                    '${loc.get('perf_evidences_count')}: ${step.evidencesCount}',
                    style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: colorScheme.onSurfaceVariant),
                  ),
                ],
              ),
              TextButton.icon(
                onPressed: () {
                  if (widget.onNavigateToTabWithContext != null) {
                    widget.onNavigateToTabWithContext!(
                      3,
                      assignmentId: assignment.assignmentId,
                      stepOrder: step.stepOrder,
                    );
                  } else {
                    widget.onNavigateToTab?.call(3);
                  }
                },
                icon: const Icon(Icons.arrow_forward_rounded, size: 14),
                label: Text(loc.get('perf_exec_view_evidence'), style: const TextStyle(fontSize: 12)),
              ),
            ],
          ),
          const SizedBox(height: 14),

          // Direct Evidence Attachment for Active Stage
          if (step.isActive && !isUnderReview) ...[
            OutlinedButton.icon(
              key: const Key('perf_btn_attach_evidence'),
              onPressed: _isActionInProgress ? null : () => _handleDirectEvidenceUpload(step, assignment),
              icon: const Icon(Icons.add_a_photo_outlined, size: 18),
              label: Text(loc.isAr ? 'إرفاق دليل جديد' : loc.get('perf_evidence_upload_title')),
              style: OutlinedButton.styleFrom(
                foregroundColor: AppTheme.primary,
                side: const BorderSide(color: AppTheme.primary, width: 1.2),
                padding: const EdgeInsets.symmetric(vertical: 12),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
              ),
            ),
            const SizedBox(height: 10),
          ],

          // Action Button Area
          _buildActionButtonArea(step, assignment, isUnderReview, loc, colorScheme),
        ],
      ),
    );
  }

  /// 5. Contextual Action Buttons matching lifecycle
  Widget _buildActionButtonArea(
    RitualStepProgressModel step,
    PerformerAssignmentDetailsModel assignment,
    bool isUnderReview,
    AppLocalizations loc,
    ColorScheme colorScheme,
  ) {
    if (_isActionInProgress) {
      return const Center(
        child: Padding(
          padding: EdgeInsets.symmetric(vertical: 10),
          child: CircularProgressIndicator(),
        ),
      );
    }

    if (isUnderReview) {
      return Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: const Color(0xFF3B82F6).withValues(alpha: 0.1),
          borderRadius: BorderRadius.circular(10),
          border: Border.all(color: const Color(0xFF3B82F6).withValues(alpha: 0.3)),
        ),
        child: Row(
          children: [
            const Icon(Icons.hourglass_top_rounded, color: Color(0xFF3B82F6), size: 20),
            const SizedBox(width: 10),
            Expanded(
              child: Text(
                loc.get('perf_exec_under_review_desc'),
                style: const TextStyle(fontSize: 12, color: Color(0xFF1D4ED8)),
              ),
            ),
          ],
        ),
      );
    }

    // Case 1: All 4 steps are completed -> Submit for final review
    if (_workspace.allStepsCompleted) {
      return ElevatedButton.icon(
        onPressed: _handleSubmitForReview,
        icon: const Icon(Icons.send_rounded, size: 18),
        label: Text(loc.get('perf_exec_submit_review')),
        style: ElevatedButton.styleFrom(
          backgroundColor: AppTheme.accentGold,
          foregroundColor: AppTheme.primaryDark,
          padding: const EdgeInsets.symmetric(vertical: 13),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        ),
      );
    }

    // Case 2: Assignment is accepted but not yet started
    if (assignment.isAccepted) {
      if (!assignment.isExecutionUnlocked || !assignment.canStartExecution) {
        return ElevatedButton.icon(
          onPressed: null,
          icon: const Icon(Icons.lock_clock_outlined, size: 20),
          label: Text(loc.get('perf_waiting_for_execution_date')),
          style: ElevatedButton.styleFrom(
            padding: const EdgeInsets.symmetric(vertical: 13),
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
          ),
        );
      }
      return ElevatedButton.icon(
        onPressed: _handleStartExecution,
        icon: const Icon(Icons.play_arrow_rounded, size: 20),
        label: Text(loc.get('perf_exec_start_ritual')),
        style: ElevatedButton.styleFrom(
          backgroundColor: AppTheme.primary,
          foregroundColor: Colors.white,
          padding: const EdgeInsets.symmetric(vertical: 13),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        ),
      );
    }

    // Case 3: Step is active -> Complete Step button
    if (step.isActive) {
      return ElevatedButton.icon(
        onPressed: () => _handleCompleteStep(step.stepId),
        icon: const Icon(Icons.check_circle_outline_rounded, size: 18),
        label: Text(loc.get('perf_exec_complete_step')),
        style: ElevatedButton.styleFrom(
          backgroundColor: AppTheme.primary,
          foregroundColor: Colors.white,
          padding: const EdgeInsets.symmetric(vertical: 13),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        ),
      );
    }

    // Case 4: Step is pending
    if (step.isPending) {
      return OutlinedButton.icon(
        onPressed: () => _handleStartStep(step.stepId),
        icon: const Icon(Icons.play_circle_outline_rounded, size: 18),
        label: Text(loc.get('perf_exec_start_step')),
        style: OutlinedButton.styleFrom(
          foregroundColor: colorScheme.primary,
          side: BorderSide(color: colorScheme.primary.withValues(alpha: 0.4)),
          padding: const EdgeInsets.symmetric(vertical: 12),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        ),
      );
    }

    // Step already completed
    return OutlinedButton.icon(
      onPressed: null,
      icon: const Icon(Icons.verified_rounded, size: 18, color: Color(0xFF10B981)),
      label: Text(
        loc.get('perf_exec_stage_completed_badge'),
        style: const TextStyle(color: Color(0xFF10B981), fontWeight: FontWeight.bold),
      ),
      style: OutlinedButton.styleFrom(
        side: const BorderSide(color: Color(0xFF10B981)),
        padding: const EdgeInsets.symmetric(vertical: 12),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      ),
    );
  }
}
