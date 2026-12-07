import 'package:flutter/material.dart';

import '../../../app/localization/app_localizations.dart';
import '../../../app/router/app_router.dart';
import '../../../app/theme/app_theme.dart';
import '../widgets/auth_scaffold.dart';
import '../widgets/auth_text_field.dart';

/// Redesigned INABA Mobile Forgot Password Screen.
///
/// Features:
/// - 100% full-screen Kaaba background (assets/images/inaba_landing_background.webp)
/// - Top bar: Fixed physical row layout (Back + Language on LEFT, Theme on RIGHT)
/// - Foreground: Overlapping ivory/cream card with Islamic curved edge & gold borders
/// - Central lock recovery emblem, transparent recovery description, and honest backend contract notice
class ForgotPasswordScreen extends StatefulWidget {
  const ForgotPasswordScreen({super.key});

  @override
  State<ForgotPasswordScreen> createState() => _ForgotPasswordScreenState();
}

class _ForgotPasswordScreenState extends State<ForgotPasswordScreen> {
  final _formKey = GlobalKey<FormState>();
  final _identifierCtrl = TextEditingController();

  @override
  void dispose() {
    _identifierCtrl.dispose();
    super.dispose();
  }

  void _handleSubmit() {
    final loc = AppLocalizations.of(context);
    final isDark = Theme.of(context).brightness == Brightness.dark;
    if (!_formKey.currentState!.validate()) return;

    // Display transparent delivery status dialog matching website/auth/forgot-password.php
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        backgroundColor: isDark ? const Color(0xFF13201B) : const Color(0xFFFFFDF9),
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(20),
          side: BorderSide(
            color: AppTheme.accentGold.withValues(alpha: 0.5),
            width: 1.2,
          ),
        ),
        title: Row(
          children: [
            const Icon(Icons.info_outline_rounded, color: AppTheme.accentGold, size: 22),
            const SizedBox(width: 10),
            Expanded(
              child: Text(
                loc.get('auth_forgot_title'),
                style: TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.bold,
                  color: isDark ? AppTheme.darkTextMain : AppTheme.primaryDark,
                ),
              ),
            ),
          ],
        ),
        content: Text(
          loc.get('auth_forgot_notice'),
          style: TextStyle(
            fontSize: 13.5,
            height: 1.5,
            color: isDark ? AppTheme.darkTextSecondary : AppTheme.textSecondary,
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(),
            child: Text(
              loc.get('btn_close'),
              style: TextStyle(
                color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
          ElevatedButton(
            onPressed: () {
              Navigator.of(ctx).pop();
              Navigator.of(context).pushReplacementNamed(AppRoutes.resetPassword);
            },
            style: ElevatedButton.styleFrom(
              backgroundColor: AppTheme.primary,
              foregroundColor: Colors.white,
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
            ),
            child: Text(loc.get('auth_reset_title')),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final isRtl = Directionality.of(context) == TextDirection.rtl;

    return AuthScaffold(
      heroHeightRatio: 0.20,
      onBack: () {
        if (Navigator.of(context).canPop()) {
          Navigator.of(context).pop();
        } else {
          Navigator.of(context).pushReplacementNamed(AppRoutes.login);
        }
      },
      cardContent: Form(
        key: _formKey,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          mainAxisSize: MainAxisSize.min,
          children: [
            // =================================================================
            // RECOVERY LOCK EMBLEM
            // =================================================================
            Center(
              child: Container(
                width: 52,
                height: 52,
                decoration: BoxDecoration(
                  color: isDark
                      ? AppTheme.accentGold.withValues(alpha: 0.15)
                      : AppTheme.primarySubtle,
                  shape: BoxShape.circle,
                  border: Border.all(
                    color: AppTheme.accentGold.withValues(alpha: 0.5),
                    width: 1.5,
                  ),
                  boxShadow: [
                    BoxShadow(
                      color: (isDark ? AppTheme.accentGold : AppTheme.primary)
                          .withValues(alpha: 0.10),
                      blurRadius: 14,
                      offset: const Offset(0, 4),
                    ),
                  ],
                ),
                child: Center(
                  child: Icon(
                    Icons.lock_reset_rounded,
                    size: 26,
                    color: isDark ? AppTheme.accentGold : AppTheme.primary,
                  ),
                ),
              ),
            ),
            const SizedBox(height: 12),

            // =================================================================
            // TITLE & SUBTITLE
            // =================================================================
            Text(
              loc.get('auth_forgot_title'),
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: 22,
                fontWeight: FontWeight.bold,
                color: isDark ? AppTheme.darkTextMain : AppTheme.primaryDark,
                letterSpacing: 0.3,
              ),
            ),
            const SizedBox(height: 6),
            Text(
              loc.get('auth_forgot_subtitle'),
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: 13,
                height: 1.4,
                color: isDark ? AppTheme.darkTextMuted : AppTheme.textSecondary,
              ),
            ),
            const SizedBox(height: 14),

            // =================================================================
            // INFORMATIONAL CONTRACT NOTICE
            // =================================================================
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
              decoration: BoxDecoration(
                color: isDark
                    ? const Color(0xFF192A24)
                    : AppTheme.primaryLight,
                borderRadius: BorderRadius.circular(14),
                border: Border.all(
                  color: isDark
                    ? AppTheme.accentGold.withValues(alpha: 0.35)
                    : AppTheme.primary.withValues(alpha: 0.20),
                  width: 1.2,
                ),
              ),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Icon(
                    Icons.info_outline_rounded,
                    size: 18,
                    color: isDark ? AppTheme.accentGold : AppTheme.primaryDark,
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Text(
                      loc.get('auth_forgot_notice'),
                      style: TextStyle(
                        fontSize: 12.0,
                        color: isDark ? AppTheme.darkTextSecondary : AppTheme.primaryDark,
                        height: 1.4,
                      ),
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 14),

            // =================================================================
            // IDENTIFIER INPUT
            // =================================================================
            AuthTextField(
              controller: _identifierCtrl,
              label: loc.get('auth_identifier_label'),
              hint: loc.get('auth_identifier_hint'),
              keyboardType: TextInputType.emailAddress,
              textInputAction: TextInputAction.done,
              onFieldSubmitted: (_) => _handleSubmit(),
              prefixIcon: Icon(
                Icons.badge_outlined,
                size: 20,
                color: isDark ? AppTheme.accentGold : AppTheme.primary,
              ),
              validator: (v) =>
                  (v == null || v.trim().isEmpty) ? loc.get('auth_error_required') : null,
            ),
            const SizedBox(height: 16),

            // =================================================================
            // PRIMARY CTA: SEND RECOVERY LINK
            // =================================================================
            Semantics(
              button: true,
              label: loc.get('auth_forgot_btn'),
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
                    onTap: _handleSubmit,
                    borderRadius: BorderRadius.circular(16),
                    child: Center(
                      child: Padding(
                        padding: const EdgeInsets.symmetric(horizontal: 16.0),
                        child: Row(
                          mainAxisAlignment: MainAxisAlignment.center,
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Flexible(
                              child: Text(
                                loc.get('auth_forgot_btn'),
                                textAlign: TextAlign.center,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: const TextStyle(
                                  color: Color(0xFFFFFDF9),
                                  fontSize: 16.0,
                                  fontWeight: FontWeight.bold,
                                  letterSpacing: 0.3,
                                ),
                              ),
                            ),
                            const SizedBox(width: 8),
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
            ),
            const SizedBox(height: 12),

            // =================================================================
            // BACK TO LOGIN LINK
            // =================================================================
            Center(
              child: TextButton.icon(
                onPressed: () =>
                    Navigator.of(context).pushReplacementNamed(AppRoutes.login),
                icon: Icon(
                  isRtl ? Icons.arrow_forward_rounded : Icons.arrow_back_rounded,
                  size: 18,
                  color: isDark ? AppTheme.accentGold : AppTheme.primary,
                ),
                label: Text(
                  loc.get('auth_back_to_login'),
                  style: TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.bold,
                    color: isDark ? AppTheme.accentGold : AppTheme.primary,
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
