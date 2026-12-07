import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';

import 'theme/app_theme.dart';
import 'theme/theme_controller.dart';
import 'localization/app_localizations.dart';
import 'router/app_router.dart';
import '../core/auth/auth_state.dart';
import '../core/api/api_client.dart';

/// Central INABA Root Application Widget
/// Integrated with 4-language localization (AR/EN/UR/ID) and Light/Dark/System theme.
class InabaApp extends StatefulWidget {
  const InabaApp({super.key});

  @override
  State<InabaApp> createState() => _InabaAppState();
}

class _InabaAppState extends State<InabaApp> {
  final InabaLocalizationController _locController = InabaLocalizationController();
  final InabaThemeController _themeController = InabaThemeController();
  final AuthState _authState = AuthState();

  @override
  void initState() {
    super.initState();
    // Synchronize API client locale with app localization controller
    _locController.addListener(() {
      ApiClient().setLocale(_locController.language.code);
      setState(() {});
    });

    _themeController.addListener(() {
      setState(() {});
    });

    // Wire up safe global 401 redirect to Login and localized notification
    _authState.setOnSessionExpiredRedirect(() {
      AppRouter.navigatorKey.currentState?.pushNamedAndRemoveUntil(
        AppRoutes.login,
        (route) => false,
        arguments: const {'session_expired': true},
      );
      AppRouter.showSessionExpiredSnackbar();
    });

    // Startup session restoration from secure storage
    _authState.checkAuth();
  }

  @override
  void dispose() {
    _locController.dispose();
    _themeController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return LocalizationScope(
      controller: _locController,
      child: ThemeScope(
        controller: _themeController,
        child: ListenableBuilder(
          listenable: _authState,
          builder: (context, _) {
            return MaterialApp(
              navigatorKey: AppRouter.navigatorKey,
              scaffoldMessengerKey: AppRouter.scaffoldMessengerKey,
              title: 'إنابة — INABA',
              debugShowCheckedModeBanner: false,
              theme: AppTheme.lightTheme,
              darkTheme: AppTheme.darkTheme,
              themeMode: _themeController.themeMode,
              locale: _locController.locale,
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
              initialRoute: AppRoutes.home,
              onGenerateRoute: AppRoutes.onGenerateRoute,
            );
          },
        ),
      ),
    );
  }
}
