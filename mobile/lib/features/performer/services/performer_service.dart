import 'dart:developer' as developer;
import '../../../core/api/api_client.dart';
import '../../../core/config/api_config.dart';
import '../../../core/errors/exceptions.dart';
import '../models/performer_achievements_model.dart';
import '../models/performer_assignment_model.dart';
import '../models/performer_dashboard_model.dart';
import '../models/performer_evidence_model.dart';
import '../models/performer_execution_model.dart';

/// Data service for Performer workspace operations (Phase 2)
/// Strictly communicates with authorized backend Performer APIs.
class PerformerService {
  final ApiClient _apiClient;

  PerformerService({ApiClient? apiClient})
      : _apiClient = apiClient ?? ApiClient();

  /// Retrieve Performer Dashboard data.
  /// Never masks API failure into fake zero statistics; propagates typed exceptions
  /// so UI can distinguish loading, genuinely empty, and error/unavailable states.
  Future<PerformerDashboardModel> getDashboard() async {
    // 1. Fetch real unread notifications count
    int unreadCount = 0;
    try {
      unreadCount = await getUnreadNotificationsCount();
    } catch (e) {
      developer.log('Notifications unread count check failed: $e', name: 'PerformerService');
    }

    // 2. Fetch performer dashboard data from backend API
    try {
      final response = await _apiClient.get(ApiConfig.performerDashboard);
      final data = response['data'];

      if (data is Map<String, dynamic>) {
        return PerformerDashboardModel.fromJson(
          data,
          unreadNotificationsCount: unreadCount,
        );
      }

      throw StateError('Invalid performer dashboard response payload');
    } on ApiException {
      // Propagate typed exceptions to allow UI to present honest error state
      rethrow;
    } catch (e) {
      developer.log('Unexpected error fetching performer dashboard: $e', name: 'PerformerService');
      rethrow;
    }
  }

  /// Retrieve paginated assignments list with status filtering, search, and sorting
  Future<PerformerAssignmentsPageModel> getAssignments({
    String? status,
    String? query,
    int page = 1,
    int perPage = 15,
    String sort = 'newest',
  }) async {
    final params = <String, String>{
      'page': page.toString(),
      'per_page': perPage.toString(),
      'sort': sort,
    };

    if (status != null && status.isNotEmpty && status != 'all') {
      params['status'] = status;
    }

    if (query != null && query.trim().isNotEmpty) {
      params['q'] = query.trim();
    }

    final uri = Uri(
      path: ApiConfig.performerAssignments,
      queryParameters: params,
    );

    final response = await _apiClient.get(uri.toString());
    final data = response['data'];

    if (data is Map<String, dynamic>) {
      return PerformerAssignmentsPageModel.fromJson(data);
    }

    return const PerformerAssignmentsPageModel.empty();
  }

  /// Retrieve authorized details for a single assignment by assignment ID or request ID
  Future<PerformerAssignmentDetailsModel> getAssignmentDetails(
    int? assignmentId, {
    int? requestId,
  }) async {
    final String query;
    if (assignmentId != null && assignmentId > 0) {
      query = 'id=$assignmentId';
    } else if (requestId != null && requestId > 0) {
      query = 'request_id=$requestId';
    } else {
      throw ArgumentError('Either assignmentId or requestId must be provided.');
    }
    final endpoint = '${ApiConfig.performerAssignmentDetails}?$query';
    final response = await _apiClient.get(endpoint);
    final data = response['data'];

    if (data is Map<String, dynamic>) {
      return PerformerAssignmentDetailsModel.fromJson(data);
    }

    throw StateError('Invalid assignment details response payload');
  }

  /// Accept an assigned task on the server with row locking and audit logging
  Future<Map<String, dynamic>> acceptAssignment(int assignmentId) async {
    return await _apiClient.post(
      ApiConfig.performerAcceptAssignment,
      body: {'assignment_id': assignmentId},
    );
  }

  /// Decline an assigned task on the server with reason and request status rollback
  Future<Map<String, dynamic>> declineAssignment(int assignmentId, {String? reason}) async {
    final payload = <String, dynamic>{
      'assignment_id': assignmentId,
    };
    if (reason != null && reason.trim().isNotEmpty) {
      payload['reason'] = reason.trim();
    }

    return await _apiClient.post(
      ApiConfig.performerDeclineAssignment,
      body: payload,
    );
  }

  /// Retrieve real unread notification count from live backend
  Future<int> getUnreadNotificationsCount() async {
    try {
      final response = await _apiClient.get(ApiConfig.notificationsUnreadCount);
      final data = response['data'];
      if (data is Map<String, dynamic>) {
        return int.tryParse(data['unread_count']?.toString() ?? '0') ?? 0;
      }
    } catch (_) {
      // Fallback
    }
    return 0;
  }

  /// Retrieve Ritual Execution Workspace data for performer
  Future<PerformerExecutionWorkspaceModel> getExecutionWorkspace({int? assignmentId}) async {
    final endpoint = assignmentId != null && assignmentId > 0
        ? '${ApiConfig.performerExecution}?assignment_id=$assignmentId'
        : ApiConfig.performerExecution;
    final response = await _apiClient.get(endpoint);
    final data = response['data'];
    if (data is Map<String, dynamic>) {
      return PerformerExecutionWorkspaceModel.fromJson(data);
    }
    return const PerformerExecutionWorkspaceModel.empty();
  }

  /// Start execution of an accepted Umrah assignment
  Future<Map<String, dynamic>> startExecution(int assignmentId) async {
    return await _apiClient.post(
      ApiConfig.performerStartExecution,
      body: {'assignment_id': assignmentId},
    );
  }

