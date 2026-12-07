import 'package:flutter/material.dart';

/// Presentation-ready model for an individual authenticated notification
class RequesterNotificationModel {
  final int id;
  final String title;
  final String message;
  final String notificationType;
  final bool isRead;
  final int? relatedRequestId;
  final int? relatedAssignmentId;
  final String createdAt;

  const RequesterNotificationModel({
    required this.id,
    required this.title,
    required this.message,
    required this.notificationType,
    required this.isRead,
    this.relatedRequestId,
    this.relatedAssignmentId,
    required this.createdAt,
  });

  bool get isUnread => !isRead;

  DateTime? get parsedCreatedAt {
    if (createdAt.isEmpty) return null;
    final normalized = createdAt.contains('T') ? createdAt : createdAt.replaceFirst(' ', 'T');
    return DateTime.tryParse(normalized);
  }

  /// Returns whether this notification has a valid deep-link reference to a request
  bool get hasValidRequestReference => relatedRequestId != null && relatedRequestId! > 0;

  /// Returns whether this notification has a direct reference to an assignment
  bool get hasValidAssignmentReference => relatedAssignmentId != null && relatedAssignmentId! > 0;

  /// Whether this notification pertains to an Umrah assignment
  bool get isAssignmentNotification => notificationType == 'assignment' || hasValidAssignmentReference;

  RequesterNotificationModel copyWith({
    int? id,
    String? title,
    String? message,
    String? notificationType,
    bool? isRead,
    int? relatedRequestId,
    int? relatedAssignmentId,
    String? createdAt,
  }) {
    return RequesterNotificationModel(
      id: id ?? this.id,
      title: title ?? this.title,
      message: message ?? this.message,
      notificationType: notificationType ?? this.notificationType,
      isRead: isRead ?? this.isRead,
      relatedRequestId: relatedRequestId ?? this.relatedRequestId,
      relatedAssignmentId: relatedAssignmentId ?? this.relatedAssignmentId,
      createdAt: createdAt ?? this.createdAt,
    );
  }

  factory RequesterNotificationModel.fromJson(Map<String, dynamic> json) {
    return RequesterNotificationModel(
      id: (json['id'] is num) ? (json['id'] as num).toInt() : int.tryParse(json['id']?.toString() ?? '') ?? 0,
      title: json['title']?.toString() ?? '',
      message: json['message']?.toString() ?? '',
      notificationType: json['notification_type']?.toString().toLowerCase().trim() ?? 'system',
      isRead: json['is_read'] == true || json['is_read'] == 1 || json['is_read'] == '1',
      relatedRequestId: (json['related_request_id'] is num)
          ? (json['related_request_id'] as num).toInt()
          : int.tryParse(json['related_request_id']?.toString() ?? ''),
      relatedAssignmentId: (json['related_assignment_id'] is num)
          ? (json['related_assignment_id'] as num).toInt()
          : int.tryParse(json['related_assignment_id']?.toString() ?? ''),
      createdAt: json['created_at']?.toString() ?? '',
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'title': title,
      'message': message,
      'notification_type': notificationType,
      'is_read': isRead,
      'related_request_id': relatedRequestId,
      'related_assignment_id': relatedAssignmentId,
      'created_at': createdAt,
    };
  }

  /// Visual presentation icon based on backend notification type
  IconData get iconData {
    switch (notificationType) {
      case 'status_update':
        return Icons.published_with_changes_rounded;
      case 'assignment':
        return Icons.handshake_outlined;
      case 'document_review':
        return Icons.fact_check_outlined;
      case 'certificate':
        return Icons.workspace_premium_outlined;
      case 'reminder':
        return Icons.alarm_outlined;
      case 'system':
      default:
        return Icons.notifications_active_outlined;
    }
  }

  /// Accent color for the notification icon badge
  Color get accentColor {
    switch (notificationType) {
      case 'status_update':
        return const Color(0xFF0E4D34); // INABA Deep Emerald
      case 'assignment':
        return const Color(0xFFC5A059); // Radiant Gold
      case 'document_review':
        return const Color(0xFF1B6B4A); // Medium Emerald
      case 'certificate':
        return const Color(0xFFB8860B); // Dark Gold
      case 'reminder':
        return const Color(0xFFD97706); // Amber
      case 'system':
      default:
        return const Color(0xFF2E7D32); // Forest Green
    }
  }

  /// Background tint for the notification icon badge
  Color get iconBackgroundColor {
    switch (notificationType) {
      case 'status_update':
        return const Color(0xFFE8F5E9);
      case 'assignment':
        return const Color(0xFFFFF8E7);
      case 'document_review':
        return const Color(0xFFE0F2F1);
      case 'certificate':
        return const Color(0xFFFEF3C7);
      case 'reminder':
        return const Color(0xFFFFFBEB);
      case 'system':
      default:
        return const Color(0xFFF1F8E9);
    }
  }
}

/// Paginated notifications container model
class RequesterNotificationsPageModel {
  final List<RequesterNotificationModel> items;
  final int unreadCount;
  final int currentPage;
  final int perPage;
  final int totalItems;
  final int totalPages;

  const RequesterNotificationsPageModel({
    required this.items,
    required this.unreadCount,
    required this.currentPage,
    required this.perPage,
    required this.totalItems,
    required this.totalPages,
  });

  factory RequesterNotificationsPageModel.empty() {
    return const RequesterNotificationsPageModel(
      items: [],
      unreadCount: 0,
      currentPage: 1,
      perPage: 15,
      totalItems: 0,
      totalPages: 1,
    );
  }

  factory RequesterNotificationsPageModel.fromJson(Map<String, dynamic> json) {
    final rawItems = json['items'];
    final items = <RequesterNotificationModel>[];
    if (rawItems is List) {
      for (final raw in rawItems) {
        if (raw is Map<String, dynamic>) {
          items.add(RequesterNotificationModel.fromJson(raw));
        }
      }
    }

    final pagination = json['pagination'] is Map<String, dynamic>
        ? json['pagination'] as Map<String, dynamic>
        : <String, dynamic>{};

    return RequesterNotificationsPageModel(
      items: items,
      unreadCount: (json['unread_count'] is num)
          ? (json['unread_count'] as num).toInt()
          : int.tryParse(json['unread_count']?.toString() ?? '') ?? 0,
      currentPage: (pagination['current_page'] is num)
          ? (pagination['current_page'] as num).toInt()
          : int.tryParse(pagination['current_page']?.toString() ?? '') ?? 1,
      perPage: (pagination['per_page'] is num)
          ? (pagination['per_page'] as num).toInt()
          : int.tryParse(pagination['per_page']?.toString() ?? '') ?? 15,
      totalItems: (pagination['total_items'] is num)
          ? (pagination['total_items'] as num).toInt()
          : int.tryParse(pagination['total_items']?.toString() ?? '') ?? items.length,
      totalPages: (pagination['total_pages'] is num)
          ? (pagination['total_pages'] as num).toInt()
          : int.tryParse(pagination['total_pages']?.toString() ?? '') ?? 1,
    );
  }
}
