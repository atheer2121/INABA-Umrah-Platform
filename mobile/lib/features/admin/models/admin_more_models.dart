import '../../../core/config/api_config.dart';

// ============================================================================
// 1. FIELD ASSIGNMENTS MODELS
// ============================================================================

class AdminAssignmentItem {
  final int id;
  final int assignmentId;
  final int requestId;
  final String requestNumber;
  final String requestStatus;
  final int performerId;
  final String performerName;
  final String performerEmail;
  final String performerPhone;
  final String? performerAvatar;
  final String beneficiaryName;
  final String beneficiaryCondition;
  final String requesterName;
  final String requesterEmail;
  final String assignmentStatus;
  final String approvedExecutionDate;
  final String preferredDate;
  final String assignedAt;
  final String acceptedAt;
  final String declinedAt;
  final String startedAt;
  final String completedAt;
  final List<String> permittedActions;

  const AdminAssignmentItem({
    required this.id,
    required this.assignmentId,
    required this.requestId,
    required this.requestNumber,
    required this.requestStatus,
    required this.performerId,
    required this.performerName,
    required this.performerEmail,
    required this.performerPhone,
    this.performerAvatar,
    required this.beneficiaryName,
    required this.beneficiaryCondition,
    required this.requesterName,
    required this.requesterEmail,
    required this.assignmentStatus,
    this.approvedExecutionDate = '',
    this.preferredDate = '',
    required this.assignedAt,
    required this.acceptedAt,
    required this.declinedAt,
    required this.startedAt,
    required this.completedAt,
    required this.permittedActions,
  });

  factory AdminAssignmentItem.fromJson(Map<String, dynamic> json) {
    final rawActions = json['permitted_actions'];
    final List<String> actions = [];
    if (rawActions is List) {
      for (final a in rawActions) {
        if (a != null) actions.add(a.toString());
      }
    }

    final rawAvatar = (json['performer_avatar'] ??
            json['performer_image_url'] ??
            json['performer_image_path'] ??
            json['avatar_url'] ??
            json['profile_image_url'] ??
            json['profile_image_path'])
        ?.toString();
    final resolvedAvatar = ApiConfig.resolveAssetUrl(rawAvatar);

    return AdminAssignmentItem(
      id: int.tryParse(json['id']?.toString() ?? '') ?? 0,
      assignmentId: int.tryParse(json['assignment_id']?.toString() ?? '') ?? 0,
      requestId: int.tryParse(json['request_id']?.toString() ?? '') ?? 0,
      requestNumber: json['request_number']?.toString() ?? '',
      requestStatus: json['request_status']?.toString() ?? '',
      performerId: int.tryParse(json['performer_id']?.toString() ?? '') ?? 0,
      performerName: json['performer_name']?.toString() ?? '',
      performerEmail: json['performer_email']?.toString() ?? '',
      performerPhone: json['performer_phone']?.toString() ?? '',
      performerAvatar: resolvedAvatar,
      beneficiaryName: json['beneficiary_name']?.toString() ?? '',
      beneficiaryCondition: json['beneficiary_condition']?.toString() ?? '',
      requesterName: json['requester_name']?.toString() ?? '',
      requesterEmail: json['requester_email']?.toString() ?? '',
      assignmentStatus: json['assignment_status']?.toString() ?? 'assigned',
      approvedExecutionDate: json['approved_execution_date']?.toString() ?? '',
      preferredDate: json['preferred_date']?.toString() ?? '',
      assignedAt: json['assigned_at']?.toString() ?? '',
      acceptedAt: json['accepted_at']?.toString() ?? '',
      declinedAt: json['declined_at']?.toString() ?? '',
      startedAt: json['started_at']?.toString() ?? '',
      completedAt: json['completed_at']?.toString() ?? '',
      permittedActions: actions,
    );
  }
}

class AdminAssignmentsMetrics {
  final int total;
  final int assigned;
  final int accepted;
  final int inProgress;
  final int completed;
  final int declined;
  final int cancelled;
  final int reassigned;
  final int activeTotal;

  const AdminAssignmentsMetrics({
    this.total = 0,
    this.assigned = 0,
    this.accepted = 0,
    this.inProgress = 0,
    this.completed = 0,
    this.declined = 0,
    this.cancelled = 0,
    this.reassigned = 0,
    this.activeTotal = 0,
  });

  factory AdminAssignmentsMetrics.fromJson(Map<String, dynamic> json) {
    return AdminAssignmentsMetrics(
      total: int.tryParse(json['total']?.toString() ?? '') ?? 0,
      assigned: int.tryParse(json['assigned']?.toString() ?? '') ?? 0,
      accepted: int.tryParse(json['accepted']?.toString() ?? '') ?? 0,
      inProgress: int.tryParse(json['in_progress']?.toString() ?? '') ?? 0,
      completed: int.tryParse(json['completed']?.toString() ?? '') ?? 0,
      declined: int.tryParse(json['declined']?.toString() ?? '') ?? 0,
      cancelled: int.tryParse(json['cancelled']?.toString() ?? '') ?? 0,
      reassigned: int.tryParse(json['reassigned']?.toString() ?? '') ?? 0,
      activeTotal: int.tryParse(json['active_total']?.toString() ?? '') ?? 0,
    );
  }
}

class AdminAssignmentsPageModel {
  final List<AdminAssignmentItem> items;
  final AdminAssignmentsMetrics metrics;
  final int page;
  final int perPage;
  final int total;
  final int totalPages;
  final Map<String, String> filters;

  const AdminAssignmentsPageModel({
    required this.items,
    required this.metrics,
    required this.page,
    required this.perPage,
    required this.total,
    required this.totalPages,
    required this.filters,
  });

