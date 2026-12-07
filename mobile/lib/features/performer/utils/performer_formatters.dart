import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';

/// Centralized Formatters for Performer UI Enums and Backend Entities
class PerformerFormatters {
  /// Localizes beneficiary condition strings like 'deceased', 'sick', 'elderly'
  static String formatCondition(AppLocalizations loc, String? rawCondition) {
    if (rawCondition == null || rawCondition.trim().isEmpty) {
      return '';
    }
    final normalized = rawCondition.trim().toLowerCase();
    switch (normalized) {
      case 'deceased':
        return loc.get('beneficiary_condition_deceased');
      case 'sick':
        return loc.get('beneficiary_condition_sick');
      case 'elderly':
        return loc.get('beneficiary_condition_elderly');
      case 'unable':
        return loc.get('beneficiary_condition_unable');
      case 'ill_incapacitated':
        return loc.get('beneficiary_condition_ill_incapacitated');
      case 'other':
        return loc.get('beneficiary_condition_other');
      default:
        return rawCondition;
    }
  }

  /// Formats raw relationship enum codes (e.g. 'son_daughter', 'parent', 'spouse') to localized labels across 4 languages
  static String formatRelationship(AppLocalizations loc, String? raw) {
    if (raw == null || raw.trim().isEmpty) return '—';
    final normalized = raw.trim().toLowerCase();

    // 1. Try localized key lookups in app_localizations (rel_* or relationship_*)
    final relKey = 'rel_$normalized';
    final translated = loc.get(relKey);
    if (translated.isNotEmpty && translated != relKey) {
      return translated;
    }

    final relationshipKey = 'relationship_$normalized';
    final translatedRel = loc.get(relationshipKey);
    if (translatedRel.isNotEmpty && translatedRel != relationshipKey) {
      return translatedRel;
    }

    // 2. Comprehensive 4-language presentation-level mapping
    switch (loc.locale.languageCode) {
      case 'ar':
        switch (normalized) {
          case 'son_daughter':
            return 'ابن / ابنة';
          case 'parent':
            return 'والد / والدة';
          case 'brother_sister':
            return 'أخ / أخت';
          case 'spouse':
            return 'زوج / زوجة';
          case 'relative':
            return 'قريب';
          case 'agent':
          case 'legal_agent':
            return 'وكيل شرعي';
          case 'father':
            return 'والد';
          case 'mother':
            return 'والدة';
          case 'grandfather':
            return 'جد';
          case 'grandmother':
            return 'جدة';
          case 'husband':
            return 'زوج';
          case 'wife':
            return 'زوجة';
          case 'son':
            return 'ابن';
          case 'daughter':
            return 'ابنة';
          case 'brother':
            return 'أخ';
          case 'sister':
            return 'أخت';
          case 'uncle':
            return 'عم / خال';
          case 'aunt':
            return 'عمة / خالة';
          case 'self':
            return 'صاحب الطلب نفسه';
          case 'friend':
            return 'صديق';
          case 'other':
            return 'صلة أخرى';
        }
        break;

      case 'id':
        switch (normalized) {
          case 'son_daughter':
            return 'Anak Laki-laki / Perempuan';
          case 'parent':
            return 'Orang Tua (Ayah / Ibu)';
          case 'brother_sister':
            return 'Saudara Laki-laki / Perempuan';
          case 'spouse':
            return 'Pasangan (Suami / Istri)';
          case 'relative':
            return 'Kerabat';
          case 'agent':
          case 'legal_agent':
            return 'Wakil Sah';
          case 'self':
            return 'Diri Sendiri (Pemohon)';
          case 'father':
            return 'Ayah';
          case 'mother':
            return 'Ibu';
          case 'grandfather':
            return 'Kakek';
          case 'grandmother':
            return 'Nenek';
          case 'husband':
            return 'Suami';
          case 'wife':
            return 'Istri';
          case 'son':
            return 'Anak Laki-laki';
          case 'daughter':
            return 'Anak Perempuan';
          case 'brother':
            return 'Saudara Laki-laki';
          case 'sister':
            return 'Saudara Perempuan';
          case 'uncle':
            return 'Paman';
          case 'aunt':
            return 'Bibi';
          case 'friend':
            return 'Sahabat / Rekan';
          case 'other':
            return 'Hubungan Lainnya';
        }
        break;

      case 'ur':
        switch (normalized) {
          case 'son_daughter':
            return 'بیٹا / بیٹی';
          case 'parent':
            return 'والد / والدہ';
          case 'brother_sister':
            return 'بھائی / بہن';
          case 'spouse':
            return 'شوہر / بیوی';
          case 'relative':
            return 'قریب / رشتہ دار';
          case 'agent':
          case 'legal_agent':
            return 'شرعی وکیل';
          case 'self':
            return 'سائل خود (صاحبِ درخواست)';
          case 'father':
            return 'والد';
          case 'mother':
            return 'والدہ';
          case 'grandfather':
            return 'دادا / نانا';
          case 'grandmother':
            return 'دادی / نانی';
          case 'husband':
            return 'شوہر';
          case 'wife':
            return 'زوجہ';
          case 'son':
            return 'بیٹا';
          case 'daughter':
            return 'بیٹی';
          case 'brother':
            return 'بھائی';
          case 'sister':
            return 'بہن';
          case 'uncle':
            return 'چچا / ماموں';
          case 'aunt':
            return 'پھوپھی / خالہ';
          case 'friend':
            return 'دوست';
          case 'other':
            return 'دیگر رشتہ داری';
        }
        break;

      case 'en':
      default:
        switch (normalized) {
          case 'son_daughter':
            return 'Son / Daughter';
          case 'parent':
            return 'Parent (Father / Mother)';
          case 'brother_sister':
            return 'Brother / Sister';
          case 'spouse':
            return 'Spouse (Husband / Wife)';
          case 'relative':
            return 'Relative';
          case 'agent':
          case 'legal_agent':
            return 'Legal Agent';
          case 'self':
            return 'Self (Requester)';
          case 'father':
            return 'Father';
          case 'mother':
            return 'Mother';
          case 'grandfather':
            return 'Grandfather';
          case 'grandmother':
            return 'Grandmother';
          case 'husband':
            return 'Husband';
          case 'wife':
            return 'Wife';
          case 'son':
            return 'Son';
          case 'daughter':
            return 'Daughter';
          case 'brother':
            return 'Brother';
          case 'sister':
            return 'Sister';
          case 'uncle':
            return 'Uncle';
          case 'aunt':
            return 'Aunt';
          case 'friend':
            return 'Friend';
          case 'other':
            return 'Other Relationship';
        }
        break;
    }

    // Safe fallback for unknown values: humanize words instead of showing raw identifier
    final words = normalized.split('_');
    return words.map((w) => w.isNotEmpty ? '${w[0].toUpperCase()}${w.substring(1)}' : '').join(' ');
  }

