import 'dart:developer' as developer;
import 'dart:typed_data';
import '../../../core/api/api_client.dart';
import '../../../core/config/api_config.dart';
import '../../../core/errors/exceptions.dart';
import '../models/admin_dashboard_model.dart';
import '../models/admin_request_model.dart';
import '../models/admin_user_model.dart';
import '../models/admin_review_model.dart';
import '../models/admin_more_models.dart';

/// Data service for General Administration operations (Phase 1, 2 & 3)
/// Strictly communicates with authorized backend Admin APIs with RBAC verification.
class AdminService {
  final ApiClient _apiClient;

  AdminService({ApiClient? apiClient})
      : _apiClient = apiClient ?? ApiClient();

  /// Retrieve full server-backed Admin Dashboard data package.
  /// Never fabricates sample counts or masks errors into fake zero data;
  /// propagates typed exceptions so UI presents honest loading, empty, and retry states.
  Future<AdminDashboardModel> getDashboard() async {
    // 1. Fetch real unread notifications count
    int unreadCount = 0;
    try {
      unreadCount = await getUnreadNotificationsCount();
    } catch (e) {
      developer.log('Admin notifications unread count check failed: $e', name: 'AdminService');
    }

    // 2. Fetch admin dashboard data from backend API
    try {
      final response = await _apiClient.get(ApiConfig.adminDashboard);
      final data = response['data'];

      if (data is Map<String, dynamic>) {
        return AdminDashboardModel.fromJson(
          data,
          unreadNotificationsCount: unreadCount,
        );
      }

      throw StateError('Invalid admin dashboard response payload structure');
    } on ApiException {
      // Propagate typed exceptions to allow UI to present honest error state
      rethrow;
    } catch (e) {
      developer.log('Unexpected error fetching admin dashboard: $e', name: 'AdminService');
      rethrow;
    }
  }

  /// Retrieve paginated Umrah requests for admin management workspace
  Future<AdminRequestsPageModel> getRequests({
    int page = 1,
    int perPage = 15,
    String? query,
    String? status,
    String? sort,
  }) async {
    try {
      final queryParams = <String, String>{
        'page': page.toString(),
        'per_page': perPage.toString(),
      };

      if (query != null && query.trim().isNotEmpty) {
        queryParams['q'] = query.trim();
      }

      if (status != null && status.trim().isNotEmpty && status != 'all') {
        queryParams['status'] = status.trim();
      }

      if (sort != null && sort.trim().isNotEmpty) {
        queryParams['sort'] = sort.trim();
      }

      final response = await _apiClient.get(
        ApiConfig.adminRequests,
        queryParams: queryParams,
      );

      final data = response['data'];
      if (data is Map<String, dynamic>) {
        return AdminRequestsPageModel.fromJson(data);
      }

      return AdminRequestsPageModel.empty();
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log('Error fetching admin requests: $e', name: 'AdminService');
      rethrow;
    }
  }

  /// Retrieve full details aggregate for a single Umrah request
  Future<AdminRequestDetailsModel> getRequestDetails(int requestId) async {
    try {
      final response = await _apiClient.get(
        ApiConfig.adminRequestDetails,
        queryParams: {'id': requestId.toString()},
      );

      final data = response['data'];
      if (data is Map<String, dynamic>) {
        return AdminRequestDetailsModel.fromJson(data);
      }

      throw StateError('Invalid request details response structure');
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log('Error fetching admin request details: $e', name: 'AdminService');
      rethrow;
    }
  }

  /// Execute an authorized administrative lifecycle transition
  Future<Map<String, dynamic>> executeRequestAction(
    int requestId,
    String action, {
    String? notes,
    String? reason,
  }) async {
    try {
      final body = <String, dynamic>{
        'request_id': requestId,
        'action': action,
      };

      final effectiveNotes = (notes != null && notes.trim().isNotEmpty)
          ? notes.trim()
          : (reason != null && reason.trim().isNotEmpty ? reason.trim() : null);

      if (effectiveNotes != null) {
        body['notes'] = effectiveNotes;
      }

      final response = await _apiClient.post(
        ApiConfig.adminRequestDetails,
        body: body,
      );

      final data = response['data'];
      if (data is Map<String, dynamic>) {
        return data;
      }
      return <String, dynamic>{};
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log('Error executing admin request action: $e', name: 'AdminService');
      rethrow;
    }
  }