  factory AdminAssignmentsPageModel.fromJson(Map<String, dynamic> json) {
    final rawItems = json['items'];
    final List<AdminAssignmentItem> items = [];
    if (rawItems is List) {
      for (final it in rawItems) {
        if (it is Map<String, dynamic>) {
          items.add(AdminAssignmentItem.fromJson(it));
        }
      }
    }

    final rawMetrics = json['metrics'];
    final metrics = (rawMetrics is Map<String, dynamic>)
        ? AdminAssignmentsMetrics.fromJson(rawMetrics)
        : const AdminAssignmentsMetrics();

    final rawPagination = json['pagination'];
    final page = (rawPagination is Map) ? (int.tryParse(rawPagination['page']?.toString() ?? '') ?? 1) : 1;
    final perPage = (rawPagination is Map) ? (int.tryParse(rawPagination['per_page']?.toString() ?? '') ?? 15) : 15;
    final total = (rawPagination is Map) ? (int.tryParse(rawPagination['total']?.toString() ?? '') ?? items.length) : items.length;
    final totalPages = (rawPagination is Map) ? (int.tryParse(rawPagination['total_pages']?.toString() ?? '') ?? 1) : 1;

    final rawFilters = json['filters'];
    final Map<String, String> filters = {};
    if (rawFilters is Map) {
      rawFilters.forEach((k, v) {
        if (v != null) filters[k.toString()] = v.toString();
      });
    }

    return AdminAssignmentsPageModel(
      items: items,
      metrics: metrics,
      page: page,
      perPage: perPage,
      total: total,
      totalPages: totalPages,
      filters: filters,
    );
  }
}

class AdminEligiblePerformerItem {
  final int userId;
  final String fullName;
  final String email;
  final String phoneNumber;
  final int experienceYears;
  final String? avatarUrl;

  int get id => userId;

  const AdminEligiblePerformerItem({
    required this.userId,
    required this.fullName,
    required this.email,
    required this.phoneNumber,
    required this.experienceYears,
    this.avatarUrl,
  });

  factory AdminEligiblePerformerItem.fromJson(Map<String, dynamic> json) {
    final rawAvatar = (json['avatar_url'] ??
            json['profile_image_url'] ??
            json['profile_image_path'] ??
            json['profile_image'])
        ?.toString();
    return AdminEligiblePerformerItem(
      userId: int.tryParse(json['user_id']?.toString() ?? json['id']?.toString() ?? '') ?? 0,
      fullName: json['full_name']?.toString() ?? '',
      email: json['email']?.toString() ?? '',
      phoneNumber: json['phone_number']?.toString() ?? '',
      experienceYears: int.tryParse(json['experience_years']?.toString() ?? '') ?? 0,
      avatarUrl: ApiConfig.resolveAssetUrl(rawAvatar),
    );
  }
}

class AdminAssignmentDetailsModel {
  final Map<String, dynamic> assignment;
  final List<dynamic> stepProgress;
  final List<dynamic> history;
  final List<AdminEligiblePerformerItem> eligiblePerformers;
  final List<String> permittedActions;

  const AdminAssignmentDetailsModel({
    required this.assignment,
    required this.stepProgress,
    required this.history,
    required this.eligiblePerformers,
    required this.permittedActions,
  });

  factory AdminAssignmentDetailsModel.fromJson(Map<String, dynamic> json) {
    final rawAssign = json['assignment'] as Map<String, dynamic>? ?? {};
    final rawProgress = json['step_progress'] as List<dynamic>? ?? [];
    final rawHistory = json['history'] as List<dynamic>? ?? [];

    final rawEligible = json['eligible_performers'];
    final List<AdminEligiblePerformerItem> eligible = [];
    if (rawEligible is List) {
      for (final e in rawEligible) {
        if (e is Map<String, dynamic>) {
          eligible.add(AdminEligiblePerformerItem.fromJson(e));
        }
      }
    }

    final rawActions = json['permitted_actions'];
    final List<String> actions = [];
    if (rawActions is List) {
      for (final a in rawActions) {
        if (a != null) actions.add(a.toString());
      }
    }

    return AdminAssignmentDetailsModel(
      assignment: rawAssign,
      stepProgress: rawProgress,
      history: rawHistory,
      eligiblePerformers: eligible,
      permittedActions: actions,
    );
  }
}

// ============================================================================
// 2. PAYMENTS & ESCROW MODELS
// ============================================================================

class AdminPaymentItem {
  final int id;
  final int paymentId;
  final int requestId;
  final String requestNumber;
  final String requesterName;
  final String requesterEmail;
  final double amount;
  final String amountFormatted;
  final String currency;
  final String paymentMethod;
  final String paymentStatus;
  final bool isSimulated;
  final String simulationNotice;
  final String transactionReference;
  final String paidAt;
  final String createdAt;
  final List<String> permittedActions;

  const AdminPaymentItem({
    required this.id,
    required this.paymentId,
    required this.requestId,
    required this.requestNumber,
    required this.requesterName,
    required this.requesterEmail,
    required this.amount,
    required this.amountFormatted,
    required this.currency,
    required this.paymentMethod,
    required this.paymentStatus,
    required this.isSimulated,
    required this.simulationNotice,
    required this.transactionReference,
    required this.paidAt,
    required this.createdAt,
    required this.permittedActions,
  });

