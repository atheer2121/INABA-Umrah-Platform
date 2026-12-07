import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../widgets/landing_action_buttons.dart';
import '../widgets/landing_language_selector.dart';
import '../widgets/landing_theme_toggle.dart';

/// INABA Mobile Canonical Public Landing Screen
///
/// Displayed exclusively to unauthenticated users prior to authentication.
/// Features:
/// - Official full-screen background: `assets/images/inaba_landing_background.webp`
/// - Top bar: Fixed physical row layout (Left: Language Selector, Right: Theme Toggle)
/// - Center: Large, elegant Diwani Arabic calligraphic brand focal word "إنابة"
/// - Bottom: Exactly two primary actions (Login & Create Account)
/// - Flutter Web responsive constraint (max width: 460 px)
/// - Zero marketing cards, zero duplicate logos, zero clutter
class LandingScreen extends StatefulWidget {
  const LandingScreen({super.key});

  @override
  State<LandingScreen> createState() => _LandingScreenState();
}

class _LandingScreenState extends State<LandingScreen> {
  static const String _backgroundImagePath =
      'assets/images/inaba_landing_background.webp';
  static const String _calligraphyImagePath =
      'assets/images/inaba_calligraphy_white.png';

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    // Precache the landing image assets for instant, smooth rendering
    precacheImage(const AssetImage(_backgroundImagePath), context);
    precacheImage(const AssetImage(_calligraphyImagePath), context);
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
        body: Stack(
          fit: StackFit.expand,
          children: [
            // =================================================================
            // 1. OFFICIAL FULLSCREEN BACKGROUND IMAGE
            // =================================================================
            Image.asset(
              _backgroundImagePath,
              fit: BoxFit.cover,
              alignment: const Alignment(0.0, -0.06),
              width: double.infinity,
              height: double.infinity,
              filterQuality: FilterQuality.medium,
            ),

            // =================================================================
            // 2. SUBTLE TOP VIGNETTE GRADIENT (Readability for Top Controls)
            // =================================================================
            Positioned(
              top: 0,
              left: 0,
              right: 0,
              height: 200,
              child: IgnorePointer(
                child: DecoratedBox(
                  decoration: BoxDecoration(
                    gradient: LinearGradient(
                      colors: [
                        Colors.black.withValues(alpha: isDark ? 0.70 : 0.52),
                        Colors.black.withValues(alpha: isDark ? 0.35 : 0.22),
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
            // 3. SUBTLE BOTTOM VIGNETTE GRADIENT (Readability for CTAs)
            // =================================================================
            Positioned(
              bottom: 0,
              left: 0,
              right: 0,
              height: 250,
              child: IgnorePointer(
                child: DecoratedBox(
                  decoration: BoxDecoration(
                    gradient: LinearGradient(
                      colors: [
                        Colors.transparent,
                        Colors.black.withValues(alpha: isDark ? 0.50 : 0.35),
                        Colors.black.withValues(alpha: isDark ? 0.85 : 0.70),
                      ],
                      begin: Alignment.topCenter,
                      end: Alignment.bottomCenter,
                      stops: const [0.0, 0.50, 1.0],
                    ),
                  ),
                ),
              ),
            ),

            // =================================================================
            // 4. MAIN INTERACTIVE CONTENT (SafeArea + Responsive Canvas)
            // =================================================================
            SafeArea(
              child: Center(
                child: ConstrainedBox(
                  constraints: const BoxConstraints(maxWidth: 460),
                  child: LayoutBuilder(
                    builder: (context, constraints) {
                      final calligraphyWidth =
                          (constraints.maxWidth * 0.48).clamp(190.0, 260.0);
                      return SingleChildScrollView(
                        physics: const ClampingScrollPhysics(),
                        child: ConstrainedBox(
                          constraints: BoxConstraints(
                            minHeight: constraints.maxHeight,
                          ),
                          child: IntrinsicHeight(
                            child: Padding(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 20.0,
                                vertical: 12.0,
                              ),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.stretch,
                                children: [
                                  // -------------------------------------------
                                  // TOP SAFE AREA: Language (LEFT) & Theme (RIGHT)
                                  // Explicit LTR wrapper enforces approved physical placement
                                  // -------------------------------------------
                                  Directionality(
                                    textDirection: TextDirection.ltr,
                                    child: Row(
                                      mainAxisAlignment:
                                          MainAxisAlignment.spaceBetween,
                                      crossAxisAlignment:
                                          CrossAxisAlignment.center,
                                      children: const [
                                        LandingLanguageSelector(),
                                        LandingThemeToggle(),
                                      ],
                                    ),
                                  ),

                                  // Flexible spacer above central focal calligraphy
                                  const Spacer(flex: 3),

                                  // -------------------------------------------
                                  // CENTRAL BRAND FOCAL IDENTITY: "إنابة"
                                  // Approved official white Arabic calligraphy asset
                                  // -------------------------------------------
                                  Center(
                                    child: Stack(
                                      alignment: Alignment.center,
                                      children: [
                                        // Subtle ambient shadow behind the calligraphy for legibility
                                        Container(
                                          width: calligraphyWidth * 0.70,
                                          height: 44,
                                          decoration: BoxDecoration(
                                            borderRadius:
                                                BorderRadius.circular(22),
                                            boxShadow: [
                                              BoxShadow(
                                                color: Colors.black
                                                    .withValues(alpha: 0.30),
                                                blurRadius: 28,
                                                spreadRadius: 4,
                                              ),
                                            ],
                                          ),
                                        ),
                                        Image.asset(
                                          _calligraphyImagePath,
                                          width: calligraphyWidth,
                                          fit: BoxFit.contain,
                                          filterQuality: FilterQuality.medium,
                                          semanticLabel: 'إنابة',
                                        ),
                                      ],
                                    ),
                                  ),

                                  // Flexible spacer between brand and bottom actions
                                  const Spacer(flex: 4),

                                  // -------------------------------------------
                                  // BOTTOM ACTION AREA: Login & Create Account
                                  // -------------------------------------------
                                  const Padding(
                                    padding: EdgeInsets.only(bottom: 12.0),
                                    child: LandingActionButtons(),
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ),
                      );
                    },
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
