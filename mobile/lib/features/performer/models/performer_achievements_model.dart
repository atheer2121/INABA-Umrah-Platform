// Data models for the Performer Achievements and Completed Umrah History (Phase 5)
// Strictly maps real backend fields from PerformerAchievementsService & PerformerAchievementsRepository.

class PerformerAchievementsMetricsModel {
  final int completedUmrahs;
  final int completedSteps;
  final int verifiedEvidences;
  final int certificatesIssued;

  const PerformerAchievementsMetricsModel({
    this.completedUmrahs = 0,
    this.completedSteps = 0,
    this.verifiedEvidences = 0,
    this.certificatesIssued = 0,
  });

  const PerformerAchievementsMetricsModel.empty()
      : completedUmrahs = 0,
        completedSteps = 0,
        verifiedEvidences = 0,
        certificatesIssued = 0;

  factory PerformerAchievementsMetricsModel.fromJson(Map<String, dynamic> json) {
    int extractCount(dynamic val) {
      if (val is int) return val;
      return int.tryParse(val?.toString() ?? '0') ?? 0;
    }

    return PerformerAchievementsMetricsModel(
      completedUmrahs: extractCount(json['completed_umrahs']),
      completedSteps: extractCount(json['completed_steps']),
      verifiedEvidences: extractCount(json['verified_evidences']),
      certificatesIssued: extractCount(json['certificates_issued']),
    );
  }
}

class CompletedUmrahHistoryItemModel {
  final int assignmentId;
  final int requestId;
  final String requestNumber;
  final String beneficiaryName;
  final String completedDate;
  final bool hasCertificate;
  final String? certificateNumber;
  final String? certificateIssuedAt;
  final String? certificateUrl;

  const CompletedUmrahHistoryItemModel({
    required this.assignmentId,
    required this.requestId,
    required this.requestNumber,
    required this.beneficiaryName,
    required this.completedDate,
    required this.hasCertificate,
    this.certificateNumber,
    this.certificateIssuedAt,
    this.certificateUrl,
  });

  factory CompletedUmrahHistoryItemModel.fromJson(Map<String, dynamic> json) {
    return CompletedUmrahHistoryItemModel(
      assignmentId: int.tryParse(json['assignment_id']?.toString() ?? '0') ?? 0,
      requestId: int.tryParse(json['request_id']?.toString() ?? '0') ?? 0,
      requestNumber: json['request_number']?.toString() ?? '',
      beneficiaryName: json['beneficiary_name']?.toString() ?? '—',
      completedDate: json['completed_date']?.toString() ?? '',
      hasCertificate: json['has_certificate'] == true || json['has_certificate'] == 1 || json['has_certificate'] == '1',
      certificateNumber: json['certificate_number']?.toString(),
      certificateIssuedAt: json['certificate_issued_at']?.toString(),
      certificateUrl: json['certificate_url']?.toString(),
    );
  }
}

class PerformerAchievementsPageModel {
  final PerformerAchievementsMetricsModel metrics;
  final List<CompletedUmrahHistoryItemModel> historyItems;
  final int total;
  final int page;
  final int perPage;
  final int totalPages;

  const PerformerAchievementsPageModel({
    required this.metrics,
    required this.historyItems,
    this.total = 0,
    this.page = 1,
    this.perPage = 10,
    this.totalPages = 1,
  });

  factory PerformerAchievementsPageModel.fromJson(Map<String, dynamic> json) {
    final rawMetrics = json['metrics'] is Map<String, dynamic>
        ? json['metrics'] as Map<String, dynamic>
        : <String, dynamic>{};

    final rawHistory = json['history'] is Map<String, dynamic>
        ? json['history'] as Map<String, dynamic>
        : <String, dynamic>{};

    final rawItems = rawHistory['items'] is List ? rawHistory['items'] as List : [];
    final items = rawItems
        .whereType<Map<String, dynamic>>()
        .map((i) => CompletedUmrahHistoryItemModel.fromJson(i))
        .toList();

    return PerformerAchievementsPageModel(
      metrics: PerformerAchievementsMetricsModel.fromJson(rawMetrics),
      historyItems: items,
      total: int.tryParse(rawHistory['total']?.toString() ?? '0') ?? 0,
      page: int.tryParse(rawHistory['page']?.toString() ?? '1') ?? 1,
      perPage: int.tryParse(rawHistory['per_page']?.toString() ?? '10') ?? 10,
      totalPages: int.tryParse(rawHistory['total_pages']?.toString() ?? '1') ?? 1,
    );
  }

  factory PerformerAchievementsPageModel.empty() {
    return const PerformerAchievementsPageModel(
      metrics: PerformerAchievementsMetricsModel.empty(),
      historyItems: [],
      total: 0,
      page: 1,
      perPage: 10,
      totalPages: 1,
    );
  }
}