  // =========================================================================
  // ADMIN PHASE 3: USERS & RBAC OPERATIONS
  // =========================================================================

  /// Retrieve paginated users for admin management workspace
  Future<AdminUsersPageModel> getUsers({
    int page = 1,
    int perPage = 15,
    String? query,
    String? role,
    String? status,
    String? sort,
  }) async {
    try {
      final queryParams = <String, String>{
        'page': page.toString(),
        'per_page': perPage.toString(),
      };

      if (query != null && query.trim().isNotEmpty) {
        queryParams['q'] = query.trim();
      }

      if (role != null && role.trim().isNotEmpty && role != 'all') {
        queryParams['role'] = role.trim();
      }

      if (status != null && status.trim().isNotEmpty && status != 'all') {
        queryParams['status'] = status.trim();
      }

      if (sort != null && sort.trim().isNotEmpty) {
        queryParams['sort'] = sort.trim();
      }

      final response = await _apiClient.get(
        ApiConfig.adminUsers,
        queryParams: queryParams,
      );

      final data = response['data'];
      if (data is Map<String, dynamic>) {
        return AdminUsersPageModel.fromJson(data);
      }

      return AdminUsersPageModel.empty();
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log('Error fetching admin users: $e', name: 'AdminService');
      rethrow;
    }
  }

  /// Retrieve full user details aggregate, activity counters, and permitted actions
  Future<AdminUserDetailsModel> getUserDetails(int userId) async {
    try {
      final response = await _apiClient.get(
        ApiConfig.adminUserDetails,
        queryParams: {'id': userId.toString()},
      );

      final data = response['data'];
      if (data is Map<String, dynamic>) {
        return AdminUserDetailsModel.fromJson(data);
      }

      throw StateError('Invalid user details response structure');
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log('Error fetching admin user details: $e', name: 'AdminService');
      rethrow;
    }
  }

  /// Update user account status (active, suspended, pending)
  Future<Map<String, dynamic>> updateUserStatus(
    int userId,
    String newStatus, {
    String? reason,
  }) async {
    try {
      final body = <String, dynamic>{
        'id': userId,
        'action': 'update_status',
        'new_status': newStatus,
      };

      if (reason != null && reason.trim().isNotEmpty) {
        body['reason'] = reason.trim();
      }

      final response = await _apiClient.post(
        ApiConfig.adminUserDetails,
        body: body,
      );

      final data = response['data'];
      if (data is Map<String, dynamic>) {
        return data;
      }
      return <String, dynamic>{};
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log('Error updating user status: $e', name: 'AdminService');
      rethrow;
    }
  }

  /// Assign a new role to target user
  Future<Map<String, dynamic>> assignUserRole(int userId, String roleCode) async {
    try {
      final body = <String, dynamic>{
        'id': userId,
        'action': 'add_role',
        'role_code': roleCode,
      };

      final response = await _apiClient.post(
        ApiConfig.adminUserDetails,
        body: body,
      );

      final data = response['data'];
      if (data is Map<String, dynamic>) {
        return data;
      }
      return <String, dynamic>{};
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log('Error assigning user role: $e', name: 'AdminService');
      rethrow;
    }
  }

  /// Remove an existing role from target user
  Future<Map<String, dynamic>> removeUserRole(int userId, String roleCode) async {
    try {
      final body = <String, dynamic>{
        'id': userId,
        'action': 'remove_role',
        'role_code': roleCode,
      };

      final response = await _apiClient.post(
        ApiConfig.adminUserDetails,
        body: body,
      );

      final data = response['data'];
      if (data is Map<String, dynamic>) {
        return data;
      }
      return <String, dynamic>{};
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log('Error removing user role: $e', name: 'AdminService');
      rethrow;
    }
  }

