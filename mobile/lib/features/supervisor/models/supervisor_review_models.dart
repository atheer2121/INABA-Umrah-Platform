import '../../../core/config/api_config.dart';

/// Evidence queue aggregate statistics
class SupervisorReviewStats {
  final int total;
  final int pending;
  final int verified;
  final int rejected;

  const SupervisorReviewStats({
    this.total = 0,
    this.pending = 0,
    this.verified = 0,
    this.rejected = 0,
  });

  factory SupervisorReviewStats.fromJson(Map<String, dynamic>? json) {
    if (json == null) return const SupervisorReviewStats();
    return SupervisorReviewStats(
      total: (json['total'] as num?)?.toInt() ?? 0,
      pending: (json['pending'] as num?)?.toInt() ?? 0,
      verified: (json['verified'] as num?)?.toInt() ?? 0,
      rejected: (json['rejected'] as num?)?.toInt() ?? 0,
    );
  }
}

/// Performer profile summary on evidence cards
class SupervisorReviewPerformer {
  final int id;
  final String fullName;
  final String phone;
  final String? avatarUrl;

  const SupervisorReviewPerformer({
    required this.id,
    required this.fullName,
    this.phone = '',
    this.avatarUrl,
  });

  String get name => fullName;

  factory SupervisorReviewPerformer.fromJson(Map<String, dynamic>? json) {
    if (json == null) {
      return const SupervisorReviewPerformer(id: 0, fullName: 'Unknown Performer');
    }
    return SupervisorReviewPerformer(
      id: (json['id'] as num?)?.toInt() ?? 0,
      fullName: (json['full_name'] ?? json['name'] ?? '').toString(),
      phone: (json['phone_number'] ?? json['phone'] ?? '').toString(),
      avatarUrl: ApiConfig.resolveAssetUrl(json['avatar_url']?.toString()),
    );
  }
}

/// Single evidence card in the review queue
class SupervisorReviewEvidenceItem {
  final int id;
  final int evidenceId;
  final int stepProgressId;
  final int assignmentId;
  final int requestId;
  final String requestNumber;
  final String requestStatus;
  final String beneficiaryName;
  final SupervisorReviewPerformer performer;
  final int stepId;
  final int stepOrder;
  final String stageKey;
  final String stepNameAr;
  final String stepNameEn;
  final String stepStatus;
  final String supervisorVerifiedAt;
  final String fileType;
  final String caption;
  final String capturedAt;
  final String uploadedAt;
  final String verificationStatus;
  final String verifiedAt;
  final String verifierName;
  final String rejectionNotes;
  final String previewUrl;
  final bool canVerify;
  final bool canReject;

  const SupervisorReviewEvidenceItem({
    required this.id,
    required this.evidenceId,
    required this.stepProgressId,
    required this.assignmentId,
    required this.requestId,
    required this.requestNumber,
    required this.requestStatus,
    required this.beneficiaryName,
    required this.performer,
    required this.stepId,
    required this.stepOrder,
    required this.stageKey,
    required this.stepNameAr,
    required this.stepNameEn,
    required this.stepStatus,
    required this.supervisorVerifiedAt,
    required this.fileType,
    required this.caption,
    required this.capturedAt,
    required this.uploadedAt,
    required this.verificationStatus,
    required this.verifiedAt,
    required this.verifierName,
    required this.rejectionNotes,
    required this.previewUrl,
    required this.canVerify,
    required this.canReject,
  });

  String get stageName => stepNameAr.isNotEmpty ? stepNameAr : stepNameEn;

  factory SupervisorReviewEvidenceItem.fromJson(Map<String, dynamic> json) {
    final evId = (json['evidence_id'] ?? json['id'] as num?)?.toInt() ?? 0;
    return SupervisorReviewEvidenceItem(
      id: evId,
      evidenceId: evId,
      stepProgressId: (json['step_progress_id'] as num?)?.toInt() ?? 0,
      assignmentId: (json['assignment_id'] as num?)?.toInt() ?? 0,
      requestId: (json['request_id'] as num?)?.toInt() ?? 0,
      requestNumber: (json['request_number'] ?? '').toString(),
      requestStatus: (json['request_status'] ?? '').toString(),
      beneficiaryName: (json['beneficiary_name'] ?? '').toString(),
      performer: SupervisorReviewPerformer.fromJson(json['performer'] as Map<String, dynamic>?),
      stepId: (json['step_id'] as num?)?.toInt() ?? 0,
      stepOrder: (json['step_order'] as num?)?.toInt() ?? 1,
      stageKey: (json['stage_key'] ?? 'ihram').toString(),
      stepNameAr: (json['step_name_ar'] ?? '').toString(),
      stepNameEn: (json['step_name_en'] ?? '').toString(),
      stepStatus: (json['step_status'] ?? 'pending').toString(),
      supervisorVerifiedAt: (json['supervisor_verified_at'] ?? '').toString(),
      fileType: (json['file_type'] ?? 'image').toString(),
      caption: (json['caption'] ?? '').toString(),
      capturedAt: (json['captured_at'] ?? '').toString(),
      uploadedAt: (json['uploaded_at'] ?? '').toString(),
      verificationStatus: (json['verification_status'] ?? 'pending').toString(),
      verifiedAt: (json['verified_at'] ?? '').toString(),
      verifierName: (json['verifier_name'] ?? '').toString(),
      rejectionNotes: (json['rejection_notes'] ?? '').toString(),
      previewUrl: (json['preview_url'] ?? '').toString(),
      canVerify: json['can_verify'] == true,
      canReject: json['can_reject'] == true,
    );
  }
}

