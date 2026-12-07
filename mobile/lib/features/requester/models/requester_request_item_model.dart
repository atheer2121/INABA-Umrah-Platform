/// Pagination DTO matching actual API keys:
/// page, per_page, total_records, total_pages, from, to
class RequesterPaginationModel {
  final int page;
  final int perPage;
  final int totalRecords;
  final int totalPages;
  final int from;
  final int to;

  const RequesterPaginationModel({
    required this.page,
    required this.perPage,
    required this.totalRecords,
    required this.totalPages,
    required this.from,
    required this.to,
  });

  bool get hasMore => page < totalPages;

  factory RequesterPaginationModel.fromJson(Map<String, dynamic> json) {
    return RequesterPaginationModel(
      page: (json['page'] as num?)?.toInt() ?? 1,
      perPage: (json['per_page'] as num?)?.toInt() ?? 20,
      totalRecords: (json['total_records'] as num?)?.toInt() ?? 0,
      totalPages: (json['total_pages'] as num?)?.toInt() ?? 1,
      from: (json['from'] as num?)?.toInt() ?? 0,
      to: (json['to'] as num?)?.toInt() ?? 0,
    );
  }

  const RequesterPaginationModel.empty()
      : page = 1,
        perPage = 20,
        totalRecords = 0,
        totalPages = 1,
        from = 0,
        to = 0;
}

/// Request List Item DTO matching GET /api/v1/requester/requests.php
class RequesterRequestItemModel {
  final int id;
  final String requestNumber;
  final int beneficiaryId;
  final String beneficiaryName;
  final String beneficiaryCondition;
  final String beneficiaryCountry;
  final String? beneficiaryCity;
  final String relationshipToBeneficiary;
  final String preferredPeriod;
  final String currentStatus;
  final String createdAt;
  final String updatedAt;

  const RequesterRequestItemModel({
    required this.id,
    required this.requestNumber,
    required this.beneficiaryId,
    required this.beneficiaryName,
    required this.beneficiaryCondition,
    required this.beneficiaryCountry,
    this.beneficiaryCity,
    required this.relationshipToBeneficiary,
    required this.preferredPeriod,
    required this.currentStatus,
    required this.createdAt,
    required this.updatedAt,
  });

  factory RequesterRequestItemModel.fromJson(Map<String, dynamic> json) {
    return RequesterRequestItemModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      requestNumber: (json['request_number'] as String?) ?? '',
      beneficiaryId: (json['beneficiary_id'] as num?)?.toInt() ?? 0,
      beneficiaryName: (json['beneficiary_name'] as String?) ?? '',
      beneficiaryCondition: (json['beneficiary_condition'] as String?) ?? '',
      beneficiaryCountry: (json['beneficiary_country'] as String?) ?? '',
      beneficiaryCity: json['beneficiary_city'] as String?,
      relationshipToBeneficiary: (json['relationship_to_beneficiary'] as String?) ?? '',
      preferredPeriod: (json['preferred_period'] as String?) ?? 'asap',
      currentStatus: (json['current_status'] as String?) ?? 'new',
      createdAt: (json['created_at'] as String?) ?? '',
      updatedAt: (json['updated_at'] as String?) ?? '',
    );
  }
}

/// Paginated page of requests
class RequesterRequestsPageModel {
  final List<RequesterRequestItemModel> items;
  final RequesterPaginationModel pagination;

  const RequesterRequestsPageModel({
    required this.items,
    required this.pagination,
  });

  factory RequesterRequestsPageModel.fromJson(Map<String, dynamic> json) {
    final rawItems = json['items'] as List<dynamic>? ?? [];
    final items = rawItems
        .whereType<Map<String, dynamic>>()
        .map(RequesterRequestItemModel.fromJson)
        .toList();

    final rawPagination = json['pagination'] as Map<String, dynamic>? ?? {};
    final pagination = RequesterPaginationModel.fromJson(rawPagination);

    return RequesterRequestsPageModel(
      items: items,
      pagination: pagination,
    );
  }

  const RequesterRequestsPageModel.empty()
      : items = const [],
        pagination = const RequesterPaginationModel.empty();
}
