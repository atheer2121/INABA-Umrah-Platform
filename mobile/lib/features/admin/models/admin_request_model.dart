import '../../../core/config/api_config.dart';

/// Single request summary item for listing
class AdminRequestListItem {
  final int id;
  final String requestNumber;
  final String currentStatus;
  final String statusLabel;
  final String statusBadge;
  final String createdAt;
  final String beneficiaryName;
  final String beneficiaryCondition;
  final String beneficiaryCountry;
  final String requesterName;
  final String requesterEmail;
  final int? performerId;
  final String? performerName;
  final String? assignmentStatus;

  const AdminRequestListItem({
    required this.id,
    required this.requestNumber,
    required this.currentStatus,
    required this.statusLabel,
    required this.statusBadge,
    required this.createdAt,
    required this.beneficiaryName,
    required this.beneficiaryCondition,
    required this.beneficiaryCountry,
    required this.requesterName,
    required this.requesterEmail,
    this.performerId,
    this.performerName,
    this.assignmentStatus,
  });

  factory AdminRequestListItem.fromJson(Map<String, dynamic> json) {
    return AdminRequestListItem(
      id: int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      requestNumber: json['request_number']?.toString() ?? '',
      currentStatus: json['current_status']?.toString() ?? 'new',
      statusLabel: json['status_label']?.toString() ?? json['current_status']?.toString() ?? '',
      statusBadge: json['status_badge']?.toString() ?? 'badge-neutral',
      createdAt: json['created_at']?.toString() ?? '',
      beneficiaryName: json['beneficiary_name']?.toString() ?? '',
      beneficiaryCondition: json['beneficiary_condition']?.toString() ?? '',
      beneficiaryCountry: json['beneficiary_country']?.toString() ?? '',
      requesterName: json['requester_name']?.toString() ?? '',
      requesterEmail: json['requester_email']?.toString() ?? '',
      performerId: json['performer_id'] != null ? int.tryParse(json['performer_id'].toString()) : null,
      performerName: json['performer_name']?.toString(),
      assignmentStatus: json['assignment_status']?.toString(),
    );
  }
}

/// Status aggregate counts for Umrah Requests
class AdminRequestsMetrics {
  final int total;
  final int inProgress;
  final int completed;
  final int pending;
  final int cancelled;

  const AdminRequestsMetrics({
    this.total = 0,
    this.inProgress = 0,
    this.completed = 0,
    this.pending = 0,
    this.cancelled = 0,
  });

  factory AdminRequestsMetrics.fromJson(Map<String, dynamic> json) {
    return AdminRequestsMetrics(
      total: int.tryParse(json['total']?.toString() ?? '0') ?? 0,
      inProgress: int.tryParse(json['in_progress']?.toString() ?? '0') ?? 0,
      completed: int.tryParse(json['completed']?.toString() ?? '0') ?? 0,
      pending: int.tryParse(json['pending']?.toString() ?? '0') ?? 0,
      cancelled: int.tryParse(json['cancelled']?.toString() ?? '0') ?? 0,
    );
  }
}

/// Paginated result package for requests list
class AdminRequestsPageModel {
  final AdminRequestsMetrics metrics;
  final List<AdminRequestListItem> items;
  final int page;
  final int perPage;
  final int total;
  final int totalPages;

  const AdminRequestsPageModel({
    required this.metrics,
    required this.items,
    required this.page,
    required this.perPage,
    required this.total,
    required this.totalPages,
  });

  factory AdminRequestsPageModel.fromJson(Map<String, dynamic> json) {
    final rawMetrics = json['metrics'] is Map<String, dynamic>
        ? json['metrics'] as Map<String, dynamic>
        : <String, dynamic>{};

    final rawPagination = json['pagination'] is Map<String, dynamic>
        ? json['pagination'] as Map<String, dynamic>
        : <String, dynamic>{};

    final rawItems = json['items'];
    final List<AdminRequestListItem> parsedItems = [];
    if (rawItems is List) {
      for (final i in rawItems) {
        if (i is Map<String, dynamic>) {
          parsedItems.add(AdminRequestListItem.fromJson(i));
        }
      }
    }

    return AdminRequestsPageModel(
      metrics: AdminRequestsMetrics.fromJson(rawMetrics),
      items: parsedItems,
      page: int.tryParse(rawPagination['page']?.toString() ?? '1') ?? 1,
      perPage: int.tryParse(rawPagination['per_page']?.toString() ?? '15') ?? 15,
      total: int.tryParse(rawPagination['total']?.toString() ?? '0') ?? 0,
      totalPages: int.tryParse(rawPagination['total_pages']?.toString() ?? '1') ?? 1,
    );
  }

