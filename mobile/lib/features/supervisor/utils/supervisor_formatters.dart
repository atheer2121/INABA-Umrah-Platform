import '../../../../app/localization/app_localizations.dart';

/// Centralized formatting helpers for the INABA Field Supervisor / Reviewer module.
/// Standardizes bidirectional date isolation, localized ritual stages, verification actions,
/// review decisions, beneficiary conditions, and backend enums across all 4 supported languages:
/// Arabic (ar), English (en), Indonesian (id), and Urdu (ur).
class SupervisorFormatters {
  SupervisorFormatters._();

  /// Formats a date string (YYYY-MM-DD or ISO 8601) with bidirectional Unicode isolation.
  /// Protects against scrambled year/month/day digits in RTL locales (Arabic and Urdu).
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

  /// Formats a timestamp (YYYY-MM-DD HH:mm:ss or ISO 8601) with bidirectional Unicode isolation.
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

  /// Formats canonical ritual stages (Ihram, Tawaf, Sa'i, Halq/Taqsir, Completed).
  static String formatRitualStage(AppLocalizations loc, String? stageKey, {int? stepOrder}) {
    if (stageKey == null || stageKey.trim().isEmpty) {
      if (stepOrder != null && stepOrder >= 1 && stepOrder <= 4) {
        return switch (stepOrder) {
          1 => loc.get('perf_evidence_stage_ihram'),
          2 => loc.get('perf_evidence_stage_tawaf'),
          3 => loc.get('perf_evidence_stage_sai'),
          4 => loc.get('perf_evidence_stage_halq'),
          _ => 'Stage $stepOrder',
        };
      }
      return '—';
    }

    final norm = stageKey.trim().toLowerCase();
    return switch (norm) {
      'ihram' || '1' => loc.get('perf_evidence_stage_ihram'),
      'tawaf' || '2' => loc.get('perf_evidence_stage_tawaf'),
      'sai' || 'sa\'i' || '3' => loc.get('perf_evidence_stage_sai'),
      'halq' || 'taqsir' || 'halq_taqsir' || '4' => loc.get('perf_evidence_stage_halq'),
      'completed' => loc.get('perf_exec_stage_completed_badge'),
      _ => stageKey,
    };
  }

  /// Formats evidence verification status ('pending', 'verified', 'rejected').
  static String formatEvidenceVerificationStatus(AppLocalizations loc, String? status) {
    if (status == null || status.trim().isEmpty) return '—';
    final norm = status.trim().toLowerCase();
    return switch (norm) {
      'verified' || 'approved' => loc.get('verif_approved'),
      'rejected' => loc.get('verif_rejected'),
      'pending' => loc.get('verif_pending'),
      _ => status,
    };
  }

  /// Formats supervisor review decision ('verified', 'approved', 'rejected', 'changes_requested').
  static String formatReviewDecision(AppLocalizations loc, String? decision) {
    if (decision == null || decision.trim().isEmpty) return '—';
    final norm = decision.trim().toLowerCase();
    return switch (norm) {
      'verified' || 'approved' => loc.get('verif_approved'),
      'rejected' => loc.get('verif_rejected'),
      'pending' || 'under_review' => loc.get('verif_pending'),
      _ => decision,
    };
  }

  /// Formats beneficiary health/vital condition ('deceased', 'unable', etc.).
  static String formatBeneficiaryCondition(AppLocalizations loc, String? raw) {
    if (raw == null || raw.trim().isEmpty) return '—';
    final norm = raw.trim().toLowerCase();
    final key = 'cond_$norm';
    final translated = loc.get(key);
    if (translated != key && translated.isNotEmpty) return translated;
    return raw;
  }

  /// Formats assignment status ('assigned', 'accepted', 'in_progress', 'completed', 'declined', 'cancelled', 'reassigned').
  static String formatAssignmentStatus(AppLocalizations loc, String? status) {
    if (status == null || status.trim().isEmpty) return '—';
    final norm = status.trim().toLowerCase();

    final altKey = 'admin_assign_status_$norm';
    final altTranslated = loc.get(altKey);
    if (altTranslated != altKey && altTranslated.isNotEmpty) return altTranslated;

    final key = 'assign_status_$norm';
    final translated = loc.get(key);
    if (translated != key && translated.isNotEmpty) return translated;

    return status.replaceAll('_', ' ');
  }

  /// Formats supervisor actions (e.g., 'verified', 'rejected', 'reviewed', 'assigned').
  static String formatAction(AppLocalizations loc, String? action) {
    if (action == null || action.trim().isEmpty) return '—';
    final norm = action.trim().toLowerCase();
    return switch (norm) {
      'verified' || 'approved' => loc.get('verif_approved'),
      'rejected' => loc.get('verif_rejected'),
      'pending' => loc.get('verif_pending'),
      _ => action.replaceAll('_', ' '),
    };
  }

  /// Formats performer years of experience with four-language awareness.
  static String formatExperienceYears(AppLocalizations loc, int years) {
    if (years <= 0) return '';
    final template = loc.get('perf_experience_years_label');
    if (template != 'perf_experience_years_label' && template.contains(':years')) {
      return template.replaceAll(':years', years.toString());
    }
    // Default fallback
    if (loc.isAr) return 'خبرة $years سنوات';
    if (loc.isUr) return '$years سال کا تجربہ';
    if (loc.isId) return 'Pengalaman $years tahun';
    return '$years y experience';
  }
}

