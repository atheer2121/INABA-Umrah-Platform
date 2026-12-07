import '../../../core/config/api_config.dart';

/// Operational KPI metrics for Field Supervisor Assignments
class SupervisorAssignmentsMetrics {
  final int total;
  final int inProgress;
  final int accepted;
  final int assigned;
  final int completed;
  final int declined;
  final int awaitingReview;

  const SupervisorAssignmentsMetrics({
    this.total = 0,
    this.inProgress = 0,
    this.accepted = 0,
    this.assigned = 0,
    this.completed = 0,
    this.declined = 0,
    this.awaitingReview = 0,
  });

  factory SupervisorAssignmentsMetrics.fromJson(Map<String, dynamic>? json) {
    if (json == null) return const SupervisorAssignmentsMetrics();
    return SupervisorAssignmentsMetrics(
      total: (json['total'] as num?)?.toInt() ?? 0,
      inProgress: (json['in_progress'] as num?)?.toInt() ?? 0,
      accepted: (json['accepted'] as num?)?.toInt() ?? 0,
      assigned: (json['assigned'] as num?)?.toInt() ?? 0,
      completed: (json['completed'] as num?)?.toInt() ?? 0,
      declined: (json['declined'] as num?)?.toInt() ?? 0,
      awaitingReview: (json['awaiting_review'] as num?)?.toInt() ?? 0,
    );
  }
}

/// Performer profile summary attached to an assignment
class SupervisorPerformerSummary {
  final int id;
  final String fullName;
  final String phoneNumber;
  final String email;
  final int experienceYears;
  final String emergencyPhone;
  final String? avatarUrl;

  const SupervisorPerformerSummary({
    required this.id,
    required this.fullName,
    required this.phoneNumber,
    this.email = '',
    this.experienceYears = 0,
    this.emergencyPhone = '',
    this.avatarUrl,
  });

  String get name => fullName;

  factory SupervisorPerformerSummary.fromJson(Map<String, dynamic>? json) {
    if (json == null) {
      return const SupervisorPerformerSummary(
        id: 0,
        fullName: 'Unknown Performer',
        phoneNumber: '',
      );
    }
    return SupervisorPerformerSummary(
      id: (json['id'] as num?)?.toInt() ?? 0,
      fullName: (json['full_name'] ?? '').toString(),
      phoneNumber: (json['phone_number'] ?? '').toString(),
      email: (json['email'] ?? '').toString(),
      experienceYears: (json['experience_years'] as num?)?.toInt() ?? 0,
      emergencyPhone: (json['emergency_phone'] ?? '').toString(),
      avatarUrl: ApiConfig.resolveAssetUrl(json['avatar_url']?.toString()),
    );
  }
}

/// Beneficiary context attached to an assignment
class SupervisorBeneficiarySummary {
  final String fullName;
  final String conditionType;

  const SupervisorBeneficiarySummary({
    required this.fullName,
    required this.conditionType,
  });

  String get name => fullName;

  factory SupervisorBeneficiarySummary.fromJson(Map<String, dynamic>? json) {
    if (json == null) {
      return const SupervisorBeneficiarySummary(
        fullName: '',
        conditionType: '',
      );
    }
    return SupervisorBeneficiarySummary(
      fullName: (json['full_name'] ?? '').toString(),
      conditionType: (json['condition_type'] ?? '').toString(),
    );
  }
}

/// Ritual progression summary for an assignment
class SupervisorRitualProgressSummary {
  final int completedSteps;
  final int totalSteps;
  final int percentage;
  final int currentStageOrder;
  final String currentStageKey;
  final String currentStageNameAr;
  final String currentStageNameEn;
  final int pendingEvidencesCount;
  final int totalEvidencesCount;

  const SupervisorRitualProgressSummary({
    this.completedSteps = 0,
    this.totalSteps = 4,
    this.percentage = 0,
    this.currentStageOrder = 1,
    this.currentStageKey = 'ihram',
    this.currentStageNameAr = 'الإحرام',
    this.currentStageNameEn = 'Ihram',
    this.pendingEvidencesCount = 0,
    this.totalEvidencesCount = 0,
  });

  int get completedStepsCount => completedSteps;
  int get totalStepsCount => totalSteps;
  int get progressPercentage => percentage;
  int get currentStepStage => currentStageOrder;
  int get pendingEvidenceCount => pendingEvidencesCount;
  int get totalEvidenceCount => totalEvidencesCount;

  String getLocalizedStageName(bool isRtl) {
    return isRtl ? currentStageNameAr : currentStageNameEn;
  }

