import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/router/app_router.dart';
import '../../../app/theme/app_theme.dart';
import '../../../app/theme/theme_controller.dart';
import '../../../core/auth/auth_state.dart';
import '../../../core/models/user_model.dart';
import '../../../core/utils/avatar_picker_helper.dart';
import '../../../core/widgets/role_selector_dialog.dart';
import '../../public/screens/about_screen.dart';
import '../../public/screens/faq_screen.dart';
import '../../public/screens/privacy_screen.dart';
import '../../public/screens/terms_screen.dart';
import '../../requester/screens/requester_support_screen.dart';
import '../models/supervisor_dashboard_model.dart';
import '../services/supervisor_service.dart';

/// Tab 4: Field Supervisor Profile, KPIs, Preferences & Account Management (Phase 4)
class SupervisorAccountTab extends StatefulWidget {
  final SupervisorService service;

  const SupervisorAccountTab({
    super.key,
    required this.service,
  });

  @override
  State<SupervisorAccountTab> createState() => SupervisorAccountTabState();
}

class SupervisorAccountTabState extends State<SupervisorAccountTab> {
  final AuthState _authState = AuthState();

  bool _isLoading = true;
  bool _isUploadingAvatar = false;
  String? _errorMessage;

  SupervisorDashboardData? _dashboard;

  @override
  void initState() {
    super.initState();
    _authState.addListener(_onAuthStateChanged);
    _loadData();
  }

  @override
  void dispose() {
    _authState.removeListener(_onAuthStateChanged);
    super.dispose();
  }

  void _onAuthStateChanged() {
    if (mounted) setState(() {});
  }

  /// Exposed for re-tap refresh from SupervisorShellScreen
  void refresh() {
    _handleRefresh();
  }