  factory AdminPaymentItem.fromJson(Map<String, dynamic> json) {
    final rawActions = json['permitted_actions'];
    final List<String> actions = [];
    if (rawActions is List) {
      for (final a in rawActions) {
        if (a != null) actions.add(a.toString());
      }
    }

    return AdminPaymentItem(
      id: int.tryParse(json['id']?.toString() ?? '') ?? 0,
      paymentId: int.tryParse(json['payment_id']?.toString() ?? '') ?? 0,
      requestId: int.tryParse(json['request_id']?.toString() ?? '') ?? 0,
      requestNumber: json['request_number']?.toString() ?? '',
      requesterName: json['requester_name']?.toString() ?? '',
      requesterEmail: json['requester_email']?.toString() ?? '',
      amount: double.tryParse(json['amount']?.toString() ?? '') ?? 0.0,
      amountFormatted: json['amount_formatted']?.toString() ?? '',
      currency: json['currency']?.toString() ?? 'SAR',
      paymentMethod: json['payment_method']?.toString() ?? 'card',
      paymentStatus: json['payment_status']?.toString() ?? 'pending',
      isSimulated: json['is_simulated'] == true,
      simulationNotice: json['simulation_notice']?.toString() ?? 'Academic Simulation',
      transactionReference: json['transaction_reference']?.toString() ?? '',
      paidAt: json['paid_at']?.toString() ?? '',
      createdAt: json['created_at']?.toString() ?? '',
      permittedActions: actions,
    );
  }
}

class AdminPaymentsMetrics {
  final int totalCount;
  final String totalAmount;
  final int heldCount;
  final String heldAmount;
  final int releasedCount;
  final String releasedAmount;
  final int pendingCount;
  final String pendingAmount;
  final int refundedCount;
  final String refundedAmount;

  const AdminPaymentsMetrics({
    this.totalCount = 0,
    this.totalAmount = '0.00 SAR',
    this.heldCount = 0,
    this.heldAmount = '0.00 SAR',
    this.releasedCount = 0,
    this.releasedAmount = '0.00 SAR',
    this.pendingCount = 0,
    this.pendingAmount = '0.00 SAR',
    this.refundedCount = 0,
    this.refundedAmount = '0.00 SAR',
  });

  factory AdminPaymentsMetrics.fromJson(Map<String, dynamic> json) {
    final total = json['total'] as Map<String, dynamic>? ?? {};
    final held = json['held_in_escrow'] as Map<String, dynamic>? ?? {};
    final released = json['released'] as Map<String, dynamic>? ?? {};
    final pending = json['pending'] as Map<String, dynamic>? ?? {};
    final refunded = json['refunded'] as Map<String, dynamic>? ?? {};

    return AdminPaymentsMetrics(
      totalCount: int.tryParse(total['count']?.toString() ?? '') ?? 0,
      totalAmount: total['amount_display']?.toString() ?? '0.00 SAR',
      heldCount: int.tryParse(held['count']?.toString() ?? '') ?? 0,
      heldAmount: held['amount_display']?.toString() ?? '0.00 SAR',
      releasedCount: int.tryParse(released['count']?.toString() ?? '') ?? 0,
      releasedAmount: released['amount_display']?.toString() ?? '0.00 SAR',
      pendingCount: int.tryParse(pending['count']?.toString() ?? '') ?? 0,
      pendingAmount: pending['amount_display']?.toString() ?? '0.00 SAR',
      refundedCount: int.tryParse(refunded['count']?.toString() ?? '') ?? 0,
      refundedAmount: refunded['amount_display']?.toString() ?? '0.00 SAR',
    );
  }
}

class AdminPaymentsPageModel {
  final List<AdminPaymentItem> items;
  final AdminPaymentsMetrics metrics;
  final List<dynamic> currencies;
  final String simulationDisclaimer;
  final int page;
  final int perPage;
  final int total;
  final int totalPages;

  const AdminPaymentsPageModel({
    required this.items,
    required this.metrics,
    required this.currencies,
    required this.simulationDisclaimer,
    required this.page,
    required this.perPage,
    required this.total,
    required this.totalPages,
  });

  factory AdminPaymentsPageModel.fromJson(Map<String, dynamic> json) {
    final rawItems = json['items'];
    final List<AdminPaymentItem> items = [];
    if (rawItems is List) {
      for (final it in rawItems) {
        if (it is Map<String, dynamic>) {
          items.add(AdminPaymentItem.fromJson(it));
        }
      }
    }

    final rawMetrics = json['metrics'] as Map<String, dynamic>? ?? {};
    final metrics = AdminPaymentsMetrics.fromJson(rawMetrics);

    final rawCurrencies = json['currencies'] as List<dynamic>? ?? [];

    final rawSim = json['simulation_mode'] as Map<String, dynamic>? ?? {};
    final disclaimer = rawSim['disclaimer']?.toString() ?? 'Academic Simulation';

    final rawPagination = json['pagination'];
    final page = (rawPagination is Map) ? (int.tryParse(rawPagination['page']?.toString() ?? '') ?? 1) : 1;
    final perPage = (rawPagination is Map) ? (int.tryParse(rawPagination['per_page']?.toString() ?? '') ?? 15) : 15;
    final total = (rawPagination is Map) ? (int.tryParse(rawPagination['total']?.toString() ?? '') ?? items.length) : items.length;
    final totalPages = (rawPagination is Map) ? (int.tryParse(rawPagination['total_pages']?.toString() ?? '') ?? 1) : 1;

    return AdminPaymentsPageModel(
      items: items,
      metrics: metrics,
      currencies: rawCurrencies,
      simulationDisclaimer: disclaimer,
      page: page,
      perPage: perPage,
      total: total,
      totalPages: totalPages,
    );
  }
}

// ============================================================================
// 3. COMPLETION CERTIFICATES MODELS
// ============================================================================

class AdminCertificateItem {
  final int id;
  final int certificateId;
  final String certificateNumber;
  final int requestId;
  final String requestNumber;
  final String beneficiaryName;
  final String performerName;
  final String issuerName;
  final String issuedAt;
  final String verificationToken;
  final String webViewUrl;
  final String verificationUrl;

  const AdminCertificateItem({
    required this.id,
    required this.certificateId,
    required this.certificateNumber,
    required this.requestId,
    required this.requestNumber,
    required this.beneficiaryName,
    required this.performerName,
    required this.issuerName,
    required this.issuedAt,
    required this.verificationToken,
    required this.webViewUrl,
    required this.verificationUrl,
  });

