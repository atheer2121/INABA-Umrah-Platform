import 'package:flutter/material.dart';
import '../core/theme/app_theme.dart';

enum StepStatus { completed, active, upcoming }

/// Reusable Timeline Step Tile Widget for Umrah Stages Tracking
class TimelineStepTile extends StatelessWidget {
  final int stepNumber;
  final String title;
  final String description;
  final String? timestamp;
  final StepStatus status;
  final bool isLast;
  final Widget? extraContent;

  const TimelineStepTile({
    super.key,
    required this.stepNumber,
    required this.title,
    required this.description,
    this.timestamp,
    required this.status,
    this.isLast = false,
    this.extraContent,
  });

  @override
  Widget build(BuildContext context) {
    return IntrinsicHeight(
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Indicator & Vertical Line
          Column(
            children: [
              _buildIndicator(),
              if (!isLast)
                Expanded(
                  child: Container(
                    width: 2,
                    color: status == StepStatus.completed
                        ? AppTheme.primary
                        : AppTheme.borderColor,
                  ),
                ),
            ],
          ),
          const SizedBox(width: 14),
          // Content
          Expanded(
            child: Padding(
              padding: const EdgeInsets.only(bottom: 22),
              child: Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: status == StepStatus.active
                      ? AppTheme.primarySubtle
                      : AppTheme.bgSurface,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(
                    color: status == StepStatus.active
                        ? AppTheme.primary
                        : AppTheme.borderColor,
                    width: status == StepStatus.active ? 1.5 : 1,
                  ),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Expanded(
                          child: Text(
                            title,
                            style: TextStyle(
                              color: status == StepStatus.active
                                  ? AppTheme.primary
                                  : (status == StepStatus.completed
                                      ? AppTheme.textMain
                                      : AppTheme.textMuted),
                              fontSize: 14,
                              fontWeight: FontWeight.bold,
                            ),
                          ),
                        ),
                        if (timestamp != null)
                          Text(
                            timestamp!,
                            style: const TextStyle(
                              color: AppTheme.textMuted,
                              fontSize: 11,
                            ),
                          ),
                      ],
                    ),
                    const SizedBox(height: 4),
                    Text(
                      description,
                      style: const TextStyle(
                        color: AppTheme.textSecondary,
                        fontSize: 12,
                        height: 1.45,
                      ),
                    ),
                    if (extraContent != null) ...[
                      const SizedBox(height: 8),
                      extraContent!,
                    ],
                  ],
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildIndicator() {
    switch (status) {
      case StepStatus.completed:
        return Container(
          width: 28,
          height: 28,
          decoration: const BoxDecoration(
            color: AppTheme.primary,
            shape: BoxShape.circle,
          ),
          child: const Icon(
            Icons.check,
            color: Colors.white,
            size: 16,
          ),
        );
      case StepStatus.active:
        return Container(
          width: 28,
          height: 28,
          decoration: BoxDecoration(
            color: AppTheme.bgSurface,
            shape: BoxShape.circle,
            border: Border.all(color: AppTheme.accent, width: 2.5),
            boxShadow: [
              BoxShadow(
                color: AppTheme.accent.withAlpha(77),
                blurRadius: 8,
              ),
            ],
          ),
          child: Center(
            child: Text(
              '$stepNumber',
              style: const TextStyle(
                color: AppTheme.accent,
                fontSize: 12,
                fontWeight: FontWeight.bold,
              ),
            ),
          ),
        );
      case StepStatus.upcoming:
        return Container(
          width: 28,
          height: 28,
          decoration: BoxDecoration(
            color: AppTheme.bgMuted,
            shape: BoxShape.circle,
            border: Border.all(color: AppTheme.borderColor, width: 1.5),
          ),
          child: Center(
            child: Text(
              '$stepNumber',
              style: const TextStyle(
                color: AppTheme.textMuted,
                fontSize: 12,
              ),
            ),
          ),
        );
    }
  }
}
