import 'dart:ui';
import 'package:flutter_test/flutter_test.dart';
import 'package:inaba_mobile/app/localization/app_localizations.dart';
import 'package:inaba_mobile/features/performer/models/performer_assignment_model.dart';
import 'package:inaba_mobile/features/performer/models/performer_evidence_model.dart';
import 'package:inaba_mobile/features/requester/models/requester_notification_model.dart';
import 'package:inaba_mobile/features/requester/utils/requester_formatters.dart';

void main() {
  group('Task 1 — Requester Preferred Date & Localization Tests', () {
    const supportedLocales = ['ar', 'en', 'ur', 'id'];

    for (final lang in supportedLocales) {
      test('Locale $lang contains preferred date & button keys', () {
        final loc = AppLocalizations(Locale(lang));
        expect(loc.get('req_label_preferred_date'), isNotEmpty);
        expect(loc.get('req_desc_preferred_date'), isNotEmpty);
        expect(loc.get('req_err_select_preferred_date'), isNotEmpty);
        expect(loc.get('btn_choose_date'), isNotEmpty);
        expect(loc.get('req_quick_asap'), isNotEmpty);
        expect(loc.get('req_quick_within_week'), isNotEmpty);
        expect(loc.get('req_quick_within_month'), isNotEmpty);
        expect(loc.get('perf_btn_attach_evidence'), isNotEmpty);
        expect(loc.get('perf_view_evidences'), isNotEmpty);
      });
    }

    test('RequesterFormatters formats date string cleanly without error', () {
      expect(RequesterFormatters.formatDate('2026-11-15'), equals('2026-11-15'));
      expect(RequesterFormatters.formatDate('2026-11-15 14:30:00'), equals('2026-11-15'));
      expect(RequesterFormatters.formatDate('2026-11-15 14:30:00', includeTime: true), equals('2026-11-15 14:30'));
    });
  });

  group('Task 2 — Performer Ritual Step Evidences Model Tests', () {
    test('RitualStepProgressModel parses evidences array and count correctly', () {
      final json = {
        'step_id': 2,
        'step_order': 2,
        'step_name_ar': 'طواف العمرة',
        'step_name_en': 'Umrah Tawaf',
        'step_description': 'أداء سبعة أشواط حول الكعبة المشرفة',
        'step_status': 'in_progress',
        'evidences_count': 2,
        'evidences': [
          {
            'id': 101,
            'evidence_id': 101,
            'step_progress_id': 12,
            'file_type': 'image',
            'file_path': 'uploads/evidence/ev_101.jpg',
            'preview_url': '/api/v1/performer/evidence.php?action=stream&id=101',
            'caption': 'بداية الطواف من الحجر الأسود',
            'captured_at': '2026-11-08 10:30:00',
            'verification_status': 'verified',
          },
          {
            'id': 102,
            'evidence_id': 102,
            'step_progress_id': 12,
            'file_type': 'video',
            'file_path': 'uploads/evidence/ev_102.mp4',
            'preview_url': '/api/v1/performer/evidence.php?action=stream&id=102',
            'caption': 'الشوط الرابع',
            'captured_at': '2026-11-08 10:45:00',
            'verification_status': 'pending',
          },
        ],
      };

      final model = RitualStepProgressModel.fromJson(json);

      expect(model.stepId, equals(2));
      expect(model.stepOrder, equals(2));
      expect(model.stepNameAr, equals('طواف العمرة'));
      expect(model.isInProgress, isTrue);
      expect(model.evidencesCount, equals(2));
      expect(model.evidences.length, equals(2));
      expect(model.evidences[0]['file_type'], equals('image'));
      expect(model.evidences[1]['file_type'], equals('video'));
    });

    test('RitualStepProgressModel handles empty or missing evidences gracefully', () {
      final json = {
        'step_id': 1,
        'step_order': 1,
        'step_name_ar': 'الإحرام',
        'step_name_en': 'Ihram',
        'step_status': 'pending',
      };

      final model = RitualStepProgressModel.fromJson(json);

      expect(model.stepId, equals(1));
      expect(model.evidencesCount, equals(0));
      expect(model.evidences, isEmpty);
      expect(model.isPending, isTrue);
    });
  });

  group('Task 7 & Task 1 — Evidence Assignment Gate & Execution Tab Keys Tests', () {
    test('PerformerEvidenceAssignmentItemModel parses execution gate fields accurately', () {
      final json = {
        'assignment_id': 5,
        'request_number': 'REQ-2026-0005',
        'beneficiary_name': 'عمر الخطاب',
        'assignment_status': 'in_progress',
        'is_execution_unlocked': true,
        'approved_execution_date': '2026-11-08',
        'execution_waiting_reason': 'grandfathered_in_progress',
        'days_remaining': 0,
      };

      final model = PerformerEvidenceAssignmentItemModel.fromJson(json);

      expect(model.assignmentId, equals(5));
      expect(model.requestNumber, equals('REQ-2026-0005'));
      expect(model.isExecutionUnlocked, isTrue);
      expect(model.approvedExecutionDate, equals('2026-11-08'));
      expect(model.executionWaitingReason, equals('grandfathered_in_progress'));
    });

    test('Execution Tab direct upload localization strings exist in Arabic', () {
      final loc = AppLocalizations(const Locale('ar'));
      expect(loc.get('perf_evidence_upload_title'), isNotEmpty);
      expect(loc.get('perf_evidence_upload_success'), isNotEmpty);
      expect(loc.get('perf_evidence_caption_hint'), isNotEmpty);
      expect(loc.get('perf_evidences_count'), isNotEmpty);
    });
  });

  group('Performer Notification Navigation & Model Tests', () {
    test('RequesterNotificationModel parses new assignment notification with assignment_id', () {
      final json = {
        'id': 101,
        'title': 'تكليف عمرة جديد',
        'message': 'تم إسناد طلب العمرة #4 إليك، يرجى مراجعة التفاصيل والموافقة.',
        'notification_type': 'assignment',
        'is_read': 0,
        'related_request_id': 4,
        'related_assignment_id': 12,
        'created_at': '2026-11-08 14:00:00',
      };

      final model = RequesterNotificationModel.fromJson(json);

      expect(model.id, equals(101));
      expect(model.notificationType, equals('assignment'));
      expect(model.relatedRequestId, equals(4));
      expect(model.relatedAssignmentId, equals(12));
      expect(model.hasValidRequestReference, isTrue);
      expect(model.hasValidAssignmentReference, isTrue);
      expect(model.isAssignmentNotification, isTrue);
    });

    test('RequesterNotificationModel parses legacy notification with only request_id', () {
      final json = {
        'id': 102,
        'title': 'تحديث حالة التكليف',
        'message': 'تم تحديث حالة طلب العمرة #3.',
        'notification_type': 'status_update',
        'is_read': 1,
        'related_request_id': 3,
        'created_at': '2026-11-07 10:00:00',
      };

      final model = RequesterNotificationModel.fromJson(json);

      expect(model.id, equals(102));
      expect(model.relatedRequestId, equals(3));
      expect(model.relatedAssignmentId, isNull);
      expect(model.hasValidRequestReference, isTrue);
      expect(model.hasValidAssignmentReference, isFalse);
    });

    test('RequesterNotificationModel round-trips to JSON and preserves related_assignment_id', () {
      final model = const RequesterNotificationModel(
        id: 103,
        title: 'اكتمال مناسك العمرة',
        message: 'تم اعتماد كافة مناسك طلب العمرة بنجاح.',
        notificationType: 'assignment',
        isRead: false,
        relatedRequestId: 5,
        relatedAssignmentId: 15,
        createdAt: '2026-11-08 12:30:00',
      );

      final json = model.toJson();
      expect(json['related_request_id'], equals(5));
      expect(json['related_assignment_id'], equals(15));

      final restored = RequesterNotificationModel.fromJson(json);
      expect(restored.relatedAssignmentId, equals(15));
      expect(restored.relatedRequestId, equals(5));
      expect(restored.isAssignmentNotification, isTrue);
    });
  });
}

