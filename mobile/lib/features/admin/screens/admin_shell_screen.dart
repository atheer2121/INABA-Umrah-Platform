import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../services/admin_service.dart';
import '../widgets/admin_home_tab.dart';
import '../widgets/admin_more_tab.dart';
import '../widgets/admin_requests_tab.dart';
import '../widgets/admin_reviews_tab.dart';
import '../widgets/admin_top_header.dart';
import '../widgets/admin_users_tab.dart';

/// Production-grade Admin App Shell (Phase 1)
///
/// Five Approved Primary Navigation Destinations:
/// 1. الرئيسية — Home (Operational KPI Dashboard & Real Analytics)
/// 2. الطلبات — Requests (Umrah Requests Overview)
/// 3. المستخدمون — Users (RBAC & User Directory Overview)
/// 4. المراجعات — Reviews (Field Ritual Reviews Overview)
/// 5. المزيد — More (11 Authorized Administrative Modules Directory)
class AdminShellScreen extends StatefulWidget {
  const AdminShellScreen({super.key});

  @override
  State<AdminShellScreen> createState() => _AdminShellScreenState();
}

class _AdminShellScreenState extends State<AdminShellScreen> {
  final AdminService _adminService = AdminService();
  int _currentTabIndex = 0;
  int _unreadNotificationsCount = 0;

  @override
  void initState() {
    super.initState();
    _refreshNotificationCount();
  }

  void _navigateToTab(int tabIndex) {
    if (mounted) {
      setState(() {
        _currentTabIndex = tabIndex;
      });
    }
  }

  Future<void> _refreshNotificationCount() async {
    try {
      final count = await _adminService.getUnreadNotificationsCount();
      if (mounted && _unreadNotificationsCount != count) {
        setState(() => _unreadNotificationsCount = count);
      }
    } catch (_) {}
  }

  String _getTabTitle(AppLocalizations loc) {
    switch (_currentTabIndex) {
      case 1:
        return loc.get('admin_tab_requests');
      case 2:
        return loc.get('admin_tab_users');
      case 3:
        return loc.get('admin_tab_reviews');
      case 4:
        return loc.get('admin_tab_more');
      case 0:
      default:
        return loc.get('admin_dashboard_title');
    }
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;

    return Scaffold(
      appBar: AdminTopHeader(
        title: _getTabTitle(loc),
        unreadNotificationsCount: _unreadNotificationsCount,
        onRefreshNotifications: _refreshNotificationCount,
      ),
      body: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 640),
          child: IndexedStack(
            index: _currentTabIndex,
            children: [
              // ==========================================
              // TAB 0: HOME / OPERATIONAL DASHBOARD (PHASE 1)
              // ==========================================
              AdminHomeTab(
                onNavigateToTab: _navigateToTab,
                onUnreadCountChanged: (count) {
                  if (mounted && _unreadNotificationsCount != count) {
                    setState(() => _unreadNotificationsCount = count);
                  }
                },
              ),

              // ==========================================
              // TAB 1: REQUESTS OVERVIEW
              // ==========================================
              AdminRequestsTab(
                onBackToHome: () => _navigateToTab(0),
              ),

              // ==========================================
              // TAB 2: USERS & RBAC OVERVIEW
              // ==========================================
              AdminUsersTab(
                onBackToHome: () => _navigateToTab(0),
              ),

              // ==========================================
              // TAB 3: REVIEWS & AUDITS OVERVIEW
              // ==========================================
              AdminReviewsTab(
                onBackToHome: () => _navigateToTab(0),
              ),

              // ==========================================
              // TAB 4: MORE / ADMINISTRATIVE MODULE DIRECTORY
              // ==========================================
              AdminMoreTab(
                onNavigateToTab: _navigateToTab,
              ),
            ],
          ),
        ),
      ),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _currentTabIndex,
        onDestinationSelected: (index) => setState(() => _currentTabIndex = index),
        indicatorColor: colorScheme.primary.withValues(alpha: 0.15),
        surfaceTintColor: colorScheme.surface,
        backgroundColor: colorScheme.surface,
        destinations: [
          NavigationDestination(
            icon: Icon(Icons.dashboard_outlined, color: colorScheme.onSurfaceVariant),
            selectedIcon: Icon(Icons.dashboard_rounded, color: colorScheme.primary),
            label: loc.get('admin_tab_home'),
          ),
          NavigationDestination(
            icon: Icon(Icons.assignment_outlined, color: colorScheme.onSurfaceVariant),
            selectedIcon: Icon(Icons.assignment_rounded, color: colorScheme.primary),
            label: loc.get('admin_tab_requests'),
          ),
          NavigationDestination(
            icon: Icon(Icons.people_outline_rounded, color: colorScheme.onSurfaceVariant),
            selectedIcon: Icon(Icons.people_alt_rounded, color: colorScheme.primary),
            label: loc.get('admin_tab_users'),
          ),
          NavigationDestination(
            icon: Icon(Icons.rate_review_outlined, color: colorScheme.onSurfaceVariant),
            selectedIcon: Icon(Icons.rate_review_rounded, color: colorScheme.primary),
            label: loc.get('admin_tab_reviews'),
          ),
          NavigationDestination(
            icon: Icon(Icons.grid_view_outlined, color: colorScheme.onSurfaceVariant),
            selectedIcon: Icon(Icons.grid_view_rounded, color: colorScheme.primary),
            label: loc.get('admin_tab_more'),
          ),
        ],
      ),
    );
  }
}