  /// Start an eligible ritual step
  Future<Map<String, dynamic>> startStep(int assignmentId, int stepId) async {
    return await _apiClient.post(
      ApiConfig.performerStepAction,
      body: {
        'assignment_id': assignmentId,
        'step_id': stepId,
        'action': 'start_step',
      },
    );
  }

  /// Complete an active ritual step with notes and auto-advance
  Future<Map<String, dynamic>> completeStep(int assignmentId, int stepId, {String? notes}) async {
    final body = <String, dynamic>{
      'assignment_id': assignmentId,
      'step_id': stepId,
      'action': 'complete_step',
    };
    if (notes != null && notes.trim().isNotEmpty) {
      body['notes'] = notes.trim();
    }
    return await _apiClient.post(
      ApiConfig.performerStepAction,
      body: body,
    );
  }

  /// Submit completed ritual execution for supervisor documentation review
  Future<Map<String, dynamic>> submitExecutionForReview(int assignmentId) async {
    return await _apiClient.post(
      ApiConfig.performerStepAction,
      body: {
        'assignment_id': assignmentId,
        'action': 'submit_for_review',
      },
    );
  }

  /// Retrieve Performer Evidence Center data bundle (stats, assignments, filtered items)
  Future<PerformerEvidenceBundleModel> getEvidenceCenterData({
    int? assignmentId,
    int? stepOrder,
    String? status,
    String? query,
    int page = 1,
    int perPage = 15,
  }) async {
    final params = <String, String>{
      'page': page.toString(),
      'per_page': perPage.toString(),
    };

    if (assignmentId != null && assignmentId > 0) {
      params['assignment_id'] = assignmentId.toString();
    }
    if (stepOrder != null && stepOrder >= 1 && stepOrder <= 4) {
      params['step_order'] = stepOrder.toString();
    }
    if (status != null && status.isNotEmpty && status != 'all') {
      params['status'] = status;
    }
    if (query != null && query.trim().isNotEmpty) {
      params['q'] = query.trim();
    }

    final uri = Uri(
      path: ApiConfig.performerEvidence,
      queryParameters: params,
    );

    final response = await _apiClient.get(uri.toString());
    final data = response['data'];
    if (data is Map<String, dynamic>) {
      return PerformerEvidenceBundleModel.fromJson(data);
    }

    return const PerformerEvidenceBundleModel.empty();
  }

  /// Securely upload new ritual step evidence proof
  Future<Map<String, dynamic>> uploadEvidence({
    required int assignmentId,
    int? stepId,
    int? stepOrder,
    required List<int> fileBytes,
    required String fileName,
    required String mimeType,
    String? caption,
    String? capturedAt,
  }) async {
    final fields = <String, String>{
      'assignment_id': assignmentId.toString(),
      'action': 'upload',
    };

    if (stepId != null && stepId > 0) {
      fields['step_id'] = stepId.toString();
    }
    if (stepOrder != null && stepOrder >= 1 && stepOrder <= 4) {
      fields['step_order'] = stepOrder.toString();
    }
    if (caption != null && caption.trim().isNotEmpty) {
      fields['caption'] = caption.trim();
    }
    if (capturedAt != null && capturedAt.trim().isNotEmpty) {
      fields['captured_at'] = capturedAt.trim();
    }

    final fileEntry = MultipartFileEntry(
      fieldName: 'evidence_file',
      fileName: fileName,
      mimeType: mimeType,
      bytes: fileBytes,
    );

    return await _apiClient.uploadMultipart(
      ApiConfig.performerUploadEvidence,
      fields: fields,
      files: [fileEntry],
    );
  }

  /// Securely replace an eligible rejected evidence proof
  Future<Map<String, dynamic>> replaceRejectedEvidence({
    required int assignmentId,
    required int evidenceId,
    required List<int> fileBytes,
    required String fileName,
    required String mimeType,
    String? caption,
    String? capturedAt,
  }) async {
    final fields = <String, String>{
      'assignment_id': assignmentId.toString(),
      'evidence_id': evidenceId.toString(),
      'action': 'replace_rejected',
    };

    if (caption != null && caption.trim().isNotEmpty) {
      fields['caption'] = caption.trim();
    }
    if (capturedAt != null && capturedAt.trim().isNotEmpty) {
      fields['captured_at'] = capturedAt.trim();
    }

    final fileEntry = MultipartFileEntry(
      fieldName: 'evidence_file',
      fileName: fileName,
      mimeType: mimeType,
      bytes: fileBytes,
    );

    return await _apiClient.uploadMultipart(
      ApiConfig.performerReplaceEvidence,
      fields: fields,
      files: [fileEntry],
    );
  }

  /// Fetch authenticated binary data for protected evidence preview
  Future<List<int>> getEvidenceMediaBinary(int evidenceId) async {
    final endpoint = '${ApiConfig.performerEvidence}?action=stream&id=$evidenceId';
    return await _apiClient.getBinary(endpoint);
  }

  /// Retrieve Performer Achievements and completed Umrah history
  Future<PerformerAchievementsPageModel> getAchievements({
    int page = 1,
    int perPage = 10,
  }) async {
    final queryParams = {
      'page': page.toString(),
      'per_page': perPage.toString(),
    };

    final uri = Uri(
      path: ApiConfig.performerAchievements,
      queryParameters: queryParams,
    );

    try {
      final response = await _apiClient.get(uri.toString());
      final data = response['data'];

      if (data is Map<String, dynamic>) {
        return PerformerAchievementsPageModel.fromJson(data);
      }

      return PerformerAchievementsPageModel.empty();
    } on ApiException {
      rethrow;
    } catch (e) {
      developer.log('Unexpected error fetching performer achievements: $e', name: 'PerformerService');
      rethrow;
    }
  }
}
