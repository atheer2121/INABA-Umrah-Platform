import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../screens/requester_new_request_screen.dart';

/// Primary Call-To-Action Banner for Requester Dashboard (Section 5)
///
/// Features:
/// - Prominent horizontal CTA banner directly beneath the Welcome Hero
/// - Dark emerald gradient surface with refined gold borders
/// - Ornamental Kaaba/mosque motif illustration on the right (RTL)
/// - Circular golden navigation control with arrow on the left (RTL)
/// - Strong Arabic heading: "طلب عمرة جديد" and subtitle: "ابدأ بطلب عمرة جديدة لمن تحب"
/// - Entire card is tappable and opens the existing [RequesterNewRequestScreen]
class RequesterPrimaryCta extends StatelessWidget {
  final VoidCallback? onCreated;

  const RequesterPrimaryCta({
    super.key,
    this.onCreated,
  });

  Future<void> _handleNewRequest(BuildContext context) async {
    final result = await Navigator.of(context).push<bool>(
      MaterialPageRoute(
        builder: (_) => const RequesterNewRequestScreen(),
      ),
    );
    if (result == true) {
      onCreated?.call();
    }
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final isRtl = Directionality.of(context) == TextDirection.rtl;

    return Container(
      width: double.infinity,
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(18),
        gradient: const LinearGradient(
          begin: AlignmentDirectional.topStart,
          end: AlignmentDirectional.bottomEnd,
          colors: [
            Color(0xFF07291B), // Midnight Forest
            Color(0xFF0E4D34), // Deep Emerald Green
          ],
        ),
        border: Border.all(
          color: AppTheme.accentGold.withValues(alpha: 0.45),
          width: 1.2,
        ),
        boxShadow: [
          BoxShadow(
            color: const Color(0xFF07291B).withValues(alpha: 0.22),
            blurRadius: 14,
            offset: const Offset(0, 5),
          ),
        ],
      ),
      child: Material(
        color: Colors.transparent,
        borderRadius: BorderRadius.circular(18),
        child: InkWell(
          onTap: () => _handleNewRequest(context),
          borderRadius: BorderRadius.circular(18),
          splashColor: AppTheme.accentGold.withValues(alpha: 0.15),
          highlightColor: Colors.white.withValues(alpha: 0.05),
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16.0, vertical: 16.0),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.center,
              children: [
                // -------------------------------------------------------------
                // START SIDE (Right in RTL): Kaaba/Mosque Ornamental Motif
                // -------------------------------------------------------------
                Container(
                  width: 48,
                  height: 48,
                  decoration: BoxDecoration(
                    color: AppTheme.accentGold.withValues(alpha: 0.14),
                    shape: BoxShape.circle,
                    border: Border.all(
                      color: AppTheme.accentGold.withValues(alpha: 0.6),
                      width: 1.2,
                    ),
                  ),
                  child: Center(
                    child: Icon(
                      Icons.mosque_outlined,
                      color: AppTheme.accentGold,
                      size: 26,
                    ),
                  ),
                ),
                const SizedBox(width: 14),

                // -------------------------------------------------------------
                // CENTER: Strong Arabic Heading & Supporting Copy
                // -------------------------------------------------------------
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Text(
                        loc.get('req_new_request_banner_title'),
                        style: const TextStyle(
                          fontSize: 16.5,
                          fontWeight: FontWeight.bold,
                          color: Colors.white,
                          letterSpacing: -0.2,
                          height: 1.25,
                        ),
                      ),
                      const SizedBox(height: 3),
                      Text(
                        loc.get('req_new_request_banner_desc'),
                        style: TextStyle(
                          fontSize: 12,
                          color: const Color(0xFFE2D4B7),
                          fontWeight: FontWeight.w400,
                          height: 1.3,
                        ),
                      ),
                    ],
                  ),
                ),

                const SizedBox(width: 10),

                // -------------------------------------------------------------
                // END SIDE (Left in RTL): Circular Golden Navigation Control
                // -------------------------------------------------------------
                Container(
                  width: 38,
                  height: 38,
                  decoration: BoxDecoration(
                    color: AppTheme.accentGold,
                    shape: BoxShape.circle,
                    boxShadow: [
                      BoxShadow(
                        color: AppTheme.accentGold.withValues(alpha: 0.35),
                        blurRadius: 8,
                        offset: const Offset(0, 2),
                      ),
                    ],
                  ),
                  child: Center(
                    child: Icon(
                      isRtl ? Icons.arrow_back_ios_new_rounded : Icons.arrow_forward_ios_rounded,
                      color: const Color(0xFF07291B),
                      size: 16,
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
