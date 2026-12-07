import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:inaba_mobile/app/localization/app_localizations.dart';
import 'package:inaba_mobile/app/theme/app_theme.dart';
import 'package:inaba_mobile/app/theme/theme_controller.dart';
import 'package:inaba_mobile/features/supervisor/widgets/supervisor_header.dart';

Widget _buildTestApp({
  required Widget child,
  required Size surfaceSize,
  AppLanguage language = AppLanguage.arabic,
}) {
  final locController = InabaLocalizationController();
  locController.switchLanguage(language);
  final themeController = InabaThemeController();

  return LocalizationScope(
    controller: locController,
    child: ThemeScope(
      controller: themeController,
      child: MaterialApp(
        theme: AppTheme.lightTheme,
        locale: language.locale,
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
        home: MediaQuery(
          data: MediaQueryData(size: surfaceSize),
          child: Builder(
            builder: (context) {
              return Directionality(
                textDirection: language.direction,
                child: Scaffold(
                  body: SizedBox(
                    width: surfaceSize.width,
                    height: surfaceSize.height,
                    child: child,
                  ),
                ),
              );
            },
          ),
        ),
      ),
    ),
  );
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  group('Supervisor Responsive Layout & Header Tests', () {
    testWidgets('SupervisorHeader renders cleanly on Small Phone (320x640) without overflow in Arabic RTL',
        (tester) async {
      tester.view.physicalSize = const Size(320, 640);
      tester.view.devicePixelRatio = 1.0;
      addTearDown(tester.view.resetPhysicalSize);

      await tester.pumpWidget(
        _buildTestApp(
          surfaceSize: const Size(320, 640),
          language: AppLanguage.arabic,
          child: const Column(
            children: [
              SupervisorHeader(
                title: 'لوحة المتابعة والمراجعة الميدانية',
                unreadNotificationsCount: 3,
              ),
            ],
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.byType(SupervisorHeader), findsOneWidget);
      expect(find.byType(Badge), findsOneWidget);
      expect(tester.takeException(), isNull);
    });

    testWidgets('SupervisorHeader renders cleanly on Standard Phone (390x844) in English LTR',
        (tester) async {
      tester.view.physicalSize = const Size(390, 844);
      tester.view.devicePixelRatio = 1.0;
      addTearDown(tester.view.resetPhysicalSize);

      await tester.pumpWidget(
        _buildTestApp(
          surfaceSize: const Size(390, 844),
          language: AppLanguage.english,
          child: const Column(
            children: [
              SupervisorHeader(
                title: 'Supervisor Workspace',
                unreadNotificationsCount: 0,
              ),
            ],
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.byType(SupervisorHeader), findsOneWidget);
      expect(tester.takeException(), isNull);
    });

    testWidgets('SupervisorHeader renders cleanly on Tablet (768x1024) in Indonesian LTR',
        (tester) async {
      tester.view.physicalSize = const Size(768, 1024);
      tester.view.devicePixelRatio = 1.0;
      addTearDown(tester.view.resetPhysicalSize);

      await tester.pumpWidget(
        _buildTestApp(
          surfaceSize: const Size(768, 1024),
          language: AppLanguage.indonesian,
          child: const Column(
            children: [
              SupervisorHeader(
                title: 'Dasbor Pengawas',
                unreadNotificationsCount: 12,
              ),
            ],
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.byType(SupervisorHeader), findsOneWidget);
      expect(tester.takeException(), isNull);
    });

    testWidgets('SupervisorHeader renders cleanly in Landscape mode (844x390) in Urdu RTL',
        (tester) async {
      tester.view.physicalSize = const Size(844, 390);
      tester.view.devicePixelRatio = 1.0;
      addTearDown(tester.view.resetPhysicalSize);

      await tester.pumpWidget(
        _buildTestApp(
          surfaceSize: const Size(844, 390),
          language: AppLanguage.urdu,
          child: const Column(
            children: [
              SupervisorHeader(
                title: 'نگران ڈیش بورڈ',
                unreadNotificationsCount: 5,
              ),
            ],
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.byType(SupervisorHeader), findsOneWidget);
      expect(tester.takeException(), isNull);
    });
  });
}
