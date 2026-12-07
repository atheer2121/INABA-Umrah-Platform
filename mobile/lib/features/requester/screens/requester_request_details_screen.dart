import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../../core/constants/status_constants.dart';
import '../../../core/widgets/common_states.dart';
import '../models/requester_request_details_model.dart';
import '../services/requester_service.dart';
import '../utils/requester_certificate_helper.dart';
import '../utils/requester_formatters.dart';
import '../widgets/requester_evidence_sheet.dart';
import '../widgets/requester_status_badge.dart';

/// Full Request Details Screen for Requester (Phase M2.3)
///
/// Backed exclusively by GET /api/v1/requester/request-details.php?id={requestId}
/// Renders:
/// 1. Header with back button, request number, canonical status badge, created date
/// 2. Needs Update alert banner (when current_status == 'needs_update')
/// 3. Beneficiary details card
/// 4. Request specifications (proxy reason, preferred period, special supplications)
/// 5. Exactly 4 Umrah execution stages (Ihram, Tawaf, Sa'i, Halq/Taqsir)
/// 6. Lifecycle history timeline
/// 7. Supporting documents metadata (no download/file_path per Website parity)
/// 8. Safe Performer assignment summary (if assigned)
/// 9. Escrow payment status summary (if present)
/// 10. Digital certificate summary (if issued)
/// 11. Read-only cancellation policy notice
class RequesterRequestDetailsScreen extends StatefulWidget {
  final int requestId;

  const RequesterRequestDetailsScreen({
    super.key,
    required this.requestId,
  });

  @override
  State<RequesterRequestDetailsScreen> createState() => _RequesterRequestDetailsScreenState();
}

class _RequesterRequestDetailsScreenState extends State<RequesterRequestDetailsScreen> {
  final RequesterService _requesterService = RequesterService();
  final ScrollController _scrollController = ScrollController();
  final GlobalKey _paymentSectionKey = GlobalKey();

  late Future<RequesterRequestDetailsModel> _detailsFuture;
  bool _isSubmittingPayment = false;
  String _selectedPaymentMethod = 'card_simulation';

  @override
  void initState() {
    super.initState();
    _loadDetails();
  }

  @override
  void dispose() {
    _scrollController.dispose();
    super.dispose();
  }

  void _loadDetails() {
    _detailsFuture = _requesterService.getRequestDetails(widget.requestId);
  }

  void _scrollToPaymentSection() {
    final keyContext = _paymentSectionKey.currentContext;
    if (keyContext != null) {
      Scrollable.ensureVisible(
        keyContext,
        duration: const Duration(milliseconds: 500),
        curve: Curves.easeInOut,
      );
    }
  }

