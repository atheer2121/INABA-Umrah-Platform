import 'package:flutter/material.dart';
import '../core/theme/app_theme.dart';
import '../core/constants/app_strings.dart';

/// Reusable Textual Brand Wordmark Widget
/// Compliant with Rule 4: No fabricated permanent logo, clean textual representation
class TextualLogo extends StatelessWidget {
  final double fontSize;
  final Color? color;
  final bool showSubtitle;

  const TextualLogo({
    super.key,
    this.fontSize = 24,
    this.color,
    this.showSubtitle = true,
  });

  @override
  Widget build(BuildContext context) {
    final titleColor = color ?? AppTheme.primary;
    final subtitleColor = color != null ? color!.withAlpha(204) : AppTheme.accent;

    return Column(
      mainAxisSize: MainAxisSize.min,
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          AppStrings.appNameAr,
          style: TextStyle(
            color: titleColor,
            fontSize: fontSize,
            fontWeight: FontWeight.w900,
            letterSpacing: -0.5,
            height: 1.1,
          ),
        ),
        if (showSubtitle)
          Text(
            AppStrings.appNameEn,
            style: TextStyle(
              color: subtitleColor,
              fontSize: fontSize * 0.38,
              fontWeight: FontWeight.w700,
              letterSpacing: 1.8,
            ),
          ),
      ],
    );
  }
}