  String get requesterName => '';
  String get verificationCode => verificationToken;
  String get status => 'valid';

  factory AdminCertificateItem.fromJson(Map<String, dynamic> json) {
    return AdminCertificateItem(
      id: int.tryParse(json['id']?.toString() ?? '') ?? 0,
      certificateId: int.tryParse(json['certificate_id']?.toString() ?? '') ?? 0,
      certificateNumber: json['certificate_number']?.toString() ?? '',
      requestId: int.tryParse(json['request_id']?.toString() ?? '') ?? 0,
      requestNumber: json['request_number']?.toString() ?? '',
      beneficiaryName: json['beneficiary_name']?.toString() ?? '',
      performerName: json['performer_name']?.toString() ?? '',
      issuerName: json['issuer_name']?.toString() ?? '',
      issuedAt: json['issued_at']?.toString() ?? '',
      verificationToken: json['verification_token']?.toString() ?? '',
      webViewUrl: ApiConfig.resolveAssetUrl(json['web_view_url']?.toString()) ?? '',
      verificationUrl: ApiConfig.resolveAssetUrl(json['verification_url']?.toString()) ?? '',
    );
  }
}

class AdminCertificatesMetrics {
  final int total;
  final int issuedToday;
  final int issuedMonth;

  const AdminCertificatesMetrics({
    this.total = 0,
    this.issuedToday = 0,
    this.issuedMonth = 0,
  });

  int get active => total;
  int get revoked => 0;

  factory AdminCertificatesMetrics.fromJson(Map<String, dynamic> json) {
    return AdminCertificatesMetrics(
      total: int.tryParse(json['total']?.toString() ?? '') ?? 0,
      issuedToday: int.tryParse(json['issued_today']?.toString() ?? '') ?? 0,
      issuedMonth: int.tryParse(json['issued_month']?.toString() ?? '') ?? 0,
    );
  }
}

class AdminCertificatesPageModel {
  final List<AdminCertificateItem> items;
  final AdminCertificatesMetrics metrics;
  final List<dynamic> issuers;
  final int page;
  final int perPage;
  final int total;
  final int totalPages;
  final Map<String, String> filters;

  const AdminCertificatesPageModel({
    required this.items,
    required this.metrics,
    required this.issuers,
    required this.page,
    required this.perPage,
    required this.total,
    required this.totalPages,
    required this.filters,
  });

  List<AdminCertificateItem> get certificates => items;
  bool get success => true;
  String get message => '';

  factory AdminCertificatesPageModel.fromJson(Map<String, dynamic> json) {
    final rawItems = json['items'];
    final List<AdminCertificateItem> items = [];
    if (rawItems is List) {
      for (final it in rawItems) {
        if (it is Map<String, dynamic>) {
          items.add(AdminCertificateItem.fromJson(it));
        }
      }
    }

    final rawMetrics = json['metrics'] as Map<String, dynamic>? ?? {};
    final metrics = AdminCertificatesMetrics.fromJson(rawMetrics);

    final rawIssuers = json['issuers'] as List<dynamic>? ?? [];

    final rawPagination = json['pagination'];
    final page = (rawPagination is Map) ? (int.tryParse(rawPagination['page']?.toString() ?? '') ?? 1) : 1;
    final perPage = (rawPagination is Map) ? (int.tryParse(rawPagination['per_page']?.toString() ?? '') ?? 15) : 15;
    final total = (rawPagination is Map) ? (int.tryParse(rawPagination['total']?.toString() ?? '') ?? items.length) : items.length;
    final totalPages = (rawPagination is Map) ? (int.tryParse(rawPagination['total_pages']?.toString() ?? '') ?? 1) : 1;

    final rawFilters = json['filters'];
    final Map<String, String> filters = {};
    if (rawFilters is Map) {
      rawFilters.forEach((k, v) {
        if (v != null) filters[k.toString()] = v.toString();
      });
    }

    return AdminCertificatesPageModel(
      items: items,
      metrics: metrics,
      issuers: rawIssuers,
      page: page,
      perPage: perPage,
      total: total,
      totalPages: totalPages,
      filters: filters,
    );
  }
}

// ============================================================================
// 4. CONTACT MESSAGES INBOX MODELS
// ============================================================================

class AdminContactMessageItem {
  final int id;
  final String messageNumber;
  final String fullName;
  final String email;
  final String phone;
  final String subject;
  final String subjectLabel;
  final String message;
  final String status;
  final bool isRead;
  final String createdAt;
  final String adminNotes;

  const AdminContactMessageItem({
    required this.id,
    required this.messageNumber,
    required this.fullName,
    required this.email,
    required this.phone,
    required this.subject,
    required this.subjectLabel,
    required this.message,
    required this.status,
    required this.isRead,
    required this.createdAt,
    required this.adminNotes,
  });

  String get name => fullName;

  factory AdminContactMessageItem.fromJson(Map<String, dynamic> json) {
    return AdminContactMessageItem(
      id: int.tryParse(json['id']?.toString() ?? '') ?? 0,
      messageNumber: json['message_number']?.toString() ?? '',
      fullName: json['full_name']?.toString() ?? '',
      email: json['email']?.toString() ?? '',
      phone: json['phone']?.toString() ?? '',
      subject: json['subject']?.toString() ?? 'general',
      subjectLabel: json['subject_label']?.toString() ?? json['subject']?.toString() ?? '',
      message: json['message']?.toString() ?? '',
      status: json['status']?.toString() ?? 'new',
      isRead: json['is_read'] == true,
      createdAt: json['created_at']?.toString() ?? '',
      adminNotes: json['admin_notes']?.toString() ?? '',
    );
  }
}