  Future<void> _loadData() async {
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final data = await widget.service.getDashboardData();
      if (!mounted) return;
      setState(() {
        _dashboard = data;
        _isLoading = false;
        _errorMessage = null;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _isLoading = false;
        _errorMessage = e.toString();
      });
    }
  }

  Future<void> _handleRefresh() async {
    try {
      final results = await Future.wait([
        widget.service.getDashboardData(),
        _authState.refreshCurrentUser(),
      ]);

      if (!mounted) return;
      setState(() {
        _dashboard = results[0] as SupervisorDashboardData;
        _errorMessage = null;
      });
    } catch (_) {
      // Best-effort background refresh
    }
  }

  // ===========================================================================
  // AVATAR MANAGEMENT
  // ===========================================================================
  Future<void> _handleAvatarChange(BuildContext context, AppLocalizations loc, UserModel user) async {
    final hasExistingPhoto = (user.profileImagePath != null && user.profileImagePath!.isNotEmpty) ||
        (user.avatarUrl != null && user.avatarUrl!.isNotEmpty);

    final selected = await AvatarPickerHelper.showAvatarPickerSheet(
      context: context,
      hasExistingPhoto: hasExistingPhoto,
    );

    if (selected == null || !mounted || !context.mounted) return;

    // Remove photo flow
    if (selected.fileName == 'REMOVE') {
      setState(() => _isUploadingAvatar = true);
      final res = await _authState.removeAvatar();
      if (!mounted || !context.mounted) return;
      setState(() => _isUploadingAvatar = false);

      final isSuccess = res['success'] == true;
      final msg = res['message']?.toString() ??
          (isSuccess
              ? (loc.isAr ? 'تم حذف الصورة الشخصية بنجاح' : 'Profile photo removed')
              : (loc.isAr ? 'تعذر حذف الصورة الشخصية' : 'Failed to remove photo'));

      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(msg),
          backgroundColor: isSuccess ? AppTheme.primary : Colors.red,
          duration: const Duration(seconds: 3),
        ),
      );
      return;
    }

    // Size limit verification (2 MB)
    if (!selected.isUnderLimit) {
      if (!context.mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            loc.isAr
                ? 'حجم الصورة يتجاوز الحد المسموح به (2 ميجابايت)'
                : 'Image size exceeds the 2 MB limit',
          ),
          backgroundColor: Colors.red,
        ),
      );
      return;
    }

    // Upload photo flow
    setState(() => _isUploadingAvatar = true);
    final res = await _authState.uploadAvatar(
      bytes: selected.bytes,
      fileName: selected.fileName,
      mimeType: selected.mimeType,
    );

    if (!mounted || !context.mounted) return;
    setState(() => _isUploadingAvatar = false);

    final isSuccess = res['success'] == true;
    final msg = res['message']?.toString() ??
        (isSuccess
            ? (loc.isAr ? 'تم تحديث الصورة الشخصية بنجاح' : 'Profile photo updated')
            : (loc.isAr ? 'تعذر رفع الصورة الشخصية' : 'Failed to upload photo'));

    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(msg),
        backgroundColor: isSuccess ? AppTheme.primary : Colors.red,
        duration: const Duration(seconds: 3),
      ),
    );
  }

  // ===========================================================================
  // PROFILE & PASSWORD MODALS
  // ===========================================================================
  void _showEditProfileSheet(BuildContext context, AppLocalizations loc, UserModel user) {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => _SupervisorEditProfileSheet(
        loc: loc,
        user: user,
        onProfileUpdated: () {
          _handleRefresh();
        },
      ),
    );
  }

  void _showChangePasswordSheet(BuildContext context, AppLocalizations loc) {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => _SupervisorChangePasswordSheet(loc: loc),
    );
  }

  void _confirmLogout(BuildContext context, AppLocalizations loc, bool isDark) {
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        backgroundColor: isDark ? AppTheme.darkBgCard : Colors.white,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        title: Text(
          loc.get('logout_confirm_title'),
          style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
        ),
        content: Text(
          loc.get('supervisor_logout_confirm_msg'),
          style: const TextStyle(fontSize: 13, height: 1.4),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(),
            child: Text(loc.get('cancel')),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(
              backgroundColor: const Color(0xFFDC2626),
              foregroundColor: Colors.white,
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
            ),
            onPressed: () async {
              Navigator.of(ctx).pop();
              await _authState.logout();
              if (context.mounted) {
                Navigator.of(context).pushNamedAndRemoveUntil(
                  AppRouter.login,
                  (route) => false,
                );
              }
            },
            child: Text(loc.get('nav_logout')),
          ),
        ],
      ),
    );
  }

  // ===========================================================================
  // MAIN BUILD
  // ===========================================================================
  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final colorScheme = theme.colorScheme;
    final user = _authState.currentUser;

    if (user == null) {
      return Center(
        child: CircularProgressIndicator(color: AppTheme.accentGold),
      );
    }

    return RefreshIndicator(
      color: AppTheme.accentGold,
      onRefresh: _handleRefresh,
      child: SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // 1. Profile Identity Hero Card
            _buildProfileHeroCard(context, loc, isDark, user),
            const SizedBox(height: 16),

            // Backend Error Banner with Retry
            if (_errorMessage != null) ...[
              _buildErrorBanner(loc, isDark),
              const SizedBox(height: 16),
            ],

            // 2. Supervisory Performance KPIs
            _buildKpiMetricsGrid(loc, isDark),
            const SizedBox(height: 16),

            // 3. Recent Activity History Audit Card
            _buildRecentActivitySection(loc, isDark, colorScheme),
            const SizedBox(height: 16),

            // 4. Multi-Role Workspace Switcher
            if (user.roles.length > 1) ...[
              _buildRoleSwitcherCard(context, loc, isDark, colorScheme, user),
              const SizedBox(height: 16),
            ],

            // 5. App Preferences (Language & Theme)
            _buildPreferencesCard(context, loc, isDark, colorScheme),
            const SizedBox(height: 16),

            // 6. Support & Platform Information
            _buildSupportAndLegalCard(context, loc, isDark, colorScheme),
            const SizedBox(height: 20),

            // 7. Secure Logout Button
            OutlinedButton.icon(
              style: OutlinedButton.styleFrom(
                foregroundColor: const Color(0xFFDC2626),
                side: const BorderSide(color: Color(0xFFDC2626)),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                padding: const EdgeInsets.symmetric(vertical: 13),
              ),
              onPressed: () => _confirmLogout(context, loc, isDark),
              icon: const Icon(Icons.logout_rounded, size: 20),
              label: Text(
                loc.get('nav_logout'),
                style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildErrorBanner(AppLocalizations loc, bool isDark) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      decoration: BoxDecoration(
        color: Colors.red.withAlpha(isDark ? 35 : 20),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: Colors.red.withAlpha(isDark ? 80 : 50)),
      ),
      child: Row(
        children: [
          const Icon(Icons.error_outline_rounded, color: Colors.red, size: 20),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              _errorMessage ?? '',
              style: const TextStyle(fontSize: 12, color: Colors.red, height: 1.3),
            ),
          ),
          const SizedBox(width: 8),
          TextButton.icon(
            style: TextButton.styleFrom(
              foregroundColor: Colors.red,
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
            ),
            onPressed: _loadData,
            icon: const Icon(Icons.refresh_rounded, size: 16),
            label: Text(
              loc.isAr ? 'إعادة المحاولة' : 'Retry',
              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold),
            ),
          ),
        ],
      ),
    );
  }

  // ===========================================================================
  // 1. PROFILE IDENTITY HERO CARD
  // ===========================================================================
  Widget _buildProfileHeroCard(
    BuildContext context,
    AppLocalizations loc,
    bool isDark,
    UserModel user,
  ) {
    final avatarUrl = user.resolvedAvatarUrl;

    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        gradient: LinearGradient(
          colors: isDark
              ? [const Color(0xFF0E4D34), const Color(0xFF07291B)]
              : [const Color(0xFF0E4D34), const Color(0xFF14532D)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(20),
        boxShadow: [
          BoxShadow(
            color: const Color(0xFF0E4D34).withAlpha(isDark ? 80 : 40),
            blurRadius: 12,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            children: [
              // Avatar with camera badge
              Stack(
                children: [
                  Container(
                    width: 64,
                    height: 64,
                    decoration: BoxDecoration(
                      shape: BoxShape.circle,
                      border: Border.all(color: AppTheme.accentGold, width: 2.2),
                      color: Colors.white.withAlpha(20),
                    ),
                    child: ClipOval(
                      child: _isUploadingAvatar
                          ? const Center(
                              child: SizedBox(
                                width: 22,
                                height: 22,
                                child: CircularProgressIndicator(
                                  color: AppTheme.accentGold,
                                  strokeWidth: 2,
                                ),
                              ),
                            )
                          : (avatarUrl != null && avatarUrl.isNotEmpty)
                              ? Image.network(
                                  avatarUrl,
                                  fit: BoxFit.cover,
                                  errorBuilder: (context, error, stackTrace) =>
                                      _buildInitialsAvatar(user),
                                )
                              : _buildInitialsAvatar(user),
                    ),
                  ),
                  Positioned(
                    bottom: 0,
                    right: 0,
                    child: InkWell(
                      onTap: _isUploadingAvatar
                          ? null
                          : () => _handleAvatarChange(context, loc, user),
                      child: Container(
                        padding: const EdgeInsets.all(5),
                        decoration: BoxDecoration(
                          color: AppTheme.accentGold,
                          shape: BoxShape.circle,
                          border: Border.all(color: const Color(0xFF0E4D34), width: 1.5),
                        ),
                        child: const Icon(
                          Icons.camera_alt_rounded,
                          size: 13,
                          color: AppTheme.primaryDark,
                        ),
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(width: 14),

              // Name, Email, Phone
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      user.fullName,
                      style: const TextStyle(
                        color: Colors.white,
                        fontWeight: FontWeight.bold,
                        fontSize: 16,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      user.email,
                      style: const TextStyle(color: Colors.white70, fontSize: 11.5),
                    ),
                    if (user.phoneNumber.isNotEmpty) ...[
                      const SizedBox(height: 2),
                      Text(
                        user.phoneNumber,
                        style: const TextStyle(
                          color: Colors.white60,
                          fontSize: 11,
                          fontFamily: 'monospace',
                        ),
                      ),
                    ],
                    const SizedBox(height: 6),
                    // Role & Status Badges
                    Row(
                      children: [
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                          decoration: BoxDecoration(
                            color: AppTheme.accentGold.withAlpha(40),
                            borderRadius: BorderRadius.circular(6),
                            border: Border.all(color: AppTheme.accentGold, width: 0.8),
                          ),
                          child: Text(
                            loc.get('supervisor_title'),
                            style: const TextStyle(
                              color: AppTheme.accentGold,
                              fontSize: 10,
                              fontWeight: FontWeight.bold,
                            ),
                          ),
                        ),
                        const SizedBox(width: 6),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                          decoration: BoxDecoration(
                            color: const Color(0xFF10B981).withAlpha(40),
                            borderRadius: BorderRadius.circular(6),
                            border: Border.all(color: const Color(0xFF10B981), width: 0.8),
                          ),
                          child: Text(
                            loc.get('status_active'),
                            style: const TextStyle(
                              color: Color(0xFF34D399),
                              fontSize: 10,
                              fontWeight: FontWeight.bold,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),
          const Divider(color: Colors.white24, height: 1),
          const SizedBox(height: 10),

          // Actions Bar: Edit Profile & Change Password
          Row(
            children: [
              Expanded(
                child: TextButton.icon(
                  style: TextButton.styleFrom(
                    foregroundColor: Colors.white,
                    backgroundColor: Colors.white.withAlpha(25),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                    padding: const EdgeInsets.symmetric(vertical: 8),
                  ),
                  onPressed: () => _showEditProfileSheet(context, loc, user),
                  icon: const Icon(Icons.edit_outlined, size: 14, color: AppTheme.accentGold),
                  label: Text(
                    loc.get('supervisor_edit_profile_btn'),
                    style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.bold),
                  ),
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: TextButton.icon(
                  style: TextButton.styleFrom(
                    foregroundColor: Colors.white,
                    backgroundColor: Colors.white.withAlpha(25),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                    padding: const EdgeInsets.symmetric(vertical: 8),
                  ),
                  onPressed: () => _showChangePasswordSheet(context, loc),
                  icon: const Icon(Icons.lock_reset_rounded, size: 14, color: AppTheme.accentGold),
                  label: Text(
                    loc.get('supervisor_change_password_btn'),
                    style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.bold),
                  ),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildInitialsAvatar(UserModel user) {
    return Container(
      color: Colors.white.withAlpha(20),
      child: Center(
        child: Text(
          user.fullName.isNotEmpty ? user.fullName[0].toUpperCase() : 'S',
          style: const TextStyle(
            color: AppTheme.accentGold,
            fontWeight: FontWeight.bold,
            fontSize: 24,
          ),
        ),
      ),
    );
  }

  // ===========================================================================
  // 2. SUPERVISORY PERFORMANCE KPIS
  // ===========================================================================
  Widget _buildKpiMetricsGrid(AppLocalizations loc, bool isDark) {
    final metrics = _dashboard?.metrics;

    final completed = metrics?.completedReviews ?? 0;
    final pending = metrics?.pendingEvidenceReviews ?? 0;
    final activeTasks = metrics?.assignedTasks ?? 0;
    final activeStages = metrics?.stagesAwaitingVerification ?? 0;

    return LayoutBuilder(
      builder: (context, constraints) {
        final isWide = constraints.maxWidth >= 600;

        return Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 4),
              child: Text(
                loc.get('supervisor_stats_title'),
                style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
              ),
            ),
            const SizedBox(height: 6),
            if (isWide)
              Row(
                children: [
                  Expanded(
                    child: _buildMetricCard(
                      title: loc.get('supervisor_metrics_completed_reviews'),
                      value: '$completed',
                      color: const Color(0xFF16A34A),
                      icon: Icons.check_circle_outline_rounded,
                      isDark: isDark,
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: _buildMetricCard(
                      title: loc.get('supervisor_metrics_pending_reviews'),
                      value: '$pending',
                      color: AppTheme.accentGold,
                      icon: Icons.hourglass_top_rounded,
                      isDark: isDark,
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: _buildMetricCard(
                      title: loc.get('supervisor_metrics_active_tasks'),
                      value: '$activeTasks',
                      color: AppTheme.primary,
                      icon: Icons.alt_route_rounded,
                      isDark: isDark,
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: _buildMetricCard(
                      title: loc.get('supervisor_metrics_active_stages'),
                      value: '$activeStages',
                      color: const Color(0xFF0284C7),
                      icon: Icons.fact_check_rounded,
                      isDark: isDark,
                    ),
                  ),
                ],
              )
            else ...[
              Row(
                children: [
                  Expanded(
                    child: _buildMetricCard(
                      title: loc.get('supervisor_metrics_completed_reviews'),
                      value: '$completed',
                      color: const Color(0xFF16A34A),
                      icon: Icons.check_circle_outline_rounded,
                      isDark: isDark,
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: _buildMetricCard(
                      title: loc.get('supervisor_metrics_pending_reviews'),
                      value: '$pending',
                      color: AppTheme.accentGold,
                      icon: Icons.hourglass_top_rounded,
                      isDark: isDark,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 8),
              Row(
                children: [
                  Expanded(
                    child: _buildMetricCard(
                      title: loc.get('supervisor_metrics_active_tasks'),
                      value: '$activeTasks',
                      color: AppTheme.primary,
                      icon: Icons.alt_route_rounded,
                      isDark: isDark,
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: _buildMetricCard(
                      title: loc.get('supervisor_metrics_active_stages'),
                      value: '$activeStages',
                      color: const Color(0xFF0284C7),
                      icon: Icons.fact_check_rounded,
                      isDark: isDark,
                    ),
                  ),
                ],
              ),
            ],
          ],
        );
      },
    );
  }

  Widget _buildMetricCard({
    required String title,
    required String value,
    required Color color,
    required IconData icon,
    required bool isDark,
  }) {
    return Container(
      padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 12),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF0F2E22) : Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: color.withAlpha(isDark ? 60 : 35)),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withAlpha(isDark ? 25 : 8),
            blurRadius: 4,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Row(
        children: [
          Container(
            padding: const EdgeInsets.all(8),
            decoration: BoxDecoration(
              color: color.withAlpha(25),
              borderRadius: BorderRadius.circular(10),
            ),
            child: Icon(icon, color: color, size: 20),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                _isLoading
                    ? Padding(
                        padding: const EdgeInsets.symmetric(vertical: 3),
                        child: SizedBox(
                          width: 14,
                          height: 14,
                          child: CircularProgressIndicator(
                            strokeWidth: 2,
                            color: color,
                          ),
                        ),
                      )
                    : Text(
                        value,
                        style: TextStyle(
                          fontSize: 18,
                          fontWeight: FontWeight.bold,
                          color: color,
                        ),
                      ),
                Text(
                  title,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontSize: 10.5,
                    color: isDark ? Colors.white60 : Colors.black54,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  // ===========================================================================
  // 3. RECENT ACTIVITY AUDIT SECTION
  // ===========================================================================
  Widget _buildRecentActivitySection(
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    final activity = _dashboard?.recentActivity ?? [];

    return Container(
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF0F2E22) : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: colorScheme.outlineVariant.withAlpha(60)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(14, 12, 14, 8),
            child: Row(
              children: [
                const Icon(Icons.history_rounded, size: 18, color: AppTheme.accentGold),
                const SizedBox(width: 6),
                Text(
                  loc.get('supervisor_recent_activity'),
                  style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
                ),
                const Spacer(),
                Text(
                  '${activity.length}',
                  style: const TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color: AppTheme.accentGold,
                  ),
                ),
              ],
            ),
          ),
          const Divider(height: 1),
          if (_isLoading)
            const Padding(
              padding: EdgeInsets.symmetric(vertical: 24),
              child: Center(
                child: SizedBox(
                  width: 22,
                  height: 22,
                  child: CircularProgressIndicator(
                    strokeWidth: 2,
                    color: AppTheme.accentGold,
                  ),
                ),
              ),
            )
          else if (activity.isEmpty)
            Padding(
              padding: const EdgeInsets.all(18),
              child: Center(
                child: Text(
                  loc.get('supervisor_no_recent_activity'),
                  style: TextStyle(
                    fontSize: 12,
                    color: isDark ? Colors.white54 : Colors.black45,
                  ),
                ),
              ),
            )
          else
            ListView.separated(
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              itemCount: activity.length > 5 ? 5 : activity.length,
              separatorBuilder: (_, _) => Divider(
                height: 1,
                color: colorScheme.outlineVariant.withAlpha(35),
              ),
              itemBuilder: (context, index) {
                final item = activity[index];
                final isVerified = item.action == 'verified';

                return Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                  child: Row(
                    children: [
                      Container(
                        padding: const EdgeInsets.all(6),
                        decoration: BoxDecoration(
                          color: (isVerified ? const Color(0xFF16A34A) : const Color(0xFFDC2626))
                              .withAlpha(25),
                          shape: BoxShape.circle,
                        ),
                        child: Icon(
                          isVerified ? Icons.check_circle_rounded : Icons.cancel_rounded,
                          size: 16,
                          color: isVerified ? const Color(0xFF16A34A) : const Color(0xFFDC2626),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              '#${item.requestNumber} — ${item.stepNameAr}',
                              style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 12),
                            ),
                            const SizedBox(height: 2),
                            Text(
                              '${loc.get('performer_name')}: ${item.performerName}',
                              style: TextStyle(
                                fontSize: 11,
                                color: isDark ? Colors.white60 : Colors.black54,
                              ),
                            ),
                            if (!isVerified && item.notes.isNotEmpty) ...[
                              const SizedBox(height: 2),
                              Text(
                                item.notes,
                                style: const TextStyle(fontSize: 10.5, color: Colors.redAccent),
                              ),
                            ],
                          ],
                        ),
                      ),
                      Text(
                        item.verifiedAt.length > 10
                            ? item.verifiedAt.substring(5, 10)
                            : item.verifiedAt,
                        style: TextStyle(
                          fontSize: 10,
                          color: isDark ? Colors.white38 : Colors.black38,
                        ),
                      ),
                    ],
                  ),
                );
              },
            ),
        ],
      ),
    );
  }

  // ===========================================================================
  // 4. MULTI-ROLE WORKSPACE SWITCHER
  // ===========================================================================
  Widget _buildRoleSwitcherCard(
    BuildContext context,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
    UserModel user,
  ) {
    return Container(
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF0F2E22) : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: colorScheme.outlineVariant.withAlpha(60)),
      ),
      child: ListTile(
        leading: const Icon(Icons.swap_horiz_rounded, color: AppTheme.accentGold),
        title: Text(
          loc.get('role_switch'),
          style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
        ),
        subtitle: Text(
          user.roles.map((r) => r.titleAr).join(' • '),
          style: const TextStyle(fontSize: 11),
        ),
        trailing: const Icon(Icons.chevron_right_rounded),
        onTap: () {
          showDialog(
            context: context,
            builder: (_) => const RoleSelectorDialog(),
          );
        },
      ),
    );
  }

  // ===========================================================================
  // 5. APP PREFERENCES (LANGUAGE & THEME)
  // ===========================================================================
  Widget _buildPreferencesCard(
    BuildContext context,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    final locCtrl = LocalizationScope.of(context);
    final themeCtrl = ThemeScope.of(context);

    return Container(
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF0F2E22) : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: colorScheme.outlineVariant.withAlpha(60)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(14, 12, 14, 6),
            child: Text(
              loc.get('supervisor_account_settings_title'),
              style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
            ),
          ),
          const Divider(height: 1),
          // Language Switcher
          ListTile(
            leading: const Icon(Icons.language_rounded, color: AppTheme.primary, size: 22),
            title: Text(loc.get('language_setting_title'), style: const TextStyle(fontSize: 13)),
            trailing: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  locCtrl.language.label,
                  style: const TextStyle(
                    color: AppTheme.accentGold,
                    fontWeight: FontWeight.bold,
                    fontSize: 12,
                  ),
                ),
                const Icon(Icons.chevron_right_rounded, size: 18),
              ],
            ),
            onTap: () => _showLanguageModal(context, locCtrl, loc),
          ),
          Divider(height: 1, color: colorScheme.outlineVariant.withAlpha(40)),
          // Theme Switcher
          ListTile(
            leading: Icon(
              isDark ? Icons.dark_mode_rounded : Icons.light_mode_rounded,
              color: AppTheme.accentGold,
              size: 22,
            ),
            title: Text(loc.get('theme_setting_title'), style: const TextStyle(fontSize: 13)),
            trailing: Switch(
              value: isDark,
              activeThumbColor: AppTheme.accentGold,
              onChanged: (_) => themeCtrl.toggleTheme(),
            ),
          ),
        ],
      ),
    );
  }

  void _showLanguageModal(
    BuildContext context,
    InabaLocalizationController locCtrl,
    AppLocalizations loc,
  ) {
    showModalBottomSheet(
      context: context,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.symmetric(vertical: 16),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(
                loc.get('choose_language_title'),
                style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
              ),
              const SizedBox(height: 12),
              ...AppLanguage.values.map((lang) {
                final isSelected = locCtrl.language == lang;
                return ListTile(
                  leading: isSelected
                      ? const Icon(Icons.check_circle_rounded, color: AppTheme.primary)
                      : const Icon(Icons.radio_button_unchecked, color: Colors.grey),
                  title: Text(
                    lang.label,
                    style: TextStyle(
                      fontWeight: isSelected ? FontWeight.bold : FontWeight.normal,
                    ),
                  ),
                  subtitle: Text(lang.code.toUpperCase(), style: const TextStyle(fontSize: 11)),
                  onTap: () {
                    locCtrl.switchLanguage(lang);
                    Navigator.pop(ctx);
                  },
                );
              }),
            ],
          ),
        ),
      ),
    );
  }

  // ===========================================================================
  // 6. SUPPORT & LEGAL PLATFORM INFORMATION
  // ===========================================================================
  Widget _buildSupportAndLegalCard(
    BuildContext context,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    return Container(
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF0F2E22) : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: colorScheme.outlineVariant.withAlpha(60)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(14, 12, 14, 6),
            child: Text(
              loc.get('supervisor_support_info_title'),
              style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
            ),
          ),
          const Divider(height: 1),
          // Help & Support
          ListTile(
            leading: const Icon(Icons.support_agent_rounded, color: AppTheme.primary, size: 20),
            title: Text(loc.get('supervisor_help_center'), style: const TextStyle(fontSize: 12.5)),
            trailing: const Icon(Icons.chevron_right_rounded, size: 18),
            onTap: () => Navigator.of(context).push(
              MaterialPageRoute(builder: (_) => const RequesterSupportScreen()),
            ),
          ),
          Divider(height: 1, color: colorScheme.outlineVariant.withAlpha(40)),
          // FAQ
          ListTile(
            leading: const Icon(Icons.quiz_outlined, color: AppTheme.accentGold, size: 20),
            title: Text(loc.get('supervisor_faq_title'), style: const TextStyle(fontSize: 12.5)),
            trailing: const Icon(Icons.chevron_right_rounded, size: 18),
            onTap: () => Navigator.of(context).push(
              MaterialPageRoute(builder: (_) => const FaqScreen()),
            ),
          ),
          Divider(height: 1, color: colorScheme.outlineVariant.withAlpha(40)),
          // Terms & Conditions
          ListTile(
            leading: const Icon(Icons.gavel_rounded, color: Colors.blueGrey, size: 20),
            title: Text(loc.get('supervisor_terms_title'), style: const TextStyle(fontSize: 12.5)),
            trailing: const Icon(Icons.chevron_right_rounded, size: 18),
            onTap: () => Navigator.of(context).push(
              MaterialPageRoute(builder: (_) => const TermsScreen()),
            ),
          ),
          Divider(height: 1, color: colorScheme.outlineVariant.withAlpha(40)),
          // Privacy Policy
          ListTile(
            leading: const Icon(Icons.privacy_tip_outlined, color: Colors.teal, size: 20),
            title: Text(loc.get('supervisor_privacy_title'), style: const TextStyle(fontSize: 12.5)),
            trailing: const Icon(Icons.chevron_right_rounded, size: 18),
            onTap: () => Navigator.of(context).push(
              MaterialPageRoute(builder: (_) => const PrivacyScreen()),
            ),
          ),
          Divider(height: 1, color: colorScheme.outlineVariant.withAlpha(40)),
          // About INABA
          ListTile(
            leading: const Icon(Icons.info_outline_rounded, color: AppTheme.primary, size: 20),
            title: Text(loc.get('supervisor_about_title'), style: const TextStyle(fontSize: 12.5)),
            trailing: const Icon(Icons.chevron_right_rounded, size: 18),
            onTap: () => Navigator.of(context).push(
              MaterialPageRoute(builder: (_) => const AboutScreen()),
            ),
          ),
        ],
      ),
    );
  }
}

