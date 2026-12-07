import '../../../core/config/api_config.dart';

/// Single Performer Application Item for queue and list views
class AdminPerformerApplicationItem {
  final int id;
  final int profileId;
  final int userId;
  final String fullName;
  final String email;
  final String phoneNumber;
  final String emergencyPhone;
  final String applicationStatus;
  final int experienceYears;
  final String identityType;
  final String identityNumber;
  final String identityIssuingCountryCode;
  final String accountStatus;
  final String? avatarUrl;
  final String reviewNotes;
  final int? reviewedBy;
  final String reviewedAt;
  final String createdAt;
  final String updatedAt;
  final List<String> permittedActions;

  const AdminPerformerApplicationItem({
    required this.id,
    required this.profileId,
    required this.userId,
    required this.fullName,
    required this.email,
    required this.phoneNumber,
    required this.emergencyPhone,
    required this.applicationStatus,
    required this.experienceYears,
    required this.identityType,
    required this.identityNumber,
    required this.identityIssuingCountryCode,
    required this.accountStatus,
    this.avatarUrl,
    required this.reviewNotes,
    this.reviewedBy,
    required this.reviewedAt,
    required this.createdAt,
    required this.updatedAt,
    required this.permittedActions,
  });

  factory AdminPerformerApplicationItem.fromJson(Map<String, dynamic> json) {
    final rawActions = json['permitted_actions'];
    final List<String> actions = [];
    if (rawActions is List) {
      for (final a in rawActions) {
        if (a != null) actions.add(a.toString());
      }
    }

    final rawAvatar = (json['avatar_url'] ??
            json['profile_image_url'] ??
            json['profile_image_path'] ??
            json['profile_image'])
        ?.toString();
    final resolvedAvatar = ApiConfig.resolveAssetUrl(rawAvatar);

    return AdminPerformerApplicationItem(
      id: int.tryParse(json['id']?.toString() ?? '') ?? 0,
      profileId: int.tryParse(json['profile_id']?.toString() ?? '') ?? 0,
      userId: int.tryParse(json['user_id']?.toString() ?? '') ?? 0,
      fullName: json['full_name']?.toString() ?? '',
      email: json['email']?.toString() ?? '',
      phoneNumber: json['phone_number']?.toString() ?? '',
      emergencyPhone: json['emergency_phone']?.toString() ?? '',
      applicationStatus: json['application_status']?.toString() ?? 'pending_review',
      experienceYears: int.tryParse(json['experience_years']?.toString() ?? '') ?? 0,
      identityType: json['identity_type']?.toString() ?? '',
      identityNumber: json['identity_number']?.toString() ?? '',
      identityIssuingCountryCode: json['identity_issuing_country_code']?.toString() ?? '',
      accountStatus: json['account_status']?.toString() ?? 'active',
      avatarUrl: resolvedAvatar,
      reviewNotes: json['review_notes']?.toString() ?? '',
      reviewedBy: json['reviewed_by'] != null ? int.tryParse(json['reviewed_by'].toString()) : null,
      reviewedAt: json['reviewed_at']?.toString() ?? '',
      createdAt: json['created_at']?.toString() ?? '',
      updatedAt: json['updated_at']?.toString() ?? '',
      permittedActions: actions,
    );
  }
}

/// Aggregate Metrics for Performer Applications
class AdminPerformerApplicationMetrics {
  final int total;
  final int pendingReview;
  final int approved;
  final int rejected;
  final int suspended;

  const AdminPerformerApplicationMetrics({
    required this.total,
    required this.pendingReview,
    required this.approved,
    required this.rejected,
    required this.suspended,
  });

  factory AdminPerformerApplicationMetrics.fromJson(Map<String, dynamic> json) {
    return AdminPerformerApplicationMetrics(
      total: int.tryParse(json['total']?.toString() ?? '') ?? 0,
      pendingReview: int.tryParse(json['pending_review']?.toString() ?? '') ?? 0,
      approved: int.tryParse(json['approved']?.toString() ?? '') ?? 0,
      rejected: int.tryParse(json['rejected']?.toString() ?? '') ?? 0,
      suspended: int.tryParse(json['suspended']?.toString() ?? '') ?? 0,
    );
  }
}

/// Paginated Performer Applications Listing Model
class AdminPerformerApplicationsPageModel {
  final List<AdminPerformerApplicationItem> items;
  final AdminPerformerApplicationMetrics metrics;
  final int page;
  final int perPage;
  final int total;
  final int totalPages;
  final Map<String, String> filters;

  const AdminPerformerApplicationsPageModel({
    required this.items,
    required this.metrics,
    required this.page,
    required this.perPage,
    required this.total,
    required this.totalPages,
    required this.filters,
  });

