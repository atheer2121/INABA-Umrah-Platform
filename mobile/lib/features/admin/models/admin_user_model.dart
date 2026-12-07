import '../../../core/config/api_config.dart';

/// Role entity assigned to a user
class AdminUserRole {
  final int? roleId;
  final String roleName;
  final String displayNameAr;
  final String? description;
  final String? assignedAt;

  const AdminUserRole({
    this.roleId,
    required this.roleName,
    required this.displayNameAr,
    this.description,
    this.assignedAt,
  });

  factory AdminUserRole.fromJson(Map<String, dynamic> json) {
    return AdminUserRole(
      roleId: json['role_id'] != null ? int.tryParse(json['role_id'].toString()) : null,
      roleName: json['role_name']?.toString() ?? '',
      displayNameAr: json['display_name_ar']?.toString() ?? json['role_name']?.toString() ?? '',
      description: json['description']?.toString(),
      assignedAt: json['assigned_at']?.toString(),
    );
  }
}

/// Single user item for administrative list
class AdminUserListItem {
  final int id;
  final String fullName;
  final String email;
  final String phoneNumber;
  final String identityType;
  final String accountStatus;
  final String statusLabel;
  final String statusBadge;
  final String? profileImageUrl;
  final List<AdminUserRole> roles;
  final String createdAt;
  final String updatedAt;

  String? get avatarUrl => profileImageUrl;

  const AdminUserListItem({
    required this.id,
    required this.fullName,
    required this.email,
    required this.phoneNumber,
    required this.identityType,
    required this.accountStatus,
    required this.statusLabel,
    required this.statusBadge,
    this.profileImageUrl,
    required this.roles,
    required this.createdAt,
    required this.updatedAt,
  });

  factory AdminUserListItem.fromJson(Map<String, dynamic> json) {
    final rawRoles = json['roles'];
    final List<AdminUserRole> parsedRoles = [];
    if (rawRoles is List) {
      for (final r in rawRoles) {
        if (r is Map<String, dynamic>) {
          parsedRoles.add(AdminUserRole.fromJson(r));
        }
      }
    }

    final rawImg = (json['profile_image_url'] ??
            json['avatar_url'] ??
            json['profile_image_path'] ??
            json['profile_image'])
        ?.toString();

    return AdminUserListItem(
      id: int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      fullName: json['full_name']?.toString() ?? '',
      email: json['email']?.toString() ?? '',
      phoneNumber: json['phone_number']?.toString() ?? '',
      identityType: json['identity_type']?.toString() ?? '',
      accountStatus: json['account_status']?.toString() ?? 'active',
      statusLabel: json['status_label']?.toString() ?? json['account_status']?.toString() ?? '',
      statusBadge: json['status_badge']?.toString() ?? 'badge-neutral',
      profileImageUrl: (rawImg != null && rawImg.isNotEmpty) ? ApiConfig.resolveAssetUrl(rawImg) : null,
      roles: parsedRoles,
      createdAt: json['created_at']?.toString() ?? '',
      updatedAt: json['updated_at']?.toString() ?? '',
    );
  }

  bool hasRole(String roleCode) {
    return roles.any((r) => r.roleName.toLowerCase() == roleCode.toLowerCase());
  }

  String get initials {
    final parts = fullName.trim().split(RegExp(r'\s+'));
    if (parts.isEmpty || parts[0].isEmpty) return 'U';
    if (parts.length == 1) return parts[0][0].toUpperCase();
    return '${parts[0][0]}${parts[1][0]}'.toUpperCase();
  }
}

/// User counts and role breakdown metrics
class AdminUsersMetrics {
  final int total;
  final int requester;
  final int performer;
  final int supervisor;
  final int admin;
  final int active;
  final int suspended;
  final int pending;

  const AdminUsersMetrics({
    this.total = 0,
    this.requester = 0,
    this.performer = 0,
    this.supervisor = 0,
    this.admin = 0,
    this.active = 0,
    this.suspended = 0,
    this.pending = 0,
  });

  factory AdminUsersMetrics.fromJson(Map<String, dynamic> json) {
    return AdminUsersMetrics(
      total: int.tryParse(json['total']?.toString() ?? '0') ?? 0,
      requester: int.tryParse(json['requester']?.toString() ?? '0') ?? 0,
      performer: int.tryParse(json['performer']?.toString() ?? '0') ?? 0,
      supervisor: int.tryParse(json['supervisor']?.toString() ?? '0') ?? 0,
      admin: int.tryParse(json['admin']?.toString() ?? '0') ?? 0,
      active: int.tryParse(json['active']?.toString() ?? '0') ?? 0,
      suspended: int.tryParse(json['suspended']?.toString() ?? '0') ?? 0,
      pending: int.tryParse(json['pending']?.toString() ?? '0') ?? 0,
    );
  }
}

