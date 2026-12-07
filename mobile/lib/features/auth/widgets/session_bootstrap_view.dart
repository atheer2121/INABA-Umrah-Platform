import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/router/app_router.dart';
import '../../../core/auth/auth_state.dart';
import '../../../core/widgets/common_states.dart';
import '../screens/landing_screen.dart';

/// Lightweight INABA Startup / Session Restoration Gate Screen
///
/// Prevents the Guest screen flash while AuthState.checkAuth() is verifying
/// stored session credentials against the central backend API.
///
/// Reactively transitions:
/// - To Authorized Shell (Requester, Performer, or WebFirstRoleScreen) once session is verified
/// - To Public LandingScreen if unauthenticated or stored token is confirmed invalid/expired
/// - To SessionVerificationErrorView with Retry if verification fails due to a transient network or server error
class SessionGateScreen extends StatelessWidget {
  const SessionGateScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final authState = AuthState();

    return ListenableBuilder(
      listenable: authState,
      builder: (context, _) {
        if (authState.status == AuthStatus.uninitialized) {
          // If a transient network/server verification error occurred, show safe error state with retry
          if (authState.bootstrapError != null) {
            return SessionVerificationErrorView(
              errorType: authState.bootstrapError!,
              onRetry: authState.isRetryingCheckAuth ? null : () => authState.retryCheckAuth(),
            );
          }
          return const SessionBootstrapView();
        }
        if (authState.isAuthenticated) {
          return AppRouter.resolveHomeWidget(authState);
        }
        return const LandingScreen();
      },
    );
  }
}

/// Safe session verification error view rendered when checkAuth() fails due to
/// a transient network failure, server failure, or unknown non-auth issue.
/// Reuses existing InabaErrorWidget and provides safe retry without token regeneration.
class SessionVerificationErrorView extends StatelessWidget {
  final InabaErrorType errorType;
  final VoidCallback? onRetry;

  const SessionVerificationErrorView({
    super.key,
    required this.errorType,
    this.onRetry,
  });

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;

    String title;
    String message;

    switch (errorType) {
      case InabaErrorType.network:
        title = loc.get('session_verify_network_title');
        message = loc.get('session_verify_network_desc');
        break;
      case InabaErrorType.server:
        title = loc.get('server_error_title');
        message = loc.get('session_verify_server_desc');
        break;
      case InabaErrorType.auth:
        title = loc.get('session_expired_title');
        message = loc.get('session_expired_desc');
        break;
      case InabaErrorType.generic:
        title = loc.get('generic_error_title');
        message = loc.get('session_verify_generic_desc');
        break;
    }

    return Scaffold(
      backgroundColor: colorScheme.surface,
      body: SafeArea(
        child: Center(
          child: InabaErrorWidget(
            type: errorType,
            title: title,
            message: message,
            onRetry: onRetry,
          ),
        ),
      ),
    );
  }
}

/// Lightweight INABA Startup Session Bootstrap Presentation View
///
/// Requirements met:
/// - INABA branding & emblem
/// - Subtle theme-aware loading indicator
/// - Light/Dark/System theme compatible (uses semantic ColorScheme)
/// - Directionality compliant: AR/UR RTL, EN/ID LTR
/// - No fake progress percentage, no artificial delays
/// - Zero external animation package dependencies
class SessionBootstrapView extends StatelessWidget {
  const SessionBootstrapView({super.key});

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;

    return Scaffold(
      backgroundColor: colorScheme.surface,
      body: SafeArea(
        child: Center(
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 32.0),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              crossAxisAlignment: CrossAxisAlignment.center,
              children: [
                const Spacer(flex: 3),

                // INABA Brand Emblem Container
                Container(
                  width: 96,
                  height: 96,
                  decoration: BoxDecoration(
                    color: colorScheme.primary.withValues(alpha: 0.10),
                    shape: BoxShape.circle,
                    border: Border.all(
                      color: colorScheme.secondary.withValues(alpha: 0.45),
                      width: 2.0,
                    ),
                    boxShadow: [
                      BoxShadow(
                        color: colorScheme.primary.withValues(alpha: 0.08),
                        blurRadius: 20,
                        offset: const Offset(0, 8),
                      ),
                    ],
                  ),
                  child: Center(
                    child: Icon(
                      Icons.verified_outlined,
                      size: 46,
                      color: colorScheme.primary,
                    ),
                  ),
                ),

                const SizedBox(height: 24),

                // Primary Brand Typography
                Text(
                  loc.get('app_name'),
                  style: theme.textTheme.headlineMedium?.copyWith(
                    fontWeight: FontWeight.bold,
                    color: colorScheme.primary,
                    letterSpacing: 0.5,
                  ),
                  textAlign: TextAlign.center,
                ),

                const SizedBox(height: 4),

                // Secondary English Brand Subtitle
                Text(
                  loc.get('app_name_en'),
                  style: theme.textTheme.titleSmall?.copyWith(
                    fontWeight: FontWeight.w600,
                    color: colorScheme.secondary,
                    letterSpacing: 2.5,
                  ),
                  textAlign: TextAlign.center,
                ),

                const SizedBox(height: 12),

                // Tagline
                Text(
                  loc.get('app_tagline'),
                  style: theme.textTheme.bodySmall?.copyWith(
                    color: colorScheme.onSurfaceVariant,
                    height: 1.4,
                  ),
                  textAlign: TextAlign.center,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                ),

                const Spacer(flex: 2),

                // Subtle Non-Intrusive Loading Indicator
                SizedBox(
                  width: 28,
                  height: 28,
                  child: CircularProgressIndicator(
                    strokeWidth: 2.5,
                    valueColor: AlwaysStoppedAnimation<Color>(colorScheme.primary),
                  ),
                ),

                const SizedBox(height: 14),

                // Session Status Text
                Text(
                  loc.get('session_restoring'),
                  style: theme.textTheme.bodySmall?.copyWith(
                    color: colorScheme.onSurfaceVariant,
                    fontSize: 12.5,
                  ),
                  textAlign: TextAlign.center,
                ),

                const Spacer(flex: 3),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
