import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:inaba_mobile/app/localization/app_localizations.dart';
import 'package:inaba_mobile/features/supervisor/models/supervisor_assignment_models.dart';
import 'package:inaba_mobile/features/supervisor/utils/supervisor_formatters.dart';

void main() {
  group('Task 1 & 2 — Supervisor Assignment Models & Execution Dates', () {
    test('SupervisorAssignmentItem parses preferred and approved execution dates with legacy defaults', () {
      final json = {
        'id': 101,
        'request_id': 55,
        'request_number': 'INB-2026-0055',
        'assignment_status': 'in_progress',
        'assigned_at': '2026-11-05 10:00:00',
        'responded_at': '2026-11-05 10:30:00',
        'completed_at': '',
        'preferred_date': '2026-11-15',
        'approved_execution_date': '2026-11-18',
        'performer': {
          'id': 12,
          'full_name': 'Ahmad Performer',
          'phone_number': '+966551234567',
          'avatar_url': 'https://inaba.sa/uploads/avatars/p12.jpg',
        },
        'beneficiary': {
          'full_name': 'Beneficiary Ali',
          'condition_type': 'deceased',
        },
        'ritual_progress': {
          'completed_steps': 2,
          'total_steps': 4,
          'percentage': 50,
          'current_stage_order': 3,
          'current_stage_key': 'sai',
        },
      };

      final item = SupervisorAssignmentItem.fromJson(json);
      expect(item.id, 101);
      expect(item.requestId, 55);
      expect(item.requestNumber, 'INB-2026-0055');
      expect(item.preferredDate, '2026-11-15');
      expect(item.approvedExecutionDate, '2026-11-18');
      expect(item.performer.avatarUrl, 'https://inaba.sa/uploads/avatars/p12.jpg');
      expect(item.beneficiary.conditionType, 'deceased');

      // Test legacy nullable fallback
      final legacyJson = {
        'id': 102,
        'request_id': 56,
        'request_number': 'INB-2026-0056',
        'assignment_status': 'assigned',
        'assigned_at': '2026-11-01',
        'responded_at': '',
        'completed_at': '',
      };
      final legacyItem = SupervisorAssignmentItem.fromJson(legacyJson);
      expect(legacyItem.preferredDate, '');
      expect(legacyItem.approvedExecutionDate, '');
    });

    test('SupervisorAssignmentDetails parses complete inspection details and dates', () {
      final json = {
        'assignment': {
          'id': 201,
          'assignment_id': 201,
          'request_id': 88,
          'request_number': 'INB-2026-0088',
          'request_status': 'in_progress',
          'assignment_status': 'accepted',
          'preferred_date': '2026-11-20',
          'approved_execution_date': '2026-11-22',
          'assigned_at': '2026-11-02 09:00:00',
          'accepted_at': '2026-11-02 09:15:00',
          'started_at': '2026-11-02 10:00:00',
          'completed_at': '',
          'reassignment_reason': '',
        },
        'performer': {
          'id': 34,
          'full_name': 'Omar Performer',
          'phone_number': '+966559876543',
          'email': 'omar@inaba.sa',
          'experience_years': 4,
          'avatar_url': 'uploads/avatars/omar.jpg',
        },
        'beneficiary': {
          'full_name': 'Fatima Beneficiary',
          'condition_type': 'unable',
        },
        'requester': {
          'full_name': 'Zayd Requester',
        },
        'metrics': {
          'completed_steps': 1,
          'total_steps': 4,
          'progress_percentage': 25,
          'pending_evidences': 1,
          'verified_evidences': 1,
          'rejected_evidences': 0,
          'total_evidences': 2,
        },
        'steps': [],
        'timeline': [],
      };

      final details = SupervisorAssignmentDetails.fromJson(json);
      expect(details.id, 201);
      expect(details.requestNumber, 'INB-2026-0088');
      expect(details.preferredDate, '2026-11-20');
      expect(details.approvedExecutionDate, '2026-11-22');
      expect(details.performer.experienceYears, 4);
      expect(details.performer.avatarUrl, contains('omar.jpg'));
      expect(details.beneficiary.conditionType, 'unable');
      expect(details.requesterName, 'Zayd Requester');
    });
  });

  group('Task 4 — SupervisorFormatters & Bidirectional Unicode Isolation', () {
    final locAr = AppLocalizations(const Locale('ar'));
    final locEn = AppLocalizations(const Locale('en'));
    final locUr = AppLocalizations(const Locale('ur'));
    final locId = AppLocalizations(const Locale('id'));

    test('formatDate isolates YYYY-MM-DD preventing RTL digit scramble', () {
      const rawDate = '2026-11-18';
      final formattedAr = SupervisorFormatters.formatDate(locAr, rawDate);
      expect(formattedAr, contains('\u2066\u200E2026-11-18\u200E\u2069'));

      final formattedEn = SupervisorFormatters.formatDate(locEn, rawDate);
      expect(formattedEn, contains('\u2066\u200E2026-11-18\u200E\u2069'));

      expect(SupervisorFormatters.formatDate(locAr, null), '—');
      expect(SupervisorFormatters.formatDate(locAr, ''), '—');
    });

    test('formatDateTime isolates timestamp properly', () {
      const rawDt = '2026-11-18 14:30:00';
      final formatted = SupervisorFormatters.formatDateTime(locAr, rawDt);
      expect(formatted, contains('\u2066\u200E2026-11-18 14:30\u200E\u2069'));
    });

    test('formatRitualStage localizes stages in all four languages', () {
      expect(SupervisorFormatters.formatRitualStage(locAr, 'ihram'), 'الإحرام');
      expect(SupervisorFormatters.formatRitualStage(locEn, 'ihram'), 'Ihram');

      expect(SupervisorFormatters.formatRitualStage(locAr, 'tawaf'), 'الطواف');
      expect(SupervisorFormatters.formatRitualStage(locEn, 'tawaf'), 'Tawaf');

      expect(SupervisorFormatters.formatRitualStage(locAr, 'sai'), 'السعي');
      expect(SupervisorFormatters.formatRitualStage(locEn, 'sai'), "Sa'i");

      expect(SupervisorFormatters.formatRitualStage(locAr, 'halq'), 'الحلق أو التقصير');
      expect(SupervisorFormatters.formatRitualStage(locEn, 'halq'), 'Halq / Taqsir');
    });

    test('formatBeneficiaryCondition maps enums accurately across locales', () {
      expect(SupervisorFormatters.formatBeneficiaryCondition(locAr, 'deceased'), 'متوفى');
      expect(SupervisorFormatters.formatBeneficiaryCondition(locEn, 'deceased'), 'Deceased');
      expect(SupervisorFormatters.formatBeneficiaryCondition(locId, 'deceased'), 'Meninggal Dunia');

      expect(SupervisorFormatters.formatBeneficiaryCondition(locAr, 'unable'), locAr.get('cond_unable'));
      expect(SupervisorFormatters.formatBeneficiaryCondition(locEn, 'unable'), locEn.get('cond_unable'));
    });

    test('formatEvidenceVerificationStatus and formatAction localize properly', () {
      expect(SupervisorFormatters.formatEvidenceVerificationStatus(locAr, 'verified'), locAr.get('verif_approved'));
      expect(SupervisorFormatters.formatEvidenceVerificationStatus(locEn, 'verified'), locEn.get('verif_approved'));
      expect(SupervisorFormatters.formatEvidenceVerificationStatus(locAr, 'rejected'), locAr.get('verif_rejected'));
      expect(SupervisorFormatters.formatEvidenceVerificationStatus(locEn, 'rejected'), locEn.get('verif_rejected'));
      expect(SupervisorFormatters.formatEvidenceVerificationStatus(locAr, 'pending'), locAr.get('verif_pending'));
      expect(SupervisorFormatters.formatEvidenceVerificationStatus(locEn, 'pending'), locEn.get('verif_pending'));

      expect(SupervisorFormatters.formatAction(locAr, 'verified'), locAr.get('verif_approved'));
      expect(SupervisorFormatters.formatAction(locEn, 'verified'), locEn.get('verif_approved'));
    });

    test('formatExperienceYears localizes across four languages', () {
      expect(SupervisorFormatters.formatExperienceYears(locAr, 5), contains('5'));
      expect(SupervisorFormatters.formatExperienceYears(locEn, 5), '5 y experience');
      expect(SupervisorFormatters.formatExperienceYears(locUr, 5), contains('5'));
      expect(SupervisorFormatters.formatExperienceYears(locId, 5), 'Pengalaman 5 tahun');
      expect(SupervisorFormatters.formatExperienceYears(locAr, 0), '');
    });
  });

  group('Task 6 — Four-Language Localization Dictionary Completeness', () {
    final locales = [
      const Locale('ar'),
      const Locale('en'),
      const Locale('ur'),
      const Locale('id'),
    ];

    const requiredKeys = [
      'supervisor_streaming_media',
      'supervisor_stream_error',
      'supervisor_file_size_kb',
      'supervisor_audio_recorded_note',
      'admin_assign_col_preferred_date',
      'perf_experience_years_label',
      'perf_approved_execution_date',
      'cond_deceased',
      'cond_unable',
      'verif_approved',
      'verif_rejected',
      'verif_pending',
    ];

    for (final loc in locales) {
      test('Language [${loc.languageCode}] contains all required supervisor keys without raw fallbacks', () {
        final localizations = AppLocalizations(loc);
        for (final key in requiredKeys) {
          final translated = localizations.get(key);
          expect(
            translated != key && translated.isNotEmpty,
            isTrue,
            reason: 'Key "$key" missing or untranslated in locale "${loc.languageCode}"',
          );
        }
      });
    }
  });
}