/// Paginated Users response package
class AdminUsersPageModel {
  final AdminUsersMetrics metrics;
  final List<AdminUserListItem> items;
  final int page;
  final int perPage;
  final int total;
  final int totalPages;

  const AdminUsersPageModel({
    required this.metrics,
    required this.items,
    required this.page,
    required this.perPage,
    required this.total,
    required this.totalPages,
  });

  factory AdminUsersPageModel.fromJson(Map<String, dynamic> json) {
    final rawMetrics = json['metrics'] is Map<String, dynamic>
        ? json['metrics'] as Map<String, dynamic>
        : <String, dynamic>{};

    final rawPagination = json['pagination'] is Map<String, dynamic>
        ? json['pagination'] as Map<String, dynamic>
        : <String, dynamic>{};

    final rawItems = json['items'];
    final List<AdminUserListItem> parsedItems = [];
    if (rawItems is List) {
      for (final i in rawItems) {
        if (i is Map<String, dynamic>) {
          parsedItems.add(AdminUserListItem.fromJson(i));
        }
      }
    }

    return AdminUsersPageModel(
      metrics: AdminUsersMetrics.fromJson(rawMetrics),
      items: parsedItems,
      page: int.tryParse(rawPagination['page']?.toString() ?? '1') ?? 1,
      perPage: int.tryParse(rawPagination['per_page']?.toString() ?? '15') ?? 15,
      total: int.tryParse(rawPagination['total']?.toString() ?? '0') ?? 0,
      totalPages: int.tryParse(rawPagination['total_pages']?.toString() ?? '1') ?? 1,
    );
  }

  factory AdminUsersPageModel.empty() {
    return const AdminUsersPageModel(
      metrics: AdminUsersMetrics(),
      items: [],
      page: 1,
      perPage: 15,
      total: 0,
      totalPages: 1,
    );
  }
}

/// Requester domain activity counters
class AdminUserRequesterActivity {
  final int beneficiariesCount;
  final int requestsCount;

  const AdminUserRequesterActivity({
    this.beneficiariesCount = 0,
    this.requestsCount = 0,
  });

  factory AdminUserRequesterActivity.fromJson(Map<String, dynamic> json) {
    return AdminUserRequesterActivity(
      beneficiariesCount: int.tryParse(json['beneficiaries_count']?.toString() ?? '0') ?? 0,
      requestsCount: int.tryParse(json['requests_count']?.toString() ?? '0') ?? 0,
    );
  }
}

/// Performer domain profile and execution counters
class AdminUserPerformerActivity {
  final bool hasProfile;
  final String applicationStatus;
  final int? experienceYears;
  final int assignmentsCount;

  const AdminUserPerformerActivity({
    this.hasProfile = false,
    this.applicationStatus = '',
    this.experienceYears,
    this.assignmentsCount = 0,
  });

  factory AdminUserPerformerActivity.fromJson(Map<String, dynamic> json) {
    return AdminUserPerformerActivity(
      hasProfile: json['has_profile'] == true || json['has_profile'] == 1,
      applicationStatus: json['application_status']?.toString() ?? '',
      experienceYears: json['experience_years'] != null ? int.tryParse(json['experience_years'].toString()) : null,
      assignmentsCount: int.tryParse(json['assignments_count']?.toString() ?? '0') ?? 0,
    );
  }
}

/// Supervisor dispatch counters
class AdminUserSupervisorActivity {
  final int assignedCount;

  const AdminUserSupervisorActivity({
    this.assignedCount = 0,
  });

  factory AdminUserSupervisorActivity.fromJson(Map<String, dynamic> json) {
    return AdminUserSupervisorActivity(
      assignedCount: int.tryParse(json['assigned_count']?.toString() ?? '0') ?? 0,
    );
  }
}

/// Permitted administrative operations on this target user
class AdminUserPermittedActions {
  final bool isSelf;
  final bool isLastAdmin;
  final bool canSuspend;
  final bool canActivate;
  final List<String> assignableRoles;
  final List<String> removableRoles;
  final bool canDelete;
  final Map<String, dynamic>? deletionBlockers;

  const AdminUserPermittedActions({
    this.isSelf = false,
    this.isLastAdmin = false,
    this.canSuspend = false,
    this.canActivate = false,
    this.assignableRoles = const [],
    this.removableRoles = const [],
    this.canDelete = false,
    this.deletionBlockers,
  });

