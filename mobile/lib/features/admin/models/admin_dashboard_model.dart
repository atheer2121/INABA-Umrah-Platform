import '../../../core/config/api_config.dart';

/// Single monetary/currency breakdown item for completed payments KPI
class AdminCurrencyBreakdown {
  final int count;
  final double totalAmount;
  final String currency;

  const AdminCurrencyBreakdown({
    required this.count,
    required this.totalAmount,
    required this.currency,
  });

  factory AdminCurrencyBreakdown.fromJson(Map<String, dynamic> json) {
    return AdminCurrencyBreakdown(
      count: int.tryParse(json['count']?.toString() ?? '0') ?? 0,
      totalAmount: double.tryParse(json['total_amount']?.toString() ?? '0') ?? 0.0,
      currency: json['currency']?.toString() ?? 'SAR',
    );
  }
}

/// Generic container for operational KPI values
class AdminMetricItem {
  final int value;
  final String formatted;
  final int total;
  final int active;
  final int pendingReview;
  final String? note;
  final List<AdminCurrencyBreakdown> currencies;

  const AdminMetricItem({
    this.value = 0,
    required this.formatted,
    this.total = 0,
    this.active = 0,
    this.pendingReview = 0,
    this.note,
    this.currencies = const [],
  });

  factory AdminMetricItem.fromJson(Map<String, dynamic> json) {
    final rawCurrencies = json['currencies'];
    final List<AdminCurrencyBreakdown> parsedCurrencies = [];
    if (rawCurrencies is List) {
      for (final c in rawCurrencies) {
        if (c is Map<String, dynamic>) {
          parsedCurrencies.add(AdminCurrencyBreakdown.fromJson(c));
        }
      }
    }

    return AdminMetricItem(
      value: int.tryParse(json['value']?.toString() ?? json['count']?.toString() ?? '0') ?? 0,
      formatted: json['formatted']?.toString() ?? '0',
      total: int.tryParse(json['total']?.toString() ?? '0') ?? 0,
      active: int.tryParse(json['active']?.toString() ?? '0') ?? 0,
      pendingReview: int.tryParse(json['pending_review']?.toString() ?? '0') ?? 0,
      note: json['note']?.toString(),
      currencies: parsedCurrencies,
    );
  }

  factory AdminMetricItem.zero() {
    return const AdminMetricItem(formatted: '0');
  }
}

/// Umrah Request status distribution record for Donut Chart
class AdminStatusDistributionItem {
  final String status;
  final String label;
  final String badge;
  final int count;
  final double percentage;

  const AdminStatusDistributionItem({
    required this.status,
    required this.label,
    required this.badge,
    required this.count,
    required this.percentage,
  });

  factory AdminStatusDistributionItem.fromJson(Map<String, dynamic> json) {
    return AdminStatusDistributionItem(
      status: json['status']?.toString() ?? '',
      label: json['label']?.toString() ?? '',
      badge: json['badge']?.toString() ?? '',
      count: int.tryParse(json['count']?.toString() ?? '0') ?? 0,
      percentage: double.tryParse(json['percentage']?.toString() ?? '0') ?? 0.0,
    );
  }
}

/// 30-Day trend coordinate point for Trend Area/Line Chart
class AdminTrendPoint {
  final String date;
  final String label;
  final int count;

  const AdminTrendPoint({
    required this.date,
    required this.label,
    required this.count,
  });

  factory AdminTrendPoint.fromJson(Map<String, dynamic> json) {
    return AdminTrendPoint(
      date: json['date']?.toString() ?? '',
      label: json['label']?.toString() ?? '',
      count: int.tryParse(json['count']?.toString() ?? '0') ?? 0,
    );
  }
}

/// Recent Umrah request item
class AdminRecentRequestItem {
  final int id;
  final String requestNumber;
  final String beneficiaryName;
  final String currentStatus;
  final String createdAt;

  const AdminRecentRequestItem({
    required this.id,
    required this.requestNumber,
    required this.beneficiaryName,
    required this.currentStatus,
    required this.createdAt,
  });

