import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../core/constants/status_constants.dart';

/// Centralized Requester Request Status Badge (Phase M2.3)
///
/// Features:
/// - Semantic status styling adhering to ColorScheme and theme mode (light/dark/system)
/// - Canonical 10 request status codes
/// - Localized status label
/// - Visual accessibility icon + text (never color alone)
class RequesterStatusBadge extends StatelessWidget {
  final String statusCode;
  final bool isCompact;

  const RequesterStatusBadge({
    super.key,
    required this.statusCode,
    this.isCompact = false,
  });

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final status = UmrahRequestStatus.fromCode(statusCode);

    final String label = status.localizedName(loc);
    final Color baseColor = _resolveStatusColor(status, isDark);
    final IconData icon = _resolveStatusIcon(status);

    return Container(
      padding: EdgeInsets.symmetric(
        horizontal: isCompact ? 8 : 10,
        vertical: isCompact ? 3 : 5,
      ),
      decoration: BoxDecoration(
        color: baseColor.withValues(alpha: isDark ? 0.20 : 0.12),
        borderRadius: BorderRadius.circular(20),
        border: Border.all(
          color: baseColor.withValues(alpha: isDark ? 0.45 : 0.30),
          width: 0.8,
        ),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(
            icon,
            size: isCompact ? 12 : 14,
            color: baseColor,
          ),
          SizedBox(width: isCompact ? 4 : 6),
          Text(
            label,
            style: TextStyle(
              fontSize: isCompact ? 11 : 12,
              fontWeight: FontWeight.w600,
              color: baseColor,
              letterSpacing: 0.2,
            ),
          ),
        ],
      ),
    );
  }

  Color _resolveStatusColor(UmrahRequestStatus status, bool isDark) {
    switch (status) {
      case UmrahRequestStatus.completed:
        return isDark ? const Color(0xFF34D399) : const Color(0xFF065F46); // Emerald
      case UmrahRequestStatus.inProgress:
        return isDark ? const Color(0xFF60A5FA) : const Color(0xFF1D4ED8); // Blue
      case UmrahRequestStatus.documentationReview:
        return isDark ? const Color(0xFF818CF8) : const Color(0xFF4338CA); // Indigo
      case UmrahRequestStatus.approved:
      case UmrahRequestStatus.performerAssigned:
        return isDark ? const Color(0xFFFBBF24) : const Color(0xFFB45309); // Amber
      case UmrahRequestStatus.underReview:
        return isDark ? const Color(0xFF38BDF8) : const Color(0xFF0284C7); // Sky / Teal
      case UmrahRequestStatus.needsUpdate:
        return isDark ? const Color(0xFFFB923C) : const Color(0xFFC2410C); // Warm Orange
      case UmrahRequestStatus.rejected:
      case UmrahRequestStatus.cancelled:
        return isDark ? const Color(0xFFF87171) : const Color(0xFFB91C1C); // Crimson / Red
      case UmrahRequestStatus.newStatus:
        return isDark ? const Color(0xFF94A3B8) : const Color(0xFF475569); // Slate Neutral
    }
  }

  IconData _resolveStatusIcon(UmrahRequestStatus status) {
    switch (status) {
      case UmrahRequestStatus.completed:
        return Icons.check_circle_outline_rounded;
      case UmrahRequestStatus.inProgress:
        return Icons.autorenew_rounded;
      case UmrahRequestStatus.documentationReview:
        return Icons.find_in_page_outlined;
      case UmrahRequestStatus.approved:
        return Icons.verified_outlined;
      case UmrahRequestStatus.performerAssigned:
        return Icons.person_pin_circle_outlined;
      case UmrahRequestStatus.underReview:
        return Icons.hourglass_top_outlined;
      case UmrahRequestStatus.needsUpdate:
        return Icons.warning_amber_rounded;
      case UmrahRequestStatus.rejected:
        return Icons.highlight_off_rounded;
      case UmrahRequestStatus.cancelled:
        return Icons.cancel_outlined;
      case UmrahRequestStatus.newStatus:
        return Icons.info_outline_rounded;
    }
  }
}
