import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../core/auth/auth_state.dart';
import '../../../core/widgets/common_states.dart';
import '../models/requester_dashboard_model.dart';
import '../services/requester_service.dart';
import '../widgets/requester_account_tab.dart';
import '../widgets/requester_app_bar.dart';
import '../widgets/requester_emerald_bottom_nav.dart';
import '../widgets/requester_hero_card.dart';
import '../widgets/requester_home_top_header.dart';
import '../widgets/requester_metrics_grid.dart';
import '../widgets/requester_primary_cta.dart';
import '../widgets/requester_quick_actions.dart';
import '../widgets/requester_recent_requests.dart';
import 'requester_beneficiaries_screen.dart';
import 'requester_notifications_screen.dart';
import 'requester_requests_screen.dart';
import 'requester_request_details_screen.dart';
import 'requester_support_screen.dart';
import '../controllers/requester_notification_controller.dart';

/// Production-grade Requester App Shell & Premium Dashboard (Sections 1-11)
///
/// Approved Navigation Destinations:
/// 1. الرئيسية (Dashboard / Home - Section 1-8)
/// 2. طلباتي (My Requests - M2.3)
/// 3. المستفيدون (Beneficiaries - M2.4)
/// 4. الدعم (Support & Contact)
/// 5. الإعدادات (Account & Settings - M1.3)
///
/// Features:
/// - Preserves live GET /api/v1/requester/dashboard.php integration
/// - Displays real database KPI metrics and recent requests
/// - Pull-to-refresh on dashboard
/// - Approved top header composition with dynamic authenticated user name
/// - Premium Kaaba welcome hero with emerald gradient overlay
/// - Prominent New Umrah Request CTA banner
/// - 4 responsive quick access cards (طلباتي، المستفيدون، الدعم، الإشعارات)
/// - 4 color-differentiated statistics cards (إجمالي، النشطة، المكتملة، تحتاج إجراء)
/// - High-fidelity recent requests list with status badges and detail navigation
/// - Premium emerald bottom navigation with gold active indicators
class RequesterShellScreen extends StatefulWidget {
  const RequesterShellScreen({super.key});

  /// Global reactive tab index notifier for the Requester shell
  static final ValueNotifier<int> activeTabNotifier = ValueNotifier<int>(0);

  /// Navigates to the Settings/Account tab (Index 4), safely popping any pushed
  /// sub-routes (such as Support sub-screens) to reveal the shell.
  static void openSettings(BuildContext context) {
    activeTabNotifier.value = 4;
    Navigator.of(context).popUntil((route) => route.isFirst);
  }

  @override
  State<RequesterShellScreen> createState() => _RequesterShellScreenState();
}

class _RequesterShellScreenState extends State<RequesterShellScreen> {
  int _currentTabIndex = 0;
  final RequesterService _requesterService = RequesterService();

  bool _isLoading = true;
  Object? _fetchError;
  RequesterDashboardModel? _dashboardData;

  @override
  void initState() {
    super.initState();
    _currentTabIndex = RequesterShellScreen.activeTabNotifier.value;
    RequesterShellScreen.activeTabNotifier.addListener(_onActiveTabNotifierChanged);
    AuthState().addListener(_onAuthStateChanged);
    _fetchDashboard();
  }

  @override
  void dispose() {
    RequesterShellScreen.activeTabNotifier.removeListener(_onActiveTabNotifierChanged);
    AuthState().removeListener(_onAuthStateChanged);
    super.dispose();
  }

  void _onActiveTabNotifierChanged() {
    if (mounted && _currentTabIndex != RequesterShellScreen.activeTabNotifier.value) {
      setState(() {
        _currentTabIndex = RequesterShellScreen.activeTabNotifier.value;
      });
    }
  }

  void _setTabIndex(int index) {
    if (_currentTabIndex != index) {
      setState(() => _currentTabIndex = index);
      RequesterShellScreen.activeTabNotifier.value = index;
    }
  }

  void _onAuthStateChanged() {
    if (mounted) {
      setState(() {});
    }
  }

  void _navigateToDetails(int requestId) {
    Navigator.of(context).push(
      MaterialPageRoute(
        builder: (_) => RequesterRequestDetailsScreen(requestId: requestId),
      ),
    );
  }

  Future<void> _fetchDashboard() async {
    if (!mounted) return;
    setState(() {
      _isLoading = true;
      _fetchError = null;
    });

    try {
      RequesterNotificationController().refreshUnreadCount();
      final data = await _requesterService.getDashboard();
      if (!mounted) return;
      setState(() {
        _dashboardData = data;
        _isLoading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _fetchError = e;
        _isLoading = false;
      });
    }
  }

  void _openNotifications() {
    Navigator.of(context).push(
      MaterialPageRoute(
        builder: (_) => const RequesterNotificationsScreen(),
      ),
    );
  }

