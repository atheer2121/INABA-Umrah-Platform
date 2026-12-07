/// Core Request Data DTO in Request Details
class RequestCoreModel {
  final int id;
  final String requestNumber;
  final int beneficiaryId;
  final String beneficiaryName;
  final String beneficiaryCondition;
  final String beneficiaryCountry;
  final String? beneficiaryCity;
  final String relationshipToBeneficiary;
  final String proxyReason;
  final String preferredPeriod;
  final String? specialSupplications;
  final String currentStatus;
  final String createdAt;
  final String updatedAt;

  const RequestCoreModel({
    required this.id,
    required this.requestNumber,
    required this.beneficiaryId,
    required this.beneficiaryName,
    required this.beneficiaryCondition,
    required this.beneficiaryCountry,
    this.beneficiaryCity,
    required this.relationshipToBeneficiary,
    required this.proxyReason,
    required this.preferredPeriod,
    this.specialSupplications,
    required this.currentStatus,
    required this.createdAt,
    required this.updatedAt,
  });

  factory RequestCoreModel.fromJson(Map<String, dynamic> json) {
    return RequestCoreModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      requestNumber: (json['request_number'] as String?) ?? '',
      beneficiaryId: (json['beneficiary_id'] as num?)?.toInt() ?? 0,
      beneficiaryName: (json['beneficiary_name'] as String?) ?? '',
      beneficiaryCondition: (json['beneficiary_condition'] as String?) ?? '',
      beneficiaryCountry: (json['beneficiary_country'] as String?) ?? '',
      beneficiaryCity: json['beneficiary_city'] as String?,
      relationshipToBeneficiary: (json['relationship_to_beneficiary'] as String?) ?? '',
      proxyReason: (json['proxy_reason'] as String?) ?? '',
      preferredPeriod: (json['preferred_period'] as String?) ?? 'asap',
      specialSupplications: json['special_supplications'] as String?,
      currentStatus: (json['current_status'] as String?) ?? 'new',
      createdAt: (json['created_at'] as String?) ?? '',
      updatedAt: (json['updated_at'] as String?) ?? '',
    );
  }
}

/// Request Status Transition Audit History Item
class RequestHistoryItemModel {
  final int id;
  final String? oldStatus;
  final String newStatus;
  final String? changeReasonOrNotes;
  final String createdAt;

  const RequestHistoryItemModel({
    required this.id,
    this.oldStatus,
    required this.newStatus,
    this.changeReasonOrNotes,
    required this.createdAt,
  });

  /// Canonical destination status alias
  String get toStatus => newStatus;

  /// Safe note/reason alias
  String? get notes => changeReasonOrNotes;

  factory RequestHistoryItemModel.fromJson(Map<String, dynamic> json) {
    return RequestHistoryItemModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      oldStatus: json['old_status'] as String?,
      newStatus: (json['new_status'] as String?) ?? (json['to_status'] as String?) ?? '',
      changeReasonOrNotes: (json['change_reason_or_notes'] as String?) ?? (json['notes'] as String?),
      createdAt: (json['created_at'] as String?) ?? '',
    );
  }
}

/// Request Supporting Document Metadata (Safe: No physical paths)
class RequestDocumentModel {
  final int id;
  final String documentType;
  final String fileName;
  final int fileSizeKb;
  final String mimeType;
  final String verificationStatus;
  final String uploadedAt;

  const RequestDocumentModel({
    required this.id,
    required this.documentType,
    required this.fileName,
    required this.fileSizeKb,
    required this.mimeType,
    required this.verificationStatus,
    required this.uploadedAt,
  });

  /// Compatibility alias for filename display
  String get originalFilename => fileName;

  /// Compatibility alias for raw byte size calculation
  int get fileSize => fileSizeKb * 1024;

  /// Compatibility alias for upload timestamp
  String get createdAt => uploadedAt;

  factory RequestDocumentModel.fromJson(Map<String, dynamic> json) {
    final rawSizeKb = json['file_size_kb'];
    final rawSize = json['file_size'];
    final int computedKb = rawSizeKb != null
        ? (rawSizeKb as num).toInt()
        : (rawSize != null ? (rawSize as num).toInt() ~/ 1024 : 0);

    return RequestDocumentModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      documentType: (json['document_type'] as String?) ?? '',
      fileName: (json['file_name'] as String?) ?? (json['original_filename'] as String?) ?? '',
      fileSizeKb: computedKb,
      mimeType: (json['mime_type'] as String?) ?? '',
      verificationStatus: (json['verification_status'] as String?) ?? 'pending',
      uploadedAt: (json['uploaded_at'] as String?) ?? (json['created_at'] as String?) ?? '',
    );
  }
}

