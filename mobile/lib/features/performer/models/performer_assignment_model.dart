import 'performer_dashboard_model.dart';

/// Models for Performer Assignments Listing, Pagination, and Detailed Inspection (Phase 2)
class PerformerAssignmentsPageModel {
  final List<PerformerAssignmentItemModel> items;
  final int total;
  final int page;
  final int perPage;
  final int totalPages;
  final bool hasMore;
  final Map<String, int> countsByStatus;

  const PerformerAssignmentsPageModel({
    required this.items,
    required this.total,
    required this.page,
    required this.perPage,
    required this.totalPages,
    required this.hasMore,
    required this.countsByStatus,
  });

  const PerformerAssignmentsPageModel.empty()
      : items = const [],
        total = 0,
        page = 1,
        perPage = 15,
        totalPages = 1,
        hasMore = false,
        countsByStatus = const {
          'all': 0,
          'assigned': 0,
          'accepted': 0,
          'in_progress': 0,
          'completed': 0,
        };

  factory PerformerAssignmentsPageModel.fromJson(Map<String, dynamic> json) {
    final rawItems = json['items'] is List ? json['items'] as List : [];
    final items = rawItems
        .whereType<Map<String, dynamic>>()
        .map((e) => PerformerAssignmentItemModel.fromJson(e))
        .toList();

    final pag = json['pagination'] is Map<String, dynamic>
        ? json['pagination'] as Map<String, dynamic>
        : <String, dynamic>{};

    final rawCounts = json['counts_by_status'] is Map<String, dynamic>
        ? json['counts_by_status'] as Map<String, dynamic>
        : <String, dynamic>{};

    final counts = <String, int>{
      'all': int.tryParse(rawCounts['all']?.toString() ?? '0') ?? 0,
      'assigned': int.tryParse(rawCounts['assigned']?.toString() ?? '0') ?? 0,
      'accepted': int.tryParse(rawCounts['accepted']?.toString() ?? '0') ?? 0,
      'in_progress': int.tryParse(rawCounts['in_progress']?.toString() ?? '0') ?? 0,
      'completed': int.tryParse(rawCounts['completed']?.toString() ?? '0') ?? 0,
    };

    final total = int.tryParse(pag['total']?.toString() ?? '0') ?? items.length;
    final page = int.tryParse(pag['page']?.toString() ?? '1') ?? 1;
    final perPage = int.tryParse(pag['per_page']?.toString() ?? '15') ?? 15;
    final totalPages = int.tryParse(pag['total_pages']?.toString() ?? '1') ?? 1;
    final hasMore = pag['has_more'] is bool ? pag['has_more'] as bool : (page < totalPages);

    return PerformerAssignmentsPageModel(
      items: items,
      total: total,
      page: page,
      perPage: perPage,
      totalPages: totalPages,
      hasMore: hasMore,
      countsByStatus: counts,
    );
  }
}

/// Detailed Authorized Assignment View Model
class PerformerAssignmentDetailsModel {
  final int assignmentId;
  final int requestId;
  final String requestNumber;
  final String requestStatus;
  final String assignmentStatus;
  final DateTime? assignedAt;
  final DateTime? respondedAt;
  final DateTime? completedAt;
  final String? approvedExecutionDate;
  final String? preferredDate;
  final bool isExecutionUnlocked;
  final String? executionWaitingReason;
  final int? daysRemaining;
  final String preferredPeriod;
  final String? proxyReason;
  final String? specialSupplications;
  final String? relationshipToBeneficiary;
  final String beneficiaryName;
  final String? beneficiaryCondition;
  final String requesterName;
  final String? requesterPhone;
  final bool canAccept;
  final bool canDecline;
  final bool canStartExecution;
  final bool canExecuteSteps;
  final List<RitualStepProgressModel> stepProgress;

  const PerformerAssignmentDetailsModel({
    required this.assignmentId,
    required this.requestId,
    required this.requestNumber,
    required this.requestStatus,
    required this.assignmentStatus,
    this.assignedAt,
    this.respondedAt,
    this.completedAt,
    this.approvedExecutionDate,
    this.preferredDate,
    this.isExecutionUnlocked = true,
    this.executionWaitingReason,
    this.daysRemaining,
    required this.preferredPeriod,
    this.proxyReason,
    this.specialSupplications,
    this.relationshipToBeneficiary,
    required this.beneficiaryName,
    this.beneficiaryCondition,
    required this.requesterName,
    this.requesterPhone,
    required this.canAccept,
    required this.canDecline,
    required this.canStartExecution,
    required this.canExecuteSteps,
    required this.stepProgress,
  });

