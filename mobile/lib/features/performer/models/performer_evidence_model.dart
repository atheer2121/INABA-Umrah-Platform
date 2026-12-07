import 'package:flutter/foundation.dart';

/// Aggregate counts of evidence proofs for authenticated performer
@immutable
class PerformerEvidenceStatsModel {
  final int total;
  final int pending;
  final int verified;
  final int rejected;

  const PerformerEvidenceStatsModel({
    required this.total,
    required this.pending,
    required this.verified,
    required this.rejected,
  });

  const PerformerEvidenceStatsModel.empty()
      : total = 0,
        pending = 0,
        verified = 0,
        rejected = 0;

  factory PerformerEvidenceStatsModel.fromJson(Map<String, dynamic> json) {
    return PerformerEvidenceStatsModel(
      total: int.tryParse(json['total']?.toString() ?? '0') ?? 0,
      pending: int.tryParse(json['pending']?.toString() ?? '0') ?? 0,
      verified: int.tryParse(json['verified']?.toString() ?? '0') ?? 0,
      rejected: int.tryParse(json['rejected']?.toString() ?? '0') ?? 0,
    );
  }
}

/// Compact representation of an assignment eligible for evidence filtering
@immutable
class PerformerEvidenceAssignmentItemModel {
  final int assignmentId;
  final String requestNumber;
  final String beneficiaryName;
  final String? assignmentStatus;
  final String? approvedExecutionDate;
  final bool isExecutionUnlocked;
  final String? executionWaitingReason;
  final int? daysRemaining;

  const PerformerEvidenceAssignmentItemModel({
    required this.assignmentId,
    required this.requestNumber,
    required this.beneficiaryName,
    this.assignmentStatus,
    this.approvedExecutionDate,
    this.isExecutionUnlocked = true,
    this.executionWaitingReason,
    this.daysRemaining,
  });

  factory PerformerEvidenceAssignmentItemModel.fromJson(Map<String, dynamic> json) {
    final status = json['assignment_status']?.toString();
    final isUnlocked = json['is_execution_unlocked'] == true ||
        status == 'in_progress' ||
        status == 'completed';

    return PerformerEvidenceAssignmentItemModel(
      assignmentId: int.tryParse(json['assignment_id']?.toString() ?? '0') ?? 0,
      requestNumber: (json['request_number'] ?? '').toString(),
      beneficiaryName: (json['beneficiary_name'] ?? '').toString(),
      assignmentStatus: status,
      approvedExecutionDate: json['approved_execution_date']?.toString(),
      isExecutionUnlocked: isUnlocked,
      executionWaitingReason: json['execution_waiting_reason']?.toString(),
      daysRemaining: json['days_remaining'] != null
          ? int.tryParse(json['days_remaining'].toString())
          : null,
    );
  }
}

/// Detailed single ritual evidence item
@immutable
class PerformerEvidenceItemModel {
  final int evidenceId;
  final int assignmentId;
  final int stepProgressId;
  final String requestNumber;
  final String beneficiaryName;
  final int stepOrder;
  final String stepNameAr;
  final String stepNameEn;
  final String fileType; // 'image' | 'video' | 'audio'
  final String? caption;
  final String? capturedAt;
  final String? uploadedAt;
  final String verificationStatus; // 'pending' | 'verified' | 'rejected'
  final String? rejectionNotes;
  final bool isReplaceable;
  final String previewUrl;

  const PerformerEvidenceItemModel({
    required this.evidenceId,
    required this.assignmentId,
    required this.stepProgressId,
    required this.requestNumber,
    required this.beneficiaryName,
    required this.stepOrder,
    required this.stepNameAr,
    required this.stepNameEn,
    required this.fileType,
    this.caption,
    this.capturedAt,
    this.uploadedAt,
    required this.verificationStatus,
    this.rejectionNotes,
    required this.isReplaceable,
    required this.previewUrl,
  });

  bool get isPending => verificationStatus == 'pending';
  bool get isVerified => verificationStatus == 'verified';
  bool get isRejected => verificationStatus == 'rejected';
  bool get isImage => fileType == 'image';
  bool get isVideo => fileType == 'video';
  bool get isAudio => fileType == 'audio';

