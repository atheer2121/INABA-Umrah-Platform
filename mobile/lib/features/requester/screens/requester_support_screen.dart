import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../public/screens/contact_screen.dart';
import '../widgets/requester_support_category_card.dart';
import '../widgets/requester_support_faq_accordion.dart';
import '../widgets/requester_support_hero.dart';
import '../widgets/requester_support_reference_links.dart';

/// Production-grade Requester Support Center Screen (Phase R11 & Approved Design)
///
/// Features:
/// - Replicates the approved visual reference with pixel-level fidelity
/// - Landscape Kaaba hero with emerald gradient, Radiant Gold "الدعم" title, & search field
/// - 12 Quick Help categories arranged in EXACTLY 2 cards per row (6 rows × 2 cards = 12 cards)
/// - Sourced 100% from canonical website content (`website/requester/help.php`)
/// - Full-width accordion FAQ section (strictly WITHOUT decorative side image)
/// - 5 Related Help & Reference links to verified official destinations
/// - Strictly EXCLUDES unapproved "ابحث عن ما تحتاجه" banner and "دليل حالات الطلب" section
/// - Dynamic real-time search across categories and FAQs with clean empty state
/// - Full RTL/LTR internationalization and light/dark theme support
class RequesterSupportScreen extends StatefulWidget {
  final ValueChanged<int>? onSelectTab;

  const RequesterSupportScreen({
    super.key,
    this.onSelectTab,
  });

  @override
  State<RequesterSupportScreen> createState() => _RequesterSupportScreenState();
}

class _RequesterSupportScreenState extends State<RequesterSupportScreen> {
  final TextEditingController _searchController = TextEditingController();
  final ScrollController _scrollController = ScrollController();
  String _searchQuery = '';

  // 12 Canonical Categories sourced from website/requester/help.php
  static const List<SupportCategoryItem> _allCategories = [
    SupportCategoryItem(
      id: 'new_request',
      icon: Icons.mosque_outlined,
      iconColor: Color(0xFF0E4D34),
      bgColor: Color(0xFFE8F7F0),
      titleKey: 'req_cat_new_request',
      descKey: 'req_cat_new_request_desc',
      relatedFaqIds: [1],
    ),
    SupportCategoryItem(
      id: 'documents',
      icon: Icons.description_outlined,
      iconColor: Color(0xFF137333),
      bgColor: Color(0xFFE6F4EA),
      titleKey: 'req_cat_documents',
      descKey: 'req_cat_documents_desc',
      relatedFaqIds: [2, 12],
    ),
    SupportCategoryItem(
      id: 'beneficiaries',
      icon: Icons.person_rounded,
      iconColor: Color(0xFF2E7D32),
      bgColor: Color(0xFFE8F5E9),
      titleKey: 'req_cat_beneficiaries',
      descKey: 'req_cat_beneficiaries_desc',
      relatedFaqIds: [13],
    ),
    SupportCategoryItem(
      id: 'evidence',
      icon: Icons.camera_alt_outlined,
      iconColor: Color(0xFFC5221F),
      bgColor: Color(0xFFFCE8E6),
      titleKey: 'req_cat_evidence',
      descKey: 'req_cat_evidence_desc',
      relatedFaqIds: [4, 10],
    ),
    SupportCategoryItem(
      id: 'execution',
      icon: Icons.account_balance_outlined,
      iconColor: Color(0xFFB06000),
      bgColor: Color(0xFFFEF7E0),
      titleKey: 'req_cat_execution',
      descKey: 'req_cat_execution_desc',
      relatedFaqIds: [8],
    ),
    SupportCategoryItem(
      id: 'payment',
      icon: Icons.credit_card_outlined,
      iconColor: Color(0xFFB45309),
      bgColor: Color(0xFFFFF0D4),
      titleKey: 'req_cat_payment',
      descKey: 'req_cat_payment_desc',
      relatedFaqIds: [3],
    ),
    SupportCategoryItem(
      id: 'assignment',
      icon: Icons.verified_user_outlined,
      iconColor: Color(0xFF1A73E8),
      bgColor: Color(0xFFE8F0FE),
      titleKey: 'req_cat_assignment',
      descKey: 'req_cat_assignment_desc',
      relatedFaqIds: [9],
    ),
    SupportCategoryItem(
      id: 'correction',
      icon: Icons.edit_outlined,
      iconColor: Color(0xFFE65100),
      bgColor: Color(0xFFFFF3E0),
      titleKey: 'req_cat_correction',
      descKey: 'req_cat_correction_desc',
      relatedFaqIds: [5],
    ),
    SupportCategoryItem(
      id: 'cancellation',
      icon: Icons.replay_rounded,
      iconColor: Color(0xFFD32F2F),
      bgColor: Color(0xFFFFEBEE),
      titleKey: 'req_cat_cancellation',
      descKey: 'req_cat_cancellation_desc',
      relatedFaqIds: [11],
    ),
    SupportCategoryItem(
      id: 'notifications',
      icon: Icons.notifications_none_rounded,
      iconColor: Color(0xFFF57F17),
      bgColor: Color(0xFFFFF8E1),
      titleKey: 'req_cat_notifications',
      descKey: 'req_cat_notifications_desc',
      relatedFaqIds: [5],
    ),
    SupportCategoryItem(
      id: 'certificate',
      icon: Icons.workspace_premium_outlined,
      iconColor: Color(0xFFD4AF37),
      bgColor: Color(0xFFFFF3E0),
      titleKey: 'req_cat_certificate',
      descKey: 'req_cat_certificate_desc',
      relatedFaqIds: [6, 7],
    ),
    SupportCategoryItem(
      id: 'privacy',
      icon: Icons.lock_outline_rounded,
      iconColor: Color(0xFFC2185B),
      bgColor: Color(0xFFFFEBEE),
      titleKey: 'req_cat_privacy',
      descKey: 'req_cat_privacy_desc',
      relatedFaqIds: [14],
    ),
  ];

