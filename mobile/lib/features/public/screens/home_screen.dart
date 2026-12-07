import 'package:flutter/material.dart';
import '../../../app/theme/app_theme.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../core/widgets/inaba_app_bar.dart';
import '../../../core/widgets/common_states.dart';
import '../../../app/router/app_router.dart';

class HomeScreen extends StatelessWidget {
  const HomeScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);

    return Scaffold(
      appBar: InabaAppBar(
        title: '${loc.appName} — ${loc.get("app_name_en")}',
      ),
      body: SingleChildScrollView(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            const InabaAcademicNoticeBanner(),

            // Hero Section
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 30),
              decoration: const BoxDecoration(
                gradient: LinearGradient(
                  colors: [AppTheme.primary, AppTheme.primaryDark],
                  begin: Alignment.topCenter,
                  end: Alignment.bottomCenter,
                ),
              ),
              child: Column(
                children: [
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                    decoration: BoxDecoration(
                      color: AppTheme.accent.withValues(alpha: 0.2),
                      borderRadius: BorderRadius.circular(20),
                      border: Border.all(color: AppTheme.accentLight.withValues(alpha: 0.4)),
                    ),
                    child: Text(
                      loc.appName,
                      style: const TextStyle(
                        color: AppTheme.accentLight,
                        fontWeight: FontWeight.bold,
                        fontSize: 13,
                      ),
                    ),
                  ),
                  const SizedBox(height: 16),
                  Text(
                    loc.appTagline,
                    textAlign: TextAlign.center,
                    style: const TextStyle(
                      color: Colors.white,
                      fontSize: 20,
                      fontWeight: FontWeight.bold,
                      height: 1.3,
                    ),
                  ),
                  const SizedBox(height: 12),
                  Text(
                    loc.academicNotice,
                    textAlign: TextAlign.center,
                    style: TextStyle(
                      color: Colors.white.withValues(alpha: 0.85),
                      fontSize: 13,
                      height: 1.4,
                    ),
                  ),
                  const SizedBox(height: 24),
                  Row(
                    children: [
                      Expanded(
                        child: ElevatedButton(
                          onPressed: () {
                            Navigator.of(context).pushNamed(AppRoutes.login);
                          },
                          style: ElevatedButton.styleFrom(
                            backgroundColor: AppTheme.accent,
                            foregroundColor: AppTheme.primaryDark,
                          ),
                          child: Text(loc.get('nav_login')),
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: OutlinedButton(
                          onPressed: () {
                            Navigator.of(context).pushNamed(AppRoutes.howItWorks);
                          },
                          style: OutlinedButton.styleFrom(
                            foregroundColor: Colors.white,
                            side: const BorderSide(color: Colors.white70),
                          ),
                          child: Text(loc.get('nav_how_it_works')),
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),

            // Navigation Grid to discover all public and informational sections
            Padding(
              padding: const EdgeInsets.all(16.0),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    loc.get('nav_how_it_works'),
                    style: const TextStyle(
                      color: AppTheme.primary,
                      fontSize: 16,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                  const SizedBox(height: 12),
                  _buildNavCard(
                    context,
                    icon: Icons.info_outline,
                    title: loc.get('nav_about'),
                    subtitle: loc.get('about_subtitle'),
                    route: AppRoutes.about,
                  ),
                  _buildNavCard(
                    context,
                    icon: Icons.alt_route,
                    title: loc.get('nav_how_it_works'),
                    subtitle: loc.get('how_subtitle'),
                    route: AppRoutes.howItWorks,
                  ),
                  _buildNavCard(
                    context,
                    icon: Icons.verified,
                    title: loc.get('nav_verify_certificate'),
                    subtitle: loc.get('verify_subtitle'),
                    route: AppRoutes.verifyCertificate,
                  ),
                  _buildNavCard(
                    context,
                    icon: Icons.help_outline,
                    title: loc.get('nav_faq'),
                    subtitle: loc.get('faq_subtitle'),
                    route: AppRoutes.faq,
                  ),
                  _buildNavCard(
                    context,
                    icon: Icons.support_agent,
                    title: loc.get('nav_contact'),
                    subtitle: loc.get('contact_subtitle'),
                    route: AppRoutes.contact,
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildNavCard(
    BuildContext context, {
    required IconData icon,
    required String title,
    required String subtitle,
    required String route,
  }) {
    return Card(
      margin: const EdgeInsets.only(bottom: 10),
      child: ListTile(
        leading: Container(
          padding: const EdgeInsets.all(8),
          decoration: BoxDecoration(
            color: AppTheme.primarySubtle,
            borderRadius: BorderRadius.circular(8),
          ),
          child: Icon(icon, color: AppTheme.primary, size: 22),
        ),
        title: Text(
          title,
          style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14),
        ),
        subtitle: Text(
          subtitle,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: const TextStyle(color: AppTheme.textMuted, fontSize: 12),
        ),
        trailing: const Icon(Icons.chevron_right, size: 18, color: AppTheme.textMuted),
        onTap: () => Navigator.of(context).pushNamed(route),
      ),
    );
  }
}