  Future<void> _refresh() async {
    setState(() {
      _loadDetails();
    });
    try {
      await _detailsFuture;
    } catch (_) {}
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;

    return Scaffold(
      backgroundColor: colorScheme.surfaceContainerLowest,
      appBar: AppBar(
        title: Text(
          loc.get('req_details_title'),
          style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 17),
        ),
        centerTitle: true,
        backgroundColor: colorScheme.surface,
        elevation: 0,
        scrolledUnderElevation: 1,
      ),
      body: FutureBuilder<RequesterRequestDetailsModel>(
        future: _detailsFuture,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const InabaLoadingWidget();
          }

          if (snapshot.hasError) {
            return InabaErrorWidget.fromError(
              error: snapshot.error,
              onRetry: () {
                setState(() {
                  _loadDetails();
                });
              },
            );
          }

          final details = snapshot.data;
          if (details == null) {
            return InabaEmptyWidget(
              title: loc.get('no_requests_found'),
              icon: Icons.receipt_long_outlined,
            );
          }

          return RefreshIndicator(
            onRefresh: _refresh,
            color: colorScheme.primary,
            child: Center(
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 640),
                child: ListView(
                  controller: _scrollController,
                  padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
                  children: [
                    // 1. Top Identity Card
                    _buildTopHeaderCard(context, details.request, loc, colorScheme),
                    const SizedBox(height: 14),

                    // 2. Status Banners (Needs Update / Approved Payment Action)
                    if (details.request.currentStatus == 'needs_update') ...[
                      _buildNeedsUpdateBanner(context, details, loc, colorScheme),
                      const SizedBox(height: 14),
                    ] else if (details.request.currentStatus == 'approved' &&
                        details.paymentEligibility.isEligible &&
                        details.payment == null) ...[
                      _buildApprovedPaymentBanner(context, details, loc, colorScheme),
                      const SizedBox(height: 14),
                    ],

                    // 3. Beneficiary Card
                    _buildBeneficiaryCard(context, details.request, loc, colorScheme),
                    const SizedBox(height: 14),

                    // 4. Request Info Card
                    _buildRequestInfoCard(context, details.request, loc, colorScheme),
                    const SizedBox(height: 14),

                    // 5. Four Umrah Stages (with Real Evidence Viewer)
                    _buildExecutionProgressCard(
                      context,
                      details.stepProgress,
                      details.evidences,
                      loc,
                      colorScheme,
                    ),
                    const SizedBox(height: 14),

                    // 6. Assignment Summary (if present)
                    if (details.assignment != null) ...[
                      _buildAssignmentCard(context, details.assignment!, loc, colorScheme),
                      const SizedBox(height: 14),
                    ],

                    // 7. Payment Section (Interactive Payment when eligible, or Escrow Status Summary when paid/pending)
                    if (details.paymentEligibility.isEligible || details.payment != null) ...[
                      _buildPaymentSection(context, details, loc, colorScheme),
                      const SizedBox(height: 14),
                    ],

                    // 8. Official Completion Certificate (View, Download, Print)
                    _buildCertificateCard(context, details, loc, colorScheme),
                    const SizedBox(height: 14),

                    // 9. Supporting Documents Metadata
                    if (details.documents.isNotEmpty) ...[
                      _buildDocumentsCard(context, details.documents, loc, colorScheme),
                      const SizedBox(height: 14),
                    ],

                    // 10. Status History Timeline
                    if (details.history.isNotEmpty) ...[
                      _buildHistoryTimelineCard(context, details.history, loc, colorScheme),
                      const SizedBox(height: 14),
                    ],

                    // 11. Cancellation Eligibility Notice
                    if (details.cancellationPolicy.canCancel) ...[
                      _buildCancellationNotice(context, details.cancellationPolicy, loc, colorScheme),
                      const SizedBox(height: 14),
                    ],

                    const SizedBox(height: 24),
                  ],
                ),
              ),
            ),
          );
        },
      ),
    );
  }

  // 1. Header Card
  Widget _buildTopHeaderCard(
    BuildContext context,
    RequestCoreModel req,
    AppLocalizations loc,
    ColorScheme colorScheme,
  ) {
    final displayDate = RequesterFormatters.formatDate(req.createdAt, includeTime: true);

    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: colorScheme.surface,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: colorScheme.outlineVariant, width: 1),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      loc.get('label_request_number'),
                      style: TextStyle(
                        fontSize: 12,
                        color: colorScheme.onSurfaceVariant,
                      ),
                    ),
                    const SizedBox(height: 4),
                    SelectableText(
                      req.requestNumber,
                      style: TextStyle(
                        fontSize: 18,
                        fontWeight: FontWeight.bold,
                        color: colorScheme.primary,
                        letterSpacing: 0.5,
                      ),
                    ),
                  ],
                ),
              ),
              RequesterStatusBadge(statusCode: req.currentStatus),
            ],
          ),
          if (displayDate.isNotEmpty) ...[
            const SizedBox(height: 12),
            Row(
              children: [
                Icon(Icons.calendar_today_outlined, size: 14, color: colorScheme.onSurfaceVariant),
                const SizedBox(width: 6),
                Text(
                  '${loc.get('label_created_at')}: $displayDate',
                  style: TextStyle(
                    fontSize: 12,
                    color: colorScheme.onSurfaceVariant,
                  ),
                ),
              ],
            ),
          ],
        ],
      ),
    );
  }

  // 2. Needs Update Banner
  Widget _buildNeedsUpdateBanner(
    BuildContext context,
    RequesterRequestDetailsModel details,
    AppLocalizations loc,
    ColorScheme colorScheme,
  ) {
    // Find latest supervisor guidance from history notes if present
    String guidanceNote = '';
    for (final h in details.history.reversed) {
      final n = h.notes?.trim();
      if (n != null && n.isNotEmpty) {
        guidanceNote = n;
        break;
      }
    }

    final isDark = Theme.of(context).brightness == Brightness.dark;
    final warningColor = isDark ? const Color(0xFFFB923C) : const Color(0xFFC2410C);

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: warningColor.withValues(alpha: isDark ? 0.15 : 0.08),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: warningColor.withValues(alpha: 0.4), width: 1.2),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(Icons.warning_amber_rounded, color: warningColor, size: 22),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  loc.get('banner_needs_update_title'),
                  style: TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.bold,
                    color: warningColor,
                  ),
                ),
              ),
            ],
          ),
          if (guidanceNote.isNotEmpty) ...[
            const SizedBox(height: 8),
            Text(
              guidanceNote,
              style: TextStyle(
                fontSize: 13,
                color: colorScheme.onSurface,
                height: 1.4,
              ),
            ),
          ],
          const SizedBox(height: 10),
          Row(
            children: [
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(
                  color: warningColor.withValues(alpha: 0.2),
                  borderRadius: BorderRadius.circular(6),
                ),
                child: Text(
                  loc.get('banner_needs_update_action'),
                  style: TextStyle(
                    fontSize: 11.5,
                    fontWeight: FontWeight.w600,
                    color: warningColor,
                  ),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  // 3. Beneficiary Card
  Widget _buildBeneficiaryCard(
    BuildContext context,
    RequestCoreModel req,
    AppLocalizations loc,
    ColorScheme colorScheme,
  ) {
    final conditionLabel = RequesterFormatters.formatCondition(req.beneficiaryCondition, loc);
    final relationshipLabel = RequesterFormatters.formatRelationship(req.relationshipToBeneficiary, loc);

    return _buildSectionContainer(
      colorScheme: colorScheme,
      title: loc.get('section_beneficiary'),
      icon: Icons.person_rounded,
      children: [
        _buildDetailRow(
          loc.get('beneficiary_label'),
          req.beneficiaryName.isNotEmpty ? req.beneficiaryName : '-',
          colorScheme,
          isBold: true,
        ),
        if (conditionLabel.isNotEmpty)
          _buildDetailRow(loc.get('label_beneficiary_condition'), conditionLabel, colorScheme),
        if (relationshipLabel.isNotEmpty)
          _buildDetailRow(loc.get('label_relationship'), relationshipLabel, colorScheme),
        if (req.beneficiaryCountry.isNotEmpty)
          _buildDetailRow(loc.get('label_country'), req.beneficiaryCountry, colorScheme),
        if (req.beneficiaryCity != null && req.beneficiaryCity!.isNotEmpty)
          _buildDetailRow(loc.get('label_city'), req.beneficiaryCity!, colorScheme),
      ],
    );
  }

  // 4. Request Info Card
  Widget _buildRequestInfoCard(
    BuildContext context,
    RequestCoreModel req,
    AppLocalizations loc,
    ColorScheme colorScheme,
  ) {
    final periodLabel = RequesterFormatters.formatPeriod(req.preferredPeriod, loc);
    final supplications = req.specialSupplications?.trim();

    return _buildSectionContainer(
      colorScheme: colorScheme,
      title: loc.get('section_request_info'),
      icon: Icons.info_outline_rounded,
      children: [
        if (periodLabel.isNotEmpty)
          _buildDetailRow(loc.get('label_preferred_period'), periodLabel, colorScheme),
        if (req.proxyReason.trim().isNotEmpty)
          _buildDetailRow(loc.get('label_proxy_reason'), req.proxyReason.trim(), colorScheme),
        if (supplications != null && supplications.isNotEmpty)
          _buildDetailRow(
            loc.get('label_special_supplications'),
            supplications,
            colorScheme,
            isMultiLine: true,
          ),
      ],
    );
  }

  // 5. Exactly 4 Umrah Execution Stages
  Widget _buildExecutionProgressCard(
    BuildContext context,
    List<RequestStepProgressModel> steps,
    List<RequestEvidenceModel> evidences,
    AppLocalizations loc,
    ColorScheme colorScheme,
  ) {
    // Map existing steps by step_order (1 to 4)
    final Map<int, RequestStepProgressModel> stepMap = {
      for (final s in steps) s.stepOrder: s,
    };

    return _buildSectionContainer(
      colorScheme: colorScheme,
      title: loc.get('section_execution'),
      icon: Icons.track_changes_rounded,
      children: [
        for (int order = 1; order <= 4; order++) ...[
          _buildStepRow(order, stepMap[order], evidences, loc, colorScheme),
          if (order < 4) const SizedBox(height: 12),
        ],
      ],
    );
  }

  Widget _buildStepRow(
    int order,
    RequestStepProgressModel? step,
    List<RequestEvidenceModel> evidences,
    AppLocalizations loc,
    ColorScheme colorScheme,
  ) {
    final stage = UmrahExecutionStage.fromOrder(order);
    final stageName = stage.localizedName(loc);
    final isSupervisorApproved = step?.isSupervisorApproved ?? false;
    final isCompleted = step?.isCompleted ?? false;
    final isActive = step?.isActive ?? false;

    Color stepColor;
    IconData stepIcon;
    String statusText;

    if (isSupervisorApproved) {
      stepColor = const Color(0xFF0E4D34);
      stepIcon = Icons.verified_rounded;
      statusText = loc.isAr ? 'معتمدة من الإشراف' : 'Supervisor Approved';
    } else if (isCompleted) {
      stepColor = const Color(0xFFD97706);
      stepIcon = Icons.hourglass_top_rounded;
      statusText = loc.isAr ? 'مكتملة — قيد المراجعة' : 'Completed — Under Review';
    } else if (isActive) {
      stepColor = const Color(0xFF1D4ED8);
      stepIcon = Icons.autorenew_rounded;
      statusText = loc.get('step_status_active');
    } else {
      stepColor = colorScheme.onSurfaceVariant.withValues(alpha: 0.5);
      stepIcon = Icons.radio_button_unchecked_rounded;
      statusText = loc.get('step_status_pending');
    }

    final completedAtStr = RequesterFormatters.formatDate(step?.completedAt, includeTime: true);

    // Relational evidence association
    final stepEvidences = evidences.where((e) => e.stepProgressId == step?.id).toList();
    final verifiedEvidences = stepEvidences.where((e) => e.verificationStatus == 'verified').toList();
    final hasActionableEvidence = isSupervisorApproved && verifiedEvidences.isNotEmpty;

    return Container(
      decoration: BoxDecoration(
        color: colorScheme.surfaceContainerLowest,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: isSupervisorApproved
              ? const Color(0xFF0E4D34).withValues(alpha: 0.35)
              : isActive
                  ? colorScheme.primary
                  : colorScheme.outlineVariant.withValues(alpha: 0.6),
          width: isActive ? 1.5 : 1,
        ),
      ),
      clipBehavior: Clip.antiAlias,
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: (isSupervisorApproved || isCompleted)
              ? () => RequesterEvidenceSheet.show(
                    context,
                    stageOrder: order,
                    stageName: stageName,
                    step: step,
                    evidences: stepEvidences,
                  )
              : null,
          child: Padding(
            padding: const EdgeInsets.all(14),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Container(
                      padding: const EdgeInsets.all(6),
                      decoration: BoxDecoration(
                        color: stepColor.withValues(alpha: 0.12),
                        shape: BoxShape.circle,
                      ),
                      child: Icon(stepIcon, color: stepColor, size: 18),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Expanded(
                                child: Text(
                                  '$order. $stageName',
                                  style: TextStyle(
                                    fontSize: 13.5,
                                    fontWeight: FontWeight.bold,
                                    color: colorScheme.onSurface,
                                  ),
                                  maxLines: 2,
                                  overflow: TextOverflow.ellipsis,
                                ),
                              ),
                              const SizedBox(width: 8),
                              Container(
                                padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2.5),
                                decoration: BoxDecoration(
                                  color: stepColor.withValues(alpha: 0.1),
                                  borderRadius: BorderRadius.circular(6),
                                ),
                                child: Text(
                                  statusText,
                                  style: TextStyle(
                                    fontSize: 11,
                                    fontWeight: FontWeight.bold,
                                    color: stepColor,
                                  ),
                                ),
                              ),
                            ],
                          ),
                          if (completedAtStr.isNotEmpty) ...[
                            const SizedBox(height: 4),
                            Row(
                              children: [
                                Icon(Icons.schedule, size: 12, color: colorScheme.onSurfaceVariant),
                                const SizedBox(width: 4),
                                Expanded(
                                  child: Text(
                                    completedAtStr,
                                    style: TextStyle(
                                      fontSize: 11,
                                      color: colorScheme.onSurfaceVariant,
                                    ),
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                  ),
                                ),
                              ],
                            ),
                          ],
                        ],
                      ),
                    ),
                  ],
                ),

                // Evidence Availability Row
                if (isSupervisorApproved) ...[
                  const SizedBox(height: 10),
                  const Divider(height: 1),
                  const SizedBox(height: 8),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Expanded(
                        child: Row(
                          children: [
                            Icon(
                              hasActionableEvidence ? Icons.camera_alt_outlined : Icons.info_outline,
                              size: 15,
                              color: hasActionableEvidence ? const Color(0xFF0E4D34) : colorScheme.onSurfaceVariant,
                            ),
                            const SizedBox(width: 6),
                            Expanded(
                              child: Text(
                                hasActionableEvidence
                                    ? (loc.isAr
                                        ? 'أدلة موثقة معتمدة (${verifiedEvidences.length})'
                                        : 'Verified Evidence (${verifiedEvidences.length})')
                                    : (loc.isAr ? 'تم اعتماد المرحلة (لا توجد وسائط مرفقة)' : 'Approved (No media attached)'),
                                style: TextStyle(
                                  fontSize: 11.5,
                                  fontWeight: hasActionableEvidence ? FontWeight.bold : FontWeight.normal,
                                  color: hasActionableEvidence ? const Color(0xFF0E4D34) : colorScheme.onSurfaceVariant,
                                ),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(width: 8),
                      if (hasActionableEvidence)
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                          decoration: BoxDecoration(
                            color: const Color(0xFF0E4D34).withValues(alpha: 0.08),
                            borderRadius: BorderRadius.circular(6),
                            border: Border.all(color: const Color(0xFF0E4D34).withValues(alpha: 0.3)),
                          ),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Text(
                                loc.isAr ? 'عرض الأدلة' : 'View Media',
                                style: const TextStyle(
                                  fontSize: 11,
                                  fontWeight: FontWeight.bold,
                                  color: Color(0xFF0E4D34),
                                ),
                              ),
                              const SizedBox(width: 4),
                              const Icon(Icons.chevron_left_rounded, size: 14, color: Color(0xFF0E4D34)),
                            ],
                          ),
                        ),
                    ],
                  ),
                ] else if (isCompleted) ...[
                  const SizedBox(height: 10),
                  const Divider(height: 1),
                  const SizedBox(height: 8),
                  Row(
                    children: [
                      const Text('⏳', style: TextStyle(fontSize: 13)),
                      const SizedBox(width: 6),
                      Expanded(
                        child: Text(
                          loc.isAr
                              ? 'تم رفع الأدلة وهي قيد المراجعة الإشرافية'
                              : 'Evidence submitted, awaiting supervisory review',
                          style: const TextStyle(
                            fontSize: 11,
                            color: Color(0xFF92400E),
                            fontWeight: FontWeight.w500,
                          ),
                        ),
                      ),
                      const Icon(Icons.chevron_left_rounded, size: 14, color: Color(0xFF92400E)),
                    ],
                  ),
                ],
              ],
            ),
          ),
        ),
      ),
    );
  }

  // 6. Assignment Summary Card
  Widget _buildAssignmentCard(
    BuildContext context,
    RequestAssignmentSummaryModel assignment,
    AppLocalizations loc,
    ColorScheme colorScheme,
  ) {
    final status = AssignmentStatus.fromCode(assignment.assignmentStatus);
    final statusLabel = status.localizedName(loc);
    final assignedAtStr = RequesterFormatters.formatDate(assignment.assignedAt, includeTime: true);
    final completedAtStr = RequesterFormatters.formatDate(assignment.completedAt, includeTime: true);

    return _buildSectionContainer(
      colorScheme: colorScheme,
      title: loc.get('section_assignment'),
      icon: Icons.person_pin_rounded,
      children: [
        _buildDetailRow(loc.get('label_verification_status'), statusLabel, colorScheme),
        if (assignedAtStr.isNotEmpty)
          _buildDetailRow(loc.get('label_created_at'), assignedAtStr, colorScheme),
        if (completedAtStr.isNotEmpty)
          _buildDetailRow(loc.get('step_status_completed'), completedAtStr, colorScheme),
      ],
    );
  }

  // 2b. Approved Status Payment Banner (Immediate Attention CTA)
  Widget _buildApprovedPaymentBanner(
    BuildContext context,
    RequesterRequestDetailsModel details,
    AppLocalizations loc,
    ColorScheme colorScheme,
  ) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final amount = details.paymentEligibility.amount ?? '1500.00';
    final currency = details.paymentEligibility.currency ?? 'SAR';

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF162A20) : const Color(0xFFE8F5EF),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: isDark ? const Color(0xFF28543E) : const Color(0xFFA3D7BE),
          width: 1.2,
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: isDark ? const Color(0xFF234433) : const Color(0xFFD1EBE0),
                  shape: BoxShape.circle,
                ),
                child: const Icon(
                  Icons.verified_outlined,
                  color: Color(0xFF0E4D34),
                  size: 22,
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      loc.get('req_pay_status_banner_approved'),
                      style: TextStyle(
                        fontSize: 13.5,
                        fontWeight: FontWeight.bold,
                        color: isDark ? AppTheme.darkTextMain : const Color(0xFF0E4D34),
                        height: 1.4,
                      ),
                    ),
                    const SizedBox(height: 6),
                    Text(
                      '${loc.get('req_pay_payable_amount')}: $amount $currency',
                      style: TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w700,
                        color: isDark ? AppTheme.accentGold : const Color(0xFF854D0E),
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          ElevatedButton.icon(
            style: ElevatedButton.styleFrom(
              backgroundColor: const Color(0xFF0E4D34),
              foregroundColor: Colors.white,
              padding: const EdgeInsets.symmetric(vertical: 12),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
              elevation: 0,
            ),
            icon: const Icon(Icons.payment_rounded, size: 18),
            label: Text(
              loc.get('req_btn_proceed_to_payment'),
              style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13.5),
            ),
            onPressed: _scrollToPaymentSection,
          ),
        ],
      ),
    );
  }

  // 7. Payment Section: Either Active Payment Interface (when eligible) or Escrow Status Summary (when paid/pending)
  Widget _buildPaymentSection(
    BuildContext context,
    RequesterRequestDetailsModel details,
    AppLocalizations loc,
    ColorScheme colorScheme,
  ) {
    if (details.payment != null) {
      return _buildPaidSummaryCard(context, details.payment!, loc, colorScheme);
    }

    final isDark = Theme.of(context).brightness == Brightness.dark;
    final amount = details.paymentEligibility.amount ?? '1500.00';
    final currency = details.paymentEligibility.currency ?? 'SAR';

    return Container(
      key: _paymentSectionKey,
      decoration: BoxDecoration(
        color: colorScheme.surface,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: const Color(0xFFC59B27).withValues(alpha: isDark ? 0.4 : 0.6),
          width: 1.5,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.25 : 0.04),
            blurRadius: 12,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      padding: const EdgeInsets.all(18),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          // Header Row
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: const Color(0xFFC59B27).withValues(alpha: 0.15),
                  shape: BoxShape.circle,
                ),
                child: const Icon(
                  Icons.account_balance_wallet_rounded,
                  color: Color(0xFFC59B27),
                  size: 22,
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      loc.get('req_pay_title'),
                      style: TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.bold,
                        color: isDark ? AppTheme.accentGold : const Color(0xFF0E4D34),
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      loc.get('req_pay_subtitle'),
                      style: TextStyle(
                        fontSize: 11.5,
                        color: colorScheme.onSurfaceVariant,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),

          const SizedBox(height: 16),

          // Authoritative Payable Amount Display
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
            decoration: BoxDecoration(
              color: isDark ? const Color(0xFF1E2824) : const Color(0xFFF8FAF9),
              borderRadius: BorderRadius.circular(12),
              border: Border.all(
                color: isDark ? const Color(0xFF2D3A35) : const Color(0xFFDEE6E2),
                width: 1,
              ),
            ),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      loc.get('req_pay_payable_amount'),
                      style: TextStyle(
                        fontSize: 12,
                        color: colorScheme.onSurfaceVariant,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      '$amount $currency',
                      style: TextStyle(
                        fontSize: 22,
                        fontWeight: FontWeight.w900,
                        color: isDark ? const Color(0xFF7DE1B5) : const Color(0xFF0E4D34),
                        letterSpacing: 0.5,
                      ),
                    ),
                  ],
                ),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                  decoration: BoxDecoration(
                    color: const Color(0xFF0E4D34).withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(20),
                    border: Border.all(
                      color: const Color(0xFF0E4D34).withValues(alpha: 0.3),
                    ),
                  ),
                  child: const Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(Icons.shield_rounded, size: 14, color: Color(0xFF0E4D34)),
                      SizedBox(width: 4),
                      Text(
                        'Escrow',
                        style: TextStyle(
                          fontSize: 11.5,
                          fontWeight: FontWeight.bold,
                          color: Color(0xFF0E4D34),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),

          const SizedBox(height: 12),

          // Escrow Policy Notice Box
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: isDark
                  ? const Color(0xFF261D0C)
                  : const Color(0xFFFFFBEB),
              borderRadius: BorderRadius.circular(10),
              border: Border.all(
                color: const Color(0xFFF59E0B).withValues(alpha: 0.3),
              ),
            ),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text('🛡️', style: TextStyle(fontSize: 16)),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    loc.get('req_pay_escrow_badge_desc'),
                    style: TextStyle(
                      fontSize: 11.5,
                      color: isDark ? const Color(0xFFFDE68A) : const Color(0xFF92400E),
                      height: 1.45,
                    ),
                  ),
                ),
              ],
            ),
          ),

          const SizedBox(height: 16),

          // Payment Methods Selector
          Text(
            loc.get('req_pay_choose_method'),
            style: TextStyle(
              fontSize: 13,
              fontWeight: FontWeight.bold,
              color: colorScheme.onSurface,
            ),
          ),
          const SizedBox(height: 8),

          // Option 1: Card Simulation (Active & Primary)
          RadioGroup<String>(
            groupValue: _selectedPaymentMethod,
            onChanged: (val) {
              if (!_isSubmittingPayment && val != null) {
                setState(() => _selectedPaymentMethod = val);
              }
            },
            child: InkWell(
              onTap: _isSubmittingPayment
                  ? null
                  : () {
                      setState(() {
                        _selectedPaymentMethod = 'card_simulation';
                      });
                    },
              borderRadius: BorderRadius.circular(12),
              child: Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: _selectedPaymentMethod == 'card_simulation'
                      ? (isDark ? const Color(0xFF1E352B) : const Color(0xFFEBF7F2))
                      : (isDark ? colorScheme.surface : const Color(0xFFFBFBFB)),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(
                    color: _selectedPaymentMethod == 'card_simulation'
                        ? const Color(0xFF0E4D34)
                        : colorScheme.outlineVariant,
                    width: _selectedPaymentMethod == 'card_simulation' ? 1.5 : 1.0,
                  ),
                ),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Radio<String>(
                      value: 'card_simulation',
                      activeColor: Color(0xFF0E4D34),
                      materialTapTargetSize: MaterialTapTargetSize.shrinkWrap,
                      visualDensity: VisualDensity.compact,
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              Text(
                                loc.get('payment_method_card_simulation'),
                                style: TextStyle(
                                  fontSize: 13,
                                  fontWeight: FontWeight.bold,
                                  color: colorScheme.onSurface,
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 4),
                          Text(
                            loc.get('req_pay_card_simulation_desc'),
                            style: TextStyle(
                              fontSize: 11,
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
            ),
          ),

          const SizedBox(height: 8),

          // Option 2: Bank Transfer (Preserved accurate system state: unconfigured in backend)
          Opacity(
            opacity: 0.65,
            child: IgnorePointer(
              child: RadioGroup<String>(
                groupValue: _selectedPaymentMethod,
                onChanged: (_) {}, // Disabled: bank transfer is unavailable and cannot be selected
                child: Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: isDark ? colorScheme.surface : const Color(0xFFFBFBFB),
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: colorScheme.outlineVariant, width: 1.0),
                  ),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Radio<String>(
                        value: 'bank_transfer',
                        materialTapTargetSize: MaterialTapTargetSize.shrinkWrap,
                        visualDensity: VisualDensity.compact,
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                Text(
                                  loc.get('payment_method_bank_transfer'),
                                  style: TextStyle(
                                    fontSize: 13,
                                    fontWeight: FontWeight.bold,
                                    color: colorScheme.onSurface,
                                  ),
                                ),
                                const SizedBox(width: 6),
                                Container(
                                  padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                  decoration: BoxDecoration(
                                    color: Colors.amber.shade900.withValues(alpha: 0.1),
                                    borderRadius: BorderRadius.circular(4),
                                  ),
                                  child: Text(
                                    loc.get('req_pay_bank_unavailable_lbl'),
                                    style: TextStyle(
                                      fontSize: 10,
                                      fontWeight: FontWeight.bold,
                                      color: Colors.amber.shade900,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                            const SizedBox(height: 4),
                            Text(
                              loc.get('req_pay_bank_unconfigured_desc'),
                              style: TextStyle(
                                fontSize: 11,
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
              ),
            ),
          ),

          const SizedBox(height: 18),

          // Submission Action Button
          ElevatedButton(
            style: ElevatedButton.styleFrom(
              backgroundColor: const Color(0xFF0E4D34),
              foregroundColor: Colors.white,
              padding: const EdgeInsets.symmetric(vertical: 14),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
              elevation: 0,
            ),
            onPressed: _isSubmittingPayment
                ? null
                : () => _handlePaymentSubmit(details.request.id, loc),
            child: _isSubmittingPayment
                ? Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Text(
                        loc.get('req_pay_submitting'),
                        style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13.5),
                      ),
                    ],
                  )
                : Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      const Icon(Icons.lock_outline_rounded, size: 18, color: Color(0xFFC59B27)),
                      const SizedBox(width: 8),
                      Text(
                        loc.get('req_pay_btn_confirm'),
                        style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14),
                      ),
                    ],
                  ),
          ),
        ],
      ),
    );
  }

  // 7b. Paid / Pending Escrow Summary Card
  Widget _buildPaidSummaryCard(
    BuildContext context,
    RequestPaymentSummaryModel payment,
    AppLocalizations loc,
    ColorScheme colorScheme,
  ) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final status = PaymentStatus.fromCode(payment.paymentStatus);
    final statusLabel = status.localizedName(loc);
    final paidAtStr = RequesterFormatters.formatDate(payment.paidAt, includeTime: true);
    final isEscrowHeld = payment.paymentStatus == 'paid_held_in_escrow';
    final isPending = payment.paymentStatus == 'pending';

    return Container(
      decoration: BoxDecoration(
        color: colorScheme.surface,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: isEscrowHeld
              ? const Color(0xFF0E4D34).withValues(alpha: isDark ? 0.4 : 0.25)
              : (isPending
                  ? Colors.amber.shade700.withValues(alpha: 0.3)
                  : colorScheme.outlineVariant),
          width: 1,
        ),
      ),
      padding: const EdgeInsets.all(18),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Expanded(
                child: Row(
                  children: [
                    Icon(
                      Icons.account_balance_wallet_outlined,
                      color: isEscrowHeld ? const Color(0xFF0E4D34) : colorScheme.primary,
                      size: 20,
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        loc.get('section_payment'),
                        style: TextStyle(
                          fontSize: 15,
                          fontWeight: FontWeight.bold,
                          color: colorScheme.onSurface,
                        ),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(
                  color: isEscrowHeld
                      ? (isDark ? const Color(0xFF16382B) : const Color(0xFFE8F7F0))
                      : (isPending
                          ? (isDark ? const Color(0xFF38260D) : const Color(0xFFFEF3C7))
                          : colorScheme.surfaceContainerHighest),
                  borderRadius: BorderRadius.circular(20),
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(isEscrowHeld ? '🛡️' : (isPending ? '⏳' : '✓')),
                    const SizedBox(width: 4),
                    Text(
                      statusLabel,
                      style: TextStyle(
                        fontSize: 11.5,
                        fontWeight: FontWeight.bold,
                        color: isEscrowHeld
                            ? (isDark ? const Color(0xFF7DE1B5) : const Color(0xFF0E4D34))
                            : (isPending
                                ? (isDark ? const Color(0xFFFDE68A) : const Color(0xFF92400E))
                                : colorScheme.onSurface),
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),

          if (payment.amount.isNotEmpty && payment.amount != '0.00')
            _buildDetailRow(
              loc.get('label_amount'),
              '${payment.amount} ${payment.currency}',
              colorScheme,
              isBold: true,
            ),
          if (payment.transactionReference.isNotEmpty)
            _buildDetailRow(
              loc.isAr ? 'مرجع المعاملة' : 'Transaction Ref',
              payment.transactionReference,
              colorScheme,
            ),
          if (payment.paymentMethod.isNotEmpty)
            _buildDetailRow(
              loc.get('req_pay_choose_method'),
              payment.paymentMethod == 'card_simulation'
                  ? loc.get('payment_method_card_simulation')
                  : (payment.paymentMethod == 'bank_transfer'
                      ? loc.get('payment_method_bank_transfer')
                      : payment.paymentMethod),
              colorScheme,
            ),
          if (paidAtStr.isNotEmpty)
            _buildDetailRow(
              loc.get('label_created_at'),
              paidAtStr,
              colorScheme,
            ),

          if (isEscrowHeld) ...[
            const SizedBox(height: 10),
            Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: isDark ? const Color(0xFF142820) : const Color(0xFFEDF8F3),
                borderRadius: BorderRadius.circular(8),
                border: Border.all(
                  color: const Color(0xFF0E4D34).withValues(alpha: 0.15),
                ),
              ),
              child: Row(
                children: [
                  const Text('🛡️', style: TextStyle(fontSize: 14)),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      loc.get('req_pay_escrow_guarantee_notice'),
                      style: TextStyle(
                        fontSize: 11,
                        color: isDark ? const Color(0xFF9FDBC2) : const Color(0xFF0E4D34),
                        height: 1.4,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ] else if (isPending) ...[
            const SizedBox(height: 10),
            Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: isDark ? const Color(0xFF261D0C) : const Color(0xFFFFFBEB),
                borderRadius: BorderRadius.circular(8),
                border: Border.all(
                  color: Colors.amber.shade700.withValues(alpha: 0.2),
                ),
              ),
              child: Row(
                children: [
                  const Text('⏳', style: TextStyle(fontSize: 14)),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      loc.get('req_pay_pending_admin_notice'),
                      style: TextStyle(
                        fontSize: 11,
                        color: isDark ? const Color(0xFFFDE68A) : const Color(0xFF92400E),
                        height: 1.4,
                      ),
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

  // Payment Execution Handler
  Future<void> _handlePaymentSubmit(int requestId, AppLocalizations loc) async {
    if (_isSubmittingPayment) return;

    setState(() {
      _isSubmittingPayment = true;
    });

    try {
      final response = await _requesterService.initiatePayment(
        requestId: requestId,
        paymentMethod: _selectedPaymentMethod,
      );

      if (!mounted) return;

      if (response['success'] == true) {
        final message = (response['message'] as String?) ??
            loc.get('req_pay_success_title');

        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Row(
              children: [
                const Icon(Icons.check_circle_outline, color: Colors.white, size: 20),
                const SizedBox(width: 8),
                Expanded(child: Text(message)),
              ],
            ),
            backgroundColor: const Color(0xFF0E4D34),
            behavior: SnackBarBehavior.floating,
            duration: const Duration(seconds: 4),
          ),
        );

        // Server-authoritative refresh
        await _refresh();
      } else {
        final errorMsg = (response['message'] as String?) ??
            loc.get('unknown_error');
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Row(
              children: [
                const Icon(Icons.error_outline, color: Colors.white, size: 20),
                const SizedBox(width: 8),
                Expanded(child: Text(errorMsg)),
              ],
            ),
            backgroundColor: Colors.red.shade800,
            behavior: SnackBarBehavior.floating,
          ),
        );
      }
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(e.toString()),
          backgroundColor: Colors.red.shade800,
          behavior: SnackBarBehavior.floating,
        ),
      );
    } finally {
      if (mounted) {
        setState(() {
          _isSubmittingPayment = false;
        });
      }
    }
  }

  // 8. Completion Certificate Section (View, Download, Print)
  Widget _buildCertificateCard(
    BuildContext context,
    RequesterRequestDetailsModel details,
    AppLocalizations loc,
    ColorScheme colorScheme,
  ) {
    final cert = details.certificate;
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final isCompleted = details.request.currentStatus == 'completed';

    // State 1: Genuine Certified Certificate Issued
    if (cert != null) {
      final issuedDate = RequesterFormatters.formatDate(cert.issuedAt, includeTime: true);

      return Container(
        width: double.infinity,
        decoration: BoxDecoration(
          color: isDark ? const Color(0xFF1B251F) : const Color(0xFFFAF6EB),
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: const Color(0xFFC59B27), width: 1.5),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withValues(alpha: isDark ? 0.25 : 0.05),
              blurRadius: 10,
              offset: const Offset(0, 3),
            ),
          ],
        ),
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // Top Badge & Title
            Row(
              children: [
                Container(
                  padding: const EdgeInsets.all(8),
                  decoration: BoxDecoration(
                    color: const Color(0xFFC59B27).withValues(alpha: 0.15),
                    shape: BoxShape.circle,
                  ),
                  child: const Icon(Icons.card_membership_rounded, color: Color(0xFFC59B27), size: 24),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        loc.isAr ? 'شهادة إتمام العمرة المعتمدة' : 'Official Completion Certificate',
                        style: TextStyle(
                          fontSize: 15,
                          fontWeight: FontWeight.bold,
                          color: isDark ? AppTheme.accentGold : const Color(0xFF0E4D34),
                        ),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                      const SizedBox(height: 2),
                      Row(
                        children: [
                          Flexible(
                            child: SelectableText(
                              cert.certificateNumber,
                              style: const TextStyle(
                                fontSize: 13,
                                fontWeight: FontWeight.bold,
                                fontFamily: 'monospace',
                                color: Color(0xFF854D0E),
                              ),
                            ),
                          ),
                          IconButton(
                            icon: const Icon(Icons.copy_rounded, size: 15, color: Color(0xFF854D0E)),
                            padding: const EdgeInsets.symmetric(horizontal: 4),
                            constraints: const BoxConstraints(),
                            tooltip: loc.isAr ? 'نسخ رقم الشهادة' : 'Copy Certificate Number',
                            onPressed: () {
                              Clipboard.setData(ClipboardData(text: cert.certificateNumber));
                              ScaffoldMessenger.of(context).showSnackBar(
                                SnackBar(
                                  content: Text(loc.isAr ? 'تم نسخ رقم الشهادة' : 'Certificate number copied'),
                                  duration: const Duration(seconds: 2),
                                ),
                              );
                            },
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 6),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                    color: const Color(0xFF0E4D34),
                    borderRadius: BorderRadius.circular(6),
                  ),
                  child: Text(
                    loc.isAr ? 'معتمدة ✓' : 'Verified ✓',
                    style: const TextStyle(
                      fontSize: 10.5,
                      fontWeight: FontWeight.bold,
                      color: Colors.white,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),

            // Reassuring Text
            Text(
              loc.isAr
                  ? 'تم إتمام وتوثيق كافة مناسك العمرة بالإنابة عن المستفيد (${details.request.beneficiaryName}) وتدقيق المسوغات بنجاح.'
                  : 'Umrah rituals have been fully completed on behalf of (${details.request.beneficiaryName}) with official verification.',
              style: TextStyle(
                fontSize: 12.5,
                color: isDark ? Colors.white70 : const Color(0xFF5A4016),
                height: 1.5,
              ),
            ),
            const SizedBox(height: 10),

            // Verification Hash Box with Copy Action
            if (cert.verificationHashQr.isNotEmpty) ...[
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                decoration: BoxDecoration(
                  color: isDark ? const Color(0xFF14241C) : const Color(0xFFF7F3E6),
                  borderRadius: BorderRadius.circular(8),
                  border: Border.all(color: const Color(0xFFC59B27).withValues(alpha: 0.3)),
                ),
                child: Row(
                  children: [
                    const Icon(Icons.vpn_key_outlined, size: 14, color: Color(0xFF854D0E)),
                    const SizedBox(width: 6),
                    Expanded(
                      child: Text(
                        '${loc.isAr ? "رمز التحقق" : "Token"}: ${cert.verificationHashQr}',
                        style: const TextStyle(
                          fontSize: 10.5,
                          fontFamily: 'monospace',
                          color: Color(0xFF854D0E),
                        ),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                    IconButton(
                      icon: const Icon(Icons.copy_rounded, size: 14, color: Color(0xFF854D0E)),
                      padding: EdgeInsets.zero,
                      constraints: const BoxConstraints(),
                      tooltip: loc.isAr ? 'نسخ رمز التحقق الرقمي' : 'Copy Hash',
                      onPressed: () {
                        Clipboard.setData(ClipboardData(text: cert.verificationHashQr));
                        ScaffoldMessenger.of(context).showSnackBar(
                          SnackBar(
                            content: Text(loc.isAr
                                ? 'تم نسخ رمز التحقق الرقمي بنجاح'
                                : 'Verification hash copied to clipboard'),
                            duration: const Duration(seconds: 2),
                          ),
                        );
                      },
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 10),
            ],

            if (issuedDate.isNotEmpty) ...[
              Row(
                children: [
                  Icon(Icons.calendar_today_outlined, size: 13, color: colorScheme.onSurfaceVariant),
                  const SizedBox(width: 6),
                  Text(
                    '${loc.get('label_issued_at')}: $issuedDate',
                    style: TextStyle(fontSize: 11.5, color: colorScheme.onSurfaceVariant),
                  ),
                ],
              ),
              const SizedBox(height: 14),
            ],

            const Divider(height: 1),
            const SizedBox(height: 12),

            // 3 Official Actions (View, Download, Print)
            Row(
              children: [
                Expanded(
                  child: OutlinedButton.icon(
                    style: OutlinedButton.styleFrom(
                      padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 8),
                      side: BorderSide(color: const Color(0xFFC59B27).withValues(alpha: 0.6)),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                    ),
                    icon: const Icon(Icons.remove_red_eye_outlined, size: 16, color: Color(0xFF854D0E)),
                    label: Text(
                      loc.isAr ? 'عرض' : 'View',
                      style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: Color(0xFF854D0E)),
                    ),
                    onPressed: () => RequesterCertificateHelper.viewCertificate(
                      context: context,
                      requestId: details.request.id,
                      certificate: cert,
                      beneficiaryName: details.request.beneficiaryName,
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: OutlinedButton.icon(
                    style: OutlinedButton.styleFrom(
                      padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 8),
                      side: BorderSide(color: const Color(0xFFC59B27).withValues(alpha: 0.6)),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                    ),
                    icon: const Icon(Icons.download_rounded, size: 16, color: Color(0xFF854D0E)),
                    label: Text(
                      loc.isAr ? 'تنزيل PDF' : 'Download',
                      style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: Color(0xFF854D0E)),
                    ),
                    onPressed: () => RequesterCertificateHelper.downloadCertificate(
                      context: context,
                      requestId: details.request.id,
                      certificateNumber: cert.certificateNumber,
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: ElevatedButton.icon(
                    style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF0E4D34),
                      foregroundColor: Colors.white,
                      padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 8),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                      elevation: 0,
                    ),
                    icon: const Icon(Icons.print_rounded, size: 16),
                    label: Text(
                      loc.isAr ? 'طباعة' : 'Print',
                      style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold),
                    ),
                    onPressed: () => RequesterCertificateHelper.printCertificate(
                      context: context,
                      requestId: details.request.id,
                      certificateNumber: cert.certificateNumber,
                    ),
                  ),
                ),
              ],
            ),
          ],
        ),
      );
    }

    // State 2: Request Completed but Certificate Pending Issuance
    if (isCompleted) {
      return Container(
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: isDark ? const Color(0xFF261D0C) : const Color(0xFFFEF3C7),
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: const Color(0xFFF59E0B).withValues(alpha: 0.5)),
        ),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text('📜', style: TextStyle(fontSize: 24)),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    loc.isAr ? 'شهادة إتمام العمرة — قيد الإصدار' : 'Certificate Pending Issuance',
                    style: TextStyle(
                      fontSize: 14,
                      fontWeight: FontWeight.bold,
                      color: isDark ? const Color(0xFFFDE68A) : const Color(0xFF92400E),
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    loc.isAr
                        ? 'الطلب مكتمل بنجاح، وشهادة الإتمام الرقمية الرسمية قيد الإعداد والإصدار من قبل إدارة المنصة.'
                        : 'Umrah completed successfully. The official completion certificate is undergoing final platform issuance.',
                    style: TextStyle(
                      fontSize: 12,
                      color: isDark ? const Color(0xFFFDE68A).withValues(alpha: 0.9) : const Color(0xFF78350F),
                      height: 1.5,
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      );
    }

    // State 3: Request Not Yet Completed
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: colorScheme.surfaceContainerHighest.withValues(alpha: 0.25),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: colorScheme.outlineVariant.withValues(alpha: 0.6)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(Icons.card_membership_outlined, color: colorScheme.onSurfaceVariant, size: 24),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  loc.get('section_certificate'),
                  style: TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.bold,
                    color: colorScheme.onSurface,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  loc.isAr
                      ? 'تصدر شهادة الإتمام وتتاح للمستفيد فور اكتمال كافة مناسك العمرة واعتمادها نهائياً.'
                      : 'The official completion certificate will be issued upon completion and verification of all Umrah rituals.',
                  style: TextStyle(
                    fontSize: 12,
                    color: colorScheme.onSurfaceVariant,
                    height: 1.5,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  // 9. Supporting Documents Metadata Card
  Widget _buildDocumentsCard(
    BuildContext context,
    List<RequestDocumentModel> documents,
    AppLocalizations loc,
    ColorScheme colorScheme,
  ) {
    return _buildSectionContainer(
      colorScheme: colorScheme,
      title: loc.get('section_documents'),
      icon: Icons.folder_shared_outlined,
      children: [
        for (int i = 0; i < documents.length; i++) ...[
          _buildDocumentItem(documents[i], loc, colorScheme),
          if (i < documents.length - 1) const SizedBox(height: 10),
        ],
      ],
    );
  }

  Widget _buildDocumentItem(
    RequestDocumentModel doc,
    AppLocalizations loc,
    ColorScheme colorScheme,
  ) {
    final typeLabel = RequesterFormatters.formatDocumentType(doc.documentType, loc);
    final statusLabel = RequesterFormatters.formatDocumentStatus(doc.verificationStatus, loc);
    final sizeLabel = RequesterFormatters.formatFileSizeKb(doc.fileSizeKb);
    final uploadedDate = RequesterFormatters.formatDate(doc.uploadedAt);

    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: colorScheme.surfaceContainerLowest,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: colorScheme.outlineVariant.withValues(alpha: 0.6)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(Icons.description_outlined, size: 24, color: colorScheme.primary),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  typeLabel,
                  style: TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.bold,
                    color: colorScheme.onSurface,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  doc.originalFilename,
                  style: TextStyle(
                    fontSize: 11.5,
                    color: colorScheme.onSurfaceVariant,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
                const SizedBox(height: 6),
                Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                      decoration: BoxDecoration(
                        color: colorScheme.primary.withValues(alpha: 0.08),
                        borderRadius: BorderRadius.circular(4),
                      ),
                      child: Text(
                        statusLabel,
                        style: TextStyle(
                          fontSize: 10.5,
                          fontWeight: FontWeight.w600,
                          color: colorScheme.primary,
                        ),
                      ),
                    ),
                    if (sizeLabel.isNotEmpty) ...[
                      const SizedBox(width: 8),
                      Text(sizeLabel, style: TextStyle(fontSize: 11, color: colorScheme.onSurfaceVariant)),
                    ],
                    if (uploadedDate.isNotEmpty) ...[
                      const SizedBox(width: 8),
                      Text('•', style: TextStyle(color: colorScheme.outlineVariant)),
                      const SizedBox(width: 8),
                      Text(uploadedDate, style: TextStyle(fontSize: 11, color: colorScheme.onSurfaceVariant)),
                    ],
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  // 10. Status History Timeline Card
  Widget _buildHistoryTimelineCard(
    BuildContext context,
    List<RequestHistoryItemModel> history,
    AppLocalizations loc,
    ColorScheme colorScheme,
  ) {
    return _buildSectionContainer(
      colorScheme: colorScheme,
      title: loc.get('section_history'),
      icon: Icons.history_rounded,
      children: [
        for (int i = 0; i < history.length; i++) ...[
          _buildTimelineItem(history[i], i == history.length - 1, loc, colorScheme),
        ],
      ],
    );
  }

  Widget _buildTimelineItem(
    RequestHistoryItemModel item,
    bool isLast,
    AppLocalizations loc,
    ColorScheme colorScheme,
  ) {
    final status = UmrahRequestStatus.fromCode(item.toStatus);
    final statusLabel = status.localizedName(loc);
    final dateStr = RequesterFormatters.formatDate(item.createdAt, includeTime: true);
    final noteText = item.notes?.trim();

    return IntrinsicHeight(
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Timeline indicator
          Column(
            children: [
              Container(
                width: 12,
                height: 12,
                decoration: BoxDecoration(
                  color: colorScheme.primary,
                  shape: BoxShape.circle,
                  border: Border.all(color: colorScheme.surface, width: 2),
                ),
              ),
              if (!isLast)
                Expanded(
                  child: Container(
                    width: 2,
                    color: colorScheme.outlineVariant,
                  ),
                ),
            ],
          ),
          const SizedBox(width: 12),

          // Content
          Expanded(
            child: Padding(
              padding: EdgeInsets.only(bottom: isLast ? 0 : 16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text(
                        statusLabel,
                        style: TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.bold,
                          color: colorScheme.onSurface,
                        ),
                      ),
                      Text(
                        dateStr,
                        style: TextStyle(
                          fontSize: 11,
                          color: colorScheme.onSurfaceVariant,
                        ),
                      ),
                    ],
                  ),
                  if (noteText != null && noteText.isNotEmpty) ...[
                    const SizedBox(height: 4),
                    Text(
                      noteText,
                      style: TextStyle(
                        fontSize: 12,
                        color: colorScheme.onSurfaceVariant,
                      ),
                    ),
                  ],
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  // 11. Cancellation Notice
  Widget _buildCancellationNotice(
    BuildContext context,
    CancellationPolicyModel policy,
    AppLocalizations loc,
    ColorScheme colorScheme,
  ) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: colorScheme.surface,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: colorScheme.outlineVariant),
      ),
      child: Row(
        children: [
          Icon(Icons.info_outline, size: 20, color: colorScheme.primary),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              loc.get('cancellation_eligible_notice'),
              style: TextStyle(
                fontSize: 12,
                color: colorScheme.onSurfaceVariant,
              ),
            ),
          ),
        ],
      ),
    );
  }

  // Shared Section Container helper
  Widget _buildSectionContainer({
    required ColorScheme colorScheme,
    required String title,
    required IconData icon,
    required List<Widget> children,
  }) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: colorScheme.surface,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: colorScheme.outlineVariant, width: 1),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(icon, size: 18, color: colorScheme.primary),
              const SizedBox(width: 8),
              Text(
                title,
                style: TextStyle(
                  fontSize: 14.5,
                  fontWeight: FontWeight.bold,
                  color: colorScheme.onSurface,
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Divider(height: 1, color: colorScheme.outlineVariant.withValues(alpha: 0.6)),
          const SizedBox(height: 12),
          ...children,
        ],
      ),
    );
  }

  Widget _buildDetailRow(
    String label,
    String value,
    ColorScheme colorScheme, {
    bool isBold = false,
    bool isMultiLine = false,
  }) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: isMultiLine
          ? Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  label,
                  style: TextStyle(fontSize: 12, color: colorScheme.onSurfaceVariant),
                ),
                const SizedBox(height: 4),
                Text(
                  value,
                  style: TextStyle(
                    fontSize: 13,
                    fontWeight: isBold ? FontWeight.bold : FontWeight.w500,
                    color: colorScheme.onSurface,
                  ),
                ),
              ],
            )
          : Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  label,
                  style: TextStyle(fontSize: 12.5, color: colorScheme.onSurfaceVariant),
                ),
                const SizedBox(width: 12),
                Flexible(
                  child: Text(
                    value,
                    textAlign: TextAlign.end,
                    style: TextStyle(
                      fontSize: 13,
                      fontWeight: isBold ? FontWeight.bold : FontWeight.w600,
                      color: colorScheme.onSurface,
                    ),
                  ),
                ),
              ],
            ),
    );
  }
}