// =============================================================================
// MODAL: EDIT PROFILE
// =============================================================================
class _SupervisorEditProfileSheet extends StatefulWidget {
  final AppLocalizations loc;
  final UserModel user;
  final VoidCallback onProfileUpdated;

  const _SupervisorEditProfileSheet({
    required this.loc,
    required this.user,
    required this.onProfileUpdated,
  });

  @override
  State<_SupervisorEditProfileSheet> createState() => _SupervisorEditProfileSheetState();
}

class _SupervisorEditProfileSheetState extends State<_SupervisorEditProfileSheet> {
  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _nameController;
  late final TextEditingController _emailController;
  late final TextEditingController _phoneController;

  bool _isSubmitting = false;
  String? _errorMessage;
  String? _successMessage;

  @override
  void initState() {
    super.initState();
    _nameController = TextEditingController(text: widget.user.fullName);
    _emailController = TextEditingController(text: widget.user.email);
    _phoneController = TextEditingController(text: widget.user.phoneNumber);
  }

  @override
  void dispose() {
    _nameController.dispose();
    _emailController.dispose();
    _phoneController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;
    if (_isSubmitting) return;

    setState(() {
      _isSubmitting = true;
      _errorMessage = null;
      _successMessage = null;
    });

    final authState = AuthState();
    final result = await authState.updateProfile(
      fullName: _nameController.text.trim(),
      email: _emailController.text.trim(),
      phoneNumber: _phoneController.text.trim(),
    );

    if (!mounted) return;

    setState(() {
      _isSubmitting = false;
      if (result['success'] == true) {
        _successMessage = result['message']?.toString() ??
            widget.loc.get('supervisor_profile_updated_success');
      } else {
        _errorMessage = result['message']?.toString() ??
            (widget.loc.isAr ? 'تعذر تحديث البيانات.' : 'Failed to update profile.');
      }
    });

    if (result['success'] == true) {
      widget.onProfileUpdated();
      Future.delayed(const Duration(milliseconds: 900), () {
        if (mounted) Navigator.of(context).pop();
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;

    return Padding(
      padding: EdgeInsets.only(
        bottom: MediaQuery.of(context).viewInsets.bottom,
      ),
      child: Container(
        decoration: BoxDecoration(
          color: isDark ? AppTheme.darkBgCard : Colors.white,
          borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
        ),
        padding: const EdgeInsets.fromLTRB(20, 18, 20, 24),
        child: SingleChildScrollView(
          child: Form(
            key: _formKey,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Center(
                  child: Container(
                    width: 40,
                    height: 4,
                    decoration: BoxDecoration(
                      color: Colors.grey.shade400,
                      borderRadius: BorderRadius.circular(2),
                    ),
                  ),
                ),
                const SizedBox(height: 14),
                Text(
                  widget.loc.get('supervisor_edit_profile_sheet_title'),
                  style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
                ),
                Text(
                  widget.loc.get('supervisor_edit_profile_sheet_subtitle'),
                  style: const TextStyle(fontSize: 12, color: Colors.grey),
                ),
                const SizedBox(height: 16),

                if (_errorMessage != null) ...[
                  Container(
                    padding: const EdgeInsets.all(10),
                    decoration: BoxDecoration(
                      color: Colors.red.withAlpha(25),
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(color: Colors.red.withAlpha(80)),
                    ),
                    child: Text(_errorMessage!, style: const TextStyle(color: Colors.red, fontSize: 12)),
                  ),
                  const SizedBox(height: 12),
                ],

                if (_successMessage != null) ...[
                  Container(
                    padding: const EdgeInsets.all(10),
                    decoration: BoxDecoration(
                      color: const Color(0xFF16A34A).withAlpha(25),
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(color: const Color(0xFF16A34A).withAlpha(80)),
                    ),
                    child: Text(_successMessage!, style: const TextStyle(color: Color(0xFF16A34A), fontSize: 12)),
                  ),
                  const SizedBox(height: 12),
                ],

                // Full Name
                TextFormField(
                  controller: _nameController,
                  decoration: InputDecoration(
                    labelText: widget.loc.get('auth_full_name_label'),
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                    prefixIcon: const Icon(Icons.person_outline_rounded, size: 20),
                  ),
                  validator: (val) {
                    if (val == null || val.trim().isEmpty) {
                      return widget.loc.isAr ? 'يرجى إدخال الاسم الكامل' : 'Please enter full name';
                    }
                    return null;
                  },
                ),
                const SizedBox(height: 12),

                // Email
                TextFormField(
                  controller: _emailController,
                  keyboardType: TextInputType.emailAddress,
                  decoration: InputDecoration(
                    labelText: widget.loc.get('auth_email_label'),
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                    prefixIcon: const Icon(Icons.email_outlined, size: 20),
                  ),
                  validator: (val) {
                    if (val == null || val.trim().isEmpty) {
                      return widget.loc.isAr ? 'يرجى إدخال البريد الإلكتروني' : 'Please enter email';
                    }
                    if (!val.contains('@')) {
                      return widget.loc.isAr ? 'البريد الإلكتروني غير صالح' : 'Invalid email address';
                    }
                    return null;
                  },
                ),
                const SizedBox(height: 12),

                // Phone
                TextFormField(
                  controller: _phoneController,
                  keyboardType: TextInputType.phone,
                  decoration: InputDecoration(
                    labelText: widget.loc.get('auth_phone_label'),
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                    prefixIcon: const Icon(Icons.phone_outlined, size: 20),
                  ),
                ),
                const SizedBox(height: 18),

                ElevatedButton(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: AppTheme.primary,
                    foregroundColor: Colors.white,
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    padding: const EdgeInsets.symmetric(vertical: 13),
                  ),
                  onPressed: _isSubmitting ? null : _submit,
                  child: _isSubmitting
                      ? const SizedBox(
                          width: 20,
                          height: 20,
                          child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2),
                        )
                      : Text(
                          widget.loc.get('supervisor_save_changes'),
                          style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
                        ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

// =============================================================================
// MODAL: CHANGE PASSWORD
// =============================================================================
class _SupervisorChangePasswordSheet extends StatefulWidget {
  final AppLocalizations loc;

  const _SupervisorChangePasswordSheet({required this.loc});

  @override
  State<_SupervisorChangePasswordSheet> createState() => _SupervisorChangePasswordSheetState();
}

class _SupervisorChangePasswordSheetState extends State<_SupervisorChangePasswordSheet> {
  final _formKey = GlobalKey<FormState>();
  final _currentPasswordController = TextEditingController();
  final _newPasswordController = TextEditingController();
  final _confirmPasswordController = TextEditingController();

  bool _obscureCurrent = true;
  bool _obscureNew = true;
  bool _obscureConfirm = true;
  bool _isSubmitting = false;
  String? _errorMessage;
  String? _successMessage;

  @override
  void dispose() {
    _currentPasswordController.dispose();
    _newPasswordController.dispose();
    _confirmPasswordController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;
    if (_isSubmitting) return;

    final newPass = _newPasswordController.text;
    final confirmPass = _confirmPasswordController.text;

    if (newPass != confirmPass) {
      setState(() => _errorMessage = widget.loc.get('supervisor_password_mismatch'));
      return;
    }

    if (newPass.length < 8) {
      setState(() => _errorMessage = widget.loc.get('supervisor_password_too_short'));
      return;
    }

    setState(() {
      _isSubmitting = true;
      _errorMessage = null;
      _successMessage = null;
    });

    final authState = AuthState();
    final result = await authState.changePassword(
      currentPassword: _currentPasswordController.text,
      newPassword: newPass,
      newPasswordConfirmation: confirmPass,
    );

    if (!mounted) return;

    setState(() {
      _isSubmitting = false;
      if (result['success'] == true) {
        _successMessage = result['message']?.toString() ??
            widget.loc.get('supervisor_password_updated_success');
      } else {
        _errorMessage = result['message']?.toString() ??
            (widget.loc.isAr ? 'تعذر تغيير كلمة المرور.' : 'Failed to change password.');
      }
    });

    if (result['success'] == true) {
      Future.delayed(const Duration(milliseconds: 900), () {
        if (mounted) Navigator.of(context).pop();
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;

    return Padding(
      padding: EdgeInsets.only(
        bottom: MediaQuery.of(context).viewInsets.bottom,
      ),
      child: Container(
        decoration: BoxDecoration(
          color: isDark ? AppTheme.darkBgCard : Colors.white,
          borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
        ),
        padding: const EdgeInsets.fromLTRB(20, 18, 20, 24),
        child: SingleChildScrollView(
          child: Form(
            key: _formKey,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Center(
                  child: Container(
                    width: 40,
                    height: 4,
                    decoration: BoxDecoration(
                      color: Colors.grey.shade400,
                      borderRadius: BorderRadius.circular(2),
                    ),
                  ),
                ),
                const SizedBox(height: 14),
                Text(
                  widget.loc.get('supervisor_change_password_sheet_title'),
                  style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
                ),
                Text(
                  widget.loc.get('supervisor_change_password_sheet_subtitle'),
                  style: const TextStyle(fontSize: 12, color: Colors.grey),
                ),
                const SizedBox(height: 16),

                if (_errorMessage != null) ...[
                  Container(
                    padding: const EdgeInsets.all(10),
                    decoration: BoxDecoration(
                      color: Colors.red.withAlpha(25),
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(color: Colors.red.withAlpha(80)),
                    ),
                    child: Text(_errorMessage!, style: const TextStyle(color: Colors.red, fontSize: 12)),
                  ),
                  const SizedBox(height: 12),
                ],

                if (_successMessage != null) ...[
                  Container(
                    padding: const EdgeInsets.all(10),
                    decoration: BoxDecoration(
                      color: const Color(0xFF16A34A).withAlpha(25),
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(color: const Color(0xFF16A34A).withAlpha(80)),
                    ),
                    child: Text(_successMessage!, style: const TextStyle(color: Color(0xFF16A34A), fontSize: 12)),
                  ),
                  const SizedBox(height: 12),
                ],

                // Current Password
                TextFormField(
                  controller: _currentPasswordController,
                  obscureText: _obscureCurrent,
                  decoration: InputDecoration(
                    labelText: widget.loc.get('supervisor_current_password'),
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                    prefixIcon: const Icon(Icons.lock_outline_rounded, size: 20),
                    suffixIcon: IconButton(
                      icon: Icon(_obscureCurrent ? Icons.visibility_off : Icons.visibility, size: 18),
                      onPressed: () => setState(() => _obscureCurrent = !_obscureCurrent),
                    ),
                  ),
                  validator: (val) {
                    if (val == null || val.isEmpty) {
                      return widget.loc.isAr ? 'يرجى إدخال كلمة المرور' : 'Password is required';
                    }
                    return null;
                  },
                ),
                const SizedBox(height: 12),

                // New Password
                TextFormField(
                  controller: _newPasswordController,
                  obscureText: _obscureNew,
                  decoration: InputDecoration(
                    labelText: widget.loc.get('supervisor_new_password'),
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                    prefixIcon: const Icon(Icons.lock_rounded, size: 20),
                    suffixIcon: IconButton(
                      icon: Icon(_obscureNew ? Icons.visibility_off : Icons.visibility, size: 18),
                      onPressed: () => setState(() => _obscureNew = !_obscureNew),
                    ),
                  ),
                  validator: (val) {
                    if (val == null || val.isEmpty) {
                      return widget.loc.isAr ? 'يرجى إدخال كلمة المرور' : 'Password is required';
                    }
                    if (val.length < 8) {
                      return widget.loc.get('supervisor_password_too_short');
                    }
                    return null;
                  },
                ),
                const SizedBox(height: 12),

                // Confirm New Password
                TextFormField(
                  controller: _confirmPasswordController,
                  obscureText: _obscureConfirm,
                  decoration: InputDecoration(
                    labelText: widget.loc.get('supervisor_confirm_new_password'),
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                    prefixIcon: const Icon(Icons.lock_clock_rounded, size: 20),
                    suffixIcon: IconButton(
                      icon: Icon(_obscureConfirm ? Icons.visibility_off : Icons.visibility, size: 18),
                      onPressed: () => setState(() => _obscureConfirm = !_obscureConfirm),
                    ),
                  ),
                  validator: (val) {
                    if (val == null || val.isEmpty) {
                      return widget.loc.isAr ? 'يرجى تأكيد كلمة المرور' : 'Please confirm password';
                    }
                    return null;
                  },
                ),
                const SizedBox(height: 18),

                ElevatedButton(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: AppTheme.primary,
                    foregroundColor: Colors.white,
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    padding: const EdgeInsets.symmetric(vertical: 13),
                  ),
                  onPressed: _isSubmitting ? null : _submit,
                  child: _isSubmitting
                      ? const SizedBox(
                          width: 20,
                          height: 20,
                          child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2),
                        )
                      : Text(
                          widget.loc.get('supervisor_save_changes'),
                          style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
                        ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
