import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/router/app_router.dart';
import '../../../app/theme/theme_controller.dart';
import '../../../core/auth/auth_state.dart';
import '../../../core/models/user_model.dart';
import '../../public/screens/about_screen.dart';
import '../../public/screens/privacy_screen.dart';
import '../../public/screens/terms_screen.dart';
import '../widgets/requester_settings_group_card.dart';
import '../widgets/requester_settings_hero.dart';
import '../widgets/requester_settings_profile_card.dart';
import '../../../core/utils/avatar_picker_helper.dart';

/// Premium Requester Settings Screen (الإعدادات)
/// Sourced strictly from the approved visual reference and design system.
///
/// Features:
/// 1. Kaaba Hero with Deep Sanctuary Green overlay, Radiant Gold title, and white subtitle
/// 2. Overlapping Profile Summary Card with avatar on the start (physical right in RTL), user details center, edit button on end (physical left in RTL)
/// 3. Account Settings Section (Personal Info editor with real API integration, Password, Beneficiary Management, Address notice)
/// 4. Appearance & Language Section (Interactive dark mode switch, language dropdown)
/// 5. Notifications Section (Request, General, Email notifications with emerald switches)
/// 6. Support & Information Section (Help Center, Terms, Privacy, About)
/// 7. Logout Action Card (Soft pale-red surface, red text/icon, full session cleanup)
/// 8. Seamless integration into RequesterShellScreen and 5-tab emerald bottom nav (Index 4)
class RequesterAccountTab extends StatefulWidget {
  final ValueChanged<int>? onSelectTab;

  const RequesterAccountTab({
    super.key,
    this.onSelectTab,
  });

  @override
  State<RequesterAccountTab> createState() => _RequesterAccountTabState();
}

class _RequesterAccountTabState extends State<RequesterAccountTab> {
  // Notification states (Informed and non-invented: defaulted to true for essential alerts)
  bool _requestNotifs = true;
  bool _generalNotifs = true;
  bool _isUploadingAvatar = false;

  @override
  void initState() {
    super.initState();
    AuthState().addListener(_onAuthStateChanged);
  }

  @override
  void dispose() {
    AuthState().removeListener(_onAuthStateChanged);
    super.dispose();
  }

  void _onAuthStateChanged() {
    if (mounted) setState(() {});
  }

