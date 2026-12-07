import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';

import '../../../app/localization/app_localizations.dart';
import '../../../app/router/app_router.dart';
import '../../../app/theme/app_theme.dart';
import '../../../core/auth/auth_state.dart';
import '../../../core/widgets/role_selector_dialog.dart';
import '../../../core/widgets/server_config_dialog.dart';
import '../widgets/auth_scaffold.dart';
import '../widgets/auth_text_field.dart';

/// Redesigned INABA Mobile Login Screen.
///
/// Features:
/// - 100% full-screen Kaaba background (assets/images/inaba_landing_background.webp)
/// - Top bar: Fixed physical row layout (Back + Language on LEFT, Theme on RIGHT)
/// - Foreground: Overlapping ivory/cream card with Islamic curved edge & gold borders
/// - Exact preservation of authentication contract, session restoration, and multi-role routing
class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _formKey = GlobalKey<FormState>();
  final _identifierCtrl = TextEditingController();
  final _passwordCtrl = TextEditingController();
  bool _obscurePassword = true;
  bool _isLoading = false;
  String? _errorMessage;

  @override
  void dispose() {
    _identifierCtrl.dispose();
    _passwordCtrl.dispose();
    super.dispose();
  }

  bool _isNetworkOrServerIssue(String msg) {
    final lower = msg.toLowerCase();
    return msg.contains('تعذر الوصول') ||
        msg.contains('مهلة') ||
        msg.contains('الخادم') ||
        msg.contains('DNS') ||
        msg.contains('404') ||
        msg.contains('500') ||
        msg.contains('IP') ||
        lower.contains('socket') ||
        lower.contains('connect');
  }

  Future<void> _handleLogin() async {
    final loc = AppLocalizations.of(context);
    if (!_formKey.currentState!.validate()) {
      return;
    }

    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    final authState = AuthState();
    final success = await authState.login(
      _identifierCtrl.text.trim(),
      _passwordCtrl.text,
    );

    if (!mounted) return;

    setState(() {
      _isLoading = false;
    });

    if (success) {
      final user = authState.currentUser;
      if (user != null && user.hasMultipleMobileRoles) {
        // Offer workspace role selection when multiple mobile workspaces exist
        await RoleSelectorDialog.show(context);
      }

      if (!mounted) return;
      final targetRoute = AppRoutes.resolveAuthenticatedHome(authState);
      Navigator.of(context).pushNamedAndRemoveUntil(targetRoute, (route) => false);
    } else {
      setState(() {
        _errorMessage = authState.lastError ?? loc.get('auth_error_failed');
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;
    final isDark = theme.brightness == Brightness.dark;
    final isRtl = Directionality.of(context) == TextDirection.rtl;

    return AuthScaffold(
      heroHeightRatio: 0.22,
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
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              crossAxisAlignment: CrossAxisAlignment.center,
              children: [
                Expanded(
                  child: Text(
                    loc.get('landing_login'),
                    textAlign: TextAlign.start,
                    style: TextStyle(
                      fontSize: 24,
                      fontWeight: FontWeight.bold,
                      color: isDark ? AppTheme.darkTextMain : AppTheme.primaryDark,
                      letterSpacing: 0.3,
                    ),
                  ),
                ),
                if (!kReleaseMode)
                  IconButton(
                    tooltip: 'إعدادات الخادم والشبكة',
                    icon: Icon(
                      Icons.settings_ethernet_rounded,
                      size: 20,
                      color: isDark ? AppTheme.accentGold : AppTheme.primary,
                    ),
                    onPressed: () async {
                      final changed = await ServerConfigDialog.show(context);
                      if (changed == true && mounted) {
                        setState(() {
                          _errorMessage = null;
                        });
                      }
                    },
                  ),
              ],
            ),
            const SizedBox(height: 6),
            Text(
              loc.get('auth_login_welcome_sub'),
              textAlign: TextAlign.start,
              style: TextStyle(
                fontSize: 13,
                height: 1.4,
                color: isDark ? AppTheme.darkTextMuted : AppTheme.textSecondary,
              ),
            ),
            const SizedBox(height: 14),

            // =================================================================
            // SESSION EXPIRED BANNER (Phase M1.5)
            // =================================================================
            Builder(
              builder: (context) {
                final args = ModalRoute.of(context)?.settings.arguments;
                final isExpired = (args is Map && args['session_expired'] == true) ||
                    AuthState().sessionExpiredNoticePending;

                if (!isExpired) return const SizedBox.shrink();

                return Container(
                  margin: const EdgeInsets.only(bottom: 18),
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: colorScheme.secondary.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(
                      color: colorScheme.secondary.withValues(alpha: 0.45),
                      width: 1.2,
                    ),
                  ),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Icon(
                        Icons.lock_clock_outlined,
                        color: colorScheme.secondary,
                        size: 20,
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              loc.get('session_expired_title'),
                              style: TextStyle(
                                fontWeight: FontWeight.bold,
                                fontSize: 13,
                                color: colorScheme.onSurface,
                              ),
                            ),
                            const SizedBox(height: 2),
                            Text(
                              loc.get('session_expired_desc'),
                              style: TextStyle(
                                fontSize: 12,
                                color: colorScheme.onSurfaceVariant,
                                height: 1.35,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                );
              },
            ),

            // =================================================================
            // ERROR BANNER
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
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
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
                    if (!kReleaseMode && _isNetworkOrServerIssue(_errorMessage!)) ...[
                      const SizedBox(height: 8),
                      Align(
                        alignment: AlignmentDirectional.centerEnd,
                        child: TextButton.icon(
                          onPressed: () async {
                            final changed = await ServerConfigDialog.show(context);
                            if (changed == true && mounted) {
                              setState(() {
                                _errorMessage = null;
                              });
                            }
                          },
                          icon: const Icon(Icons.settings_ethernet_rounded, size: 15),
                          label: const Text(
                            'تعديل عنوان الخادم (IP)',
                            style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.bold),
                          ),
                          style: TextButton.styleFrom(
                            foregroundColor: colorScheme.error,
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                            minimumSize: Size.zero,
                            tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                          ),
                        ),
                      ),
                    ],
                  ],
                ),
              ),
            ],

            // =================================================================
            // FORM FIELDS: IDENTIFIER & PASSWORD
            // =================================================================
            AuthTextField(
              controller: _identifierCtrl,
              label: loc.get('auth_identifier_label'),
              hint: loc.get('auth_identifier_hint'),
              keyboardType: TextInputType.emailAddress,
              textInputAction: TextInputAction.next,
              prefixIcon: Icon(
                Icons.person_outline_rounded,
                size: 20,
                color: isDark ? AppTheme.accentGold : AppTheme.primary,
              ),
              validator: (value) {
                if (value == null || value.trim().isEmpty) {
                  return loc.get('auth_error_required');
                }
                return null;
              },
            ),
            const SizedBox(height: 12),

            AuthTextField(
              controller: _passwordCtrl,
              label: loc.get('auth_password_label'),
              hint: loc.get('auth_password_hint'),
              obscureText: _obscurePassword,
              textInputAction: TextInputAction.done,
              onFieldSubmitted: (_) => _handleLogin(),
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
              validator: (value) {
                if (value == null || value.trim().isEmpty) {
                  return loc.get('auth_error_required');
                }
                return null;
              },
            ),

            // =================================================================
            // FORGOT PASSWORD LINK
            // =================================================================
            Align(
              alignment: AlignmentDirectional.centerEnd,
              child: TextButton(
                onPressed: () =>
                    Navigator.of(context).pushNamed(AppRouter.forgotPassword),
                style: TextButton.styleFrom(
                  padding: const EdgeInsets.symmetric(vertical: 4, horizontal: 4),
                  minimumSize: Size.zero,
                  tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                ),
                child: Text(
                  loc.get('auth_forgot_password'),
                  style: TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w600,
                    color: isDark ? AppTheme.accentGold : AppTheme.primary,
                  ),
                ),
              ),
            ),
            const SizedBox(height: 12),

            // =================================================================
            // PRIMARY CTA: LOGIN BUTTON
            // =================================================================
            Semantics(
              button: true,
              label: loc.get('landing_login'),
              child: Container(
                height: 50,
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
                    onTap: _isLoading ? null : _handleLogin,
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
                                  loc.get('auth_btn_logging_in'),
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
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Flexible(
                                  child: Text(
                                    loc.get('landing_login'),
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: const TextStyle(
                                      color: Color(0xFFFFFDF9),
                                      fontSize: 16.5,
                                      fontWeight: FontWeight.bold,
                                      letterSpacing: 0.3,
                                    ),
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
            const SizedBox(height: 14),

            // =================================================================
            // "أو" / "OR" SEPARATOR
            // =================================================================
            Row(
              children: [
                Expanded(
                  child: Divider(
                    color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
                    thickness: 1,
                  ),
                ),
                Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 14),
                  child: Text(
                    loc.get('auth_or'),
                    style: TextStyle(
                      fontSize: 12.5,
                      fontWeight: FontWeight.w600,
                      color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted,
                    ),
                  ),
                ),
                Expanded(
                  child: Divider(
                    color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
                    thickness: 1,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 14),

            // =================================================================
            // SECONDARY CTA: CREATE ACCOUNT BUTTON
            // =================================================================
            Semantics(
              button: true,
              label: loc.get('landing_register'),
              child: Container(
                height: 50,
                decoration: BoxDecoration(
                  color: isDark
                      ? const Color(0xFF192A24)
                      : const Color(0xFFFAF5EB),
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(
                    color: isDark
                        ? AppTheme.accentGold.withValues(alpha: 0.50)
                        : AppTheme.accent.withValues(alpha: 0.70),
                    width: 1.2,
                  ),
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withValues(alpha: 0.10),
                      blurRadius: 8,
                      offset: const Offset(0, 2),
                    ),
                  ],
                ),
                child: Material(
                  color: Colors.transparent,
                  child: InkWell(
                    onTap: () {
                      Navigator.of(context).pushNamed(AppRouter.register);
                    },
                    borderRadius: BorderRadius.circular(16),
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Icon(
                          Icons.person_add_alt_1_outlined,
                          size: 20,
                          color: isDark
                              ? const Color(0xFFFAF5EB)
                              : AppTheme.primary,
                        ),
                        const SizedBox(width: 10),
                        Text(
                          loc.get('landing_register'),
                          style: TextStyle(
                            color: isDark
                                ? const Color(0xFFFAF5EB)
                                : AppTheme.primary,
                            fontSize: 16.5,
                            fontWeight: FontWeight.bold,
                            letterSpacing: 0.3,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