class AdminMessagesMetrics {
  final int total;
  final int unread;
  final int read;
  final int replied;
  final int archived;

  const AdminMessagesMetrics({
    this.total = 0,
    this.unread = 0,
    this.read = 0,
    this.replied = 0,
    this.archived = 0,
  });

  int get newCount => unread;
  int get readCount => read;

  factory AdminMessagesMetrics.fromJson(Map<String, dynamic> json) {
    return AdminMessagesMetrics(
      total: int.tryParse(json['total']?.toString() ?? '') ?? 0,
      unread: int.tryParse(json['unread']?.toString() ?? '') ?? 0,
      read: int.tryParse(json['read']?.toString() ?? '') ?? 0,
      replied: int.tryParse(json['replied']?.toString() ?? '') ?? 0,
      archived: int.tryParse(json['archived']?.toString() ?? '') ?? 0,
    );
  }
}

class AdminMessagesPageModel {
  final List<AdminContactMessageItem> items;
  final AdminMessagesMetrics metrics;
  final int page;
  final int perPage;
  final int total;
  final int totalPages;
  final Map<String, String> filters;

  const AdminMessagesPageModel({
    required this.items,
    required this.metrics,
    required this.page,
    required this.perPage,
    required this.total,
    required this.totalPages,
    required this.filters,
  });

  List<AdminContactMessageItem> get messages => items;
  bool get success => true;
  String get message => '';

  factory AdminMessagesPageModel.fromJson(Map<String, dynamic> json) {
    final rawItems = json['items'];
    final List<AdminContactMessageItem> items = [];
    if (rawItems is List) {
      for (final it in rawItems) {
        if (it is Map<String, dynamic>) {
          items.add(AdminContactMessageItem.fromJson(it));
        }
      }
    }

    final rawMetrics = json['metrics'] as Map<String, dynamic>? ?? {};
    final metrics = AdminMessagesMetrics.fromJson(rawMetrics);

    final rawPagination = json['pagination'];
    final page = (rawPagination is Map) ? (int.tryParse(rawPagination['page']?.toString() ?? '') ?? 1) : 1;
    final perPage = (rawPagination is Map) ? (int.tryParse(rawPagination['per_page']?.toString() ?? '') ?? 15) : 15;
    final total = (rawPagination is Map) ? (int.tryParse(rawPagination['total']?.toString() ?? '') ?? items.length) : items.length;
    final totalPages = (rawPagination is Map) ? (int.tryParse(rawPagination['total_pages']?.toString() ?? '') ?? 1) : 1;

    final rawFilters = json['filters'];
    final Map<String, String> filters = {};
    if (rawFilters is Map) {
      rawFilters.forEach((k, v) {
        if (v != null) filters[k.toString()] = v.toString();
      });
    }

    return AdminMessagesPageModel(
      items: items,
      metrics: metrics,
      page: page,
      perPage: perPage,
      total: total,
      totalPages: totalPages,
      filters: filters,
    );
  }
}

// ============================================================================
// 5. AUDIT LOGS MODELS
// ============================================================================

class AdminAuditLogItem {
  final int id;
  final String actionType;
  final String targetEntity;
  final int? targetId;
  final int? actorId;
  final String actorName;
  final String actorRole;
  final Map<String, dynamic>? details;
  final String ipAddress;
  final String createdAt;

  const AdminAuditLogItem({
    required this.id,
    required this.actionType,
    required this.targetEntity,
    this.targetId,
    this.actorId,
    required this.actorName,
    required this.actorRole,
    this.details,
    required this.ipAddress,
    required this.createdAt,
  });

  String get action => actionType;
  String get entityType => targetEntity;
  int get entityId => targetId ?? 0;
  String get userName => actorName;
  String get userRole => actorRole;
  String get userEmail => '';

  factory AdminAuditLogItem.fromJson(Map<String, dynamic> json) {
    Map<String, dynamic>? detailsMap;
    final rawDetails = json['details'];
    if (rawDetails is Map<String, dynamic>) {
      detailsMap = rawDetails;
    }

    return AdminAuditLogItem(
      id: int.tryParse(json['id']?.toString() ?? '') ?? 0,
      actionType: json['action_type']?.toString() ?? '',
      targetEntity: json['target_entity']?.toString() ?? '',
      targetId: json['target_id'] != null ? int.tryParse(json['target_id'].toString()) : null,
      actorId: json['actor_id'] != null ? int.tryParse(json['actor_id'].toString()) : null,
      actorName: json['actor_name']?.toString() ?? 'System / Unlinked',
      actorRole: json['actor_role']?.toString() ?? '',
      details: detailsMap,
      ipAddress: json['ip_address']?.toString() ?? '',
      createdAt: json['created_at']?.toString() ?? '',
    );
  }
}

class AdminAuditLogsMetrics {
  final int total;
  final int today;
  final int linkedActor;
  final int unlinkedActor;

  const AdminAuditLogsMetrics({
    this.total = 0,
    this.today = 0,
    this.linkedActor = 0,
    this.unlinkedActor = 0,
  });

  factory AdminAuditLogsMetrics.fromJson(Map<String, dynamic> json) {
    return AdminAuditLogsMetrics(
      total: int.tryParse(json['total']?.toString() ?? '') ?? 0,
      today: int.tryParse(json['today']?.toString() ?? '') ?? 0,
      linkedActor: int.tryParse(json['linked_actor']?.toString() ?? '') ?? 0,
      unlinkedActor: int.tryParse(json['unlinked_actor']?.toString() ?? '') ?? 0,
    );
  }
}

class AdminAuditLogsPageModel {
  final List<AdminAuditLogItem> items;
  final AdminAuditLogsMetrics metrics;
  final int page;
  final int perPage;
  final int total;
  final int totalPages;
  final Map<String, String> filters;

