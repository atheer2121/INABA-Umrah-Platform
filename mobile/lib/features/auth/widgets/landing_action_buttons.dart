import 'dart:ui';
import 'package:flutter/material.dart';

import '../../../app/localization/app_localizations.dart';
import '../../../app/router/app_router.dart';
import '../../../app/theme/app_theme.dart';

/// Primary action area containing strictly TWO actions:
/// 1. Login Button ("تسجيل الدخول") -> navigates to existing LoginScreen
/// 2. Create Account Button ("إنشاء الحساب") -> navigates to existing RegisterScreen
class LandingActionButtons extends StatelessWidget {
  const LandingActionButtons({super.key});

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final isRtl = Directionality.of(context) == TextDirection.rtl;

    return Column(
      mainAxisSize: MainAxisSize.min,
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        // =====================================================================
        // 1. PRIMARY CTA — LOGIN ("تسجيل الدخول")
        // =====================================================================
        Semantics(
          button: true,
          label: loc.get('landing_login'),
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
                  color: Colors.black.withValues(alpha: 0.35),
                  blurRadius: 14,
                  offset: const Offset(0, 4),
                ),
                BoxShadow(
                  color: AppTheme.primaryDark.withValues(alpha: 0.4),
                  blurRadius: 8,
                  offset: const Offset(0, 2),
                ),
              ],
            ),
            child: Material(
              color: Colors.transparent,
              child: InkWell(
                onTap: () {
                  Navigator.of(context).pushNamed(AppRoutes.login);
                },
                borderRadius: BorderRadius.circular(16),
                splashColor: AppTheme.accentGold.withValues(alpha: 0.2),
                highlightColor: Colors.white.withValues(alpha: 0.1),
                child: Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 20),
                  child: Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      Text(
                        loc.get('landing_login'),
                        style: const TextStyle(
                          color: Color(0xFFFFFDF9),
                          fontSize: 16.5,
                          fontWeight: FontWeight.bold,
                          letterSpacing: 0.3,
                        ),
                      ),
                      const SizedBox(width: 10),
                      Icon(
                        isRtl ? Icons.arrow_back_rounded : Icons.arrow_forward_rounded,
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

        // =====================================================================
        // 2. SECONDARY CTA — CREATE ACCOUNT ("إنشاء الحساب")
        // =====================================================================
        Semantics(
          button: true,
          label: loc.get('landing_register'),
          child: ClipRRect(
            borderRadius: BorderRadius.circular(16),
            child: BackdropFilter(
              filter: ImageFilter.blur(sigmaX: 10, sigmaY: 10),
              child: Container(
                height: 54,
                decoration: BoxDecoration(
                  color: isDark
                      ? const Color(0xFF13201B).withValues(alpha: 0.88)
                      : const Color(0xFFFAF5EB).withValues(alpha: 0.94),
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(
                    color: isDark
                        ? AppTheme.accentGold.withValues(alpha: 0.50)
                        : AppTheme.accent.withValues(alpha: 0.70),
                    width: 1.2,
                  ),
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withValues(alpha: 0.20),
                      blurRadius: 10,
                      offset: const Offset(0, 3),
                    ),
                  ],
                ),
                child: Material(
                  color: Colors.transparent,
                  child: InkWell(
                    onTap: () {
                      Navigator.of(context).pushNamed(AppRoutes.register);
                    },
                    borderRadius: BorderRadius.circular(16),
                    splashColor: AppTheme.accentGold.withValues(alpha: 0.15),
                    highlightColor: isDark
                        ? Colors.white.withValues(alpha: 0.05)
                        : AppTheme.primary.withValues(alpha: 0.05),
                    child: Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 20),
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
            ),
          ),
        ),
      ],
    );
  }
}