  PreferredSizeWidget? _buildAppBar(AppLocalizations loc) {
    // Tab 0 (Home Dashboard) and Tab 1 (My Requests) use custom integrated Top Headers
    // Tab 2 (Beneficiaries), Tab 3 (Support), and Tab 4 (Settings) supply their own Scaffold / Hero Headers
    if (_currentTabIndex == 0 || _currentTabIndex == 1 || _currentTabIndex == 2 || _currentTabIndex == 3 || _currentTabIndex == 4) {
      return null;
    }

    String title;
    switch (_currentTabIndex) {
      case 1:
        title = loc.get('req_tab_requests');
        break;
      case 4:
        title = loc.get('req_tab_settings');
        break;
      default:
        title = loc.get('req_tab_home');
    }

    return RequesterAppBar(
      title: title,
      onAccountTap: () => setState(() => _currentTabIndex = 4),
    );
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;
    final user = AuthState().currentUser;

    return Scaffold(
      appBar: _buildAppBar(loc),
      body: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 640),
          child: IndexedStack(
            index: _currentTabIndex,
            children: [
              // =======================================================
              // TAB 0: HOME / DASHBOARD (APPROVED PREMIUM DESIGN)
              // =======================================================
              SafeArea(
                bottom: false,
                child: RefreshIndicator(
                  onRefresh: _fetchDashboard,
                  color: colorScheme.primary,
                  child: SingleChildScrollView(
                    physics: const AlwaysScrollableScrollPhysics(),
                    padding: const EdgeInsets.symmetric(horizontal: 16.0, vertical: 10.0),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        // 1. Top Header: User Greeting & Actions (Section 3)
                        ListenableBuilder(
                          listenable: RequesterNotificationController(),
                          builder: (context, _) {
                            final notifCtrl = RequesterNotificationController();
                            return RequesterHomeTopHeader(
                              user: user,
                              onProfileTap: null,
                              onNotificationsTap: _openNotifications,
                              hasUnreadNotifications: notifCtrl.hasUnread,
                              unreadCount: notifCtrl.unreadCount,
                            );
                          },
                        ),
                        const SizedBox(height: 12),

                        // 2. Premium Welcome Hero Card (Section 4)
                        RequesterHeroCard(user: user),
                        const SizedBox(height: 14),

                        // 3. New Umrah Request Banner CTA (Section 5)
                        RequesterPrimaryCta(
                          onCreated: _fetchDashboard,
                        ),
                        const SizedBox(height: 16),

                        // 4. Quick Access Cards (Section 6)
                        RequesterQuickActions(
                          onSelectTab: (idx) => setState(() => _currentTabIndex = idx),
                          onOpenNotifications: _openNotifications,
                        ),
                        const SizedBox(height: 18),

                        // 5. Statistics Overview & Recent Requests (Sections 7 & 8)
                        if (_isLoading && _dashboardData == null)
                          Padding(
                            padding: const EdgeInsets.symmetric(vertical: 48.0),
                            child: Center(
                              child: CircularProgressIndicator(
                                color: colorScheme.primary,
                              ),
                            ),
                          )
                        else if (_fetchError != null && _dashboardData == null)
                          InabaErrorWidget.fromError(
                            error: _fetchError,
                            onRetry: _fetchDashboard,
                          )
                        else ...[
                          // Section 7: 4 Statistics Cards
                          RequesterMetricsGrid(
                            counts: _dashboardData?.counts ?? const RequesterCounts.empty(),
                            onViewAll: () => setState(() => _currentTabIndex = 1),
                          ),
                          const SizedBox(height: 18),

                          // Section 8: Recent Requests List
                          RequesterRecentRequests(
                            requests: _dashboardData?.recentRequests ?? [],
                            onSeeAll: () => setState(() => _currentTabIndex = 1),
                            onTapRequest: _navigateToDetails,
                          ),
                        ],
                        const SizedBox(height: 24),
                      ],
                    ),
                  ),
                ),
              ),

              // =======================================================
              // TAB 1: MY REQUESTS (LIVE DATA - M2.3)
              // =======================================================
              RequesterRequestsScreen(
                onNavigateToDetails: _navigateToDetails,
                isEmbeddedInShell: true,
                onSelectTab: _setTabIndex,
                counts: _dashboardData?.counts,
              ),

              // =======================================================
              // TAB 2: BENEFICIARIES (LIVE DIRECTORY - M2.4 & APPROVED DESIGN)
              // =======================================================
              RequesterBeneficiariesScreen(
                onSelectTab: _setTabIndex,
              ),

              // =======================================================
              // TAB 3: SUPPORT (HELP CENTER & FAQS - APPROVED DESIGN)
              // =======================================================
              RequesterSupportScreen(
                onSelectTab: _setTabIndex,
              ),

              // =======================================================
              // TAB 4: SETTINGS / ACCOUNT (APPROVED DESIGN)
              // =======================================================
              RequesterAccountTab(
                onSelectTab: _setTabIndex,
              ),
            ],
          ),
        ),
      ),
      bottomNavigationBar: RequesterEmeraldBottomNav(
        currentIndex: _currentTabIndex,
        onSelectTab: _setTabIndex,
      ),
    );
  }
}
