import '../../../core/config/api_config.dart';

/// Operational KPI metrics for the Field Supervisor
class SupervisorMetrics {
  final int assignedTasks;
  final int pendingEvidenceReviews;
  final int stagesAwaitingVerification;
  final int completedReviews;
  final int attentionRequired;

  const SupervisorMetrics({
    this.assignedTasks = 0,
    this.pendingEvidenceReviews = 0,
    this.stagesAwaitingVerification = 0,
    this.completedReviews = 0,
    this.attentionRequired = 0,
  });

  factory SupervisorMetrics.fromJson(Map<String, dynamic>? json) {
    if (json == null) return const SupervisorMetrics();
    return SupervisorMetrics(
      assignedTasks: (json['assigned_tasks'] as num?)?.toInt() ?? 0,
      pendingEvidenceReviews: (json['pending_evidence_reviews'] as num?)?.toInt() ?? 0,
      stagesAwaitingVerification: (json['stages_awaiting_verification'] as num?)?.toInt() ?? 0,
      completedReviews: (json['completed_reviews'] as num?)?.toInt() ?? 0,
      attentionRequired: (json['attention_required'] as num?)?.toInt() ?? 0,
    );
  }
}

/// An item in the Supervisor Priority Review Queue
class SupervisorReviewQueueItem {
  final int evidenceId;
  final int requestId;
  final int assignmentId;
  final int stepProgressId;
  final String requestNumber;
  final String beneficiaryName;
  final int performerId;
  final String performerName;
  final String? performerAvatar;
  final int stepOrder;
  final String stageKey;
  final String stageNameAr;
  final String stageNameEn;
  final String fileType;
  final String fileUrl;
  final String caption;
  final String submittedAt;
  final String verificationStatus;

  const SupervisorReviewQueueItem({
    required this.evidenceId,
    required this.requestId,
    required this.assignmentId,
    required this.stepProgressId,
    required this.requestNumber,
    required this.beneficiaryName,
    required this.performerId,
    required this.performerName,
    this.performerAvatar,
    required this.stepOrder,
    required this.stageKey,
    required this.stageNameAr,
    required this.stageNameEn,
    required this.fileType,
    required this.fileUrl,
    required this.caption,
    required this.submittedAt,
    required this.verificationStatus,
  });

  factory SupervisorReviewQueueItem.fromJson(Map<String, dynamic> json) {
    return SupervisorReviewQueueItem(
      evidenceId: (json['evidence_id'] as num?)?.toInt() ?? 0,
      requestId: (json['request_id'] as num?)?.toInt() ?? 0,
      assignmentId: (json['assignment_id'] as num?)?.toInt() ?? 0,
      stepProgressId: (json['step_progress_id'] as num?)?.toInt() ?? 0,
      requestNumber: (json['request_number'] ?? '').toString(),
      beneficiaryName: (json['beneficiary_name'] ?? '').toString(),
      performerId: (json['performer_id'] as num?)?.toInt() ?? 0,
      performerName: (json['performer_name'] ?? '').toString(),
      performerAvatar: ApiConfig.resolveAssetUrl(json['performer_avatar']?.toString()),
      stepOrder: (json['step_order'] as num?)?.toInt() ?? 1,
      stageKey: (json['stage_key'] ?? 'ihram').toString(),
      stageNameAr: (json['stage_name_ar'] ?? '').toString(),
      stageNameEn: (json['stage_name_en'] ?? '').toString(),
      fileType: (json['file_type'] ?? 'image').toString(),
      fileUrl: (json['file_url'] ?? '').toString(),
      caption: (json['caption'] ?? '').toString(),
      submittedAt: (json['submitted_at'] ?? '').toString(),
      verificationStatus: (json['verification_status'] ?? 'pending').toString(),
    );
  }
}

/// Recent Supervisor Activity / Decision Audit Trail
class SupervisorActivityItem {
  final int evidenceId;
  final String requestNumber;
  final String performerName;
  final String stepNameAr;
  final String stepNameEn;
  final String action;
  final String verifiedAt;
  final String verifierName;
  final String notes;

