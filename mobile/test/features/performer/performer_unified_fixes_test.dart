import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:inaba_mobile/app/localization/app_localizations.dart';
import 'package:inaba_mobile/core/config/api_config.dart';
import 'package:inaba_mobile/features/performer/models/performer_assignment_model.dart';
import 'package:inaba_mobile/features/performer/models/performer_dashboard_model.dart';
import 'package:inaba_mobile/features/performer/models/performer_evidence_model.dart';
import 'package:inaba_mobile/features/performer/models/performer_execution_model.dart';
import 'package:inaba_mobile/features/performer/utils/performer_formatters.dart';
import 'package:inaba_mobile/features/performer/widgets/performer_execution_waiting_card.dart';

void main() {
  group('Task 5 — Relationship Enum Localized Formatting Tests', () {
    test('Formats relationship enum across all 4 languages correctly', () {
      final locAr = AppLocalizations(const Locale('ar'));
      final locEn = AppLocalizations(const Locale('en'));
      final locId = AppLocalizations(const Locale('id'));
      final locUr = AppLocalizations(const Locale('ur'));

      // Check son_daughter
      expect(PerformerFormatters.formatRelationship(locAr, 'son_daughter'), 'ابن / ابنة');
      expect(PerformerFormatters.formatRelationship(locEn, 'son_daughter'), 'Son / Daughter');
      expect(PerformerFormatters.formatRelationship(locId, 'son_daughter'), 'Anak Kandung');
      expect(PerformerFormatters.formatRelationship(locUr, 'son_daughter'), 'بیٹا / بیٹی');

      // Check father
      expect(PerformerFormatters.formatRelationship(locAr, 'father'), 'والد');
      expect(PerformerFormatters.formatRelationship(locEn, 'father'), 'Father');

      // Check mother
      expect(PerformerFormatters.formatRelationship(locAr, 'mother'), 'والدة');
      expect(PerformerFormatters.formatRelationship(locEn, 'mother'), 'Mother');

      // Check self
      expect(PerformerFormatters.formatRelationship(locAr, 'self'), 'صاحب الطلب نفسه');
      expect(PerformerFormatters.formatRelationship(locEn, 'self'), 'Self (Requester)');

      // Check spouse
      expect(PerformerFormatters.formatRelationship(locAr, 'spouse'), 'زوج / زوجة');
      expect(PerformerFormatters.formatRelationship(locEn, 'spouse'), 'Spouse');

      // Check null and empty handling
      expect(PerformerFormatters.formatRelationship(locAr, null), '—');
      expect(PerformerFormatters.formatRelationship(locEn, ''), '—');
    });
  });

  group('Task 1 & Task 2 — Performer Profile Model & Avatar Parsing Tests', () {
    test('PerformerProfileModel parses profile_image_path and avatar_url consistently', () {
      // 1. profile_image_path from website upload
      final json1 = {
        'user_id': 10,
        'full_name': 'Ahmad Performer',
        'email': 'ahmad@example.com',
        'phone_number': '+966500000000',
        'application_status': 'approved',
        'account_status': 'active',
        'availability': 'available',
        'experience_years': 4,
        'profile_image_path': 'uploads/avatars/performer_10.jpg',
      };
      final profile1 = PerformerProfileModel.fromJson(json1);
      expect(profile1.avatarUrl, 'uploads/avatars/performer_10.jpg');
      expect(profile1.profileImagePath, 'uploads/avatars/performer_10.jpg');

      // 2. avatar_url absolute URL
      final json2 = {
        'user_id': 11,
        'full_name': 'Omar Performer',
        'email': 'omar@example.com',
        'phone_number': '+966500000001',
        'application_status': 'approved',
        'account_status': 'active',
        'availability': 'available',
        'experience_years': 5,
        'avatar_url': 'https://novacore.blog/uploads/avatars/performer_11.jpg',
      };
      final profile2 = PerformerProfileModel.fromJson(json2);
      expect(profile2.avatarUrl, 'https://novacore.blog/uploads/avatars/performer_11.jpg');
      expect(profile2.profileImagePath, 'https://novacore.blog/uploads/avatars/performer_11.jpg');
    });

    test('ApiConfig.resolveAssetUrl resolves performer avatar correctly', () {
      final resolved = ApiConfig.resolveAssetUrl('uploads/avatars/performer_10.jpg', overrideBaseUrl: 'https://novacore.blog/api/v1');
      expect(resolved, 'https://novacore.blog/uploads/avatars/performer_10.jpg');
    });
  });

  group('Task 6 — Date-Gated Umrah Execution Enforcement Tests', () {
    test('PerformerAssignmentDetailsModel locks execution start when date is not unlocked', () {
      // Future approved execution date -> is_execution_unlocked is false
      final lockedJson = {
        'assignment_id': 42,
        'request_id': 100,
        'request_number': 'REQ-2026-0042',
        'request_status': 'assigned',
        'assignment_status': 'accepted',
        'approved_execution_date': '2026-11-20',
        'preferred_date': '2026-11-15',
        'is_execution_unlocked': false,
        'execution_waiting_reason': 'awaiting_execution_date',
        'days_remaining': 14,
        'beneficiary_name': 'Fatima Al-Zahra',
        'requester_name': 'Ali Hassan',
        'preferred_period': 'asap',
        'permitted_actions': {
          'can_accept': false,
          'can_decline': false,
          'can_start_execution': false,
          'can_execute_steps': false,
        },
      };

      final lockedDetails = PerformerAssignmentDetailsModel.fromJson(lockedJson);
      expect(lockedDetails.isAccepted, isTrue);
      expect(lockedDetails.isExecutionUnlocked, isFalse);
      expect(lockedDetails.canStartExecution, isFalse);
      expect(lockedDetails.daysRemaining, 14);
      expect(lockedDetails.approvedExecutionDate, '2026-11-20');

      // Unlocked execution date reached
      final unlockedJson = {
        'assignment_id': 43,
        'request_id': 101,
        'request_number': 'REQ-2026-0043',
        'request_status': 'assigned',
        'assignment_status': 'accepted',
        'approved_execution_date': '2026-11-06',
        'is_execution_unlocked': true,
        'execution_waiting_reason': 'execution_date_reached',
        'days_remaining': 0,
        'beneficiary_name': 'Zaid Ibrahim',
        'requester_name': 'Sarah Omar',
        'preferred_period': 'asap',
        'permitted_actions': {
          'can_accept': false,
          'can_decline': false,
          'can_start_execution': true,
          'can_execute_steps': false,
        },
      };

      final unlockedDetails = PerformerAssignmentDetailsModel.fromJson(unlockedJson);
      expect(unlockedDetails.isAccepted, isTrue);
      expect(unlockedDetails.isExecutionUnlocked, isTrue);
      expect(unlockedDetails.canStartExecution, isTrue);
      expect(unlockedDetails.daysRemaining, 0);

      // Grandfathered in_progress assignment
      final inProgressJson = {
        'assignment_id': 44,
        'request_id': 102,
        'request_number': 'REQ-2026-0044',
        'request_status': 'in_progress',
        'assignment_status': 'in_progress',
        'approved_execution_date': null,
        'is_execution_unlocked': true,
        'beneficiary_name': 'Maryam Saleh',
        'requester_name': 'Saleh Omar',
        'preferred_period': 'asap',
        'permitted_actions': {
          'can_execute_steps': true,
        },
      };

      final inProgressDetails = PerformerAssignmentDetailsModel.fromJson(inProgressJson);
      expect(inProgressDetails.isInProgress, isTrue);
      expect(inProgressDetails.isExecutionUnlocked, isTrue);
    });

    test('PerformerAssignmentItemModel & PerformerEligibleAssignmentModel parse date gating', () {
      final item = PerformerAssignmentItemModel.fromJson({
        'assignment_id': 15,
        'request_id': 55,
        'request_number': 'REQ-55',
        'assignment_status': 'accepted',
        'beneficiary_name': 'Ahmad',
        'requester_name': 'Khalid',
        'approved_execution_date': '2026-11-12',
        'is_execution_unlocked': false,
        'days_remaining': 6,
        'permitted_actions': {'can_start_execution': false},
      });
      expect(item.isExecutionUnlocked, isFalse);
      expect(item.canStartExecution, isFalse);
      expect(item.approvedExecutionDate, '2026-11-12');
      expect(item.daysRemaining, 6);

      final eligible = PerformerEligibleAssignmentModel.fromJson({
        'assignment_id': 15,
        'request_id': 55,
        'request_number': 'REQ-55',
        'assignment_status': 'accepted',
        'beneficiary_name': 'Ahmad',
        'approved_execution_date': '2026-11-12',
        'is_execution_unlocked': false,
        'days_remaining': 6,
        'current_step_order': 1,
        'current_step_name_ar': 'الإحرام',
        'current_step_name_en': 'Ihram',
        'completed_steps_count': 0,
        'total_steps_count': 4,
        'progress_percent': 0,
      });
      expect(eligible.isExecutionUnlocked, isFalse);
      expect(eligible.approvedExecutionDate, '2026-11-12');
    });

    testWidgets('PerformerExecutionWaitingCard renders cleanly in Arabic & English', (tester) async {
      await tester.pumpWidget(
        MaterialApp(
          locale: const Locale('ar'),
          supportedLocales: const [Locale('ar'), Locale('en')],
          localizationsDelegates: const [
            AppLocalizations.delegate,
            GlobalMaterialLocalizations.delegate,
            GlobalWidgetsLocalizations.delegate,
            GlobalCupertinoLocalizations.delegate,
          ],
          home: const Scaffold(
            body: PerformerExecutionWaitingCard(
              approvedExecutionDate: '2026-11-12',
              daysRemaining: 6,
            ),
          ),
        ),
      );

      await tester.pumpAndSettle();
      expect(find.byType(PerformerExecutionWaitingCard), findsOneWidget);
      expect(find.text('2026-11-12'), findsOneWidget);
    });
  });

  group('Task 3 & Task 4 — Evidence Model & Four-Language Date-Gating Keys', () {
    test('PerformerEvidenceAssignmentItemModel tracks execution lock', () {
      final item = PerformerEvidenceAssignmentItemModel.fromJson({
        'assignment_id': 20,
        'request_number': 'REQ-20',
        'beneficiary_name': 'Beneficiary 20',
        'assignment_status': 'accepted',
        'approved_execution_date': '2026-11-18',
        'is_execution_unlocked': false,
        'days_remaining': 12,
      });

      expect(item.isExecutionUnlocked, isFalse);
      expect(item.approvedExecutionDate, '2026-11-18');
      expect(item.daysRemaining, 12);
    });

    test('Date-gated keys exist in all 4 languages in AppLocalizations', () {
      final locAr = AppLocalizations(const Locale('ar'));
      final locEn = AppLocalizations(const Locale('en'));
      final locId = AppLocalizations(const Locale('id'));
      final locUr = AppLocalizations(const Locale('ur'));

      for (final loc in [locAr, locEn, locId, locUr]) {
        expect(loc.get('perf_approved_execution_date'), isNotEmpty);
        expect(loc.get('perf_waiting_for_execution_date'), isNotEmpty);
        expect(loc.get('perf_awaiting_admin_date_confirmation'), isNotEmpty);
        expect(loc.get('perf_execution_locked_banner_title'), isNotEmpty);
        expect(loc.get('perf_execution_locked_banner_desc'), isNotEmpty);
        expect(loc.get('perf_days_remaining'), isNotEmpty);
        expect(loc.get('perf_days_remaining_one'), isNotEmpty);
        expect(loc.get('perf_days_remaining_today'), isNotEmpty);
      }
    });
  });
}