/// Paginated Evidence Review Queue Response
class SupervisorReviewsResponse {
  final SupervisorReviewStats stats;
  final List<SupervisorReviewEvidenceItem> items;
  final int page;
  final int perPage;
  final int total;
  final int totalPages;
  final bool hasMore;

  const SupervisorReviewsResponse({
    required this.stats,
    required this.items,
    required this.page,
    required this.perPage,
    required this.total,
    required this.totalPages,
    required this.hasMore,
  });

  factory SupervisorReviewsResponse.fromJson(Map<String, dynamic> json) {
    final rawItems = json['items'] as List? ?? [];
    return SupervisorReviewsResponse(
      stats: SupervisorReviewStats.fromJson(json['stats'] as Map<String, dynamic>?),
      items: rawItems
          .whereType<Map<String, dynamic>>()
          .map((item) => SupervisorReviewEvidenceItem.fromJson(item))
          .toList(),
      page: (json['page'] as num?)?.toInt() ?? 1,
      perPage: (json['per_page'] as num?)?.toInt() ?? 15,
      total: (json['total'] as num?)?.toInt() ?? 0,
      totalPages: (json['total_pages'] as num?)?.toInt() ?? 1,
      hasMore: json['has_more'] == true ||
          ((json['page'] as num?)?.toInt() ?? 1) < ((json['total_pages'] as num?)?.toInt() ?? 1),
    );
  }
}

/// GPS location log associated with evidence
class SupervisorReviewLocation {
  final double latitude;
  final double longitude;
  final double accuracyMeters;
  final String recordedAt;

  const SupervisorReviewLocation({
    required this.latitude,
    required this.longitude,
    required this.accuracyMeters,
    required this.recordedAt,
  });

  factory SupervisorReviewLocation.fromJson(Map<String, dynamic>? json) {
    if (json == null) {
      return const SupervisorReviewLocation(latitude: 0, longitude: 0, accuracyMeters: 0, recordedAt: '');
    }
    return SupervisorReviewLocation(
      latitude: (json['latitude'] as num?)?.toDouble() ?? 0.0,
      longitude: (json['longitude'] as num?)?.toDouble() ?? 0.0,
      accuracyMeters: (json['accuracy_meters'] as num?)?.toDouble() ?? 0.0,
      recordedAt: (json['recorded_at'] ?? '').toString(),
    );
  }
}

/// Ritual step info in evidence details
class SupervisorReviewStepInfo {
  final int id;
  final int order;
  final String stageKey;
  final String nameAr;
  final String nameEn;
  final String guidelines;
  final String status;
  final String performerNotes;
  final String supervisorVerifiedAt;

  const SupervisorReviewStepInfo({
    required this.id,
    required this.order,
    required this.stageKey,
    required this.nameAr,
    required this.nameEn,
    required this.guidelines,
    required this.status,
    required this.performerNotes,
    required this.supervisorVerifiedAt,
  });

  factory SupervisorReviewStepInfo.fromJson(Map<String, dynamic>? json) {
    if (json == null) {
      return const SupervisorReviewStepInfo(
        id: 0,
        order: 1,
        stageKey: 'ihram',
        nameAr: '',
        nameEn: '',
        guidelines: '',
        status: 'pending',
        performerNotes: '',
        supervisorVerifiedAt: '',
      );
    }
    return SupervisorReviewStepInfo(
      id: (json['id'] as num?)?.toInt() ?? 0,
      order: (json['order'] as num?)?.toInt() ?? 1,
      stageKey: (json['stage_key'] ?? 'ihram').toString(),
      nameAr: (json['name_ar'] ?? '').toString(),
      nameEn: (json['name_en'] ?? '').toString(),
      guidelines: (json['guidelines'] ?? '').toString(),
      status: (json['status'] ?? 'pending').toString(),
      performerNotes: (json['performer_notes'] ?? '').toString(),
      supervisorVerifiedAt: (json['supervisor_verified_at'] ?? '').toString(),
    );
  }
}