  const AdminAuditLogsPageModel({
    required this.items,
    required this.metrics,
    required this.page,
    required this.perPage,
    required this.total,
    required this.totalPages,
    required this.filters,
  });

  List<AdminAuditLogItem> get logs => items;
  bool get success => true;
  String get message => '';

  factory AdminAuditLogsPageModel.fromJson(Map<String, dynamic> json) {
    final rawItems = json['items'];
    final List<AdminAuditLogItem> items = [];
    if (rawItems is List) {
      for (final it in rawItems) {
        if (it is Map<String, dynamic>) {
          items.add(AdminAuditLogItem.fromJson(it));
        }
      }
    }

    final rawMetrics = json['metrics'] as Map<String, dynamic>? ?? {};
    final metrics = AdminAuditLogsMetrics.fromJson(rawMetrics);

    final rawPagination = json['pagination'];
    final page = (rawPagination is Map) ? (int.tryParse(rawPagination['page']?.toString() ?? '') ?? 1) : 1;
    final perPage = (rawPagination is Map) ? (int.tryParse(rawPagination['per_page']?.toString() ?? '') ?? 20) : 20;
    final total = (rawPagination is Map) ? (int.tryParse(rawPagination['total']?.toString() ?? '') ?? items.length) : items.length;
    final totalPages = (rawPagination is Map) ? (int.tryParse(rawPagination['total_pages']?.toString() ?? '') ?? 1) : 1;

    final rawFilters = json['filters'];
    final Map<String, String> filters = {};
    if (rawFilters is Map) {
      rawFilters.forEach((k, v) {
        if (v != null) filters[k.toString()] = v.toString();
      });
    }

    return AdminAuditLogsPageModel(
      items: items,
      metrics: metrics,
      page: page,
      perPage: perPage,
      total: total,
      totalPages: totalPages,
      filters: filters,
    );
  }
}

// ============================================================================
// 6. REPORTS & ANALYTICS MODELS
// ============================================================================

class AdminReportsModel {
  final Map<String, int> overviewMetrics;
  final Map<String, dynamic> requestLifecycle;
  final Map<String, int> performerQualification;
  final Map<String, int> fieldAssignments;
  final Map<String, dynamic> financialSummary;
  final List<dynamic> monthlyTrend;

  const AdminReportsModel({
    required this.overviewMetrics,
    required this.requestLifecycle,
    required this.performerQualification,
    required this.fieldAssignments,
    required this.financialSummary,
    required this.monthlyTrend,
  });

  bool get success => true;
  String get message => '';
  ReportFinancialOverview get financial => ReportFinancialOverview.fromMap(financialSummary);
  ReportRequestsOverview get requests => ReportRequestsOverview.fromMap(requestLifecycle);
  ReportPerformersOverview get performers => ReportPerformersOverview.fromMap(performerQualification);
  ReportAssignmentsOverview get assignments => ReportAssignmentsOverview.fromMap(fieldAssignments);
  ReportCertificatesOverview get certificates => ReportCertificatesOverview.fromMap(overviewMetrics);

  factory AdminReportsModel.fromJson(Map<String, dynamic> json) {
    final rawOverview = json['overview_metrics'] as Map<String, dynamic>? ?? {};
    final Map<String, int> overview = {};
    rawOverview.forEach((k, v) {
      overview[k] = int.tryParse(v?.toString() ?? '') ?? 0;
    });

    final rawLifecycle = json['request_lifecycle'] as Map<String, dynamic>? ?? {};
    final rawPerf = json['performer_qualification'] as Map<String, dynamic>? ?? {};
    final Map<String, int> perf = {};
    rawPerf.forEach((k, v) {
      perf[k] = int.tryParse(v?.toString() ?? '') ?? 0;
    });

    final rawAssign = json['field_assignments'] as Map<String, dynamic>? ?? {};
    final Map<String, int> assign = {};
    rawAssign.forEach((k, v) {
      assign[k] = int.tryParse(v?.toString() ?? '') ?? 0;
    });

    final rawFin = json['financial_summary'] as Map<String, dynamic>? ?? {};
    final rawTrend = json['monthly_trend'] as List<dynamic>? ?? [];

    return AdminReportsModel(
      overviewMetrics: overview,
      requestLifecycle: rawLifecycle,
      performerQualification: perf,
      fieldAssignments: assign,
      financialSummary: rawFin,
      monthlyTrend: rawTrend,
    );
  }
}

// ============================================================================
// 7. SYSTEM SETTINGS MODELS
// ============================================================================

class AdminSystemSettingsModel {
  final String platformNameAr;
  final String platformNameEn;
  final String projectType;
  final String version;
  final String apiVersion;
  final String systemStatus;
  final String defaultLocale;
  final List<dynamic> supportedLocales;
  final String primaryDirection;
  final String standardTariff;
  final String currency;
  final bool paymentSimulation;
  final String escrowModel;
  final String financialDisclaimer;
  final bool performerQualificationRequired;
  final bool supervisorRitualSignoff;
  final bool immutableAuditLogging;
  final bool activeAssignmentSafeguards;

  const AdminSystemSettingsModel({
    required this.platformNameAr,
    required this.platformNameEn,
    required this.projectType,
    required this.version,
    required this.apiVersion,
    required this.systemStatus,
    required this.defaultLocale,
    required this.supportedLocales,
    required this.primaryDirection,
    required this.standardTariff,
    required this.currency,
    required this.paymentSimulation,
    required this.escrowModel,
    required this.financialDisclaimer,
    required this.performerQualificationRequired,
    required this.supervisorRitualSignoff,
    required this.immutableAuditLogging,
    required this.activeAssignmentSafeguards,
  });

