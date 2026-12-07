import 'package:flutter/material.dart';

import '../../../app/localization/app_localizations.dart';
import '../../../app/router/app_router.dart';
import '../../../app/theme/app_theme.dart';
import '../../../core/auth/auth_state.dart';
import '../widgets/account_type_selector.dart';
import '../widgets/auth_scaffold.dart';
import '../widgets/auth_text_field.dart';

/// Redesigned INABA Mobile Registration Screen.
///
/// Features:
/// - 100% full-screen Kaaba background (assets/images/inaba_landing_background.webp)
/// - Top bar: Fixed physical row layout (Back + Language on LEFT, Theme on RIGHT)
/// - Foreground: Overlapping ivory/cream card with Islamic curved edge & gold borders
/// - Top 2-option Account Type selector:
///   Option 1: Service Requester (طالب خدمة) — apply_performer = false
///   Option 2: Umrah Performer (مؤدي عمرة) — apply_performer = true
/// - 100% preservation of all 8 canonical registration fields, validation, and API payload
class RegisterScreen extends StatefulWidget {
  const RegisterScreen({super.key});

  @override
  State<RegisterScreen> createState() => _RegisterScreenState();
}

class _RegisterScreenState extends State<RegisterScreen> {
  final _formKey = GlobalKey<FormState>();
  final _nameCtrl = TextEditingController();
  final _idNumberCtrl = TextEditingController();
  final _countryCodeCtrl = TextEditingController(text: 'SAU');
  final _emailCtrl = TextEditingController();
  final _phoneCtrl = TextEditingController();
  final _passwordCtrl = TextEditingController();
  final _passwordConfirmCtrl = TextEditingController();

  String _idType = 'national_id';
  bool _applyPerformer = false;
  bool _obscurePassword = true;
  bool _obscureConfirmPassword = true;
  bool _isLoading = false;
  String? _errorMessage;
  Map<String, dynamic>? _fieldErrors;

  @override
  void dispose() {
    _nameCtrl.dispose();
    _idNumberCtrl.dispose();
    _countryCodeCtrl.dispose();
    _emailCtrl.dispose();
    _phoneCtrl.dispose();
    _passwordCtrl.dispose();
    _passwordConfirmCtrl.dispose();
    super.dispose();
  }

  String? _getFieldError(String field) {
    if (_fieldErrors == null || !_fieldErrors!.containsKey(field)) return null;
    final val = _fieldErrors![field];
    if (val is List && val.isNotEmpty) {
      return val.first.toString();
    }
    if (val is String && val.isNotEmpty) {
      return val;
    }
    return null;
  }