/// Comprehensive Evidence Details with location and context
class SupervisorReviewDetails {
  final int id;
  final int evidenceId;
  final int stepProgressId;
  final int assignmentId;
  final int requestId;
  final String requestNumber;
  final String packageType;
  final String requestStatus;
  final String beneficiaryName;
  final String beneficiaryCondition;
  final SupervisorReviewPerformer performer;
  final SupervisorReviewStepInfo step;
  final String fileType;
  final String caption;
  final String capturedAt;
  final String uploadedAt;
  final String verificationStatus;
  final String verifiedAt;
  final String verifierName;
  final String rejectionNotes;
  final String previewUrl;
  final SupervisorReviewLocation? location;
  final bool canVerify;
  final bool canReject;

  const SupervisorReviewDetails({
    required this.id,
    required this.evidenceId,
    required this.stepProgressId,
    required this.assignmentId,
    required this.requestId,
    required this.requestNumber,
    required this.packageType,
    required this.requestStatus,
    required this.beneficiaryName,
    required this.beneficiaryCondition,
    required this.performer,
    required this.step,
    required this.fileType,
    required this.caption,
    required this.capturedAt,
    required this.uploadedAt,
    required this.verificationStatus,
    required this.verifiedAt,
    required this.verifierName,
    required this.rejectionNotes,
    required this.previewUrl,
    this.location,
    required this.canVerify,
    required this.canReject,
  });

  factory SupervisorReviewDetails.fromJson(Map<String, dynamic> json) {
    final b = json['beneficiary'] as Map<String, dynamic>?;
    final loc = json['location'] as Map<String, dynamic>?;

    return SupervisorReviewDetails(
      id: (json['id'] as num?)?.toInt() ?? 0,
      evidenceId: (json['evidence_id'] ?? json['id'] as num?)?.toInt() ?? 0,
      stepProgressId: (json['step_progress_id'] as num?)?.toInt() ?? 0,
      assignmentId: (json['assignment_id'] as num?)?.toInt() ?? 0,
      requestId: (json['request_id'] as num?)?.toInt() ?? 0,
      requestNumber: (json['request_number'] ?? '').toString(),
      packageType: (json['package_type'] ?? '').toString(),
      requestStatus: (json['request_status'] ?? '').toString(),
      beneficiaryName: (b?['name'] ?? '').toString(),
      beneficiaryCondition: (b?['condition_type'] ?? '').toString(),
      performer: SupervisorReviewPerformer.fromJson(json['performer'] as Map<String, dynamic>?),
      step: SupervisorReviewStepInfo.fromJson(json['step'] as Map<String, dynamic>?),
      fileType: (json['file_type'] ?? 'image').toString(),
      caption: (json['caption'] ?? '').toString(),
      capturedAt: (json['captured_at'] ?? '').toString(),
      uploadedAt: (json['uploaded_at'] ?? '').toString(),
      verificationStatus: (json['verification_status'] ?? 'pending').toString(),
      verifiedAt: (json['verified_at'] ?? '').toString(),
      verifierName: (json['verifier_name'] ?? '').toString(),
      rejectionNotes: (json['rejection_notes'] ?? '').toString(),
      previewUrl: (json['preview_url'] ?? '').toString(),
      location: loc != null ? SupervisorReviewLocation.fromJson(loc) : null,
      canVerify: json['can_verify'] == true,
      canReject: json['can_reject'] == true,
    );
  }
}

/// Stage breakdown in Final Review readiness
class SupervisorFinalStageItem {
  final int stepProgressId;
  final int stepId;
  final int stepOrder;
  final String stepNameAr;
  final String stepNameEn;
  final bool isCompleted;
  final bool isVerified;
  final String supervisorVerifiedAt;
  final int totalEvidences;
  final int verifiedEvidences;
  final int pendingEvidences;
  final int rejectedEvidences;
  final bool canVerifyStage;

  const SupervisorFinalStageItem({
    required this.stepProgressId,
    required this.stepId,
    required this.stepOrder,
    required this.stepNameAr,
    required this.stepNameEn,
    required this.isCompleted,
    required this.isVerified,
    required this.supervisorVerifiedAt,
    required this.totalEvidences,
    required this.verifiedEvidences,
    required this.pendingEvidences,
    required this.rejectedEvidences,
    required this.canVerifyStage,
  });

