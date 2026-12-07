import 'dart:math' as math;
import 'package:flutter/foundation.dart';
import '../../../core/auth/auth_state.dart';
import '../models/requester_notification_model.dart';
import '../services/requester_service.dart';

/// Centralized, reactive Notification Controller for the Requester application
/// Synchronizes live unread count with backend API, handles read/unread mutations,
/// and isolates notification data strictly to the authenticated account.
class RequesterNotificationController extends ChangeNotifier {
  static final RequesterNotificationController _instance =
      RequesterNotificationController._internal();
  factory RequesterNotificationController() => _instance;

  final RequesterService _requesterService = RequesterService();

  int _unreadCount = 0;
  bool _isLoadingCount = false;
  bool _isLoadingList = false;
  bool _isLoadingMore = false;
  List<RequesterNotificationModel> _items = [];
  int _currentPage = 1;
  int _totalPages = 1;
  int _totalItems = 0;
  String _currentFilter = 'all';
  Object? _error;
  String? _lastAuthenticatedUserId;

  RequesterNotificationController._internal() {
    AuthState().addListener(_handleAuthStateChange);
    // Initialize if session is already active
    if (AuthState().isAuthenticated) {
      _lastAuthenticatedUserId = AuthState().currentUser?.id.toString();
      refreshUnreadCount();
    }
  }

  // Getters
  int get unreadCount => _unreadCount;
  bool get hasUnread => _unreadCount > 0;
  bool get isLoadingList => _isLoadingList;
  bool get isLoadingMore => _isLoadingMore;
  List<RequesterNotificationModel> get items => List.unmodifiable(_items);
  int get currentPage => _currentPage;
  int get totalPages => _totalPages;
  int get totalItems => _totalItems;
  String get currentFilter => _currentFilter;
  Object? get error => _error;
  bool get hasMorePages => _currentPage < _totalPages;

  /// Monitor authentication state changes to ensure strict account isolation
  void _handleAuthStateChange() {
    final auth = AuthState();
    if (!auth.isAuthenticated) {
      // Clear data immediately on logout
      _resetData();
      _lastAuthenticatedUserId = null;
      notifyListeners();
      return;
    }

    final currentUserId = auth.currentUser?.id.toString();
    if (currentUserId != _lastAuthenticatedUserId) {
      // Account switched or newly authenticated
      _resetData();
      _lastAuthenticatedUserId = currentUserId;
      notifyListeners();
      refreshUnreadCount();
    }
  }

  void _resetData() {
    _unreadCount = 0;
    _items = [];
    _currentPage = 1;
    _totalPages = 1;
    _totalItems = 0;
    _currentFilter = 'all';
    _error = null;
    _isLoadingList = false;
    _isLoadingMore = false;
  }

  /// Synchronize live unread count from GET /api/v1/notifications/unread-count.php
  Future<void> refreshUnreadCount() async {
    if (!AuthState().isAuthenticated || _isLoadingCount) return;
    _isLoadingCount = true;

    try {
      final count = await _requesterService.getNotificationsUnreadCount();
      _unreadCount = math.max(0, count);
      notifyListeners();
    } catch (_) {
      // Best-effort background sync
    } finally {
      _isLoadingCount = false;
    }
  }

  /// Retrieve paginated notifications with tab filter ('all', 'unread', 'read')
  Future<void> fetchNotifications({
    int page = 1,
    String? filter,
    bool isRefresh = false,
  }) async {
    if (!AuthState().isAuthenticated) return;

    final targetFilter = filter ?? _currentFilter;
    if (isRefresh || page == 1) {
      _isLoadingList = true;
      _error = null;
      if (isRefresh) {
        // Keep existing items while refreshing to avoid flickering
      } else {
        _items = [];
      }
      notifyListeners();
    } else {
      if (_isLoadingMore || !hasMorePages) return;
      _isLoadingMore = true;
      notifyListeners();
    }

    try {
      final result = await _requesterService.getNotifications(
        page: page,
        perPage: 15,
        filter: targetFilter,
      );

      _unreadCount = math.max(0, result.unreadCount);
      _currentPage = result.currentPage;
      _totalPages = result.totalPages;
      _totalItems = result.totalItems;
      _currentFilter = targetFilter;
      _error = null;

      if (page == 1) {
        _items = result.items;
      } else {
        // Deduplicate items on pagination
        final existingIds = _items.map((e) => e.id).toSet();
        for (final item in result.items) {
          if (!existingIds.contains(item.id)) {
            _items.add(item);
          }
        }
      }
    } catch (e) {
      _error = e;
    } finally {
      _isLoadingList = false;
      _isLoadingMore = false;
      notifyListeners();
    }
  }

  /// Load next page if available
  Future<void> loadNextPage() async {
    if (hasMorePages && !_isLoadingMore && !_isLoadingList) {
      await fetchNotifications(page: _currentPage + 1, filter: _currentFilter);
    }
  }

  /// Mark an individual notification as read via POST /api/v1/notifications/mark-read.php
  /// Immediately updates local read state and decrements unread count
  Future<bool> markAsRead(int notificationId) async {
    final idx = _items.indexWhere((n) => n.id == notificationId);
    final wasUnread = idx >= 0 && _items[idx].isUnread;

    // Optimistically update if already in list
    if (idx >= 0 && wasUnread) {
      _items[idx] = _items[idx].copyWith(isRead: true);
      _unreadCount = math.max(0, _unreadCount - 1);
      notifyListeners();
    }

    try {
      final success = await _requesterService.markNotificationRead(notificationId);
      if (success) {
        // Backend confirmed
        return true;
      } else {
        // Revert if API rejected
        if (idx >= 0 && wasUnread) {
          _items[idx] = _items[idx].copyWith(isRead: false);
          _unreadCount += 1;
          notifyListeners();
        }
        return false;
      }
    } catch (e) {
      // Revert on error
      if (idx >= 0 && wasUnread) {
        _items[idx] = _items[idx].copyWith(isRead: false);
        _unreadCount += 1;
        notifyListeners();
      }
      return false;
    }
  }

  /// Mark all unread notifications as read via POST /api/v1/notifications/mark-read.php
  Future<bool> markAllAsRead() async {
    final previousUnread = _unreadCount;
    final previousItems = List<RequesterNotificationModel>.from(_items);

    // Optimistically mark all current items as read
    _unreadCount = 0;
    _items = _items.map((n) => n.copyWith(isRead: true)).toList();
    notifyListeners();

    try {
      final success = await _requesterService.markAllNotificationsRead();
      if (success) {
        if (_currentFilter == 'unread') {
          // If viewing unread tab, items are now empty
          _items = [];
          _totalItems = 0;
          notifyListeners();
        }
        return true;
      } else {
        // Revert on failure
        _unreadCount = previousUnread;
        _items = previousItems;
        notifyListeners();
        return false;
      }
    } catch (e) {
      // Revert on error
      _unreadCount = previousUnread;
      _items = previousItems;
      notifyListeners();
      return false;
    }
  }
}