  bool get success => true;
  String get message => '';
  AdminSystemSettingsModel get settings => this;
  String get platformName => platformNameEn;
  String get academicNotice => financialDisclaimer;
  String get environment => systemStatus;
  String get backendType => 'PHP 8.2 / MariaDB';
  double get escrowTariff => double.tryParse(standardTariff) ?? 1500.0;
  String get baseCurrency => currency;
  List<String> get securityPolicies => const [
    'Strict Server-Side RBAC Enforcement',
    'Immutable Audit Logging for Mutations',
    'Tripartite Held-in-Escrow Financial Model',
    'Field Supervisor Sign-off Required',
    'Sanitized Data Outputs (No Secrets)',
  ];
  List<String> get supportedLanguages => supportedLocales.map((e) => e.toString()).toList();

  factory AdminSystemSettingsModel.fromJson(Map<String, dynamic> json) {
    final rawGen = json['general'] as Map<String, dynamic>? ?? {};
    final rawLoc = json['localization'] as Map<String, dynamic>? ?? {};
    final rawFin = json['financial_governance'] as Map<String, dynamic>? ?? {};
    final rawPol = json['operational_policies'] as Map<String, dynamic>? ?? {};

    return AdminSystemSettingsModel(
      platformNameAr: rawGen['platform_name_ar']?.toString() ?? 'إنابة',
      platformNameEn: rawGen['platform_name_en']?.toString() ?? 'INABA',
      projectType: rawGen['project_type']?.toString() ?? 'Academic Graduation Project',
      version: rawGen['version']?.toString() ?? '1.0.0',
      apiVersion: rawGen['api_version']?.toString() ?? 'v1',
      systemStatus: rawGen['system_status']?.toString() ?? 'operational',
      defaultLocale: rawLoc['default_locale']?.toString() ?? 'ar',
      supportedLocales: rawLoc['supported_locales'] as List<dynamic>? ?? ['ar', 'en', 'ur', 'id'],
      primaryDirection: rawLoc['primary_direction']?.toString() ?? 'rtl',
      standardTariff: rawFin['standard_tariff']?.toString() ?? '1500.00',
      currency: rawFin['currency']?.toString() ?? 'SAR',
      paymentSimulation: rawFin['payment_simulation'] == true,
      escrowModel: rawFin['escrow_model']?.toString() ?? 'Tripartite Held-in-Escrow',
      financialDisclaimer: rawFin['financial_disclaimer']?.toString() ?? 'Academic Simulation',
      performerQualificationRequired: rawPol['performer_qualification_required'] == true,
      supervisorRitualSignoff: rawPol['supervisor_ritual_signoff'] == true,
      immutableAuditLogging: rawPol['immutable_audit_logging'] == true,
      activeAssignmentSafeguards: rawPol['active_assignment_safeguards'] == true,
    );
  }
}

// ============================================================================
// 8. PLATFORM NOTIFICATIONS MODELS
// ============================================================================

class AdminPlatformNotificationItem {
  final int id;
  final int userId;
  final String recipientName;
  final String recipientEmail;
  final String recipientRole;
  final String type;
  final String title;
  final String message;
  final bool isRead;
  final String relatedEntity;
  final int? relatedId;
  final String createdAt;

  const AdminPlatformNotificationItem({
    required this.id,
    required this.userId,
    required this.recipientName,
    required this.recipientEmail,
    required this.recipientRole,
    required this.type,
    required this.title,
    required this.message,
    required this.isRead,
    required this.relatedEntity,
    this.relatedId,
    required this.createdAt,
  });

  String get role => recipientRole;

  factory AdminPlatformNotificationItem.fromJson(Map<String, dynamic> json) {
    return AdminPlatformNotificationItem(
      id: int.tryParse(json['id']?.toString() ?? '') ?? 0,
      userId: int.tryParse(json['user_id']?.toString() ?? '') ?? 0,
      recipientName: json['recipient_name']?.toString() ?? 'User',
      recipientEmail: json['recipient_email']?.toString() ?? '',
      recipientRole: json['recipient_role']?.toString() ?? '',
      type: json['type']?.toString() ?? 'system',
      title: json['title']?.toString() ?? '',
      message: json['message']?.toString() ?? '',
      isRead: json['is_read'] == true,
      relatedEntity: json['related_entity']?.toString() ?? '',
      relatedId: json['related_id'] != null ? int.tryParse(json['related_id'].toString()) : null,
      createdAt: json['created_at']?.toString() ?? '',
    );
  }
}

class AdminPlatformNotificationsMetrics {
  final int total;
  final int unread;
  final int read;
  final int today;

  const AdminPlatformNotificationsMetrics({
    this.total = 0,
    this.unread = 0,
    this.read = 0,
    this.today = 0,
  });

  factory AdminPlatformNotificationsMetrics.fromJson(Map<String, dynamic> json) {
    return AdminPlatformNotificationsMetrics(
      total: int.tryParse(json['total']?.toString() ?? '') ?? 0,
      unread: int.tryParse(json['unread']?.toString() ?? '') ?? 0,
      read: int.tryParse(json['read']?.toString() ?? '') ?? 0,
      today: int.tryParse(json['today']?.toString() ?? '') ?? 0,
    );
  }
}

class AdminPlatformNotificationsPageModel {
  final List<AdminPlatformNotificationItem> items;
  final AdminPlatformNotificationsMetrics metrics;
  final int page;
  final int perPage;
  final int total;
  final int totalPages;
  final Map<String, String> filters;

  const AdminPlatformNotificationsPageModel({
    required this.items,
    required this.metrics,
    required this.page,
    required this.perPage,
    required this.total,
    required this.totalPages,
    required this.filters,
  });

  List<AdminPlatformNotificationItem> get notifications => items;
  bool get success => true;
  String get message => '';

