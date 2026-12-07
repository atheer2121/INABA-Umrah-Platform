import 'package:flutter/material.dart';

/// Dignified, intentional empty state presentation for Performer Shell tabs (Phase M1.4)
///
/// Used for:
/// - Assignments Tab (ستظهر تكليفاتك هنا)
/// - Execution Tab (لا توجد عمرة قيد التنفيذ حاليًا)
/// - Evidence Tab (ستظهر أدلة التنفيذ هنا)
///
/// Features:
/// - Calm, dignified Islamic/GCC visual tone
/// - No developer-facing jargon or phase numbers
/// - No fake metrics or simulated progress counters
/// - Optional primary action button or operational tip
class PerformerEmptyTabView extends StatelessWidget {
  final String title;
  final String subtitle;
  final IconData icon;
  final String? tipText;
  final String? buttonLabel;
  final VoidCallback? onButtonPressed;

  const PerformerEmptyTabView({
    super.key,
    required this.title,
    required this.subtitle,
    required this.icon,
    this.tipText,
    this.buttonLabel,
    this.onButtonPressed,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;

    return Center(
      child: SingleChildScrollView(
        padding: const EdgeInsets.symmetric(horizontal: 28, vertical: 36),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            // Elegant Icon Container
            Container(
              width: 80,
              height: 80,
              decoration: BoxDecoration(
                color: colorScheme.primary.withValues(alpha: 0.1),
                shape: BoxShape.circle,
                border: Border.all(
                  color: colorScheme.secondary.withValues(alpha: 0.4),
                  width: 1.5,
                ),
              ),
              child: Center(
                child: Icon(
                  icon,
                  size: 38,
                  color: colorScheme.primary,
                ),
              ),
            ),
            const SizedBox(height: 22),

            // Title
            Text(
              title,
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: 18,
                fontWeight: FontWeight.bold,
                color: colorScheme.onSurface,
                letterSpacing: -0.2,
              ),
            ),
            const SizedBox(height: 10),

            // Subtitle
            Text(
              subtitle,
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: 13.5,
                color: colorScheme.onSurfaceVariant,
                height: 1.5,
              ),
            ),

            // Optional Informational Tip
            if (tipText != null) ...[
              const SizedBox(height: 20),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                decoration: BoxDecoration(
                  color: colorScheme.secondary.withValues(alpha: 0.08),
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(
                    color: colorScheme.secondary.withValues(alpha: 0.25),
                  ),
                ),
                child: Row(
                  children: [
                    Icon(Icons.info_outline, size: 16, color: colorScheme.secondary),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        tipText!,
                        style: TextStyle(
                          fontSize: 11.5,
                          color: colorScheme.onSurfaceVariant,
                          height: 1.4,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ],

            // Optional Action Button
            if (buttonLabel != null && onButtonPressed != null) ...[
              const SizedBox(height: 24),
              ElevatedButton.icon(
                onPressed: onButtonPressed,
                icon: const Icon(Icons.arrow_back, size: 18),
                label: Text(buttonLabel!),
                style: ElevatedButton.styleFrom(
                  backgroundColor: colorScheme.primary,
                  foregroundColor: colorScheme.onPrimary,
                  padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 12),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}