  factory AdminPerformerApplicationsPageModel.fromJson(Map<String, dynamic> json) {
    final rawItems = json['items'];
    final List<AdminPerformerApplicationItem> parsedItems = [];
    if (rawItems is List) {
      for (final it in rawItems) {
        if (it is Map<String, dynamic>) {
          parsedItems.add(AdminPerformerApplicationItem.fromJson(it));
        }
      }
    }

    final rawMetrics = json['metrics'];
    final metrics = (rawMetrics is Map<String, dynamic>)
        ? AdminPerformerApplicationMetrics.fromJson(rawMetrics)
        : const AdminPerformerApplicationMetrics(
            total: 0,
            pendingReview: 0,
            approved: 0,
            rejected: 0,
            suspended: 0,
          );

    final rawPagination = json['pagination'];
    final int page = (rawPagination is Map) ? (int.tryParse(rawPagination['page']?.toString() ?? '') ?? 1) : 1;
    final int perPage = (rawPagination is Map) ? (int.tryParse(rawPagination['per_page']?.toString() ?? '') ?? 15) : 15;
    final int total = (rawPagination is Map) ? (int.tryParse(rawPagination['total']?.toString() ?? '') ?? parsedItems.length) : parsedItems.length;
    final int totalPages = (rawPagination is Map) ? (int.tryParse(rawPagination['total_pages']?.toString() ?? '') ?? 1) : 1;

    final rawFilters = json['filters'];
    final Map<String, String> filters = {};
    if (rawFilters is Map) {
      rawFilters.forEach((k, v) {
        if (v != null) filters[k.toString()] = v.toString();
      });
    }

    return AdminPerformerApplicationsPageModel(
      items: parsedItems,
      metrics: metrics,
      page: page,
      perPage: perPage,
      total: total,
      totalPages: totalPages,
      filters: filters,
    );
  }
}

/// Performer Document Verification Item
class AdminPerformerDocumentItem {
  final int id;
  final String documentType;
  final String fileName;
  final int fileSizeKb;
  final String mimeType;
  final String verificationStatus;
  final String uploadedAt;
  final String viewUrl;
  final String? fileUrl;

  const AdminPerformerDocumentItem({
    required this.id,
    required this.documentType,
    required this.fileName,
    required this.fileSizeKb,
    required this.mimeType,
    required this.verificationStatus,
    required this.uploadedAt,
    required this.viewUrl,
    this.fileUrl,
  });

  String? get resolvedFileUrl => ApiConfig.resolveAssetUrl(fileUrl ?? viewUrl);

  bool get isImage =>
      mimeType.toLowerCase().startsWith('image/') ||
      fileName.toLowerCase().endsWith('.jpg') ||
      fileName.toLowerCase().endsWith('.jpeg') ||
      fileName.toLowerCase().endsWith('.png') ||
      fileName.toLowerCase().endsWith('.webp');

  bool get isPdf =>
      mimeType.toLowerCase().contains('pdf') ||
      fileName.toLowerCase().endsWith('.pdf');

  factory AdminPerformerDocumentItem.fromJson(Map<String, dynamic> json) {
    final rawUrl = json['view_url']?.toString() ?? '';
    final resolvedUrl = ApiConfig.resolveAssetUrl(rawUrl) ?? rawUrl;
    final fileUrl = json['file_url']?.toString();

    return AdminPerformerDocumentItem(
      id: int.tryParse(json['id']?.toString() ?? '') ?? 0,
      documentType: json['document_type']?.toString() ?? '',
      fileName: json['file_name']?.toString() ?? '',
      fileSizeKb: int.tryParse(json['file_size_kb']?.toString() ?? '') ?? 0,
      mimeType: json['mime_type']?.toString() ?? '',
      verificationStatus: json['verification_status']?.toString() ?? 'pending',
      uploadedAt: json['uploaded_at']?.toString() ?? '',
      viewUrl: resolvedUrl,
      fileUrl: fileUrl,
    );
  }
}

/// Audit Log Record for Administrative Review Decisions
class AdminReviewDecisionAuditItem {
  final int id;
  final String actionType;
  final String targetEntity;
  final int? targetId;
  final String actorName;
  final String actorRole;
  final Map<String, dynamic>? details;
  final String createdAt;

  const AdminReviewDecisionAuditItem({
    required this.id,
    required this.actionType,
    required this.targetEntity,
    this.targetId,
    required this.actorName,
    required this.actorRole,
    this.details,
    required this.createdAt,
  });

