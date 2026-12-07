import '../../../../app/localization/app_localizations.dart';

/// Centralized formatting helpers for the General Admin mobile module.
/// Maps raw backend values, enums, technical keys, and timestamps to localized user-facing presentation strings.
class AdminFormatters {
  AdminFormatters._();

  /// Formats beneficiary relationship (e.g., 'son_daughter', 'relative', 'agent').
  static String formatRelationship(AppLocalizations loc, String? raw) {
    if (raw == null || raw.trim().isEmpty) return '—';
    final key = 'rel_${raw.trim().toLowerCase()}';
    final translated = loc.get(key);
    return (translated != key && translated.isNotEmpty) ? translated : raw;
  }

  /// Formats beneficiary condition (e.g., 'deceased', 'unable').
  static String formatCondition(AppLocalizations loc, String? raw) {
    if (raw == null || raw.trim().isEmpty) return '—';
    final key = 'cond_${raw.trim().toLowerCase()}';
    final translated = loc.get(key);
    return (translated != key && translated.isNotEmpty) ? translated : raw;
  }

  /// Formats preferred period (e.g., 'asap', 'this_month', 'next_month', 'ramadan').
  static String formatPreferredPeriod(AppLocalizations loc, String? raw) {
    if (raw == null || raw.trim().isEmpty) return '—';
    final key = 'period_${raw.trim().toLowerCase()}';
    final translated = loc.get(key);
    return (translated != key && translated.isNotEmpty) ? translated : raw;
  }

  /// Formats identity type (e.g., 'national_id', 'iqama', 'passport', 'gulf_id').
  static String formatIdentityType(AppLocalizations loc, String? raw) {
    if (raw == null || raw.trim().isEmpty) return '—';
    final norm = raw.trim().toLowerCase();
    final key = 'id_type_$norm';
    final translated = loc.get(key);
    if (translated != key && translated.isNotEmpty) return translated;

    // Fallback checks
    if (norm == 'national_id' || norm == 'national') {
      final t = loc.get('id_type_national_id');
      if (t != 'id_type_national_id' && t.isNotEmpty) return t;
    }
    return raw;
  }

  /// Formats document type (e.g., 'death_certificate', 'medical_report', etc.).
  static String formatDocumentType(AppLocalizations loc, String? raw) {
    if (raw == null || raw.trim().isEmpty) return '—';
    final key = 'doc_type_${raw.trim().toLowerCase()}';
    final translated = loc.get(key);
    return (translated != key && translated.isNotEmpty) ? translated : raw;
  }

  /// Formats document or application verification status ('pending', 'approved', 'rejected').
  static String formatVerificationStatus(AppLocalizations loc, String? raw) {
    if (raw == null || raw.trim().isEmpty) return '—';
    final normalized = raw.trim().toLowerCase();
    if (normalized == 'verified') {
      final t = loc.get('verif_approved');
      if (t != 'verif_approved') return t;
    }
    final key = 'verif_$normalized';
    final translated = loc.get(key);
    return (translated != key && translated.isNotEmpty) ? translated : raw;
  }

  /// Formats request status ('new', 'under_review', 'approved', 'performer_assigned', etc.).
  static String formatRequestStatus(AppLocalizations loc, String? raw) {
    if (raw == null || raw.trim().isEmpty) return '—';
    final key = 'status_${raw.trim().toLowerCase()}';
    final translated = loc.get(key);
    return (translated != key && translated.isNotEmpty) ? translated : raw;
  }

  /// Formats account status ('active', 'suspended', 'pending').
  static String formatAccountStatus(AppLocalizations loc, String? raw) {
    if (raw == null || raw.trim().isEmpty) return '—';
    final key = 'user_status_${raw.trim().toLowerCase()}';
    final translated = loc.get(key);
    return (translated != key && translated.isNotEmpty) ? translated : raw;
  }