  factory AdminRequestsPageModel.empty() {
    return const AdminRequestsPageModel(
      metrics: AdminRequestsMetrics(),
      items: [],
      page: 1,
      perPage: 15,
      total: 0,
      totalPages: 1,
    );
  }
}

/// Request summary sub-model in details view
class AdminRequestSummaryDetail {
  final int id;
  final String requestNumber;
  final String currentStatus;
  final String statusLabel;
  final String statusBadge;
  final String relationshipToBeneficiary;
  final String proxyReason;
  final String preferredPeriod;
  final String preferredDate;
  final String specialSupplications;
  final bool pledgeSingleBeneficiary;
  final String createdAt;
  final String updatedAt;

  const AdminRequestSummaryDetail({
    required this.id,
    required this.requestNumber,
    required this.currentStatus,
    required this.statusLabel,
    required this.statusBadge,
    required this.relationshipToBeneficiary,
    required this.proxyReason,
    required this.preferredPeriod,
    this.preferredDate = '',
    required this.specialSupplications,
    required this.pledgeSingleBeneficiary,
    required this.createdAt,
    required this.updatedAt,
  });

  factory AdminRequestSummaryDetail.fromJson(Map<String, dynamic> json) {
    return AdminRequestSummaryDetail(
      id: int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      requestNumber: json['request_number']?.toString() ?? '',
      currentStatus: json['current_status']?.toString() ?? 'new',
      statusLabel: json['status_label']?.toString() ?? json['current_status']?.toString() ?? '',
      statusBadge: json['status_badge']?.toString() ?? 'badge-neutral',
      relationshipToBeneficiary: json['relationship_to_beneficiary']?.toString() ?? '',
      proxyReason: json['proxy_reason']?.toString() ?? '',
      preferredPeriod: json['preferred_period']?.toString() ?? '',
      preferredDate: json['preferred_date']?.toString() ?? '',
      specialSupplications: json['special_supplications']?.toString() ?? '',
      pledgeSingleBeneficiary: json['pledge_single_beneficiary'] == true || json['pledge_single_beneficiary'] == 1,
      createdAt: json['created_at']?.toString() ?? '',
      updatedAt: json['updated_at']?.toString() ?? '',
    );
  }
}

/// Beneficiary sub-model in details view
class AdminBeneficiaryDetail {
  final int id;
  final String name;
  final String conditionType;
  final String country;
  final String city;
  final String createdAt;

  const AdminBeneficiaryDetail({
    required this.id,
    required this.name,
    required this.conditionType,
    required this.country,
    required this.city,
    required this.createdAt,
  });

  factory AdminBeneficiaryDetail.fromJson(Map<String, dynamic> json) {
    return AdminBeneficiaryDetail(
      id: int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      name: json['name']?.toString() ?? '',
      conditionType: json['condition_type']?.toString() ?? '',
      country: json['country']?.toString() ?? '',
      city: json['city']?.toString() ?? '',
      createdAt: json['created_at']?.toString() ?? '',
    );
  }
}

/// Requester sub-model in details view
class AdminRequesterDetail {
  final int id;
  final String name;
  final String email;
  final String phone;
  final String identityType;
  final String identityNumber;
  final String countryCode;
  final String accountStatus;
  final String? profileImage;
  final String createdAt;

  String? get avatarUrl => profileImage;

  const AdminRequesterDetail({
    required this.id,
    required this.name,
    required this.email,
    required this.phone,
    required this.identityType,
    required this.identityNumber,
    required this.countryCode,
    required this.accountStatus,
    this.profileImage,
    required this.createdAt,
  });