  factory AdminUserPermittedActions.fromJson(Map<String, dynamic> json) {
    final rawAssignable = json['assignable_roles'];
    final List<String> assignable = [];
    if (rawAssignable is List) {
      for (final r in rawAssignable) {
        assignable.add(r.toString());
      }
    }

    final rawRemovable = json['removable_roles'];
    final List<String> removable = [];
    if (rawRemovable is List) {
      for (final r in rawRemovable) {
        removable.add(r.toString());
      }
    }

    return AdminUserPermittedActions(
      isSelf: json['is_self'] == true,
      isLastAdmin: json['is_last_admin'] == true,
      canSuspend: json['can_suspend'] == true,
      canActivate: json['can_activate'] == true,
      assignableRoles: assignable,
      removableRoles: removable,
      canDelete: json['can_delete'] == true,
      deletionBlockers: json['deletion_blockers'] is Map<String, dynamic>
          ? json['deletion_blockers'] as Map<String, dynamic>
          : null,
    );
  }
}

/// Immutable audit trail item relating to user
class AdminUserAuditLogItem {
  final int id;
  final int actorId;
  final String actorName;
  final String actorRole;
  final String actionType;
  final String targetEntity;
  final int targetId;
  final Map<String, dynamic>? details;
  final String createdAt;

  const AdminUserAuditLogItem({
    required this.id,
    required this.actorId,
    required this.actorName,
    required this.actorRole,
    required this.actionType,
    required this.targetEntity,
    required this.targetId,
    this.details,
    required this.createdAt,
  });

  factory AdminUserAuditLogItem.fromJson(Map<String, dynamic> json) {
    return AdminUserAuditLogItem(
      id: int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      actorId: int.tryParse(json['actor_id']?.toString() ?? '0') ?? 0,
      actorName: json['actor_name']?.toString() ?? 'System',
      actorRole: json['actor_role']?.toString() ?? '',
      actionType: json['action_type']?.toString() ?? '',
      targetEntity: json['target_entity']?.toString() ?? '',
      targetId: int.tryParse(json['target_id']?.toString() ?? '0') ?? 0,
      details: json['details'] is Map<String, dynamic> ? json['details'] as Map<String, dynamic> : null,
      createdAt: json['created_at']?.toString() ?? '',
    );
  }
}

/// Complete aggregated details package for single user governance workspace
class AdminUserDetailsModel {
  final AdminUserListItem user;
  final String identityIssuingCountryCode;
  final String identityNumber;
  final AdminUserRequesterActivity requesterActivity;
  final AdminUserPerformerActivity performerActivity;
  final AdminUserSupervisorActivity supervisorActivity;
  final AdminUserPermittedActions permittedActions;
  final List<AdminUserAuditLogItem> auditLogs;

  const AdminUserDetailsModel({
    required this.user,
    required this.identityIssuingCountryCode,
    required this.identityNumber,
    required this.requesterActivity,
    required this.performerActivity,
    required this.supervisorActivity,
    required this.permittedActions,
    required this.auditLogs,
  });

  factory AdminUserDetailsModel.fromJson(Map<String, dynamic> json) {
    final rawUser = json['user'] is Map<String, dynamic>
        ? json['user'] as Map<String, dynamic>
        : <String, dynamic>{};

    final rawActivity = json['activity'] is Map<String, dynamic>
        ? json['activity'] as Map<String, dynamic>
        : <String, dynamic>{};

    final rawPermitted = json['permitted_actions'] is Map<String, dynamic>
        ? json['permitted_actions'] as Map<String, dynamic>
        : <String, dynamic>{};

    final rawLogs = json['audit_logs'];
    final List<AdminUserAuditLogItem> parsedLogs = [];
    if (rawLogs is List) {
      for (final l in rawLogs) {
        if (l is Map<String, dynamic>) {
          parsedLogs.add(AdminUserAuditLogItem.fromJson(l));
        }
      }
    }

    return AdminUserDetailsModel(
      user: AdminUserListItem.fromJson(rawUser),
      identityIssuingCountryCode: rawUser['identity_issuing_country_code']?.toString() ?? '',
      identityNumber: rawUser['identity_number']?.toString() ?? '',
      requesterActivity: AdminUserRequesterActivity.fromJson(
        rawActivity['requester'] is Map<String, dynamic> ? rawActivity['requester'] as Map<String, dynamic> : {},
      ),
      performerActivity: AdminUserPerformerActivity.fromJson(
        rawActivity['performer'] is Map<String, dynamic> ? rawActivity['performer'] as Map<String, dynamic> : {},
      ),
      supervisorActivity: AdminUserSupervisorActivity.fromJson(
        rawActivity['supervisor'] is Map<String, dynamic> ? rawActivity['supervisor'] as Map<String, dynamic> : {},
      ),
      permittedActions: AdminUserPermittedActions.fromJson(rawPermitted),
      auditLogs: parsedLogs,
    );
  }
}
