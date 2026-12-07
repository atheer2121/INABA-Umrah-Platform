import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:inaba_mobile/app/localization/app_localizations.dart';
import 'package:inaba_mobile/app/theme/app_theme.dart';
import 'package:inaba_mobile/app/theme/theme_controller.dart';
import 'package:inaba_mobile/features/auth/screens/forgot_password_screen.dart';
import 'package:inaba_mobile/features/auth/screens/login_screen.dart';
import 'package:inaba_mobile/features/auth/screens/register_screen.dart';
import 'package:inaba_mobile/features/auth/widgets/account_type_selector.dart';
import 'package:inaba_mobile/features/auth/widgets/auth_scaffold.dart';
import 'package:inaba_mobile/features/auth/widgets/auth_text_field.dart';

Widget createTestApp(
  Widget child, {
  Locale locale = const Locale('ar'),
  ThemeData? theme,
}) {
  final locController = InabaLocalizationController();
  locController.switchLanguage(AppLanguage.fromCode(locale.languageCode));
  final themeController = InabaThemeController();

  return LocalizationScope(
    controller: locController,
    child: ThemeScope(
      controller: themeController,
      child: MaterialApp(
        theme: theme ?? AppTheme.lightTheme,
        locale: locale,
        supportedLocales: const [
          Locale('ar'),
          Locale('en'),
          Locale('ur'),
          Locale('id'),
        ],
        localizationsDelegates: const [
          AppLocalizations.delegate,
          GlobalMaterialLocalizations.delegate,
          GlobalWidgetsLocalizations.delegate,
          GlobalCupertinoLocalizations.delegate,
        ],
        home: child,
      ),
    ),
  );
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  group('INABA Auth Screens Rendering Tests', () {
    testWidgets('LoginScreen renders all form fields and controls (Arabic / Light)', (tester) async {
      tester.view.physicalSize = const Size(1080, 2400);
      tester.view.devicePixelRatio = 2.75;
      addTearDown(tester.view.resetPhysicalSize);

      await tester.pumpWidget(createTestApp(const LoginScreen()));
      await tester.pumpAndSettle();

      // Assert AuthScaffold is present
      expect(find.byType(AuthScaffold), findsOneWidget);

      // Assert TextFields (identifier and password)
      expect(find.byType(AuthTextField), findsNWidgets(2));

      // Assert Primary Login Button
      expect(find.text('تسجيل الدخول'), findsWidgets);

      // Assert Forgot Password and Create Account links
      expect(find.text('هل نسيت كلمة المرور؟'), findsOneWidget);
      expect(find.text('إنشاء الحساب'), findsOneWidget);
    });

    testWidgets('LoginScreen renders cleanly in English / Dark Mode', (tester) async {
      tester.view.physicalSize = const Size(1080, 2400);
      tester.view.devicePixelRatio = 2.75;
      addTearDown(tester.view.resetPhysicalSize);

      await tester.pumpWidget(createTestApp(
        const LoginScreen(),
        locale: const Locale('en'),
        theme: AppTheme.darkTheme,
      ));
      await tester.pumpAndSettle();

      expect(find.byType(AuthScaffold), findsOneWidget);
      expect(find.byType(AuthTextField), findsNWidgets(2));
      expect(find.text('Log In'), findsWidgets);
      expect(find.text('Forgot Password?'), findsOneWidget);
      expect(find.text('Create Account'), findsOneWidget);
    });

    testWidgets('RegisterScreen renders account selector, all form fields, and toggles', (tester) async {
      tester.view.physicalSize = const Size(1080, 2400);
      tester.view.devicePixelRatio = 2.75;
      addTearDown(tester.view.resetPhysicalSize);

      await tester.pumpWidget(createTestApp(const RegisterScreen()));
      await tester.pumpAndSettle();

      expect(find.byType(AuthScaffold), findsOneWidget);
      expect(find.byType(AccountTypeSelector), findsOneWidget);

      // Check account type options
      expect(find.text('طالب خدمة'), findsOneWidget);
      expect(find.text('مؤدي عمرة'), findsOneWidget);

      // Tap on Performer account type
      await tester.tap(find.text('مؤدي عمرة'));
      await tester.pumpAndSettle();

      // Check fields exist
      expect(find.byType(AuthTextField), findsWidgets);
      expect(find.text('إنشاء الحساب'), findsOneWidget);

      // Scroll down form to verify scrollability
      await tester.drag(find.byType(SingleChildScrollView), const Offset(0, -600));
      await tester.pumpAndSettle();

      // Check bottom login link
      expect(find.text('تسجيل الدخول'), findsWidgets);
    });

    testWidgets('RegisterScreen renders cleanly in English / Dark Mode', (tester) async {
      tester.view.physicalSize = const Size(1080, 2400);
      tester.view.devicePixelRatio = 2.75;
      addTearDown(tester.view.resetPhysicalSize);

      await tester.pumpWidget(createTestApp(
        const RegisterScreen(),
        locale: const Locale('en'),
        theme: AppTheme.darkTheme,
      ));
      await tester.pumpAndSettle();

      expect(find.byType(AuthScaffold), findsOneWidget);
      expect(find.byType(AccountTypeSelector), findsOneWidget);
      expect(find.text('Service Requester'), findsOneWidget);
      expect(find.text('Umrah Performer'), findsOneWidget);
      expect(find.text('Create Account'), findsOneWidget);
    });

    testWidgets('ForgotPasswordScreen renders lock emblem, guidance, and recovery input', (tester) async {
      tester.view.physicalSize = const Size(1080, 2400);
      tester.view.devicePixelRatio = 2.75;
      addTearDown(tester.view.resetPhysicalSize);

      await tester.pumpWidget(createTestApp(const ForgotPasswordScreen()));
      await tester.pumpAndSettle();

      expect(find.byType(AuthScaffold), findsOneWidget);
      expect(find.byIcon(Icons.lock_reset_rounded), findsOneWidget);
      expect(find.byType(AuthTextField), findsOneWidget);
      expect(find.text('استعادة كلمة المرور'), findsOneWidget);
      expect(find.text('العودة إلى تسجيل الدخول'), findsOneWidget);
    });

    testWidgets('ForgotPasswordScreen renders cleanly in English / Dark Mode', (tester) async {
      tester.view.physicalSize = const Size(1080, 2400);
      tester.view.devicePixelRatio = 2.75;
      addTearDown(tester.view.resetPhysicalSize);

      await tester.pumpWidget(createTestApp(
        const ForgotPasswordScreen(),
        locale: const Locale('en'),
        theme: AppTheme.darkTheme,
      ));
      await tester.pumpAndSettle();

      expect(find.byType(AuthScaffold), findsOneWidget);
      expect(find.byIcon(Icons.lock_reset_rounded), findsOneWidget);
      expect(find.byType(AuthTextField), findsOneWidget);
      expect(find.text('Password Recovery'), findsOneWidget);
      expect(find.text('Back to Sign In'), findsOneWidget);
    });

    testWidgets('Keyboard presentation does not cause RenderFlex overflow or crash', (tester) async {
      tester.view.physicalSize = const Size(1080, 2400);
      tester.view.devicePixelRatio = 2.75;
      // Simulate soft keyboard open (600px bottom inset)
      tester.view.viewInsets = const FakeViewPadding(bottom: 600);
      addTearDown(() {
        tester.view.resetPhysicalSize();
        tester.view.resetViewInsets();
      });

      await tester.pumpWidget(createTestApp(const LoginScreen()));
      await tester.pumpAndSettle();

      // Verify form elements are still in tree and can be interacted with
      expect(find.byType(AuthTextField), findsNWidgets(2));
      expect(find.text('تسجيل الدخول'), findsWidgets);
    });
  });
}