  Future<void> _handleSubmit() async {
    if (_isLoading) return;

    final loc = AppLocalizations.of(context);

    // Clear previous errors before validating
    setState(() {
      _errorMessage = null;
      _fieldErrors = null;
    });

    if (!_formKey.currentState!.validate()) return;

    setState(() => _isLoading = true);

    // Identity country code handling: SAU for national_id/iqama; user input for passport
    final issuingCountry = (_idType == 'passport')
        ? _countryCodeCtrl.text.trim().toUpperCase()
        : 'SAU';

    final payload = {
      'full_name': _nameCtrl.text.trim(),
      'identity_type': _idType,
      'identity_number': _idNumberCtrl.text.trim(),
      'identity_issuing_country_code': issuingCountry,
      'email': _emailCtrl.text.trim(),
      'phone_number': _phoneCtrl.text.trim(),
      'password': _passwordCtrl.text,
      'password_confirmation': _passwordConfirmCtrl.text,
      'apply_performer': _applyPerformer,
    };

    final result = await AuthState().register(payload);

    if (!mounted) return;

    setState(() => _isLoading = false);

    if (result.success) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            result.message.isNotEmpty
                ? result.message
                : (loc.isAr
                    ? 'تم إنشاء الحساب بنجاح. يرجى تسجيل الدخول.'
                    : 'Account created successfully. Please sign in.'),
          ),
          backgroundColor: AppTheme.primary,
          duration: const Duration(seconds: 4),
          behavior: SnackBarBehavior.floating,
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        ),
      );

      // Navigate to login using pushReplacementNamed to prevent returning to registration
      Navigator.of(context).pushReplacementNamed(AppRoutes.login);
    } else {
      setState(() {
        _errorMessage = result.message;
        _fieldErrors = result.fieldErrors;
      });

      // Re-trigger form validation so field errors are highlighted
      _formKey.currentState?.validate();
    }
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;
    final isDark = theme.brightness == Brightness.dark;
    final isRtl = Directionality.of(context) == TextDirection.rtl;

    final fillColor = isDark
        ? const Color(0xFF192A24)
        : const Color(0xFFFBF9F5);

    final borderColor = isDark
        ? const Color(0xFF2B443A)
        : const Color(0xFFE5DFD4);

    return AuthScaffold(
      heroHeightRatio: 0.18,
      onBack: () {
        if (Navigator.of(context).canPop()) {
          Navigator.of(context).pop();
        } else {
          Navigator.of(context).pushReplacementNamed(AppRoutes.home);
        }
      },
      cardContent: Form(
        key: _formKey,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          mainAxisSize: MainAxisSize.min,
          children: [
            // =================================================================
            // TITLE & SUBTITLE
            // =================================================================
            Text(
              loc.get('auth_register_title'),
              textAlign: TextAlign.start,
              style: TextStyle(
                fontSize: 24,
                fontWeight: FontWeight.bold,
                color: isDark ? AppTheme.darkTextMain : AppTheme.primaryDark,
                letterSpacing: 0.3,
              ),
            ),
            const SizedBox(height: 6),
            Text(
              loc.get('auth_register_welcome_sub'),
              textAlign: TextAlign.start,
              style: TextStyle(
                fontSize: 13,
                height: 1.4,
                color: isDark ? AppTheme.darkTextMuted : AppTheme.textSecondary,
              ),
            ),
            const SizedBox(height: 20),

            // =================================================================
            // TOP SERVER ERROR BANNER
            // =================================================================
            if (_errorMessage != null) ...[
              Container(
                margin: const EdgeInsets.only(bottom: 18),
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: colorScheme.error.withValues(alpha: 0.10),
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(
                    color: colorScheme.error.withValues(alpha: 0.35),
                    width: 1.2,
                  ),
                ),
                child: Row(
                  children: [
                    Icon(
                      Icons.error_outline_rounded,
                      color: colorScheme.error,
                      size: 20,
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Text(
                        _errorMessage!,
                        style: TextStyle(
                          color: colorScheme.error,
                          fontSize: 12.5,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ],

            // =================================================================
            // ACCOUNT TYPE SELECTOR (Requester vs. Performer)
            // =================================================================
            AccountTypeSelector(
              isPerformer: _applyPerformer,
              onTypeChanged: (val) {
                if (!_isLoading) {
                  setState(() => _applyPerformer = val);
                }
              },
            ),
            const SizedBox(height: 18),

            // Performer progressive disclosure note
            if (_applyPerformer) ...[
              Container(
                margin: const EdgeInsets.only(bottom: 18),
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: AppTheme.accentGold.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(
                    color: AppTheme.accentGold.withValues(alpha: 0.45),
                    width: 1.2,
                  ),
                ),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Icon(
                      Icons.verified_user_outlined,
                      color: AppTheme.accentGold,
                      size: 20,
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Text(
                        loc.get('auth_apply_performer_label'),
                        style: TextStyle(
                          fontSize: 12.5,
                          fontWeight: FontWeight.w600,
                          height: 1.4,
                          color: isDark
                              ? AppTheme.accentGold
                              : AppTheme.primaryDark,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ],

            // =================================================================
            // FORM FIELD: FULL LEGAL NAME
            // =================================================================
            AuthTextField(
              controller: _nameCtrl,
              label: loc.get('auth_full_name_label'),
              hint: loc.isAr ? 'الاسم الثلاثي أو الرباعي' : 'Full legal name',
              keyboardType: TextInputType.name,
              textInputAction: TextInputAction.next,
              prefixIcon: Icon(
                Icons.person_outline_rounded,
                size: 20,
                color: isDark ? AppTheme.accentGold : AppTheme.primary,
              ),
              validator: (v) {
                if (v == null || v.trim().isEmpty) {
                  return loc.get('auth_error_required');
                }
                return _getFieldError('full_name');
              },
            ),
            const SizedBox(height: 16),

            // =================================================================
            // FORM FIELD: IDENTITY TYPE DROPDOWN
            // =================================================================
            Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  loc.get('auth_identity_type_label'),
                  style: TextStyle(
                    fontSize: 13.5,
                    fontWeight: FontWeight.w600,
                    color: isDark ? AppTheme.darkTextSecondary : AppTheme.primaryDark,
                  ),
                ),
                const SizedBox(height: 6),
                DropdownButtonFormField<String>(
                  initialValue: _idType,
                  isExpanded: true,
                  dropdownColor: isDark ? const Color(0xFF192A24) : Colors.white,
                  style: TextStyle(
                    fontSize: 14.5,
                    color: isDark ? AppTheme.darkTextMain : AppTheme.textMain,
                    fontWeight: FontWeight.w500,
                  ),
                  decoration: InputDecoration(
                    filled: true,
                    fillColor: fillColor,
                    prefixIcon: Icon(
                      Icons.badge_outlined,
                      size: 20,
                      color: isDark ? AppTheme.accentGold : AppTheme.primary,
                    ),
                    contentPadding: const EdgeInsets.symmetric(
                      horizontal: 16,
                      vertical: 15,
                    ),
                    enabledBorder: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(16),
                      borderSide: BorderSide(color: borderColor, width: 1.2),
                    ),
                    focusedBorder: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(16),
                      borderSide: BorderSide(
                        color: isDark ? AppTheme.accentGold : AppTheme.primary,
                        width: 1.8,
                      ),
                    ),
                  ),
                  items: [
                    DropdownMenuItem(
                      value: 'national_id',
                      child: Text(loc.get('id_type_national')),
                    ),
                    DropdownMenuItem(
                      value: 'iqama',
                      child: Text(loc.get('id_type_iqama')),
                    ),
                    DropdownMenuItem(
                      value: 'passport',
                      child: Text(loc.get('id_type_passport')),
                    ),
                  ],
                  onChanged: _isLoading
                      ? null
                      : (val) {
                          if (val != null) {
                            setState(() {
                              _idType = val;
                              if (val != 'passport') {
                                _countryCodeCtrl.text = 'SAU';
                              }
                            });
                          }
                        },
                ),
              ],
            ),
            const SizedBox(height: 16),

            // =================================================================
            // FORM FIELDS: IDENTITY NUMBER & COUNTRY CODE
            // =================================================================
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Expanded(
                  flex: 3,
                  child: AuthTextField(
                    controller: _idNumberCtrl,
                    label: loc.get('auth_identity_number_label'),
                    hint: '1234567890',
                    keyboardType: TextInputType.number,
                    textInputAction: TextInputAction.next,
                    prefixIcon: Icon(
                      Icons.pin_outlined,
                      size: 20,
                      color: isDark ? AppTheme.accentGold : AppTheme.primary,
                    ),
                    validator: (v) {
                      if (v == null || v.trim().isEmpty) {
                        return loc.get('auth_error_required');
                      }
                      return _getFieldError('identity_number');
                    },
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  flex: 2,
                  child: AuthTextField(
                    controller: _countryCodeCtrl,
                    label: loc.get('auth_country_label'),
                    hint: 'SAU',
                    enabled: !_isLoading && _idType == 'passport',
                    keyboardType: TextInputType.text,
                    textInputAction: TextInputAction.next,
                    prefixIcon: Icon(
                      Icons.flag_outlined,
                      size: 20,
                      color: isDark ? AppTheme.accentGold : AppTheme.primary,
                    ),
                    validator: (v) {
                      if (_idType == 'passport' && (v == null || v.trim().isEmpty)) {
                        return loc.get('auth_error_required');
                      }
                      return _getFieldError('identity_issuing_country_code');
                    },
                  ),
                ),
              ],
            ),
            const SizedBox(height: 16),

            // =================================================================
            // FORM FIELDS: EMAIL & PHONE NUMBER
            // =================================================================
            AuthTextField(
              controller: _emailCtrl,
              label: loc.get('auth_email_label'),
              hint: 'name@example.com',
              keyboardType: TextInputType.emailAddress,
              textInputAction: TextInputAction.next,
              prefixIcon: Icon(
                Icons.email_outlined,
                size: 20,
                color: isDark ? AppTheme.accentGold : AppTheme.primary,
              ),
              validator: (v) {
                if (v == null || !v.contains('@')) {
                  return loc.get('auth_error_required');
                }
                return _getFieldError('email');
              },
            ),
            const SizedBox(height: 16),

            AuthTextField(
              controller: _phoneCtrl,
              label: loc.get('auth_phone_label'),
              hint: '+9665XXXXXXXX',
              keyboardType: TextInputType.phone,
              textInputAction: TextInputAction.next,
              prefixIcon: Icon(
                Icons.phone_outlined,
                size: 20,
                color: isDark ? AppTheme.accentGold : AppTheme.primary,
              ),
              validator: (v) {
                if (v == null || v.trim().isEmpty) {
                  return loc.get('auth_error_required');
                }
                return _getFieldError('phone_number');
              },
            ),
            const SizedBox(height: 16),

            // =================================================================
            // FORM FIELDS: PASSWORD & CONFIRM PASSWORD
            // =================================================================
            AuthTextField(
              controller: _passwordCtrl,
              label: loc.get('auth_password_label'),
              obscureText: _obscurePassword,
              textInputAction: TextInputAction.next,
              prefixIcon: Icon(
                Icons.lock_outline_rounded,
                size: 20,
                color: isDark ? AppTheme.accentGold : AppTheme.primary,
              ),
              suffixIcon: IconButton(
                icon: Icon(
                  _obscurePassword
                      ? Icons.visibility_outlined
                      : Icons.visibility_off_outlined,
                  size: 20,
                  color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted,
                ),
                onPressed: () {
                  setState(() {
                    _obscurePassword = !_obscurePassword;
                  });
                },
              ),
              validator: (v) {
                if (v == null || v.length < 8) {
                  return loc.isAr ? '8 خانات على الأقل' : 'At least 8 chars';
                }
                return _getFieldError('password');
              },
            ),
            const SizedBox(height: 16),

            AuthTextField(
              controller: _passwordConfirmCtrl,
              label: loc.get('auth_password_confirm_label'),
              obscureText: _obscureConfirmPassword,
              textInputAction: TextInputAction.done,
              onFieldSubmitted: (_) => _handleSubmit(),
              prefixIcon: Icon(
                Icons.lock_reset_rounded,
                size: 20,
                color: isDark ? AppTheme.accentGold : AppTheme.primary,
              ),
              suffixIcon: IconButton(
                icon: Icon(
                  _obscureConfirmPassword
                      ? Icons.visibility_outlined
                      : Icons.visibility_off_outlined,
                  size: 20,
                  color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted,
                ),
                onPressed: () {
                  setState(() {
                    _obscureConfirmPassword = !_obscureConfirmPassword;
                  });
                },
              ),
              validator: (v) {
                if (v != _passwordCtrl.text) {
                  return loc.isAr
                      ? 'كلمتا المرور غير متطابقتين'
                      : 'Passwords do not match';
                }
                return _getFieldError('password_confirmation');
              },
            ),
            const SizedBox(height: 24),

            // =================================================================
            // PRIMARY CTA: REGISTER BUTTON
            // =================================================================
            Semantics(
              button: true,
              label: loc.get('auth_register_btn'),
              child: Container(
                height: 54,
                decoration: BoxDecoration(
                  color: AppTheme.primary,
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(
                    color: AppTheme.accentGold.withValues(alpha: 0.65),
                    width: 1.2,
                  ),
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withValues(alpha: 0.30),
                      blurRadius: 14,
                      offset: const Offset(0, 4),
                    ),
                  ],
                ),
                child: Material(
                  color: Colors.transparent,
                  child: InkWell(
                    onTap: _isLoading ? null : _handleSubmit,
                    borderRadius: BorderRadius.circular(16),
                    child: Center(
                      child: _isLoading
                          ? Row(
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: [
                                const SizedBox(
                                  width: 18,
                                  height: 18,
                                  child: CircularProgressIndicator(
                                    strokeWidth: 2.2,
                                    color: Colors.white,
                                  ),
                                ),
                                const SizedBox(width: 12),
                                Text(
                                  loc.isAr ? 'جاري إنشاء الحساب...' : 'Creating account...',
                                  style: const TextStyle(
                                    color: Colors.white,
                                    fontSize: 15,
                                    fontWeight: FontWeight.bold,
                                  ),
                                ),
                              ],
                            )
                          : Row(
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: [
                                Text(
                                  loc.get('auth_register_btn'),
                                  style: const TextStyle(
                                    color: Color(0xFFFFFDF9),
                                    fontSize: 16.5,
                                    fontWeight: FontWeight.bold,
                                    letterSpacing: 0.3,
                                  ),
                                ),
                                const SizedBox(width: 10),
                                Icon(
                                  isRtl
                                      ? Icons.arrow_back_rounded
                                      : Icons.arrow_forward_rounded,
                                  size: 20,
                                  color: const Color(0xFFFFFDF9),
                                ),
                              ],
                            ),
                    ),
                  ),
                ),
              ),
            ),
            const SizedBox(height: 20),

            // =================================================================
            // LOGIN NAVIGATION LINK (Already have an account?)
            // =================================================================
            Wrap(
              alignment: WrapAlignment.center,
              crossAxisAlignment: WrapCrossAlignment.center,
              children: [
                Text(
                  loc.get('auth_already_have_account'),
                  style: TextStyle(
                    fontSize: 13.5,
                    color: isDark ? AppTheme.darkTextMuted : AppTheme.textSecondary,
                  ),
                ),
                TextButton(
                  onPressed: _isLoading
                      ? null
                      : () => Navigator.of(context)
                          .pushReplacementNamed(AppRoutes.login),
                  style: TextButton.styleFrom(
                    padding: const EdgeInsets.symmetric(horizontal: 8),
                  ),
                  child: Text(
                    loc.get('auth_login_now'),
                    style: TextStyle(
                      fontSize: 13.5,
                      fontWeight: FontWeight.bold,
                      color: isDark ? AppTheme.accentGold : AppTheme.primary,
                    ),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