  factory AdminRequesterDetail.fromJson(Map<String, dynamic> json) {
    final rawImg = (json['profile_image'] ??
            json['profile_image_url'] ??
            json['avatar_url'] ??
            json['profile_image_path'])
        ?.toString();
    return AdminRequesterDetail(
      id: int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      name: json['name']?.toString() ?? '',
      email: json['email']?.toString() ?? '',
      phone: json['phone']?.toString() ?? '',
      identityType: json['identity_type']?.toString() ?? '',
      identityNumber: json['identity_number']?.toString() ?? '',
      countryCode: json['country_code']?.toString() ?? '',
      accountStatus: json['account_status']?.toString() ?? 'active',
      profileImage: (rawImg != null && rawImg.isNotEmpty) ? ApiConfig.resolveAssetUrl(rawImg) : null,
      createdAt: json['created_at']?.toString() ?? '',
    );
  }
}

/// Escrow & Payment sub-model in details view
class AdminPaymentDetail {
  final int id;
  final String transactionReference;
  final String paymentMethod;
  final double amount;
  final String currency;
  final String paymentStatus;
  final String escrowStatus;
  final String paidAt;
  final String createdAt;

  const AdminPaymentDetail({
    required this.id,
    required this.transactionReference,
    required this.paymentMethod,
    required this.amount,
    required this.currency,
    required this.paymentStatus,
    required this.escrowStatus,
    required this.paidAt,
    required this.createdAt,
  });

  factory AdminPaymentDetail.fromJson(Map<String, dynamic> json) {
    return AdminPaymentDetail(
      id: int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      transactionReference: json['transaction_reference']?.toString() ?? '',
      paymentMethod: json['payment_method']?.toString() ?? '',
      amount: double.tryParse(json['amount']?.toString() ?? '0.0') ?? 0.0,
      currency: json['currency']?.toString() ?? 'SAR',
      paymentStatus: json['payment_status']?.toString() ?? 'pending',
      escrowStatus: json['escrow_status']?.toString() ?? 'held',
      paidAt: json['paid_at']?.toString() ?? '',
      createdAt: json['created_at']?.toString() ?? '',
    );
  }
}

/// Performer assignment record in details view
class AdminAssignmentItem {
  final int id;
  final int performerId;
  final String performerName;
  final String performerEmail;
  final String performerPhone;
  final String assignmentStatus;
  final String reassignmentReason;
  final String approvedExecutionDate;
  final String? performerAvatarUrl;
  final String assignedAt;
  final String respondedAt;
  final String completedAt;
  final String assignerName;

  const AdminAssignmentItem({
    required this.id,
    required this.performerId,
    required this.performerName,
    required this.performerEmail,
    required this.performerPhone,
    required this.assignmentStatus,
    required this.reassignmentReason,
    this.approvedExecutionDate = '',
    this.performerAvatarUrl,
    required this.assignedAt,
    required this.respondedAt,
    required this.completedAt,
    required this.assignerName,
  });

  factory AdminAssignmentItem.fromJson(Map<String, dynamic> json) {
    final rawAvatar = (json['performer_avatar_url'] ??
            json['avatar_url'] ??
            json['performer_avatar'] ??
            json['profile_image_path'])
        ?.toString();
    return AdminAssignmentItem(
      id: int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      performerId: int.tryParse(json['performer_id']?.toString() ?? '0') ?? 0,
      performerName: json['performer_name']?.toString() ?? '',
      performerEmail: json['performer_email']?.toString() ?? '',
      performerPhone: json['performer_phone']?.toString() ?? '',
      assignmentStatus: json['assignment_status']?.toString() ?? '',
      reassignmentReason: json['reassignment_reason']?.toString() ?? '',
      approvedExecutionDate: json['approved_execution_date']?.toString() ?? '',
      performerAvatarUrl: (rawAvatar != null && rawAvatar.isNotEmpty)
          ? ApiConfig.resolveAssetUrl(rawAvatar)
          : null,
      assignedAt: json['assigned_at']?.toString() ?? '',
      respondedAt: json['responded_at']?.toString() ?? '',
      completedAt: json['completed_at']?.toString() ?? '',
      assignerName: json['assigner_name']?.toString() ?? '',
    );
  }
}

/// Step execution progress in details view
class AdminStepProgressItem {
  final int stepId;
  final int stepOrder;
  final String stepNameAr;
  final String stepNameEn;
  final String stepStatus;
  final String startedAt;
  final String completedAt;
  final String supervisorVerifiedAt;
  final String verifierName;
  final String performerNotes;
  final int evidencesCount;