  factory PerformerAssignmentDetailsModel.fromJson(Map<String, dynamic> json) {
    DateTime? parseDate(dynamic val) {
      if (val == null) return null;
      try {
        return DateTime.tryParse(val.toString());
      } catch (_) {
        return null;
      }
    }

    final asg = json['assignment'] is Map<String, dynamic>
        ? json['assignment'] as Map<String, dynamic>
        : json;

    final rawPerm = asg['permitted_actions'] is Map<String, dynamic>
        ? asg['permitted_actions'] as Map<String, dynamic>
        : <String, dynamic>{};

    final rawSteps = json['step_progress'] is List ? json['step_progress'] as List : [];
    final steps = rawSteps
        .whereType<Map<String, dynamic>>()
        .map((s) => RitualStepProgressModel.fromJson(s))
        .toList();

    final status = (asg['assignment_status']?.toString().toLowerCase().trim() ?? 'assigned');
    final isUnlocked = asg['is_execution_unlocked'] == true ||
        status == 'in_progress' ||
        status == 'completed';

    final canStart = rawPerm['can_start_execution'] == true ||
        (status == 'accepted' && isUnlocked);

    return PerformerAssignmentDetailsModel(
      assignmentId: int.tryParse(asg['assignment_id']?.toString() ?? asg['id']?.toString() ?? '0') ?? 0,
      requestId: int.tryParse(asg['request_id']?.toString() ?? '0') ?? 0,
      requestNumber: asg['request_number']?.toString() ?? '',
      requestStatus: asg['request_status']?.toString() ?? '',
      assignmentStatus: status,
      assignedAt: parseDate(asg['assigned_at']),
      respondedAt: parseDate(asg['responded_at']),
      completedAt: parseDate(asg['completed_at']),
      approvedExecutionDate: asg['approved_execution_date']?.toString(),
      preferredDate: asg['preferred_date']?.toString(),
      isExecutionUnlocked: isUnlocked,
      executionWaitingReason: asg['execution_waiting_reason']?.toString(),
      daysRemaining: asg['days_remaining'] != null
          ? int.tryParse(asg['days_remaining'].toString())
          : null,
      preferredPeriod: asg['preferred_period']?.toString() ?? 'asap',
      proxyReason: asg['proxy_reason']?.toString(),
      specialSupplications: asg['special_supplications']?.toString(),
      relationshipToBeneficiary: asg['relationship_to_beneficiary']?.toString(),
      beneficiaryName: asg['beneficiary_name']?.toString() ?? '—',
      beneficiaryCondition: asg['beneficiary_condition']?.toString(),
      requesterName: asg['requester_name']?.toString() ?? '—',
      requesterPhone: asg['requester_phone']?.toString(),
      canAccept: rawPerm['can_accept'] == true || status == 'assigned',
      canDecline: rawPerm['can_decline'] == true || status == 'assigned',
      canStartExecution: canStart,
      canExecuteSteps: rawPerm['can_execute_steps'] == true || status == 'in_progress',
      stepProgress: steps,
    );
  }

  bool get isAssigned => assignmentStatus == 'assigned' || assignmentStatus == 'pending';
  bool get isAccepted => assignmentStatus == 'accepted';
  bool get isInProgress => assignmentStatus == 'in_progress';
  bool get isCompleted => assignmentStatus == 'completed';
}

/// Ritual Execution Step Model
class RitualStepProgressModel {
  final int stepId;
  final int stepOrder;
  final String stepNameAr;
  final String stepNameEn;
  final String stepDescription;
  final String stepStatus;
  final DateTime? startedAt;
  final DateTime? completedAt;
  final String? performerNotes;
  final DateTime? supervisorVerifiedAt;
  final int evidencesCount;
  final List<dynamic> evidences;

  const RitualStepProgressModel({
    required this.stepId,
    required this.stepOrder,
    required this.stepNameAr,
    required this.stepNameEn,
    required this.stepDescription,
    required this.stepStatus,
    this.startedAt,
    this.completedAt,
    this.performerNotes,
    this.supervisorVerifiedAt,
    this.evidencesCount = 0,
    this.evidences = const [],
  });

  factory RitualStepProgressModel.fromJson(Map<String, dynamic> json) {
    DateTime? parseDate(dynamic val) {
      if (val == null) return null;
      try {
        return DateTime.tryParse(val.toString());
      } catch (_) {
        return null;
      }
    }

    return RitualStepProgressModel(
      stepId: int.tryParse(json['step_id']?.toString() ?? '0') ?? 0,
      stepOrder: int.tryParse(json['step_order']?.toString() ?? '0') ?? 0,
      stepNameAr: json['step_name_ar']?.toString() ?? '',
      stepNameEn: json['step_name_en']?.toString() ?? '',
      stepDescription: json['step_description']?.toString() ?? '',
      stepStatus: json['step_status']?.toString().toLowerCase().trim() ?? 'pending',
      startedAt: parseDate(json['started_at']),
      completedAt: parseDate(json['completed_at']),
      performerNotes: json['performer_notes']?.toString(),
      supervisorVerifiedAt: parseDate(json['supervisor_verified_at']),
      evidencesCount: int.tryParse(json['evidences_count']?.toString() ?? '0') ?? 0,
      evidences: json['evidences'] is List ? (json['evidences'] as List) : const [],
    );
  }

  bool get isPending => stepStatus == 'pending';
  bool get isActive => stepStatus == 'active' || stepStatus == 'in_progress';
  bool get isInProgress => stepStatus == 'active' || stepStatus == 'in_progress';
  bool get isCompleted => stepStatus == 'completed';
}
