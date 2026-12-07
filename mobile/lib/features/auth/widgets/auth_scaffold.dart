import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../../app/theme/app_theme.dart';
import 'auth_top_bar.dart';

/// Central scaffolding for INABA Authentication Screens.
///
/// Implements the mandatory 3-layer architecture:
/// - Layer 1: Fixed full-screen Kaaba background (assets/images/inaba_landing_background.webp)
/// - Layer 2: Fixed Top Safe Area navigation bar (Back + Language on LEFT, Theme on RIGHT)
/// - Layer 3: Foreground scrollable floating/overlapping ornamental authentication card
class AuthScaffold extends StatefulWidget {
  final Widget cardContent;
  final double heroHeightRatio;
  final VoidCallback? onBack;

  const AuthScaffold({
    super.key,
    required this.cardContent,
    this.heroHeightRatio = 0.36,
    this.onBack,
  });

  @override
  State<AuthScaffold> createState() => _AuthScaffoldState();
}

class _AuthScaffoldState extends State<AuthScaffold> {
  static const String _backgroundImagePath =
      'assets/images/inaba_landing_background.webp';

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    // Precache the shared background image asset for instant rendering
    precacheImage(const AssetImage(_backgroundImagePath), context);
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;

    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: SystemUiOverlayStyle(
        statusBarColor: Colors.transparent,
        statusBarIconBrightness: Brightness.light,
        statusBarBrightness: Brightness.dark,
        systemNavigationBarColor: Colors.transparent,
        systemNavigationBarIconBrightness:
            isDark ? Brightness.light : Brightness.dark,
      ),
      child: Scaffold(
        backgroundColor: Colors.black,
        resizeToAvoidBottomInset: false,
        body: Stack(
          fit: StackFit.expand,
          children: [
            // =================================================================
            // LAYER 1: FIXED FULL-SCREEN KAABA BACKGROUND IMAGE
            // Covers 100% of the screen from status bar to bottom navigation area
            // =================================================================
            Positioned.fill(
              child: Image.asset(
                _backgroundImagePath,
                fit: BoxFit.cover,
                alignment: const Alignment(0.0, -0.06),
                width: double.infinity,
                height: double.infinity,
                filterQuality: FilterQuality.medium,
              ),
            ),

            // Top Vignette Gradient for system icons & top controls legibility
            Positioned(
              top: 0,
              left: 0,
              right: 0,
              height: 190,
              child: IgnorePointer(
                child: DecoratedBox(
                  decoration: BoxDecoration(
                    gradient: LinearGradient(
                      colors: [
                        Colors.black.withValues(alpha: isDark ? 0.72 : 0.55),
                        Colors.black.withValues(alpha: 0.28),
                        Colors.transparent,
                      ],
                      begin: Alignment.topCenter,
                      end: Alignment.bottomCenter,
                      stops: const [0.0, 0.55, 1.0],
                    ),
                  ),
                ),
              ),
            ),

            // =================================================================
            // LAYER 2: SCROLLABLE FOREGROUND WITH OVERLAPPING ORNAMENTAL CARD
            // Background stays fixed while the card smoothly scrolls with keyboard
            // =================================================================
            SafeArea(
              bottom: false,
              child: Center(
                child: ConstrainedBox(
                  constraints: const BoxConstraints(maxWidth: 460),
                  child: LayoutBuilder(
                    builder: (context, constraints) {
                      final heroGap =
                          (constraints.maxHeight * widget.heroHeightRatio)
                              .clamp(90.0, 320.0);
                      final minCardHeight = constraints.maxHeight - heroGap;

                      return SingleChildScrollView(
                        physics: const ClampingScrollPhysics(),
                        padding: EdgeInsets.only(
                          bottom: MediaQuery.of(context).viewInsets.bottom +
                              MediaQuery.of(context).padding.bottom +
                              (MediaQuery.of(context).viewInsets.bottom > 0
                                  ? 16.0
                                  : 0.0),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.stretch,
                          children: [
                            // Hero Gap: Reveals the sacred Kaaba photograph above the card
                            SizedBox(height: heroGap),

                            // Overlapping Cream/Ivory Decorative Card
                            Container(
                              constraints: BoxConstraints(
                                minHeight: minCardHeight,
                              ),
                              decoration: BoxDecoration(
                                color: isDark
                                    ? const Color(0xFF13201B)
                                    : const Color(0xFFFFFDF9),
                                borderRadius: const BorderRadius.vertical(
                                  top: Radius.circular(32),
                                ),
                                border: Border.all(
                                  color: AppTheme.accentGold
                                      .withValues(alpha: 0.55),
                                  width: 1.2,
                                ),
                                boxShadow: [
                                  BoxShadow(
                                    color: Colors.black.withValues(alpha: 0.35),
                                    blurRadius: 24,
                                    offset: const Offset(0, -8),
                                  ),
                                ],
                              ),
                              child: Column(
                                mainAxisSize: MainAxisSize.min,
                                crossAxisAlignment: CrossAxisAlignment.stretch,
                                children: [
                                  // Subtle Islamic ornamental handle / crest
                                  Center(
                                    child: Container(
                                      width: 44,
                                      height: 4,
                                      margin: const EdgeInsets.only(
                                        top: 10,
                                        bottom: 10,
                                      ),
                                      decoration: BoxDecoration(
                                        color: AppTheme.accentGold
                                            .withValues(alpha: 0.50),
                                        borderRadius: BorderRadius.circular(2),
                                      ),
                                    ),
                                  ),

                                  // Card Content Body
                                  Padding(
                                    padding: const EdgeInsets.fromLTRB(
                                      22.0,
                                      0.0,
                                      22.0,
                                      18.0,
                                    ),
                                    child: widget.cardContent,
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),
                      );
                    },
                  ),
                ),
              ),
            ),

            // =================================================================
            // LAYER 3: FIXED TOP SAFE AREA CONTROLS
            // Language selector (LEFT) & Theme switcher (RIGHT) remain always reachable
            // =================================================================
            SafeArea(
              child: Align(
                alignment: Alignment.topCenter,
                child: ConstrainedBox(
                  constraints: const BoxConstraints(maxWidth: 460),
                  child: Padding(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 16.0,
                      vertical: 8.0,
                    ),
                    child: AuthTopBar(onBack: widget.onBack),
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
