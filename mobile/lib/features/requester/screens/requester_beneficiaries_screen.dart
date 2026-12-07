import 'dart:async';
import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../../core/auth/auth_state.dart';
import '../../../core/widgets/common_states.dart';
import '../models/requester_beneficiary_model.dart';
import '../services/requester_service.dart';
import '../widgets/requester_beneficiary_card.dart';
import '../widgets/requester_beneficiaries_hero_card.dart';
import '../widgets/requester_beneficiaries_top_header.dart';
import 'requester_beneficiary_form_screen.dart';
import 'requester_notifications_screen.dart';
import '../controllers/requester_notification_controller.dart';

/// Production-grade Requester Beneficiaries Screen (Phase M2.4 & Approved Design)
///
/// Features:
/// - Replicates the approved visual reference with pixel-level fidelity
/// - Top header with user greeting & circular action buttons (Notifications / Profile)
/// - Landscape Kaaba hero banner with emerald gradient & gold accent
/// - Prominent New Beneficiary button ("إضافة مستفيد جديد") + Search field
/// - 4 horizontal filter chips (الكل، أحياء، متوفين، غير قادرين صحياً)
/// - Total beneficiaries counter & sort selector ("الأحدث أولاً")
/// - Premium cards with silhouette avatar, badges, pill view button, & more-menu
/// - Real backend data matching GET /requester/beneficiaries.php
/// - Strict preservation of historical immutability lock rules
/// - Resilient empty, search-not-found, loading, and error states
class RequesterBeneficiariesScreen extends StatefulWidget {
  final ValueChanged<int>? onSelectTab;

  const RequesterBeneficiariesScreen({
    super.key,
    this.onSelectTab,
  });

  @override
  State<RequesterBeneficiariesScreen> createState() => _RequesterBeneficiariesScreenState();
}

class _RequesterBeneficiariesScreenState extends State<RequesterBeneficiariesScreen> {
  final RequesterService _service = RequesterService();
  final TextEditingController _searchController = TextEditingController();
  final ScrollController _scrollController = ScrollController();

  bool _isLoading = true;
  Object? _error;
  List<RequesterBeneficiaryModel> _rawItems = [];

  // Filter & Search states
  String _searchQuery = '';
  String _selectedFilter = 'all'; // 'all', 'living', 'deceased', 'unable'
  String _selectedSort = 'newest'; // 'newest', 'oldest', 'alphabetical'

  @override
  void initState() {
    super.initState();
    _fetchBeneficiaries();
  }

  @override
  void dispose() {
    _searchController.dispose();
    _scrollController.dispose();
    super.dispose();
  }

  Future<void> _fetchBeneficiaries() async {
    setState(() {
      _isLoading = true;
      _error = null;
    });

    try {
      final list = await _service.getBeneficiaries();
      if (mounted) {
        setState(() {
          _rawItems = list;
          _isLoading = false;
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _error = e;
          _isLoading = false;
        });
      }
    }
  }

  Future<void> _openAddBeneficiary() async {
    final result = await Navigator.of(context).push<bool>(
      MaterialPageRoute(
        builder: (_) => const RequesterBeneficiaryFormScreen(),
      ),
    );
    if (result == true && mounted) {
      _fetchBeneficiaries();
    }
  }

  Future<void> _openEditBeneficiary(RequesterBeneficiaryModel beneficiary) async {
    final result = await Navigator.of(context).push<bool>(
      MaterialPageRoute(
        builder: (_) => RequesterBeneficiaryFormScreen(beneficiary: beneficiary),
      ),
    );
    if (result == true && mounted) {
      _fetchBeneficiaries();
    }
  }

  void _openNotifications() {
    Navigator.of(context).push(
      MaterialPageRoute(
        builder: (_) => const RequesterNotificationsScreen(),
      ),
    );
  }

