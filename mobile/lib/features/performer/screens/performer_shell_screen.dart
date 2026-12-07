import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../services/performer_service.dart';
import '../widgets/performer_account_tab.dart';
import '../widgets/performer_app_bar.dart';
import '../widgets/performer_assignments_tab.dart';
import '../widgets/performer_evidence_tab.dart';
import '../widgets/performer_execution_tab.dart';
import '../widgets/performer_home_tab.dart';

/// Production-grade Performer App Shell (Phase 2 & Phase 4)
///
/// Approved Navigation Destinations:
/// 1. الرئيسية (Home)
/// 2. التكليفات (Assignments)
/// 3. التنفيذ (Execution)
/// 4. الأدلة (Evidence)
/// 5. حسابي (Account)
class PerformerShellScreen extends StatefulWidget {
  const PerformerShellScreen({super.key});

  @override
  State<PerformerShellScreen> createState() => _PerformerShellScreenState();
}

class _PerformerShellScreenState extends State<PerformerShellScreen> {
  final PerformerService _performerService = PerformerService();
  int _currentTabIndex = 0;
  int _unreadNotificationsCount = 0;
  int? _evidenceTargetAssignmentId;
  int? _evidenceTargetStepOrder;

  @override
  void initState() {
    super.initState();
    _refreshNotificationCount();
  }

  void _navigateToTab(int tabIndex, {int? assignmentId, int? stepOrder}) {
    if (mounted) {
      setState(() {
        _currentTabIndex = tabIndex;
        if (assignmentId != null && assignmentId > 0) {
          _evidenceTargetAssignmentId = assignmentId;
        }
        if (stepOrder != null && stepOrder > 0) {
          _evidenceTargetStepOrder = stepOrder;
        }
      });
    }
  }

  Future<void> _refreshNotificationCount() async {
    try {
      final count = await _performerService.getUnreadNotificationsCount();
      if (mounted && _unreadNotificationsCount != count) {
        setState(() => _unreadNotificationsCount = count);
      }
    } catch (_) {}
  }

  String _getTabTitle(AppLocalizations loc) {
    switch (_currentTabIndex) {
      case 1:
        return loc.get('perf_tab_assignments');
      case 2:
        return loc.get('perf_tab_execution');
      case 3:
        return loc.get('perf_tab_evidence');
      case 4:
        return loc.get('perf_tab_account');
      case 0:
      default:
        return loc.get('perf_tab_home');
    }
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;

    return PopScope(
      canPop: _currentTabIndex == 0,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop && mounted) {
          setState(() => _currentTabIndex = 0);
        }
      },
      child: Scaffold(
        appBar: PerformerAppBar(
          title: _getTabTitle(loc),
          onAccountTap: () => setState(() => _currentTabIndex = 4),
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
              PerformerHomeTab(
                onNavigateToTab: (idx) => _navigateToTab(idx),
                onUnreadCountChanged: (count) {
                  if (mounted && _unreadNotificationsCount != count) {
                    setState(() => _unreadNotificationsCount = count);
                  }
                },
              ),

              // ==========================================
              // TAB 1: ASSIGNMENTS (PHASE 2 - REAL INTEGRATION)
              // ==========================================
              PerformerAssignmentsTab(
                onNavigateToTab: (idx) => _navigateToTab(idx),
              ),

              // ==========================================
              // TAB 2: EXECUTION (PHASE 3 - REAL RITUAL WORKSPACE)
              // ==========================================
              PerformerExecutionTab(
                onNavigateToTab: (idx) => _navigateToTab(idx),
                onNavigateToTabWithContext: _navigateToTab,
              ),

              // ==========================================
              // TAB 3: EVIDENCE (PHASE 4 - REAL MANAGEMENT WORKSPACE)
              // ==========================================
              PerformerEvidenceTab(
                onNavigateToTab: (idx) => _navigateToTab(idx),
                initialAssignmentId: _evidenceTargetAssignmentId,
                initialStepOrder: _evidenceTargetStepOrder,
              ),

              // ==========================================
              // TAB 4: ACCOUNT (FULL PROFILE & PREFERENCES)
              // ==========================================
              PerformerAccountTab(
                onNavigateToTab: (idx) => _navigateToTab(idx),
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
            icon: Icon(Icons.home_outlined, color: colorScheme.onSurfaceVariant),
            selectedIcon: Icon(Icons.home, color: colorScheme.primary),
            label: loc.get('perf_tab_home'),
          ),
          NavigationDestination(
            icon: Icon(Icons.assignment_outlined, color: colorScheme.onSurfaceVariant),
            selectedIcon: Icon(Icons.assignment, color: colorScheme.primary),
            label: loc.get('perf_tab_assignments'),
          ),
          NavigationDestination(
            icon: Icon(Icons.route_outlined, color: colorScheme.onSurfaceVariant),
            selectedIcon: Icon(Icons.route, color: colorScheme.primary),
            label: loc.get('perf_tab_execution'),
          ),
          NavigationDestination(
            icon: Icon(Icons.photo_library_outlined, color: colorScheme.onSurfaceVariant),
            selectedIcon: Icon(Icons.photo_library, color: colorScheme.primary),
            label: loc.get('perf_tab_evidence'),
          ),
          NavigationDestination(
            icon: Icon(Icons.person_outline, color: colorScheme.onSurfaceVariant),
            selectedIcon: Icon(Icons.person, color: colorScheme.primary),
            label: loc.get('perf_tab_account'),
          ),
        ],
      ),
    ),
  );
  }
}