  factory AdminReviewDecisionAuditItem.fromJson(Map<String, dynamic> json) {
    Map<String, dynamic>? detailsMap;
    final rawDetails = json['details'];
    if (rawDetails is Map<String, dynamic>) {
      detailsMap = rawDetails;
    }

    return AdminReviewDecisionAuditItem(
      id: int.tryParse(json['id']?.toString() ?? '') ?? 0,
      actionType: json['action_type']?.toString() ?? '',
      targetEntity: json['target_entity']?.toString() ?? '',
      targetId: json['target_id'] != null ? int.tryParse(json['target_id'].toString()) : null,
      actorName: json['actor_name']?.toString() ?? 'System',
      actorRole: json['actor_role']?.toString() ?? '',
      details: detailsMap,
      createdAt: json['created_at']?.toString() ?? '',
    );
  }
}

/// Performer Application Details Aggregate
class AdminPerformerApplicationDetailsModel {
  final AdminPerformerApplicationItem application;
  final int totalAssignments;
  final int activeAssignments;
  final int completedAssignments;
  final List<AdminPerformerDocumentItem> documents;
  final List<AdminReviewDecisionAuditItem> auditHistory;
  final List<String> permittedActions;

  const AdminPerformerApplicationDetailsModel({
    required this.application,
    required this.totalAssignments,
    required this.activeAssignments,
    required this.completedAssignments,
    required this.documents,
    required this.auditHistory,
    required this.permittedActions,
  });

  factory AdminPerformerApplicationDetailsModel.fromJson(Map<String, dynamic> json) {
    final rawApp = json['application'] as Map<String, dynamic>? ?? {};
    final app = AdminPerformerApplicationItem.fromJson(rawApp);

    final rawAssign = json['assignments_summary'] as Map<String, dynamic>? ?? {};
    final totalAssign = int.tryParse(rawAssign['total']?.toString() ?? '') ?? 0;
    final activeAssign = int.tryParse(rawAssign['active']?.toString() ?? '') ?? 0;
    final completedAssign = int.tryParse(rawAssign['completed']?.toString() ?? '') ?? 0;

    final rawDocs = json['documents'];
    final List<AdminPerformerDocumentItem> docs = [];
    if (rawDocs is List) {
      for (final d in rawDocs) {
        if (d is Map<String, dynamic>) {
          docs.add(AdminPerformerDocumentItem.fromJson(d));
        }
      }
    }

    final rawAudit = json['audit_history'];
    final List<AdminReviewDecisionAuditItem> audit = [];
    if (rawAudit is List) {
      for (final a in rawAudit) {
        if (a is Map<String, dynamic>) {
          audit.add(AdminReviewDecisionAuditItem.fromJson(a));
        }
      }
    }

    final rawActions = json['permitted_actions'];
    final List<String> actions = [];
    if (rawActions is List) {
      for (final ac in rawActions) {
        if (ac != null) actions.add(ac.toString());
      }
    }

    return AdminPerformerApplicationDetailsModel(
      application: app,
      totalAssignments: totalAssign,
      activeAssignments: activeAssign,
      completedAssignments: completedAssign,
      documents: docs,
      auditHistory: audit,
      permittedActions: actions.isNotEmpty ? actions : app.permittedActions,
    );
  }
}

/// Ritual & Evidence Oversight Item (Read-Only for General Admin)
class AdminRitualOversightItem {
  final int assignmentId;
  final int requestId;
  final String requestNumber;
  final String performerName;
  final String performerPhone;
  final String? performerAvatar;
  final String beneficiaryName;
  final String beneficiaryCondition;
  final String assignmentStatus;
  final String assignedAt;
  final String startedAt;
  final int completedSteps;
  final int totalSteps;
  final String currentStageKey;
  final String currentStageAr;
  final String currentStageEn;
  final int totalEvidences;
  final int verifiedEvidences;
  final int pendingEvidences;
  final String supervisorState;

  const AdminRitualOversightItem({
    required this.assignmentId,
    required this.requestId,
    required this.requestNumber,
    required this.performerName,
    required this.performerPhone,
    this.performerAvatar,
    required this.beneficiaryName,
    required this.beneficiaryCondition,
    required this.assignmentStatus,
    required this.assignedAt,
    required this.startedAt,
    required this.completedSteps,
    required this.totalSteps,
    required this.currentStageKey,
    required this.currentStageAr,
    required this.currentStageEn,
    required this.totalEvidences,
    required this.verifiedEvidences,
    required this.pendingEvidences,
    required this.supervisorState,
  });

