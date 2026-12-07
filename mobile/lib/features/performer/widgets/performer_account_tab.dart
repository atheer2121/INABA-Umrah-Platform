import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/router/app_router.dart';
import '../../../core/auth/auth_state.dart';
import '../../../core/config/api_config.dart';
import '../../../core/errors/exceptions.dart';
import '../../../core/models/user_model.dart';
import '../../../core/utils/avatar_picker_helper.dart';
import '../../../core/widgets/role_selector_dialog.dart';
import '../models/performer_achievements_model.dart';
import '../models/performer_dashboard_model.dart';
import '../screens/performer_achievements_screen.dart';
import '../services/performer_service.dart';
import '../../public/screens/about_screen.dart';
import '../../public/screens/privacy_screen.dart';
import '../../public/screens/terms_screen.dart';
import '../../requester/screens/requester_support_screen.dart';

/// Tab 4: Performer Account, Professional Profile, Achievements & Settings (Phase 5)
///
/// Features:
/// - Server-authoritative Performer Identity & Qualification Card with approval badge
/// - Real authenticated profile image with upload/remove via AvatarPickerHelper & AuthState sync
/// - Real 4 KPI Performance Statistics (Completed Umrahs, Completed Stages, Verified Evidences, Issued Certificates)
/// - Completed Umrah History with real request numbers, beneficiary names, dates, and certificate status
/// - Official Professional Details (National ID, Experience Years, Emergency Phone, Availability)
/// - Profile Management: Edit editable information (name, email, phone) & Change Password
/// - App Settings: Real-time Language switcher (AR, EN, UR, ID) and Theme switcher (System, Light, Dark)
/// - Support & Information: Help Center, Terms & Sharia Guidelines, Privacy Policy, About INABA
/// - Multi-role workspace switcher & secure logout with confirmation
class PerformerAccountTab extends StatefulWidget {
  final ValueChanged<int>? onNavigateToTab;

  const PerformerAccountTab({
    super.key,
    this.onNavigateToTab,
  });

  @override
  State<PerformerAccountTab> createState() => _PerformerAccountTabState();
}

class _PerformerAccountTabState extends State<PerformerAccountTab> {
  final PerformerService _performerService = PerformerService();
  final AuthState _authState = AuthState();

  bool _isLoading = true;
  bool _isUploadingAvatar = false;
  String? _errorMessage;

  PerformerDashboardModel? _dashboard;
  PerformerAchievementsPageModel? _achievements;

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