  factory SupervisorFinalStageItem.fromJson(Map<String, dynamic> json) {
    return SupervisorFinalStageItem(
      stepProgressId: (json['step_progress_id'] as num?)?.toInt() ?? 0,
      stepId: (json['step_id'] as num?)?.toInt() ?? 0,
      stepOrder: (json['step_order'] as num?)?.toInt() ?? 1,
      stepNameAr: (json['step_name_ar'] ?? '').toString(),
      stepNameEn: (json['step_name_en'] ?? '').toString(),
      isCompleted: json['is_completed'] == true,
      isVerified: json['is_verified'] == true,
      supervisorVerifiedAt: (json['supervisor_verified_at'] ?? '').toString(),
      totalEvidences: (json['total_evidences'] as num?)?.toInt() ?? 0,
      verifiedEvidences: (json['verified_evidences'] as num?)?.toInt() ?? 0,
      pendingEvidences: (json['pending_evidences'] as num?)?.toInt() ?? 0,
      rejectedEvidences: (json['rejected_evidences'] as num?)?.toInt() ?? 0,
      canVerifyStage: json['can_verify_stage'] == true,
    );
  }
}

/// Final completion readiness and blockers summary
class SupervisorFinalReadiness {
  final int completedSteps;
  final int verifiedSteps;
  final int totalSteps;
  final bool allStepsCompleted;
  final bool allStepsVerified;
  final int totalEvidence;
  final int verifiedEvidence;
  final int pendingEvidence;
  final int rejectedEvidence;
  final bool allEvidenceVerified;
  final bool pdfGeneratorAvailable;
  final bool isReadyForCompletion;
  final bool isAlreadyCompleted;
  final List<String> blockers;

  const SupervisorFinalReadiness({
    this.completedSteps = 0,
    this.verifiedSteps = 0,
    this.totalSteps = 4,
    this.allStepsCompleted = false,
    this.allStepsVerified = false,
    this.totalEvidence = 0,
    this.verifiedEvidence = 0,
    this.pendingEvidence = 0,
    this.rejectedEvidence = 0,
    this.allEvidenceVerified = false,
    this.pdfGeneratorAvailable = true,
    this.isReadyForCompletion = false,
    this.isAlreadyCompleted = false,
    this.blockers = const [],
  });

  factory SupervisorFinalReadiness.fromJson(Map<String, dynamic>? json) {
    if (json == null) return const SupervisorFinalReadiness();
    final rawBlockers = json['blockers'] as List? ?? [];
    return SupervisorFinalReadiness(
      completedSteps: (json['completed_steps'] as num?)?.toInt() ?? 0,
      verifiedSteps: (json['verified_steps'] as num?)?.toInt() ?? 0,
      totalSteps: (json['total_steps'] as num?)?.toInt() ?? 4,
      allStepsCompleted: json['all_steps_completed'] == true,
      allStepsVerified: json['all_steps_verified'] == true,
      totalEvidence: (json['total_evidence'] as num?)?.toInt() ?? 0,
      verifiedEvidence: (json['verified_evidence'] as num?)?.toInt() ?? 0,
      pendingEvidence: (json['pending_evidence'] as num?)?.toInt() ?? 0,
      rejectedEvidence: (json['rejected_evidence'] as num?)?.toInt() ?? 0,
      allEvidenceVerified: json['all_evidence_verified'] == true,
      pdfGeneratorAvailable: json['pdf_generator_available'] != false,
      isReadyForCompletion: json['is_ready_for_completion'] == true,
      isAlreadyCompleted: json['is_already_completed'] == true,
      blockers: rawBlockers.map((b) => b.toString()).toList(),
    );
  }
}

/// Request card in Final Review workspace
class SupervisorFinalReviewItem {
  final int requestId;
  final String requestNumber;
  final String packageType;
  final String requestStatus;
  final String beneficiaryName;
  final String performerName;
  final SupervisorFinalReadiness readiness;
  final List<SupervisorFinalStageItem> stages;
  final String? certificateNumber;
  final String? certificateIssuedAt;

  const SupervisorFinalReviewItem({
    required this.requestId,
    required this.requestNumber,
    required this.packageType,
    required this.requestStatus,
    required this.beneficiaryName,
    required this.performerName,
    required this.readiness,
    required this.stages,
    this.certificateNumber,
    this.certificateIssuedAt,
  });

