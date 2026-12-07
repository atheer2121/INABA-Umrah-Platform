import 'package:flutter/material.dart';
import '../core/theme/app_theme.dart';
import '../core/constants/app_strings.dart';
import '../widgets/textual_logo.dart';
import '../widgets/service_card.dart';
import '../widgets/request_preview_card.dart';
import 'tracking_screen.dart';

/// Screen 1: INABA Mobile Home Screen
/// Preliminary Flutter Mobile Prototype — Week 4
class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key});

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  int _currentNavIndex = 0;

  void _navigateToTracking() {
    Navigator.push(
      context,
      MaterialPageRoute(builder: (context) => const RequestTrackingScreen()),
    );
  }

  void _showComingSoonSnackBar(String title) {
    ScaffoldMessenger.of(context).hideCurrentSnackBar();
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text('$title: ${AppStrings.featureComingLater}'),
        backgroundColor: AppTheme.primary,
        behavior: SnackBarBehavior.floating,
        duration: const Duration(seconds: 2),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const TextualLogo(fontSize: 20),
        actions: [
          IconButton(
            tooltip: AppStrings.notificationsTitle,
            icon: const Badge(
              smallSize: 8,
              backgroundColor: AppTheme.accent,
              child: Icon(Icons.notifications_outlined, size: 24),
            ),
            onPressed: () => _showComingSoonSnackBar(AppStrings.notificationsTitle),
          ),
          IconButton(
            tooltip: AppStrings.profileTitle,
            icon: const Icon(Icons.account_circle_outlined, size: 24),
            onPressed: () => _showComingSoonSnackBar(AppStrings.profileTitle),
          ),
          const SizedBox(width: 4),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Welcome Banner
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: AppTheme.primaryLight,
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(color: AppTheme.borderColor),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                      decoration: BoxDecoration(
                        color: AppTheme.accent.withAlpha(51),
                        borderRadius: BorderRadius.circular(20),
                      ),
                      child: const Text(
                        AppStrings.prototypeNoticeHeader,
                        style: TextStyle(
                          color: AppTheme.primary,
                          fontSize: 11,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                    ),
                    const SizedBox(height: 8),
                    const Text(
                      AppStrings.welcomeGreeting,
                      style: TextStyle(
                        color: AppTheme.primary,
                        fontSize: 16,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                    const SizedBox(height: 4),
                    const Text(
                      AppStrings.welcomeSubtext,
                      style: TextStyle(
                        color: AppTheme.textSecondary,
                        fontSize: 12,
                        height: 1.5,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 18),

              // Primary Action: Service Card (طلب عمرة بالإنابة)
              ServiceCard(
                onTap: () {
                  _showComingSoonSnackBar('نموذج تقديم الطلب بالجوال (متاح كصفحة ويب كاملة في المرحلة الثانية)');
                },
              ),
              const SizedBox(height: 18),

              // Secondary Action Row: "متابعة طلباتي"
              Row(
                children: [
                  const Expanded(
                    child: Text(
                      AppStrings.activeRequestHeader,
                      style: TextStyle(
                        color: AppTheme.primary,
                        fontSize: 15,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                  ),
                  TextButton.icon(
                    onPressed: _navigateToTracking,
                    icon: const Icon(Icons.format_list_bulleted, size: 16),
                    label: const Text(
                      AppStrings.secondaryCta,
                      style: TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 6),

              // Active Request Preview Card
              RequestPreviewCard(
                onTap: _navigateToTracking,
              ),
              const SizedBox(height: 20),

              // Service Explanation Highlights
              const Text(
                'ركائز المتابعة والتوثيق',
                style: TextStyle(
                  color: AppTheme.primary,
                  fontSize: 15,
                  fontWeight: FontWeight.bold,
                ),
              ),
              const SizedBox(height: 10),
              Row(
                children: [
                  Expanded(
                    child: _buildFeaturePillar(
                      icon: Icons.camera_alt_outlined,
                      title: 'توثيق مرحلي',
                      desc: 'إثباتات مصورة لكل مرحلة من مراحل النسك.',
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: _buildFeaturePillar(
                      icon: Icons.verified_user_outlined,
                      title: 'مراجعة إدارية',
                      desc: 'تدقيق المستندات والاعتماد قبل الإغلاق.',
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 16),
            ],
          ),
        ),
      ),
      bottomNavigationBar: BottomNavigationBar(
        currentIndex: _currentNavIndex,
        onTap: (index) {
          if (index == 1) {
            _navigateToTracking();
          } else if (index != 0) {
            setState(() => _currentNavIndex = index);
            final titles = ['الرئيسية', 'طلباتي', 'الإشعارات', 'حسابي'];
            _showComingSoonSnackBar(titles[index]);
            setState(() => _currentNavIndex = 0);
          } else {
            setState(() => _currentNavIndex = 0);
          }
        },
        type: BottomNavigationBarType.fixed,
        selectedItemColor: AppTheme.primary,
        unselectedItemColor: AppTheme.textMuted,
        backgroundColor: AppTheme.bgSurface,
        selectedLabelStyle: const TextStyle(fontWeight: FontWeight.bold, fontSize: 12),
        unselectedLabelStyle: const TextStyle(fontSize: 11),
        items: const [
          BottomNavigationBarItem(
            icon: Icon(Icons.home_outlined),
            activeIcon: Icon(Icons.home),
            label: AppStrings.homeTitle,
          ),
          BottomNavigationBarItem(
            icon: Icon(Icons.receipt_long_outlined),
            activeIcon: Icon(Icons.receipt_long),
            label: AppStrings.myRequestsTitle,
          ),
          BottomNavigationBarItem(
            icon: Icon(Icons.notifications_none_outlined),
            activeIcon: Icon(Icons.notifications),
            label: AppStrings.notificationsTitle,
          ),
          BottomNavigationBarItem(
            icon: Icon(Icons.person_outline),
            activeIcon: Icon(Icons.person),
            label: AppStrings.profileTitle,
          ),
        ],
      ),
    );
  }

  Widget _buildFeaturePillar({
    required IconData icon,
    required String title,
    required String desc,
  }) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: AppTheme.bgSurface,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: AppTheme.borderColor),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, color: AppTheme.accent, size: 22),
          const SizedBox(height: 8),
          Text(
            title,
            style: const TextStyle(
              color: AppTheme.primary,
              fontSize: 13,
              fontWeight: FontWeight.bold,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            desc,
            style: const TextStyle(
              color: AppTheme.textSecondary,
              fontSize: 11,
              height: 1.4,
            ),
          ),
        ],
      ),
    );
  }
}
