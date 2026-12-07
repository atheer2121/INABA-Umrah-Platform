import 'package:flutter/material.dart';

/// Reusable Grouped Card Container for Settings Sections (Sections 6, 7, 8, 9)
///
/// Features:
/// - Rounded card (20px) with subtle ivory/surface background
/// - Gold vertical bar accent & section header icon on start side (physical right in RTL)
/// - Section Title in bold dark emerald / surface text
/// - Clean subtle row separators
class RequesterSettingsGroupCard extends StatelessWidget {
  final String title;
  final IconData icon;
  final List<Widget> children;

  const RequesterSettingsGroupCard({
    super.key,
    required this.title,
    required this.icon,
    required this.children,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;

    final cardBgColor = isDark ? const Color(0xFF14241C) : Colors.white;
    final borderColor = isDark
        ? const Color(0xFF263C2F)
        : const Color(0xFFEBEBEB);

    return Container(
      width: double.infinity,
      decoration: BoxDecoration(
        color: cardBgColor,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: borderColor, width: 1.0),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.25 : 0.04),
            blurRadius: 10,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          // ---------------------------------------------------------------
          // Section Header (Title + Icon + Radiant Gold Vertical Bar)
          // Uses Directionality so start is right in RTL and left in LTR
          // ---------------------------------------------------------------
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 14, 16, 8),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.start,
              children: [
                // Radiant Gold Vertical Bar Indicator
                Container(
                  width: 3.5,
                  height: 18,
                  decoration: BoxDecoration(
                    color: const Color(0xFFC5A059),
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
                const SizedBox(width: 8),
                Icon(
                  icon,
                  size: 18,
                  color: const Color(0xFFC5A059), // Warm Radiant Gold
                ),
                const SizedBox(width: 8),
                Text(
                  title,
                  style: TextStyle(
                    fontSize: 14.5,
                    fontWeight: FontWeight.bold,
                    color: isDark ? Colors.white : const Color(0xFF07291B),
                  ),
                ),
              ],
            ),
          ),

          // ---------------------------------------------------------------
          // Section Rows
          // ---------------------------------------------------------------
          ...children,
          const SizedBox(height: 6),
        ],
      ),
    );
  }
}

/// Standard Clickable Row for Settings (Account, Support, Info)
class RequesterSettingsMenuRow extends StatelessWidget {
  final String title;
  final String subtitle;
  final IconData icon;
  final VoidCallback onTap;
  final bool showDivider;

  const RequesterSettingsMenuRow({
    super.key,
    required this.title,
    required this.subtitle,
    required this.icon,
    required this.onTap,
    this.showDivider = true,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final colorScheme = theme.colorScheme;
    final isRtl = Directionality.of(context) == TextDirection.rtl;

    return Column(
      children: [
        Material(
          color: Colors.transparent,
          child: InkWell(
            onTap: onTap,
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
              child: Row(
                children: [
                  // Start: Outlined Icon (Physical Right in RTL, Physical Left in LTR)
                  Icon(
                    icon,
                    size: 22,
                    color: isDark ? const Color(0xFFB1C8BE) : const Color(0xFF1E3529),
                  ),

                  const SizedBox(width: 14),

                  // Center: Title & Subtitle aligned to start
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          title,
                          textAlign: TextAlign.start,
                          style: TextStyle(
                            fontSize: 13.5,
                            fontWeight: FontWeight.bold,
                            color: colorScheme.onSurface,
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          subtitle,
                          textAlign: TextAlign.start,
                          style: TextStyle(
                            fontSize: 11,
                            color: colorScheme.onSurfaceVariant.withValues(alpha: 0.8),
                          ),
                        ),
                      ],
                    ),
                  ),

                  const SizedBox(width: 12),

                  // End: Directional chevron pointing towards disclosure
                  Icon(
                    isRtl ? Icons.chevron_left_rounded : Icons.chevron_right_rounded,
                    size: 20,
                    color: isDark ? const Color(0xFF7E978B) : const Color(0xFFA0ABA5),
                  ),
                ],
              ),
            ),
          ),
        ),
        if (showDivider)
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16),
            child: Divider(
              height: 1,
              thickness: 0.8,
              color: isDark ? const Color(0xFF22362B) : const Color(0xFFF1F1F1),
            ),
          ),
      ],
    );
  }
}

/// Interactive Switch Row for Settings (Dark Mode, Notifications)
class RequesterSettingsSwitchRow extends StatelessWidget {
  final String title;
  final String subtitle;
  final IconData icon;
  final bool value;
  final ValueChanged<bool>? onChanged;
  final bool showDivider;

  const RequesterSettingsSwitchRow({
    super.key,
    required this.title,
    required this.subtitle,
    required this.icon,
    required this.value,
    required this.onChanged,
    this.showDivider = true,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final colorScheme = theme.colorScheme;

    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
          child: Row(
            children: [
              // Start: Outlined Icon (Physical Right in RTL, Physical Left in LTR)
              Icon(
                icon,
                size: 22,
                color: isDark ? const Color(0xFFB1C8BE) : const Color(0xFF1E3529),
              ),

              const SizedBox(width: 14),

              // Center: Title & Subtitle aligned to start
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      title,
                      textAlign: TextAlign.start,
                      style: TextStyle(
                        fontSize: 13.5,
                        fontWeight: FontWeight.bold,
                        color: colorScheme.onSurface,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      subtitle,
                      textAlign: TextAlign.start,
                      style: TextStyle(
                        fontSize: 11,
                        color: colorScheme.onSurfaceVariant.withValues(alpha: 0.8),
                      ),
                    ),
                  ],
                ),
              ),

              const SizedBox(width: 10),

              // End: Switch Toggle (Physical Left in RTL, Physical Right in LTR)
              Transform.scale(
                scale: 0.85,
                child: Switch(
                  value: value,
                  onChanged: onChanged,
                  activeTrackColor: const Color(0xFF0E4D34), // Emerald Green
                  activeThumbColor: Colors.white,
                  inactiveThumbColor: isDark ? const Color(0xFF7E978B) : Colors.white,
                  inactiveTrackColor: isDark ? const Color(0xFF2B3F34) : const Color(0xFFD6DDD8),
                ),
              ),
            ],
          ),
        ),
        if (showDivider)
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16),
            child: Divider(
              height: 1,
              thickness: 0.8,
              color: isDark ? const Color(0xFF22362B) : const Color(0xFFF1F1F1),
            ),
          ),
      ],
    );
  }
}