  /// Concurrently loads authoritative dashboard profile & achievements data
  Future<void> _loadData() async {
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final results = await Future.wait([
        _performerService.getDashboard(),
        _performerService.getAchievements(page: 1, perPage: 10),
      ]);

      if (!mounted) return;
      setState(() {
        _dashboard = results[0] as PerformerDashboardModel;
        _achievements = results[1] as PerformerAchievementsPageModel;
        _isLoading = false;
        _errorMessage = null;
      });
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _isLoading = false;
        _errorMessage = e.message;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _isLoading = false;
        _errorMessage = 'حدث خطأ أثناء تحميل بيانات الحساب والإنجازات.';
      });
    }
  }

  /// Pull to refresh handler
  Future<void> _handleRefresh() async {
    try {
      final results = await Future.wait([
        _performerService.getDashboard(),
        _performerService.getAchievements(page: 1, perPage: 10),
        _authState.refreshCurrentUser(),
      ]);

      if (!mounted) return;
      setState(() {
        _dashboard = results[0] as PerformerDashboardModel;
        _achievements = results[1] as PerformerAchievementsPageModel;
        _errorMessage = null;
      });
    } catch (_) {
      // Best-effort silent refresh
    }
  }

  /// Handles avatar selection, upload, and removal with AuthState synchronization
  Future<void> _handlePickAvatar(BuildContext context, AppLocalizations loc, UserModel user) async {
    if (_isUploadingAvatar) return;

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
      if (isSuccess) {
        _handleRefresh();
      }
      final msg = res['message']?.toString() ??
          (isSuccess
              ? (loc.isAr ? 'تم حذف الصورة الشخصية بنجاح' : 'Profile photo removed')
              : (loc.isAr ? 'تعذر حذف الصورة الشخصية' : 'Failed to remove photo'));

      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(msg),
          backgroundColor: isSuccess ? const Color(0xFF0E4D34) : Colors.red,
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
    if (isSuccess) {
      _handleRefresh();
    }
    final msg = res['message']?.toString() ??
        (isSuccess
            ? (loc.isAr ? 'تم تحديث الصورة الشخصية بنجاح' : 'Profile photo updated')
            : (loc.isAr ? 'تعذر رفع الصورة الشخصية' : 'Failed to upload photo'));

    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(msg),
        backgroundColor: isSuccess ? const Color(0xFF0E4D34) : Colors.red,
        duration: const Duration(seconds: 3),
      ),
    );
  }

  /// Opens the interactive Edit Profile modal
  void _showEditProfileSheet(BuildContext context, AppLocalizations loc, UserModel user) {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => _PerformerEditProfileSheet(
        loc: loc,
        user: user,
        onProfileUpdated: () {
          _handleRefresh();
        },
      ),
    );
  }

  /// Opens the interactive Change Password modal
  void _showChangePasswordSheet(BuildContext context, AppLocalizations loc) {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => _PerformerChangePasswordSheet(loc: loc),
    );
  }

  /// Displays official certificate details dialog with website certificate link
  void _showCertificateDialog(
    BuildContext context,
    AppLocalizations loc,
    CompletedUmrahHistoryItemModel item,
  ) {
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;
    final isDark = theme.brightness == Brightness.dark;

    final certUrl = item.certificateUrl ?? ApiConfig.getCertificateWebUrl(item.requestId);

    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        backgroundColor: isDark ? const Color(0xFF14241C) : Colors.white,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
        titlePadding: const EdgeInsets.fromLTRB(20, 20, 20, 8),
        contentPadding: const EdgeInsets.symmetric(horizontal: 20, vertical: 12),
        actionsPadding: const EdgeInsets.fromLTRB(20, 0, 20, 16),
        title: Row(
          children: [
            Container(
              padding: const EdgeInsets.all(8),
              decoration: BoxDecoration(
                color: const Color(0xFFD4AF37).withValues(alpha: 0.15),
                shape: BoxShape.circle,
              ),
              child: const Icon(
                Icons.workspace_premium_rounded,
                color: Color(0xFFD4AF37),
                size: 24,
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Text(
                loc.get('perf_history_view_cert'),
                style: TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.bold,
                  color: isDark ? Colors.white : const Color(0xFF07291B),
                ),
              ),
            ),
          ],
        ),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            _buildDialogDetailRow(
              loc.get('perf_lbl_request'),
              item.requestNumber,
              colorScheme,
            ),
            const SizedBox(height: 8),
            _buildDialogDetailRow(
              loc.get('perf_lbl_beneficiary'),
              item.beneficiaryName,
              colorScheme,
            ),
            const SizedBox(height: 8),
            _buildDialogDetailRow(
              loc.get('perf_history_completed_on'),
              item.completedDate.isNotEmpty ? item.completedDate : '—',
              colorScheme,
            ),
            if (item.certificateNumber != null && item.certificateNumber!.isNotEmpty) ...[
              const SizedBox(height: 8),
              _buildDialogDetailRow(
                loc.isAr ? 'رقم الشهادة' : 'Certificate No.',
                item.certificateNumber!,
                colorScheme,
                highlight: true,
              ),
            ],
            const SizedBox(height: 14),
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: const Color(0xFF0E4D34).withValues(alpha: 0.08),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: const Color(0xFF0E4D34).withValues(alpha: 0.2)),
              ),
              child: Row(
                children: [
                  const Icon(Icons.verified_rounded, color: Color(0xFF0E4D34), size: 18),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      loc.isAr
                          ? 'الشهادة معتمدة رقمياً ومسجلة في النظام وموثقة بسجل الإثباتات الميدانية.'
                          : 'The certificate is digitally verified and recorded with field proofs.',
                      style: const TextStyle(fontSize: 11.5, color: Color(0xFF0E4D34), height: 1.4),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(),
            child: Text(loc.get('btn_cancel')),
          ),
          ElevatedButton.icon(
            onPressed: () {
              Navigator.of(ctx).pop();
              ScaffoldMessenger.of(context).showSnackBar(
                SnackBar(
                  content: Text(
                    loc.isAr
                        ? 'رابط عرض الشهادة: $certUrl'
                        : 'Certificate link: $certUrl',
                  ),
                  duration: const Duration(seconds: 4),
                  backgroundColor: const Color(0xFF0E4D34),
                ),
              );
            },
            icon: const Icon(Icons.open_in_new_rounded, size: 16),
            label: Text(loc.get('perf_history_view_cert')),
            style: ElevatedButton.styleFrom(
              backgroundColor: const Color(0xFF0E4D34),
              foregroundColor: Colors.white,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildDialogDetailRow(
    String label,
    String value,
    ColorScheme colorScheme, {
    bool highlight = false,
  }) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Text(
          label,
          style: TextStyle(
            fontSize: 12.5,
            color: colorScheme.onSurfaceVariant,
          ),
        ),
        Text(
          value,
          style: TextStyle(
            fontSize: 13,
            fontWeight: highlight ? FontWeight.bold : FontWeight.w600,
            color: highlight ? const Color(0xFFD4AF37) : colorScheme.onSurface,
          ),
        ),
      ],
    );
  }


  /// Handles secure logout with confirmation dialog
  Future<void> _handleLogout(BuildContext context, AppLocalizations loc) async {
    if (_authState.isLoggingOut) return;

    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(loc.get('logout_confirm_title')),
        content: Text(loc.get('logout_confirm_desc')),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(false),
            child: Text(loc.get('btn_cancel')),
          ),
          ElevatedButton(
            onPressed: () => Navigator.of(ctx).pop(true),
            style: ElevatedButton.styleFrom(
              backgroundColor: Theme.of(ctx).colorScheme.error,
              foregroundColor: Theme.of(ctx).colorScheme.onError,
            ),
            child: Text(loc.get('nav_logout')),
          ),
        ],
      ),
    );

    if (confirm == true) {
      await _authState.logout();
      if (context.mounted) {
        Navigator.of(context).pushNamedAndRemoveUntil(AppRoutes.login, (r) => false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;
    final isDark = theme.brightness == Brightness.dark;
    final user = _authState.currentUser;

    if (user == null) {
      return Center(
        child: Text(loc.get('state_error')),
      );
    }

    final profile = _dashboard?.profile;
    final hasMultipleRoles = user.hasMultipleMobileRoles;

    return RefreshIndicator(
      onRefresh: _handleRefresh,
      color: const Color(0xFF0E4D34),
      child: SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // -------------------------------------------------------------
            // SECTION 1: IDENTITY & QUALIFICATION HERO CARD
            // -------------------------------------------------------------
            _buildIdentityCard(context, loc, user, profile, isDark, colorScheme),
            const SizedBox(height: 14),

            // Error banner if initial fetch failed
            if (_errorMessage != null) ...[
              Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: Colors.red.withValues(alpha: 0.08),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: Colors.red.withValues(alpha: 0.3)),
                ),
                child: Row(
                  children: [
                    const Icon(Icons.error_outline_rounded, color: Colors.red, size: 20),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        _errorMessage!,
                        style: const TextStyle(fontSize: 12, color: Colors.red),
                      ),
                    ),
                    TextButton(
                      onPressed: _loadData,
                      child: Text(loc.isAr ? 'إعادة المحاولة' : 'Retry'),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 14),
            ],

            // -------------------------------------------------------------
            // SECTION 2: REAL PERFORMANCE METRICS & ACHIEVEMENTS (4 CARDS)
            // -------------------------------------------------------------
            _buildAchievementsSection(context, loc, isDark, colorScheme),
            const SizedBox(height: 14),

            // -------------------------------------------------------------
            // SECTION 3: COMPLETED UMRAH HISTORY & CERTIFICATES
            // -------------------------------------------------------------
            _buildCompletedHistorySection(context, loc, isDark, colorScheme),
            const SizedBox(height: 14),

            // -------------------------------------------------------------
            // SECTION 4: PROFESSIONAL CREDENTIALS & DETAILS CARD
            // -------------------------------------------------------------
            _buildProfessionalDetailsCard(
              context,
              loc,
              user,
              profile,
              hasMultipleRoles,
              isDark,
              colorScheme,
            ),
            const SizedBox(height: 14),

            // -------------------------------------------------------------
            // SECTION 5: SUPPORT, LEGAL & ABOUT
            // -------------------------------------------------------------
            _buildSupportCard(context, loc, isDark, colorScheme),
            const SizedBox(height: 18),

            // -------------------------------------------------------------
            // SECTION 6: LOGOUT & VERSION FOOTER
            // -------------------------------------------------------------
            OutlinedButton.icon(
              onPressed: () => _handleLogout(context, loc),
              icon: const Icon(Icons.logout_rounded, size: 18),
              label: Text(loc.get('nav_logout')),
              style: OutlinedButton.styleFrom(
                foregroundColor: colorScheme.error,
                side: BorderSide(color: colorScheme.error.withValues(alpha: 0.5)),
                padding: const EdgeInsets.symmetric(vertical: 13),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
              ),
            ),
            const SizedBox(height: 12),
            Center(
              child: Text(
                loc.get('about_app_version'),
                style: TextStyle(
                  fontSize: 11,
                  color: colorScheme.onSurfaceVariant.withValues(alpha: 0.7),
                ),
              ),
            ),
            const SizedBox(height: 16),
          ],
        ),
      ),
    );
  }

  // =========================================================================
  // SUB-BUILDERS
  // =========================================================================

  /// 1. Premium Performer Identity Hero Card
  Widget _buildIdentityCard(
    BuildContext context,
    AppLocalizations loc,
    UserModel user,
    PerformerProfileModel? profile,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    final isApproved = profile?.isApproved ?? true;
    final isUnderReview = profile?.isUnderReview ?? false;
    final isSuspended = profile?.isSuspended ?? false;
    final isRejected = profile?.isRejected ?? false;
    final isAvailable = profile?.isAvailable ?? true;

    // Status badge configuration
    Color statusBg;
    Color statusFg;
    IconData statusIcon;
    String statusText;

    if (isApproved) {
      statusBg = const Color(0xFF0E4D34).withValues(alpha: 0.12);
      statusFg = const Color(0xFF0E4D34);
      statusIcon = Icons.verified_user_rounded;
      statusText = loc.get('perf_status_approved');
    } else if (isUnderReview) {
      statusBg = Colors.amber.withValues(alpha: 0.15);
      statusFg = Colors.amber.shade900;
      statusIcon = Icons.pending_actions_rounded;
      statusText = loc.get('perf_status_under_review');
    } else if (isSuspended) {
      statusBg = Colors.orange.withValues(alpha: 0.15);
      statusFg = Colors.orange.shade900;
      statusIcon = Icons.pause_circle_outline_rounded;
      statusText = loc.get('perf_status_suspended');
    } else if (isRejected) {
      statusBg = Colors.red.withValues(alpha: 0.12);
      statusFg = Colors.red.shade800;
      statusIcon = Icons.cancel_outlined;
      statusText = loc.get('perf_status_rejected');
    } else {
      statusBg = colorScheme.primary.withValues(alpha: 0.1);
      statusFg = colorScheme.primary;
      statusIcon = Icons.check_circle_outline_rounded;
      statusText = loc.get('role_performer');
    }

    return Container(
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF14241C) : Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(
          color: isDark
              ? const Color(0xFF0E4D34).withValues(alpha: 0.35)
              : const Color(0xFFD4AF37).withValues(alpha: 0.35),
          width: 1.2,
        ),
        boxShadow: [
          BoxShadow(
            color: isDark
                ? Colors.black.withValues(alpha: 0.2)
                : const Color(0xFF0E4D34).withValues(alpha: 0.05),
            blurRadius: 10,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Top Row: Avatar with Camera + Name & Role Badge
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Avatar with camera icon overlay
              Stack(
                clipBehavior: Clip.none,
                children: [
                  Container(
                    width: 64,
                    height: 64,
                    decoration: BoxDecoration(
                      shape: BoxShape.circle,
                      border: Border.all(
                        color: const Color(0xFFD4AF37),
                        width: 2,
                      ),
                      boxShadow: [
                        BoxShadow(
                          color: const Color(0xFF0E4D34).withValues(alpha: 0.12),
                          blurRadius: 6,
                          offset: const Offset(0, 2),
                        ),
                      ],
                    ),
                    child: ClipOval(
                      child: _isUploadingAvatar
                          ? const Center(
                              child: SizedBox(
                                width: 22,
                                height: 22,
                                child: CircularProgressIndicator(
                                  strokeWidth: 2,
                                  color: Color(0xFF0E4D34),
                                ),
                              ),
                            )
                          : ListenableBuilder(
                              listenable: _authState,
                              builder: (context, _) {
                                final liveUser = _authState.currentUser ?? user;
                                final liveAvatarUrl = liveUser.resolvedAvatarUrl ??
                                    ApiConfig.resolveAssetUrl(profile?.avatarUrl ?? profile?.profileImagePath);
                                if (liveAvatarUrl != null && liveAvatarUrl.isNotEmpty) {
                                  return Image.network(
                                    liveAvatarUrl,
                                    fit: BoxFit.cover,
                                    width: 64,
                                    height: 64,
                                    errorBuilder: (context, error, stackTrace) =>
                                        _buildInitialsAvatar(liveUser, colorScheme),
                                  );
                                }
                                return _buildInitialsAvatar(liveUser, colorScheme);
                              },
                            ),
                    ),
                  ),
                  PositionToCamera(
                    onTap: () => _handlePickAvatar(context, loc, user),
                    tooltip: loc.get('perf_change_avatar_tooltip'),
                  ),
                ],
              ),
              const SizedBox(width: 14),

              // Name, Performer Title & Approval Status Badge
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      user.fullName.isNotEmpty ? user.fullName : '—',
                      style: TextStyle(
                        fontSize: 16.5,
                        fontWeight: FontWeight.bold,
                        color: isDark ? Colors.white : const Color(0xFF07291B),
                        height: 1.25,
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                    const SizedBox(height: 4),

                    // Role Badge
                    Row(
                      children: [
                        const Icon(
                          Icons.verified_rounded,
                          size: 14,
                          color: Color(0xFFD4AF37),
                        ),
                        const SizedBox(width: 4),
                        Flexible(
                          child: Text(
                            loc.get('perf_role_badge'),
                            style: const TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.w600,
                              color: Color(0xFFD4AF37),
                            ),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 6),

                    // Server Qualification Badge
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3.5),
                      decoration: BoxDecoration(
                        color: statusBg,
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Icon(statusIcon, size: 13, color: statusFg),
                          const SizedBox(width: 5),
                          Flexible(
                            child: Text(
                              statusText,
                              style: TextStyle(
                                fontSize: 11,
                                fontWeight: FontWeight.bold,
                                color: statusFg,
                              ),
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),
          const Divider(height: 1),
          const SizedBox(height: 12),

          // Bottom Bar: Availability Status + Quick Profile Actions (Resilient against i18n RenderFlex overflow)
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              // Availability Indicator
              Expanded(
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Container(
                      width: 9,
                      height: 9,
                      decoration: BoxDecoration(
                        shape: BoxShape.circle,
                        color: isAvailable ? const Color(0xFF10B981) : Colors.amber.shade700,
                      ),
                    ),
                    const SizedBox(width: 6),
                    Flexible(
                      child: Text(
                        isAvailable ? loc.get('perf_avail_ready') : loc.get('perf_avail_busy'),
                        style: TextStyle(
                          fontSize: 11.5,
                          fontWeight: FontWeight.w600,
                          color: isAvailable ? const Color(0xFF10B981) : Colors.amber.shade800,
                        ),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 8),

              // Action Buttons: Edit Profile & Change Password
              Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  TextButton.icon(
                    onPressed: () => _showEditProfileSheet(context, loc, user),
                    icon: const Icon(Icons.edit_outlined, size: 14),
                    label: Text(
                      loc.get('perf_edit_profile_btn'),
                      style: const TextStyle(fontSize: 11.5),
                    ),
                    style: TextButton.styleFrom(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                      visualDensity: VisualDensity.compact,
                    ),
                  ),
                  const SizedBox(width: 4),
                  IconButton(
                    onPressed: () => _showChangePasswordSheet(context, loc),
                    icon: const Icon(Icons.lock_reset_rounded, size: 18),
                    tooltip: loc.get('perf_change_password_btn'),
                    visualDensity: VisualDensity.compact,
                  ),
                ],
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildInitialsAvatar(UserModel user, ColorScheme colorScheme) {
    return Container(
      color: const Color(0xFF0E4D34).withValues(alpha: 0.1),
      child: Center(
        child: Text(
          user.fullName.isNotEmpty ? user.fullName.characters.first.toUpperCase() : 'م',
          style: const TextStyle(
            fontSize: 24,
            fontWeight: FontWeight.bold,
            color: Color(0xFF0E4D34),
          ),
        ),
      ),
    );
  }

  /// 2. Real Performance Metrics & Achievements Section (4 KPI Cards)
  Widget _buildAchievementsSection(
    BuildContext context,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    final metrics = _achievements?.metrics;
    final completedCount = metrics?.completedUmrahs ?? _dashboard?.metrics.completed ?? 0;
    final stepsCount = metrics?.completedSteps ?? 0;
    final evidenceCount = metrics?.verifiedEvidences ?? 0;
    final certsCount = metrics?.certificatesIssued ?? 0;

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF14241C) : Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: colorScheme.outlineVariant),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(Icons.emoji_events_rounded, color: Color(0xFFD4AF37), size: 20),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  loc.get('perf_achievements_heading'),
                  style: TextStyle(
                    fontSize: 14.5,
                    fontWeight: FontWeight.bold,
                    color: isDark ? Colors.white : const Color(0xFF07291B),
                  ),
                ),
              ),
              InkWell(
                onTap: () {
                  Navigator.of(context).push(
                    MaterialPageRoute(
                      builder: (_) => const PerformerAchievementsScreen(),
                    ),
                  );
                },
                borderRadius: BorderRadius.circular(8),
                child: Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 4),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Text(
                        loc.isAr ? 'عرض السجل' : 'View History',
                        style: TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
                          color: colorScheme.primary,
                        ),
                      ),
                      const SizedBox(width: 3),
                      Icon(Icons.arrow_forward_ios_rounded, size: 10, color: colorScheme.primary),
                    ],
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),

          // 2x2 Responsive KPI Grid
          Row(
            children: [
              Expanded(
                child: _buildMetricItem(
                  title: loc.get('perf_metric_completed_umrahs'),
                  value: completedCount.toString(),
                  icon: Icons.mosque_rounded,
                  accentColor: const Color(0xFF0E4D34),
                  isDark: isDark,
                  colorScheme: colorScheme,
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: _buildMetricItem(
                  title: loc.get('perf_metric_completed_stages'),
                  value: stepsCount.toString(),
                  icon: Icons.done_all_rounded,
                  accentColor: const Color(0xFF2563EB),
                  isDark: isDark,
                  colorScheme: colorScheme,
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Row(
            children: [
              Expanded(
                child: _buildMetricItem(
                  title: loc.get('perf_metric_verified_evidence'),
                  value: evidenceCount.toString(),
                  icon: Icons.verified_rounded,
                  accentColor: const Color(0xFF059669),
                  isDark: isDark,
                  colorScheme: colorScheme,
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: _buildMetricItem(
                  title: loc.get('perf_metric_certificates'),
                  value: certsCount.toString(),
                  icon: Icons.workspace_premium_rounded,
                  accentColor: const Color(0xFFD4AF37),
                  isDark: isDark,
                  colorScheme: colorScheme,
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildMetricItem({
    required String title,
    required String value,
    required IconData icon,
    required Color accentColor,
    required bool isDark,
    required ColorScheme colorScheme,
  }) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF0B1712) : const Color(0xFFF9FAFB),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: colorScheme.outlineVariant.withValues(alpha: 0.6)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Icon(icon, size: 20, color: accentColor),
              _isLoading
                  ? const SizedBox(
                      width: 14,
                      height: 14,
                      child: CircularProgressIndicator(strokeWidth: 1.8),
                    )
                  : Text(
                      value,
                      style: TextStyle(
                        fontSize: 20,
                        fontWeight: FontWeight.bold,
                        color: accentColor,
                      ),
                    ),
            ],
          ),
          const SizedBox(height: 6),
          Text(
            title,
            style: TextStyle(
              fontSize: 11.5,
              fontWeight: FontWeight.w600,
              color: colorScheme.onSurfaceVariant,
            ),
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
          ),
        ],
      ),
    );
  }

  /// 3. Completed Umrah History Section
  Widget _buildCompletedHistorySection(
    BuildContext context,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    final historyItems = _achievements?.historyItems ?? [];

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF14241C) : Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: colorScheme.outlineVariant),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Row(
                children: [
                  const Icon(Icons.history_edu_rounded, color: Color(0xFF0E4D34), size: 20),
                  const SizedBox(width: 8),
                  Text(
                    loc.get('perf_history_title'),
                    style: TextStyle(
                      fontSize: 14.5,
                      fontWeight: FontWeight.bold,
                      color: isDark ? Colors.white : const Color(0xFF07291B),
                    ),
                  ),
                ],
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                decoration: BoxDecoration(
                  color: const Color(0xFF0E4D34).withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Text(
                  '${_achievements?.total ?? historyItems.length}',
                  style: const TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.bold,
                    color: Color(0xFF0E4D34),
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),

          if (_isLoading)
            const Center(
              child: Padding(
                padding: EdgeInsets.symmetric(vertical: 24),
                child: CircularProgressIndicator(),
              ),
            )
          else if (historyItems.isEmpty)
            Container(
              padding: const EdgeInsets.symmetric(vertical: 20, horizontal: 16),
              alignment: Alignment.center,
              child: Column(
                children: [
                  Icon(
                    Icons.history_toggle_off_rounded,
                    size: 40,
                    color: colorScheme.onSurfaceVariant.withValues(alpha: 0.4),
                  ),
                  const SizedBox(height: 8),
                  Text(
                    loc.get('perf_history_empty'),
                    style: TextStyle(
                      fontSize: 12.5,
                      color: colorScheme.onSurfaceVariant,
                    ),
                    textAlign: TextAlign.center,
                  ),
                ],
              ),
            )
          else ...[
            ListView.separated(
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              itemCount: historyItems.take(3).length,
              separatorBuilder: (context, index) => const SizedBox(height: 10),
              itemBuilder: (ctx, index) {
                final item = historyItems[index];
                return _buildHistoryCardItem(ctx, loc, item, isDark, colorScheme);
              },
            ),
            const SizedBox(height: 12),
            SizedBox(
              width: double.infinity,
              child: OutlinedButton.icon(
                onPressed: () {
                  Navigator.of(context).push(
                    MaterialPageRoute(
                      builder: (_) => const PerformerAchievementsScreen(),
                    ),
                  );
                },
                icon: const Icon(Icons.workspace_premium_outlined, size: 16),
                label: Text(
                  loc.isAr
                      ? 'عرض كافة الإنجازات والشهادات (${_achievements?.total ?? historyItems.length})'
                      : 'View All Achievements & Certificates (${_achievements?.total ?? historyItems.length})',
                  style: const TextStyle(fontSize: 12.5),
                ),
                style: OutlinedButton.styleFrom(
                  foregroundColor: colorScheme.primary,
                  side: BorderSide(color: colorScheme.primary.withValues(alpha: 0.5)),
                  padding: const EdgeInsets.symmetric(vertical: 10),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildHistoryCardItem(
    BuildContext context,
    AppLocalizations loc,
    CompletedUmrahHistoryItemModel item,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF0B1712) : const Color(0xFFF9FAFB),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: colorScheme.outlineVariant.withValues(alpha: 0.6)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Row 1: Request Number & Date
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2.5),
                decoration: BoxDecoration(
                  color: const Color(0xFF0E4D34).withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(6),
                ),
                child: Text(
                  item.requestNumber.isNotEmpty ? item.requestNumber : 'REQ-—',
                  style: const TextStyle(
                    fontSize: 11.5,
                    fontWeight: FontWeight.bold,
                    color: Color(0xFF0E4D34),
                  ),
                ),
              ),
              if (item.completedDate.isNotEmpty)
                Text(
                  item.completedDate,
                  style: TextStyle(
                    fontSize: 11,
                    color: colorScheme.onSurfaceVariant,
                  ),
                ),
            ],
          ),
          const SizedBox(height: 8),

          // Row 2: Beneficiary Name
          Row(
            children: [
              const Icon(Icons.person_outline_rounded, size: 16, color: Color(0xFF0E4D34)),
              const SizedBox(width: 6),
              Expanded(
                child: Text(
                  '${loc.get('perf_lbl_beneficiary')}: ${item.beneficiaryName}',
                  style: TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w600,
                    color: isDark ? Colors.white : const Color(0xFF07291B),
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),

          // Row 3: Certificate Status & View Action
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                  color: item.hasCertificate
                      ? const Color(0xFF0E4D34).withValues(alpha: 0.1)
                      : Colors.grey.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(
                      item.hasCertificate ? Icons.verified_rounded : Icons.pending_outlined,
                      size: 13,
                      color: item.hasCertificate ? const Color(0xFF0E4D34) : Colors.grey.shade700,
                    ),
                    const SizedBox(width: 5),
                    Text(
                      item.hasCertificate
                          ? loc.get('perf_history_cert_issued')
                          : loc.get('perf_history_cert_pending'),
                      style: TextStyle(
                        fontSize: 11,
                        fontWeight: FontWeight.bold,
                        color: item.hasCertificate ? const Color(0xFF0E4D34) : Colors.grey.shade700,
                      ),
                    ),
                  ],
                ),
              ),
              if (item.hasCertificate)
                TextButton.icon(
                  onPressed: () => _showCertificateDialog(context, loc, item),
                  icon: const Icon(Icons.visibility_outlined, size: 14),
                  label: Text(
                    loc.get('perf_history_view_cert'),
                    style: const TextStyle(fontSize: 11.5),
                  ),
                  style: TextButton.styleFrom(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                    visualDensity: VisualDensity.compact,
                  ),
                ),
            ],
          ),
        ],
      ),
    );
  }

  /// 4. Professional Credentials & Details Card
  Widget _buildProfessionalDetailsCard(
    BuildContext context,
    AppLocalizations loc,
    UserModel user,
    PerformerProfileModel? profile,
    bool hasMultipleRoles,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    final expYears = profile?.experienceYears ?? 0;
    final expText = expYears > 0
        ? '$expYears ${loc.get('perf_experience_years_unit')}'
        : loc.get('perf_not_specified');

    final emergencyPhone = (profile?.emergencyPhone != null && profile!.emergencyPhone!.isNotEmpty)
        ? profile.emergencyPhone!
        : loc.get('perf_not_specified');

    final identityNumber = user.identityNumber.isNotEmpty
        ? user.identityNumber
        : (profile?.identityNumber ?? loc.get('perf_not_specified'));

    final countryCode = user.identityIssuingCountryCode.isNotEmpty
        ? user.identityIssuingCountryCode
        : (profile?.identityIssuingCountryCode ?? 'SAU');

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF14241C) : Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: colorScheme.outlineVariant),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(Icons.badge_outlined, color: Color(0xFF0E4D34), size: 20),
              const SizedBox(width: 8),
              Text(
                loc.get('perf_prof_details_title'),
                style: TextStyle(
                  fontSize: 14.5,
                  fontWeight: FontWeight.bold,
                  color: isDark ? Colors.white : const Color(0xFF07291B),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          const Divider(height: 1),
          const SizedBox(height: 8),

          _buildProfileInfoRow(
            icon: Icons.email_outlined,
            label: loc.get('auth_email_label'),
            value: user.email,
            colorScheme: colorScheme,
          ),
          _buildProfileInfoRow(
            icon: Icons.phone_outlined,
            label: loc.get('auth_phone_label'),
            value: user.phoneNumber,
            colorScheme: colorScheme,
          ),
          _buildProfileInfoRow(
            icon: Icons.credit_card_rounded,
            label: loc.get('perf_identity_label'),
            value: '$identityNumber ($countryCode)',
            colorScheme: colorScheme,
          ),
          _buildProfileInfoRow(
            icon: Icons.work_history_outlined,
            label: loc.get('perf_experience_label'),
            value: expText,
            colorScheme: colorScheme,
          ),
          _buildProfileInfoRow(
            icon: Icons.contact_phone_outlined,
            label: loc.get('perf_emergency_contact_label'),
            value: emergencyPhone,
            colorScheme: colorScheme,
          ),
          _buildProfileInfoRow(
            icon: Icons.check_circle_outline_rounded,
            label: loc.get('perf_account_status'),
            value: loc.get('status_active'),
            colorScheme: colorScheme,
            isLast: !hasMultipleRoles,
          ),
          if (hasMultipleRoles) ...[
            const SizedBox(height: 10),
            const Divider(height: 1),
            const SizedBox(height: 8),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Row(
                  children: [
                    const Icon(Icons.swap_horiz_rounded, size: 18, color: Color(0xFFD4AF37)),
                    const SizedBox(width: 8),
                    Text(
                      loc.get('role_switch_role'),
                      style: TextStyle(
                        fontSize: 12.5,
                        fontWeight: FontWeight.w600,
                        color: colorScheme.onSurface,
                      ),
                    ),
                  ],
                ),
                TextButton.icon(
                  onPressed: () => RoleSelectorDialog.show(context),
                  icon: const Icon(Icons.swap_horiz, size: 16),
                  label: Text(loc.get('role_switch')),
                  style: TextButton.styleFrom(
                    visualDensity: VisualDensity.compact,
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                  ),
                ),
              ],
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildProfileInfoRow({
    required IconData icon,
    required String label,
    required String value,
    required ColorScheme colorScheme,
    bool isLast = false,
  }) {
    return Padding(
      padding: EdgeInsets.only(bottom: isLast ? 0 : 9, top: 4),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, size: 16, color: colorScheme.onSurfaceVariant),
          const SizedBox(width: 8),
          SizedBox(
            width: 135,
            child: Text(
              label,
              style: TextStyle(
                fontSize: 12,
                color: colorScheme.onSurfaceVariant,
              ),
            ),
          ),
          Expanded(
            child: Text(
              value,
              style: TextStyle(
                fontSize: 12.5,
                fontWeight: FontWeight.w600,
                color: colorScheme.onSurface,
              ),
              textAlign: TextAlign.end,
              overflow: TextOverflow.ellipsis,
            ),
          ),
        ],
      ),
    );
  }

  /// 5. Support, Legal & About Section
  Widget _buildSupportCard(
    BuildContext context,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF14241C) : Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: colorScheme.outlineVariant),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(Icons.support_agent_rounded, color: Color(0xFF0E4D34), size: 20),
              const SizedBox(width: 8),
              Text(
                loc.get('perf_support_heading'),
                style: TextStyle(
                  fontSize: 14.5,
                  fontWeight: FontWeight.bold,
                  color: isDark ? Colors.white : const Color(0xFF07291B),
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          const Divider(height: 1),
          const SizedBox(height: 6),

          // Help & Technical Support
          _buildSupportRow(
            icon: Icons.help_outline_rounded,
            title: loc.get('perf_help_support_title'),
            subtitle: loc.get('perf_help_support_sub'),
            onTap: () {
              Navigator.of(context).push(
                MaterialPageRoute(builder: (_) => const RequesterSupportScreen()),
              );
            },
            colorScheme: colorScheme,
          ),

          // Terms & Sharia Guidelines
          _buildSupportRow(
            icon: Icons.gavel_rounded,
            title: loc.get('perf_terms_title'),
            subtitle: loc.get('perf_terms_sub'),
            onTap: () {
              Navigator.of(context).push(
                MaterialPageRoute(builder: (_) => const TermsScreen()),
              );
            },
            colorScheme: colorScheme,
          ),

          // Privacy Policy
          _buildSupportRow(
            icon: Icons.shield_outlined,
            title: loc.get('perf_privacy_title'),
            subtitle: loc.get('perf_privacy_sub'),
            onTap: () {
              Navigator.of(context).push(
                MaterialPageRoute(builder: (_) => const PrivacyScreen()),
              );
            },
            colorScheme: colorScheme,
          ),

          // About INABA
          _buildSupportRow(
            icon: Icons.info_outline_rounded,
            title: loc.get('perf_about_title'),
            subtitle: loc.get('perf_about_sub'),
            onTap: () {
              Navigator.of(context).push(
                MaterialPageRoute(builder: (_) => const AboutScreen()),
              );
            },
            colorScheme: colorScheme,
            isLast: true,
          ),
        ],
      ),
    );
  }

  Widget _buildSupportRow({
    required IconData icon,
    required String title,
    required String subtitle,
    required VoidCallback onTap,
    required ColorScheme colorScheme,
    bool isLast = false,
  }) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(12),
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 9, horizontal: 4),
        child: Row(
          children: [
            Container(
              padding: const EdgeInsets.all(7),
              decoration: BoxDecoration(
                color: const Color(0xFF0E4D34).withValues(alpha: 0.08),
                shape: BoxShape.circle,
              ),
              child: Icon(icon, size: 18, color: const Color(0xFF0E4D34)),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    title,
                    style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w600,
                      color: colorScheme.onSurface,
                    ),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    subtitle,
                    style: TextStyle(
                      fontSize: 11,
                      color: colorScheme.onSurfaceVariant,
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ],
              ),
            ),
            Icon(
              Icons.chevron_left_rounded,
              size: 20,
              color: colorScheme.onSurfaceVariant,
            ),
          ],
        ),
      ),
    );
  }
}