  factory SupervisorRitualProgressSummary.fromJson(Map<String, dynamic>? json) {
    if (json == null) return const SupervisorRitualProgressSummary();
    return SupervisorRitualProgressSummary(
      completedSteps: (json['completed_steps'] as num?)?.toInt() ?? 0,
      totalSteps: (json['total_steps'] as num?)?.toInt() ?? 4,
      percentage: (json['percentage'] as num?)?.toInt() ?? 0,
      currentStageOrder: (json['current_stage_order'] as num?)?.toInt() ?? 1,
      currentStageKey: (json['current_stage_key'] ?? 'ihram').toString(),
      currentStageNameAr: (json['current_stage_name_ar'] ?? 'الإحرام').toString(),
      currentStageNameEn: (json['current_stage_name_en'] ?? 'Ihram').toString(),
      pendingEvidencesCount: (json['pending_evidences_count'] as num?)?.toInt() ?? 0,
      totalEvidencesCount: (json['total_evidences_count'] as num?)?.toInt() ?? 0,
    );
  }
}

/// Single Assignment Item in the Supervisor List
class SupervisorAssignmentItem {
  final int id;
  final int requestId;
  final String requestNumber;
  final String assignmentStatus;
  final String assignedAt;
  final String respondedAt;
  final String completedAt;
  final String preferredDate;
  final String approvedExecutionDate;
  final SupervisorPerformerSummary performer;
  final SupervisorBeneficiarySummary beneficiary;
  final SupervisorRitualProgressSummary ritualProgress;

  const SupervisorAssignmentItem({
    required this.id,
    required this.requestId,
    required this.requestNumber,
    required this.assignmentStatus,
    required this.assignedAt,
    required this.respondedAt,
    required this.completedAt,
    this.preferredDate = '',
    this.approvedExecutionDate = '',
    required this.performer,
    required this.beneficiary,
    required this.ritualProgress,
  });

  String get status => assignmentStatus;

  factory SupervisorAssignmentItem.fromJson(Map<String, dynamic> json) {
    return SupervisorAssignmentItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      requestId: (json['request_id'] as num?)?.toInt() ?? 0,
      requestNumber: (json['request_number'] ?? '').toString(),
      assignmentStatus: (json['assignment_status'] ?? 'assigned').toString(),
      assignedAt: (json['assigned_at'] ?? '').toString(),
      respondedAt: (json['responded_at'] ?? '').toString(),
      completedAt: (json['completed_at'] ?? '').toString(),
      preferredDate: (json['preferred_date'] ?? '').toString(),
      approvedExecutionDate: (json['approved_execution_date'] ?? '').toString(),
      performer: SupervisorPerformerSummary.fromJson(json['performer'] as Map<String, dynamic>?),
      beneficiary: SupervisorBeneficiarySummary.fromJson(json['beneficiary'] as Map<String, dynamic>?),
      ritualProgress: SupervisorRitualProgressSummary.fromJson(json['ritual_progress'] as Map<String, dynamic>?),
    );
  }
}

/// Paginated Supervisor Assignments Response
class SupervisorAssignmentsResponse {
  final SupervisorAssignmentsMetrics metrics;
  final List<SupervisorAssignmentItem> items;
  final int page;
  final int perPage;
  final int total;
  final int totalPages;

  const SupervisorAssignmentsResponse({
    required this.metrics,
    required this.items,
    required this.page,
    required this.perPage,
    required this.total,
    required this.totalPages,
  });

  bool get hasMore => page < totalPages;

  SupervisorPagination get pagination => SupervisorPagination(
        page: page,
        perPage: perPage,
        total: total,
        totalPages: totalPages,
        hasMore: page < totalPages,
      );

  factory SupervisorAssignmentsResponse.fromJson(Map<String, dynamic> json) {
    final rawItems = json['items'] as List? ?? [];
    return SupervisorAssignmentsResponse(
      metrics: SupervisorAssignmentsMetrics.fromJson(json['metrics'] as Map<String, dynamic>?),
      items: rawItems
          .whereType<Map<String, dynamic>>()
          .map((item) => SupervisorAssignmentItem.fromJson(item))
          .toList(),
      page: (json['page'] as num?)?.toInt() ?? 1,
      perPage: (json['per_page'] as num?)?.toInt() ?? 15,
      total: (json['total'] as num?)?.toInt() ?? 0,
      totalPages: (json['total_pages'] as num?)?.toInt() ?? 1,
    );
  }
}

