import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';

/// Premium Emerald Bottom Navigation Bar for Requester Shell (Section 9)
///
/// Features:
/// - Deep emerald background gradient (Midnight Forest to Deep Emerald)
/// - Smooth rounded top corners (22px) with subtle radiant gold top border
/// - Gold-accent active item with an elegant top indicator bar
/// - White outlined inactive icons and clear localized labels
/// - Approved RTL visual order:
///   1. الرئيسية (Home)
///   2. طلباتي (My Requests)
///   3. المستفيدون (Beneficiaries)
///   4. الدعم (Support)
///   5. الإعدادات (Settings / Account)
/// - Proper bottom SafeArea padding
class RequesterEmeraldBottomNav extends StatelessWidget {
  final int currentIndex;
  final ValueChanged<int> onSelectTab;

  const RequesterEmeraldBottomNav({
    super.key,
    required this.currentIndex,
    required this.onSelectTab,
  });

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);

    final items = [
      _BottomNavItemData(
        index: 0,
        label: loc.get('req_tab_home'),
        activeIcon: Icons.home_rounded,
        inactiveIcon: Icons.home_outlined,
      ),
      _BottomNavItemData(
        index: 1,
        label: loc.get('req_tab_requests'),
        activeIcon: Icons.assignment_rounded,
        inactiveIcon: Icons.assignment_outlined,
      ),
      _BottomNavItemData(
        index: 2,
        label: loc.get('req_qa_beneficiaries'),
        activeIcon: Icons.people_rounded,
        inactiveIcon: Icons.people_outline_rounded,
      ),
      _BottomNavItemData(
        index: 3,
        label: loc.get('req_qa_support_short'),
        activeIcon: Icons.headset_mic_rounded,
        inactiveIcon: Icons.headset_mic_outlined,
      ),
      _BottomNavItemData(
        index: 4,
        label: loc.get('req_tab_settings'),
        activeIcon: Icons.settings_rounded,
        inactiveIcon: Icons.settings_outlined,
      ),
    ];

    return Container(
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          begin: Alignment.topCenter,
          end: Alignment.bottomCenter,
          colors: [
            Color(0xFF07291B), // Midnight Forest
            Color(0xFF0B3A27), // Deep Emerald
          ],
        ),
        borderRadius: const BorderRadius.vertical(top: Radius.circular(22)),
        border: Border(
          top: BorderSide(
            color: AppTheme.accentGold.withValues(alpha: 0.35),
            width: 1.2,
          ),
        ),
        boxShadow: [
          BoxShadow(
            color: const Color(0xFF07291B).withValues(alpha: 0.35),
            blurRadius: 16,
            offset: const Offset(0, -4),
          ),
        ],
      ),
      child: SafeArea(
        top: false,
        child: SizedBox(
          height: 64,
          child: Row(
            mainAxisAlignment: MainAxisAlignment.spaceAround,
            children: items.map((item) {
              final isSelected = currentIndex == item.index;
              return Expanded(
                child: InkWell(
                  onTap: () => onSelectTab(item.index),
                  splashColor: AppTheme.accentGold.withValues(alpha: 0.15),
                  highlightColor: Colors.white.withValues(alpha: 0.05),
                  child: Column(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      // Active indicator bar
                      Container(
                        height: 3,
                        width: 22,
                        decoration: BoxDecoration(
                          color: isSelected ? AppTheme.accentGold : Colors.transparent,
                          borderRadius: BorderRadius.circular(2),
                        ),
                      ),
                      const SizedBox(height: 5),

                      // Icon
                      Icon(
                        isSelected ? item.activeIcon : item.inactiveIcon,
                        size: 22,
                        color: isSelected
                            ? AppTheme.accentGold
                            : Colors.white.withValues(alpha: 0.72),
                      ),
                      const SizedBox(height: 3),

                      // Label
                      Text(
                        item.label,
                        style: TextStyle(
                          fontSize: 10.5,
                          fontWeight: isSelected ? FontWeight.bold : FontWeight.w500,
                          color: isSelected
                              ? AppTheme.accentGold
                              : Colors.white.withValues(alpha: 0.72),
                          letterSpacing: 0.1,
                          height: 1.1,
                        ),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ],
                  ),
                ),
              );
            }).toList(),
          ),
        ),
      ),
    );
  }
}

class _BottomNavItemData {
  final int index;
  final String label;
  final IconData activeIcon;
  final IconData inactiveIcon;

  const _BottomNavItemData({
    required this.index,
    required this.label,
    required this.activeIcon,
    required this.inactiveIcon,
  });
}
