import '../../../app/localization/app_localizations.dart';

/// Centralized presentation and formatting utilities for Requester feature (Phase M2.3)
class RequesterFormatters {
  RequesterFormatters._();

  /// Formats raw database timestamp strings (e.g., '2026-10-19 06:18:21')
  /// into a clean, human-readable date.
  /// Preserves source timezone behavior without artificial offsets.
  static String formatDate(String? rawDate, {bool includeTime = false}) {
    if (rawDate == null || rawDate.trim().isEmpty) return '';
    try {
      final normalized = rawDate.contains('T') ? rawDate : rawDate.replaceFirst(' ', 'T');
      final dt = DateTime.tryParse(normalized);
      if (dt == null) {
        final parts = rawDate.trim().split(' ');
        return parts.isNotEmpty ? parts.first : rawDate;
      }
      final y = dt.year.toString().padLeft(4, '0');
      final m = dt.month.toString().padLeft(2, '0');
      final d = dt.day.toString().padLeft(2, '0');
      if (!includeTime) {
        return '$y-$m-$d';
      }
      final hh = dt.hour.toString().padLeft(2, '0');
      final mm = dt.minute.toString().padLeft(2, '0');
      return '$y-$m-$d $hh:$mm';
    } catch (_) {
      return rawDate;
    }
  }

  /// Formats beneficiary condition enum code to localized label
  static String formatCondition(String? condition, AppLocalizations loc) {
    if (condition == null || condition.trim().isEmpty) return '';
    final c = condition.toLowerCase().trim();
    if (c == 'deceased') return loc.get('condition_deceased');
    if (c == 'unable') return loc.get('condition_unable');
    return condition;
  }

  /// Formats relationship enum code to localized label
  static String formatRelationship(String? relationship, AppLocalizations loc) {
    if (relationship == null || relationship.trim().isEmpty) return '';
    final r = relationship.toLowerCase().trim();
    switch (r) {
      case 'son_daughter':
        return loc.get('rel_son_daughter');
      case 'parent':
        return loc.get('rel_parent');
      case 'brother_sister':
        return loc.get('rel_brother_sister');
      case 'spouse':
        return loc.get('rel_spouse');
      case 'relative':
        return loc.get('rel_relative');
      case 'agent':
        return loc.get('rel_agent');
      default:
        return relationship;
    }
  }

  /// Formats preferred period enum code to localized label
  static String formatPeriod(String? period, AppLocalizations loc) {
    if (period == null || period.trim().isEmpty) return '';
    final p = period.toLowerCase().trim();
    switch (p) {
      case 'asap':
        return loc.get('period_asap');
      case 'this_month':
        return loc.get('period_this_month');
      case 'next_month':
        return loc.get('period_next_month');
      case 'ramadan':
        return loc.get('period_ramadan');
      default:
        return period;
    }
  }

  /// Formats document type code to localized label
  static String formatDocumentType(String? docType, AppLocalizations loc) {
    if (docType == null || docType.trim().isEmpty) return '';
    final dt = docType.toLowerCase().trim();
    switch (dt) {
      case 'death_certificate':
        return loc.get('doc_death_certificate');
      case 'medical_report':
        return loc.get('doc_medical_report');
      case 'beneficiary_id':
        return loc.get('doc_beneficiary_id');
      default:
        return loc.get('doc_other');
    }
  }

  /// Formats document verification status
  static String formatDocumentStatus(String? status, AppLocalizations loc) {
    if (status == null || status.trim().isEmpty) return loc.get('doc_pending');
    final s = status.toLowerCase().trim();
    switch (s) {
      case 'verified':
        return loc.get('doc_verified');
      case 'rejected':
        return loc.get('doc_rejected');
      case 'pending':
      default:
        return loc.get('doc_pending');
    }
  }

  /// Formats file size in KB into friendly KB/MB
  static String formatFileSizeKb(int? kb) {
    if (kb == null || kb <= 0) return '';
    if (kb < 1024) return '$kb KB';
    return '${(kb / 1024).toStringAsFixed(1)} MB';
  }

  /// Formats byte sizes into friendly KB/MB
  static String formatFileSize(int? bytes) {
    if (bytes == null || bytes <= 0) return '';
    if (bytes < 1024) return '$bytes B';
    if (bytes < 1024 * 1024) {
      return '${(bytes / 1024).toStringAsFixed(1)} KB';
    }
    return '${(bytes / (1024 * 1024)).toStringAsFixed(1)} MB';
  }
}