  /// Formats payment status ('paid_held_in_escrow', 'paid', 'held', 'pending', 'refunded', 'released', 'failed').
  static String formatPaymentStatus(AppLocalizations loc, String? raw) {
    if (raw == null || raw.trim().isEmpty) return '—';
    final norm = raw.trim().toLowerCase();

    if (norm == 'paid_held_in_escrow' || norm == 'held') {
      final t = loc.get('admin_pay_status_held');
      if (t != 'admin_pay_status_held' && t.isNotEmpty) return t;
    } else if (norm == 'released_to_performer' || norm == 'released') {
      final t = loc.get('admin_pay_status_released');
      if (t != 'admin_pay_status_released' && t.isNotEmpty) return t;
    } else if (norm == 'refunded') {
      final t = loc.get('admin_pay_status_refunded');
      if (t != 'admin_pay_status_refunded' && t.isNotEmpty) return t;
    } else if (norm == 'pending') {
      final t = loc.get('admin_pay_status_pending');
      if (t != 'admin_pay_status_pending' && t.isNotEmpty) return t;
    }

    final altKey = 'admin_pay_status_$norm';
    final altTranslated = loc.get(altKey);
    if (altTranslated != altKey && altTranslated.isNotEmpty) return altTranslated;

    final key = 'pay_status_$norm';
    final translated = loc.get(key);
    if (translated != key && translated.isNotEmpty) return translated;

    return raw.replaceAll('_', ' ');
  }

  /// Formats escrow status ('held', 'released', 'refunded', 'disputed').
  static String formatEscrowStatus(AppLocalizations loc, String? raw) {
    if (raw == null || raw.trim().isEmpty) return '—';
    final norm = raw.trim().toLowerCase();
    final key = 'escrow_$norm';
    final translated = loc.get(key);
    if (translated != key && translated.isNotEmpty) return translated;

    return formatPaymentStatus(loc, raw);
  }

  /// Formats payment method ('card_simulation', 'credit_card', 'card', 'bank_transfer', 'apple_pay', 'mada').
  static String formatPaymentMethod(AppLocalizations loc, String? raw) {
    if (raw == null || raw.trim().isEmpty) return '—';
    final norm = raw.trim().toLowerCase();

    if (norm == 'card_simulation' || norm.contains('simulation')) {
      final t = loc.get('payment_method_card_simulation');
      if (t != 'payment_method_card_simulation' && t.isNotEmpty) return t;
    }

    final altPaymentKey = 'payment_method_$norm';
    final altPaymentTranslated = loc.get(altPaymentKey);
    if (altPaymentTranslated != altPaymentKey && altPaymentTranslated.isNotEmpty) return altPaymentTranslated;

    final key = 'pay_method_$norm';
    final translated = loc.get(key);
    if (translated != key && translated.isNotEmpty) return translated;

    if (norm == 'card' || norm == 'credit_card') {
      final t = loc.get('credit_card');
      if (t != 'credit_card' && t.isNotEmpty) return t;
    }

    return raw.replaceAll('_', ' ');
  }

  /// Formats user role ('admin', 'requester', 'performer', 'supervisor').
  static String formatRole(AppLocalizations loc, String? raw) {
    if (raw == null || raw.trim().isEmpty) return '—';
    final norm = raw.trim().toLowerCase();

    final altKey = 'admin_role_$norm';
    final altTranslated = loc.get(altKey);
    if (altTranslated != altKey && altTranslated.isNotEmpty) return altTranslated;

    final key = 'role_$norm';
    final translated = loc.get(key);
    if (translated != key && translated.isNotEmpty) return translated;

    return raw;
  }

  /// Formats performer application status ('pending_review', 'approved', 'rejected', 'suspended').
  static String formatPerformerApplicationStatus(AppLocalizations loc, String? raw) {
    if (raw == null || raw.trim().isEmpty) return '—';
    final norm = raw.trim().toLowerCase();
    final key = 'perf_status_$norm';
    final translated = loc.get(key);
    if (translated != key && translated.isNotEmpty) return translated;

    return formatVerificationStatus(loc, raw);
  }