// ===========================================================================
// CAMERA POSITION BUTTON HELPER
// ===========================================================================

class PositionToCamera extends StatelessWidget {
  final VoidCallback onTap;
  final String tooltip;

  const PositionToCamera({
    super.key,
    required this.onTap,
    required this.tooltip,
  });

  @override
  Widget build(BuildContext context) {
    return Positioned(
      bottom: -2,
      left: -2,
      child: Tooltip(
        message: tooltip,
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(14),
          child: Container(
            padding: const EdgeInsets.all(5),
            decoration: BoxDecoration(
              color: const Color(0xFF0E4D34),
              shape: BoxShape.circle,
              border: Border.all(color: Colors.white, width: 1.5),
            ),
            child: const Icon(
              Icons.camera_alt_rounded,
              size: 13,
              color: Colors.white,
            ),
          ),
        ),
      ),
    );
  }
}

// ===========================================================================
// MODAL: EDIT BASIC PROFILE INFORMATION
// ===========================================================================

class _PerformerEditProfileSheet extends StatefulWidget {
  final AppLocalizations loc;
  final UserModel user;
  final VoidCallback onProfileUpdated;

  const _PerformerEditProfileSheet({
    required this.loc,
    required this.user,
    required this.onProfileUpdated,
  });

  @override
  State<_PerformerEditProfileSheet> createState() => _PerformerEditProfileSheetState();
}