/// Standard pagination metadata for supervisor responses
class SupervisorPagination {
  final int page;
  final int perPage;
  final int total;
  final int totalPages;
  final bool hasMore;

  const SupervisorPagination({
    required this.page,
    required this.perPage,
    required this.total,
    required this.totalPages,
    required this.hasMore,
  });
}

/// Media evidence item attached to a ritual step
class SupervisorStepEvidenceItem {
  final int id;
  final int stepProgressId;
  final String fileType;
  final String fileUrl;
  final String caption;
  final String capturedAt;
  final String uploadedAt;
  final String verificationStatus;

  const SupervisorStepEvidenceItem({
    required this.id,
    required this.stepProgressId,
    required this.fileType,
    required this.fileUrl,
    required this.caption,
    required this.capturedAt,
    required this.uploadedAt,
    required this.verificationStatus,
  });

  factory SupervisorStepEvidenceItem.fromJson(Map<String, dynamic> json) {
    return SupervisorStepEvidenceItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      stepProgressId: (json['step_progress_id'] as num?)?.toInt() ?? 0,
      fileType: (json['file_type'] ?? 'image').toString(),
      fileUrl: (json['file_url'] ?? '').toString(),
      caption: (json['caption'] ?? '').toString(),
      capturedAt: (json['captured_at'] ?? '').toString(),
      uploadedAt: (json['uploaded_at'] ?? '').toString(),
      verificationStatus: (json['verification_status'] ?? 'pending').toString(),
    );
  }
}

/// Detailed ritual stage in assignment details
class SupervisorRitualStepDetail {
  final int id;
  final int stepId;
  final int stepOrder;
  final String stepNameAr;
  final String stepNameEn;
  final String stepDescription;
  final String stepStatus;
  final String startedAt;
  final String completedAt;
  final String performerNotes;
  final String supervisorVerifiedAt;
  final List<SupervisorStepEvidenceItem> evidences;

  const SupervisorRitualStepDetail({
    required this.id,
    required this.stepId,
    required this.stepOrder,
    required this.stepNameAr,
    required this.stepNameEn,
    required this.stepDescription,
    required this.stepStatus,
    required this.startedAt,
    required this.completedAt,
    required this.performerNotes,
    required this.supervisorVerifiedAt,
    required this.evidences,
  });

  factory SupervisorRitualStepDetail.fromJson(Map<String, dynamic> json) {
    final rawEv = json['evidences'] as List? ?? [];
    return SupervisorRitualStepDetail(
      id: (json['id'] as num?)?.toInt() ?? 0,
      stepId: (json['step_id'] as num?)?.toInt() ?? 0,
      stepOrder: (json['step_order'] as num?)?.toInt() ?? 1,
      stepNameAr: (json['step_name_ar'] ?? '').toString(),
      stepNameEn: (json['step_name_en'] ?? '').toString(),
      stepDescription: (json['step_description'] ?? '').toString(),
      stepStatus: (json['step_status'] ?? 'pending').toString(),
      startedAt: (json['started_at'] ?? '').toString(),
      completedAt: (json['completed_at'] ?? '').toString(),
      performerNotes: (json['performer_notes'] ?? '').toString(),
      supervisorVerifiedAt: (json['supervisor_verified_at'] ?? '').toString(),
      evidences: rawEv
          .whereType<Map<String, dynamic>>()
          .map((e) => SupervisorStepEvidenceItem.fromJson(e))
          .toList(),
    );
  }
}

/// Chronological operational timeline event
class SupervisorTimelineEvent {
  final String event;
  final String titleAr;
  final String titleEn;
  final String timestamp;
  final String actor;

  const SupervisorTimelineEvent({
    required this.event,
    required this.titleAr,
    required this.titleEn,
    required this.timestamp,
    required this.actor,
  });

  factory SupervisorTimelineEvent.fromJson(Map<String, dynamic> json) {
    return SupervisorTimelineEvent(
      event: (json['event'] ?? '').toString(),
      titleAr: (json['title_ar'] ?? '').toString(),
      titleEn: (json['title_en'] ?? '').toString(),
      timestamp: (json['timestamp'] ?? '').toString(),
      actor: (json['actor'] ?? '').toString(),
    );
  }
}

/// Aggregate metrics in assignment details
class SupervisorAssignmentDetailsMetrics {
  final int completedSteps;
  final int totalSteps;
  final int progressPercentage;
  final int pendingEvidences;
  final int verifiedEvidences;
  final int rejectedEvidences;
  final int totalEvidences;

