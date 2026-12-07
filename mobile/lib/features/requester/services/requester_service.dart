import 'dart:typed_data';
import '../../../core/api/api_client.dart';
import '../../../core/config/api_config.dart';
import '../models/requester_beneficiary_model.dart';
import '../models/requester_dashboard_model.dart';
import '../models/requester_notification_model.dart';
import '../models/requester_request_details_model.dart';
import '../models/requester_request_item_model.dart';

/// Data service for Requester workspace operations (Phase M2.4)
class RequesterService {
  final ApiClient _apiClient;

  RequesterService({ApiClient? apiClient})
      : _apiClient = apiClient ?? ApiClient();

  /// Retrieve data-minimized dashboard counts and recent requests
  Future<RequesterDashboardModel> getDashboard() async {
    final response = await _apiClient.get(ApiConfig.requesterDashboard);
    final data = response['data'];

    if (data is Map<String, dynamic>) {
      return RequesterDashboardModel.fromJson(data);
    }

    return RequesterDashboardModel.empty();
  }

  /// Retrieve paginated requests with filters, search, and sorting
  Future<RequesterRequestsPageModel> getRequests({
    int page = 1,
    int perPage = 15,
    String? status,
    String? query,
    String? q,
    String sort = 'newest',
  }) async {
    final queryParams = <String, String>{
      'page': page.toString(),
      'per_page': perPage.toString(),
      'sort': sort,
    };

    if (status != null && status.isNotEmpty && status != 'all') {
      queryParams['status'] = status;
    }

    final searchTerm = (query ?? q)?.trim();
    if (searchTerm != null && searchTerm.isNotEmpty) {
      queryParams['q'] = searchTerm;
    }

    final uri = Uri(
      path: ApiConfig.requesterRequests,
      queryParameters: queryParams,
    );

    final response = await _apiClient.get(uri.toString());
    final data = response['data'];

    if (data is Map<String, dynamic>) {
      return RequesterRequestsPageModel.fromJson(data);
    }

    return const RequesterRequestsPageModel.empty();
  }

  /// Retrieve complete details for a single requester-owned request
  Future<RequesterRequestDetailsModel> getRequestDetails(int requestId) async {
    final endpoint = '${ApiConfig.requesterRequestDetails}?id=$requestId';
    final response = await _apiClient.get(endpoint);
    final data = response['data'];

    if (data is Map<String, dynamic>) {
      return RequesterRequestDetailsModel.fromJson(data);
    }

    throw StateError('Invalid request details response structure');
  }

  /// Retrieve all beneficiaries for the authenticated requester
  Future<List<RequesterBeneficiaryModel>> getBeneficiaries() async {
    final response = await _apiClient.get(ApiConfig.requesterBeneficiaries);
    final data = response['data'];

    if (data is Map<String, dynamic> && data['items'] is List) {
      final list = data['items'] as List;
      return list
          .whereType<Map<String, dynamic>>()
          .map((item) => RequesterBeneficiaryModel.fromJson(item))
          .toList();
    }

    return [];
  }

  /// Retrieve single beneficiary details with lock status for editing
  Future<RequesterBeneficiaryModel> getBeneficiaryForEdit(int id) async {
    final response = await _apiClient.get('${ApiConfig.requesterBeneficiaries}?id=$id');
    final data = response['data'];

    if (data is Map<String, dynamic>) {
      final bData = data['beneficiary'];
      if (bData is Map<String, dynamic>) {
        final merged = Map<String, dynamic>.from(bData);
        merged['request_count'] = data['request_count'];
        merged['is_locked'] = data['is_locked'];
        return RequesterBeneficiaryModel.fromJson(merged);
      }
    }

    throw StateError('Invalid beneficiary response structure');
  }

  /// Create a new beneficiary (standalone directory workflow via POST /requester/beneficiaries.php)
  Future<int> createBeneficiary({
    required String fullName,
    required String conditionType,
    required String country,
    String? city,
  }) async {
    final payload = <String, dynamic>{
      'full_name': fullName.trim(),
      'condition_type': conditionType.trim(),
      'country': country.trim(),
      if (city != null && city.trim().isNotEmpty) 'city': city.trim(),
    };

    final response = await _apiClient.post(
      ApiConfig.requesterBeneficiaries,
      body: payload,
    );

    final data = response['data'];
    if (data is Map<String, dynamic> && data['id'] != null) {
      return (data['id'] as num).toInt();
    }

    return 0;
  }

