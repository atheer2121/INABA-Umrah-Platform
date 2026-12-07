import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../core/models/user_model.dart';

/// Compact Performer Identity & Field Readiness Card (Phase M1.4)
///
/// Features:
/// - Strictly relies on authenticated user data only
/// - Displays real account identity (name, email, phone, active mobile role)
/// - Safe application status presentation (only if real data present, else neutral active status)
/// - Explains field operational readiness without fabricating fake counts/KPIs
class PerformerStatusCard extends StatelessWidget {
  final UserModel? user;
  final String? applicationStatus;

  const PerformerStatusCard({
    super.key,
    required this.user,
    this.applicationStatus,
  });

  String _resolveApplicationStatusLabel(AppLocalizations loc, String? status) {
    if (status == null || status.isEmpty) {
      return loc.get('status_active');
    }
    switch (status.toLowerCase().trim()) {
      case 'pending_review':
        return loc.get('perf_status_pending_review');
      case 'approved':
        return loc.get('perf_status_approved');
      case 'rejected':
        return loc.get('perf_status_rejected');
      case 'suspended':
        return loc.get('perf_status_suspended');
      default:
        return loc.get('status_active');
    }
  }

  Color _resolveStatusColor(ColorScheme colorScheme, String? status) {
    if (status == null || status.isEmpty) {
      return colorScheme.primary;
    }
    switch (status.toLowerCase().trim()) {
      case 'approved':
        return colorScheme.primary;
      case 'pending_review':
        return colorScheme.secondary;
      case 'rejected':
      case 'suspended':
        return colorScheme.error;
      default:
        return colorScheme.primary;
    }
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;

    final statusText = _resolveApplicationStatusLabel(loc, applicationStatus ?? user?.accountStatus);
    final statusColor = _resolveStatusColor(colorScheme, applicationStatus ?? user?.accountStatus);

    return Container(
      decoration: BoxDecoration(
        color: colorScheme.surface,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: colorScheme.outlineVariant),
        boxShadow: [
          BoxShadow(
            color: colorScheme.shadow.withValues(alpha: 0.03),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          // Header: Identity Title & Status Badge
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
            child: Row(
              children: [
                Icon(Icons.badge_outlined, color: colorScheme.primary, size: 20),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    loc.get('perf_status_card_title'),
                    style: TextStyle(
                      fontSize: 14,
                      fontWeight: FontWeight.bold,
                      color: colorScheme.onSurface,
                    ),
                  ),
                ),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                  decoration: BoxDecoration(
                    color: statusColor.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(
                      color: statusColor.withValues(alpha: 0.4),
                      width: 0.9,
                    ),
                  ),
                  child: Text(
                    statusText,
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.bold,
                      color: statusColor,
                    ),
                  ),
                ),
              ],
            ),
          ),
          const Divider(height: 1),

          // Identity Details
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
            child: Column(
              children: [
                if (user?.email.isNotEmpty == true)
                  _buildDetailRow(
                    icon: Icons.alternate_email,
                    label: loc.get('auth_email_label'),
                    value: user!.email,
                    colorScheme: colorScheme,
                  ),
                if (user?.phoneNumber.isNotEmpty == true)
                  _buildDetailRow(
                    icon: Icons.phone_outlined,
                    label: loc.get('auth_phone_label'),
                    value: user!.phoneNumber,
                    colorScheme: colorScheme,
                  ),
                _buildDetailRow(
                  icon: Icons.security_outlined,
                  label: loc.get('account_roles_heading'),
                  value: loc.get('role_performer'),
                  colorScheme: colorScheme,
                  isLast: true,
                ),
              ],
            ),
          ),

          // Operational Readiness Notice (Field preparation info, NO fake KPI numbers)
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: colorScheme.primary.withValues(alpha: 0.04),
              borderRadius: const BorderRadius.vertical(bottom: Radius.circular(16)),
              border: Border(
                top: BorderSide(color: colorScheme.outlineVariant.withValues(alpha: 0.6)),
              ),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Icon(Icons.info_outline, size: 16, color: colorScheme.secondary),
                    const SizedBox(width: 8),
                    Text(
                      loc.get('perf_readiness_title'),
                      style: TextStyle(
                        fontSize: 12.5,
                        fontWeight: FontWeight.bold,
                        color: colorScheme.onSurface,
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 6),
                Text(
                  loc.get('perf_readiness_desc'),
                  style: TextStyle(
                    fontSize: 11.5,
                    color: colorScheme.onSurfaceVariant,
                    height: 1.45,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildDetailRow({
    required IconData icon,
    required String label,
    required String value,
    required ColorScheme colorScheme,
    bool isLast = false,
  }) {
    return Padding(
      padding: EdgeInsets.only(bottom: isLast ? 0 : 10.0),
      child: Row(
        children: [
          Icon(icon, size: 16, color: colorScheme.onSurfaceVariant),
          const SizedBox(width: 8),
          Text(
            label,
            style: TextStyle(
              fontSize: 12,
              color: colorScheme.onSurfaceVariant,
            ),
          ),
          const Spacer(),
          Text(
            value,
            style: TextStyle(
              fontSize: 12.5,
              fontWeight: FontWeight.w600,
              color: colorScheme.onSurface,
            ),
          ),
        ],
      ),
    );
  }
}
