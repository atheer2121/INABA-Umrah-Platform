import 'dart:developer' as developer;
import 'dart:typed_data';
import '../../../core/api/api_client.dart';
import '../../../core/config/api_config.dart';
import '../../../core/errors/exceptions.dart';
import '../../requester/models/requester_notification_model.dart';
import '../models/supervisor_assignment_models.dart';
import '../models/supervisor_dashboard_model.dart';
import '../models/supervisor_review_models.dart';

/// Central API Service for Supervisor Operations
class SupervisorService {
  final ApiClient _apiClient;

  SupervisorService({ApiClient? apiClient}) : _apiClient = apiClient ?? ApiClient();

  /// Retrieve full Supervisor Dashboard data
  Future<SupervisorDashboardData> getDashboardData() async {
    try {
      final response = await _apiClient.get(ApiConfig.supervisorDashboard);

      if (response['success'] == true && response['data'] != null) {
        final dataMap = response['data'] as Map<String, dynamic>;
        return SupervisorDashboardData.fromJson(dataMap);
      }

      throw Exception(response['message'] ?? 'Failed to retrieve supervisor dashboard data');
    } catch (e, stack) {
      developer.log(
        'SupervisorService.getDashboardData error: $e',
        name: 'SupervisorService',
        stackTrace: stack,
      );
      rethrow;
    }
  }