  /// Update an existing beneficiary (enforcing backend historical lock rules via PUT /requester/beneficiaries.php)
  Future<bool> updateBeneficiary({
    required int id,
    String? fullName,
    String? conditionType,
    required String country,
    String? city,
  }) async {
    final payload = <String, dynamic>{
      'id': id,
      'country': country.trim(),
      if (city != null && city.trim().isNotEmpty) 'city': city.trim(),
    };

    if (fullName != null && fullName.trim().isNotEmpty) {
      payload['full_name'] = fullName.trim();
    }
    if (conditionType != null && conditionType.trim().isNotEmpty) {
      payload['condition_type'] = conditionType.trim();
    }

    final response = await _apiClient.put(
      '${ApiConfig.requesterBeneficiaries}?id=$id',
      body: payload,
    );

    return response['success'] == true;
  }

  /// Create a new Umrah request with atomic beneficiary linking and supporting document uploads
  /// (POST /requester/new-request.php via Multipart/form-data)
  Future<Map<String, dynamic>> createUmrahRequest({
    required Map<String, String> fields,
    required List<MultipartFileEntry> files,
  }) async {
    final response = await _apiClient.uploadMultipart(
      ApiConfig.requesterNewRequest,
      fields: fields,
      files: files,
    );

    final data = response['data'];
    if (data is Map<String, dynamic>) {
      return data;
    }

    return response;
  }

  /// Construct absolute stream URL for ritual evidence
  String getEvidenceMediaUrl(int evidenceId) {
    return '${ApiConfig.baseUrl}${ApiConfig.requesterEvidence}?id=$evidenceId';
  }

  /// Download ritual evidence binary media bytes directly via authenticated client
  Future<Uint8List> getEvidenceMediaBytes(int evidenceId) async {
    return _apiClient.getBinary(
      ApiConfig.requesterEvidence,
      queryParams: {
        'id': evidenceId.toString(),
      },
    );
  }

  /// Headers required to stream authenticated media assets (Image.network, etc.)
  Map<String, String> getAuthenticatedMediaHeaders() {
    final token = _apiClient.currentToken;
    return {
      if (token != null && token.isNotEmpty) 'Authorization': 'Bearer $token',
    };
  }

  /// Download official completion certificate binary PDF bytes
  Future<Uint8List> downloadCertificatePdfBytes(int requestId) async {
    return _apiClient.getBinary(
      ApiConfig.requesterCertificate,
      queryParams: {
        'request_id': requestId.toString(),
        'download': '1',
      },
    );
  }

  /// Retrieve completion certificate metadata for a request
  Future<Map<String, dynamic>> getCertificateMetadata(int requestId) async {
    final response = await _apiClient.get(
      ApiConfig.requesterCertificate,
      queryParams: {
        'request_id': requestId.toString(),
      },
    );
    final data = response['data'];
    if (data is Map<String, dynamic>) {
      return data;
    }
    return {};
  }

  /// Retrieve paginated notifications strictly scoped to the authenticated user
  /// (GET /api/v1/notifications/index.php)
  Future<RequesterNotificationsPageModel> getNotifications({
    int page = 1,
    int perPage = 15,
    String filter = 'all',
  }) async {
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
  }

  /// Retrieve real-time unread notification count
  /// (GET /api/v1/notifications/unread-count.php)
  Future<int> getNotificationsUnreadCount() async {
    final response = await _apiClient.get(ApiConfig.notificationsUnreadCount);
    final data = response['data'];
    if (data is Map<String, dynamic>) {
      final unread = data['unread_count'];
      if (unread is num) return unread.toInt();
      return int.tryParse(unread?.toString() ?? '') ?? 0;
    }
    return 0;
  }

  /// Mark an individual notification as read
  /// (POST /api/v1/notifications/mark-read.php with {'id': notificationId})
  Future<bool> markNotificationRead(int notificationId) async {
    final response = await _apiClient.post(
      ApiConfig.notificationsMarkRead,
      body: {'id': notificationId},
    );
    return response['success'] == true;
  }

  /// Mark all unread notifications as read
  /// (POST /api/v1/notifications/mark-read.php with {'all': true})
  Future<bool> markAllNotificationsRead() async {
    final response = await _apiClient.post(
      ApiConfig.notificationsMarkRead,
      body: {'all': true},
    );
    return response['success'] == true;
  }

  /// Initiate payment simulation or bank transfer for an eligible requester request
  /// (POST /api/v1/requester/payment.php)
  Future<Map<String, dynamic>> initiatePayment({
    required int requestId,
    required String paymentMethod,
  }) async {
    final response = await _apiClient.post(
      ApiConfig.requesterPayment,
      body: {
        'request_id': requestId,
        'payment_method': paymentMethod,
      },
    );

    return response;
  }

  /// Retrieve payment eligibility for a request
  /// (GET /api/v1/requester/payment.php?request_id=...)
  Future<Map<String, dynamic>> getPaymentEligibility(int requestId) async {
    final response = await _apiClient.get(
      '${ApiConfig.requesterPayment}?request_id=$requestId',
    );
    final data = response['data'];
    if (data is Map<String, dynamic>) {
      return data;
    }
    return {};
  }
}