  const AdminStepProgressItem({
    required this.stepId,
    required this.stepOrder,
    required this.stepNameAr,
    required this.stepNameEn,
    required this.stepStatus,
    required this.startedAt,
    required this.completedAt,
    required this.supervisorVerifiedAt,
    required this.verifierName,
    required this.performerNotes,
    required this.evidencesCount,
  });

  factory AdminStepProgressItem.fromJson(Map<String, dynamic> json) {
    return AdminStepProgressItem(
      stepId: int.tryParse(json['step_id']?.toString() ?? '0') ?? 0,
      stepOrder: int.tryParse(json['step_order']?.toString() ?? '0') ?? 0,
      stepNameAr: json['step_name_ar']?.toString() ?? '',
      stepNameEn: json['step_name_en']?.toString() ?? '',
      stepStatus: json['step_status']?.toString() ?? 'pending',
      startedAt: json['started_at']?.toString() ?? '',
      completedAt: json['completed_at']?.toString() ?? '',
      supervisorVerifiedAt: json['supervisor_verified_at']?.toString() ?? '',
      verifierName: json['verifier_name']?.toString() ?? '',
      performerNotes: json['performer_notes']?.toString() ?? '',
      evidencesCount: int.tryParse(json['evidences_count']?.toString() ?? '0') ?? 0,
    );
  }
}

/// Uploaded supporting document in details view
class AdminDocumentItem {
  final int id;
  final String documentType;
  final String fileName;
  final int fileSizeKb;
  final String mimeType;
  final String? fileUrl;
  final String verificationStatus;
  final String uploadedAt;

  const AdminDocumentItem({
    required this.id,
    required this.documentType,
    required this.fileName,
    required this.fileSizeKb,
    required this.mimeType,
    this.fileUrl,
    required this.verificationStatus,
    required this.uploadedAt,
  });

  String? get resolvedFileUrl => ApiConfig.resolveAssetUrl(fileUrl);

  bool get isImage =>
      mimeType.toLowerCase().startsWith('image/') ||
      fileName.toLowerCase().endsWith('.jpg') ||
      fileName.toLowerCase().endsWith('.jpeg') ||
      fileName.toLowerCase().endsWith('.png') ||
      fileName.toLowerCase().endsWith('.webp');

  bool get isPdf =>
      mimeType.toLowerCase().contains('pdf') ||
      fileName.toLowerCase().endsWith('.pdf');

  factory AdminDocumentItem.fromJson(Map<String, dynamic> json) {
    return AdminDocumentItem(
      id: int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      documentType: json['document_type']?.toString() ?? '',
      fileName: json['file_name']?.toString() ?? '',
      fileSizeKb: int.tryParse(json['file_size_kb']?.toString() ?? '0') ?? 0,
      mimeType: json['mime_type']?.toString() ?? '',
      fileUrl: json['file_url']?.toString(),
      verificationStatus: json['verification_status']?.toString() ?? 'pending',
      uploadedAt: json['uploaded_at']?.toString() ?? '',
    );
  }
}

/// Status history timeline record in details view
class AdminStatusHistoryItem {
  final int id;
  final String oldStatus;
  final String newStatus;
  final String notes;
  final String createdAt;
  final String changerName;
  final String changerEmail;

  const AdminStatusHistoryItem({
    required this.id,
    required this.oldStatus,
    required this.newStatus,
    required this.notes,
    required this.createdAt,
    required this.changerName,
    required this.changerEmail,
  });

  factory AdminStatusHistoryItem.fromJson(Map<String, dynamic> json) {
    return AdminStatusHistoryItem(
      id: int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      oldStatus: json['old_status']?.toString() ?? '',
      newStatus: json['new_status']?.toString() ?? '',
      notes: json['notes']?.toString() ?? '',
      createdAt: json['created_at']?.toString() ?? '',
      changerName: json['changer_name']?.toString() ?? '',
      changerEmail: json['changer_email']?.toString() ?? '',
    );
  }
}

/// Completion certificate summary in details view
class AdminCertificateSummary {
  final int id;
  final String certificateNumber;
  final String issuedAt;
  final String issuerName;
  final String webUrl;

