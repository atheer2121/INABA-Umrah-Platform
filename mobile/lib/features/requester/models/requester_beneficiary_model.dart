/// INABA (إنابة) — Requester Beneficiary Model (Phase M2.4)
///
/// Mirrors canonical database schema:
/// - id
/// - full_name
/// - condition_type ('deceased' | 'unable')
/// - country
/// - city (optional)
/// - created_at / updated_at
///
/// IMPORTANT:
/// `relationship_to_beneficiary` is strictly request-scoped and is NOT part of this model.
class RequesterBeneficiaryModel {
  final int id;
  final String fullName;
  final String conditionType;
  final String country;
  final String? city;
  final int activeRequestsCount;
  final int completedRequestsCount;
  final int requestCount;
  final bool? isExplicitlyLocked;
  final String createdAt;
  final String updatedAt;

  const RequesterBeneficiaryModel({
    required this.id,
    required this.fullName,
    required this.conditionType,
    required this.country,
    this.city,
    this.activeRequestsCount = 0,
    this.completedRequestsCount = 0,
    this.requestCount = 0,
    this.isExplicitlyLocked,
    this.createdAt = '',
    this.updatedAt = '',
  });

  /// True if beneficiary is linked to past or active Umrah requests.
  /// When locked, full_name and condition_type are strictly immutable.
  bool get isLocked => isExplicitlyLocked ?? (requestCount > 0 || (activeRequestsCount + completedRequestsCount > 0));

  /// Total count of linked requests
  int get totalRequests => requestCount > 0 ? requestCount : (activeRequestsCount + completedRequestsCount);

  /// Helper getters for condition
  bool get isDeceased => conditionType == 'deceased';
  bool get isUnable => conditionType == 'unable';

  factory RequesterBeneficiaryModel.fromJson(Map<String, dynamic> json) {
    final active = (json['active_requests_count'] as num?)?.toInt() ?? 0;
    final completed = (json['completed_requests_count'] as num?)?.toInt() ?? 0;
    final reqCount = (json['request_count'] as num?)?.toInt() ?? (active + completed);

    return RequesterBeneficiaryModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      fullName: (json['full_name'] as String?)?.trim() ?? '',
      conditionType: (json['condition_type'] as String?)?.trim() ?? 'deceased',
      country: (json['country'] as String?)?.trim() ?? '',
      city: (json['city'] as String?)?.trim(),
      activeRequestsCount: active,
      completedRequestsCount: completed,
      requestCount: reqCount,
      isExplicitlyLocked: json['is_locked'] as bool?,
      createdAt: (json['created_at'] as String?) ?? '',
      updatedAt: (json['updated_at'] as String?) ?? '',
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'full_name': fullName,
      'condition_type': conditionType,
      'country': country,
      'city': city,
      'active_requests_count': activeRequestsCount,
      'completed_requests_count': completedRequestsCount,
      'request_count': requestCount,
      'is_locked': isLocked,
      'created_at': createdAt,
      'updated_at': updatedAt,
    };
  }

  RequesterBeneficiaryModel copyWith({
    int? id,
    String? fullName,
    String? conditionType,
    String? country,
    String? city,
    int? activeRequestsCount,
    int? completedRequestsCount,
    int? requestCount,
    bool? isExplicitlyLocked,
    String? createdAt,
    String? updatedAt,
  }) {
    return RequesterBeneficiaryModel(
      id: id ?? this.id,
      fullName: fullName ?? this.fullName,
      conditionType: conditionType ?? this.conditionType,
      country: country ?? this.country,
      city: city ?? this.city,
      activeRequestsCount: activeRequestsCount ?? this.activeRequestsCount,
      completedRequestsCount: completedRequestsCount ?? this.completedRequestsCount,
      requestCount: requestCount ?? this.requestCount,
      isExplicitlyLocked: isExplicitlyLocked ?? this.isExplicitlyLocked,
      createdAt: createdAt ?? this.createdAt,
      updatedAt: updatedAt ?? this.updatedAt,
    );
  }
}