class _PerformerEditProfileSheetState extends State<_PerformerEditProfileSheet> {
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
        _successMessage = result['message']?.toString() ?? widget.loc.get('perf_update_success');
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
          color: isDark ? const Color(0xFF14241C) : Colors.white,
          borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
        ),
        padding: const EdgeInsets.fromLTRB(20, 16, 20, 24),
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
                    color: Colors.grey.withValues(alpha: 0.3),
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ),
              const SizedBox(height: 16),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    widget.loc.get('perf_edit_dialog_title'),
                    style: TextStyle(
                      fontSize: 17,
                      fontWeight: FontWeight.bold,
                      color: isDark ? Colors.white : const Color(0xFF07291B),
                    ),
                  ),
                  IconButton(
                    onPressed: () => Navigator.of(context).pop(),
                    icon: const Icon(Icons.close_rounded),
                  ),
                ],
              ),
              const SizedBox(height: 12),

              if (_errorMessage != null) ...[
                Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: Colors.red.withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Text(
                    _errorMessage!,
                    style: const TextStyle(fontSize: 12, color: Colors.red),
                  ),
                ),
                const SizedBox(height: 10),
              ],

              if (_successMessage != null) ...[
                Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: const Color(0xFF0E4D34).withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Text(
                    _successMessage!,
                    style: const TextStyle(fontSize: 12, color: Color(0xFF0E4D34)),
                  ),
                ),
                const SizedBox(height: 10),
              ],

              // Full Name
              TextFormField(
                controller: _nameController,
                decoration: InputDecoration(
                  labelText: widget.loc.isAr ? 'الاسم الكامل' : 'Full Name',
                  prefixIcon: const Icon(Icons.person_outline_rounded, size: 20),
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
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
                  prefixIcon: const Icon(Icons.email_outlined, size: 20),
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                ),
                validator: (val) {
                  if (val == null || val.trim().isEmpty || !val.contains('@')) {
                    return widget.loc.isAr ? 'يرجى إدخال بريد إلكتروني صالح' : 'Please enter valid email';
                  }
                  return null;
                },
              ),
              const SizedBox(height: 12),

              // Phone Number
              TextFormField(
                controller: _phoneController,
                keyboardType: TextInputType.phone,
                decoration: InputDecoration(
                  labelText: widget.loc.get('auth_phone_label'),
                  prefixIcon: const Icon(Icons.phone_outlined, size: 20),
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                ),
                validator: (val) {
                  if (val == null || val.trim().isEmpty) {
                    return widget.loc.isAr ? 'يرجى إدخال رقم الهاتف' : 'Please enter phone number';
                  }
                  return null;
                },
              ),
              const SizedBox(height: 18),

              ElevatedButton(
                onPressed: _isSubmitting ? null : _submit,
                style: ElevatedButton.styleFrom(
                  backgroundColor: const Color(0xFF0E4D34),
                  foregroundColor: Colors.white,
                  padding: const EdgeInsets.symmetric(vertical: 13),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                ),
                child: _isSubmitting
                    ? const SizedBox(
                        width: 20,
                        height: 20,
                        child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                      )
                    : Text(
                        widget.loc.get('perf_save_changes_btn'),
                        style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14),
                      ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

// ===========================================================================
// MODAL: CHANGE PASSWORD
// ===========================================================================

class _PerformerChangePasswordSheet extends StatefulWidget {
  final AppLocalizations loc;

  const _PerformerChangePasswordSheet({required this.loc});

  @override
  State<_PerformerChangePasswordSheet> createState() => _PerformerChangePasswordSheetState();
}

class _PerformerChangePasswordSheetState extends State<_PerformerChangePasswordSheet> {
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
      setState(() => _errorMessage = widget.loc.get('perf_password_mismatch'));
      return;
    }

    if (newPass.length < 8) {
      setState(() => _errorMessage = widget.loc.get('perf_password_short'));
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
        _successMessage = result['message']?.toString() ?? widget.loc.get('perf_password_success');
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
          color: isDark ? const Color(0xFF14241C) : Colors.white,
          borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
        ),
        padding: const EdgeInsets.fromLTRB(20, 16, 20, 24),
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
                    color: Colors.grey.withValues(alpha: 0.3),
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ),
              const SizedBox(height: 16),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    widget.loc.get('perf_change_password_title'),
                    style: TextStyle(
                      fontSize: 17,
                      fontWeight: FontWeight.bold,
                      color: isDark ? Colors.white : const Color(0xFF07291B),
                    ),
                  ),
                  IconButton(
                    onPressed: () => Navigator.of(context).pop(),
                    icon: const Icon(Icons.close_rounded),
                  ),
                ],
              ),
              const SizedBox(height: 12),

              if (_errorMessage != null) ...[
                Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: Colors.red.withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Text(
                    _errorMessage!,
                    style: const TextStyle(fontSize: 12, color: Colors.red),
                  ),
                ),
                const SizedBox(height: 10),
              ],

              if (_successMessage != null) ...[
                Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: const Color(0xFF0E4D34).withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Text(
                    _successMessage!,
                    style: const TextStyle(fontSize: 12, color: Color(0xFF0E4D34)),
                  ),
                ),
                const SizedBox(height: 10),
              ],

              // Current Password
              TextFormField(
                controller: _currentPasswordController,
                obscureText: _obscureCurrent,
                decoration: InputDecoration(
                  labelText: widget.loc.get('perf_curr_password_label'),
                  prefixIcon: const Icon(Icons.lock_outline_rounded, size: 20),
                  suffixIcon: IconButton(
                    icon: Icon(_obscureCurrent ? Icons.visibility_off : Icons.visibility, size: 18),
                    onPressed: () => setState(() => _obscureCurrent = !_obscureCurrent),
                  ),
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                ),
                validator: (val) {
                  if (val == null || val.isEmpty) {
                    return widget.loc.isAr ? 'يرجى إدخال كلمة المرور الحالية' : 'Enter current password';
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
                  labelText: widget.loc.get('perf_new_password_label'),
                  prefixIcon: const Icon(Icons.vpn_key_outlined, size: 20),
                  suffixIcon: IconButton(
                    icon: Icon(_obscureNew ? Icons.visibility_off : Icons.visibility, size: 18),
                    onPressed: () => setState(() => _obscureNew = !_obscureNew),
                  ),
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                ),
                validator: (val) {
                  if (val == null || val.length < 8) {
                    return widget.loc.get('perf_password_short');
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
                  labelText: widget.loc.get('perf_confirm_password_label'),
                  prefixIcon: const Icon(Icons.check_circle_outline_rounded, size: 20),
                  suffixIcon: IconButton(
                    icon: Icon(_obscureConfirm ? Icons.visibility_off : Icons.visibility, size: 18),
                    onPressed: () => setState(() => _obscureConfirm = !_obscureConfirm),
                  ),
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                ),
                validator: (val) {
                  if (val != _newPasswordController.text) {
                    return widget.loc.get('perf_password_mismatch');
                  }
                  return null;
                },
              ),
              const SizedBox(height: 18),

              ElevatedButton(
                onPressed: _isSubmitting ? null : _submit,
                style: ElevatedButton.styleFrom(
                  backgroundColor: const Color(0xFF0E4D34),
                  foregroundColor: Colors.white,
                  padding: const EdgeInsets.symmetric(vertical: 13),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                ),
                child: _isSubmitting
                    ? const SizedBox(
                        width: 20,
                        height: 20,
                        child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                      )
                    : Text(
                        widget.loc.get('perf_save_changes_btn'),
                        style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14),
                      ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
