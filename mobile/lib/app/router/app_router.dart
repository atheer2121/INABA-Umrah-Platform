import 'package:flutter/material.dart';

// Public Screens
import '../../features/public/screens/about_screen.dart';
import '../../features/public/screens/how_it_works_screen.dart';
import '../../features/public/screens/faq_screen.dart';
import '../../features/public/screens/contact_screen.dart';
import '../../features/public/screens/verify_certificate_screen.dart';
import '../../features/public/screens/terms_screen.dart';
import '../../features/public/screens/privacy_screen.dart';

// Auth Screens & Session Gate
import '../../features/auth/screens/landing_screen.dart';
import '../../features/auth/screens/login_screen.dart';
import '../../features/auth/screens/register_screen.dart';
import '../../features/auth/screens/forgot_password_screen.dart';
import '../../features/auth/screens/reset_password_screen.dart';
import '../../features/auth/screens/web_first_role_screen.dart';
import '../../features/auth/widgets/session_bootstrap_view.dart';

// Account Screen
import '../../features/account/screens/account_screen.dart';

// Role Shells (Requester, Performer & Admin mobile experiences)
import '../../features/requester/screens/requester_shell_screen.dart';
import '../../features/requester/screens/requester_beneficiaries_screen.dart';
import '../../features/requester/screens/requester_new_request_screen.dart';
import '../../features/performer/screens/performer_shell_screen.dart';
import '../../features/admin/screens/admin_shell_screen.dart';
import '../../features/supervisor/screens/supervisor_shell_screen.dart';

// Role Routing, Auth State & Localization
import '../../core/auth/auth_state.dart';
import '../../core/models/user_model.dart';
import '../localization/app_localizations.dart';

/// INABA Central Application Router with Route Guard Security
class AppRouter {
  AppRouter._();

  /// Global Navigator key for app-wide programmatic navigation (e.g., global 401 handling)
  static final GlobalKey<NavigatorState> navigatorKey = GlobalKey<NavigatorState>();

  /// Global ScaffoldMessenger key for app-wide SnackBar notifications (e.g., session expired alert)
  static final GlobalKey<ScaffoldMessengerState> scaffoldMessengerKey = GlobalKey<ScaffoldMessengerState>();

  // Public Routes (Directly mapping to website/*.php)
  static const String home = '/';
  static const String about = '/about';
  static const String howItWorks = '/how-it-works';
  static const String faq = '/faq';
  static const String contact = '/contact';
  static const String verifyCertificate = '/verify-certificate';
  static const String terms = '/terms';
  static const String privacy = '/privacy';

  // Auth Routes (Directly mapping to website/auth/*.php)
  static const String landing = '/landing';
  static const String login = '/auth/login';
  static const String register = '/auth/register';
  static const String forgotPassword = '/auth/forgot-password';
  static const String resetPassword = '/auth/reset-password';

  // Authenticated Account Route (Directly mapping to website/account.php)
  static const String account = '/account';

  // Role Shell Routes
  static const String requesterDashboard = '/requester/dashboard';
  static const String requesterBeneficiaries = '/requester/beneficiaries';
  static const String requesterNewRequest = '/requester/new-request';
  static const String performerDashboard = '/performer/dashboard';
  static const String supervisorDashboard = '/supervisor/dashboard';
  static const String adminDashboard = '/admin/dashboard';
  static const String webFirstNotice = '/auth/web-first-notice';

  /// Determine target home route based on user authentication state and active role
  static String resolveAuthenticatedHome(AuthState authState) {
    if (!authState.isAuthenticated) {
      return home;
    }
    final activeRole = authState.activeRole;
    if (activeRole == UserRole.admin) {
      return adminDashboard;
    }
    if (activeRole == UserRole.supervisor) {
      return supervisorDashboard;
    }
    if (activeRole == UserRole.performer) {
      return performerDashboard;
    }
    if (activeRole == UserRole.requester) {
      return requesterDashboard;
    }
    // Fallback: check for any mobile-eligible role, else web-first notice
    final user = authState.currentUser;
    if (user != null) {
      if (user.roles.contains(UserRole.admin)) return adminDashboard;
      if (user.roles.contains(UserRole.supervisor)) return supervisorDashboard;
      if (user.roles.contains(UserRole.performer)) return performerDashboard;
      if (user.roles.contains(UserRole.requester)) return requesterDashboard;
    }
    return webFirstNotice;
  }

  /// Resolves the home route for a specific user role
  static String resolveRoleHomeRoute(UserRole role) {
    switch (role) {
      case UserRole.admin:
        return adminDashboard;
      case UserRole.performer:
        return performerDashboard;
      case UserRole.requester:
        return requesterDashboard;
      case UserRole.supervisor:
        return supervisorDashboard;
    }
  }

  /// Displays a single, localized, calm SnackBar when session expires due to HTTP 401
  static void showSessionExpiredSnackbar() {
    final messenger = scaffoldMessengerKey.currentState;
    final context = navigatorKey.currentContext;
    if (messenger == null || context == null) return;

    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;

    messenger.hideCurrentSnackBar();
    messenger.showSnackBar(
      SnackBar(
        content: Row(
          children: [
            const Icon(Icons.info_outline, color: Colors.white, size: 20),
            const SizedBox(width: 12),
            Expanded(
              child: Text(
                loc.get('session_expired'),
                style: const TextStyle(color: Colors.white, fontSize: 13),
              ),
            ),
          ],
        ),
        backgroundColor: colorScheme.error,
        behavior: SnackBarBehavior.floating,
        duration: const Duration(seconds: 4),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
      ),
    );
  }