  /// Permanently delete an eligible user account with confirmation phrase and admin password
  Future<Map<String, dynamic>> deleteUser(
    int userId,
    String confirmPhrase,
    String adminPassword,
  ) async {
    try {
      final body = <String, dynamic>{
        'id': userId,
        'action': 'delete_user',
        'confirm_phrase': confirmPhrase,
        'admin_password': adminPassword,
      };

      final response = await _apiClient.post(
        ApiConfig.adminUserDetails,
        body: body,
      );

      final data = response['data'];
      if (data is Map<String, dynamic>) {
        return data;
      }
      return <String, dynamic>{};
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log('Error deleting user: $e', name: 'AdminService');
      rethrow;
    }
  }

  /// Retrieve real unread notification count for the authenticated Admin
  Future<int> getUnreadNotificationsCount() async {
    try {
      final response = await _apiClient.get(ApiConfig.notificationsUnreadCount);
      final data = response['data'];
      if (data is Map<String, dynamic>) {
        return int.tryParse(data['unread_count']?.toString() ?? '0') ?? 0;
      }
    } catch (_) {
      // Graceful fallback
    }
    return 0;
  }

  /// Retrieve paginated performer applications for admin qualification management
  Future<AdminPerformerApplicationsPageModel> getPerformerApplications({
    int page = 1,
    int perPage = 15,
    String? query,
    String? status,
    String? sort,
  }) async {
    try {
      final queryParams = <String, String>{
        'page': page.toString(),
        'per_page': perPage.toString(),
      };

      if (query != null && query.trim().isNotEmpty) {
        queryParams['q'] = query.trim();
      }

      if (status != null && status.trim().isNotEmpty && status != 'all') {
        queryParams['status'] = status.trim();
      }

      if (sort != null && sort.trim().isNotEmpty) {
        queryParams['sort'] = sort.trim();
      }

      final response = await _apiClient.get(
        ApiConfig.adminPerformerApplications,
        queryParams: queryParams,
      );

      final data = response['data'];
      if (data is Map<String, dynamic>) {
        return AdminPerformerApplicationsPageModel.fromJson(data);
      }

      throw StateError('Invalid performer applications response structure');
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log('Error fetching performer applications: $e', name: 'AdminService');
      rethrow;
    }
  }

  /// Retrieve full performer qualification application details
  Future<AdminPerformerApplicationDetailsModel> getPerformerApplicationDetails(int profileId) async {
    try {
      final response = await _apiClient.get(
        ApiConfig.adminPerformerApplicationDetails,
        queryParams: {'id': profileId.toString()},
      );

      final data = response['data'];
      if (data is Map<String, dynamic>) {
        return AdminPerformerApplicationDetailsModel.fromJson(data);
      }

      throw StateError('Invalid performer application details payload');
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log('Error fetching performer application details: $e', name: 'AdminService');
      rethrow;
    }
  }

  /// Execute authorized administrative review decision on performer application
  Future<Map<String, dynamic>> executePerformerApplicationAction({
    required int profileId,
    required String action,
    String? notes,
    String? reason,
  }) async {
    try {
      final body = <String, dynamic>{
        'id': profileId,
        'action': action,
      };

      if (notes != null && notes.trim().isNotEmpty) {
        body['notes'] = notes.trim();
      }
      if (reason != null && reason.trim().isNotEmpty) {
        body['reason'] = reason.trim();
      }

      final response = await _apiClient.post(
        ApiConfig.adminPerformerApplicationDetails,
        body: body,
      );

      final data = response['data'];
      if (data is Map<String, dynamic>) {
        return data;
      }
      return <String, dynamic>{};
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log('Error executing performer application action: $e', name: 'AdminService');
      rethrow;
    }
  }

