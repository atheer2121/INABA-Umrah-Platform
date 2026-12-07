import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';

/// Performer Quick Actions Grid (Phase M1.4)
///
/// Provides field-ready quick links to all 4 secondary shell tabs:
/// - Tab 1: Assignments (التكليفات)
/// - Tab 2: Execution (التنفيذ)
/// - Tab 3: Evidence (الأدلة)
/// - Tab 4: Account / Profile (الملف الشخصي)
class PerformerQuickActions extends StatelessWidget {
  final ValueChanged<int> onSelectTab;

  const PerformerQuickActions({
    super.key,
    required this.onSelectTab,
  });

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;

    final actions = [
      _QuickActionItem(
        icon: Icons.assignment_outlined,
        label: loc.get('perf_qa_assignments'),
        tabIndex: 1,
      ),
      _QuickActionItem(
        icon: Icons.route_outlined,
        label: loc.get('perf_qa_execution'),
        tabIndex: 2,
      ),
      _QuickActionItem(
        icon: Icons.photo_library_outlined,
        label: loc.get('perf_qa_evidence'),
        tabIndex: 3,
      ),
      _QuickActionItem(
        icon: Icons.person_outline,
        label: loc.get('perf_qa_profile'),
        tabIndex: 4,
      ),
    ];

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Icon(Icons.bolt_outlined, size: 18, color: colorScheme.secondary),
            const SizedBox(width: 6),
            Text(
              loc.get('perf_quick_actions'),
              style: TextStyle(
                fontSize: 14,
                fontWeight: FontWeight.bold,
                color: colorScheme.onSurface,
              ),
            ),
          ],
        ),
        const SizedBox(height: 10),
        GridView.builder(
          shrinkWrap: true,
          physics: const NeverScrollableScrollPhysics(),
          gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
            crossAxisCount: 2,
            crossAxisSpacing: 10,
            mainAxisSpacing: 10,
            childAspectRatio: 2.2,
          ),
          itemCount: actions.length,
          itemBuilder: (context, index) {
            final item = actions[index];
            return InkWell(
              onTap: () => onSelectTab(item.tabIndex),
              borderRadius: BorderRadius.circular(12),
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                decoration: BoxDecoration(
                  color: colorScheme.surface,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(
                    color: colorScheme.outlineVariant,
                    width: 1,
                  ),
                  boxShadow: [
                    BoxShadow(
                      color: colorScheme.shadow.withValues(alpha: 0.02),
                      blurRadius: 4,
                      offset: const Offset(0, 1),
                    ),
                  ],
                ),
                child: Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.all(8),
                      decoration: BoxDecoration(
                        color: colorScheme.primary.withValues(alpha: 0.1),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Icon(
                        item.icon,
                        size: 20,
                        color: colorScheme.primary,
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Text(
                        item.label,
                        style: TextStyle(
                          fontSize: 12.5,
                          fontWeight: FontWeight.w600,
                          color: colorScheme.onSurface,
                        ),
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                  ],
                ),
              ),
            );
          },
        ),
      ],
    );
  }
}

class _QuickActionItem {
  final IconData icon;
  final String label;
  final int tabIndex;

  const _QuickActionItem({
    required this.icon,
    required this.label,
    required this.tabIndex,
  });
}