  /// App Route Generator with Centralized Authentication and Role Route Guards
  static Route<dynamic> onGenerateRoute(RouteSettings settings) {
    final routeName = settings.name ?? home;
    final authState = AuthState();

    // ==========================================
    // 1. GUEST-ACCESSIBLE ROUTES
    // ==========================================
    switch (routeName) {
      case home:
        // Startup Session Gate: prevents public HomeScreen flash during checkAuth()
        return MaterialPageRoute(builder: (_) => const SessionGateScreen());
      case about:
        return MaterialPageRoute(builder: (_) => const AboutScreen());
      case howItWorks:
        return MaterialPageRoute(builder: (_) => const HowItWorksScreen());
      case faq:
        return MaterialPageRoute(builder: (_) => const FaqScreen());
      case contact:
        return MaterialPageRoute(builder: (_) => const ContactScreen());
      case verifyCertificate:
        return MaterialPageRoute(builder: (_) => const VerifyCertificateScreen());
      case terms:
        return MaterialPageRoute(builder: (_) => const TermsScreen());
      case privacy:
        return MaterialPageRoute(builder: (_) => const PrivacyScreen());

      // Auth guest flows
      case landing:
        if (authState.isAuthenticated) {
          return MaterialPageRoute(builder: (_) => resolveHomeWidget(authState));
        }
        return MaterialPageRoute(builder: (_) => const LandingScreen());
      case login:
        if (authState.isAuthenticated) {
          // If already logged in, redirect to authorized home
          return MaterialPageRoute(builder: (_) => resolveHomeWidget(authState));
        }
        return MaterialPageRoute(builder: (_) => const LoginScreen(), settings: settings);
      case register:
        if (authState.isAuthenticated) {
          return MaterialPageRoute(builder: (_) => resolveHomeWidget(authState));
        }
        return MaterialPageRoute(builder: (_) => const RegisterScreen());
      case forgotPassword:
        return MaterialPageRoute(builder: (_) => const ForgotPasswordScreen());
      case resetPassword:
        return MaterialPageRoute(builder: (_) => const ResetPasswordScreen());
    }

    // ==========================================
    // 2. AUTHENTICATED ROUTE GUARD
    // ==========================================
    if (!authState.isAuthenticated) {
      // Unauthenticated attempt to access protected route -> redirect to login
      return MaterialPageRoute(builder: (_) => const LoginScreen());
    }

    // Authenticated account overview
    if (routeName == account) {
      return MaterialPageRoute(builder: (_) => const AccountScreen());
    }

    // ==========================================
    // 3. RBAC ROLE GUARDS & WEB-FIRST PROTECTION
    // ==========================================
    final user = authState.currentUser!;

    switch (routeName) {
      case webFirstNotice:
        return MaterialPageRoute(builder: (_) => const WebFirstRoleScreen());

      case requesterDashboard:
        if (!user.hasRole(UserRole.requester)) {
          return MaterialPageRoute(builder: (_) => resolveHomeWidget(authState));
        }
        return MaterialPageRoute(builder: (_) => const RequesterShellScreen());

      case requesterBeneficiaries:
        if (!user.hasRole(UserRole.requester)) {
          return MaterialPageRoute(builder: (_) => resolveHomeWidget(authState));
        }
        return MaterialPageRoute(builder: (_) => const RequesterBeneficiariesScreen());

      case requesterNewRequest:
        if (!user.hasRole(UserRole.requester)) {
          return MaterialPageRoute(builder: (_) => resolveHomeWidget(authState));
        }
        return MaterialPageRoute(builder: (_) => const RequesterNewRequestScreen());

      case performerDashboard:
        if (!user.hasRole(UserRole.performer)) {
          return MaterialPageRoute(builder: (_) => resolveHomeWidget(authState));
        }
        return MaterialPageRoute(builder: (_) => const PerformerShellScreen());

      case adminDashboard:
        if (!user.hasRole(UserRole.admin)) {
          return MaterialPageRoute(builder: (_) => resolveHomeWidget(authState));
        }
        return MaterialPageRoute(builder: (_) => const AdminShellScreen());

      case supervisorDashboard:
        if (!user.hasRole(UserRole.supervisor) && !user.hasRole(UserRole.admin)) {
          return MaterialPageRoute(builder: (_) => resolveHomeWidget(authState));
        }
        return MaterialPageRoute(builder: (_) => const SupervisorShellScreen());

      default:
        return MaterialPageRoute(
          builder: (_) => Scaffold(
            appBar: AppBar(title: const Text('Page Not Found')),
            body: Center(
              child: Text('Route not defined: $routeName'),
            ),
          ),
        );
    }
  }

  /// Resolves the canonical shell widget for the authenticated user and active role
  static Widget resolveHomeWidget(AuthState authState) {
    if (!authState.isAuthenticated) return const LandingScreen();
    final activeRole = authState.activeRole;
    if (activeRole == UserRole.admin) {
      return const AdminShellScreen();
    }
    if (activeRole == UserRole.supervisor) {
      return const SupervisorShellScreen();
    }
    if (activeRole == UserRole.performer) {
      return const PerformerShellScreen();
    }
    if (activeRole == UserRole.requester) {
      return const RequesterShellScreen();
    }
    final user = authState.currentUser;
    if (user != null) {
      if (user.roles.contains(UserRole.admin)) return const AdminShellScreen();
      if (user.roles.contains(UserRole.supervisor)) return const SupervisorShellScreen();
      if (user.roles.contains(UserRole.performer)) return const PerformerShellScreen();
      if (user.roles.contains(UserRole.requester)) return const RequesterShellScreen();
    }
    return const WebFirstRoleScreen();
  }
}

/// Alias for backwards compatibility with existing references
typedef AppRoutes = AppRouter;