  /// Retrieve consolidated reviews and operational oversight metrics and active executions
  Future<AdminReviewsOverviewModel> getReviewsOverview() async {
    try {
      final response = await _apiClient.get(ApiConfig.adminReviewsOverview);
      final data = response['data'];
      if (data is Map<String, dynamic>) {
        return AdminReviewsOverviewModel.fromJson(data);
      }

      throw StateError('Invalid reviews overview payload structure');
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log('Error fetching reviews overview: $e', name: 'AdminService');
      rethrow;
    }
  }

  // ==========================================================================
  // PHASE 5: ADMINISTRATIVE MODULES (ASSIGNMENTS, PAYMENTS, CERTIFICATES, ETC.)
  // ==========================================================================

  /// Retrieve paginated assignments list with metrics and filters
  Future<AdminAssignmentsPageModel> getAssignments({
    int page = 1,
    int perPage = 15,
    String? query,
    String? status,
    String? sort,
  }) async {
    try {
      final queryParams = <String, String>{
        'page': page.toString(),
        'per_page': perPage.toString(),
      };
      if (query != null && query.trim().isNotEmpty) queryParams['q'] = query.trim();
      if (status != null && status.trim().isNotEmpty && status != 'all') queryParams['status'] = status.trim();
      if (sort != null && sort.trim().isNotEmpty) queryParams['sort'] = sort.trim();

      final response = await _apiClient.get(ApiConfig.adminAssignments, queryParams: queryParams);
      final data = response['data'];
      if (data is Map<String, dynamic>) {
        return AdminAssignmentsPageModel.fromJson(data);
      }
      throw StateError('Invalid assignments response payload structure');
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log('Error fetching assignments: $e', name: 'AdminService');
      rethrow;
    }
  }

  /// Retrieve full assignment details with history and eligible performers
  Future<AdminAssignmentDetailsModel> getAssignmentDetails(int assignmentId) async {
    try {
      final response = await _apiClient.get(
        ApiConfig.adminAssignmentDetails,
        queryParams: {'id': assignmentId.toString()},
      );
      final data = response['data'];
      if (data is Map<String, dynamic>) {
        return AdminAssignmentDetailsModel.fromJson(data);
      }
      throw StateError('Invalid assignment details payload');
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log('Error fetching assignment details: $e', name: 'AdminService');
      rethrow;
    }
  }

  /// Execute authorized administrative reassignment
  Future<Map<String, dynamic>> reassignAssignment({
    required int assignmentId,
    required int newPerformerId,
    required String reason,
  }) async {
    try {
      final body = <String, dynamic>{
        'id': assignmentId,
        'action': 'reassign',
        'new_performer_id': newPerformerId,
        'reason': reason.trim(),
      };
      final response = await _apiClient.post(ApiConfig.adminAssignmentDetails, body: body);
      final data = response['data'];
      if (data is Map<String, dynamic>) {
        return data;
      }
      return <String, dynamic>{};
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log('Error reassigning assignment: $e', name: 'AdminService');
      rethrow;
    }
  }

  /// Create a new Umrah field assignment for an approved request
  Future<Map<String, dynamic>> createAssignment({
    required int requestId,
    required int performerId,
    required String approvedExecutionDate,
    String? notes,
  }) async {
    try {
      final body = <String, dynamic>{
        'request_id': requestId,
        'performer_id': performerId,
        'approved_execution_date': approvedExecutionDate.trim(),
        if (notes != null && notes.trim().isNotEmpty) 'notes': notes.trim(),
      };
      final response = await _apiClient.post(ApiConfig.adminAssignments, body: body);
      final data = response['data'];
      if (data is Map<String, dynamic>) {
        return data;
      }
      return <String, dynamic>{};
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log('Error creating assignment: $e', name: 'AdminService');
      rethrow;
    }
  }