  const SupervisorAssignmentDetailsMetrics({
    this.completedSteps = 0,
    this.totalSteps = 4,
    this.progressPercentage = 0,
    this.pendingEvidences = 0,
    this.verifiedEvidences = 0,
    this.rejectedEvidences = 0,
    this.totalEvidences = 0,
  });

  factory SupervisorAssignmentDetailsMetrics.fromJson(Map<String, dynamic>? json) {
    if (json == null) return const SupervisorAssignmentDetailsMetrics();
    return SupervisorAssignmentDetailsMetrics(
      completedSteps: (json['completed_steps'] as num?)?.toInt() ?? 0,
      totalSteps: (json['total_steps'] as num?)?.toInt() ?? 4,
      progressPercentage: (json['progress_percentage'] as num?)?.toInt() ?? 0,
      pendingEvidences: (json['pending_evidences'] as num?)?.toInt() ?? 0,
      verifiedEvidences: (json['verified_evidences'] as num?)?.toInt() ?? 0,
      rejectedEvidences: (json['rejected_evidences'] as num?)?.toInt() ?? 0,
      totalEvidences: (json['total_evidences'] as num?)?.toInt() ?? 0,
    );
  }
}

/// Full Assignment Details payload for the Supervisor inspection view
class SupervisorAssignmentDetails {
  final int id;
  final int requestId;
  final String requestNumber;
  final String requestStatus;
  final String assignmentStatus;
  final String assignedAt;
  final String respondedAt;
  final String startedAt;
  final String completedAt;
  final String preferredDate;
  final String approvedExecutionDate;
  final String reassignmentReason;
  final SupervisorPerformerSummary performer;
  final SupervisorBeneficiarySummary beneficiary;
  final String requesterName;
  final SupervisorAssignmentDetailsMetrics metrics;
  final List<SupervisorRitualStepDetail> steps;
  final List<SupervisorTimelineEvent> timeline;

  const SupervisorAssignmentDetails({
    required this.id,
    required this.requestId,
    required this.requestNumber,
    required this.requestStatus,
    required this.assignmentStatus,
    required this.assignedAt,
    required this.respondedAt,
    required this.startedAt,
    required this.completedAt,
    this.preferredDate = '',
    this.approvedExecutionDate = '',
    required this.reassignmentReason,
    required this.performer,
    required this.beneficiary,
    required this.requesterName,
    required this.metrics,
    required this.steps,
    required this.timeline,
  });

  factory SupervisorAssignmentDetails.fromJson(Map<String, dynamic> json) {
    final assignMap = json['assignment'] as Map<String, dynamic>? ?? {};
    final rawSteps = json['steps'] as List? ?? [];
    final rawTimeline = json['timeline'] as List? ?? [];

    return SupervisorAssignmentDetails(
      id: (assignMap['id'] as num?)?.toInt() ?? 0,
      requestId: (assignMap['request_id'] as num?)?.toInt() ?? 0,
      requestNumber: (assignMap['request_number'] ?? '').toString(),
      requestStatus: (assignMap['request_status'] ?? '').toString(),
      assignmentStatus: (assignMap['assignment_status'] ?? 'assigned').toString(),
      assignedAt: (assignMap['assigned_at'] ?? '').toString(),
      respondedAt: (assignMap['accepted_at'] ?? assignMap['declined_at'] ?? assignMap['responded_at'] ?? '').toString(),
      startedAt: (assignMap['started_at'] ?? '').toString(),
      completedAt: (assignMap['completed_at'] ?? '').toString(),
      preferredDate: (assignMap['preferred_date'] ?? '').toString(),
      approvedExecutionDate: (assignMap['approved_execution_date'] ?? '').toString(),
      reassignmentReason: (assignMap['reassignment_reason'] ?? '').toString(),
      performer: SupervisorPerformerSummary.fromJson(json['performer'] as Map<String, dynamic>?),
      beneficiary: SupervisorBeneficiarySummary.fromJson(json['beneficiary'] as Map<String, dynamic>?),
      requesterName: (json['requester']?['full_name'] ?? '').toString(),
      metrics: SupervisorAssignmentDetailsMetrics.fromJson(json['metrics'] as Map<String, dynamic>?),
      steps: rawSteps
          .whereType<Map<String, dynamic>>()
          .map((s) => SupervisorRitualStepDetail.fromJson(s))
          .toList(),
      timeline: rawTimeline
          .whereType<Map<String, dynamic>>()
          .map((t) => SupervisorTimelineEvent.fromJson(t))
          .toList(),
    );
  }
}
