import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:inaba_mobile/app/localization/app_localizations.dart';
import 'package:inaba_mobile/app/theme/app_theme.dart';
import 'package:inaba_mobile/core/constants/status_constants.dart';
import 'package:inaba_mobile/core/models/user_model.dart';
import 'package:inaba_mobile/features/requester/models/requester_dashboard_model.dart';
import 'package:inaba_mobile/core/widgets/common_states.dart';
import 'package:inaba_mobile/core/errors/exceptions.dart';
import 'package:inaba_mobile/features/requester/models/requester_request_item_model.dart';
import 'package:inaba_mobile/features/requester/models/requester_request_details_model.dart';

void main() {
  group('INABA M0 Foundation — Supported Languages & Directionality', () {
    test('AppLanguage enum contains exactly 4 supported languages with correct directions', () {
      expect(AppLanguage.values.length, 4);

      // Arabic: RTL
      expect(AppLanguage.arabic.code, 'ar');
      expect(AppLanguage.arabic.direction, TextDirection.rtl);

      // English: LTR
      expect(AppLanguage.english.code, 'en');
      expect(AppLanguage.english.direction, TextDirection.ltr);

      // Urdu: RTL
      expect(AppLanguage.urdu.code, 'ur');
      expect(AppLanguage.urdu.direction, TextDirection.rtl);

      // Indonesian: LTR
      expect(AppLanguage.indonesian.code, 'id');
      expect(AppLanguage.indonesian.direction, TextDirection.ltr);
    });

    test('AppLanguage.fromCode resolves canonical codes and case-insensitively', () {
      expect(AppLanguage.fromCode('ar'), AppLanguage.arabic);
      expect(AppLanguage.fromCode('EN'), AppLanguage.english);
      expect(AppLanguage.fromCode('ur'), AppLanguage.urdu);
      expect(AppLanguage.fromCode('ID'), AppLanguage.indonesian);
      // Fallback
      expect(AppLanguage.fromCode('unknown'), AppLanguage.arabic);
    });

    test('AppLocalizations delegates support all 4 languages', () {
      const delegate = AppLocalizations.delegate;
      expect(delegate.isSupported(const Locale('ar')), isTrue);
      expect(delegate.isSupported(const Locale('en')), isTrue);
      expect(delegate.isSupported(const Locale('ur')), isTrue);
      expect(delegate.isSupported(const Locale('id')), isTrue);
      expect(delegate.isSupported(const Locale('fr')), isFalse);
    });
  });

  group('INABA M0 Foundation — Canonical Status Constants', () {
    test('UmrahRequestStatus correctly maps all 10 canonical statuses', () {
      final expectedStatuses = [
        'new',
        'under_review',
        'approved',
        'performer_assigned',
        'in_progress',
        'documentation_review',
        'completed',
        'needs_update',
        'rejected',
        'cancelled',
      ];

      expect(UmrahRequestStatus.values.length, 10);

      for (final code in expectedStatuses) {
        final status = UmrahRequestStatus.fromCode(code);
        expect(status.code, code);
      }
    });

    test('AssignmentStatus correctly maps all 7 canonical statuses', () {
      final expectedStatuses = [
        'assigned',
        'accepted',
        'declined',
        'in_progress',
        'completed',
        'reassigned',
        'cancelled',
      ];

      expect(AssignmentStatus.values.length, 7);

      for (final code in expectedStatuses) {
        final status = AssignmentStatus.fromCode(code);
        expect(status.code, code);
      }
    });

    test('EvidenceStatus correctly maps pending, verified, rejected', () {
      expect(EvidenceStatus.fromCode('pending'), EvidenceStatus.pending);
      expect(EvidenceStatus.fromCode('verified'), EvidenceStatus.verified);
      expect(EvidenceStatus.fromCode('rejected'), EvidenceStatus.rejected);
    });

    test('PaymentStatus correctly maps all 4 escrow statuses', () {
      expect(PaymentStatus.fromCode('pending'), PaymentStatus.pending);
      expect(PaymentStatus.fromCode('paid_held_in_escrow'), PaymentStatus.paidHeldInEscrow);
      expect(PaymentStatus.fromCode('released_to_performer'), PaymentStatus.releasedToPerformer);
      expect(PaymentStatus.fromCode('refunded'), PaymentStatus.refunded);
    });

    test('UmrahExecutionStage defines exactly 4 canonical sequential stages', () {
      expect(UmrahExecutionStage.values.length, 4);

      expect(UmrahExecutionStage.ihram.order, 1);
      expect(UmrahExecutionStage.ihram.code, 'ihram');

      expect(UmrahExecutionStage.tawaf.order, 2);
      expect(UmrahExecutionStage.tawaf.code, 'tawaf');

      expect(UmrahExecutionStage.sai.order, 3);
      expect(UmrahExecutionStage.sai.code, 'sai');

      expect(UmrahExecutionStage.halqTaqsir.order, 4);
      expect(UmrahExecutionStage.halqTaqsir.code, 'halq_taqsir');

      expect(UmrahExecutionStage.fromOrder(1), UmrahExecutionStage.ihram);
      expect(UmrahExecutionStage.fromOrder(4), UmrahExecutionStage.halqTaqsir);
    });
  });

  group('INABA M0 Foundation — Theme Generation', () {
    test('AppTheme generates valid lightTheme and darkTheme', () {
      final light = AppTheme.lightTheme;
      final dark = AppTheme.darkTheme;

      expect(light.brightness, Brightness.light);
      expect(dark.brightness, Brightness.dark);

      expect(light.useMaterial3, isTrue);
      expect(dark.useMaterial3, isTrue);

      expect(light.colorScheme.primary, AppTheme.primary);
      expect(dark.colorScheme.brightness, Brightness.dark);
    });
  });

  group('INABA M0 Foundation — Model Serialization', () {
    test('UserModel serializes and deserializes safely without credentials', () {
      final sampleJson = {
        'id': 105,
        'identity_type': 'national_id',
        'identity_issuing_country_code': 'SAU',
        'identity_number': '1002345678',
        'full_name': 'أحمد بن عبد الله',
        'email': 'ahmed@example.com',
        'phone_number': '+966500000001',
        'account_status': 'active',
        'roles': ['requester', 'performer'],
      };

      final user = UserModel.fromJson(sampleJson);

      expect(user.id, 105);
      expect(user.fullName, 'أحمد بن عبد الله');
      expect(user.isMultiRole, isTrue);
      expect(user.hasRole(UserRole.requester), isTrue);
      expect(user.hasRole(UserRole.performer), isTrue);
      expect(user.hasRole(UserRole.admin), isFalse);

      final exported = user.toJson();
      expect(exported['id'], 105);
      expect(exported.containsKey('password'), isFalse);
      expect(exported.containsKey('password_hash'), isFalse);
    });
  });

  group('INABA M1.2 — Role Routing & Web-First Eligibility', () {
    test('UserRole categorizes mobile-interactive and web-first roles correctly', () {
      expect(UserRole.requester.isMobileInteractive, isTrue);
      expect(UserRole.performer.isMobileInteractive, isTrue);
      expect(UserRole.admin.isMobileInteractive, isTrue);
      expect(UserRole.supervisor.isMobileInteractive, isTrue);

      expect(UserRole.admin.isWebFirst, isFalse);
      expect(UserRole.supervisor.isWebFirst, isFalse);
      expect(UserRole.requester.isWebFirst, isFalse);
      expect(UserRole.performer.isWebFirst, isFalse);
    });

    test('UserModel role helpers detect mobile and web-first accounts accurately', () {
      const multiRoleUser = UserModel(
        id: 1,
        identityType: 'national_id',
        identityIssuingCountryCode: 'SAU',
        identityNumber: '1001',
        fullName: 'Multi User',
        email: 'multi@example.com',
        phoneNumber: '+966500000001',
        accountStatus: 'active',
        roles: [UserRole.admin, UserRole.requester],
      );

      expect(multiRoleUser.isMultiRole, isTrue);
      expect(multiRoleUser.hasMobileRole, isTrue);
      expect(multiRoleUser.hasMultipleMobileRoles, isTrue);
      expect(multiRoleUser.isPureWebFirst, isFalse);
      expect(multiRoleUser.mobileRoles, const [UserRole.admin, UserRole.requester]);
      expect(multiRoleUser.webFirstRoles, isEmpty);

      const pureAdminUser = UserModel(
        id: 2,
        identityType: 'national_id',
        identityIssuingCountryCode: 'SAU',
        identityNumber: '1002',
        fullName: 'Admin User',
        email: 'admin@example.com',
        phoneNumber: '+966500000002',
        accountStatus: 'active',
        roles: [UserRole.admin, UserRole.supervisor],
      );

      expect(pureAdminUser.isMultiRole, isTrue);
      expect(pureAdminUser.hasMobileRole, isTrue);
      expect(pureAdminUser.hasMultipleMobileRoles, isTrue);
      expect(pureAdminUser.isPureWebFirst, isFalse);
      expect(pureAdminUser.mobileRoles, const [UserRole.admin, UserRole.supervisor]);
      expect(pureAdminUser.webFirstRoles, isEmpty);

      const mobileDualUser = UserModel(
        id: 3,
        identityType: 'national_id',
        identityIssuingCountryCode: 'SAU',
        identityNumber: '1003',
        fullName: 'Dual Mobile User',
        email: 'dual@example.com',
        phoneNumber: '+966500000003',
        accountStatus: 'active',
        roles: [UserRole.requester, UserRole.performer],
      );

      expect(mobileDualUser.hasMultipleMobileRoles, isTrue);
      expect(mobileDualUser.mobileRoles.length, 2);
    });
  });

  group('INABA M1.3 — Requester Shell & Dashboard Data Models', () {
    test('RequesterDashboardModel and RequesterCounts deserialize correctly from live schema', () {
      final samplePayload = {
        'counts': {
          'total': 5,
          'active': 2,
          'completed': 2,
          'needs_update': 1,
        },
        'recent_requests': [
          {
            'id': 10,
            'request_number': 'REQ-2026-0010',
            'beneficiary_name': 'سعد بن عبد الله',
            'beneficiary_condition': 'deceased',
            'relationship_to_beneficiary': 'father',
            'preferred_period': 'ramadan',
            'current_status': 'in_progress',
            'created_at': '2026-03-01 14:00:00',
          },
        ],
      };

      final dashboard = RequesterDashboardModel.fromJson(samplePayload);

      expect(dashboard.counts.total, 5);
      expect(dashboard.counts.active, 2);
      expect(dashboard.counts.completed, 2);
      expect(dashboard.counts.needsUpdate, 1);

      expect(dashboard.recentRequests.length, 1);
      final item = dashboard.recentRequests.first;
      expect(item.id, 10);
      expect(item.requestNumber, 'REQ-2026-0010');
      expect(item.beneficiaryName, 'سعد بن عبد الله');
      expect(item.beneficiaryCondition, 'deceased');
      expect(item.currentStatus, 'in_progress');

      // Canonical status mapping
      final status = UmrahRequestStatus.fromCode(item.currentStatus);
      expect(status, UmrahRequestStatus.inProgress);
    });

    test('M1.3 Requester shell localization keys exist across all 4 languages', () {
      final locAr = AppLocalizations(const Locale('ar'));
      final locEn = AppLocalizations(const Locale('en'));
      final locUr = AppLocalizations(const Locale('ur'));
      final locId = AppLocalizations(const Locale('id'));

      // Check key tab labels
      expect(locAr.get('req_tab_home'), 'الرئيسية');
      expect(locEn.get('req_tab_home'), 'Home');
      expect(locUr.get('req_tab_home'), 'مرکزی');
      expect(locId.get('req_tab_home'), 'Beranda');

      expect(locAr.get('req_tab_requests'), 'طلباتي');
      expect(locEn.get('req_tab_requests'), 'My Requests');
      expect(locUr.get('req_tab_requests'), 'میرے احکامات');
      expect(locId.get('req_tab_requests'), 'Permohonan Saya');

      expect(locAr.get('req_tab_track'), 'التتبع');
      expect(locEn.get('req_tab_track'), 'Tracking');
      expect(locUr.get('req_tab_track'), 'ٹریکنگ');
      expect(locId.get('req_tab_track'), 'Pelacakan');

      expect(locAr.get('req_tab_account'), 'حسابي');
      expect(locEn.get('req_tab_account'), 'Account');
      expect(locUr.get('req_tab_account'), 'میرا اکاؤنٹ');
      expect(locId.get('req_tab_account'), 'Akun Saya');

      // Verify neutral notifications copy (no fake zero/empty assertion)
      expect(locAr.get('notifications_empty'), 'ستظهر إشعارات حسابك هنا عند توفرها.');
      expect(locEn.get('notifications_empty'), 'Your account notifications will appear here when available.');

      // Verify jargon-free notices
      expect(locAr.get('req_new_request_notice'), 'خدمة تقديم طلبات العمرة ستكون متاحة قريبًا.');
      expect(locAr.get('req_qa_beneficiaries_notice'), 'إدارة المستفيدين ستتوفر قريبًا.');
    });
  });

  group('INABA M1.4 — Performer App Shell Localization & Navigation', () {
    test('M1.4 Performer navigation destinations exist across all 4 languages', () {
      final locAr = AppLocalizations(const Locale('ar'));
      final locEn = AppLocalizations(const Locale('en'));
      final locUr = AppLocalizations(const Locale('ur'));
      final locId = AppLocalizations(const Locale('id'));

      // 1. Home / الرئيسية
      expect(locAr.get('perf_tab_home'), 'الرئيسية');
      expect(locEn.get('perf_tab_home'), 'Home');
      expect(locUr.get('perf_tab_home'), 'مرکزی');
      expect(locId.get('perf_tab_home'), 'Beranda');

      // 2. Assignments / التكليفات
      expect(locAr.get('perf_tab_assignments'), 'التكليفات');
      expect(locEn.get('perf_tab_assignments'), 'Assignments');
      expect(locUr.get('perf_tab_assignments'), 'تفویضات');
      expect(locId.get('perf_tab_assignments'), 'Penugasan');

      // 3. Execution / التنفيذ
      expect(locAr.get('perf_tab_execution'), 'التنفيذ');
      expect(locEn.get('perf_tab_execution'), 'Execution');
      expect(locUr.get('perf_tab_execution'), 'تنفيذ');
      expect(locId.get('perf_tab_execution'), 'Pelaksanaan');

      // 4. Evidence / الأدلة
      expect(locAr.get('perf_tab_evidence'), 'الأدلة');
      expect(locEn.get('perf_tab_evidence'), 'Evidence');
      expect(locUr.get('perf_tab_evidence'), 'شواہد');
      expect(locId.get('perf_tab_evidence'), 'Bukti Manasik');

      // 5. Account / حسابي
      expect(locAr.get('perf_tab_account'), 'حسابي');
      expect(locEn.get('perf_tab_account'), 'Account');
      expect(locUr.get('perf_tab_account'), 'میرا اکاؤنٹ');
      expect(locId.get('perf_tab_account'), 'Akun Saya');
    });

    test('M1.4 Performer empty tab states provide intentional copy without fake data', () {
      final locAr = AppLocalizations(const Locale('ar'));
      final locEn = AppLocalizations(const Locale('en'));

      expect(locAr.get('perf_assignments_empty_title'), 'ستظهر تكليفاتك هنا');
      expect(locEn.get('perf_assignments_empty_title'), 'Your assignments will appear here');

      expect(locAr.get('perf_execution_empty_title'), 'لا توجد عمرة قيد التنفيذ حاليًا');
      expect(locEn.get('perf_execution_empty_title'), 'No active Umrah in progress currently');

      expect(locAr.get('perf_evidence_empty_title'), 'لا توجد أدلة توثيق مرفوعة');
      expect(locEn.get('perf_evidence_empty_title'), 'No evidence uploaded yet');
    });

    test('M1.4 Performer application statuses map to canonical terminology', () {
      final locAr = AppLocalizations(const Locale('ar'));
      final locEn = AppLocalizations(const Locale('en'));
      final locUr = AppLocalizations(const Locale('ur'));
      final locId = AppLocalizations(const Locale('id'));

      expect(locAr.get('perf_status_pending_review'), 'قيد المراجعة والتدقيق');
      expect(locEn.get('perf_status_pending_review'), 'Under Review & Verification');
      expect(locUr.get('perf_status_pending_review'), 'زیرِ جائزہ و تصدیق');
      expect(locId.get('perf_status_pending_review'), 'Dalam Peninjauan & Verifikasi');

      expect(locAr.get('perf_status_approved'), 'معتمد ومؤهل ميدانياً');
      expect(locEn.get('perf_status_approved'), 'Approved & Field Qualified');
      expect(locUr.get('perf_status_approved'), 'منظور شدہ اور فیلڈ اہل');
      expect(locId.get('perf_status_approved'), 'Disetujui & Berkualifikasi');

      expect(locAr.get('perf_status_rejected'), 'غير معتمد');
      expect(locEn.get('perf_status_rejected'), 'Not Approved');
      expect(locUr.get('perf_status_rejected'), 'غیر منظور شدہ');
      expect(locId.get('perf_status_rejected'), 'Tidak Disetujui');

      expect(locAr.get('perf_status_suspended'), 'الحساب معلق مؤقتاً');
      expect(locEn.get('perf_status_suspended'), 'Account Suspended');
      expect(locUr.get('perf_status_suspended'), 'اکاؤنٹ عارضی معطل');
      expect(locId.get('perf_status_suspended'), 'Akun Ditangguhkan');
    });
  });

  group('INABA M1.5 — Session, Logout & Safe Error States', () {
    test('Required M1.5 localization keys exist across all 4 languages', () {
      final locAr = AppLocalizations(const Locale('ar'));
      final locEn = AppLocalizations(const Locale('en'));
      final locUr = AppLocalizations(const Locale('ur'));
      final locId = AppLocalizations(const Locale('id'));

      // 1. Startup session restoration
      expect(locAr.get('session_restoring'), 'جاري استعادة الجلسة والتحقق من الحساب...');
      expect(locEn.get('session_restoring'), 'Restoring session and verifying account...');
      expect(locUr.get('session_restoring'), 'سیشن بحال کیا جا رہا ہے اور اکاؤنٹ کی تصدیق جاری ہے...');
      expect(locId.get('session_restoring'), 'Memulihkan sesi dan memverifikasi akun...');

      // 2. Session expired (title & descriptions)
      expect(locAr.get('session_expired_title'), 'انتهت الجلسة');
      expect(locEn.get('session_expired_title'), 'Session Expired');
      expect(locUr.get('session_expired_title'), 'سیشن ختم ہو گیا');
      expect(locId.get('session_expired_title'), 'Sesi Berakhir');

      expect(locAr.get('session_expired'), 'انتهت جلستك. يرجى تسجيل الدخول مرة أخرى.');
      expect(locEn.get('session_expired'), 'Your session has expired. Please sign in again.');
      expect(locUr.get('session_expired'), 'آپ کے سیشن کی مدت ختم ہو گئی ہے۔ براہ کرم دوبارہ لاگ ان فرمائیں۔');
      expect(locId.get('session_expired'), 'Sesi Anda telah berakhir. Silakan masuk kembali.');

      expect(locAr.get('session_expired_desc'), 'يرجى تسجيل الدخول مرة أخرى للمتابعة.');
      expect(locEn.get('session_expired_desc'), 'Please sign in again to continue.');
      expect(locUr.get('session_expired_desc'), 'براہ کرم جاری رکھنے کے لیے دوبارہ لاگ ان فرمائیں۔');
      expect(locId.get('session_expired_desc'), 'Silakan masuk kembali untuk melanjutkan.');

      // 3. Network error
      expect(locAr.get('network_error_title'), 'تعذر الاتصال بالخدمة');
      expect(locEn.get('network_error_title'), 'Unable to Connect');
      expect(locUr.get('network_error_title'), 'سروس سے رابطہ قائم نہیں ہو سکا');
      expect(locId.get('network_error_title'), 'Tidak Dapat Terhubung');

      expect(locAr.get('network_error_desc'), 'تعذر الاتصال بالخدمة. تحقق من اتصالك بالإنترنت وحاول مرة أخرى.');
      expect(locEn.get('network_error_desc'), 'Unable to connect to the service. Check your internet connection and try again.');
      expect(locUr.get('network_error_desc'), 'سروس سے رابطہ قائم نہیں ہو سکا۔ اپنے انٹرنیٹ کنکشن کی جانچ کریں اور دوبارہ کوشش کریں۔');
      expect(locId.get('network_error_desc'), 'Tidak dapat terhubung ke layanan. Periksa koneksi internet Anda dan coba lagi.');

      // 4. Server error
      expect(locAr.get('server_error_title'), 'خطأ في استجابة الخادم');
      expect(locEn.get('server_error_title'), 'Server Response Error');
      expect(locUr.get('server_error_title'), 'سرور کی جانب سے غیر متوقع جواب');
      expect(locId.get('server_error_title'), 'Kesalahan Server');

      expect(locAr.get('server_error_desc'), 'تعذر إكمال العملية حاليًا. يرجى المحاولة مرة أخرى.');
      expect(locEn.get('server_error_desc'), 'Unable to complete the operation currently. Please try again.');
      expect(locUr.get('server_error_desc'), 'اس وقت آپریشن مکمل نہیں ہو سکا۔ براہ کرم دوبارہ کوشش کریں۔');
      expect(locId.get('server_error_desc'), 'Tidak dapat menyelesaikan operasi saat ini. Silakan coba lagi nanti.');

      // 5. Generic error
      expect(locAr.get('generic_error_title'), 'حدث خطأ غير متوقع');
      expect(locEn.get('generic_error_title'), 'Unexpected Error');
      expect(locUr.get('generic_error_title'), 'غیر متوقع خرابی');
      expect(locId.get('generic_error_title'), 'Terjadi Kesalahan');

      expect(locAr.get('generic_error_desc'), 'حدث خطأ غير متوقع. حاول مرة أخرى.');
      expect(locEn.get('generic_error_desc'), 'An unexpected error occurred. Please try again.');
      expect(locUr.get('generic_error_desc'), 'غیر متوقع خرابی پیش آگئی۔ دوبارہ کوشش کریں۔');
      expect(locId.get('generic_error_desc'), 'Terjadi kesalahan tidak terduga. Silakan coba lagi.');

      // 6. Retry & Logout keys
      expect(locAr.get('retry'), 'إعادة المحاولة');
      expect(locEn.get('retry'), 'Retry');
      expect(locUr.get('retry'), 'دوبارہ کوشش کریں');
      expect(locId.get('retry'), 'Coba Lagi');

      expect(locAr.get('logout_processing'), 'جاري تسجيل الخروج...');
      expect(locEn.get('logout_processing'), 'Signing out...');
      expect(locUr.get('logout_processing'), 'لاگ آؤٹ ہو رہا ہے...');
      expect(locId.get('logout_processing'), 'Sedang keluar...');

      expect(locAr.get('logout_confirm_title'), 'تسجيل الخروج');
      expect(locEn.get('logout_confirm_title'), 'Sign Out');
      expect(locUr.get('logout_confirm_title'), 'لاگ آؤٹ');
      expect(locId.get('logout_confirm_title'), 'Keluar');

      expect(locAr.get('logout_confirm_desc'), 'هل أنت متأكد من تسجيل الخروج؟');
      expect(locEn.get('logout_confirm_desc'), 'Are you sure you want to sign out?');
      expect(locUr.get('logout_confirm_desc'), 'کیا آپ واقعی لاگ آؤٹ کرنا چاہتے ہیں؟');
      expect(locId.get('logout_confirm_desc'), 'Apakah Anda yakin ingin keluar?');
    });

    test('User-facing localized error messages contain zero technical error jargon', () {
      final locEn = AppLocalizations(const Locale('en'));
      final locAr = AppLocalizations(const Locale('ar'));

      final prohibitedTerms = ['HTTP', '500', '401', '404', '422', 'SQL', 'PHP', 'Exception', 'StackTrace', 'JSON'];

      for (final term in prohibitedTerms) {
        expect(locEn.get('network_error_desc').contains(term), isFalse);
        expect(locEn.get('server_error_desc').contains(term), isFalse);
        expect(locEn.get('generic_error_desc').contains(term), isFalse);
        expect(locEn.get('session_expired_desc').contains(term), isFalse);

        expect(locAr.get('network_error_desc').contains(term), isFalse);
        expect(locAr.get('server_error_desc').contains(term), isFalse);
        expect(locAr.get('generic_error_desc').contains(term), isFalse);
        expect(locAr.get('session_expired_desc').contains(term), isFalse);
      }
    });

    test('InabaErrorType semantic mapping resolves canonical exception types', () {
      expect(InabaErrorType.fromException(NetworkException()), InabaErrorType.network);
      expect(InabaErrorType.fromException(ServerException()), InabaErrorType.server);
      expect(InabaErrorType.fromException(UnauthorizedException()), InabaErrorType.auth);
      expect(InabaErrorType.fromException(Exception('generic')), InabaErrorType.generic);
      expect(InabaErrorType.fromException('raw string error'), InabaErrorType.generic);
      expect(InabaErrorType.fromException(null), InabaErrorType.generic);
    });

    test('Cold-boot session verification error localization keys exist across all 4 languages', () {
      final locAr = AppLocalizations(const Locale('ar'));
      final locEn = AppLocalizations(const Locale('en'));
      final locUr = AppLocalizations(const Locale('ur'));
      final locId = AppLocalizations(const Locale('id'));

      // Network verification error
      expect(locAr.get('session_verify_network_title'), 'تعذر التحقق من الجلسة');
      expect(locEn.get('session_verify_network_title'), 'Unable to Verify Session');
      expect(locUr.get('session_verify_network_title'), 'سیشن کی تصدیق نہیں ہو سکی');
      expect(locId.get('session_verify_network_title'), 'Gagal Memverifikasi Sesi');

      expect(locAr.get('session_verify_network_desc'), 'تعذر التحقق من جلستك حاليًا بسبب مشكلة في الاتصال. تحقق من اتصالك بالإنترنت ثم حاول مرة أخرى.');
      expect(locEn.get('session_verify_network_desc'), 'Unable to verify your session due to a connection issue. Check your internet connection and try again.');

      // Server verification error
      expect(locAr.get('session_verify_server_desc'), 'تعذر التحقق من جلستك حاليًا. يرجى المحاولة مرة أخرى.');
      expect(locEn.get('session_verify_server_desc'), 'Unable to verify your session at this time. Please try again.');

      // Generic verification error
      expect(locAr.get('session_verify_generic_desc'), 'تعذر التحقق من الجلسة بسبب خطأ غير متوقع. حاول مرة أخرى.');
      expect(locEn.get('session_verify_generic_desc'), 'Unable to verify session due to an unexpected error. Please try again.');

      // Ensure no raw HTTP/SQL/PHP technical terms in session verification copy
      final technicalTerms = ['HTTP', '500', '401', '404', '422', 'SQL', 'PHP', 'Exception', 'StackTrace', 'JSON', 'offline'];
      for (final term in technicalTerms) {
        expect(locAr.get('session_verify_network_desc').contains(term), isFalse);
        expect(locAr.get('session_verify_server_desc').contains(term), isFalse);
        expect(locAr.get('session_verify_generic_desc').contains(term), isFalse);
        expect(locEn.get('session_verify_network_desc').contains(term), isFalse);
        expect(locEn.get('session_verify_server_desc').contains(term), isFalse);
        expect(locEn.get('session_verify_generic_desc').contains(term), isFalse);
      }
    });
  });

  group('INABA M2.3 Requester — My Requests & Request Details Tests', () {
    test('RequesterPaginationModel parses actual API keys (page, per_page, total_records, total_pages, from, to)', () {
      final json = {
        'page': 2,
        'per_page': 15,
        'total_records': 42,
        'total_pages': 3,
        'from': 16,
        'to': 30,
      };

      final pagination = RequesterPaginationModel.fromJson(json);

      expect(pagination.page, 2);
      expect(pagination.perPage, 15);
      expect(pagination.totalRecords, 42);
      expect(pagination.totalPages, 3);
      expect(pagination.from, 16);
      expect(pagination.to, 30);
      expect(pagination.hasMore, isTrue); // page 2 < totalPages 3

      final lastPageJson = {
        'page': 3,
        'per_page': 15,
        'total_records': 42,
        'total_pages': 3,
        'from': 31,
        'to': 42,
      };
      final lastPage = RequesterPaginationModel.fromJson(lastPageJson);
      expect(lastPage.hasMore, isFalse);
    });

    test('RequesterRequestItemModel parses canonical fields and tolerates nulls safely', () {
      final json = {
        'id': 101,
        'request_number': 'REQ-2026-00101',
        'beneficiary_id': 12,
        'beneficiary_name': 'سعيد عبد الله الغامدي',
        'beneficiary_condition': 'deceased',
        'beneficiary_country': 'Saudi Arabia',
        'beneficiary_city': 'Makkah',
        'relationship_to_beneficiary': 'son_daughter',
        'preferred_period': 'ramadan',
        'current_status': 'in_progress',
        'created_at': '2026-10-19 06:18:21',
        'updated_at': '2026-10-20 10:00:00',
      };

      final item = RequesterRequestItemModel.fromJson(json);

      expect(item.id, 101);
      expect(item.requestNumber, 'REQ-2026-00101');
      expect(item.beneficiaryId, 12);
      expect(item.beneficiaryName, 'سعيد عبد الله الغامدي');
      expect(item.beneficiaryCondition, 'deceased');
      expect(item.beneficiaryCountry, 'Saudi Arabia');
      expect(item.beneficiaryCity, 'Makkah');
      expect(item.relationshipToBeneficiary, 'son_daughter');
      expect(item.preferredPeriod, 'ramadan');
      expect(item.currentStatus, 'in_progress');
      expect(item.createdAt, '2026-10-19 06:18:21');
      expect(item.updatedAt, '2026-10-20 10:00:00');

      // Tolerates empty/null map safely
      final emptyItem = RequesterRequestItemModel.fromJson(const {});
      expect(emptyItem.id, 0);
      expect(emptyItem.requestNumber, '');
      expect(emptyItem.beneficiaryName, '');
      expect(emptyItem.currentStatus, 'new');
      expect(emptyItem.beneficiaryCity, isNull);
    });

    test('RequesterRequestDetailsModel parses composite payload with nullable certificate', () {
      final jsonWithCert = {
        'request': {
          'id': 105,
          'request_number': 'REQ-2026-00105',
          'beneficiary_id': 15,
          'beneficiary_name': 'عائشة أحمد',
          'beneficiary_condition': 'unable',
          'beneficiary_country': 'Egypt',
          'beneficiary_city': 'Cairo',
          'relationship_to_beneficiary': 'parent',
          'proxy_reason': 'عجز صحي دائم يمنع السفر',
          'preferred_period': 'asap',
          'special_supplications': 'دعاء بالشفاء وحسن الخاتمة',
          'current_status': 'completed',
          'created_at': '2026-10-18 12:00:00',
          'updated_at': '2026-10-20 15:00:00',
        },
        'history': [
          {
            'id': 1,
            'from_status': 'new',
            'to_status': 'approved',
            'notes': 'تم استيفاء الشروط الشرعية',
            'actor_name': 'مشرف التحقق',
            'created_at': '2026-10-18 14:00:00',
          }
        ],
        'documents': [
          {
            'id': 10,
            'document_type': 'medical_report',
            'file_name': 'medical_report.pdf',
            'file_size_kb': 200,
            'verification_status': 'verified',
            'uploaded_at': '2026-10-18 12:05:00',
          }
        ],
        'step_progress': [
          {
            'id': 1,
            'step_order': 1,
            'step_name_ar': 'الإحرام من الميقات',
            'step_code': 'ihram',
            'step_status': 'completed',
            'completed_at': '2026-10-19 08:00:00',
            'is_supervisor_approved': true,
          },
          {
            'id': 2,
            'step_order': 2,
            'step_name_ar': 'طواف العمرة',
            'step_code': 'tawaf',
            'step_status': 'completed',
            'completed_at': '2026-10-19 10:00:00',
            'is_supervisor_approved': true,
          },
          {
            'id': 3,
            'step_order': 3,
            'step_name_ar': 'السعي بين الصفا والمروة',
            'step_code': 'sai',
            'step_status': 'completed',
            'completed_at': '2026-10-19 12:00:00',
            'is_supervisor_approved': true,
          },
          {
            'id': 4,
            'step_order': 4,
            'step_name_ar': 'الحلق أو التقصير والتحلل',
            'step_code': 'halq_taqsir',
            'step_status': 'completed',
            'completed_at': '2026-10-19 13:00:00',
            'is_supervisor_approved': true,
          },
        ],
        'evidences': [
          {
            'id': 50,
            'step_progress_id': 1,
            'file_type': 'video',
            'verification_status': 'verified',
            'created_at': '2026-10-19 08:05:00',
          }
        ],
        'assignment': {
          'id': 20,
          'assignment_status': 'completed',
          'assigned_at': '2026-10-18 16:00:00',
        },
        'payment': {
          'id': 30,
          'payment_status': 'released_to_performer',
          'amount': '2500.00',
          'currency': 'SAR',
          'paid_at': '2026-10-18 13:00:00',
        },
        'certificate': {
          'id': 5,
          'certificate_number': 'CERT-INB-2026-00105',
          'issued_at': '2026-10-20 16:00:00',
          'verification_hash_qr': 'hash_xyz_qr',
        },
        'cancellation_policy': {
          'can_cancel': false,
          'reason_code': 'rituals_completed',
          'reason_key': 'req_cancel_err_status_blocked',
        },
      };

      final detailsWithCert = RequesterRequestDetailsModel.fromJson(jsonWithCert);

      expect(detailsWithCert.request.id, 105);
      expect(detailsWithCert.request.requestNumber, 'REQ-2026-00105');
      expect(detailsWithCert.request.beneficiaryName, 'عائشة أحمد');
      expect(detailsWithCert.history.length, 1);
      expect(detailsWithCert.history[0].toStatus, 'approved');
      expect(detailsWithCert.history[0].notes, 'تم استيفاء الشروط الشرعية');
      expect(detailsWithCert.documents.length, 1);
      expect(detailsWithCert.documents[0].fileName, 'medical_report.pdf');
      expect(detailsWithCert.documents[0].originalFilename, 'medical_report.pdf');
      expect(detailsWithCert.documents[0].fileSizeKb, 200);
      expect(detailsWithCert.stepProgress.length, 4);
      expect(detailsWithCert.stepProgress[0].isCompleted, isTrue);
      expect(detailsWithCert.stepProgress[0].isActive, isFalse);
      expect(detailsWithCert.evidences.length, 1);
      expect(detailsWithCert.assignment, isNotNull);
      expect(detailsWithCert.assignment!.assignmentStatus, 'completed');
      expect(detailsWithCert.payment, isNotNull);
      expect(detailsWithCert.payment!.paymentStatus, 'released_to_performer');
      expect(detailsWithCert.payment!.amount, '2500.00');
      expect(detailsWithCert.payment!.paidAt, '2026-10-18 13:00:00');
      expect(detailsWithCert.certificate, isNotNull);
      expect(detailsWithCert.certificate!.certificateNumber, 'CERT-INB-2026-00105');
      expect(detailsWithCert.cancellationPolicy.canCancel, isFalse);

      // Verify nullable certificate handling when certificate is null
      final jsonWithoutCert = Map<String, dynamic>.from(jsonWithCert);
      jsonWithoutCert['certificate'] = null;
      jsonWithoutCert['assignment'] = null;
      jsonWithoutCert['payment'] = null;

      final detailsWithoutCert = RequesterRequestDetailsModel.fromJson(jsonWithoutCert);
      expect(detailsWithoutCert.certificate, isNull);
      expect(detailsWithoutCert.assignment, isNull);
      expect(detailsWithoutCert.payment, isNull);
    });

    test('Canonical UmrahExecutionStage strictly defines exactly 4 stages without a 5th stage', () {
      expect(UmrahExecutionStage.values.length, 4);
      expect(UmrahExecutionStage.ihram.order, 1);
      expect(UmrahExecutionStage.tawaf.order, 2);
      expect(UmrahExecutionStage.sai.order, 3);
      expect(UmrahExecutionStage.halqTaqsir.order, 4);

      // Verify no 'dua' or 'step_dua' exists in UmrahExecutionStage enum
      final codes = UmrahExecutionStage.values.map((s) => s.code).toList();
      expect(codes.contains('step_dua'), isFalse);
      expect(codes.contains('dua'), isFalse);
      expect(codes.contains('supplication'), isFalse);
    });

    test('UmrahRequestStatus strictly covers all 10 canonical statuses', () {
      expect(UmrahRequestStatus.values.length, 10);
      final codes = UmrahRequestStatus.values.map((s) => s.code).toSet();

      expect(codes, containsAll([
        'new',
        'under_review',
        'approved',
        'performer_assigned',
        'in_progress',
        'documentation_review',
        'completed',
        'needs_update',
        'rejected',
        'cancelled',
      ]));

      // Verify 'assigned' is NOT a valid request status
      expect(codes.contains('assigned'), isFalse);
    });

    test('Requester M2.3 localization keys exist and return non-empty strings across all 4 languages', () {
      final locAr = AppLocalizations(const Locale('ar'));
      final locEn = AppLocalizations(const Locale('en'));
      final locUr = AppLocalizations(const Locale('ur'));
      final locId = AppLocalizations(const Locale('id'));

      final testKeys = [
        'req_my_requests_title',
        'req_my_requests_subtitle',
        'filter_all',
        'filter_active',
        'filter_needs_attention',
        'filter_completed',
        'filter_cancelled',
        'sort_newest',
        'sort_oldest',
        'search_requests_hint',
        'btn_view_details',
        'btn_clear_filters',
        'req_details_title',
        'section_beneficiary',
        'section_request_info',
        'section_execution',
        'section_history',
        'section_documents',
        'section_assignment',
        'section_payment',
        'section_certificate',
        'banner_needs_update_title',
        'label_request_number',
        'label_created_at',
        'label_preferred_period',
        'label_relationship',
        'label_proxy_reason',
        'step_ihram',
        'step_tawaf',
        'step_sai',
        'step_halq',
        'condition_deceased',
        'condition_unable',
        'rel_son_daughter',
        'period_asap',
      ];

      for (final key in testKeys) {
        expect(locAr.get(key).isNotEmpty, isTrue, reason: 'AR missing $key');
        expect(locEn.get(key).isNotEmpty, isTrue, reason: 'EN missing $key');
        expect(locUr.get(key).isNotEmpty, isTrue, reason: 'UR missing $key');
        expect(locId.get(key).isNotEmpty, isTrue, reason: 'ID missing $key');
      }
    });
  });
}


