import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../services/supervisor_service.dart';
import '../widgets/supervisor_account_tab.dart';
import '../widgets/supervisor_assignments_tab.dart';
import '../widgets/supervisor_dashboard_tab.dart';
import '../widgets/supervisor_header.dart';
import '../widgets/supervisor_notifications_tab.dart';
import '../widgets/supervisor_reviews_tab.dart';

/// Central 5-Tab Navigation Shell for Field Supervisor (المشرف المراجع)
///
/// Order (Arabic RTL):
/// [الرئيسية (0)] - [التكليفات (1)] - [المراجعات (2)] - [الإشعارات (3)] - [حسابي (4)]
class SupervisorShellScreen extends StatefulWidget {
  final int initialTabIndex;

  const SupervisorShellScreen({super.key, this.initialTabIndex = 0});

  @override
  State<SupervisorShellScreen> createState() => _SupervisorShellScreenState();
}

class _SupervisorShellScreenState extends State<SupervisorShellScreen> {
  late int _currentIndex;
  final SupervisorService _supervisorService = SupervisorService();
  final GlobalKey<SupervisorDashboardTabState> _dashboardKey = GlobalKey<SupervisorDashboardTabState>();
  final GlobalKey<SupervisorAssignmentsTabState> _assignmentsKey = GlobalKey<SupervisorAssignmentsTabState>();
  final GlobalKey<SupervisorReviewsTabState> _reviewsKey = GlobalKey<SupervisorReviewsTabState>();
  final GlobalKey<SupervisorNotificationsTabState> _notificationsKey = GlobalKey<SupervisorNotificationsTabState>();
  final GlobalKey<SupervisorAccountTabState> _accountKey = GlobalKey<SupervisorAccountTabState>();
  int _unreadNotificationsCount = 0;

  @override
  void initState() {
    super.initState();
    _currentIndex = widget.initialTabIndex.clamp(0, 4);
    _fetchUnreadCount();
  }

  Future<void> _fetchUnreadCount() async {
    try {
      final count = await _supervisorService.getNotificationsUnreadCount();
      if (mounted) {
        setState(() {
          _unreadNotificationsCount = count;
        });
      }
    } catch (_) {
      // Ignore count fetch errors in background
    }
  }

  void _onTabSelected(int index) {
    if (index == _currentIndex) {
      if (index == 0) {
        _dashboardKey.currentState?.loadDashboard();
      } else if (index == 1) {
        _assignmentsKey.currentState?.refresh();
      } else if (index == 2) {
        _reviewsKey.currentState?.refresh();
      } else if (index == 3) {
        _notificationsKey.currentState?.refresh();
      } else if (index == 4) {
        _accountKey.currentState?.refresh();
      }
      return;
    }
    setState(() => _currentIndex = index);
  }

  String _getTabTitle(AppLocalizations loc, int index) {
    switch (index) {
      case 0:
        return loc.get('supervisor_tab_home');
      case 1:
        return loc.get('supervisor_tab_assignments');
      case 2:
        return loc.get('supervisor_tab_reviews');
      case 3:
        return loc.get('supervisor_tab_notifications');
      case 4:
      default:
        return loc.get('supervisor_tab_account');
    }
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final colorScheme = theme.colorScheme;

    return Scaffold(
      appBar: SupervisorHeader(
        title: _getTabTitle(loc, _currentIndex),
        unreadNotificationsCount: _unreadNotificationsCount,
        onNotificationTap: () => _onTabSelected(3), // Jump to notifications tab
        onRefresh: _fetchUnreadCount,
      ),
      body: IndexedStack(
        index: _currentIndex,
        children: [
          // Tab 0: Home Dashboard
          SupervisorDashboardTab(
            key: _dashboardKey,
            service: _supervisorService,
            onNavigateTab: _onTabSelected,
          ),

          // Tab 1: Field Assignments (Phase 2 Operational Workspace)
          SupervisorAssignmentsTab(
            key: _assignmentsKey,
            service: _supervisorService,
            onNavigateToReviews: () => _onTabSelected(2),
          ),

          // Tab 2: Ritual Reviews (Phase 3 Production Workspace)
          SupervisorReviewsTab(
            key: _reviewsKey,
            service: _supervisorService,
          ),

          // Tab 3: Supervisor Notifications Center (Phase 5 Premium Workspace)
          SupervisorNotificationsTab(
            key: _notificationsKey,
            service: _supervisorService,
            onNavigateToTab: _onTabSelected,
            onUnreadCountChanged: (count) {
              if (mounted) {
                setState(() => _unreadNotificationsCount = count);
              }
            },
          ),

          // Tab 4: Supervisor Account (Phase 4 Premium Workspace)
          SupervisorAccountTab(
            key: _accountKey,
            service: _supervisorService,
          ),
        ],
      ),
      bottomNavigationBar: _buildBottomNav(context, loc, isDark, colorScheme),
    );
  }

  Widget _buildBottomNav(
    BuildContext context,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    final items = [
      BottomNavigationBarItem(
        icon: const Icon(Icons.dashboard_outlined),
        activeIcon: const Icon(Icons.dashboard_rounded),
        label: loc.get('supervisor_tab_home'),
      ),
      BottomNavigationBarItem(
        icon: const Icon(Icons.alt_route_outlined),
        activeIcon: const Icon(Icons.alt_route_rounded),
        label: loc.get('supervisor_tab_assignments'),
      ),
      BottomNavigationBarItem(
        icon: const Icon(Icons.fact_check_outlined),
        activeIcon: const Icon(Icons.fact_check_rounded),
        label: loc.get('supervisor_tab_reviews'),
      ),
      BottomNavigationBarItem(
        icon: Badge(
          isLabelVisible: _unreadNotificationsCount > 0,
          label: Text('$_unreadNotificationsCount', style: const TextStyle(fontSize: 9)),
          backgroundColor: AppTheme.accentGold,
          textColor: AppTheme.primaryDark,
          child: const Icon(Icons.notifications_outlined),
        ),
        activeIcon: Badge(
          isLabelVisible: _unreadNotificationsCount > 0,
          label: Text('$_unreadNotificationsCount', style: const TextStyle(fontSize: 9)),
          backgroundColor: AppTheme.accentGold,
          textColor: AppTheme.primaryDark,
          child: const Icon(Icons.notifications_rounded),
        ),
        label: loc.get('supervisor_tab_notifications'),
      ),
      BottomNavigationBarItem(
        icon: const Icon(Icons.person_outline_rounded),
        activeIcon: const Icon(Icons.person_rounded),
        label: loc.get('supervisor_tab_account'),
      ),
    ];

    return Container(
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF07291B) : Colors.white,
        border: Border(
          top: BorderSide(color: colorScheme.outlineVariant.withAlpha(50)),
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withAlpha(isDark ? 40 : 15),
            blurRadius: 10,
            offset: const Offset(0, -3),
          ),
        ],
      ),
      child: SafeArea(
        top: false,
        child: BottomNavigationBar(
          currentIndex: _currentIndex,
          onTap: _onTabSelected,
          type: BottomNavigationBarType.fixed,
          backgroundColor: Colors.transparent,
          elevation: 0,
          selectedItemColor: AppTheme.accentGold,
          unselectedItemColor: isDark ? Colors.white60 : Colors.black45,
          selectedLabelStyle: const TextStyle(fontSize: 11, fontWeight: FontWeight.bold),
          unselectedLabelStyle: const TextStyle(fontSize: 10.5),
          items: items,
        ),
      ),
    );
  }
}