  void _showSortSheet(BuildContext context, AppLocalizations loc, ColorScheme colorScheme) {
    final isDark = Theme.of(context).brightness == Brightness.dark;

    showModalBottomSheet<void>(
      context: context,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) {
        return StatefulBuilder(
          builder: (ctx, setModalState) {
            return SafeArea(
              child: Padding(
                padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 18),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Center(
                      child: Container(
                        width: 40,
                        height: 4,
                        decoration: BoxDecoration(
                          color: colorScheme.outlineVariant,
                          borderRadius: BorderRadius.circular(2),
                        ),
                      ),
                    ),
                    const SizedBox(height: 16),
                    Text(
                      loc.get('sort_newest_first'),
                      style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                    ),
                    const SizedBox(height: 14),

                    // Option 1: Newest First
                    ListTile(
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      tileColor: _selectedSort == 'newest'
                          ? colorScheme.primary.withValues(alpha: 0.1)
                          : null,
                      leading: Icon(
                        Icons.south_rounded,
                        color: _selectedSort == 'newest' ? colorScheme.primary : (isDark ? AppTheme.darkTextMuted : AppTheme.textMuted),
                      ),
                      title: Text(
                        loc.get('sort_newest_first'),
                        style: TextStyle(
                          fontWeight: _selectedSort == 'newest' ? FontWeight.bold : FontWeight.normal,
                          color: _selectedSort == 'newest' ? colorScheme.primary : null,
                        ),
                      ),
                      onTap: () {
                        setState(() => _selectedSort = 'newest');
                        Navigator.of(ctx).pop();
                      },
                    ),

                    // Option 2: Oldest First
                    ListTile(
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      tileColor: _selectedSort == 'oldest'
                          ? colorScheme.primary.withValues(alpha: 0.1)
                          : null,
                      leading: Icon(
                        Icons.north_rounded,
                        color: _selectedSort == 'oldest' ? colorScheme.primary : (isDark ? AppTheme.darkTextMuted : AppTheme.textMuted),
                      ),
                      title: Text(
                        loc.get('sort_oldest_first'),
                        style: TextStyle(
                          fontWeight: _selectedSort == 'oldest' ? FontWeight.bold : FontWeight.normal,
                          color: _selectedSort == 'oldest' ? colorScheme.primary : null,
                        ),
                      ),
                      onTap: () {
                        setState(() => _selectedSort = 'oldest');
                        Navigator.of(ctx).pop();
                      },
                    ),

                    // Option 3: Alphabetical
                    ListTile(
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      tileColor: _selectedSort == 'alphabetical'
                          ? colorScheme.primary.withValues(alpha: 0.1)
                          : null,
                      leading: Icon(
                        Icons.sort_by_alpha_rounded,
                        color: _selectedSort == 'alphabetical' ? colorScheme.primary : (isDark ? AppTheme.darkTextMuted : AppTheme.textMuted),
                      ),
                      title: Text(
                        loc.get('sort_alphabetical'),
                        style: TextStyle(
                          fontWeight: _selectedSort == 'alphabetical' ? FontWeight.bold : FontWeight.normal,
                          color: _selectedSort == 'alphabetical' ? colorScheme.primary : null,
                        ),
                      ),
                      onTap: () {
                        setState(() => _selectedSort = 'alphabetical');
                        Navigator.of(ctx).pop();
                      },
                    ),
                    const SizedBox(height: 12),
                  ],
                ),
              ),
            );
          },
        );
      },
    );
  }

  List<RequesterBeneficiaryModel> _getFilteredAndSortedItems() {
    List<RequesterBeneficiaryModel> list = List.from(_rawItems);

    // 1. Category Filter
    if (_selectedFilter == 'living' || _selectedFilter == 'unable') {
      list = list.where((b) => b.isUnable).toList();
    } else if (_selectedFilter == 'deceased') {
      list = list.where((b) => b.isDeceased).toList();
    }

    // 2. Search Query (Name or ID)
    final query = _searchQuery.trim().toLowerCase();
    if (query.isNotEmpty) {
      list = list.where((b) {
        final matchesName = b.fullName.toLowerCase().contains(query);
        final matchesId = b.id.toString().contains(query);
        final matchesCountry = b.country.toLowerCase().contains(query);
        final matchesCity = b.city?.toLowerCase().contains(query) ?? false;
        return matchesName || matchesId || matchesCountry || matchesCity;
      }).toList();
    }

    // 3. Sorting
    if (_selectedSort == 'oldest') {
      list.sort((a, b) => a.id.compareTo(b.id));
    } else if (_selectedSort == 'alphabetical') {
      list.sort((a, b) => a.fullName.compareTo(b.fullName));
    } else {
      // Default newest first
      list.sort((a, b) => b.id.compareTo(a.id));
    }

    return list;
  }

  void _resetSearchAndFilters() {
    setState(() {
      _searchController.clear();
      _searchQuery = '';
      _selectedFilter = 'all';
      _selectedSort = 'newest';
    });
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;
    final isDark = theme.brightness == Brightness.dark;
    final user = AuthState().currentUser;

    final filteredItems = _getFilteredAndSortedItems();

    return Scaffold(
      backgroundColor: isDark ? AppTheme.darkBgMain : AppTheme.bgMain,
      body: SafeArea(
        bottom: false,
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 640),
            child: RefreshIndicator(
              onRefresh: _fetchBeneficiaries,
              color: colorScheme.primary,
              child: CustomScrollView(
                controller: _scrollController,
                physics: const AlwaysScrollableScrollPhysics(),
                slivers: [
                  // =======================================================
                  // SLIVER 1: TOP HEADER & CONTROLS
                  // =======================================================
                  SliverToBoxAdapter(
                    child: Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 16.0, vertical: 8.0),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          // 1. Top Header: User Greeting & Circular Action Buttons
                          ListenableBuilder(
                            listenable: RequesterNotificationController(),
                            builder: (context, _) {
                              final notifCtrl = RequesterNotificationController();
                              return RequesterBeneficiariesTopHeader(
                                user: user,
                                onProfileTap: () => widget.onSelectTab?.call(4),
                                onNotificationsTap: _openNotifications,
                                hasUnreadNotifications: notifCtrl.hasUnread,
                                unreadCount: notifCtrl.unreadCount,
                              );
                            },
                          ),
                          const SizedBox(height: 10),

                          // 2. Landscape Hero Banner
                          const RequesterBeneficiariesHeroCard(),
                          const SizedBox(height: 14),

                          // 3. Search Field & "إضافة مستفيد جديد" Action Row
                          _buildSearchAndActionRow(context, loc, colorScheme, isDark),
                          const SizedBox(height: 12),

                          // 4. 4 Filter Chips (الكل، أحياء، متوفين، غير قادرين صحياً)
                          _buildFilterChips(context, loc, colorScheme, isDark),
                          const SizedBox(height: 12),

                          // 5. Total Count & Sort Bar
                          _buildCountAndSortBar(context, loc, colorScheme, isDark, filteredItems.length),
                          const SizedBox(height: 10),
                        ],
                      ),
                    ),
                  ),

                  // =======================================================
                  // SLIVER 2: BENEFICIARIES LIST & STATES
                  // =======================================================
                  _buildListSliver(context, loc, colorScheme, isDark, filteredItems),

                  // Bottom padding for scroll comfort
                  const SliverToBoxAdapter(
                    child: SizedBox(height: 80),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }

  /// Search Field & "إضافة مستفيد جديد" Action Row (Sections 5 & 6)
  Widget _buildSearchAndActionRow(
    BuildContext context,
    AppLocalizations loc,
    ColorScheme colorScheme,
    bool isDark,
  ) {
    return LayoutBuilder(
      builder: (context, constraints) {
        // If screen width is very small, stack or flex adaptively
        return Row(
          children: [
            // Search Input Field
            Expanded(
              child: Container(
                height: 48,
                decoration: BoxDecoration(
                  color: isDark ? AppTheme.darkBgCard : Colors.white,
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(
                    color: isDark ? AppTheme.darkBorder : const Color(0xFFE2E9E5),
                    width: 1.0,
                  ),
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withValues(alpha: isDark ? 0.2 : 0.02),
                      blurRadius: 8,
                      offset: const Offset(0, 2),
                    ),
                  ],
                ),
                child: TextField(
                  controller: _searchController,
                  textInputAction: TextInputAction.search,
                  onChanged: (val) {
                    setState(() {
                      _searchQuery = val;
                    });
                  },
                  style: TextStyle(
                    fontSize: 13.5,
                    color: isDark ? AppTheme.darkTextMain : AppTheme.textMain,
                  ),
                  decoration: InputDecoration(
                    hintText: loc.get('search_beneficiaries_hint'),
                    hintStyle: TextStyle(
                      fontSize: 12.5,
                      color: isDark ? AppTheme.darkTextMuted : const Color(0xFF9EABA4),
                    ),
                    prefixIcon: Icon(
                      Icons.search_rounded,
                      size: 21,
                      color: isDark ? AppTheme.darkTextMuted : const Color(0xFF73847C),
                    ),
                    suffixIcon: _searchQuery.isNotEmpty
                        ? IconButton(
                            icon: const Icon(Icons.clear_rounded, size: 18),
                            color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted,
                            onPressed: () {
                              _searchController.clear();
                              setState(() {
                                _searchQuery = '';
                              });
                            },
                          )
                        : null,
                    border: InputBorder.none,
                    contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 13),
                  ),
                ),
              ),
            ),

            const SizedBox(width: 10),

            // "إضافة مستفيد جديد" Action Button
            Material(
              color: AppTheme.primaryDark,
              borderRadius: BorderRadius.circular(14),
              elevation: 0,
              child: InkWell(
                onTap: _openAddBeneficiary,
                borderRadius: BorderRadius.circular(14),
                child: Container(
                  height: 48,
                  padding: const EdgeInsets.symmetric(horizontal: 14),
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(
                      color: AppTheme.accentGold.withValues(alpha: 0.4),
                      width: 1.0,
                    ),
                    boxShadow: [
                      BoxShadow(
                        color: AppTheme.primaryDark.withValues(alpha: 0.25),
                        blurRadius: 8,
                        offset: const Offset(0, 3),
                      ),
                    ],
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      const Icon(
                        Icons.add_circle_outline_rounded,
                        size: 19,
                        color: AppTheme.accentGold,
                      ),
                      const SizedBox(width: 6),
                      Text(
                        loc.get('btn_add_new_beneficiary'),
                        style: const TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.bold,
                          color: Colors.white,
                          letterSpacing: -0.2,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ],
        );
      },
    );
  }

  /// 4 Horizontal Filter Chips (الكل، أحياء، متوفين، غير قادرين صحياً)
  Widget _buildFilterChips(
    BuildContext context,
    AppLocalizations loc,
    ColorScheme colorScheme,
    bool isDark,
  ) {
    final chips = [
      _FilterChipItem(
        key: 'all',
        label: loc.get('filter_beneficiaries_all'),
        icon: Icons.people_alt_outlined,
      ),
      _FilterChipItem(
        key: 'living',
        label: loc.get('filter_beneficiaries_living'),
        icon: Icons.person_outline_rounded,
      ),
      _FilterChipItem(
        key: 'deceased',
        label: loc.get('filter_beneficiaries_deceased'),
        icon: Icons.article_outlined,
      ),
      _FilterChipItem(
        key: 'unable',
        label: loc.get('filter_beneficiaries_unable'),
        icon: Icons.accessible_forward_rounded,
      ),
    ];

    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      physics: const BouncingScrollPhysics(),
      child: Row(
        children: chips.map((chip) {
          final isSelected = _selectedFilter == chip.key;

          // Selected styling:
          // In the approved reference, "الكل" has warm cream background with gold border
          final Color bg;
          final Color border;
          final Color textColor;
          final Color iconColor;

          if (isSelected) {
            bg = isDark ? const Color(0xFF28251C) : const Color(0xFFF9F5EB);
            border = AppTheme.accentGold;
            textColor = isDark ? AppTheme.accentGold : const Color(0xFF4A3B18);
            iconColor = isDark ? AppTheme.accentGold : const Color(0xFF4A3B18);
          } else {
            bg = isDark ? AppTheme.darkBgCard : const Color(0xFFF4F6F5);
            border = isDark ? AppTheme.darkBorder : Colors.transparent;
            textColor = isDark ? AppTheme.darkTextMuted : const Color(0xFF5A6660);
            iconColor = isDark ? AppTheme.darkTextMuted : const Color(0xFF6B7A73);
          }

          return Padding(
            padding: const EdgeInsetsDirectional.only(end: 8.0),
            child: Material(
              color: bg,
              borderRadius: BorderRadius.circular(14),
              child: InkWell(
                onTap: () {
                  setState(() {
                    _selectedFilter = chip.key;
                  });
                },
                borderRadius: BorderRadius.circular(14),
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 9),
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(
                      color: border,
                      width: isSelected ? 1.4 : 1.0,
                    ),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(chip.icon, size: 16, color: iconColor),
                      const SizedBox(width: 6),
                      Text(
                        chip.label,
                        style: TextStyle(
                          fontSize: 12.5,
                          fontWeight: isSelected ? FontWeight.bold : FontWeight.w500,
                          color: textColor,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          );
        }).toList(),
      ),
    );
  }

  /// Total Beneficiaries Count & Sort Selector Row
  Widget _buildCountAndSortBar(
    BuildContext context,
    AppLocalizations loc,
    ColorScheme colorScheme,
    bool isDark,
    int count,
  ) {
    String sortLabel;
    if (_selectedSort == 'oldest') {
      sortLabel = loc.get('sort_oldest_first');
    } else if (_selectedSort == 'alphabetical') {
      sortLabel = loc.get('sort_alphabetical');
    } else {
      sortLabel = loc.get('sort_newest_first');
    }

    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        // Sort Selector Button
        Material(
          color: isDark ? AppTheme.darkBgCard : const Color(0xFFF3F5F4),
          borderRadius: BorderRadius.circular(10),
          child: InkWell(
            onTap: () => _showSortSheet(context, loc, colorScheme),
            borderRadius: BorderRadius.circular(10),
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Icon(
                    Icons.tune_rounded,
                    size: 15,
                    color: isDark ? AppTheme.darkTextMuted : const Color(0xFF5A6660),
                  ),
                  const SizedBox(width: 6),
                  Text(
                    sortLabel,
                    style: TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w600,
                      color: isDark ? AppTheme.darkTextSecondary : const Color(0xFF3B4842),
                    ),
                  ),
                  const SizedBox(width: 4),
                  Icon(
                    Icons.keyboard_arrow_down_rounded,
                    size: 16,
                    color: isDark ? AppTheme.darkTextMuted : const Color(0xFF73847C),
                  ),
                ],
              ),
            ),
          ),
        ),

        // Count Display
        Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(
              loc.get('beneficiaries_count_prefix'),
              style: TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w600,
                color: isDark ? AppTheme.darkTextMuted : const Color(0xFF6B7A73),
              ),
            ),
            const SizedBox(width: 6),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
              decoration: BoxDecoration(
                color: isDark ? AppTheme.darkBgCard : Colors.white,
                borderRadius: BorderRadius.circular(8),
                border: Border.all(
                  color: isDark ? AppTheme.darkBorder : const Color(0xFFE2E9E5),
                ),
              ),
              child: Text(
                count.toString(),
                style: TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.bold,
                  color: isDark ? AppTheme.accentGold : AppTheme.primary,
                ),
              ),
            ),
          ],
        ),
      ],
    );
  }

  /// List Sliver handling loading, error, empty, and populated list states
  Widget _buildListSliver(
    BuildContext context,
    AppLocalizations loc,
    ColorScheme colorScheme,
    bool isDark,
    List<RequesterBeneficiaryModel> items,
  ) {
    if (_isLoading) {
      return const SliverFillRemaining(
        hasScrollBody: false,
        child: InabaLoadingWidget(),
      );
    }

    if (_error != null) {
      return SliverFillRemaining(
        hasScrollBody: false,
        child: InabaErrorWidget.fromError(
          error: _error,
          onRetry: _fetchBeneficiaries,
        ),
      );
    }

    // Completely empty database
    if (_rawItems.isEmpty) {
      return SliverFillRemaining(
        hasScrollBody: false,
        child: InabaEmptyWidget(
          title: loc.get('beneficiaries_empty_title'),
          subtitle: loc.get('beneficiaries_empty_sub'),
          icon: Icons.people_outline,
          action: ElevatedButton.icon(
            onPressed: _openAddBeneficiary,
            icon: const Icon(Icons.add, size: 18),
            label: Text(loc.get('btn_add_new_beneficiary')),
            style: ElevatedButton.styleFrom(
              backgroundColor: AppTheme.primaryDark,
              foregroundColor: Colors.white,
              padding: const EdgeInsets.symmetric(horizontal: 22, vertical: 13),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
            ),
          ),
        ),
      );
    }

    // Search or Filter produced no matching results
    if (items.isEmpty) {
      return SliverFillRemaining(
        hasScrollBody: false,
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 32.0, vertical: 48.0),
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
                loc.get('beneficiaries_search_empty_title'),
                style: TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.bold,
                  color: isDark ? AppTheme.darkTextMain : AppTheme.primaryDark,
                ),
                textAlign: TextAlign.center,
              ),
              const SizedBox(height: 6),
              Text(
                loc.get('beneficiaries_search_empty_desc'),
                style: TextStyle(
                  fontSize: 13,
                  color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted,
                ),
                textAlign: TextAlign.center,
              ),
              const SizedBox(height: 20),
              OutlinedButton.icon(
                onPressed: _resetSearchAndFilters,
                icon: const Icon(Icons.refresh_rounded, size: 18),
                label: Text(loc.get('btn_reset_beneficiary_filters')),
                style: OutlinedButton.styleFrom(
                  foregroundColor: colorScheme.primary,
                  side: BorderSide(color: colorScheme.primary),
                  padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 10),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                ),
              ),
            ],
          ),
        ),
      );
    }

    // List of Beneficiary Cards
    return SliverPadding(
      padding: const EdgeInsets.symmetric(horizontal: 16.0),
      sliver: SliverList(
        delegate: SliverChildBuilderDelegate(
          (context, index) {
            final item = items[index];
            return Padding(
              padding: const EdgeInsets.only(bottom: 12.0),
              child: RequesterBeneficiaryCard(
                beneficiary: item,
                onEdit: () => _openEditBeneficiary(item),
                onView: () => _openEditBeneficiary(item),
              ),
            );
          },
          childCount: items.length,
        ),
      ),
    );
  }
}

class _FilterChipItem {
  final String key;
  final String label;
  final IconData icon;

  const _FilterChipItem({
    required this.key,
    required this.label,
    required this.icon,
  });
}