  factory AdminRitualOversightItem.fromJson(Map<String, dynamic> json) {
    final rawAvatar = json['performer_avatar']?.toString();
    final resolvedAvatar = ApiConfig.resolveAssetUrl(rawAvatar);

    return AdminRitualOversightItem(
      assignmentId: int.tryParse(json['assignment_id']?.toString() ?? '') ?? 0,
      requestId: int.tryParse(json['request_id']?.toString() ?? '') ?? 0,
      requestNumber: json['request_number']?.toString() ?? '',
      performerName: json['performer_name']?.toString() ?? '',
      performerPhone: json['performer_phone']?.toString() ?? '',
      performerAvatar: resolvedAvatar,
      beneficiaryName: json['beneficiary_name']?.toString() ?? '',
      beneficiaryCondition: json['beneficiary_condition']?.toString() ?? '',
      assignmentStatus: json['assignment_status']?.toString() ?? '',
      assignedAt: json['assigned_at']?.toString() ?? '',
      startedAt: json['started_at']?.toString() ?? '',
      completedSteps: int.tryParse(json['completed_steps']?.toString() ?? '') ?? 0,
      totalSteps: int.tryParse(json['total_steps']?.toString() ?? '') ?? 4,
      currentStageKey: json['current_stage_key']?.toString() ?? 'ihram',
      currentStageAr: json['current_stage_ar']?.toString() ?? '',
      currentStageEn: json['current_stage_en']?.toString() ?? '',
      totalEvidences: int.tryParse(json['total_evidences']?.toString() ?? '') ?? 0,
      verifiedEvidences: int.tryParse(json['verified_evidences']?.toString() ?? '') ?? 0,
      pendingEvidences: int.tryParse(json['pending_evidences']?.toString() ?? '') ?? 0,
      supervisorState: json['supervisor_state']?.toString() ?? 'in_progress',
    );
  }
}

/// Consolidated Reviews & Operational Oversight Model
class AdminReviewsOverviewModel {
  // Performer application metrics
  final int totalApplications;
  final int pendingApplications;
  final int approvedPerformers;
  final int rejectedApplications;
  final int suspendedPerformers;

  // Ritual oversight metrics
  final int activeExecutions;
  final int completedExecutions;

  // Evidence oversight metrics
  final int totalEvidences;
  final int verifiedEvidences;
  final int pendingEvidences;
  final int rejectedEvidences;

  // History metrics
  final int totalDecisionRecords;

  // Real oversight data
  final List<AdminRitualOversightItem> activeExecutionsList;
  final List<AdminReviewDecisionAuditItem> recentHistory;

  const AdminReviewsOverviewModel({
    required this.totalApplications,
    required this.pendingApplications,
    required this.approvedPerformers,
    required this.rejectedApplications,
    required this.suspendedPerformers,
    required this.activeExecutions,
    required this.completedExecutions,
    required this.totalEvidences,
    required this.verifiedEvidences,
    required this.pendingEvidences,
    required this.rejectedEvidences,
    required this.totalDecisionRecords,
    required this.activeExecutionsList,
    required this.recentHistory,
  });

  factory AdminReviewsOverviewModel.fromJson(Map<String, dynamic> json) {
    final rawMetrics = json['metrics'] as Map<String, dynamic>? ?? {};

    final rawActive = json['active_executions'];
    final List<AdminRitualOversightItem> activeList = [];
    if (rawActive is List) {
      for (final a in rawActive) {
        if (a is Map<String, dynamic>) {
          activeList.add(AdminRitualOversightItem.fromJson(a));
        }
      }
    }

    final rawHistory = json['recent_history'];
    final List<AdminReviewDecisionAuditItem> history = [];
    if (rawHistory is List) {
      for (final h in rawHistory) {
        if (h is Map<String, dynamic>) {
          history.add(AdminReviewDecisionAuditItem.fromJson(h));
        }
      }
    }

    return AdminReviewsOverviewModel(
      totalApplications: int.tryParse(rawMetrics['total_applications']?.toString() ?? '') ?? 0,
      pendingApplications: int.tryParse(rawMetrics['pending_applications']?.toString() ?? '') ?? 0,
      approvedPerformers: int.tryParse(rawMetrics['approved_performers']?.toString() ?? '') ?? 0,
      rejectedApplications: int.tryParse(rawMetrics['rejected_applications']?.toString() ?? '') ?? 0,
      suspendedPerformers: int.tryParse(rawMetrics['suspended_performers']?.toString() ?? '') ?? 0,
      activeExecutions: int.tryParse(rawMetrics['active_executions']?.toString() ?? '') ?? 0,
      completedExecutions: int.tryParse(rawMetrics['completed_executions']?.toString() ?? '') ?? 0,
      totalEvidences: int.tryParse(rawMetrics['total_evidences']?.toString() ?? '') ?? 0,
      verifiedEvidences: int.tryParse(rawMetrics['verified_evidences']?.toString() ?? '') ?? 0,
      pendingEvidences: int.tryParse(rawMetrics['pending_evidences']?.toString() ?? '') ?? 0,
      rejectedEvidences: int.tryParse(rawMetrics['rejected_evidences']?.toString() ?? '') ?? 0,
      totalDecisionRecords: int.tryParse(rawMetrics['total_decision_records']?.toString() ?? '') ?? history.length,
      activeExecutionsList: activeList,
      recentHistory: history,
    );
  }
}