  factory SupervisorFinalReviewItem.fromJson(Map<String, dynamic> json) {
    final b = json['beneficiary'] as Map<String, dynamic>?;
    final p = json['performer'] as Map<String, dynamic>?;
    final cert = json['certificate'] as Map<String, dynamic>?;
    final rawStages = json['stages'] as List? ?? [];

    return SupervisorFinalReviewItem(
      requestId: (json['request_id'] as num?)?.toInt() ?? 0,
      requestNumber: (json['request_number'] ?? '').toString(),
      packageType: (json['package_type'] ?? '').toString(),
      requestStatus: (json['request_status'] ?? '').toString(),
      beneficiaryName: (b?['name'] ?? '').toString(),
      performerName: (p?['name'] ?? '—').toString(),
      readiness: SupervisorFinalReadiness.fromJson(json['readiness'] as Map<String, dynamic>?),
      stages: rawStages
          .whereType<Map<String, dynamic>>()
          .map((s) => SupervisorFinalStageItem.fromJson(s))
          .toList(),
      certificateNumber: cert?['number']?.toString(),
      certificateIssuedAt: cert?['issued_at']?.toString(),
    );
  }
}

/// Paginated Final Review Response
class SupervisorFinalReviewResponse {
  final List<SupervisorFinalReviewItem> items;
  final int page;
  final int perPage;
  final int total;
  final int totalPages;
  final bool hasMore;

  const SupervisorFinalReviewResponse({
    required this.items,
    required this.page,
    required this.perPage,
    required this.total,
    required this.totalPages,
    required this.hasMore,
  });

  factory SupervisorFinalReviewResponse.fromJson(Map<String, dynamic> json) {
    final rawItems = json['items'] as List? ?? [];
    return SupervisorFinalReviewResponse(
      items: rawItems
          .whereType<Map<String, dynamic>>()
          .map((item) => SupervisorFinalReviewItem.fromJson(item))
          .toList(),
      page: (json['page'] as num?)?.toInt() ?? 1,
      perPage: (json['per_page'] as num?)?.toInt() ?? 10,
      total: (json['total'] as num?)?.toInt() ?? 0,
      totalPages: (json['total_pages'] as num?)?.toInt() ?? 1,
      hasMore: json['has_more'] == true ||
          ((json['page'] as num?)?.toInt() ?? 1) < ((json['total_pages'] as num?)?.toInt() ?? 1),
    );
  }
}

/// Single Decision History log entry
class SupervisorReviewHistoryItem {
  final int id;
  final String actionType;
  final String targetEntity;
  final int targetId;
  final String actorName;
  final String actorRole;
  final String createdAt;
  final Map<String, dynamic> details;

  const SupervisorReviewHistoryItem({
    required this.id,
    required this.actionType,
    required this.targetEntity,
    required this.targetId,
    required this.actorName,
    required this.actorRole,
    required this.createdAt,
    required this.details,
  });

  factory SupervisorReviewHistoryItem.fromJson(Map<String, dynamic> json) {
    return SupervisorReviewHistoryItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      actionType: (json['action_type'] ?? '').toString(),
      targetEntity: (json['target_entity'] ?? '').toString(),
      targetId: (json['target_id'] as num?)?.toInt() ?? 0,
      actorName: (json['actor_name'] ?? 'المشرف المراجع').toString(),
      actorRole: (json['actor_role'] ?? 'supervisor').toString(),
      createdAt: (json['created_at'] ?? '').toString(),
      details: (json['details'] as Map<String, dynamic>?) ?? {},
    );
  }
}

/// Paginated Decision History Response
class SupervisorReviewHistoryResponse {
  final List<SupervisorReviewHistoryItem> items;
  final int page;
  final int perPage;
  final int total;
  final int totalPages;
  final bool hasMore;

  const SupervisorReviewHistoryResponse({
    required this.items,
    required this.page,
    required this.perPage,
    required this.total,
    required this.totalPages,
    required this.hasMore,
  });

  factory SupervisorReviewHistoryResponse.fromJson(Map<String, dynamic> json) {
    final rawItems = json['items'] as List? ?? [];
    return SupervisorReviewHistoryResponse(
      items: rawItems
          .whereType<Map<String, dynamic>>()
          .map((item) => SupervisorReviewHistoryItem.fromJson(item))
          .toList(),
      page: (json['page'] as num?)?.toInt() ?? 1,
      perPage: (json['per_page'] as num?)?.toInt() ?? 15,
      total: (json['total'] as num?)?.toInt() ?? 0,
      totalPages: (json['total_pages'] as num?)?.toInt() ?? 1,
      hasMore: json['has_more'] == true ||
          ((json['page'] as num?)?.toInt() ?? 1) < ((json['total_pages'] as num?)?.toInt() ?? 1),
    );
  }
}