  // 14 Canonical FAQ Items sourced from website/requester/help.php
  static const List<FaqItem> _allFaqs = [
    FaqItem(id: 1, category: 'new_request', questionKey: 'req_faq_q1', answerKey: 'req_faq_a1'),
    FaqItem(id: 2, category: 'documents', questionKey: 'req_faq_q2', answerKey: 'req_faq_a2'),
    FaqItem(id: 3, category: 'payment', questionKey: 'req_faq_q3', answerKey: 'req_faq_a3'),
    FaqItem(id: 4, category: 'evidence', questionKey: 'req_faq_q4', answerKey: 'req_faq_a4'),
    FaqItem(id: 5, category: 'correction', questionKey: 'req_faq_q5', answerKey: 'req_faq_a5'),
    FaqItem(id: 6, category: 'certificate', questionKey: 'req_faq_q6', answerKey: 'req_faq_a6'),
    FaqItem(id: 7, category: 'certificate', questionKey: 'req_faq_q7', answerKey: 'req_faq_a7'),
    FaqItem(id: 8, category: 'execution', questionKey: 'req_faq_q8', answerKey: 'req_faq_a8'),
    FaqItem(id: 9, category: 'assignment', questionKey: 'req_faq_q9', answerKey: 'req_faq_a9'),
    FaqItem(id: 10, category: 'evidence', questionKey: 'req_faq_q10', answerKey: 'req_faq_a10'),
    FaqItem(id: 11, category: 'cancellation', questionKey: 'req_faq_q11', answerKey: 'req_faq_a11'),
    FaqItem(id: 12, category: 'documents', questionKey: 'req_faq_q12', answerKey: 'req_faq_a12'),
    FaqItem(id: 13, category: 'beneficiaries', questionKey: 'req_faq_q13', answerKey: 'req_faq_a13'),
    FaqItem(id: 14, category: 'privacy', questionKey: 'req_faq_q14', answerKey: 'req_faq_a14'),
  ];

