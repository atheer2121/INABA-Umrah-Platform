import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../../core/errors/exceptions.dart';
import '../models/supervisor_assignment_models.dart';
import '../models/supervisor_review_models.dart';
import '../services/supervisor_service.dart';
import '../utils/supervisor_formatters.dart';
import '../widgets/supervisor_evidence_preview_dialog.dart';

/// Full-screen Field Assignment Details & Ritual Progress Inspection Workspace
class SupervisorAssignmentDetailsScreen extends StatefulWidget {
  final int assignmentId;
  final String requestNumber;

  const SupervisorAssignmentDetailsScreen({
    super.key,
    required this.assignmentId,
    required this.requestNumber,
  });

  @override
  State<SupervisorAssignmentDetailsScreen> createState() =>
      _SupervisorAssignmentDetailsScreenState();
}

class _SupervisorAssignmentDetailsScreenState
    extends State<SupervisorAssignmentDetailsScreen> {
  final SupervisorService _supervisorService = SupervisorService();

  bool _isLoading = true;
  String? _errorMessage;
  SupervisorAssignmentDetails? _details;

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
      final res = await _supervisorService.getAssignmentDetails(widget.assignmentId);
      if (!mounted) return;
      setState(() {
        _details = res;
        _isLoading = false;
      });
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _errorMessage = e.message;
        _isLoading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _errorMessage = e.toString();
        _isLoading = false;
      });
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
      case 'assigned':
      default:
        return const Color(0xFFD97706);
    }
  }

  String _getStatusLabel(String status, AppLocalizations loc) {
    switch (status.toLowerCase()) {
      case 'in_progress':
        return loc.get('in_progress');
      case 'accepted':
        return loc.get('status_accepted');
      case 'completed':
        return loc.get('status_completed');
      case 'declined':
        return loc.get('status_declined');
      case 'cancelled':
        return loc.get('status_cancelled');
      case 'assigned':
      default:
        return loc.get('status_assigned');
    }
  }

  Color _getStageColor(int stepOrder) {
    switch (stepOrder) {
      case 1:
        return const Color(0xFF0E4D34); // Ihram
      case 2:
        return const Color(0xFFD97706); // Tawaf
      case 3:
        return const Color(0xFF0284C7); // Sa'i
      case 4:
      default:
        return const Color(0xFF7C3AED); // Halq
    }
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final colorScheme = theme.colorScheme;

    return Scaffold(
      appBar: AppBar(
        title: Text(
          widget.requestNumber.isNotEmpty
              ? '${loc.get('assignment_details')}: ${widget.requestNumber}'
              : loc.get('assignment_details'),
          style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
        ),
        backgroundColor: colorScheme.surface,
        foregroundColor: colorScheme.onSurface,
        elevation: 0,
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh_rounded),
            tooltip: loc.get('retry'),
            onPressed: _loadDetails,
          ),
        ],
      ),
      body: _buildBody(context, loc, isDark, colorScheme),
    );
  }

  Widget _buildBody(
    BuildContext context,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    if (_isLoading) {
      return const Center(
        child: CircularProgressIndicator(color: AppTheme.accentGold),
      );
    }

    if (_errorMessage != null) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(Icons.error_outline_rounded, color: Colors.red, size: 52),
              const SizedBox(height: 12),
              Text(
                _errorMessage!,
                textAlign: TextAlign.center,
                style: const TextStyle(fontSize: 14),
              ),
              const SizedBox(height: 18),
              ElevatedButton.icon(
                style: ElevatedButton.styleFrom(
                  backgroundColor: AppTheme.primary,
                  foregroundColor: Colors.white,
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 12),
                ),
                onPressed: _loadDetails,
                icon: const Icon(Icons.refresh_rounded),
                label: Text(loc.get('retry')),
              ),
            ],
          ),
        ),
      );
    }

    final d = _details!;
    final statusColor = _getStatusColor(d.assignmentStatus);
    final statusLabel = _getStatusLabel(d.assignmentStatus, loc);

    return RefreshIndicator(
      color: AppTheme.accentGold,
      onRefresh: _loadDetails,
      child: SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // 1. Overview Header Banner
            _buildOverviewHeader(d, statusColor, statusLabel, loc, isDark, colorScheme),
            const SizedBox(height: 14),

            // 2. Overall Ritual Progress Bar
            _buildProgressSection(d, loc, isDark, colorScheme),
            const SizedBox(height: 14),

            // 3. Performer Information Card
            _buildPerformerCard(d.performer, loc, isDark, colorScheme),
            const SizedBox(height: 14),

            // 4. Beneficiary Context Card
            _buildBeneficiaryCard(d.beneficiary, loc, isDark, colorScheme),
            const SizedBox(height: 20),

            // 5. The Four Canonical Ritual Stages
            Text(
              loc.get('supervisor_canonical_stages_title'),
              style: const TextStyle(fontSize: 15, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 10),
            ...d.steps.map((step) => _buildStepCard(step, loc, isDark, colorScheme)),
            const SizedBox(height: 18),

            // 6. Evidence Summary & Supervisor Review Navigation Box
            _buildEvidenceReviewBox(d, loc, isDark, colorScheme),
            const SizedBox(height: 20),

            // 7. Operational Timeline
            if (d.timeline.isNotEmpty) ...[
              Text(
                loc.get('supervisor_timeline_title'),
                style: const TextStyle(fontSize: 15, fontWeight: FontWeight.bold),
              ),
              const SizedBox(height: 10),
              _buildTimelineSection(d.timeline, loc, isDark, colorScheme),
              const SizedBox(height: 24),
            ],
          ],
        ),
      ),
    );
  }

  Widget _buildOverviewHeader(
    SupervisorAssignmentDetails d,
    Color statusColor,
    String statusLabel,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF0F2E22) : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: colorScheme.outlineVariant.withAlpha(70)),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withAlpha(isDark ? 30 : 8),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                d.requestNumber,
                style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(
                  color: statusColor.withAlpha(25),
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(color: statusColor.withAlpha(90)),
                ),
                child: Text(
                  statusLabel,
                  style: TextStyle(
                    fontSize: 11.5,
                    fontWeight: FontWeight.bold,
                    color: statusColor,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Wrap(
            spacing: 14,
            runSpacing: 6,
            children: [
              Text(
                '${loc.get('admin_kpi_assignments')}: #${d.id}',
                style: TextStyle(fontSize: 12, color: colorScheme.onSurfaceVariant),
              ),
              if (d.assignedAt.isNotEmpty)
                Text(
                  '${loc.get('assigned_at')}: ${SupervisorFormatters.formatDate(loc, d.assignedAt)}',
                  style: TextStyle(fontSize: 12, color: colorScheme.onSurfaceVariant),
                ),
            ],
          ),
          if (d.preferredDate.isNotEmpty || d.approvedExecutionDate.isNotEmpty) ...[
            const SizedBox(height: 8),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
              decoration: BoxDecoration(
                color: isDark ? Colors.white.withAlpha(10) : Colors.grey.shade50,
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: colorScheme.outlineVariant.withAlpha(50)),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  if (d.preferredDate.isNotEmpty)
                    Padding(
                      padding: const EdgeInsets.symmetric(vertical: 2),
                      child: Row(
                        children: [
                          Icon(Icons.event_outlined, size: 14, color: colorScheme.primary),
                          const SizedBox(width: 6),
                          Text(
                            '${loc.get('admin_assign_col_preferred_date')}: ',
                            style: TextStyle(fontSize: 11.5, color: colorScheme.onSurfaceVariant),
                          ),
                          Text(
                            SupervisorFormatters.formatDate(loc, d.preferredDate),
                            style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.bold),
                          ),
                        ],
                      ),
                    ),
                  if (d.approvedExecutionDate.isNotEmpty)
                    Padding(
                      padding: const EdgeInsets.symmetric(vertical: 2),
                      child: Row(
                        children: [
                          const Icon(Icons.event_available_rounded, size: 14, color: AppTheme.accentGold),
                          const SizedBox(width: 6),
                          Text(
                            '${loc.get('perf_approved_execution_date')}: ',
                            style: TextStyle(fontSize: 11.5, color: colorScheme.onSurfaceVariant),
                          ),
                          Text(
                            SupervisorFormatters.formatDate(loc, d.approvedExecutionDate),
                            style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.bold, color: AppTheme.accentGold),
                          ),
                        ],
                      ),
                    ),
                ],
              ),
            ),
          ],
          if (d.reassignmentReason.isNotEmpty) ...[
            const SizedBox(height: 8),
            Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: Colors.red.withAlpha(15),
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: Colors.red.withAlpha(60)),
              ),
              child: Row(
                children: [
                  const Icon(Icons.info_outline_rounded, color: Colors.red, size: 16),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      '${loc.get('reassignment_reason')}: ${d.reassignmentReason}',
                      style: const TextStyle(fontSize: 11.5, color: Colors.red),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildProgressSection(
    SupervisorAssignmentDetails d,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    final m = d.metrics;
    final percentage = m.progressPercentage;

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF0F2E22) : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppTheme.accentGold.withAlpha(60)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                loc.get('supervisor_overall_progress'),
                style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13.5),
              ),
              Text(
                '$percentage% (${m.completedSteps}/${m.totalSteps})',
                style: const TextStyle(
                  fontWeight: FontWeight.bold,
                  fontSize: 13.5,
                  color: AppTheme.accentGold,
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          ClipRRect(
            borderRadius: BorderRadius.circular(8),
            child: LinearProgressIndicator(
              value: percentage / 100,
              minHeight: 10,
              backgroundColor: isDark ? Colors.white12 : Colors.grey.shade200,
              color: percentage >= 100 ? const Color(0xFF059669) : AppTheme.accentGold,
            ),
          ),
          if (m.pendingEvidences > 0) ...[
            const SizedBox(height: 8),
            Row(
              children: [
                const Icon(Icons.pending_actions_rounded, color: Color(0xFFD97706), size: 14),
                const SizedBox(width: 5),
                Text(
                  '${m.pendingEvidences} ${loc.get('supervisor_metric_pending_reviews')}',
                  style: const TextStyle(
                    fontSize: 11.5,
                    fontWeight: FontWeight.bold,
                    color: Color(0xFFD97706),
                  ),
                ),
              ],
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildPerformerCard(
    SupervisorPerformerSummary perf,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF0F2E22) : Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: colorScheme.outlineVariant.withAlpha(60)),
      ),
      child: Row(
        children: [
          Container(
            width: 44,
            height: 44,
            decoration: BoxDecoration(
              color: AppTheme.primary.withAlpha(35),
              shape: BoxShape.circle,
            ),
            child: ClipOval(
              child: (perf.avatarUrl != null && perf.avatarUrl!.isNotEmpty)
                  ? Image.network(
                      perf.avatarUrl!,
                      width: 44,
                      height: 44,
                      fit: BoxFit.cover,
                      errorBuilder: (context, error, stackTrace) => Center(
                        child: Text(
                          perf.fullName.isNotEmpty ? perf.fullName.characters.first.toUpperCase() : 'P',
                          style: const TextStyle(color: AppTheme.primary, fontWeight: FontWeight.bold, fontSize: 16),
                        ),
                      ),
                    )
                  : Center(
                      child: Text(
                        perf.fullName.isNotEmpty ? perf.fullName.characters.first.toUpperCase() : 'P',
                        style: const TextStyle(color: AppTheme.primary, fontWeight: FontWeight.bold, fontSize: 16),
                      ),
                    ),
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  perf.fullName,
                  style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13.5),
                ),
                const SizedBox(height: 2),
                Text(
                  '${loc.get('performer_name')} • ${perf.phoneNumber}',
                  style: TextStyle(fontSize: 11.5, color: colorScheme.onSurfaceVariant),
                ),
                if (perf.experienceYears > 0)
                  Text(
                    SupervisorFormatters.formatExperienceYears(loc, perf.experienceYears),
                    style: const TextStyle(fontSize: 11, color: AppTheme.accentGold),
                  ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildBeneficiaryCard(
    SupervisorBeneficiarySummary ben,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF0F2E22) : Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: colorScheme.outlineVariant.withAlpha(60)),
      ),
      child: Row(
        children: [
          Container(
            padding: const EdgeInsets.all(10),
            decoration: BoxDecoration(
              color: AppTheme.primary.withAlpha(20),
              shape: BoxShape.circle,
            ),
            child: const Icon(Icons.person_pin_rounded, color: AppTheme.primary, size: 20),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  ben.fullName,
                  style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13.5),
                ),
                const SizedBox(height: 2),
                Text(
                  '${loc.get('beneficiary_name')} • ${SupervisorFormatters.formatBeneficiaryCondition(loc, ben.conditionType)}',
                  style: TextStyle(fontSize: 11.5, color: colorScheme.onSurfaceVariant),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildStepCard(
    SupervisorRitualStepDetail step,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    final stageColor = _getStageColor(step.stepOrder);
    final stageName = loc.isAr ? step.stepNameAr : step.stepNameEn;
    final isCompleted = step.stepStatus == 'completed';
    final isActive = step.stepStatus == 'active';

    Color stepBadgeColor;
    String stepBadgeText;
    if (isCompleted) {
      stepBadgeColor = const Color(0xFF059669);
      stepBadgeText = loc.get('status_completed');
    } else if (isActive) {
      stepBadgeColor = const Color(0xFF0284C7);
      stepBadgeText = loc.get('in_progress');
    } else {
      stepBadgeColor = Colors.grey;
      stepBadgeText = loc.get('status_pending');
    }

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF0F2E22) : Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: isActive ? stageColor : colorScheme.outlineVariant.withAlpha(60),
          width: isActive ? 1.5 : 1,
        ),
      ),
      child: Theme(
        data: Theme.of(context).copyWith(dividerColor: Colors.transparent),
        child: ExpansionTile(
          initiallyExpanded: isActive || (isCompleted && step.stepOrder == 4),
          leading: Container(
            width: 34,
            height: 34,
            decoration: BoxDecoration(
              color: stageColor.withAlpha(25),
              shape: BoxShape.circle,
              border: Border.all(color: stageColor),
            ),
            child: Center(
              child: Text(
                '${step.stepOrder}',
                style: TextStyle(fontWeight: FontWeight.bold, color: stageColor),
              ),
            ),
          ),
          title: Text(
            stageName,
            style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13.5),
          ),
          subtitle: Text(
            stepBadgeText,
            style: TextStyle(fontSize: 11.5, color: stepBadgeColor, fontWeight: FontWeight.bold),
          ),
          trailing: Container(
            padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 3),
            decoration: BoxDecoration(
              color: colorScheme.surfaceContainerHighest,
              borderRadius: BorderRadius.circular(8),
            ),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                const Icon(Icons.attach_file_rounded, size: 14),
                const SizedBox(width: 3),
                Text(
                  '${step.evidences.length}',
                  style: const TextStyle(fontSize: 11, fontWeight: FontWeight.bold),
                ),
              ],
            ),
          ),
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Divider(height: 14),
                  if (step.startedAt.isNotEmpty)
                    Text(
                      '${loc.get('started_at')}: ${SupervisorFormatters.formatDateTime(loc, step.startedAt)}',
                      style: TextStyle(fontSize: 11.5, color: colorScheme.onSurfaceVariant),
                    ),
                  if (step.completedAt.isNotEmpty)
                    Text(
                      '${loc.get('completed_at')}: ${SupervisorFormatters.formatDateTime(loc, step.completedAt)}',
                      style: TextStyle(fontSize: 11.5, color: colorScheme.onSurfaceVariant),
                    ),
                  if (step.performerNotes.isNotEmpty) ...[
                    const SizedBox(height: 8),
                    Container(
                      padding: const EdgeInsets.all(10),
                      decoration: BoxDecoration(
                        color: isDark ? Colors.white10 : const Color(0xFFF8FAFC),
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: Text(
                        '${loc.get('performer_notes')}: "${step.performerNotes}"',
                        style: const TextStyle(fontSize: 12, fontStyle: FontStyle.italic),
                      ),
                    ),
                  ],
                  if (step.evidences.isNotEmpty) ...[
                    const SizedBox(height: 10),
                    Text(
                      loc.get('supervisor_attached_evidences'),
                      style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold),
                    ),
                    const SizedBox(height: 6),
                    Wrap(
                      spacing: 8,
                      runSpacing: 8,
                      children: step.evidences.map((ev) {
                        final isVer = ev.verificationStatus == 'verified';
                        final isPend = ev.verificationStatus == 'pending';
                        final statusLabel = switch (ev.verificationStatus.toLowerCase()) {
                          'verified' => loc.get('supervisor_status_verified'),
                          'rejected' => loc.get('supervisor_status_rejected'),
                          _ => loc.get('supervisor_status_pending'),
                        };

                        return ActionChip(
                          avatar: Icon(
                            ev.fileType == 'video'
                                ? Icons.videocam_rounded
                                : ev.fileType == 'audio'
                                    ? Icons.mic_rounded
                                    : Icons.image_rounded,
                            size: 14,
                            color: isVer
                                ? const Color(0xFF059669)
                                : isPend
                                    ? AppTheme.accentGold
                                    : Colors.red,
                          ),
                          label: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Text(
                                ev.fileType.toUpperCase(),
                                style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.bold),
                              ),
                              const SizedBox(width: 4),
                              Text(
                                '($statusLabel)',
                                style: TextStyle(
                                  fontSize: 10,
                                  fontWeight: FontWeight.w600,
                                  color: isVer
                                      ? const Color(0xFF059669)
                                      : isPend
                                          ? (isDark ? AppTheme.accentGold : const Color(0xFFB45309))
                                          : Colors.red,
                                ),
                              ),
                            ],
                          ),
                          onPressed: () => _previewStepEvidence(step, ev),
                          backgroundColor: isDark
                              ? const Color(0xFF07291B)
                              : const Color(0xFFF1F5F9),
                          side: BorderSide(
                            color: isPend ? AppTheme.accentGold.withAlpha(120) : Colors.transparent,
                            width: 1,
                          ),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                        );
                      }).toList(),
                    ),
                  ],
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildEvidenceReviewBox(
    SupervisorAssignmentDetails d,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    final m = d.metrics;

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF0F2E22) : const Color(0xFFF0FDF4),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppTheme.primary.withAlpha(60)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(Icons.fact_check_rounded, color: AppTheme.accentGold, size: 22),
              const SizedBox(width: 8),
              Text(
                loc.get('supervisor_review_summary_title'),
                style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceAround,
            children: [
              _buildReviewStat(loc.get('total'), m.totalEvidences.toString(), Colors.grey.shade700),
              _buildReviewStat(loc.get('verified'), m.verifiedEvidences.toString(), const Color(0xFF059669)),
              _buildReviewStat(loc.get('pending'), m.pendingEvidences.toString(), const Color(0xFFD97706)),
              _buildReviewStat(loc.get('rejected'), m.rejectedEvidences.toString(), const Color(0xFFDC2626)),
            ],
          ),
          const SizedBox(height: 14),
          SizedBox(
            width: double.infinity,
            child: ElevatedButton.icon(
              style: ElevatedButton.styleFrom(
                backgroundColor: AppTheme.primary,
                foregroundColor: Colors.white,
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                padding: const EdgeInsets.symmetric(vertical: 12),
              ),
              onPressed: () => _openPendingEvidenceReview(loc),
              icon: const Icon(Icons.rate_review_rounded, size: 16),
              label: Text(loc.get('supervisor_open_reviews_action')),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildReviewStat(String label, String value, Color color) {
    return Column(
      children: [
        Text(
          value,
          style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold, color: color),
        ),
        Text(
          label,
          style: const TextStyle(fontSize: 11, color: Colors.grey),
        ),
      ],
    );
  }

  Widget _buildTimelineSection(
    List<SupervisorTimelineEvent> timeline,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF0F2E22) : Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: colorScheme.outlineVariant.withAlpha(60)),
      ),
      child: Column(
        children: timeline.map((event) {
          final title = loc.isAr ? event.titleAr : event.titleEn;
          return Padding(
            padding: const EdgeInsets.symmetric(vertical: 6),
            child: Row(
              children: [
                const Icon(Icons.radio_button_checked, size: 14, color: AppTheme.accentGold),
                const SizedBox(width: 10),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(title, style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600)),
                      Text(
                        '${event.actor} • ${SupervisorFormatters.formatDateTime(loc, event.timestamp)}',
                        style: TextStyle(fontSize: 10.5, color: colorScheme.onSurfaceVariant),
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

  void _previewStepEvidence(SupervisorRitualStepDetail step, SupervisorStepEvidenceItem ev) {
    final d = _details;
    if (d == null) return;

    final reviewItem = SupervisorReviewEvidenceItem(
      id: ev.id,
      evidenceId: ev.id,
      stepProgressId: ev.stepProgressId,
      assignmentId: d.id,
      requestId: d.requestId,
      requestNumber: d.requestNumber,
      requestStatus: d.assignmentStatus,
      beneficiaryName: d.beneficiary.fullName,
      performer: SupervisorReviewPerformer(
        id: d.performer.id,
        fullName: d.performer.fullName,
        phone: d.performer.phoneNumber,
        avatarUrl: d.performer.avatarUrl,
      ),
      stepId: step.stepId,
      stepOrder: step.stepOrder,
      stageKey: switch (step.stepOrder) { 1 => 'ihram', 2 => 'tawaf', 3 => 'sai', 4 => 'halq', _ => 'step_${step.stepOrder}' },
      stepNameAr: step.stepNameAr,
      stepNameEn: step.stepNameEn,
      stepStatus: step.stepStatus,
      supervisorVerifiedAt: step.supervisorVerifiedAt,
      fileType: ev.fileType,
      caption: ev.caption,
      capturedAt: ev.capturedAt,
      uploadedAt: ev.uploadedAt,
      verificationStatus: ev.verificationStatus,
      verifiedAt: '',
      verifierName: '',
      rejectionNotes: '',
      previewUrl: ev.fileUrl,
      canVerify: ev.verificationStatus == 'pending',
      canReject: ev.verificationStatus == 'pending',
    );

    SupervisorEvidencePreviewDialog.show(
      context,
      item: reviewItem,
      service: _supervisorService,
      onDecisionSubmitted: (isVerified, notes) {
        _loadDetails();
      },
    );
  }

  void _openPendingEvidenceReview(AppLocalizations loc) {
    final d = _details;
    if (d == null) return;

    // Find first pending evidence or first evidence
    for (final step in d.steps) {
      for (final ev in step.evidences) {
        if (ev.verificationStatus == 'pending') {
          _previewStepEvidence(step, ev);
          return;
        }
      }
    }

    if (d.steps.isNotEmpty && d.steps.any((s) => s.evidences.isNotEmpty)) {
      final firstStep = d.steps.firstWhere((s) => s.evidences.isNotEmpty);
      _previewStepEvidence(firstStep, firstStep.evidences.first);
      return;
    }

    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(loc.get('supervisor_no_pending_reviews')),
        behavior: SnackBarBehavior.floating,
      ),
    );
  }
}