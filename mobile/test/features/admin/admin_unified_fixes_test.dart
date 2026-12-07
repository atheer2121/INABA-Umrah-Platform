import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:inaba_mobile/app/localization/app_localizations.dart';
import 'package:inaba_mobile/features/admin/models/admin_more_models.dart';
import 'package:inaba_mobile/features/admin/models/admin_request_model.dart' as req_models;
import 'package:inaba_mobile/features/admin/models/admin_review_model.dart';
import 'package:inaba_mobile/features/admin/models/admin_user_model.dart';
import 'package:inaba_mobile/features/admin/utils/admin_formatters.dart';

void main() {
  group('Task 1 — General Admin User & Performer Avatar Model Parsing', () {
    test('AdminUserListItem parses canonical profile image and avatar fields', () {
      final json1 = {
        'id': 101,
        'full_name': 'Admin User Test',
        'email': 'admin1@inaba.sa',
        'phone_number': '+966551112233',
        'role': 'requester',
        'account_status': 'active',
        'profile_image_path': 'uploads/avatars/user_101.jpg',
        'created_at': '2026-11-01 10:00:00',
      };
      final user1 = AdminUserListItem.fromJson(json1);
      expect(user1.avatarUrl, contains('user_101.jpg'));

      final json2 = {
        'id': 102,
        'full_name': 'Admin User 2',
        'email': 'admin2@inaba.sa',
        'avatar_url': 'https://inaba.sa/uploads/avatars/u2.png',
        'role': 'performer',
        'account_status': 'active',
        'created_at': '2026-11-01 11:00:00',
      };
      final user2 = AdminUserListItem.fromJson(json2);
      expect(user2.avatarUrl, 'https://inaba.sa/uploads/avatars/u2.png');
    });

    test('AdminPerformerApplicationItem parses avatar URL consistently', () {
      final json = {
        'id': 50,
        'full_name': 'Performer Applicant',
        'email': 'perf@inaba.sa',
        'phone_number': '+966500000000',
        'application_status': 'pending_review',
        'experience_years': 5,
        'profile_image_path': 'uploads/avatars/perf_50.jpg',
        'submitted_at': '2026-11-02 08:00:00',
      };
      final app = AdminPerformerApplicationItem.fromJson(json);
      expect(app.avatarUrl, contains('perf_50.jpg'));
    });

    test('AdminRequesterDetail resolves avatar URL and getter', () {
      final json = {
        'id': 201,
        'name': 'Requester Details',
        'email': 'req@inaba.sa',
        'phone': '501234567',
        'identity_type': 'national_id',
        'identity_number': '1098765432',
        'country_code': '+966',
        'account_status': 'active',
        'profile_image_path': 'uploads/avatars/req_201.jpg',
        'created_at': '2026-11-03 14:00:00',
      };
      final requester = req_models.AdminRequesterDetail.fromJson(json);
      expect(requester.avatarUrl, contains('req_201.jpg'));
      expect(requester.profileImage, contains('req_201.jpg'));
    });

    test('AdminEligiblePerformerItem parses ID getter and avatar correctly', () {
      final json = {
        'id': 77,
        'full_name': 'Approved Performer',
        'email': 'performer77@inaba.sa',
        'phone_number': '+966544433221',
        'experience_years': 3,
        'profile_image_url': 'https://inaba.sa/uploads/avatars/perf_77.png',
      };
      final eligible = AdminEligiblePerformerItem.fromJson(json);
      expect(eligible.id, 77);
      expect(eligible.userId, 77);
      expect(eligible.avatarUrl, 'https://inaba.sa/uploads/avatars/perf_77.png');
    });
  });

  group('Task 2 — Enum Localization Across 4 Languages (AR, EN, ID, UR)', () {
    final locAr = AppLocalizations(const Locale('ar'));
    final locEn = AppLocalizations(const Locale('en'));
    final locId = AppLocalizations(const Locale('id'));
    final locUr = AppLocalizations(const Locale('ur'));

    test('Payment Status localized formatting', () {
      expect(AdminFormatters.formatPaymentStatus(locAr, 'paid_held_in_escrow'), locAr.get('admin_pay_status_held'));
      expect(AdminFormatters.formatPaymentStatus(locEn, 'paid_held_in_escrow'), locEn.get('admin_pay_status_held'));
      expect(AdminFormatters.formatPaymentStatus(locId, 'paid_held_in_escrow'), locId.get('admin_pay_status_held'));
      expect(AdminFormatters.formatPaymentStatus(locUr, 'paid_held_in_escrow'), locUr.get('admin_pay_status_held'));

      expect(AdminFormatters.formatPaymentStatus(locAr, 'held'), locAr.get('admin_pay_status_held'));
      expect(AdminFormatters.formatPaymentStatus(locEn, 'held'), locEn.get('admin_pay_status_held'));

      expect(AdminFormatters.formatPaymentStatus(locAr, 'released'), locAr.get('admin_pay_status_released'));
      expect(AdminFormatters.formatPaymentStatus(locEn, 'released'), locEn.get('admin_pay_status_released'));

      expect(AdminFormatters.formatPaymentStatus(locAr, 'refunded'), locAr.get('admin_pay_status_refunded'));
      expect(AdminFormatters.formatPaymentStatus(locEn, 'refunded'), locEn.get('admin_pay_status_refunded'));
    });

    test('Payment Method localized formatting including card simulation', () {
      expect(AdminFormatters.formatPaymentMethod(locAr, 'card_simulation'), locAr.get('payment_method_card_simulation'));
      expect(AdminFormatters.formatPaymentMethod(locEn, 'card_simulation'), locEn.get('payment_method_card_simulation'));
      expect(AdminFormatters.formatPaymentMethod(locId, 'card_simulation'), locId.get('payment_method_card_simulation'));
      expect(AdminFormatters.formatPaymentMethod(locUr, 'card_simulation'), locUr.get('payment_method_card_simulation'));

      expect(AdminFormatters.formatPaymentMethod(locAr, 'credit_card'), isNotEmpty);
      expect(AdminFormatters.formatPaymentMethod(locEn, 'credit_card'), isNotEmpty);
    });

    test('User Role localized formatting', () {
      expect(AdminFormatters.formatRole(locAr, 'admin'), locAr.get('admin_role_admin'));
      expect(AdminFormatters.formatRole(locEn, 'admin'), locEn.get('admin_role_admin'));
      expect(AdminFormatters.formatRole(locId, 'admin'), locId.get('admin_role_admin'));
      expect(AdminFormatters.formatRole(locUr, 'admin'), locUr.get('admin_role_admin'));

      expect(AdminFormatters.formatRole(locAr, 'performer'), locAr.get('admin_role_performer'));
      expect(AdminFormatters.formatRole(locEn, 'performer'), locEn.get('admin_role_performer'));

      expect(AdminFormatters.formatRole(locAr, 'requester'), locAr.get('admin_role_requester'));
      expect(AdminFormatters.formatRole(locEn, 'requester'), locEn.get('admin_role_requester'));
    });

    test('Assignment Status localized formatting', () {
      expect(AdminFormatters.formatAssignmentStatus(locAr, 'assigned'), locAr.get('admin_assign_status_assigned'));
      expect(AdminFormatters.formatAssignmentStatus(locEn, 'assigned'), locEn.get('admin_assign_status_assigned'));
      expect(AdminFormatters.formatAssignmentStatus(locId, 'assigned'), locId.get('admin_assign_status_assigned'));
      expect(AdminFormatters.formatAssignmentStatus(locUr, 'assigned'), locUr.get('admin_assign_status_assigned'));

      expect(AdminFormatters.formatAssignmentStatus(locAr, 'accepted'), locAr.get('admin_assign_status_accepted'));
      expect(AdminFormatters.formatAssignmentStatus(locEn, 'accepted'), locEn.get('admin_assign_status_accepted'));

      expect(AdminFormatters.formatAssignmentStatus(locAr, 'in_progress'), locAr.get('admin_assign_status_in_progress'));
      expect(AdminFormatters.formatAssignmentStatus(locEn, 'in_progress'), locEn.get('admin_assign_status_in_progress'));

      expect(AdminFormatters.formatAssignmentStatus(locAr, 'completed'), locAr.get('admin_assign_status_completed'));
      expect(AdminFormatters.formatAssignmentStatus(locEn, 'completed'), locEn.get('admin_assign_status_completed'));
    });

    test('Relationship & Condition localized formatting', () {
      expect(AdminFormatters.formatRelationship(locAr, 'son_daughter'), locAr.get('rel_son_daughter'));
      expect(AdminFormatters.formatRelationship(locEn, 'son_daughter'), locEn.get('rel_son_daughter'));

      expect(AdminFormatters.formatCondition(locAr, 'deceased'), locAr.get('cond_deceased'));
      expect(AdminFormatters.formatCondition(locEn, 'deceased'), locEn.get('cond_deceased'));
      expect(AdminFormatters.formatCondition(locAr, 'unable'), locAr.get('cond_unable'));
      expect(AdminFormatters.formatCondition(locEn, 'unable'), locEn.get('cond_unable'));
    });
  });

  group('Task 4 — Standardized Date & Time with Bidirectional Unicode Isolation', () {
    final locAr = AppLocalizations(const Locale('ar'));

    test('formatDate encapsulates in LTR isolates', () {
      final formatted = AdminFormatters.formatDate(locAr, '2026-11-15');
      expect(formatted, '\u2066\u200E2026-11-15\u200E\u2069');
      expect(formatted.startsWith('\u2066\u200E'), isTrue);
      expect(formatted.endsWith('\u200E\u2069'), isTrue);
    });

    test('formatDateTime encapsulates date and time in LTR isolates', () {
      final formatted = AdminFormatters.formatDateTime(locAr, '2026-11-15 14:30:00');
      expect(formatted, '\u2066\u200E2026-11-15 14:30\u200E\u2069');
    });

    test('formatTime encapsulates time in LTR isolates', () {
      final formatted = AdminFormatters.formatTime(locAr, '2026-11-15 09:45:00');
      expect(formatted, '\u2066\u200E09:45\u200E\u2069');
    });

    test('Gracefully handles empty and null date values', () {
      expect(AdminFormatters.formatDate(locAr, null), '—');
      expect(AdminFormatters.formatDate(locAr, ''), '—');
      expect(AdminFormatters.formatDateTime(locAr, null), '—');
      expect(AdminFormatters.formatTime(locAr, null), '—');
    });
  });

  group('Task 7 — Umrah Field Assignment Data Models', () {
    test('req_models.AdminAssignmentItem parses approvedExecutionDate', () {
      final json = {
        'id': 15,
        'performer_id': 33,
        'performer_name': 'Zaid Performer',
        'performer_email': 'zaid@inaba.sa',
        'performer_phone': '+966501112222',
        'assignment_status': 'assigned',
        'approved_execution_date': '2026-11-20',
        'assigned_at': '2026-11-06 08:00:00',
        'completed_at': '',
        'created_at': '2026-11-06 08:00:00',
      };
      final item = req_models.AdminAssignmentItem.fromJson(json);
      expect(item.approvedExecutionDate, '2026-11-20');
      expect(item.performerName, 'Zaid Performer');
    });

    test('req_models.AdminRequestSummaryDetail parses preferredDate', () {
      final json = {
        'id': 100,
        'request_number': 'REQ-2026-100',
        'current_status': 'approved',
        'status_label': 'Approved',
        'status_badge': 'badge-success',
        'relationship_to_beneficiary': 'father',
        'proxy_reason': 'Elderly',
        'preferred_period': 'this_month',
        'preferred_date': '2026-11-25',
        'special_supplications': 'Dua for health',
        'pledge_single_beneficiary': true,
        'created_at': '2026-11-05 10:00:00',
        'updated_at': '2026-11-05 12:00:00',
      };
      final detail = req_models.AdminRequestSummaryDetail.fromJson(json);
      expect(detail.preferredDate, '2026-11-25');
      expect(detail.requestNumber, 'REQ-2026-100');
    });
  });
}