  factory AdminPlatformNotificationsPageModel.fromJson(Map<String, dynamic> json) {
    final rawItems = json['items'];
    final List<AdminPlatformNotificationItem> items = [];
    if (rawItems is List) {
      for (final it in rawItems) {
        if (it is Map<String, dynamic>) {
          items.add(AdminPlatformNotificationItem.fromJson(it));
        }
      }
    }

    final rawMetrics = json['metrics'] as Map<String, dynamic>? ?? {};
    final metrics = AdminPlatformNotificationsMetrics.fromJson(rawMetrics);

    final rawPagination = json['pagination'];
    final page = (rawPagination is Map) ? (int.tryParse(rawPagination['page']?.toString() ?? '') ?? 1) : 1;
    final perPage = (rawPagination is Map) ? (int.tryParse(rawPagination['per_page']?.toString() ?? '') ?? 20) : 20;
    final total = (rawPagination is Map) ? (int.tryParse(rawPagination['total']?.toString() ?? '') ?? items.length) : items.length;
    final totalPages = (rawPagination is Map) ? (int.tryParse(rawPagination['total_pages']?.toString() ?? '') ?? 1) : 1;

    final rawFilters = json['filters'];
    final Map<String, String> filters = {};
    if (rawFilters is Map) {
      rawFilters.forEach((k, v) {
        if (v != null) filters[k.toString()] = v.toString();
      });
    }

    return AdminPlatformNotificationsPageModel(
      items: items,
      metrics: metrics,
      page: page,
      perPage: perPage,
      total: total,
      totalPages: totalPages,
      filters: filters,
    );
  }
}

// ============================================================================
// 9. REPORT SUBMODELS & COMPATIBILITY TYPEDEFS
// ============================================================================

class ReportFinancialOverview {
  final double totalAmount;
  final double heldInEscrow;
  final double releasedToPerformer;
  final String currency;

  const ReportFinancialOverview({
    this.totalAmount = 0.0,
    this.heldInEscrow = 0.0,
    this.releasedToPerformer = 0.0,
    this.currency = 'SAR',
  });

  factory ReportFinancialOverview.fromMap(Map<String, dynamic> map) {
    return ReportFinancialOverview(
      totalAmount: double.tryParse(map['total_amount']?.toString() ?? '') ?? 0.0,
      heldInEscrow: double.tryParse(map['held_in_escrow']?.toString() ?? '') ?? 0.0,
      releasedToPerformer: double.tryParse(map['released_to_performer']?.toString() ?? '') ?? 0.0,
      currency: map['currency']?.toString() ?? 'SAR',
    );
  }
}

class ReportRequestsOverview {
  final int total;
  final int completed;
  final int inProgress;
  final int pendingApproval;
  final int cancelled;

  const ReportRequestsOverview({
    this.total = 0,
    this.completed = 0,
    this.inProgress = 0,
    this.pendingApproval = 0,
    this.cancelled = 0,
  });

  factory ReportRequestsOverview.fromMap(Map<String, dynamic> map) {
    return ReportRequestsOverview(
      total: int.tryParse(map['total']?.toString() ?? '') ?? 0,
      completed: int.tryParse(map['completed']?.toString() ?? '') ?? 0,
      inProgress: int.tryParse(map['in_progress']?.toString() ?? '') ?? 0,
      pendingApproval: int.tryParse(map['pending_approval']?.toString() ?? '') ?? 0,
      cancelled: int.tryParse(map['cancelled']?.toString() ?? '') ?? 0,
    );
  }
}

class ReportPerformersOverview {
  final int total;
  final int approved;
  final int underReview;
  final int pending;
  final int rejected;

  const ReportPerformersOverview({
    this.total = 0,
    this.approved = 0,
    this.underReview = 0,
    this.pending = 0,
    this.rejected = 0,
  });

  factory ReportPerformersOverview.fromMap(Map<String, int> map) {
    return ReportPerformersOverview(
      total: map['total'] ?? 0,
      approved: map['approved'] ?? 0,
      underReview: map['under_review'] ?? 0,
      pending: map['pending'] ?? 0,
      rejected: map['rejected'] ?? 0,
    );
  }
}

class ReportAssignmentsOverview {
  final int total;
  final int inProgress;
  final int completed;
  final int accepted;

  const ReportAssignmentsOverview({
    this.total = 0,
    this.inProgress = 0,
    this.completed = 0,
    this.accepted = 0,
  });

  factory ReportAssignmentsOverview.fromMap(Map<String, int> map) {
    return ReportAssignmentsOverview(
      total: map['total'] ?? 0,
      inProgress: map['in_progress'] ?? 0,
      completed: map['completed'] ?? 0,
      accepted: map['accepted'] ?? 0,
    );
  }
}

class ReportCertificatesOverview {
  final int total;
  final int active;
  final int revoked;

  const ReportCertificatesOverview({
    this.total = 0,
    this.active = 0,
    this.revoked = 0,
  });

  factory ReportCertificatesOverview.fromMap(Map<String, dynamic> map) {
    return ReportCertificatesOverview(
      total: int.tryParse(map['total_certificates']?.toString() ?? map['total']?.toString() ?? '') ?? 0,
      active: int.tryParse(map['active_certificates']?.toString() ?? map['active']?.toString() ?? '') ?? 0,
      revoked: int.tryParse(map['revoked_certificates']?.toString() ?? map['revoked']?.toString() ?? '') ?? 0,
    );
  }
}

typedef AdminAuditLogsResponse = AdminAuditLogsPageModel;
typedef AdminNotificationLogResponse = AdminPlatformNotificationsPageModel;
typedef AdminReportsResponse = AdminReportsModel;
typedef AdminSystemSettingsResponse = AdminSystemSettingsModel;
typedef CertificateMetrics = AdminCertificatesMetrics;
typedef ContactMessageMetrics = AdminMessagesMetrics;