  factory AdminRecentRequestItem.fromJson(Map<String, dynamic> json) {
    return AdminRecentRequestItem(
      id: int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      requestNumber: json['request_number']?.toString() ?? '',
      beneficiaryName: json['beneficiary_name']?.toString() ?? '',
      currentStatus: json['current_status']?.toString() ?? '',
      createdAt: json['created_at']?.toString() ?? '',
    );
  }
}

/// Recent performer qualification application item
class AdminRecentPerformerApplication {
  final int id;
  final String applicantName;
  final String applicationStatus;
  final String createdAt;

  const AdminRecentPerformerApplication({
    required this.id,
    required this.applicantName,
    required this.applicationStatus,
    required this.createdAt,
  });

  factory AdminRecentPerformerApplication.fromJson(Map<String, dynamic> json) {
    return AdminRecentPerformerApplication(
      id: int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      applicantName: json['applicant_name']?.toString() ?? '',
      applicationStatus: json['application_status']?.toString() ?? '',
      createdAt: json['created_at']?.toString() ?? '',
    );
  }
}

/// Admin profile summary attached to dashboard payload
class AdminProfileSummary {
  final int id;
  final String fullName;
  final String email;
  final String roleCode;
  final String? avatarUrl;

  const AdminProfileSummary({
    required this.id,
    required this.fullName,
    required this.email,
    required this.roleCode,
    this.avatarUrl,
  });

  factory AdminProfileSummary.fromJson(Map<String, dynamic> json) {
    final rawAvatar = json['avatar_url']?.toString();
    return AdminProfileSummary(
      id: int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      fullName: json['full_name']?.toString() ?? '',
      email: json['email']?.toString() ?? '',
      roleCode: json['role_code']?.toString() ?? 'admin',
      avatarUrl: (rawAvatar != null && rawAvatar.isNotEmpty)
          ? ApiConfig.resolveAssetUrl(rawAvatar)
          : null,
    );
  }
}

/// Root Admin Dashboard Aggregate Model
class AdminDashboardModel {
  final AdminMetricItem totalUsers;
  final AdminMetricItem performerApplications;
  final AdminMetricItem activeRequests;
  final AdminMetricItem assignments;
  final AdminMetricItem completedPayments;
  final AdminMetricItem completionCertificates;

  final List<AdminStatusDistributionItem> statusDistribution;
  final int statusDistributionTotal;

  final List<AdminTrendPoint> requestTrend;
  final int requestTrendMaxCount;

  final List<AdminRecentRequestItem> recentRequests;
  final List<AdminRecentPerformerApplication> recentPerformerApplications;

  final int notificationsUnreadCount;
  final AdminProfileSummary? adminProfile;

  const AdminDashboardModel({
    required this.totalUsers,
    required this.performerApplications,
    required this.activeRequests,
    required this.assignments,
    required this.completedPayments,
    required this.completionCertificates,
    required this.statusDistribution,
    required this.statusDistributionTotal,
    required this.requestTrend,
    required this.requestTrendMaxCount,
    required this.recentRequests,
    required this.recentPerformerApplications,
    required this.notificationsUnreadCount,
    this.adminProfile,
  });