  /// Formats assignment status ('assigned', 'accepted', 'declined', 'in_progress', 'completed', 'cancelled', 'reassigned').
  static String formatAssignmentStatus(AppLocalizations loc, String? raw) {
    if (raw == null || raw.trim().isEmpty) return '—';
    final norm = raw.trim().toLowerCase();

    final altKey = 'admin_assign_status_$norm';
    final altTranslated = loc.get(altKey);
    if (altTranslated != altKey && altTranslated.isNotEmpty) return altTranslated;

    final key = 'assign_status_$norm';
    final translated = loc.get(key);
    if (translated != key && translated.isNotEmpty) return translated;

    return raw.replaceAll('_', ' ');
  }

  /// Formats administrative and system audit event keys.
  static String formatAuditEvent(AppLocalizations loc, String? raw) {
    if (raw == null || raw.trim().isEmpty) return '—';
    final key = 'audit_${raw.trim().toLowerCase()}';
    final translated = loc.get(key);
    if (translated != key && translated.isNotEmpty) return translated;
    return raw.replaceAll('_', ' ');
  }

  /// Formats a request status transition (e.g., 'new' ➔ 'under_review') with directionality.
  static String formatStatusTransition(
    AppLocalizations loc,
    String? oldStatus,
    String? newStatus, {
    bool isRtl = false,
  }) {
    final hasOld = oldStatus != null && oldStatus.trim().isNotEmpty && oldStatus != '—';
    final oldLabel = hasOld ? formatRequestStatus(loc, oldStatus) : null;
    final newLabel = formatRequestStatus(loc, newStatus);
    final arrow = isRtl ? '⮜' : '➔';

    if (oldLabel == null) {
      return newLabel;
    }
    return '$oldLabel $arrow $newLabel';
  }

  /// Formats a date string (YYYY-MM-DD or ISO 8601) with bidirectional isolation.
  static String formatDate(AppLocalizations loc, String? raw) {
    if (raw == null || raw.trim().isEmpty || raw.trim() == '—') return '—';
    final clean = raw.trim();
    try {
      final parsed = DateTime.tryParse(clean);
      if (parsed != null) {
        final y = parsed.year.toString().padLeft(4, '0');
        final m = parsed.month.toString().padLeft(2, '0');
        final d = parsed.day.toString().padLeft(2, '0');
        final formatted = '$y-$m-$d';
        return '\u2066\u200E$formatted\u200E\u2069';
      }
    } catch (_) {}
    return '\u2066\u200E$clean\u200E\u2069';
  }

  /// Formats a timestamp (YYYY-MM-DD HH:mm:ss or ISO 8601) with bidirectional isolation.
  static String formatDateTime(AppLocalizations loc, String? raw) {
    if (raw == null || raw.trim().isEmpty || raw.trim() == '—') return '—';
    final clean = raw.trim();
    try {
      final parsed = DateTime.tryParse(clean);
      if (parsed != null) {
        final y = parsed.year.toString().padLeft(4, '0');
        final m = parsed.month.toString().padLeft(2, '0');
        final d = parsed.day.toString().padLeft(2, '0');
        final hh = parsed.hour.toString().padLeft(2, '0');
        final mm = parsed.minute.toString().padLeft(2, '0');
        final formatted = '$y-$m-$d $hh:$mm';
        return '\u2066\u200E$formatted\u200E\u2069';
      }
    } catch (_) {}
    return '\u2066\u200E$clean\u200E\u2069';
  }

  /// Formats a time string (HH:mm) with bidirectional isolation.
  static String formatTime(AppLocalizations loc, String? raw) {
    if (raw == null || raw.trim().isEmpty || raw.trim() == '—') return '—';
    final clean = raw.trim();
    try {
      final parsed = DateTime.tryParse(clean);
      if (parsed != null) {
        final hh = parsed.hour.toString().padLeft(2, '0');
        final mm = parsed.minute.toString().padLeft(2, '0');
        final formatted = '$hh:$mm';
        return '\u2066\u200E$formatted\u200E\u2069';
      }
    } catch (_) {}
    return '\u2066\u200E$clean\u200E\u2069';
  }
}
