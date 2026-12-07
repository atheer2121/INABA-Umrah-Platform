import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../../core/constants/status_constants.dart';
import '../models/requester_request_item_model.dart';
import '../utils/requester_formatters.dart';

/// Premium Request Card for Requester "My Requests" Screen (Section 7 & 8)
///
/// Features:
/// - Replicates the approved visual reference with pixel-precise fidelity
/// - Top section:
///   * Kaaba / landmark thumbnail container (58x58 dp)
///   * Request reference number (e.g. INB-2026-0015)
///   * Beneficiary with formatted relationship (e.g. عن الوالدة / فاطمة أحمد)
///   * Formatted creation date with calendar icon
///   * Semantic status badge (مكتملة، قيد التنفيذ، تحتاج إجراء) with icon
///   * Soft pill-shaped "عرض التفاصيل" button with directional chevron
/// - Bottom milestone section:
///   * Stage indicators separated by vertical divider
///   * Real status and workflow milestones
/// - Entire card is tappable and calls [onTap]
class RequesterRequestCard extends StatelessWidget {
  final RequesterRequestItemModel item;
  final VoidCallback onTap;

  const RequesterRequestCard({
    super.key,
    required this.item,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;
    final isDark = theme.brightness == Brightness.dark;
    final isRtl = Directionality.of(context) == TextDirection.rtl;

    final relationshipLabel = RequesterFormatters.formatRelationship(item.relationshipToBeneficiary, loc);
    final displayDate = RequesterFormatters.formatDate(item.createdAt);

    // Build relationship string: e.g. "عن الوالدة / فاطمة أحمد"
    String beneficiaryLine = item.beneficiaryName;
    if (relationshipLabel.isNotEmpty && relationshipLabel != item.relationshipToBeneficiary) {
      beneficiaryLine = '${loc.get('relationship_for')} $relationshipLabel / ${item.beneficiaryName}';
    }

    final status = UmrahRequestStatus.fromCode(item.currentStatus);
    final statusConfig = _resolveStatusConfig(status, loc, isDark);
    final milestoneConfig = _resolveMilestones(status, item, loc, isDark);

    final cardBg = isDark ? AppTheme.darkBgCard : Colors.white;
    final cardBorder = isDark ? AppTheme.darkBorder : AppTheme.borderColor;

    return Container(
      decoration: BoxDecoration(
        color: cardBg,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: cardBorder,
          width: 1,
        ),
        boxShadow: const [
          BoxShadow(
            color: Colors.black12,
            blurRadius: 10,
            offset: Offset(0, 3),
          ),
        ],
      ),
      child: Material(
        color: Colors.transparent,
        borderRadius: BorderRadius.circular(16),
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(16),
          splashColor: AppTheme.accentGold.withValues(alpha: 0.1),
          highlightColor: colorScheme.primary.withValues(alpha: 0.04),
          child: Padding(
            padding: const EdgeInsets.all(14.0),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                // =========================================================
                // TOP SECTION: Thumbnail + Details + Status + Action
                // =========================================================
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    // 1. Right Side (in RTL): Landmark / Kaaba Thumbnail
                    Container(
                      width: 58,
                      height: 58,
                      decoration: BoxDecoration(
                        color: isDark ? AppTheme.darkBgSubtle : AppTheme.primaryLight,
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(
                          color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
                          width: 1,
                        ),
                      ),
                      child: ClipRRect(
                        borderRadius: BorderRadius.circular(11),
                        child: Image.asset(
                          'assets/images/inaba_landing_background.webp',
                          fit: BoxFit.cover,
                          alignment: const Alignment(-0.65, -0.06),
                        ),
                      ),
                    ),
                    const SizedBox(width: 12),

                    // 2. Center Column: Request #, Beneficiary, Date
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          // Request Reference Number
                          Text(
                            item.requestNumber,
                            style: TextStyle(
                              fontSize: 13.5,
                              fontWeight: FontWeight.bold,
                              color: isDark ? AppTheme.darkTextMain : const Color(0xFF192520),
                              letterSpacing: 0.3,
                            ),
                          ),
                          const SizedBox(height: 3),

                          // Beneficiary with relationship (e.g. عن الوالدة / فاطمة أحمد)
                          Text(
                            beneficiaryLine,
                            style: TextStyle(
                              fontSize: 12.5,
                              fontWeight: FontWeight.w600,
                              color: isDark ? AppTheme.darkTextSecondary : const Color(0xFF374151),
                              height: 1.25,
                            ),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                          ),
                          const SizedBox(height: 5),

                          // Creation Date
                          if (displayDate.isNotEmpty)
                            Row(
                              children: [
                                Icon(
                                  Icons.calendar_today_outlined,
                                  size: 11.5,
                                  color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted,
                                ),
                                const SizedBox(width: 4),
                                Text(
                                  displayDate,
                                  style: TextStyle(
                                    fontSize: 11,
                                    color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted,
                                  ),
                                ),
                              ],
                            ),
                        ],
                      ),
                    ),
                    const SizedBox(width: 8),

                    // 3. Left Side (in RTL): Status Badge & Details Action Button
                    Column(
                      crossAxisAlignment: CrossAxisAlignment.end,
                      children: [
                        // Status Badge
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                          decoration: BoxDecoration(
                            color: statusConfig.bgColor,
                            borderRadius: BorderRadius.circular(20),
                            border: Border.all(
                              color: statusConfig.borderColor,
                              width: 0.8,
                            ),
                          ),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Icon(
                                statusConfig.icon,
                                size: 13,
                                color: statusConfig.textColor,
                              ),
                              const SizedBox(width: 4),
                              Text(
                                statusConfig.label,
                                style: TextStyle(
                                  fontSize: 11,
                                  fontWeight: FontWeight.bold,
                                  color: statusConfig.textColor,
                                ),
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(height: 8),

                        // Soft Pill-Shaped "عرض التفاصيل" Button
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4.5),
                          decoration: BoxDecoration(
                            color: isDark ? AppTheme.darkBgSubtle : const Color(0xFFF8FAF8),
                            borderRadius: BorderRadius.circular(20),
                            border: Border.all(
                              color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
                              width: 0.8,
                            ),
                          ),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Text(
                                loc.get('btn_view_details'),
                                style: TextStyle(
                                  fontSize: 11,
                                  fontWeight: FontWeight.bold,
                                  color: isDark ? AppTheme.darkTextMain : const Color(0xFF374151),
                                ),
                              ),
                              const SizedBox(width: 3),
                              Icon(
                                isRtl ? Icons.chevron_left_rounded : Icons.chevron_right_rounded,
                                size: 15,
                                color: isDark ? AppTheme.accentGold : colorScheme.primary,
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ],
                ),

                const SizedBox(height: 12),
                Divider(
                  height: 1,
                  color: isDark ? AppTheme.darkBorder : const Color(0xFFF0F4F2),
                ),
                const SizedBox(height: 10),

                // =========================================================
                // BOTTOM MILESTONE SECTION: Milestone 1 | Milestone 2
                // =========================================================
                Row(
                  children: [
                    // Right Milestone (Stage Status)
                    Expanded(
                      child: Row(
                        children: [
                          Icon(
                            milestoneConfig.rightIcon,
                            size: 14,
                            color: milestoneConfig.rightColor,
                          ),
                          const SizedBox(width: 6),
                          Expanded(
                            child: Text(
                              milestoneConfig.rightText,
                              style: TextStyle(
                                fontSize: 11,
                                fontWeight: FontWeight.w500,
                                color: isDark ? AppTheme.darkTextSecondary : const Color(0xFF4B5563),
                              ),
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                            ),
                          ),
                        ],
                      ),
                    ),

                    // Vertical Divider
                    Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 8.0),
                      child: Container(
                        height: 12,
                        width: 1,
                        color: isDark ? AppTheme.darkBorder : const Color(0xFFE5E7EB),
                      ),
                    ),

                    // Left Milestone (Secondary Detail / Output)
                    Expanded(
                      child: Row(
                        children: [
                          Icon(
                            milestoneConfig.leftIcon,
                            size: 13,
                            color: milestoneConfig.leftColor,
                          ),
                          const SizedBox(width: 6),
                          Expanded(
                            child: Text(
                              milestoneConfig.leftText,
                              style: TextStyle(
                                fontSize: 11,
                                fontWeight: FontWeight.w500,
                                color: isDark ? AppTheme.darkTextSecondary : const Color(0xFF4B5563),
                              ),
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  /// Resolves status badge styling and localized copy
  _StatusCardConfig _resolveStatusConfig(
    UmrahRequestStatus status,
    AppLocalizations loc,
    bool isDark,
  ) {
    switch (status) {
      case UmrahRequestStatus.completed:
        return _StatusCardConfig(
          label: loc.get('filter_completed_short'),
          icon: Icons.check_circle_rounded,
          textColor: isDark ? const Color(0xFF34D399) : const Color(0xFF065F46),
          bgColor: isDark ? const Color(0xFF064E3B).withValues(alpha: 0.35) : const Color(0xFFD1FAE5),
          borderColor: isDark ? const Color(0xFF059669) : const Color(0xFFA7F3D0),
        );
      case UmrahRequestStatus.inProgress:
      case UmrahRequestStatus.performerAssigned:
      case UmrahRequestStatus.approved:
        return _StatusCardConfig(
          label: loc.get('filter_in_progress'),
          icon: Icons.timelapse_rounded,
          textColor: isDark ? const Color(0xFF60A5FA) : const Color(0xFF1D4ED8),
          bgColor: isDark ? const Color(0xFF1E3A8A).withValues(alpha: 0.35) : const Color(0xFFDBEAFE),
          borderColor: isDark ? const Color(0xFF3B82F6) : const Color(0xFFBFDBFE),
        );
      case UmrahRequestStatus.needsUpdate:
        return _StatusCardConfig(
          label: loc.get('filter_needs_action_short'),
          icon: Icons.error_rounded,
          textColor: isDark ? const Color(0xFFFCD34D) : const Color(0xFFB45309),
          bgColor: isDark ? const Color(0xFF78350F).withValues(alpha: 0.35) : const Color(0xFFFEF3C7),
          borderColor: isDark ? const Color(0xFFD97706) : const Color(0xFFFDE68A),
        );
      case UmrahRequestStatus.rejected:
      case UmrahRequestStatus.cancelled:
        return _StatusCardConfig(
          label: status.localizedName(loc),
          icon: Icons.cancel_rounded,
          textColor: isDark ? const Color(0xFFF87171) : const Color(0xFFB91C1C),
          bgColor: isDark ? const Color(0xFF7F1D1D).withValues(alpha: 0.35) : const Color(0xFFFEE2E2),
          borderColor: isDark ? const Color(0xFFEF4444) : const Color(0xFFFECACA),
        );
      case UmrahRequestStatus.underReview:
      case UmrahRequestStatus.documentationReview:
      case UmrahRequestStatus.newStatus:
        return _StatusCardConfig(
          label: status.localizedName(loc),
          icon: Icons.schedule_rounded,
          textColor: isDark ? const Color(0xFF94A3B8) : const Color(0xFF475569),
          bgColor: isDark ? const Color(0xFF1E293B) : const Color(0xFFF1F5F9),
          borderColor: isDark ? const Color(0xFF334155) : const Color(0xFFE2E8F0),
        );
    }
  }

  /// Resolves the 2 milestone indicators for the card footer
  _MilestoneConfig _resolveMilestones(
    UmrahRequestStatus status,
    RequesterRequestItemModel item,
    AppLocalizations loc,
    bool isDark,
  ) {
    final greenColor = isDark ? const Color(0xFF34D399) : const Color(0xFF059669);
    final mutedColor = isDark ? AppTheme.darkTextMuted : AppTheme.textMuted;
    final amberColor = isDark ? const Color(0xFFFCD34D) : const Color(0xFFB45309);

    switch (status) {
      case UmrahRequestStatus.completed:
        return _MilestoneConfig(
          rightText: loc.get('req_milestone_completed'),
          rightIcon: Icons.check_circle_rounded,
          rightColor: greenColor,
          leftText: loc.get('req_milestone_certified'),
          leftIcon: Icons.description_outlined,
          leftColor: mutedColor,
        );
      case UmrahRequestStatus.inProgress:
        return _MilestoneConfig(
          rightText: loc.get('req_milestone_received'),
          rightIcon: Icons.check_circle_rounded,
          rightColor: greenColor,
          leftText: loc.get('req_milestone_permit'),
          leftIcon: Icons.hourglass_top_rounded,
          leftColor: mutedColor,
        );
      case UmrahRequestStatus.needsUpdate:
        return _MilestoneConfig(
          rightText: loc.get('req_milestone_action_required'),
          rightIcon: Icons.error_rounded,
          rightColor: amberColor,
          leftText: loc.get('req_milestone_payment'),
          leftIcon: Icons.credit_card_outlined,
          leftColor: mutedColor,
        );
      case UmrahRequestStatus.approved:
      case UmrahRequestStatus.performerAssigned:
        return _MilestoneConfig(
          rightText: loc.get('req_milestone_received'),
          rightIcon: Icons.check_circle_rounded,
          rightColor: greenColor,
          leftText: loc.get('req_milestone_review'),
          leftIcon: Icons.verified_user_outlined,
          leftColor: mutedColor,
        );
      case UmrahRequestStatus.underReview:
      case UmrahRequestStatus.documentationReview:
      case UmrahRequestStatus.newStatus:
      default:
        return _MilestoneConfig(
          rightText: loc.get('req_milestone_received'),
          rightIcon: Icons.check_circle_rounded,
          rightColor: greenColor,
          leftText: loc.get('req_milestone_review'),
          leftIcon: Icons.hourglass_top_rounded,
          leftColor: mutedColor,
        );
    }
  }
}

class _StatusCardConfig {
  final String label;
  final IconData icon;
  final Color textColor;
  final Color bgColor;
  final Color borderColor;

  const _StatusCardConfig({
    required this.label,
    required this.icon,
    required this.textColor,
    required this.bgColor,
    required this.borderColor,
  });
}

class _MilestoneConfig {
  final String rightText;
  final IconData rightIcon;
  final Color rightColor;
  final String leftText;
  final IconData leftIcon;
  final Color leftColor;

  const _MilestoneConfig({
    required this.rightText,
    required this.rightIcon,
    required this.rightColor,
    required this.leftText,
    required this.leftIcon,
    required this.leftColor,
  });
}