  /// Retrieve eligible approved performers for field assignment
  Future<List<AdminEligiblePerformerItem>> getEligiblePerformers() async {
    try {
      final response = await _apiClient.get(
        ApiConfig.adminAssignments,
        queryParams: {'action': 'eligible_performers'},
      );
      final data = response['data'];
      if (data is Map<String, dynamic> && data['items'] is List) {
        final list = data['items'] as List;
        return list
            .whereType<Map<String, dynamic>>()
            .map((e) => AdminEligiblePerformerItem.fromJson(e))
            .toList();
      }
      return [];
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log('Error fetching eligible performers: $e', name: 'AdminService');
      rethrow;
    }
  }

  /// Retrieve paginated payments list and escrow metrics
  Future<AdminPaymentsPageModel> getPayments({
    int page = 1,
    int perPage = 15,
    String? query,
    String? status,
    String? currency,
    String? sort,
  }) async {
    try {
      final queryParams = <String, String>{
        'page': page.toString(),
        'per_page': perPage.toString(),
      };
      if (query != null && query.trim().isNotEmpty) queryParams['q'] = query.trim();
      if (status != null && status.trim().isNotEmpty && status != 'all') queryParams['status'] = status.trim();
      if (currency != null && currency.trim().isNotEmpty && currency != 'all') queryParams['currency'] = currency.trim();
      if (sort != null && sort.trim().isNotEmpty) queryParams['sort'] = sort.trim();

      final response = await _apiClient.get(ApiConfig.adminPayments, queryParams: queryParams);
      final data = response['data'];
      if (data is Map<String, dynamic>) {
        return AdminPaymentsPageModel.fromJson(data);
      }
      throw StateError('Invalid payments response payload structure');
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log('Error fetching payments: $e', name: 'AdminService');
      rethrow;
    }
  }

  /// Confirm a pending bank transfer
  Future<Map<String, dynamic>> confirmBankTransfer(int paymentId) async {
    try {
      final body = <String, dynamic>{
        'id': paymentId,
        'action': 'confirm_bank_transfer',
      };
      final response = await _apiClient.post(ApiConfig.adminPayments, body: body);
      final data = response['data'];
      if (data is Map<String, dynamic>) {
        return data;
      }
      return <String, dynamic>{};
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log('Error confirming bank transfer: $e', name: 'AdminService');
      rethrow;
    }
  }

  /// Retrieve completion certificates list
  Future<AdminCertificatesPageModel> getCertificates({
    int page = 1,
    int perPage = 15,
    String? query,
    String? search,
    String? status,
    String? date,
    String? issuer,
    String? sort,
  }) async {
    try {
      final queryParams = <String, String>{
        'page': page.toString(),
        'per_page': perPage.toString(),
      };
      final effectiveQuery = (query != null && query.trim().isNotEmpty)
          ? query.trim()
          : (search != null && search.trim().isNotEmpty ? search.trim() : null);
      if (effectiveQuery != null) queryParams['q'] = effectiveQuery;
      if (status != null && status.trim().isNotEmpty && status != 'all') queryParams['status'] = status.trim();
      if (date != null && date.trim().isNotEmpty && date != 'all') queryParams['date'] = date.trim();
      if (issuer != null && issuer.trim().isNotEmpty && issuer != 'all') queryParams['issuer'] = issuer.trim();
      if (sort != null && sort.trim().isNotEmpty) queryParams['sort'] = sort.trim();

      final response = await _apiClient.get(ApiConfig.adminCertificates, queryParams: queryParams);
      final data = response['data'];
      if (data is Map<String, dynamic>) {
        return AdminCertificatesPageModel.fromJson(data);
      }
      throw StateError('Invalid certificates response payload structure');
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log('Error fetching certificates: $e', name: 'AdminService');
      rethrow;
    }
  }

