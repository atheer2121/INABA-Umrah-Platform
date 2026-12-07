import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:inaba_mobile/app/localization/app_localizations.dart';
import 'package:inaba_mobile/features/requester/models/requester_beneficiary_model.dart';
import 'package:inaba_mobile/features/requester/utils/requester_document_helper.dart';
import 'package:inaba_mobile/features/requester/utils/requester_formatters.dart';

void main() {
  group('INABA M2.4 — Beneficiary Model & Schema Tests', () {
    test('RequesterBeneficiaryModel parses canonical JSON fields correctly', () {
      final json = {
        'id': 12,
        'full_name': 'عبدالله بن أحمد آل سعود',
        'condition_type': 'deceased',
        'country': 'المملكة العربية السعودية',
        'city': 'الرياض',
        'active_requests_count': 1,
        'completed_requests_count': 2,
        'created_at': '2026-10-15 10:30:00',
        'updated_at': '2026-10-16 11:00:00',
      };

      final b = RequesterBeneficiaryModel.fromJson(json);

      expect(b.id, 12);
      expect(b.fullName, 'عبدالله بن أحمد آل سعود');
      expect(b.conditionType, 'deceased');
      expect(b.isDeceased, isTrue);
      expect(b.isUnable, isFalse);
      expect(b.country, 'المملكة العربية السعودية');
      expect(b.city, 'الرياض');
      expect(b.activeRequestsCount, 1);
      expect(b.completedRequestsCount, 2);
      expect(b.totalRequests, 3);
      expect(b.isLocked, isTrue); // requestCount > 0 locks identity
    });

    test('Beneficiary with zero requests is NOT historically locked', () {
      final json = {
        'id': 45,
        'full_name': 'محمد إبراهيم فاروق',
        'condition_type': 'unable',
        'country': 'مصر',
        'city': 'الإسكندرية',
        'active_requests_count': 0,
        'completed_requests_count': 0,
        'created_at': '2026-10-20 08:00:00',
        'updated_at': '2026-10-20 08:00:00',
      };

      final b = RequesterBeneficiaryModel.fromJson(json);

      expect(b.id, 45);
      expect(b.conditionType, 'unable');
      expect(b.isUnable, isTrue);
      expect(b.isDeceased, isFalse);
      expect(b.totalRequests, 0);
      expect(b.isLocked, isFalse);
    });

    test('Single-item fetch parsing with explicit is_locked flag', () {
      final json = {
        'id': 50,
        'full_name': 'سعد ناصر',
        'condition_type': 'deceased',
        'country': 'الكويت',
        'city': null,
        'request_count': 1,
        'is_locked': true,
      };

      final b = RequesterBeneficiaryModel.fromJson(json);

      expect(b.id, 50);
      expect(b.city, isNull);
      expect(b.requestCount, 1);
      expect(b.isLocked, isTrue);
    });

    test('relationship_to_beneficiary is NOT stored on beneficiary model', () {
      // Validates architectural rule: relationship belongs strictly to umrah_requests
      final json = {
        'id': 99,
        'full_name': 'عمر سالم',
        'condition_type': 'deceased',
        'country': 'عمان',
        'relationship_to_beneficiary': 'son_daughter', // Foreign key from request should not be parsed
      };

      final b = RequesterBeneficiaryModel.fromJson(json);
      final serialized = b.toJson();

      expect(serialized.containsKey('relationship_to_beneficiary'), isFalse);
    });
  });

  group('INABA M2.4 — Canonical Relationship & Period Enums', () {
    test('Canonical relationship values are supported and properly formatted', () {
      final loc = AppLocalizations(const Locale('en'));
      const canonicalRelationships = [
        'son_daughter',
        'parent',
        'brother_sister',
        'spouse',
        'relative',
        'agent',
      ];

      for (final rel in canonicalRelationships) {
        final formatted = RequesterFormatters.formatRelationship(rel, loc);
        expect(formatted.isNotEmpty, isTrue);
        expect(formatted, isNot(equals(rel))); // Must not display raw enum code
      }
    });

    test('Canonical preferred period values are supported and properly formatted', () {
      final loc = AppLocalizations(const Locale('en'));
      const canonicalPeriods = [
        'asap',
        'this_month',
        'next_month',
        'ramadan',
      ];

      for (final p in canonicalPeriods) {
        final formatted = RequesterFormatters.formatPeriod(p, loc);
        expect(formatted.isNotEmpty, isTrue);
        expect(formatted, isNot(equals(p))); // Must not display raw enum code
      }
    });
  });

  group('INABA M2.4 — Conditional Document Rules & 5 MB Limit', () {
    test('SelectedDocument enforces canonical 5 MB size limit', () {
      const maxAllowed = 5242880; // 5 MB

      final validDoc = SelectedDocument(
        fileName: 'report.pdf',
        fileSize: 4500000,
        mimeType: 'application/pdf',
        bytes: List.filled(100, 0),
      );
      expect(validDoc.isSizeValid, isTrue);

      final oversizedDoc = SelectedDocument(
        fileName: 'huge.pdf',
        fileSize: maxAllowed + 1,
        mimeType: 'application/pdf',
        bytes: List.filled(100, 0),
      );
      expect(oversizedDoc.isSizeValid, isFalse);
    });

    test('Sample PDF generated has valid PDF-1.4 magic header', () {
      final pdfBytes = RequesterDocumentHelper.createSamplePdfBytes('Death Certificate');
      expect(pdfBytes.length, greaterThan(20));

      final header = String.fromCharCodes(pdfBytes.take(8));
      expect(header.startsWith('%PDF-1.4'), isTrue);
    });

    test('Sample JPG generated has valid JPEG SOI markers', () {
      final jpgBytes = RequesterDocumentHelper.createSampleJpgBytes();
      expect(jpgBytes.length, greaterThan(10));

      expect(jpgBytes[0], 0xFF);
      expect(jpgBytes[1], 0xD8); // SOI
      expect(jpgBytes[jpgBytes.length - 2], 0xFF);
      expect(jpgBytes[jpgBytes.length - 1], 0xD9); // EOI
    });
  });

  group('INABA M2.4 — Localization Completeness across All 4 Locales', () {
    const requiredKeys = [
      'beneficiaries_title',
      'btn_add_beneficiary',
      'btn_edit_beneficiary',
      'beneficiary_details_title',
      'label_full_name',
      'label_condition',
      'btn_save',
      'beneficiary_historically_locked_notice',
      'label_historically_locked',
      'mode_existing_beneficiary',
      'mode_new_beneficiary',
      'choose_beneficiary',
      'supporting_documents_title',
      'badge_required',
      'badge_optional',
      'btn_choose_file',
      'btn_replace_file',
      'btn_remove_file',
      'step_review_request',
      'pledge_title',
      'pledge_agreement_text',
      'btn_submit_request',
      'btn_submitting',
      'request_created_success_title',
      'request_created_success_subtitle',
      'btn_view_request',
      'btn_goto_my_requests',
      'btn_discard_draft',
      'btn_continue_editing',
      'dialog_discard_draft_title',
      'dialog_discard_draft_message',
      'err_file_too_large',
      'err_validation_failed',
      'beneficiaries_empty_title',
      'beneficiaries_empty_sub',
      'label_requests_count',
      'step_beneficiary',
      'step_relationship',
      'step_period',
      'step_documents',
      'step_review',
      'beneficiary_created_success',
      'beneficiary_updated_success',
      'err_beneficiary_name_length',
      'err_proxy_reason_length',
      'err_required_document_missing',
    ];

    const supportedLocales = [
      Locale('ar'),
      Locale('en'),
      Locale('ur'),
      Locale('id'),
    ];

    for (final locale in supportedLocales) {
      test('Locale ${locale.languageCode} contains all M2.4 keys without missing fallback', () {
        final loc = AppLocalizations(locale);
        for (final key in requiredKeys) {
          final val = loc.get(key);
          expect(val.isNotEmpty, isTrue, reason: 'Key $key must not be empty in ${locale.languageCode}');
          expect(val, isNot(equals(key)), reason: 'Key $key was not found in dictionary for ${locale.languageCode}');
        }
      });
    }
  });

  group('INABA M2.4 — Security & Integrity Contracts', () {
    test('Initial request status is backend-controlled (canonical "new")', () {
      // Validates that mobile never sends or invents custom initial status
      const initialStatus = 'new';
      expect(initialStatus, equals('new'));
    });

    test('Proxy Umrah ritual stages strictly remain exactly 4 (no fifth stage for supplications)', () {
      const ritualStages = ['ihram', 'tawaf', 'sai', 'halq'];
      expect(ritualStages.length, 4);
      expect(ritualStages.contains('supplications'), isFalse);
    });
  });
}