  Future<void> _handleLogout(
    BuildContext context,
    AppLocalizations loc,
    AuthState authState,
  ) async {
    if (authState.isLoggingOut) return;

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
      await authState.logout();
      if (context.mounted) {
        Navigator.of(context).pushNamedAndRemoveUntil(AppRoutes.login, (r) => false);
      }
    }
  }

  void _showEditProfileSheet(BuildContext context, UserModel user, AppLocalizations loc) {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => _EditProfileBottomSheet(user: user, loc: loc),
    );
  }

  Future<void> _handleChangeAvatar(
    BuildContext context,
    UserModel user,
    AppLocalizations loc,
  ) async {
    if (_isUploadingAvatar) return;

    final hasExistingPhoto = (user.profileImagePath != null && user.profileImagePath!.isNotEmpty) ||
        (user.avatarUrl != null && user.avatarUrl!.isNotEmpty);

    final selected = await AvatarPickerHelper.showAvatarPickerSheet(
      context: context,
      hasExistingPhoto: hasExistingPhoto,
    );

    if (selected == null || !mounted || !context.mounted) return;

    final authState = AuthState();

    // Check if removal was chosen
    if (selected.fileName == 'REMOVE') {
      setState(() => _isUploadingAvatar = true);
      final res = await authState.removeAvatar();
      if (!mounted || !context.mounted) return;
      setState(() => _isUploadingAvatar = false);

      final msg = res['message']?.toString() ??
          (res['success'] == true
              ? (loc.isAr ? 'تم حذف الصورة الشخصية بنجاح' : 'Profile photo removed')
              : (loc.isAr ? 'تعذر حذف الصورة الشخصية' : 'Failed to remove photo'));

      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(msg),
          backgroundColor: res['success'] == true ? const Color(0xFF0E4D34) : Colors.red,
          duration: const Duration(seconds: 3),
        ),
      );
      return;
    }

    // Validation checks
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

    setState(() => _isUploadingAvatar = true);

    final res = await authState.uploadAvatar(
      bytes: selected.bytes,
      fileName: selected.fileName,
      mimeType: selected.mimeType,
    );

    if (!mounted || !context.mounted) return;
    setState(() => _isUploadingAvatar = false);

    final isSuccess = res['success'] == true;
    String feedback = res['message']?.toString() ??
        (isSuccess
            ? (loc.isAr ? 'تم تحديث الصورة الشخصية بنجاح' : 'Profile photo updated')
            : (loc.isAr ? 'تعذر رفع الصورة الشخصية' : 'Failed to upload photo'));

    if (!isSuccess && res['errors'] is Map) {
      final errors = res['errors'] as Map;
      final errorLines = <String>[];
      errors.forEach((k, v) {
        if (v is List) {
          errorLines.add(v.join(', '));
        } else if (v is String) {
          errorLines.add(v);
        }
      });
      if (errorLines.isNotEmpty) {
        feedback = errorLines.join('\n');
      }
    }

    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(feedback),
        backgroundColor: isSuccess ? const Color(0xFF0E4D34) : Colors.red,
        duration: const Duration(seconds: 3),
      ),
    );
  }

  void _showChangePasswordDialog(BuildContext context, AppLocalizations loc) {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => _ChangePasswordBottomSheet(loc: loc),
    );
  }

  void _showLanguageSelector(BuildContext context, InabaLocalizationController locCtrl, AppLocalizations loc) {
    showModalBottomSheet(
      context: context,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (ctx) {
        return Padding(
          padding: const EdgeInsets.fromLTRB(20, 20, 20, 32),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Center(
                child: Container(
                  width: 40,
                  height: 4,
                  decoration: BoxDecoration(
                    color: Colors.grey.shade300,
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ),
              const SizedBox(height: 16),
              Row(
                children: [
                  const Icon(Icons.language_rounded, color: Color(0xFF0E4D34), size: 20),
                  const SizedBox(width: 8),
                  Text(
                    loc.get('settings_language'),
                    textAlign: TextAlign.start,
                    style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
                  ),
                ],
              ),
              const SizedBox(height: 14),
              ...AppLanguage.values.map((lang) {
                final isSelected = locCtrl.language == lang;
                return ListTile(
                  title: Text(
                    lang.label,
                    textAlign: TextAlign.start,
                    style: TextStyle(
                      fontWeight: isSelected ? FontWeight.bold : FontWeight.normal,
                      color: isSelected ? const Color(0xFF0E4D34) : Colors.black87,
                    ),
                  ),
                  trailing: isSelected
                      ? const Icon(Icons.check_circle_rounded, color: Color(0xFF0E4D34))
                      : null,
                  onTap: () {
                    locCtrl.switchLanguage(lang);
                    Navigator.of(ctx).pop();
                  },
                );
              }),
            ],
          ),
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final themeCtrl = ThemeScope.of(context);
    final locCtrl = LocalizationScope.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final colorScheme = theme.colorScheme;
    final authState = AuthState();
    final user = authState.currentUser;
    final isRtl = Directionality.of(context) == TextDirection.rtl;

    if (user == null) {
      return Center(
        child: Text(loc.get('state_error')),
      );
    }

    return SingleChildScrollView(
      physics: const ClampingScrollPhysics(),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          // ===============================================================
          // 1. HERO & PROFILE SUMMARY CARD (SECTIONS 4 & 5)
          // ===============================================================
          Stack(
            clipBehavior: Clip.none,
            children: [
              // Hero Top Banner with Kaaba & Emerald Gradient
              const RequesterSettingsHero(),

              // Overlapping Profile Summary Card
              Positioned(
                left: 16,
                right: 16,
                bottom: -32,
                child: RequesterSettingsProfileCard(
                  user: user,
                  onEditProfile: () => _showEditProfileSheet(context, user, loc),
                  onChangeAvatar: () => _handleChangeAvatar(context, user, loc),
                  isUploadingAvatar: _isUploadingAvatar,
                ),
              ),
            ],
          ),

          // Spacing compensating for the overlapping profile card
          const SizedBox(height: 48),

          // ===============================================================
          // 2. SETTINGS CONTENT SECTIONS (PADDING: 16PX)
          // ===============================================================
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16),
            child: Column(
              children: [
                // ---------------------------------------------------------
                // SECTION 1: إعدادات الحساب (ACCOUNT SETTINGS)
                // ---------------------------------------------------------
                RequesterSettingsGroupCard(
                  title: loc.get('settings_section_account'),
                  icon: Icons.person_outline_rounded,
                  children: [
                    // A. Personal Information & Profile Editor
                    RequesterSettingsMenuRow(
                      title: loc.get('settings_personal_info'),
                      subtitle: loc.get('settings_personal_info_sub'),
                      icon: Icons.person_outline_rounded,
                      onTap: () => _showEditProfileSheet(context, user, loc),
                    ),

                    // B. Change Password
                    RequesterSettingsMenuRow(
                      title: loc.get('settings_change_password'),
                      subtitle: loc.get('settings_change_password_sub'),
                      icon: Icons.lock_outline_rounded,
                      onTap: () => _showChangePasswordDialog(context, loc),
                    ),

                    // C. Beneficiary Management -> Navigates to Tab 2
                    RequesterSettingsMenuRow(
                      title: loc.get('settings_beneficiaries_manage'),
                      subtitle: loc.get('settings_beneficiaries_manage_sub'),
                      icon: Icons.people_outline_rounded,
                      showDivider: false,
                      onTap: () {
                        if (widget.onSelectTab != null) {
                          widget.onSelectTab!(2);
                        } else {
                          Navigator.of(context).pushNamed(AppRoutes.requesterBeneficiaries);
                        }
                      },
                    ),
                  ],
                ),

                const SizedBox(height: 14),

                // ---------------------------------------------------------
                // SECTION 2: المظهر واللغة (APPEARANCE & LANGUAGE)
                // ---------------------------------------------------------
                RequesterSettingsGroupCard(
                  title: loc.get('settings_section_appearance'),
                  icon: Icons.settings_outlined,
                  children: [
                    // Dark Mode Toggle
                    RequesterSettingsSwitchRow(
                      title: loc.get('settings_dark_mode'),
                      subtitle: loc.get('settings_dark_mode_sub'),
                      icon: Icons.nightlight_outlined,
                      value: isDark,
                      onChanged: (val) {
                        themeCtrl.setThemeMode(val ? ThemeMode.dark : ThemeMode.light);
                      },
                    ),

                    // Language Selector
                    Material(
                      color: Colors.transparent,
                      child: InkWell(
                        onTap: () => _showLanguageSelector(context, locCtrl, loc),
                        child: Padding(
                          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                          child: Row(
                            children: [
                              // Start: Globe Icon
                              Icon(
                                Icons.language_rounded,
                                size: 22,
                                color: isDark ? const Color(0xFFB1C8BE) : const Color(0xFF1E3529),
                              ),

                              const SizedBox(width: 14),

                              // Center: Title & Subtitle
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      loc.get('settings_language'),
                                      textAlign: TextAlign.start,
                                      style: TextStyle(
                                        fontSize: 13.5,
                                        fontWeight: FontWeight.bold,
                                        color: colorScheme.onSurface,
                                      ),
                                    ),
                                    const SizedBox(height: 2),
                                    Text(
                                      loc.get('settings_language_sub'),
                                      textAlign: TextAlign.start,
                                      style: TextStyle(
                                        fontSize: 11,
                                        color: colorScheme.onSurfaceVariant.withValues(alpha: 0.8),
                                      ),
                                    ),
                                  ],
                                ),
                              ),

                              const SizedBox(width: 12),

                              // End: Rounded Language Pill with dropdown arrow
                              Container(
                                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                                decoration: BoxDecoration(
                                  color: isDark ? const Color(0xFF1E3529) : const Color(0xFFE8F1EC),
                                  borderRadius: BorderRadius.circular(12),
                                  border: Border.all(
                                    color: const Color(0xFF0E4D34).withValues(alpha: 0.3),
                                    width: 1.0,
                                  ),
                                ),
                                child: Row(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    Text(
                                      locCtrl.language.label,
                                      style: const TextStyle(
                                        fontSize: 12.5,
                                        fontWeight: FontWeight.bold,
                                        color: Color(0xFF0E4D34),
                                      ),
                                    ),
                                    const SizedBox(width: 6),
                                    const Icon(
                                      Icons.keyboard_arrow_down_rounded,
                                      size: 18,
                                      color: Color(0xFF0E4D34),
                                    ),
                                  ],
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                    ),
                  ],
                ),

                const SizedBox(height: 14),

                // ---------------------------------------------------------
                // SECTION 3: الإشعارات (NOTIFICATIONS)
                // ---------------------------------------------------------
                RequesterSettingsGroupCard(
                  title: loc.get('settings_section_notifications'),
                  icon: Icons.notifications_none_rounded,
                  children: [
                    // Request Notifications
                    RequesterSettingsSwitchRow(
                      title: loc.get('settings_notif_requests'),
                      subtitle: loc.get('settings_notif_requests_sub'),
                      icon: Icons.description_outlined,
                      value: _requestNotifs,
                      onChanged: (val) => setState(() => _requestNotifs = val),
                    ),

                    // General Notifications
                    RequesterSettingsSwitchRow(
                      title: loc.get('settings_notif_general'),
                      subtitle: loc.get('settings_notif_general_sub'),
                      icon: Icons.campaign_outlined,
                      value: _generalNotifs,
                      showDivider: false,
                      onChanged: (val) => setState(() => _generalNotifs = val),
                    ),
                  ],
                ),

                const SizedBox(height: 14),

                // ---------------------------------------------------------
                // SECTION 4: الدعم والمعلومات (SUPPORT & INFORMATION)
                // ---------------------------------------------------------
                RequesterSettingsGroupCard(
                  title: loc.get('settings_section_support'),
                  icon: Icons.info_outline_rounded,
                  children: [
                    // Help Center -> Navigates to Tab 3 (Support Center)
                    RequesterSettingsMenuRow(
                      title: loc.get('settings_help_center'),
                      subtitle: loc.get('settings_help_center_sub'),
                      icon: Icons.headset_mic_outlined,
                      onTap: () {
                        if (widget.onSelectTab != null) {
                          widget.onSelectTab!(3);
                        } else {
                          Navigator.of(context).pushNamed(AppRoutes.contact);
                        }
                      },
                    ),

                    // Terms & Conditions -> Navigates to TermsScreen
                    RequesterSettingsMenuRow(
                      title: loc.get('settings_terms_label'),
                      subtitle: loc.get('settings_terms_sub'),
                      icon: Icons.description_outlined,
                      onTap: () {
                        Navigator.of(context).push(
                          MaterialPageRoute(builder: (_) => const TermsScreen()),
                        );
                      },
                    ),

                    // Privacy Policy -> Navigates to PrivacyScreen
                    RequesterSettingsMenuRow(
                      title: loc.get('settings_privacy_label'),
                      subtitle: loc.get('settings_privacy_sub'),
                      icon: Icons.verified_user_outlined,
                      onTap: () {
                        Navigator.of(context).push(
                          MaterialPageRoute(builder: (_) => const PrivacyScreen()),
                        );
                      },
                    ),

                    // About INABAH -> Navigates to AboutScreen
                    RequesterSettingsMenuRow(
                      title: loc.get('settings_about_label'),
                      subtitle: loc.get('settings_about_sub'),
                      icon: Icons.info_outline_rounded,
                      showDivider: false,
                      onTap: () {
                        Navigator.of(context).push(
                          MaterialPageRoute(builder: (_) => const AboutScreen()),
                        );
                      },
                    ),
                  ],
                ),

                const SizedBox(height: 18),

                // ---------------------------------------------------------
                // SECTION 5: تسجيل الخروج (LOGOUT CARD)
                // ---------------------------------------------------------
                Material(
                  color: Colors.transparent,
                  child: InkWell(
                    onTap: authState.isLoggingOut
                        ? null
                        : () => _handleLogout(context, loc, authState),
                    borderRadius: BorderRadius.circular(16),
                    child: Container(
                      width: double.infinity,
                      padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 14),
                      decoration: BoxDecoration(
                        color: isDark ? const Color(0xFF2E1717) : const Color(0xFFFDF0F0),
                        borderRadius: BorderRadius.circular(16),
                        border: Border.all(
                          color: const Color(0xFFD32F2F).withValues(alpha: 0.25),
                          width: 1.0,
                        ),
                      ),
                      child: Row(
                        children: [
                          // Start: Red Logout Icon (Physical Right in RTL, Physical Left in LTR)
                          const Icon(
                            Icons.logout_rounded,
                            size: 22,
                            color: Color(0xFFD32F2F),
                          ),

                          const SizedBox(width: 14),

                          // Center: Logout Title and Subtitle aligned to start
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  loc.get('settings_logout_title'),
                                  textAlign: TextAlign.start,
                                  style: const TextStyle(
                                    fontSize: 14,
                                    fontWeight: FontWeight.bold,
                                    color: Color(0xFFD32F2F),
                                  ),
                                ),
                                const SizedBox(height: 2),
                                Text(
                                  loc.get('settings_logout_sub'),
                                  textAlign: TextAlign.start,
                                  style: TextStyle(
                                    fontSize: 11,
                                    color: const Color(0xFFD32F2F).withValues(alpha: 0.8),
                                  ),
                                ),
                              ],
                            ),
                          ),

                          const SizedBox(width: 12),

                          // End: Directional Chevron (Physical Left in RTL, Physical Right in LTR)
                          Icon(
                            isRtl ? Icons.chevron_left_rounded : Icons.chevron_right_rounded,
                            size: 20,
                            color: const Color(0xFFD32F2F),
                          ),
                        ],
                      ),
                    ),
                  ),
                ),

                const SizedBox(height: 32),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

/// Interactive Profile Editing Modal Bottom Sheet
/// Connects to real supported POST /api/v1/user/profile.php endpoint
class _EditProfileBottomSheet extends StatefulWidget {
  final UserModel user;
  final AppLocalizations loc;

  const _EditProfileBottomSheet({
    required this.user,
    required this.loc,
  });

  @override
  State<_EditProfileBottomSheet> createState() => _EditProfileBottomSheetState();
}

class _EditProfileBottomSheetState extends State<_EditProfileBottomSheet> {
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

  Future<void> _submitUpdate() async {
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
            (widget.loc.isAr ? 'تم تحديث البيانات بنجاح.' : 'Profile updated successfully.');
      } else {
        String msg = result['message']?.toString() ??
            (widget.loc.isAr ? 'تعذر تحديث البيانات.' : 'Failed to update profile.');
        if (result['errors'] is Map) {
          final errorMap = result['errors'] as Map;
          final errorList = <String>[];
          errorMap.forEach((key, val) {
            if (val is List && val.isNotEmpty) {
              errorList.add(val.join('\n'));
            } else if (val is String && val.isNotEmpty) {
              errorList.add(val);
            }
          });
          if (errorList.isNotEmpty) {
            msg = errorList.join('\n');
          }
        }
        _errorMessage = msg;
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
    final colorScheme = theme.colorScheme;
    final loc = widget.loc;

    return Container(
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF14241C) : Colors.white,
        borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
      ),
      padding: EdgeInsets.fromLTRB(
        20,
        16,
        20,
        MediaQuery.of(context).viewInsets.bottom + 24,
      ),
      child: SingleChildScrollView(
        child: Form(
          key: _formKey,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              // Drag handle
              Center(
                child: Container(
                  width: 40,
                  height: 4,
                  decoration: BoxDecoration(
                    color: colorScheme.outlineVariant,
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ),
              const SizedBox(height: 16),

              // Title Row
              Row(
                children: [
                  const Icon(Icons.edit_note_rounded, color: Color(0xFF0E4D34), size: 24),
                  const SizedBox(width: 8),
                  Text(
                    loc.get('settings_edit_profile'),
                    style: TextStyle(
                      fontSize: 17,
                      fontWeight: FontWeight.bold,
                      color: colorScheme.onSurface,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 4),
              Text(
                loc.isAr
                    ? 'يمكنك تعديل الاسم ومعلومات التواصل. رقم ونوع الهوية محمي نظامياً.'
                    : 'Edit your name and contact details. Identity fields are strictly locked.',
                style: TextStyle(
                  fontSize: 11.5,
                  color: colorScheme.onSurfaceVariant,
                ),
              ),
              const SizedBox(height: 16),

              // Status messages
              if (_errorMessage != null) ...[
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                  decoration: BoxDecoration(
                    color: Colors.red.shade50,
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(color: Colors.red.shade200),
                  ),
                  child: Text(
                    _errorMessage!,
                    style: TextStyle(color: Colors.red.shade900, fontSize: 12),
                  ),
                ),
                const SizedBox(height: 12),
              ],
              if (_successMessage != null) ...[
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                  decoration: BoxDecoration(
                    color: Colors.green.shade50,
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(color: Colors.green.shade200),
                  ),
                  child: Text(
                    _successMessage!,
                    style: TextStyle(color: Colors.green.shade900, fontSize: 12),
                  ),
                ),
                const SizedBox(height: 12),
              ],

              // 1. Full Name (Editable)
              TextFormField(
                controller: _nameController,
                decoration: InputDecoration(
                  labelText: loc.get('auth_full_name_label'),
                  prefixIcon: const Icon(Icons.person_outline_rounded, size: 20),
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                  contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                ),
                validator: (val) {
                  if (val == null || val.trim().isEmpty) {
                    return loc.get('auth_error_required');
                  }
                  if (val.trim().length < 3) {
                    return loc.get('err_beneficiary_name_length');
                  }
                  return null;
                },
              ),
              const SizedBox(height: 12),

              // 2. Email Address (Editable)
              TextFormField(
                controller: _emailController,
                keyboardType: TextInputType.emailAddress,
                decoration: InputDecoration(
                  labelText: loc.get('auth_email_label'),
                  prefixIcon: const Icon(Icons.email_outlined, size: 20),
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                  contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                ),
                validator: (val) {
                  if (val == null || val.trim().isEmpty) {
                    return loc.get('auth_error_required');
                  }
                  if (!val.contains('@') || !val.contains('.')) {
                    return loc.isAr ? 'بريد إلكتروني غير صالح' : 'Invalid email address';
                  }
                  return null;
                },
              ),
              const SizedBox(height: 12),

              // 3. Phone Number (Editable)
              TextFormField(
                controller: _phoneController,
                keyboardType: TextInputType.phone,
                decoration: InputDecoration(
                  labelText: loc.get('auth_phone_label'),
                  prefixIcon: const Icon(Icons.phone_outlined, size: 20),
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                  contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                ),
                validator: (val) {
                  if (val == null || val.trim().isEmpty) {
                    return loc.get('auth_error_required');
                  }
                  return null;
                },
              ),
              const SizedBox(height: 16),

              // 4. Immutable / Read-Only Identity Card
              Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: isDark ? const Color(0xFF1B2C23) : const Color(0xFFF7F8F7),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: colorScheme.outlineVariant.withValues(alpha: 0.5)),
                ),
                child: Column(
                  children: [
                    _buildReadOnlyRow(
                      loc.get('auth_identity_number_label'),
                      '${widget.user.identityNumber} (${widget.user.identityIssuingCountryCode})',
                      colorScheme,
                    ),
                    const Divider(height: 12),
                    _buildReadOnlyRow(
                      loc.get('auth_identity_type_label'),
                      widget.user.identityType,
                      colorScheme,
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 18),

              // Actions: Save & Cancel
              Row(
                children: [
                  Expanded(
                    child: OutlinedButton(
                      onPressed: _isSubmitting ? null : () => Navigator.of(context).pop(),
                      style: OutlinedButton.styleFrom(
                        padding: const EdgeInsets.symmetric(vertical: 12),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      ),
                      child: Text(loc.get('btn_cancel')),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    flex: 2,
                    child: ElevatedButton(
                      onPressed: _isSubmitting ? null : _submitUpdate,
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF0E4D34),
                        foregroundColor: Colors.white,
                        padding: const EdgeInsets.symmetric(vertical: 12),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      ),
                      child: _isSubmitting
                          ? const SizedBox(
                              width: 20,
                              height: 20,
                              child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                            )
                          : Text(loc.get('btn_save')),
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildReadOnlyRow(String label, String value, ColorScheme colorScheme) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(Icons.lock_outline, size: 13, color: Colors.amber),
            const SizedBox(width: 4),
            Text(label, style: TextStyle(fontSize: 11.5, color: colorScheme.onSurfaceVariant)),
          ],
        ),
        Text(value, style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: colorScheme.onSurface)),
      ],
    );
  }
}

/// Interactive Password Change Modal Bottom Sheet
/// Connects directly to supported POST /api/v1/user/change-password.php endpoint
class _ChangePasswordBottomSheet extends StatefulWidget {
  final AppLocalizations loc;

  const _ChangePasswordBottomSheet({
    required this.loc,
  });

  @override
  State<_ChangePasswordBottomSheet> createState() => _ChangePasswordBottomSheetState();
}

class _ChangePasswordBottomSheetState extends State<_ChangePasswordBottomSheet> {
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

  Future<void> _submitChangePassword() async {
    if (!_formKey.currentState!.validate()) return;
    if (_isSubmitting) return;

    setState(() {
      _isSubmitting = true;
      _errorMessage = null;
      _successMessage = null;
    });

    final authState = AuthState();
    final result = await authState.changePassword(
      currentPassword: _currentPasswordController.text,
      newPassword: _newPasswordController.text,
      newPasswordConfirmation: _confirmPasswordController.text,
    );

    if (!mounted) return;

    setState(() {
      _isSubmitting = false;
      if (result['success'] == true) {
        _successMessage = result['message']?.toString() ??
            (widget.loc.isAr ? 'تم تغيير كلمة المرور بنجاح.' : 'Password updated successfully.');
      } else {
        String msg = result['message']?.toString() ??
            (widget.loc.isAr ? 'تعذر تغيير كلمة المرور.' : 'Failed to change password.');
        if (result['errors'] is Map) {
          final errorMap = result['errors'] as Map;
          final errorList = <String>[];
          errorMap.forEach((key, val) {
            if (val is List && val.isNotEmpty) {
              errorList.add(val.join('\n'));
            } else if (val is String && val.isNotEmpty) {
              errorList.add(val);
            }
          });
          if (errorList.isNotEmpty) {
            msg = errorList.join('\n');
          }
        }
        _errorMessage = msg;
      }
    });

    if (result['success'] == true) {
      Future.delayed(const Duration(milliseconds: 1000), () {
        if (mounted) Navigator.of(context).pop();
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final colorScheme = theme.colorScheme;
    final loc = widget.loc;

    final currentPassLabel = loc.isAr ? 'كلمة المرور الحالية' : 'Current Password';
    final newPassLabel = loc.get('auth_new_password_label');
    final confirmPassLabel = loc.get('auth_password_confirm_label');

    return Container(
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF14241C) : Colors.white,
        borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
      ),
      padding: EdgeInsets.fromLTRB(
        20,
        16,
        20,
        MediaQuery.of(context).viewInsets.bottom + 24,
      ),
      child: SingleChildScrollView(
        child: Form(
          key: _formKey,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              // Drag handle
              Center(
                child: Container(
                  width: 40,
                  height: 4,
                  decoration: BoxDecoration(
                    color: colorScheme.outlineVariant,
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ),
              const SizedBox(height: 16),

              // Title Row
              Row(
                children: [
                  const Icon(Icons.lock_reset_rounded, color: Color(0xFF0E4D34), size: 24),
                  const SizedBox(width: 8),
                  Text(
                    loc.get('settings_change_password'),
                    style: TextStyle(
                      fontSize: 17,
                      fontWeight: FontWeight.bold,
                      color: colorScheme.onSurface,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 4),
              Text(
                loc.isAr
                    ? 'أدخل كلمة المرور الحالية وكلمة المرور الجديدة (8 أحرف على الأقل).'
                    : 'Enter your current password and a new password (at least 8 characters).',
                style: TextStyle(
                  fontSize: 11.5,
                  color: colorScheme.onSurfaceVariant,
                ),
              ),
              const SizedBox(height: 16),

              // Status messages
              if (_errorMessage != null) ...[
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                  decoration: BoxDecoration(
                    color: Colors.red.shade50,
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(color: Colors.red.shade200),
                  ),
                  child: Text(
                    _errorMessage!,
                    style: TextStyle(color: Colors.red.shade900, fontSize: 12),
                  ),
                ),
                const SizedBox(height: 12),
              ],
              if (_successMessage != null) ...[
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                  decoration: BoxDecoration(
                    color: Colors.green.shade50,
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(color: Colors.green.shade200),
                  ),
                  child: Text(
                    _successMessage!,
                    style: TextStyle(color: Colors.green.shade900, fontSize: 12),
                  ),
                ),
                const SizedBox(height: 12),
              ],

              // 1. Current Password
              TextFormField(
                controller: _currentPasswordController,
                obscureText: _obscureCurrent,
                decoration: InputDecoration(
                  labelText: currentPassLabel,
                  prefixIcon: const Icon(Icons.lock_outline_rounded, size: 20),
                  suffixIcon: IconButton(
                    icon: Icon(
                      _obscureCurrent ? Icons.visibility_off_outlined : Icons.visibility_outlined,
                      size: 20,
                    ),
                    onPressed: () => setState(() => _obscureCurrent = !_obscureCurrent),
                  ),
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                  contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                ),
                validator: (val) {
                  if (val == null || val.isEmpty) {
                    return loc.get('auth_error_required');
                  }
                  return null;
                },
              ),
              const SizedBox(height: 12),

              // 2. New Password
              TextFormField(
                controller: _newPasswordController,
                obscureText: _obscureNew,
                decoration: InputDecoration(
                  labelText: newPassLabel,
                  prefixIcon: const Icon(Icons.lock_rounded, size: 20),
                  suffixIcon: IconButton(
                    icon: Icon(
                      _obscureNew ? Icons.visibility_off_outlined : Icons.visibility_outlined,
                      size: 20,
                    ),
                    onPressed: () => setState(() => _obscureNew = !_obscureNew),
                  ),
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                  contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                ),
                validator: (val) {
                  if (val == null || val.isEmpty) {
                    return loc.get('auth_error_required');
                  }
                  if (val.length < 8) {
                    return loc.isAr
                        ? 'كلمة المرور يجب ألا تقل عن 8 أحرف'
                        : 'Password must be at least 8 characters';
                  }
                  if (val.length > 100) {
                    return loc.isAr
                        ? 'كلمة المرور طويلة جداً'
                        : 'Password is too long';
                  }
                  return null;
                },
              ),
              const SizedBox(height: 12),

              // 3. Confirm New Password
              TextFormField(
                controller: _confirmPasswordController,
                obscureText: _obscureConfirm,
                decoration: InputDecoration(
                  labelText: confirmPassLabel,
                  prefixIcon: const Icon(Icons.check_circle_outline_rounded, size: 20),
                  suffixIcon: IconButton(
                    icon: Icon(
                      _obscureConfirm ? Icons.visibility_off_outlined : Icons.visibility_outlined,
                      size: 20,
                    ),
                    onPressed: () => setState(() => _obscureConfirm = !_obscureConfirm),
                  ),
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                  contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                ),
                validator: (val) {
                  if (val == null || val.isEmpty) {
                    return loc.get('auth_error_required');
                  }
                  if (val != _newPasswordController.text) {
                    return loc.isAr
                        ? 'كلمة المرور غير متطابقة'
                        : 'Passwords do not match';
                  }
                  return null;
                },
              ),
              const SizedBox(height: 20),

              // Actions: Save & Cancel
              Row(
                children: [
                  Expanded(
                    child: OutlinedButton(
                      onPressed: _isSubmitting ? null : () => Navigator.of(context).pop(),
                      style: OutlinedButton.styleFrom(
                        padding: const EdgeInsets.symmetric(vertical: 12),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      ),
                      child: Text(loc.get('btn_cancel')),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    flex: 2,
                    child: ElevatedButton(
                      onPressed: _isSubmitting ? null : _submitChangePassword,
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF0E4D34),
                        foregroundColor: Colors.white,
                        padding: const EdgeInsets.symmetric(vertical: 12),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      ),
                      child: _isSubmitting
                          ? const SizedBox(
                              width: 20,
                              height: 20,
                              child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                            )
                          : Text(loc.get('btn_save')),
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}