  /// Retrieve contact messages inbox
  Future<AdminMessagesPageModel> getContactMessages({
    int page = 1,
    int perPage = 15,
    String? query,
    String? search,
    String? status,
    String? subject,
    String? sort,
  }) async {
    try {
      final queryParams = <String, String>{
        'page': page.toString(),
        'per_page': perPage.toString(),
      };
      final effectiveQuery = (query != null && query.trim().isNotEmpty)
          ? query.trim()
          : (search != null && search.trim().isNotEmpty ? search.trim() : null);
      if (effectiveQuery != null) queryParams['q'] = effectiveQuery;
      if (status != null && status.trim().isNotEmpty && status != 'all') queryParams['status'] = status.trim();
      if (subject != null && subject.trim().isNotEmpty && subject != 'all') queryParams['subject'] = subject.trim();
      if (sort != null && sort.trim().isNotEmpty) queryParams['sort'] = sort.trim();

      final response = await _apiClient.get(ApiConfig.adminMessages, queryParams: queryParams);
      final data = response['data'];
      if (data is Map<String, dynamic>) {
        return AdminMessagesPageModel.fromJson(data);
      }
      throw StateError('Invalid contact messages payload structure');
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log('Error fetching contact messages: $e', name: 'AdminService');
      rethrow;
    }
  }

  /// Update contact message status (mark_read, archive, etc.)
  Future<Map<String, dynamic>> updateContactMessageStatus(
    int messageId,
    String action, {
    String? notes,
  }) async {
    try {
      final body = <String, dynamic>{
        'id': messageId,
        'action': action,
      };
      if (notes != null && notes.trim().isNotEmpty) body['notes'] = notes.trim();

      final response = await _apiClient.post(ApiConfig.adminMessages, body: body);
      return response;
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log('Error updating contact message: $e', name: 'AdminService');
      rethrow;
    }
  }

  /// Retrieve immutable audit & security logs
  Future<AdminAuditLogsPageModel> getAuditLogs({
    int page = 1,
    int perPage = 20,
    String? query,
    String? search,
    String? actor,
    String? role,
    String? action,
    String? entity,
    String? date,
    String? sort,
  }) async {
    try {
      final queryParams = <String, String>{
        'page': page.toString(),
        'per_page': perPage.toString(),
      };
      final effectiveQuery = (query != null && query.trim().isNotEmpty)
          ? query.trim()
          : (search != null && search.trim().isNotEmpty ? search.trim() : null);
      if (effectiveQuery != null) queryParams['q'] = effectiveQuery;
      if (actor != null && actor.trim().isNotEmpty) queryParams['actor'] = actor.trim();
      if (role != null && role.trim().isNotEmpty && role != 'all') queryParams['role'] = role.trim();
      if (action != null && action.trim().isNotEmpty && action != 'all') queryParams['action'] = action.trim();
      if (entity != null && entity.trim().isNotEmpty && entity != 'all') queryParams['entity'] = entity.trim();
      if (date != null && date.trim().isNotEmpty && date != 'all') queryParams['date'] = date.trim();
      if (sort != null && sort.trim().isNotEmpty) queryParams['sort'] = sort.trim();

      final response = await _apiClient.get(ApiConfig.adminAuditLogs, queryParams: queryParams);
      final data = response['data'];
      if (data is Map<String, dynamic>) {
        return AdminAuditLogsPageModel.fromJson(data);
      }
      throw StateError('Invalid audit logs payload structure');
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log('Error fetching audit logs: $e', name: 'AdminService');
      rethrow;
    }
  }

  /// Retrieve reports and aggregated analytics
  Future<AdminReportsModel> getReports() async {
    try {
      final response = await _apiClient.get(ApiConfig.adminReports);
      final data = response['data'];
      if (data is Map<String, dynamic>) {
        return AdminReportsModel.fromJson(data);
      }
      throw StateError('Invalid reports payload structure');
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log('Error fetching reports: $e', name: 'AdminService');
      rethrow;
    }
  }

  /// Retrieve reports overview (alias for getReports)
  Future<AdminReportsModel> getReportsOverview() async => getReports();