  /// Localizes assignment status strings like 'assigned', 'accepted', 'in_progress', 'completed'
  static String formatStatus(AppLocalizations loc, String? status) {
    if (status == null || status.trim().isEmpty) {
      return loc.get('perf_filter_assigned');
    }
    final normalized = status.trim().toLowerCase();
    switch (normalized) {
      case 'completed':
        return loc.get('perf_filter_completed');
      case 'in_progress':
        return loc.get('perf_filter_in_progress');
      case 'accepted':
        return loc.get('perf_filter_accepted');
      case 'assigned':
        return loc.get('perf_filter_assigned');
      case 'declined':
        return loc.get('perf_filter_declined');
      default:
        return status;
    }
  }

  /// Maps status to canonical design system colors
  static Color statusColor(String? status) {
    final normalized = status?.trim().toLowerCase();
    switch (normalized) {
      case 'completed':
        return const Color(0xFF10B981); // Emerald
      case 'in_progress':
        return const Color(0xFF3B82F6); // Blue
      case 'accepted':
        return const Color(0xFF8B5CF6); // Purple
      case 'assigned':
        return const Color(0xFFF59E0B); // Amber
      case 'declined':
        return const Color(0xFFEF4444); // Red
      default:
        return const Color(0xFF6B7280); // Gray
    }
  }
}
