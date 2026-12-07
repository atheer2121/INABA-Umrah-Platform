/// Data models for the Performer Dashboard (Phase 1)
/// Strictly maps real backend fields from PerformerDashboardService & PerformerDashboardRepository.
class PerformerDashboardModel {
  final PerformerMetricsModel metrics;
  final List<PerformerAssignmentItemModel> recentAssignments;
  final PerformerAssignmentItemModel? nextAssignment;
  final PerformerProfileModel? profile;
  final bool isApiProvisioned;
  final int unreadNotificationsCount;

  const PerformerDashboardModel({
    required this.metrics,
    required this.recentAssignments,
    this.nextAssignment,
    this.profile,
    this.isApiProvisioned = true,
    this.unreadNotificationsCount = 0,
  });

  factory PerformerDashboardModel.fromJson(
    Map<String, dynamic> json, {
    int unreadNotificationsCount = 0,
  }) {
    final rawMetrics = json['metrics'] is Map<String, dynamic>
        ? json['metrics'] as Map<String, dynamic>
        : <String, dynamic>{};

    final rawAssignments = json['recent_assignments'] is List
        ? json['recent_assignments'] as List
        : (json['assignments'] is List ? json['assignments'] as List : []);

    final assignments = rawAssignments
        .whereType<Map<String, dynamic>>()
        .map((a) => PerformerAssignmentItemModel.fromJson(a))
        .toList();

    PerformerProfileModel? profile;
    if (json['profile'] is Map<String, dynamic>) {
      profile = PerformerProfileModel.fromJson(json['profile'] as Map<String, dynamic>);
    }

    // Determine the "next / active" assignment from real data:
    // Highest priority: in_progress, then accepted, then latest assigned
    PerformerAssignmentItemModel? next;
    try {
      next = assignments.firstWhere(
        (a) => a.isInProgress,
        orElse: () => assignments.firstWhere(
          (a) => a.isAccepted,
          orElse: () => assignments.firstWhere(
            (a) => a.isAssigned,
            orElse: () => assignments.isNotEmpty ? assignments.first : throw StateError('none'),
          ),
        ),
      );
    } catch (_) {
      next = null;
    }

    return PerformerDashboardModel(
      metrics: PerformerMetricsModel.fromJson(rawMetrics),
      recentAssignments: assignments,
      nextAssignment: next,
      profile: profile,
      isApiProvisioned: true,
      unreadNotificationsCount: unreadNotificationsCount,
    );
  }

  factory PerformerDashboardModel.unprovisioned({int unreadNotificationsCount = 0}) {
    return PerformerDashboardModel(
      metrics: const PerformerMetricsModel.empty(),
      recentAssignments: const [],
      nextAssignment: null,
      profile: null,
      isApiProvisioned: false,
      unreadNotificationsCount: unreadNotificationsCount,
    );
  }

  factory PerformerDashboardModel.empty({int unreadNotificationsCount = 0}) {
    return PerformerDashboardModel(
      metrics: const PerformerMetricsModel.empty(),
      recentAssignments: const [],
      nextAssignment: null,
      profile: null,
      isApiProvisioned: true,
      unreadNotificationsCount: unreadNotificationsCount,
    );
  }

  PerformerDashboardModel copyWith({
    PerformerMetricsModel? metrics,
    List<PerformerAssignmentItemModel>? recentAssignments,
    PerformerAssignmentItemModel? nextAssignment,
    PerformerProfileModel? profile,
    bool? isApiProvisioned,
    int? unreadNotificationsCount,
  }) {
    return PerformerDashboardModel(
      metrics: metrics ?? this.metrics,
      recentAssignments: recentAssignments ?? this.recentAssignments,
      nextAssignment: nextAssignment ?? this.nextAssignment,
      profile: profile ?? this.profile,
      isApiProvisioned: isApiProvisioned ?? this.isApiProvisioned,
      unreadNotificationsCount: unreadNotificationsCount ?? this.unreadNotificationsCount,
    );
  }
}

/// Operational Profile Data for Performer from Backend API
class PerformerProfileModel {
  final int userId;
  final String fullName;
  final String email;
  final String phoneNumber;
  final String applicationStatus;
  final String accountStatus;
  final String availability;
  final int experienceYears;
  final String? avatarUrl;
  final String? profileImagePath;
  final String? identityType;
  final String? identityNumber;
  final String? identityIssuingCountryCode;
  final String? emergencyPhone;

  const PerformerProfileModel({
    required this.userId,
    required this.fullName,
    required this.email,
    required this.phoneNumber,
    required this.applicationStatus,
    required this.accountStatus,
    required this.availability,
    required this.experienceYears,
    this.avatarUrl,
    this.profileImagePath,
    this.identityType,
    this.identityNumber,
    this.identityIssuingCountryCode,
    this.emergencyPhone,
  });

  factory PerformerProfileModel.fromJson(Map<String, dynamic> json) {
    final avatar = json['avatar_url']?.toString() ?? json['profile_image_path']?.toString();
    final profileImg = json['profile_image_path']?.toString() ?? json['avatar_url']?.toString();
    return PerformerProfileModel(
      userId: int.tryParse(json['user_id']?.toString() ?? '0') ?? 0,
      fullName: json['full_name']?.toString() ?? '',
      email: json['email']?.toString() ?? '',
      phoneNumber: json['phone_number']?.toString() ?? '',
      applicationStatus: json['application_status']?.toString() ?? 'approved',
      accountStatus: json['account_status']?.toString() ?? 'active',
      availability: json['availability']?.toString() ?? 'available',
      experienceYears: int.tryParse(json['experience_years']?.toString() ?? '0') ?? 0,
      avatarUrl: avatar,
      profileImagePath: profileImg,
      identityType: json['identity_type']?.toString(),
      identityNumber: json['identity_number']?.toString(),
      identityIssuingCountryCode: json['identity_issuing_country_code']?.toString(),
      emergencyPhone: json['emergency_phone']?.toString(),
    );
  }