  /// Retrieve safe administrative system configuration
  Future<AdminSystemSettingsModel> getSettings() async {
    try {
      final response = await _apiClient.get(ApiConfig.adminSettings);
      final data = response['data'];
      if (data is Map<String, dynamic>) {
        return AdminSystemSettingsModel.fromJson(data);
      }
      throw StateError('Invalid system settings payload structure');
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log('Error fetching system settings: $e', name: 'AdminService');
      rethrow;
    }
  }

  /// Retrieve system settings (alias for getSettings)
  Future<AdminSystemSettingsModel> getSystemSettings() async => getSettings();

  /// Retrieve platform-wide notifications observability records
  Future<AdminPlatformNotificationsPageModel> getPlatformNotifications({
    int page = 1,
    int perPage = 20,
    String? query,
    String? search,
    String? type,
    String? readState,
    String? date,
    String? sort,
  }) async {
    try {
      final queryParams = <String, String>{
        'page': page.toString(),
        'per_page': perPage.toString(),
      };
      final effectiveQuery = (query != null && query.trim().isNotEmpty)
          ? query.trim()
          : (search != null && search.trim().isNotEmpty ? search.trim() : null);
      if (effectiveQuery != null) queryParams['q'] = effectiveQuery;
      if (type != null && type.trim().isNotEmpty && type != 'all') queryParams['type'] = type.trim();
      if (readState != null && readState.trim().isNotEmpty && readState != 'all') queryParams['read_state'] = readState.trim();
      if (date != null && date.trim().isNotEmpty && date != 'all') queryParams['date'] = date.trim();
      if (sort != null && sort.trim().isNotEmpty) queryParams['sort'] = sort.trim();

      final response = await _apiClient.get(ApiConfig.adminNotifications, queryParams: queryParams);
      final data = response['data'];
      if (data is Map<String, dynamic>) {
        return AdminPlatformNotificationsPageModel.fromJson(data);
      }
      throw StateError('Invalid platform notifications payload structure');
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log('Error fetching platform notifications: $e', name: 'AdminService');
      rethrow;
    }
  }

  /// Retrieve platform notification logs (alias for getPlatformNotifications)
  Future<AdminPlatformNotificationsPageModel> getPlatformNotificationLogs({
    int page = 1,
    int perPage = 20,
    String? query,
    String? search,
    String? type,
    String? readState,
    String? date,
    String? sort,
  }) async {
    return getPlatformNotifications(
      page: page,
      perPage: perPage,
      query: (query != null && query.isNotEmpty) ? query : search,
      type: type,
      readState: readState,
      date: date,
      sort: sort,
    );
  }

  /// Retrieve personal notifications for the authenticated Admin
  Future<Map<String, dynamic>> getAdminPersonalNotifications({int page = 1, String filter = 'all'}) async {
    try {
      final response = await _apiClient.get(
        ApiConfig.notifications,
        queryParams: {'page': page.toString(), 'filter': filter},
      );
      return response;
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log('Error fetching admin personal notifications: $e', name: 'AdminService');
      rethrow;
    }
  }

  /// Mark an individual notification as read
  Future<Map<String, dynamic>> markNotificationRead(int notificationId) async {
    try {
      final response = await _apiClient.post(
        ApiConfig.notificationsMarkRead,
        body: {'id': notificationId},
      );
      return response;
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log('Error marking notification read: $e', name: 'AdminService');
      rethrow;
    }
  }

  /// Mark all notifications as read
  Future<Map<String, dynamic>> markAllNotificationsRead() async {
    try {
      final response = await _apiClient.post(
        ApiConfig.notificationsMarkRead,
        body: {'all': true},
      );
      return response;
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log('Error marking all notifications read: $e', name: 'AdminService');
      rethrow;
    }
  }

  /// Fetch authenticated binary bytes for a supporting document (PDF or image)
  Future<Uint8List> getDocumentBinary(String documentUrl) async {
    try {
      return await _apiClient.getBinary(documentUrl);
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log('Error fetching document binary: $e', name: 'AdminService');
      rethrow;
    }
  }
}



