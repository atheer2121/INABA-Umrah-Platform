/// Data-minimized aggregate model for Requester Dashboard (APP-2B.1)
class RequesterDashboardModel {
  final RequesterCounts counts;
  final List<DashboardRecentRequestItem> recentRequests;

  const RequesterDashboardModel({
    required this.counts,
    required this.recentRequests,
  });

  factory RequesterDashboardModel.fromJson(Map<String, dynamic> json) {
    final countsRaw = json['counts'];
    final recentRaw = json['recent_requests'];

    return RequesterDashboardModel(
      counts: countsRaw is Map<String, dynamic>
          ? RequesterCounts.fromJson(countsRaw)
          : const RequesterCounts.empty(),
      recentRequests: recentRaw is List
          ? recentRaw
              .whereType<Map<String, dynamic>>()
              .map((item) => DashboardRecentRequestItem.fromJson(item))
              .toList()
          : const [],
    );
  }

  factory RequesterDashboardModel.empty() {
    return const RequesterDashboardModel(
      counts: RequesterCounts.empty(),
      recentRequests: [],
    );
  }
}

/// Aggregated metric counters for Requester Dashboard
class RequesterCounts {
  final int total;
  final int active;
  final int completed;
  final int needsUpdate;

  const RequesterCounts({
    required this.total,
    required this.active,
    required this.completed,
    required this.needsUpdate,
  });

  const RequesterCounts.empty()
      : total = 0,
        active = 0,
        completed = 0,
        needsUpdate = 0;

  factory RequesterCounts.fromJson(Map<String, dynamic> json) {
    int parseInt(dynamic val) {
      if (val is int) return val;
      if (val is String) return int.tryParse(val) ?? 0;
      return 0;
    }

    return RequesterCounts(
      total: parseInt(json['total']),
      active: parseInt(json['active']),
      completed: parseInt(json['completed']),
      needsUpdate: parseInt(json['needs_update']),
    );
  }
}

/// Data-minimized representation of a recent request on the dashboard
class DashboardRecentRequestItem {
  final int id;
  final String requestNumber;
  final String beneficiaryName;
  final String beneficiaryCondition;
  final String relationshipToBeneficiary;
  final String preferredPeriod;
  final String currentStatus;
  final String createdAt;

  const DashboardRecentRequestItem({
    required this.id,
    required this.requestNumber,
    required this.beneficiaryName,
    required this.beneficiaryCondition,
    required this.relationshipToBeneficiary,
    required this.preferredPeriod,
    required this.currentStatus,
    required this.createdAt,
  });

  factory DashboardRecentRequestItem.fromJson(Map<String, dynamic> json) {
    return DashboardRecentRequestItem(
      id: json['id'] is int ? json['id'] as int : int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      requestNumber: json['request_number']?.toString() ?? '',
      beneficiaryName: json['beneficiary_name']?.toString() ?? '',
      beneficiaryCondition: json['beneficiary_condition']?.toString() ?? '',
      relationshipToBeneficiary: json['relationship_to_beneficiary']?.toString() ?? '',
      preferredPeriod: json['preferred_period']?.toString() ?? 'asap',
      currentStatus: json['current_status']?.toString() ?? 'new',
      createdAt: json['created_at']?.toString() ?? '',
    );
  }
}