/// Exactly 4 Umrah Execution Stages
class RequestStepProgressModel {
  final int id;
  final int stepId;
  final int stepOrder;
  final String stepNameAr;
  final String stepNameEn;
  final String stepStatus;
  final String? startedAt;
  final String? completedAt;
  final bool isSupervisorApproved;

  const RequestStepProgressModel({
    required this.id,
    required this.stepId,
    required this.stepOrder,
    required this.stepNameAr,
    required this.stepNameEn,
    required this.stepStatus,
    this.startedAt,
    this.completedAt,
    required this.isSupervisorApproved,
  });

  /// Canonical execution stage status helpers
  bool get isCompleted => stepStatus == 'completed';
  bool get isActive => stepStatus == 'active';
  bool get isPending => stepStatus == 'pending';

  factory RequestStepProgressModel.fromJson(Map<String, dynamic> json) {
    return RequestStepProgressModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      stepId: (json['step_id'] as num?)?.toInt() ?? 0,
      stepOrder: (json['step_order'] as num?)?.toInt() ?? 0,
      stepNameAr: (json['step_name_ar'] as String?) ?? '',
      stepNameEn: (json['step_name_en'] as String?) ?? '',
      stepStatus: (json['step_status'] as String?) ?? 'pending',
      startedAt: json['started_at'] as String?,
      completedAt: json['completed_at'] as String?,
      isSupervisorApproved: (json['is_supervisor_approved'] as bool?) ?? false,
    );
  }
}

/// Ritual Media Evidence Metadata
class RequestEvidenceModel {
  final int id;
  final int stepProgressId;
  final String fileType;
  final String? caption;
  final String capturedAt;
  final String verificationStatus;
  final String uploadedAt;

  const RequestEvidenceModel({
    required this.id,
    required this.stepProgressId,
    required this.fileType,
    this.caption,
    required this.capturedAt,
    required this.verificationStatus,
    required this.uploadedAt,
  });

  factory RequestEvidenceModel.fromJson(Map<String, dynamic> json) {
    return RequestEvidenceModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      stepProgressId: (json['step_progress_id'] as num?)?.toInt() ?? 0,
      fileType: (json['file_type'] as String?) ?? 'image',
      caption: json['caption'] as String?,
      capturedAt: (json['captured_at'] as String?) ?? '',
      verificationStatus: (json['verification_status'] as String?) ?? 'pending',
      uploadedAt: (json['uploaded_at'] as String?) ?? '',
    );
  }
}

/// Safe Assignment Summary
class RequestAssignmentSummaryModel {
  final String assignmentStatus;
  final String? assignedAt;
  final String? respondedAt;
  final String? completedAt;

  const RequestAssignmentSummaryModel({
    required this.assignmentStatus,
    this.assignedAt,
    this.respondedAt,
    this.completedAt,
  });

  factory RequestAssignmentSummaryModel.fromJson(Map<String, dynamic> json) {
    return RequestAssignmentSummaryModel(
      assignmentStatus: (json['assignment_status'] as String?) ?? 'assigned',
      assignedAt: json['assigned_at'] as String?,
      respondedAt: json['responded_at'] as String?,
      completedAt: json['completed_at'] as String?,
    );
  }
}

/// Safe Payment Summary
class RequestPaymentSummaryModel {
  final int id;
  final String amount;
  final String currency;
  final String paymentMethod;
  final String transactionReference;
  final String paymentStatus;
  final String? paidAt;

  const RequestPaymentSummaryModel({
    required this.id,
    required this.amount,
    required this.currency,
    required this.paymentMethod,
    required this.transactionReference,
    required this.paymentStatus,
    this.paidAt,
  });

  factory RequestPaymentSummaryModel.fromJson(Map<String, dynamic> json) {
    return RequestPaymentSummaryModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      amount: (json['amount'] as String?) ?? '0.00',
      currency: (json['currency'] as String?) ?? 'SAR',
      paymentMethod: (json['payment_method'] as String?) ?? '',
      transactionReference: (json['transaction_reference'] as String?) ?? '',
      paymentStatus: (json['payment_status'] as String?) ?? 'pending',
      paidAt: json['paid_at'] as String?,
    );
  }
}

/// Safe Certificate Metadata
class RequestCertificateSummaryModel {
  final int id;
  final String certificateNumber;
  final String issuedAt;
  final String verificationHashQr;

  const RequestCertificateSummaryModel({
    required this.id,
    required this.certificateNumber,
    required this.issuedAt,
    required this.verificationHashQr,
  });

  factory RequestCertificateSummaryModel.fromJson(Map<String, dynamic> json) {
    return RequestCertificateSummaryModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      certificateNumber: (json['certificate_number'] as String?) ?? '',
      issuedAt: (json['issued_at'] as String?) ?? '',
      verificationHashQr: (json['verification_hash_qr'] as String?) ?? '',
    );
  }
}

