import 'package:flutter/material.dart';
import '../../app/theme/app_theme.dart';
import '../../app/localization/app_localizations.dart';
import '../errors/exceptions.dart';

/// Semantic classification of user-facing errors (Phase M1.5)
enum InabaErrorType {
  network,
  server,
  auth,
  generic;

  static InabaErrorType fromException(Object? error) {
    if (error is NetworkException) return InabaErrorType.network;
    if (error is ServerException) return InabaErrorType.server;
    if (error is UnauthorizedException) return InabaErrorType.auth;
    return InabaErrorType.generic;
  }
}

/// Standard INABA Loading Indicator Widget
/// Theme-aware: Adapts primary brand color and typography to light/dark modes using ColorScheme.
class InabaLoadingWidget extends StatelessWidget {
  final String? message;
  const InabaLoadingWidget({super.key, this.message});

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;

    return Center(
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          CircularProgressIndicator(
            color: colorScheme.primary,
            strokeWidth: 3,
          ),
          const SizedBox(height: 16),
          Text(
            message ?? loc.get('state_loading'),
            style: TextStyle(
              color: colorScheme.onSurfaceVariant,
              fontSize: 14,
              fontWeight: FontWeight.w500,
            ),
          ),
        ],
      ),
    );
  }
}

/// Standard INABA Empty State Display
/// Theme-aware: Circular badge and high-contrast typography in dark mode.
class InabaEmptyWidget extends StatelessWidget {
  final String title;
  final String? subtitle;
  final IconData icon;
  final Widget? action;

  const InabaEmptyWidget({
    super.key,
    required this.title,
    this.subtitle,
    this.icon = Icons.inbox_outlined,
    this.action,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;

    return Center(
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 24.0, vertical: 32.0),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              padding: const EdgeInsets.all(20),
              decoration: BoxDecoration(
                color: colorScheme.primary.withValues(alpha: 0.10),
                shape: BoxShape.circle,
              ),
              child: Icon(
                icon,
                size: 48,
                color: colorScheme.primary,
              ),
            ),
            const SizedBox(height: 16),
            Text(
              title,
              textAlign: TextAlign.center,
              style: TextStyle(
                color: colorScheme.onSurface,
                fontSize: 17,
                fontWeight: FontWeight.bold,
              ),
            ),
            if (subtitle != null) ...[
              const SizedBox(height: 8),
              Text(
                subtitle!,
                textAlign: TextAlign.center,
                style: TextStyle(
                  color: colorScheme.onSurfaceVariant,
                  fontSize: 14,
                  height: 1.4,
                ),
              ),
            ],
            if (action != null) ...[
              const SizedBox(height: 20),
              action!,
            ],
          ],
        ),
      ),
    );
  }
}

/// Standard INABA Error State Display (Phase M1.5)
/// Theme-aware: Semantic danger container adapting to light/dark/system mode.
/// Strictly presents calm, nontechnical, localized descriptions without exposing
/// raw HTTP status codes, SQL details, PHP errors, stack traces, or endpoint URLs.
class InabaErrorWidget extends StatelessWidget {
  final String? title;
  final String? message;
  final InabaErrorType type;
  final VoidCallback? onRetry;
  final IconData? icon;

  const InabaErrorWidget({
    super.key,
    this.title,
    this.message,
    this.type = InabaErrorType.generic,
    this.onRetry,
    this.icon,
  });

  /// Factory helper to build an InabaErrorWidget directly from an exception
  factory InabaErrorWidget.fromError({
    Key? key,
    required Object? error,
    VoidCallback? onRetry,
  }) {
    final type = InabaErrorType.fromException(error);
    return InabaErrorWidget(
      key: key,
      type: type,
      onRetry: onRetry,
    );
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;

    final IconData effectiveIcon = icon ?? _resolveDefaultIcon(type);
    final String effectiveTitle = title ?? _resolveDefaultTitle(type, loc);
    final String effectiveMessage = message ?? _resolveDefaultMessage(type, loc);

    return Center(
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 24.0, vertical: 32.0),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              padding: const EdgeInsets.all(18),
              decoration: BoxDecoration(
                color: colorScheme.error.withValues(alpha: 0.12),
                shape: BoxShape.circle,
              ),
              child: Icon(
                effectiveIcon,
                size: 46,
                color: colorScheme.error,
              ),
            ),
            const SizedBox(height: 16),
            Text(
              effectiveTitle,
              textAlign: TextAlign.center,
              style: TextStyle(
                color: colorScheme.onSurface,
                fontSize: 17,
                fontWeight: FontWeight.bold,
              ),
            ),
            const SizedBox(height: 8),
            Text(
              effectiveMessage,
              textAlign: TextAlign.center,
              style: TextStyle(
                color: colorScheme.onSurfaceVariant,
                fontSize: 14,
                height: 1.45,
              ),
            ),
            if (onRetry != null) ...[
              const SizedBox(height: 20),
              ElevatedButton.icon(
                onPressed: onRetry,
                icon: const Icon(Icons.refresh, size: 18),
                label: Text(loc.get('retry')),
                style: ElevatedButton.styleFrom(
                  backgroundColor: colorScheme.primary,
                  foregroundColor: colorScheme.onPrimary,
                  padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 12),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(10),
                  ),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  IconData _resolveDefaultIcon(InabaErrorType type) {
    switch (type) {
      case InabaErrorType.network:
        return Icons.wifi_off_outlined;
      case InabaErrorType.server:
        return Icons.cloud_off_outlined;
      case InabaErrorType.auth:
        return Icons.lock_clock_outlined;
      case InabaErrorType.generic:
        return Icons.error_outline;
    }
  }

  String _resolveDefaultTitle(InabaErrorType type, AppLocalizations loc) {
    switch (type) {
      case InabaErrorType.network:
        return loc.get('network_error_title');
      case InabaErrorType.server:
        return loc.get('server_error_title');
      case InabaErrorType.auth:
        return loc.get('session_expired_title');
      case InabaErrorType.generic:
        return loc.get('generic_error_title');
    }
  }

  String _resolveDefaultMessage(InabaErrorType type, AppLocalizations loc) {
    switch (type) {
      case InabaErrorType.network:
        return loc.get('network_error_desc');
      case InabaErrorType.server:
        return loc.get('server_error_desc');
      case InabaErrorType.auth:
        return loc.get('session_expired_desc');
      case InabaErrorType.generic:
        return loc.get('generic_error_desc');
    }
  }
}

/// Standard INABA Academic Badge
/// Displays graduation project regulatory compliance notice.
class InabaAcademicNoticeBanner extends StatelessWidget {
  const InabaAcademicNoticeBanner({super.key});

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final isDark = Theme.of(context).brightness == Brightness.dark;

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
      decoration: BoxDecoration(
        color: isDark ? AppTheme.darkBgSurface : AppTheme.accentLight,
        border: isDark ? const Border(bottom: BorderSide(color: AppTheme.darkBorder, width: 0.8)) : null,
      ),
      child: Row(
        children: [
          Icon(
            Icons.verified_outlined,
            size: 16,
            color: isDark ? AppTheme.accentGold : AppTheme.accent,
          ),
          const SizedBox(width: 8),
          Expanded(
            child: Text(
              loc.academicNotice,
              style: TextStyle(
                color: isDark ? AppTheme.darkTextSecondary : AppTheme.textSecondary,
                fontSize: 11,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