  const AdminCertificateSummary({
    required this.id,
    required this.certificateNumber,
    required this.issuedAt,
    required this.issuerName,
    required this.webUrl,
  });

  factory AdminCertificateSummary.fromJson(Map<String, dynamic> json) {
    return AdminCertificateSummary(
      id: int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      certificateNumber: json['certificate_number']?.toString() ?? '',
      issuedAt: json['issued_at']?.toString() ?? '',
      issuerName: json['issuer_name']?.toString() ?? '',
      webUrl: json['web_url']?.toString() ?? '',
    );
  }
}

/// Complete aggregated details model for single request workspace
class AdminRequestDetailsModel {
  final AdminRequestSummaryDetail request;
  final AdminBeneficiaryDetail beneficiary;
  final AdminRequesterDetail requester;
  final AdminPaymentDetail? payment;
  final List<AdminAssignmentItem> assignments;
  final List<AdminStepProgressItem> stepProgress;
  final List<AdminDocumentItem> documents;
  final List<AdminStatusHistoryItem> history;
  final AdminCertificateSummary? certificate;
  final List<String> permittedActions;

  const AdminRequestDetailsModel({
    required this.request,
    required this.beneficiary,
    required this.requester,
    this.payment,
    required this.assignments,
    required this.stepProgress,
    required this.documents,
    required this.history,
    this.certificate,
    required this.permittedActions,
  });

  factory AdminRequestDetailsModel.fromJson(Map<String, dynamic> json) {
    final rawReq = json['request'] is Map<String, dynamic>
        ? json['request'] as Map<String, dynamic>
        : <String, dynamic>{};

    final rawBen = json['beneficiary'] is Map<String, dynamic>
        ? json['beneficiary'] as Map<String, dynamic>
        : <String, dynamic>{};

    final rawReqAcc = json['requester'] is Map<String, dynamic>
        ? json['requester'] as Map<String, dynamic>
        : <String, dynamic>{};

    final rawPay = json['payment'] is Map<String, dynamic>
        ? json['payment'] as Map<String, dynamic>
        : null;

    final rawAssignments = json['assignments'];
    final List<AdminAssignmentItem> assignments = [];
    if (rawAssignments is List) {
      for (final a in rawAssignments) {
        if (a is Map<String, dynamic>) {
          assignments.add(AdminAssignmentItem.fromJson(a));
        }
      }
    }

    final rawSteps = json['step_progress'];
    final List<AdminStepProgressItem> steps = [];
    if (rawSteps is List) {
      for (final s in rawSteps) {
        if (s is Map<String, dynamic>) {
          steps.add(AdminStepProgressItem.fromJson(s));
        }
      }
    }

    final rawDocs = json['documents'];
    final List<AdminDocumentItem> documents = [];
    if (rawDocs is List) {
      for (final d in rawDocs) {
        if (d is Map<String, dynamic>) {
          documents.add(AdminDocumentItem.fromJson(d));
        }
      }
    }

    final rawHistory = json['history'];
    final List<AdminStatusHistoryItem> history = [];
    if (rawHistory is List) {
      for (final h in rawHistory) {
        if (h is Map<String, dynamic>) {
          history.add(AdminStatusHistoryItem.fromJson(h));
        }
      }
    }

    final rawCert = json['certificate'] is Map<String, dynamic>
        ? json['certificate'] as Map<String, dynamic>
        : null;

    final rawActions = json['permitted_actions'];
    final List<String> permitted = [];
    if (rawActions is List) {
      for (final act in rawActions) {
        permitted.add(act.toString());
      }
    }

    return AdminRequestDetailsModel(
      request: AdminRequestSummaryDetail.fromJson(rawReq),
      beneficiary: AdminBeneficiaryDetail.fromJson(rawBen),
      requester: AdminRequesterDetail.fromJson(rawReqAcc),
      payment: rawPay != null ? AdminPaymentDetail.fromJson(rawPay) : null,
      assignments: assignments,
      stepProgress: steps,
      documents: documents,
      history: history,
      certificate: rawCert != null ? AdminCertificateSummary.fromJson(rawCert) : null,
      permittedActions: permitted,
    );
  }
}