/// Dynamic Cancellation Policy
class CancellationPolicyModel {
  final bool canCancel;
  final String? reasonCode;
  final String? reasonKey;

  const CancellationPolicyModel({
    required this.canCancel,
    this.reasonCode,
    this.reasonKey,
  });

  String? get policyNote => null;

  factory CancellationPolicyModel.fromJson(Map<String, dynamic> json) {
    return CancellationPolicyModel(
      canCancel: (json['can_cancel'] as bool?) ?? false,
      reasonCode: json['reason_code'] as String?,
      reasonKey: json['reason_key'] as String?,
    );
  }

  const CancellationPolicyModel.empty()
      : canCancel = false,
        reasonCode = null,
        reasonKey = null;
}

/// Dynamic Payment Eligibility
class PaymentEligibilityModel {
  final bool isEligible;
  final String? amount;
  final String? currency;

  const PaymentEligibilityModel({
    required this.isEligible,
    this.amount,
    this.currency,
  });

  factory PaymentEligibilityModel.fromJson(Map<String, dynamic> json) {
    return PaymentEligibilityModel(
      isEligible: (json['is_eligible'] as bool?) ?? (json['can_pay'] as bool?) ?? false,
      amount: json['amount']?.toString(),
      currency: json['currency'] as String?,
    );
  }

  const PaymentEligibilityModel.empty()
      : isEligible = false,
        amount = null,
        currency = null;
}

/// Top-level Request Details Composite DTO
class RequesterRequestDetailsModel {
  final RequestCoreModel request;
  final List<RequestHistoryItemModel> history;
  final List<RequestDocumentModel> documents;
  final List<RequestStepProgressModel> stepProgress;
  final List<RequestEvidenceModel> evidences;
  final RequestAssignmentSummaryModel? assignment;
  final RequestPaymentSummaryModel? payment;
  final RequestCertificateSummaryModel? certificate;
  final CancellationPolicyModel cancellationPolicy;
  final PaymentEligibilityModel paymentEligibility;

  const RequesterRequestDetailsModel({
    required this.request,
    required this.history,
    required this.documents,
    required this.stepProgress,
    required this.evidences,
    this.assignment,
    this.payment,
    this.certificate,
    required this.cancellationPolicy,
    required this.paymentEligibility,
  });

  factory RequesterRequestDetailsModel.fromJson(Map<String, dynamic> json) {
    final rawReq = json['request'] as Map<String, dynamic>? ?? {};
    final request = RequestCoreModel.fromJson(rawReq);

    final rawHistory = json['history'] as List<dynamic>? ?? [];
    final history = rawHistory
        .whereType<Map<String, dynamic>>()
        .map(RequestHistoryItemModel.fromJson)
        .toList();

    final rawDocs = json['documents'] as List<dynamic>? ?? [];
    final documents = rawDocs
        .whereType<Map<String, dynamic>>()
        .map(RequestDocumentModel.fromJson)
        .toList();

    final rawSteps = json['step_progress'] as List<dynamic>? ?? [];
    final stepProgress = rawSteps
        .whereType<Map<String, dynamic>>()
        .map(RequestStepProgressModel.fromJson)
        .toList();

    final rawEvidences = json['evidences'] as List<dynamic>? ?? [];
    final evidences = rawEvidences
        .whereType<Map<String, dynamic>>()
        .map(RequestEvidenceModel.fromJson)
        .toList();

    final rawAssign = json['assignment'] as Map<String, dynamic>?;
    final assignment = rawAssign != null ? RequestAssignmentSummaryModel.fromJson(rawAssign) : null;

    final rawPayment = json['payment'] as Map<String, dynamic>?;
    final payment = rawPayment != null ? RequestPaymentSummaryModel.fromJson(rawPayment) : null;

    final rawCert = json['certificate'] as Map<String, dynamic>?;
    final certificate = rawCert != null ? RequestCertificateSummaryModel.fromJson(rawCert) : null;

    final rawCancel = json['cancellation_policy'] as Map<String, dynamic>? ?? {};
    final cancellationPolicy = CancellationPolicyModel.fromJson(rawCancel);

    final rawPayElig = json['payment_eligibility'] as Map<String, dynamic>? ?? {};
    final paymentEligibility = PaymentEligibilityModel.fromJson(rawPayElig);

    return RequesterRequestDetailsModel(
      request: request,
      history: history,
      documents: documents,
      stepProgress: stepProgress,
      evidences: evidences,
      assignment: assignment,
      payment: payment,
      certificate: certificate,
      cancellationPolicy: cancellationPolicy,
      paymentEligibility: paymentEligibility,
    );
  }
}