  /// Retrieve paginated Supervisor Field Assignments
  Future<SupervisorAssignmentsResponse> getAssignments({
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
        ApiConfig.supervisorAssignments,
        queryParams: queryParams,
      );

      final data = response['data'];
      if (data is Map<String, dynamic>) {
        return SupervisorAssignmentsResponse.fromJson(data);
      }

      throw StateError('Invalid supervisor assignments response payload structure');
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log(
        'Unexpected error fetching supervisor assignments: $e',
        name: 'SupervisorService',
      );
      rethrow;
    }
  }

  /// Retrieve full details of an assignment for ritual progress inspection
  Future<SupervisorAssignmentDetails> getAssignmentDetails(int assignmentId) async {
    try {
      final response = await _apiClient.get(
        ApiConfig.supervisorAssignmentDetails,
        queryParams: {'id': assignmentId.toString()},
      );

      final data = response['data'];
      if (data is Map<String, dynamic>) {
        return SupervisorAssignmentDetails.fromJson(data);
      }

      throw StateError('Invalid supervisor assignment details payload structure');
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log(
        'Unexpected error fetching supervisor assignment details: $e',
        name: 'SupervisorService',
      );
      rethrow;
    }
  }

  // =========================================================================
  // PHASE 3: EVIDENCE REVIEWS, VERIFICATION & FINAL COMPLETION
  // =========================================================================

  /// Retrieve paginated evidence review queue
  Future<SupervisorReviewsResponse> getReviews({
    int page = 1,
    int perPage = 15,
    String? query,
    String? status,
    int? stage,
    String? sort = 'newest',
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
      if (stage != null && stage >= 1 && stage <= 4) {
        queryParams['stage'] = stage.toString();
      }
      if (sort != null && sort.isNotEmpty) {
        queryParams['sort'] = sort;
      }

      final response = await _apiClient.get(
        ApiConfig.supervisorReviews,
        queryParams: queryParams,
      );

      final data = response['data'];
      if (data is Map<String, dynamic>) {
        return SupervisorReviewsResponse.fromJson(data);
      }

      throw StateError('Invalid supervisor reviews response payload structure');
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log(
        'Unexpected error fetching supervisor reviews: $e',
        name: 'SupervisorService',
      );
      rethrow;
    }
  }

  /// Retrieve detailed information for a single evidence item
  Future<SupervisorReviewDetails> getReviewDetails(int evidenceId) async {
    try {
      final response = await _apiClient.get(
        ApiConfig.supervisorReviewDetails,
        queryParams: {'id': evidenceId.toString()},
      );

      final data = response['data'];
      if (data is Map<String, dynamic>) {
        return SupervisorReviewDetails.fromJson(data);
      }

      throw StateError('Invalid supervisor review details payload structure');
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log(
        'Unexpected error fetching review details: $e',
        name: 'SupervisorService',
      );
      rethrow;
    }
  }

  /// Submit verification decision (verify/approve or reject) for an evidence item
  Future<Map<String, dynamic>> submitEvidenceDecision({
    required int evidenceId,
    required String action, // 'verify' or 'reject'
    String? notes,
  }) async {
    try {
      final response = await _apiClient.post(
        ApiConfig.supervisorReviewDetails,
        body: {
          'evidence_id': evidenceId,
          'action': action,
          if (notes != null && notes.trim().isNotEmpty) 'notes': notes.trim(),
        },
      );

      return (response['data'] as Map<String, dynamic>?) ?? {};
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log(
        'Unexpected error submitting evidence decision: $e',
        name: 'SupervisorService',
      );
      rethrow;
    }
  }

  /// Official supervisory sign-off on a ritual step
  Future<Map<String, dynamic>> verifyRitualStep({
    required int stepProgressId,
    int? requestId,
    int? stepId,
  }) async {
    try {
      final body = <String, dynamic>{
        'step_progress_id': stepProgressId,
      };
      if (requestId != null && requestId > 0) body['request_id'] = requestId;
      if (stepId != null && stepId > 0) body['step_id'] = stepId;

      final response = await _apiClient.post(
        ApiConfig.supervisorVerifyStep,
        body: body,
      );

      return (response['data'] as Map<String, dynamic>?) ?? {};
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log(
        'Unexpected error verifying ritual step: $e',
        name: 'SupervisorService',
      );
      rethrow;
    }
  }

  /// Retrieve Final Review readiness, checklists, blockers, and requests under review
  Future<SupervisorFinalReviewResponse> getFinalReviewData({
    int page = 1,
    int perPage = 10,
    String? query,
    int? requestId,
  }) async {
    try {
      final queryParams = <String, String>{
        'page': page.toString(),
        'per_page': perPage.toString(),
      };

      if (query != null && query.trim().isNotEmpty) {
        queryParams['q'] = query.trim();
      }
      if (requestId != null && requestId > 0) {
        queryParams['request_id'] = requestId.toString();
      }

      final response = await _apiClient.get(
        ApiConfig.supervisorReviewFinal,
        queryParams: queryParams,
      );

      final data = response['data'];
      if (data is Map<String, dynamic>) {
        return SupervisorFinalReviewResponse.fromJson(data);
      }

      throw StateError('Invalid final review response payload structure');
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log(
        'Unexpected error fetching final review data: $e',
        name: 'SupervisorService',
      );
      rethrow;
    }
  }

  /// Submit final completion approval and trigger certificate issuance
  Future<Map<String, dynamic>> submitFinalCompletion({
    required int requestId,
    String? notes,
  }) async {
    try {
      final response = await _apiClient.post(
        ApiConfig.supervisorReviewFinal,
        body: {
          'request_id': requestId,
          if (notes != null && notes.trim().isNotEmpty) 'notes': notes.trim(),
        },
      );

      return (response['data'] as Map<String, dynamic>?) ?? {};
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log(
        'Unexpected error submitting final completion: $e',
        name: 'SupervisorService',
      );
      rethrow;
    }
  }

  /// Retrieve paginated supervisory decision history and audit trail
  Future<SupervisorReviewHistoryResponse> getReviewHistory({
    int page = 1,
    int perPage = 15,
    String? query,
    String? actionType,
  }) async {
    try {
      final queryParams = <String, String>{
        'page': page.toString(),
        'per_page': perPage.toString(),
      };

      if (query != null && query.trim().isNotEmpty) {
        queryParams['q'] = query.trim();
      }
      if (actionType != null && actionType.trim().isNotEmpty && actionType != 'all') {
        queryParams['action_type'] = actionType.trim();
      }

      final response = await _apiClient.get(
        ApiConfig.supervisorReviewHistory,
        queryParams: queryParams,
      );

      final data = response['data'];
      if (data is Map<String, dynamic>) {
        return SupervisorReviewHistoryResponse.fromJson(data);
      }

      throw StateError('Invalid review history response payload structure');
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log(
        'Unexpected error fetching review history: $e',
        name: 'SupervisorService',
      );
      rethrow;
    }
  }

  /// Authenticated media stream fetcher for evidence proof
  Future<Uint8List> fetchEvidenceMediaBytes(int evidenceId) async {
    try {
      return await _apiClient.getBinary(
        ApiConfig.supervisorEvidenceStream,
        queryParams: {'id': evidenceId.toString()},
      );
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log(
        'Unexpected error fetching evidence media bytes: $e',
        name: 'SupervisorService',
      );
      rethrow;
    }
  }

  /// Retrieve paginated notifications strictly scoped to authenticated user
  Future<RequesterNotificationsPageModel> getNotifications({
    int page = 1,
    int perPage = 15,
    String filter = 'all',
  }) async {
    try {
      final response = await _apiClient.get(
        ApiConfig.notifications,
        queryParams: {
          'page': page.toString(),
          'per_page': perPage.toString(),
          'filter': filter,
        },
      );

      final data = response['data'];
      if (data is Map<String, dynamic>) {
        return RequesterNotificationsPageModel.fromJson(data);
      }
      return RequesterNotificationsPageModel.empty();
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log(
        'Unexpected error fetching notifications: $e',
        name: 'SupervisorService',
      );
      rethrow;
    }
  }

  /// Retrieve real-time unread notification count
  Future<int> getNotificationsUnreadCount() async {
    try {
      final response = await _apiClient.get(ApiConfig.notificationsUnreadCount);
      final data = response['data'];
      if (data is Map<String, dynamic>) {
        final unread = data['unread_count'];
        if (unread is num) return unread.toInt();
        return int.tryParse(unread?.toString() ?? '') ?? 0;
      }
      return 0;
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log(
        'Unexpected error fetching unread count: $e',
        name: 'SupervisorService',
      );
      return 0;
    }
  }

  /// Mark an individual notification as read
  Future<bool> markNotificationRead(int notificationId) async {
    try {
      final response = await _apiClient.post(
        ApiConfig.notificationsMarkRead,
        body: {'id': notificationId},
      );
      return response['success'] == true;
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log(
        'Unexpected error marking notification read: $e',
        name: 'SupervisorService',
      );
      return false;
    }
  }

  /// Mark all unread notifications as read
  Future<bool> markAllNotificationsRead() async {
    try {
      final response = await _apiClient.post(
        ApiConfig.notificationsMarkRead,
        body: {'all': true},
      );
      return response['success'] == true;
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log(
        'Unexpected error marking all notifications read: $e',
        name: 'SupervisorService',
      );
      return false;
    }
  }
}