  const SupervisorActivityItem({
    required this.evidenceId,
    required this.requestNumber,
    required this.performerName,
    required this.stepNameAr,
    required this.stepNameEn,
    required this.action,
    required this.verifiedAt,
    required this.verifierName,
    required this.notes,
  });

  factory SupervisorActivityItem.fromJson(Map<String, dynamic> json) {
    return SupervisorActivityItem(
      evidenceId: (json['evidence_id'] as num?)?.toInt() ?? 0,
      requestNumber: (json['request_number'] ?? '').toString(),
      performerName: (json['performer_name'] ?? '').toString(),
      stepNameAr: (json['step_name_ar'] ?? '').toString(),
      stepNameEn: (json['step_name_en'] ?? '').toString(),
      action: (json['action'] ?? '').toString(),
      verifiedAt: (json['verified_at'] ?? '').toString(),
      verifierName: (json['verifier_name'] ?? 'Supervisor').toString(),
      notes: (json['notes'] ?? '').toString(),
    );
  }
}

/// Profile summary of the authenticated supervisor
class SupervisorProfile {
  final int id;
  final String fullName;
  final String email;
  final String roleCode;
  final String roleTitleAr;
  final String roleTitleEn;
  final String? avatarUrl;

  const SupervisorProfile({
    required this.id,
    required this.fullName,
    required this.email,
    required this.roleCode,
    required this.roleTitleAr,
    required this.roleTitleEn,
    this.avatarUrl,
  });

  factory SupervisorProfile.fromJson(Map<String, dynamic>? json) {
    if (json == null) {
      return const SupervisorProfile(
        id: 0,
        fullName: 'Supervisor',
        email: '',
        roleCode: 'supervisor',
        roleTitleAr: 'المشرف المراجع',
        roleTitleEn: 'Ritual Reviewer & Field Supervisor',
      );
    }
    return SupervisorProfile(
      id: (json['id'] as num?)?.toInt() ?? 0,
      fullName: (json['full_name'] ?? 'Supervisor').toString(),
      email: (json['email'] ?? '').toString(),
      roleCode: (json['role_code'] ?? 'supervisor').toString(),
      roleTitleAr: (json['role_title_ar'] ?? 'المشرف المراجع').toString(),
      roleTitleEn: (json['role_title_en'] ?? 'Ritual Reviewer & Field Supervisor').toString(),
      avatarUrl: ApiConfig.resolveAssetUrl(json['avatar_url']?.toString()),
    );
  }
}

/// Aggregate Dashboard Payload from /api/v1/supervisor/dashboard.php
class SupervisorDashboardData {
  final SupervisorMetrics metrics;
  final List<SupervisorReviewQueueItem> priorityQueue;
  final List<SupervisorActivityItem> recentActivity;
  final SupervisorProfile profile;
  final int unreadNotificationsCount;

  const SupervisorDashboardData({
    required this.metrics,
    required this.priorityQueue,
    required this.recentActivity,
    required this.profile,
    required this.unreadNotificationsCount,
  });

  factory SupervisorDashboardData.fromJson(Map<String, dynamic> json) {
    final rawQueue = json['priority_queue'] as List? ?? [];
    final rawRecent = json['recent_activity'] as List? ?? [];

    return SupervisorDashboardData(
      metrics: SupervisorMetrics.fromJson(json['metrics'] as Map<String, dynamic>?),
      priorityQueue: rawQueue
          .whereType<Map<String, dynamic>>()
          .map((item) => SupervisorReviewQueueItem.fromJson(item))
          .toList(),
      recentActivity: rawRecent
          .whereType<Map<String, dynamic>>()
          .map((item) => SupervisorActivityItem.fromJson(item))
          .toList(),
      profile: SupervisorProfile.fromJson(json['supervisor_profile'] as Map<String, dynamic>?),
      unreadNotificationsCount: (json['notifications_unread_count'] as num?)?.toInt() ?? 0,
    );
  }
}