  factory AdminDashboardModel.fromJson(
    Map<String, dynamic> json, {
    int? unreadNotificationsCount,
  }) {
    final metrics = (json['metrics'] is Map<String, dynamic>)
        ? json['metrics'] as Map<String, dynamic>
        : <String, dynamic>{};

    final rawStatusDist = (json['status_distribution'] is Map<String, dynamic>)
        ? json['status_distribution'] as Map<String, dynamic>
        : <String, dynamic>{};
    final rawStatusItems = rawStatusDist['items'];
    final List<AdminStatusDistributionItem> statusItems = [];
    if (rawStatusItems is List) {
      for (final item in rawStatusItems) {
        if (item is Map<String, dynamic>) {
          statusItems.add(AdminStatusDistributionItem.fromJson(item));
        }
      }
    }

    final rawTrend = (json['request_trend'] is Map<String, dynamic>)
        ? json['request_trend'] as Map<String, dynamic>
        : <String, dynamic>{};
    final rawTimeline = rawTrend['timeline'];
    final List<AdminTrendPoint> timelinePoints = [];
    if (rawTimeline is List) {
      for (final point in rawTimeline) {
        if (point is Map<String, dynamic>) {
          timelinePoints.add(AdminTrendPoint.fromJson(point));
        }
      }
    }

    final rawRecentRequests = json['recent_requests'];
    final List<AdminRecentRequestItem> recentRequests = [];
    if (rawRecentRequests is List) {
      for (final r in rawRecentRequests) {
        if (r is Map<String, dynamic>) {
          recentRequests.add(AdminRecentRequestItem.fromJson(r));
        }
      }
    }

    final rawRecentPerformers = json['recent_performer_applications'];
    final List<AdminRecentPerformerApplication> recentPerformers = [];
    if (rawRecentPerformers is List) {
      for (final p in rawRecentPerformers) {
        if (p is Map<String, dynamic>) {
          recentPerformers.add(AdminRecentPerformerApplication.fromJson(p));
        }
      }
    }

    final rawProfile = json['admin_profile'];
    final AdminProfileSummary? profile = (rawProfile is Map<String, dynamic>)
        ? AdminProfileSummary.fromJson(rawProfile)
        : null;

    final unread = unreadNotificationsCount ??
        int.tryParse(json['notifications_unread_count']?.toString() ?? '0') ??
        0;

    return AdminDashboardModel(
      totalUsers: metrics['total_users'] is Map<String, dynamic>
          ? AdminMetricItem.fromJson(metrics['total_users'])
          : AdminMetricItem.zero(),
      performerApplications: metrics['performer_applications'] is Map<String, dynamic>
          ? AdminMetricItem.fromJson(metrics['performer_applications'])
          : AdminMetricItem.zero(),
      activeRequests: metrics['active_requests'] is Map<String, dynamic>
          ? AdminMetricItem.fromJson(metrics['active_requests'])
          : AdminMetricItem.zero(),
      assignments: metrics['assignments'] is Map<String, dynamic>
          ? AdminMetricItem.fromJson(metrics['assignments'])
          : AdminMetricItem.zero(),
      completedPayments: metrics['completed_payments'] is Map<String, dynamic>
          ? AdminMetricItem.fromJson(metrics['completed_payments'])
          : AdminMetricItem.zero(),
      completionCertificates: metrics['completion_certificates'] is Map<String, dynamic>
          ? AdminMetricItem.fromJson(metrics['completion_certificates'])
          : AdminMetricItem.zero(),
      statusDistribution: statusItems,
      statusDistributionTotal:
          int.tryParse(rawStatusDist['total']?.toString() ?? '0') ?? 0,
      requestTrend: timelinePoints,
      requestTrendMaxCount:
          int.tryParse(rawTrend['max_count']?.toString() ?? '0') ?? 0,
      recentRequests: recentRequests,
      recentPerformerApplications: recentPerformers,
      notificationsUnreadCount: unread,
      adminProfile: profile,
    );
  }

  factory AdminDashboardModel.empty() {
    return const AdminDashboardModel(
      totalUsers: AdminMetricItem(formatted: '0'),
      performerApplications: AdminMetricItem(formatted: '0'),
      activeRequests: AdminMetricItem(formatted: '0'),
      assignments: AdminMetricItem(formatted: '0'),
      completedPayments: AdminMetricItem(formatted: '0'),
      completionCertificates: AdminMetricItem(formatted: '0'),
      statusDistribution: [],
      statusDistributionTotal: 0,
      requestTrend: [],
      requestTrendMaxCount: 0,
      recentRequests: [],
      recentPerformerApplications: [],
      notificationsUnreadCount: 0,
    );
  }
}