  bool get isApproved => applicationStatus == 'approved';
  bool get isUnderReview => applicationStatus == 'under_review' || applicationStatus == 'pending_review';
  bool get isSuspended => applicationStatus == 'suspended' || accountStatus == 'suspended';
  bool get isRejected => applicationStatus == 'rejected';
  bool get isAvailable => availability == 'available';
}

/// 4 Core Operational Metric Cards matching Approved Reference
class PerformerMetricsModel {
  final int total;
  final int assigned;
  final int accepted;
  final int inProgress;
  final int completed;

  const PerformerMetricsModel({
    this.total = 0,
    this.assigned = 0,
    this.accepted = 0,
    this.inProgress = 0,
    this.completed = 0,
  });

  const PerformerMetricsModel.empty()
      : total = 0,
        assigned = 0,
        accepted = 0,
        inProgress = 0,
        completed = 0;

  factory PerformerMetricsModel.fromJson(Map<String, dynamic> json) {
    int extractCount(dynamic item) {
      if (item is int) return item;
      if (item is Map && item['count'] != null) {
        return int.tryParse(item['count'].toString()) ?? 0;
      }
      return int.tryParse(item?.toString() ?? '0') ?? 0;
    }

    return PerformerMetricsModel(
      total: extractCount(json['total']),
      assigned: extractCount(json['assigned']),
      accepted: extractCount(json['accepted']),
      inProgress: extractCount(json['in_progress']),
      completed: extractCount(json['completed']),
    );
  }
}

/// Single Assignment Item matching backend schema:
/// request_assignments JOIN umrah_requests JOIN beneficiaries JOIN users
class PerformerAssignmentItemModel {
  final int assignmentId;
  final int requestId;
  final String requestNumber;
  final String assignmentStatus;
  final String beneficiaryName;
  final String? beneficiaryCondition;
  final String requesterName;
  final DateTime? assignedAt;
  final String? proxyReason;
  final String? specialSupplications;
  final String? city;
  final String? approvedExecutionDate;
  final String? preferredDate;
  final bool isExecutionUnlocked;
  final String? executionWaitingReason;
  final int? daysRemaining;
  final bool canStartExecution;

  const PerformerAssignmentItemModel({
    required this.assignmentId,
    required this.requestId,
    required this.requestNumber,
    required this.assignmentStatus,
    required this.beneficiaryName,
    this.beneficiaryCondition,
    required this.requesterName,
    this.assignedAt,
    this.proxyReason,
    this.specialSupplications,
    this.city,
    this.approvedExecutionDate,
    this.preferredDate,
    this.isExecutionUnlocked = true,
    this.executionWaitingReason,
    this.daysRemaining,
    this.canStartExecution = false,
  });

  factory PerformerAssignmentItemModel.fromJson(Map<String, dynamic> json) {
    DateTime? parseDate(dynamic val) {
      if (val == null) return null;
      try {
        return DateTime.tryParse(val.toString());
      } catch (_) {
        return null;
      }
    }

    final status = json['assignment_status']?.toString().toLowerCase().trim() ?? 'assigned';
    final rawPerm = json['permitted_actions'] is Map<String, dynamic>
        ? json['permitted_actions'] as Map<String, dynamic>
        : <String, dynamic>{};

    final isUnlocked = json['is_execution_unlocked'] == true ||
        status == 'in_progress' ||
        status == 'completed';

    final canStart = rawPerm['can_start_execution'] == true ||
        (status == 'accepted' && isUnlocked);

    return PerformerAssignmentItemModel(
      assignmentId: json['assignment_id'] is int
          ? json['assignment_id']
          : int.tryParse(json['assignment_id']?.toString() ?? json['id']?.toString() ?? '0') ?? 0,
      requestId: json['request_id'] is int
          ? json['request_id']
          : int.tryParse(json['request_id']?.toString() ?? '0') ?? 0,
      requestNumber: json['request_number']?.toString() ?? '',
      assignmentStatus: status,
      beneficiaryName: json['beneficiary_name']?.toString() ?? '—',
      beneficiaryCondition: json['beneficiary_condition']?.toString(),
      requesterName: json['requester_name']?.toString() ?? '—',
      assignedAt: parseDate(json['assigned_at']),
      proxyReason: json['proxy_reason']?.toString(),
      specialSupplications: json['special_supplications']?.toString(),
      city: json['city']?.toString() ?? json['location']?.toString(),
      approvedExecutionDate: json['approved_execution_date']?.toString(),
      preferredDate: json['preferred_date']?.toString(),
      isExecutionUnlocked: isUnlocked,
      executionWaitingReason: json['execution_waiting_reason']?.toString(),
      daysRemaining: json['days_remaining'] != null
          ? int.tryParse(json['days_remaining'].toString())
          : null,
      canStartExecution: canStart,
    );
  }

  bool get isAssigned => assignmentStatus == 'assigned' || assignmentStatus == 'pending';
  bool get isAccepted => assignmentStatus == 'accepted';
  bool get isInProgress => assignmentStatus == 'in_progress';
  bool get isCompleted => assignmentStatus == 'completed';
  bool get isCancelled => assignmentStatus == 'cancelled';
}
