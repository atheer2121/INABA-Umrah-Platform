import 'dart:ui';
import 'package:flutter/material.dart';

import 'landing_language_selector.dart';
import 'landing_theme_toggle.dart';

/// Top Safe Area navigation bar for authentication screens.
///
/// Features:
/// - Enforces physical layout regardless of active RTL/LTR:
///   LEFT: Back button (if applicable) + Language Selector
///   RIGHT: Theme Toggle
/// - Reuses Landing Screen's LandingLanguageSelector and LandingThemeToggle
/// - Frosted glass styling consistent with the approved visual identity
class AuthTopBar extends StatelessWidget {
  final VoidCallback? onBack;

  const AuthTopBar({
    super.key,
    this.onBack,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final isRtl = Directionality.of(context) == TextDirection.rtl;
    final canPop = Navigator.of(context).canPop();

    return Directionality(
      textDirection: TextDirection.ltr,
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          // LEFT: Back Button (if can pop or custom handler) + Language Selector
          Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              if (onBack != null || canPop) ...[
                Semantics(
                  button: true,
                  label: 'Back',
                  child: ClipRRect(
                    borderRadius: BorderRadius.circular(20),
                    child: BackdropFilter(
                      filter: ImageFilter.blur(sigmaX: 12, sigmaY: 12),
                      child: Container(
                        width: 38,
                        height: 38,
                        decoration: BoxDecoration(
                          color: isDark
                              ? Colors.black.withValues(alpha: 0.35)
                              : Colors.black.withValues(alpha: 0.28),
                          shape: BoxShape.circle,
                          border: Border.all(
                            color: Colors.white.withValues(alpha: 0.28),
                            width: 1.0,
                          ),
                          boxShadow: [
                            BoxShadow(
                              color: Colors.black.withValues(alpha: 0.15),
                              blurRadius: 10,
                              offset: const Offset(0, 2),
                            ),
                          ],
                        ),
                        child: Material(
                          color: Colors.transparent,
                          child: InkWell(
                            onTap: onBack ?? () => Navigator.of(context).pop(),
                            borderRadius: BorderRadius.circular(20),
                            child: Icon(
                              isRtl ? Icons.arrow_forward_rounded : Icons.arrow_back_rounded,
                              size: 18,
                              color: const Color(0xFFFAF5EB),
                            ),
                          ),
                        ),
                      ),
                    ),
                  ),
                ),
                const SizedBox(width: 8),
              ],
              const LandingLanguageSelector(),
            ],
          ),

          // RIGHT: Theme Mode Toggle
          const LandingThemeToggle(),
        ],
      ),
    );
  }
}