  factory PerformerEvidenceItemModel.fromJson(Map<String, dynamic> json) {
    final status = (json['verification_status'] ?? 'pending').toString();
    return PerformerEvidenceItemModel(
      evidenceId: int.tryParse(json['evidence_id']?.toString() ?? '0') ?? 0,
      assignmentId: int.tryParse(json['assignment_id']?.toString() ?? '0') ?? 0,
      stepProgressId: int.tryParse(json['step_progress_id']?.toString() ?? '0') ?? 0,
      requestNumber: (json['request_number'] ?? '').toString(),
      beneficiaryName: (json['beneficiary_name'] ?? '').toString(),
      stepOrder: int.tryParse(json['step_order']?.toString() ?? '1') ?? 1,
      stepNameAr: (json['step_name_ar'] ?? '').toString(),
      stepNameEn: (json['step_name_en'] ?? '').toString(),
      fileType: (json['file_type'] ?? 'image').toString(),
      caption: json['caption'] != null && json['caption'].toString().isNotEmpty
          ? json['caption'].toString()
          : null,
      capturedAt: json['captured_at']?.toString(),
      uploadedAt: json['uploaded_at']?.toString(),
      verificationStatus: status,
      rejectionNotes: json['rejection_notes'] != null && json['rejection_notes'].toString().isNotEmpty
          ? json['rejection_notes'].toString()
          : null,
      isReplaceable: json['is_replaceable'] == true || status == 'rejected',
      previewUrl: (json['preview_url'] ?? '').toString(),
    );
  }
}

/// Complete Evidence Center bundle payload
@immutable
class PerformerEvidenceBundleModel {
  final PerformerEvidenceStatsModel stats;
  final List<PerformerEvidenceAssignmentItemModel> assignments;
  final List<PerformerEvidenceItemModel> items;
  final int total;
  final int page;
  final int perPage;
  final int totalPages;
  final int filterAssignmentId;
  final int filterStepOrder;
  final String filterStatus;
  final String filterQuery;

  const PerformerEvidenceBundleModel({
    required this.stats,
    required this.assignments,
    required this.items,
    required this.total,
    required this.page,
    required this.perPage,
    required this.totalPages,
    required this.filterAssignmentId,
    required this.filterStepOrder,
    required this.filterStatus,
    required this.filterQuery,
  });

  const PerformerEvidenceBundleModel.empty()
      : stats = const PerformerEvidenceStatsModel.empty(),
        assignments = const [],
        items = const [],
        total = 0,
        page = 1,
        perPage = 15,
        totalPages = 1,
        filterAssignmentId = 0,
        filterStepOrder = 0,
        filterStatus = '',
        filterQuery = '';

  factory PerformerEvidenceBundleModel.fromJson(Map<String, dynamic> json) {
    final statsData = json['stats'];
    final stats = statsData is Map<String, dynamic>
        ? PerformerEvidenceStatsModel.fromJson(statsData)
        : const PerformerEvidenceStatsModel.empty();

    final assignmentsRaw = json['assignments'];
    final List<PerformerEvidenceAssignmentItemModel> assignments = [];
    if (assignmentsRaw is List) {
      for (final a in assignmentsRaw) {
        if (a is Map<String, dynamic>) {
          assignments.add(PerformerEvidenceAssignmentItemModel.fromJson(a));
        }
      }
    }

    final itemsRaw = json['items'];
    final List<PerformerEvidenceItemModel> items = [];
    if (itemsRaw is List) {
      for (final it in itemsRaw) {
        if (it is Map<String, dynamic>) {
          items.add(PerformerEvidenceItemModel.fromJson(it));
        }
      }
    }

    final pag = json['pagination'];
    final total = pag is Map<String, dynamic>
        ? int.tryParse(pag['total']?.toString() ?? '0') ?? 0
        : 0;
    final page = pag is Map<String, dynamic>
        ? int.tryParse(pag['page']?.toString() ?? '1') ?? 1
        : 1;
    final perPage = pag is Map<String, dynamic>
        ? int.tryParse(pag['per_page']?.toString() ?? '15') ?? 15
        : 15;
    final totalPages = pag is Map<String, dynamic>
        ? int.tryParse(pag['total_pages']?.toString() ?? '1') ?? 1
        : 1;

    final fil = json['filters'];
    final filterAssignmentId = fil is Map<String, dynamic>
        ? int.tryParse(fil['assignment_id']?.toString() ?? '0') ?? 0
        : 0;
    final filterStepOrder = fil is Map<String, dynamic>
        ? int.tryParse(fil['step_order']?.toString() ?? '0') ?? 0
        : 0;
    final filterStatus = fil is Map<String, dynamic>
        ? (fil['status'] ?? '').toString()
        : '';
    final filterQuery = fil is Map<String, dynamic>
        ? (fil['q'] ?? '').toString()
        : '';

    return PerformerEvidenceBundleModel(
      stats: stats,
      assignments: assignments,
      items: items,
      total: total,
      page: page,
      perPage: perPage,
      totalPages: totalPages,
      filterAssignmentId: filterAssignmentId,
      filterStepOrder: filterStepOrder,
      filterStatus: filterStatus,
      filterQuery: filterQuery,
    );
  }
}