  @override
  void dispose() {
    _searchController.dispose();
    _scrollController.dispose();
    super.dispose();
  }

  void _onClearSearch() {
    setState(() {
      _searchController.clear();
      _searchQuery = '';
    });
  }

  void _openContact() {
    Navigator.of(context).push(
      MaterialPageRoute(builder: (_) => const ContactScreen()),
    );
  }

  void _openCategoryDetails(SupportCategoryItem cat, AppLocalizations loc) {
    final relatedFaqs = _allFaqs.where((f) => cat.relatedFaqIds.contains(f.id)).toList();

    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (ctx) {
        final theme = Theme.of(ctx);
        final colorScheme = theme.colorScheme;
        final isDark = theme.brightness == Brightness.dark;

        return DraggableScrollableSheet(
          initialChildSize: 0.65,
          minChildSize: 0.4,
          maxChildSize: 0.9,
          expand: false,
          builder: (_, scrollController) {
            return SafeArea(
              child: Padding(
                padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 16),
                child: ListView(
                  controller: scrollController,
                  children: [
                    Center(
                      child: Container(
                        width: 38,
                        height: 4,
                        decoration: BoxDecoration(
                          color: colorScheme.outlineVariant,
                          borderRadius: BorderRadius.circular(2),
                        ),
                      ),
                    ),
                    const SizedBox(height: 18),

                    // Header row: Icon & Category Title
                    Row(
                      children: [
                        Container(
                          width: 48,
                          height: 48,
                          decoration: BoxDecoration(
                            color: isDark ? cat.bgColor.withValues(alpha: 0.2) : cat.bgColor,
                            borderRadius: BorderRadius.circular(14),
                          ),
                          child: Icon(cat.icon, size: 26, color: cat.iconColor),
                        ),
                        const SizedBox(width: 14),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                loc.get(cat.titleKey),
                                style: TextStyle(
                                  fontSize: 17,
                                  fontWeight: FontWeight.bold,
                                  color: isDark ? AppTheme.darkTextMain : AppTheme.primaryDark,
                                ),
                              ),
                              const SizedBox(height: 4),
                              Text(
                                loc.get(cat.descKey),
                                style: TextStyle(
                                  fontSize: 12.5,
                                  color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),

                    const SizedBox(height: 20),
                    Divider(color: colorScheme.outlineVariant),
                    const SizedBox(height: 14),

                    // Related FAQs
                    if (relatedFaqs.isNotEmpty) ...[
                      Text(
                        loc.get('support_related_faq'),
                        style: TextStyle(
                          fontSize: 14,
                          fontWeight: FontWeight.bold,
                          color: isDark ? AppTheme.accentGold : AppTheme.primary,
                        ),
                      ),
                      const SizedBox(height: 12),
                      ...relatedFaqs.map((faq) => Padding(
                            padding: const EdgeInsets.only(bottom: 10.0),
                            child: RequesterSupportFaqAccordion(
                              item: faq,
                              question: loc.get(faq.questionKey),
                              answer: loc.get(faq.answerKey),
                              initiallyExpanded: true,
                            ),
                          )),
                    ],

                    const SizedBox(height: 16),
                    ElevatedButton(
                      onPressed: () => Navigator.of(ctx).pop(),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: AppTheme.primaryDark,
                        foregroundColor: Colors.white,
                        padding: const EdgeInsets.symmetric(vertical: 13),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      ),
                      child: Text(
                        loc.get('support_close'),
                        style: const TextStyle(fontWeight: FontWeight.bold),
                      ),
                    ),
                  ],
                ),
              ),
            );
          },
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;

    // Filter categories & FAQs based on search query
    final query = _searchQuery.trim().toLowerCase();

    final filteredCategories = query.isEmpty
        ? _allCategories
        : _allCategories.where((cat) {
            final title = loc.get(cat.titleKey).toLowerCase();
            final desc = loc.get(cat.descKey).toLowerCase();
            return title.contains(query) || desc.contains(query);
          }).toList();

    final filteredFaqs = query.isEmpty
        ? _allFaqs
        : _allFaqs.where((faq) {
            final q = loc.get(faq.questionKey).toLowerCase();
            final a = loc.get(faq.answerKey).toLowerCase();
            return q.contains(query) || a.contains(query);
          }).toList();

    final hasNoResults = query.isNotEmpty && filteredCategories.isEmpty && filteredFaqs.isEmpty;

    return Scaffold(
      backgroundColor: isDark ? AppTheme.darkBgMain : AppTheme.bgMain,
      body: SafeArea(
        top: false,
        bottom: false,
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 640),
            child: SingleChildScrollView(
              controller: _scrollController,
              physics: const AlwaysScrollableScrollPhysics(),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  // =======================================================
                  // 1. TOP HEADER & HERO BANNER WITH INTEGRATED SEARCH BAR
                  // =======================================================
                  RequesterSupportHero(
                    searchController: _searchController,
                    onSearchChanged: (val) => setState(() => _searchQuery = val),
                    onClearSearch: _onClearSearch,
                    onContactTap: _openContact,
                  ),

                  // Spacing accounting for search field overlap (24px overlap + 18px margin)
                  const SizedBox(height: 38),

                  // =======================================================
                  // 2. NO RESULTS SEARCH STATE (If Search Yields Nothing)
                  // =======================================================
                  if (hasNoResults) ...[
                    Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 24.0, vertical: 36.0),
                      child: Column(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          Container(
                            width: 64,
                            height: 64,
                            decoration: BoxDecoration(
                              color: isDark ? AppTheme.darkBgCard : const Color(0xFFF0F4F2),
                              shape: BoxShape.circle,
                            ),
                            child: Icon(
                              Icons.search_off_rounded,
                              size: 32,
                              color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted,
                            ),
                          ),
                          const SizedBox(height: 16),
                          Text(
                            loc.get('support_search_no_results'),
                            style: TextStyle(
                              fontSize: 16,
                              fontWeight: FontWeight.bold,
                              color: isDark ? AppTheme.darkTextMain : AppTheme.primaryDark,
                            ),
                            textAlign: TextAlign.center,
                          ),
                          const SizedBox(height: 6),
                          Text(
                            loc.get('support_search_no_results_desc'),
                            style: TextStyle(
                              fontSize: 13,
                              color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted,
                            ),
                            textAlign: TextAlign.center,
                          ),
                          const SizedBox(height: 20),
                          OutlinedButton.icon(
                            onPressed: _onClearSearch,
                            icon: const Icon(Icons.refresh_rounded, size: 18),
                            label: Text(loc.get('support_reset_search')),
                            style: OutlinedButton.styleFrom(
                              foregroundColor: AppTheme.primary,
                              side: const BorderSide(color: AppTheme.primary),
                              padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 11),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],

                  // =======================================================
                  // 3. QUICK HELP CATEGORIES (EXACTLY 2 CARDS PER ROW)
                  // =======================================================
                  if (filteredCategories.isNotEmpty) ...[
                    Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 16.0),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          // Section Header Row
                          Row(
                            children: [
                              Container(
                                padding: const EdgeInsets.all(6),
                                decoration: BoxDecoration(
                                  color: AppTheme.accentGold.withValues(alpha: 0.15),
                                  borderRadius: BorderRadius.circular(8),
                                ),
                                child: const Icon(
                                  Icons.grid_view_rounded,
                                  size: 18,
                                  color: AppTheme.accentGold,
                                ),
                              ),
                              const SizedBox(width: 8),
                              Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    loc.get('support_categories_title'),
                                    style: TextStyle(
                                      fontSize: 16.5,
                                      fontWeight: FontWeight.bold,
                                      color: isDark ? AppTheme.darkTextMain : AppTheme.primaryDark,
                                    ),
                                  ),
                                  Text(
                                    loc.get('support_categories_sub'),
                                    style: TextStyle(
                                      fontSize: 11.5,
                                      color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted,
                                    ),
                                  ),
                                ],
                              ),
                            ],
                          ),
                          const SizedBox(height: 14),

                          // Responsive 2-Column Grid (Exactly 2 Cards per Row)
                          LayoutBuilder(
                            builder: (context, constraints) {
                              final itemWidth = (constraints.maxWidth - 10) / 2;

                              return Wrap(
                                spacing: 10,
                                runSpacing: 10,
                                children: filteredCategories.map((cat) {
                                  return SizedBox(
                                    width: itemWidth,
                                    child: RequesterSupportCategoryCard(
                                      item: cat,
                                      title: loc.get(cat.titleKey),
                                      description: loc.get(cat.descKey),
                                      onTap: () => _openCategoryDetails(cat, loc),
                                    ),
                                  );
                                }).toList(),
                              );
                            },
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 24),
                  ],

                  // =======================================================
                  // 4. FREQUENTLY ASKED QUESTIONS (FULL-WIDTH ACCORDION)
                  // =======================================================
                  if (filteredFaqs.isNotEmpty) ...[
                    Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 16.0),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          // Section Header Row
                          Row(
                            children: [
                              Container(
                                padding: const EdgeInsets.all(6),
                                decoration: BoxDecoration(
                                  color: AppTheme.accentGold.withValues(alpha: 0.15),
                                  borderRadius: BorderRadius.circular(8),
                                ),
                                child: const Icon(
                                  Icons.help_outline_rounded,
                                  size: 18,
                                  color: AppTheme.accentGold,
                                ),
                              ),
                              const SizedBox(width: 8),
                              Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    loc.get('support_faq_title'),
                                    style: TextStyle(
                                      fontSize: 16.5,
                                      fontWeight: FontWeight.bold,
                                      color: isDark ? AppTheme.darkTextMain : AppTheme.primaryDark,
                                    ),
                                  ),
                                  Text(
                                    loc.get('support_faq_sub'),
                                    style: TextStyle(
                                      fontSize: 11.5,
                                      color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted,
                                    ),
                                  ),
                                ],
                              ),
                            ],
                          ),
                          const SizedBox(height: 14),

                          // Full-Width Accordion FAQ Items
                          ...filteredFaqs.map((faq) => Padding(
                                padding: const EdgeInsets.only(bottom: 10.0),
                                child: RequesterSupportFaqAccordion(
                                  item: faq,
                                  question: loc.get(faq.questionKey),
                                  answer: loc.get(faq.answerKey),
                                  initiallyExpanded: false,
                                ),
                              )),
                        ],
                      ),
                    ),
                    const SizedBox(height: 20),
                  ],

                  // =======================================================
                  // 5. RELATED HELP & REFERENCE LINKS
                  // =======================================================
                  Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 16.0),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Container(
                              padding: const EdgeInsets.all(6),
                              decoration: BoxDecoration(
                                color: AppTheme.accentGold.withValues(alpha: 0.15),
                                borderRadius: BorderRadius.circular(8),
                              ),
                              child: const Icon(
                                Icons.link_rounded,
                                size: 18,
                                color: AppTheme.accentGold,
                              ),
                            ),
                            const SizedBox(width: 8),
                            Text(
                              loc.get('support_links_title'),
                              style: TextStyle(
                                fontSize: 16,
                                fontWeight: FontWeight.bold,
                                color: isDark ? AppTheme.darkTextMain : AppTheme.primaryDark,
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 12),
                        const RequesterSupportReferenceLinks(),
                      ],
                    ),
                  ),

                  // Bottom padding for scroll comfort and Emerald Bottom Nav clearance
                  const SizedBox(height: 90),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}
