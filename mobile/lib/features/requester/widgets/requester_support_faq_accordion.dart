import 'package:flutter/material.dart';
import '../../../app/theme/app_theme.dart';

/// Data model representing a canonical FAQ Item
class FaqItem {
  final int id;
  final String category;
  final String questionKey;
  final String answerKey;

  const FaqItem({
    required this.id,
    required this.category,
    required this.questionKey,
    required this.answerKey,
  });
}

/// Full-Width FAQ Accordion Item (Section 8)
///
/// Features:
/// - Occupies 100% of available content width without decorative side illustrations
/// - Clean white rounded card with soft border and shadow
/// - Expands and collapses smoothly
/// - Radiant gold accent indicator when active
/// - Multi-line, readable Arabic & multilingual typography
class RequesterSupportFaqAccordion extends StatefulWidget {
  final FaqItem item;
  final String question;
  final String answer;
  final bool initiallyExpanded;

  const RequesterSupportFaqAccordion({
    super.key,
    required this.item,
    required this.question,
    required this.answer,
    this.initiallyExpanded = false,
  });

  @override
  State<RequesterSupportFaqAccordion> createState() => _RequesterSupportFaqAccordionState();
}

class _RequesterSupportFaqAccordionState extends State<RequesterSupportFaqAccordion> {
  late bool _isExpanded;

  @override
  void initState() {
    super.initState();
    _isExpanded = widget.initiallyExpanded;
  }

  @override
  void didUpdateWidget(covariant RequesterSupportFaqAccordion oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (widget.initiallyExpanded != oldWidget.initiallyExpanded) {
      _isExpanded = widget.initiallyExpanded;
    }
  }

  void _toggle() {
    setState(() {
      _isExpanded = !_isExpanded;
    });
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;

    final cardBg = isDark ? AppTheme.darkBgCard : Colors.white;
    final cardBorder = _isExpanded
        ? AppTheme.accentGold.withValues(alpha: 0.6)
        : (isDark ? AppTheme.darkBorder : const Color(0xFFEBEBEB));

    return Container(
      decoration: BoxDecoration(
        color: cardBg,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: cardBorder,
          width: _isExpanded ? 1.4 : 1.0,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.25 : 0.03),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Material(
        color: Colors.transparent,
        borderRadius: BorderRadius.circular(14),
        child: InkWell(
          onTap: _toggle,
          borderRadius: BorderRadius.circular(14),
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 14.0, vertical: 14.0),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                // Question Row (Question Text + Gold Expand Icon)
                Row(
                  crossAxisAlignment: CrossAxisAlignment.center,
                  children: [
                    // Expand/Collapse Chevron
                    AnimatedRotation(
                      turns: _isExpanded ? 0.5 : 0.0,
                      duration: const Duration(milliseconds: 200),
                      child: Icon(
                        Icons.keyboard_arrow_down_rounded,
                        size: 20,
                        color: _isExpanded ? AppTheme.accentGold : (isDark ? AppTheme.darkTextMuted : const Color(0xFF6B7A73)),
                      ),
                    ),

                    const SizedBox(width: 8),

                    // Question Text
                    Expanded(
                      child: Text(
                        widget.question,
                        style: TextStyle(
                          fontSize: 13.5,
                          fontWeight: FontWeight.bold,
                          color: _isExpanded
                              ? (isDark ? AppTheme.accentGold : AppTheme.primaryDark)
                              : (isDark ? AppTheme.darkTextMain : const Color(0xFF192520)),
                          height: 1.3,
                        ),
                      ),
                    ),
                  ],
                ),

                // Expanded Answer Section
                AnimatedCrossFade(
                  firstChild: const SizedBox.shrink(),
                  secondChild: Padding(
                    padding: const EdgeInsets.only(top: 10.0, right: 28.0, left: 4.0),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Divider(
                          height: 1,
                          thickness: 1,
                          color: AppTheme.accentGold.withValues(alpha: 0.25),
                        ),
                        const SizedBox(height: 10),
                        Text(
                          widget.answer,
                          style: TextStyle(
                            fontSize: 12.5,
                            fontWeight: FontWeight.w400,
                            color: isDark ? AppTheme.darkTextSecondary : const Color(0xFF4A5B54),
                            height: 1.55,
                          ),
                        ),
                      ],
                    ),
                  ),
                  crossFadeState: _isExpanded ? CrossFadeState.showSecond : CrossFadeState.showFirst,
                  duration: const Duration(milliseconds: 240),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
