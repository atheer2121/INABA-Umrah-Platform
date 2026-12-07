import 'dart:async';
import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../../core/errors/exceptions.dart';
import '../models/supervisor_review_models.dart';
import '../services/supervisor_service.dart';
import '../utils/supervisor_formatters.dart';
import 'supervisor_evidence_preview_dialog.dart';

/// Tab 3: Supervisor Evidence Review, Ritual Verification & Final Completion Workspace
class SupervisorReviewsTab extends StatefulWidget {
  final SupervisorService service;

  const SupervisorReviewsTab({
    super.key,
    required this.service,
  });

  @override
  State<SupervisorReviewsTab> createState() => SupervisorReviewsTabState();
}

class SupervisorReviewsTabState extends State<SupervisorReviewsTab> {
  // Internal Section Selector: 0 = Queue, 1 = Final Review, 2 = History
  int _currentSection = 0;

  // ---------------------------------------------------------------------------
  // SECTION 0: EVIDENCE QUEUE STATE
  // ---------------------------------------------------------------------------
  final ScrollController _queueScrollController = ScrollController();
  final TextEditingController _queueSearchController = TextEditingController();
  Timer? _queueSearchDebounce;

  bool _isQueueLoading = true;
  bool _isQueueLoadingMore = false;
  String? _queueError;

  List<SupervisorReviewEvidenceItem> _evidenceList = [];
  SupervisorReviewStats _stats = const SupervisorReviewStats();

  int _queuePage = 1;
  int _queueTotalPages = 1;
  bool _queueHasMore = false;

  String? _selectedStatus; // null/empty = all, 'pending', 'verified', 'rejected'
  int? _selectedStage; // null = all, 1 = ihram, 2 = tawaf, 3 = sai, 4 = halq
  String _selectedSort = 'pending_first';
  String _queueSearchQuery = '';

  // ---------------------------------------------------------------------------
  // SECTION 1: FINAL REVIEW STATE
  // ---------------------------------------------------------------------------
  final ScrollController _finalScrollController = ScrollController();
  bool _isFinalLoading = true;
  bool _isFinalLoadingMore = false;
  String? _finalError;
  List<SupervisorFinalReviewItem> _finalList = [];
  int _finalPage = 1;
  int _finalTotalPages = 1;
  bool _finalHasMore = false;
  bool _isFinalSubmitting = false;

  // ---------------------------------------------------------------------------
  // SECTION 2: DECISION HISTORY STATE
  // ---------------------------------------------------------------------------
  final ScrollController _historyScrollController = ScrollController();
  bool _isHistoryLoading = true;
  bool _isHistoryLoadingMore = false;
  String? _historyError;
  List<SupervisorReviewHistoryItem> _historyList = [];
  int _historyPage = 1;
  int _historyTotalPages = 1;
  bool _historyHasMore = false;

  @override
  void initState() {
    super.initState();
    _queueScrollController.addListener(_onQueueScroll);
    _finalScrollController.addListener(_onFinalScroll);
    _historyScrollController.addListener(_onHistoryScroll);

    // Initial load of Evidence Queue
    _loadEvidenceQueue(page: 1, resetList: true);
  }

  @override
  void dispose() {
    _queueSearchDebounce?.cancel();
    _queueScrollController.dispose();
    _queueSearchController.dispose();
    _finalScrollController.dispose();
    _historyScrollController.dispose();
    super.dispose();
  }

  /// Exposed for re-tap refresh from SupervisorShellScreen
  void refresh() {
    if (_currentSection == 0) {
      _loadEvidenceQueue(page: 1, resetList: true);
    } else if (_currentSection == 1) {
      _loadFinalReview(page: 1, resetList: true);
    } else {
      _loadHistory(page: 1, resetList: true);
    }
  }

  // ===========================================================================
  // SECTION 0: EVIDENCE QUEUE LOGIC
  // ===========================================================================
  void _onQueueScroll() {
    if (_queueScrollController.position.pixels >=
        _queueScrollController.position.maxScrollExtent - 250) {
      if (!_isQueueLoadingMore && !_isQueueLoading && _queueHasMore && _queuePage < _queueTotalPages) {
        _loadEvidenceQueue(page: _queuePage + 1, resetList: false);
      }
    }
  }

  void _onQueueSearchChanged(String val) {
    _queueSearchDebounce?.cancel();
    _queueSearchDebounce = Timer(const Duration(milliseconds: 400), () {
      if (!mounted) return;
      setState(() {
        _queueSearchQuery = val.trim();
      });
      _loadEvidenceQueue(page: 1, resetList: true);
    });
  }

  void _onSortChanged(String sort) {
    if (_selectedSort == sort) return;
    setState(() {
      _selectedSort = sort;
    });
    _loadEvidenceQueue(page: 1, resetList: true);
  }

  Future<void> _loadEvidenceQueue({required int page, required bool resetList}) async {
    if (resetList) {
      setState(() {
        _isQueueLoading = true;
        _queueError = null;
      });
    } else {
      setState(() {
        _isQueueLoadingMore = true;
      });
    }

    try {
      final response = await widget.service.getReviews(
        page: page,
        perPage: 12,
        status: _selectedStatus,
        stage: _selectedStage,
        sort: _selectedSort,
        query: _queueSearchQuery.isNotEmpty ? _queueSearchQuery : null,
      );

      if (!mounted) return;

      setState(() {
        _stats = response.stats;
        _queuePage = response.page;
        _queueTotalPages = response.totalPages;
        _queueHasMore = response.hasMore;

        if (resetList) {
          _evidenceList = response.items;
        } else {
          _evidenceList.addAll(response.items);
        }
        _isQueueLoading = false;
        _isQueueLoadingMore = false;
      });
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _queueError = e.message;
        _isQueueLoading = false;
        _isQueueLoadingMore = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _queueError = e.toString();
        _isQueueLoading = false;
        _isQueueLoadingMore = false;
      });
    }
  }

  Future<void> _quickApproveEvidence(SupervisorReviewEvidenceItem item) async {
    final loc = AppLocalizations.of(context);
    try {
      await widget.service.submitEvidenceDecision(
        evidenceId: item.evidenceId,
        action: 'verify',
      );

      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(loc.get('supervisor_review_approved_msg')),
          backgroundColor: AppTheme.primary,
          duration: const Duration(seconds: 2),
        ),
      );

      _loadEvidenceQueue(page: 1, resetList: true);
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('خطأ: $e'),
          backgroundColor: Colors.red,
        ),
      );
    }
  }

  void _promptRejectEvidence(SupervisorReviewEvidenceItem item) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final notesCtrl = TextEditingController();

    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        backgroundColor: isDark ? AppTheme.darkBgCard : Colors.white,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        title: Text(
          loc.get('supervisor_reject_evidence_title'),
          style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
        ),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              loc.get('supervisor_reject_evidence_desc'),
              style: const TextStyle(fontSize: 13, color: Colors.grey),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: notesCtrl,
              maxLines: 3,
              autofocus: true,
              decoration: InputDecoration(
                hintText: loc.get('supervisor_rejection_reason_hint'),
                hintStyle: const TextStyle(fontSize: 12),
                border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                contentPadding: const EdgeInsets.all(12),
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(),
            child: Text(loc.get('cancel')),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(
              backgroundColor: const Color(0xFFDC2626),
              foregroundColor: Colors.white,
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
            ),
            onPressed: () async {
              final reason = notesCtrl.text.trim();
              if (reason.isEmpty) return;
              Navigator.of(ctx).pop();

              try {
                await widget.service.submitEvidenceDecision(
                  evidenceId: item.evidenceId,
                  action: 'reject',
                  notes: reason,
                );

                if (!mounted) return;
                ScaffoldMessenger.of(context).showSnackBar(
                  SnackBar(
                    content: Text(loc.get('supervisor_review_rejected_msg')),
                    backgroundColor: Colors.red.shade700,
                  ),
                );
                _loadEvidenceQueue(page: 1, resetList: true);
              } catch (e) {
                if (!mounted) return;
                ScaffoldMessenger.of(context).showSnackBar(
                  SnackBar(
                    content: Text('خطأ: $e'),
                    backgroundColor: Colors.red,
                  ),
                );
              }
            },
            child: Text(loc.get('supervisor_confirm_rejection')),
          ),
        ],
      ),
    );
  }

  // ===========================================================================
  // SECTION 1: FINAL REVIEW LOGIC
  // ===========================================================================
  void _onFinalScroll() {
    if (_finalScrollController.position.pixels >=
        _finalScrollController.position.maxScrollExtent - 250) {
      if (!_isFinalLoadingMore && !_isFinalLoading && _finalHasMore && _finalPage < _finalTotalPages) {
        _loadFinalReview(page: _finalPage + 1, resetList: false);
      }
    }
  }

  Future<void> _loadFinalReview({required int page, required bool resetList}) async {
    if (resetList) {
      setState(() {
        _isFinalLoading = true;
        _finalError = null;
      });
    } else {
      setState(() {
        _isFinalLoadingMore = true;
      });
    }

    try {
      final response = await widget.service.getFinalReviewData(
        page: page,
        perPage: 10,
      );

      if (!mounted) return;
      setState(() {
        _finalPage = response.page;
        _finalTotalPages = response.totalPages;
        _finalHasMore = response.hasMore;
        if (resetList) {
          _finalList = response.items;
        } else {
          _finalList.addAll(response.items);
        }
        _isFinalLoading = false;
        _isFinalLoadingMore = false;
      });
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _finalError = e.message;
        _isFinalLoading = false;
        _isFinalLoadingMore = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _finalError = e.toString();
        _isFinalLoading = false;
        _isFinalLoadingMore = false;
      });
    }
  }

  Future<void> _verifyStageStep(int stepProgressId, int requestId, int stepId) async {
    final loc = AppLocalizations.of(context);
    try {
      await widget.service.verifyRitualStep(
        stepProgressId: stepProgressId,
        requestId: requestId,
        stepId: stepId,
      );

      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(loc.get('supervisor_stage_verified_success')),
          backgroundColor: AppTheme.primary,
        ),
      );

      _loadFinalReview(page: _finalPage, resetList: true);
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('خطأ في اعتماد المرحلة: $e'),
          backgroundColor: Colors.red,
        ),
      );
    }
  }

  void _showFinalCompletionConfirmDialog(SupervisorFinalReviewItem item) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final notesController = TextEditingController();

    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        backgroundColor: isDark ? AppTheme.darkBgCard : Colors.white,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
        title: Row(
          children: [
            const Icon(Icons.verified_rounded, color: AppTheme.accentGold, size: 26),
            const SizedBox(width: 10),
            Expanded(
              child: Text(
                loc.get('supervisor_execute_final_completion'),
                style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
              ),
            ),
          ],
        ),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              loc.get('supervisor_final_completion_confirm_desc'),
              style: const TextStyle(fontSize: 13, height: 1.4),
            ),
            const SizedBox(height: 14),
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: isDark ? const Color(0xFF0F2E22) : const Color(0xFFF0FDF4),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: AppTheme.primary.withAlpha(60)),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    '${loc.get('request_number')}: #${item.requestNumber}',
                    style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    '${loc.get('beneficiary_name')}: ${item.beneficiaryName}',
                    style: const TextStyle(fontSize: 12),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    '${loc.get('performer_name')}: ${item.performerName}',
                    style: const TextStyle(fontSize: 12),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 14),
            TextField(
              controller: notesController,
              maxLines: 2,
              decoration: InputDecoration(
                hintText: loc.get('supervisor_final_notes_hint'),
                hintStyle: const TextStyle(fontSize: 12),
                border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                contentPadding: const EdgeInsets.all(12),
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(),
            child: Text(loc.get('cancel')),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(
              backgroundColor: AppTheme.primary,
              foregroundColor: Colors.white,
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
            ),
            onPressed: () async {
              Navigator.of(ctx).pop();
              setState(() => _isFinalSubmitting = true);

              try {
                final res = await widget.service.submitFinalCompletion(
                  requestId: item.requestId,
                  notes: notesController.text.trim(),
                );

                if (!mounted) return;
                setState(() => _isFinalSubmitting = false);

                final certNum = res['certificate_number'] ?? '';
                ScaffoldMessenger.of(context).showSnackBar(
                  SnackBar(
                    content: Text(
                      certNum.toString().isNotEmpty
                          ? '${loc.get('supervisor_completion_success_msg')} (شهادة #$certNum)'
                          : loc.get('supervisor_completion_success_msg'),
                    ),
                    backgroundColor: AppTheme.primary,
                    duration: const Duration(seconds: 4),
                  ),
                );

                _loadFinalReview(page: 1, resetList: true);
              } catch (e) {
                if (!mounted) return;
                setState(() => _isFinalSubmitting = false);
                ScaffoldMessenger.of(context).showSnackBar(
                  SnackBar(
                    content: Text('خطأ في إتمام العمرة: $e'),
                    backgroundColor: Colors.red,
                  ),
                );
              }
            },
            child: Text(loc.get('supervisor_confirm_final_completion')),
          ),
        ],
      ),
    );
  }

  // ===========================================================================
  // SECTION 2: DECISION HISTORY LOGIC
  // ===========================================================================
  void _onHistoryScroll() {
    if (_historyScrollController.position.pixels >=
        _historyScrollController.position.maxScrollExtent - 250) {
      if (!_isHistoryLoadingMore && !_isHistoryLoading && _historyHasMore && _historyPage < _historyTotalPages) {
        _loadHistory(page: _historyPage + 1, resetList: false);
      }
    }
  }

  Future<void> _loadHistory({required int page, required bool resetList}) async {
    if (resetList) {
      setState(() {
        _isHistoryLoading = true;
        _historyError = null;
      });
    } else {
      setState(() {
        _isHistoryLoadingMore = true;
      });
    }

    try {
      final response = await widget.service.getReviewHistory(
        page: page,
        perPage: 15,
      );

      if (!mounted) return;
      setState(() {
        _historyPage = response.page;
        _historyTotalPages = response.totalPages;
        _historyHasMore = response.hasMore;

        if (resetList) {
          _historyList = response.items;
        } else {
          _historyList.addAll(response.items);
        }
        _isHistoryLoading = false;
        _isHistoryLoadingMore = false;
      });
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _historyError = e.message;
        _isHistoryLoading = false;
        _isHistoryLoadingMore = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _historyError = e.toString();
        _isHistoryLoading = false;
        _isHistoryLoadingMore = false;
      });
    }
  }

  // ===========================================================================
  // MAIN BUILD DISPATCHER
  // ===========================================================================
  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final colorScheme = theme.colorScheme;

    return Column(
      children: [
        // Top 3-Way Segmented Navigation Bar
        _buildSegmentedHeader(loc, isDark, colorScheme),

        // Section Content
        Expanded(
          child: IndexedStack(
            index: _currentSection,
            children: [
              _buildEvidenceQueueSection(loc, isDark, colorScheme),
              _buildFinalReviewSection(loc, isDark, colorScheme),
              _buildDecisionHistorySection(loc, isDark, colorScheme),
            ],
          ),
        ),
      ],
    );
  }

  // ===========================================================================
  // TOP SEGMENTED NAVIGATION BAR
  // ===========================================================================
  Widget _buildSegmentedHeader(
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    return Container(
      margin: const EdgeInsets.fromLTRB(16, 12, 16, 8),
      padding: const EdgeInsets.all(4),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF0F2E22) : const Color(0xFFF1F5F4),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: colorScheme.outlineVariant.withAlpha(50)),
      ),
      child: Row(
        children: [
          // Segment 0: Evidence Queue (الأدلة)
          Expanded(
            child: _buildSegmentButton(
              index: 0,
              label: loc.get('supervisor_evidence_queue_title'),
              icon: Icons.photo_library_outlined,
              activeIcon: Icons.photo_library_rounded,
              badgeCount: _stats.pending,
              badgeColor: AppTheme.accentGold,
              isDark: isDark,
            ),
          ),

          // Segment 1: Final Review (المراجعة النهائية)
          Expanded(
            child: _buildSegmentButton(
              index: 1,
              label: loc.get('supervisor_final_review_title'),
              icon: Icons.checklist_rtl_outlined,
              activeIcon: Icons.checklist_rtl_rounded,
              badgeCount: 0,
              badgeColor: AppTheme.primary,
              isDark: isDark,
            ),
          ),

          // Segment 2: Decision History (سجل القرارات)
          Expanded(
            child: _buildSegmentButton(
              index: 2,
              label: loc.get('supervisor_decision_history_title'),
              icon: Icons.history_edu_outlined,
              activeIcon: Icons.history_edu_rounded,
              badgeCount: 0,
              badgeColor: Colors.blueAccent,
              isDark: isDark,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildSegmentButton({
    required int index,
    required String label,
    required IconData icon,
    required IconData activeIcon,
    required int badgeCount,
    required Color badgeColor,
    required bool isDark,
  }) {
    final isSelected = _currentSection == index;

    return InkWell(
      onTap: () {
        if (_currentSection != index) {
          setState(() => _currentSection = index);
          if (index == 0 && _evidenceList.isEmpty) {
            _loadEvidenceQueue(page: 1, resetList: true);
          } else if (index == 1 && _finalList.isEmpty) {
            _loadFinalReview(page: 1, resetList: true);
          } else if (index == 2 && _historyList.isEmpty) {
            _loadHistory(page: 1, resetList: true);
          }
        }
      },
      borderRadius: BorderRadius.circular(12),
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 9, horizontal: 6),
        decoration: BoxDecoration(
          color: isSelected
              ? (isDark ? const Color(0xFF0E4D34) : Colors.white)
              : Colors.transparent,
          borderRadius: BorderRadius.circular(12),
          boxShadow: isSelected
              ? [
                  BoxShadow(
                    color: Colors.black.withAlpha(isDark ? 30 : 15),
                    blurRadius: 6,
                    offset: const Offset(0, 2),
                  )
                ]
              : null,
        ),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(
              isSelected ? activeIcon : icon,
              size: 16,
              color: isSelected
                  ? AppTheme.accentGold
                  : (isDark ? Colors.white70 : Colors.black54),
            ),
            const SizedBox(width: 5),
            Flexible(
              child: Text(
                label,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: TextStyle(
                  fontSize: 11.5,
                  fontWeight: isSelected ? FontWeight.bold : FontWeight.w500,
                  color: isSelected
                      ? (isDark ? Colors.white : AppTheme.primaryDark)
                      : (isDark ? Colors.white60 : Colors.black54),
                ),
              ),
            ),
            if (badgeCount > 0) ...[
              const SizedBox(width: 4),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 1),
                decoration: BoxDecoration(
                  color: badgeColor,
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Text(
                  badgeCount > 99 ? '99+' : '$badgeCount',
                  style: const TextStyle(
                    fontSize: 9,
                    fontWeight: FontWeight.bold,
                    color: AppTheme.primaryDark,
                  ),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  // ===========================================================================
  // SECTION 0: EVIDENCE QUEUE UI
  // ===========================================================================
  Widget _buildEvidenceQueueSection(
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    if (_isQueueLoading) {
      return const Center(
        child: CircularProgressIndicator(color: AppTheme.accentGold),
      );
    }

    if (_queueError != null && _evidenceList.isEmpty) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(Icons.error_outline_rounded, color: Colors.red, size: 48),
              const SizedBox(height: 12),
              Text(
                _queueError!,
                textAlign: TextAlign.center,
                style: const TextStyle(fontSize: 14),
              ),
              const SizedBox(height: 16),
              ElevatedButton.icon(
                style: ElevatedButton.styleFrom(
                  backgroundColor: AppTheme.primary,
                  foregroundColor: Colors.white,
                ),
                onPressed: () => _loadEvidenceQueue(page: 1, resetList: true),
                icon: const Icon(Icons.refresh_rounded, size: 18),
                label: Text(loc.get('retry')),
              ),
            ],
          ),
        ),
      );
    }

    return RefreshIndicator(
      color: AppTheme.accentGold,
      onRefresh: () => _loadEvidenceQueue(page: 1, resetList: true),
      child: CustomScrollView(
        controller: _queueScrollController,
        physics: const AlwaysScrollableScrollPhysics(),
        slivers: [
          // Metrics Hero Cards
          SliverToBoxAdapter(
            child: _buildQueueMetricsRow(loc, isDark),
          ),

          // Search & Filter Controls
          SliverToBoxAdapter(
            child: _buildQueueFilters(loc, isDark, colorScheme),
          ),

          // Evidence List
          if (_evidenceList.isEmpty)
            SliverFillRemaining(
              hasScrollBody: false,
              child: Center(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(
                      Icons.verified_user_outlined,
                      size: 56,
                      color: isDark ? Colors.white24 : Colors.grey.shade300,
                    ),
                    const SizedBox(height: 12),
                    Text(
                      loc.get('supervisor_no_pending_reviews'),
                      style: TextStyle(
                        fontSize: 14,
                        color: isDark ? Colors.white60 : Colors.black54,
                      ),
                    ),
                  ],
                ),
              ),
            )
          else
            SliverPadding(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
              sliver: SliverList(
                delegate: SliverChildBuilderDelegate(
                  (context, index) {
                    if (index == _evidenceList.length) {
                      return _isQueueLoadingMore
                          ? const Padding(
                              padding: EdgeInsets.symmetric(vertical: 20),
                              child: Center(
                                child: CircularProgressIndicator(
                                  color: AppTheme.accentGold,
                                  strokeWidth: 2.5,
                                ),
                              ),
                            )
                          : const SizedBox(height: 30);
                    }
                    return _buildEvidenceItemCard(
                      _evidenceList[index],
                      loc,
                      isDark,
                      colorScheme,
                    );
                  },
                  childCount: _evidenceList.length + (_queueHasMore ? 1 : 0),
                ),
              ),
            ),
        ],
      ),
    );
  }

  Widget _buildQueueMetricsRow(AppLocalizations loc, bool isDark) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 6, 16, 8),
      child: LayoutBuilder(
        builder: (context, constraints) {
          final isWide = constraints.maxWidth >= 600;

          if (isWide) {
            return Row(
              children: [
                Expanded(
                  child: _buildMetricCard(
                    title: loc.get('supervisor_metric_total'),
                    count: _stats.total,
                    color: isDark ? Colors.white70 : AppTheme.primaryDark,
                    isSelected: _selectedStatus == null || _selectedStatus!.isEmpty,
                    onTap: () {
                      setState(() => _selectedStatus = null);
                      _loadEvidenceQueue(page: 1, resetList: true);
                    },
                    isDark: isDark,
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: _buildMetricCard(
                    title: loc.get('supervisor_status_pending'),
                    count: _stats.pending,
                    color: AppTheme.accentGold,
                    isSelected: _selectedStatus == 'pending',
                    onTap: () {
                      setState(() => _selectedStatus = 'pending');
                      _loadEvidenceQueue(page: 1, resetList: true);
                    },
                    isDark: isDark,
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: _buildMetricCard(
                    title: loc.get('supervisor_status_verified'),
                    count: _stats.verified,
                    color: const Color(0xFF16A34A),
                    isSelected: _selectedStatus == 'verified',
                    onTap: () {
                      setState(() => _selectedStatus = 'verified');
                      _loadEvidenceQueue(page: 1, resetList: true);
                    },
                    isDark: isDark,
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: _buildMetricCard(
                    title: loc.get('supervisor_status_rejected'),
                    count: _stats.rejected,
                    color: const Color(0xFFDC2626),
                    isSelected: _selectedStatus == 'rejected',
                    onTap: () {
                      setState(() => _selectedStatus = 'rejected');
                      _loadEvidenceQueue(page: 1, resetList: true);
                    },
                    isDark: isDark,
                  ),
                ),
              ],
            );
          }

          return Column(
            children: [
              Row(
                children: [
                  Expanded(
                    child: _buildMetricCard(
                      title: loc.get('supervisor_metric_total'),
                      count: _stats.total,
                      color: isDark ? Colors.white70 : AppTheme.primaryDark,
                      isSelected: _selectedStatus == null || _selectedStatus!.isEmpty,
                      onTap: () {
                        setState(() => _selectedStatus = null);
                        _loadEvidenceQueue(page: 1, resetList: true);
                      },
                      isDark: isDark,
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: _buildMetricCard(
                      title: loc.get('supervisor_status_pending'),
                      count: _stats.pending,
                      color: AppTheme.accentGold,
                      isSelected: _selectedStatus == 'pending',
                      onTap: () {
                        setState(() => _selectedStatus = 'pending');
                        _loadEvidenceQueue(page: 1, resetList: true);
                      },
                      isDark: isDark,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 8),
              Row(
                children: [
                  Expanded(
                    child: _buildMetricCard(
                      title: loc.get('supervisor_status_verified'),
                      count: _stats.verified,
                      color: const Color(0xFF16A34A),
                      isSelected: _selectedStatus == 'verified',
                      onTap: () {
                        setState(() => _selectedStatus = 'verified');
                        _loadEvidenceQueue(page: 1, resetList: true);
                      },
                      isDark: isDark,
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: _buildMetricCard(
                      title: loc.get('supervisor_status_rejected'),
                      count: _stats.rejected,
                      color: const Color(0xFFDC2626),
                      isSelected: _selectedStatus == 'rejected',
                      onTap: () {
                        setState(() => _selectedStatus = 'rejected');
                        _loadEvidenceQueue(page: 1, resetList: true);
                      },
                      isDark: isDark,
                    ),
                  ),
                ],
              ),
            ],
          );
        },
      ),
    );
  }

  Widget _buildMetricCard({
    required String title,
    required int count,
    required Color color,
    required bool isSelected,
    required VoidCallback onTap,
    required bool isDark,
  }) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(12),
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 4),
        decoration: BoxDecoration(
          color: isSelected
              ? color.withAlpha(isDark ? 50 : 25)
              : (isDark ? const Color(0xFF0F2E22) : Colors.white),
          borderRadius: BorderRadius.circular(12),
          border: Border.all(
            color: isSelected ? color : Colors.transparent,
            width: 1.5,
          ),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withAlpha(isDark ? 25 : 8),
              blurRadius: 4,
              offset: const Offset(0, 2),
            ),
          ],
        ),
        child: Column(
          children: [
            Text(
              '$count',
              style: TextStyle(
                fontSize: 16,
                fontWeight: FontWeight.bold,
                color: color,
              ),
            ),
            const SizedBox(height: 2),
            Text(
              title,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(
                fontSize: 10,
                color: isDark ? Colors.white60 : Colors.black54,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildQueueFilters(
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 4, 16, 8),
      child: Column(
        children: [
          // Search input & sort dropdown row
          Row(
            children: [
              Expanded(
                child: TextField(
                  controller: _queueSearchController,
                  onChanged: _onQueueSearchChanged,
                  decoration: InputDecoration(
                    hintText: loc.get('supervisor_search_reviews_hint'),
                    hintStyle: TextStyle(
                      fontSize: 12,
                      color: isDark ? Colors.white38 : Colors.black38,
                    ),
                    prefixIcon: const Icon(Icons.search_rounded, size: 20),
                    suffixIcon: _queueSearchController.text.isNotEmpty
                        ? IconButton(
                            icon: const Icon(Icons.clear_rounded, size: 18),
                            onPressed: () {
                              _queueSearchController.clear();
                              _onQueueSearchChanged('');
                            },
                          )
                        : null,
                    filled: true,
                    fillColor: isDark ? const Color(0xFF0F2E22) : Colors.white,
                    contentPadding: const EdgeInsets.symmetric(vertical: 10, horizontal: 14),
                    border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(12),
                      borderSide: BorderSide(color: colorScheme.outlineVariant.withAlpha(50)),
                    ),
                    enabledBorder: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(12),
                      borderSide: BorderSide(color: colorScheme.outlineVariant.withAlpha(50)),
                    ),
                  ),
                ),
              ),
              const SizedBox(width: 8),
              Container(
                height: 46,
                padding: const EdgeInsets.symmetric(horizontal: 8),
                decoration: BoxDecoration(
                  color: isDark ? const Color(0xFF0F2E22) : Colors.white,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: colorScheme.outlineVariant.withAlpha(50)),
                ),
                child: DropdownButtonHideUnderline(
                  child: DropdownButton<String>(
                    value: _selectedSort,
                    icon: const Icon(Icons.sort_rounded, size: 20, color: AppTheme.accentGold),
                    borderRadius: BorderRadius.circular(12),
                    dropdownColor: isDark ? const Color(0xFF0F2E22) : Colors.white,
                    items: const [
                      DropdownMenuItem(
                        value: 'pending_first',
                        child: Text('المعلق أولاً', style: TextStyle(fontSize: 12)),
                      ),
                      DropdownMenuItem(
                        value: 'newest',
                        child: Text('الأحدث', style: TextStyle(fontSize: 12)),
                      ),
                      DropdownMenuItem(
                        value: 'oldest',
                        child: Text('الأقدم', style: TextStyle(fontSize: 12)),
                      ),
                    ],
                    onChanged: (val) {
                      if (val != null) _onSortChanged(val);
                    },
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),

          // Horizontal Stage Chips
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: Row(
              children: [
                _buildStageChip(
                  label: loc.get('filter_all_stages'),
                  stageOrder: null,
                  isDark: isDark,
                ),
                const SizedBox(width: 6),
                _buildStageChip(
                  label: loc.get('ritual_ihram'),
                  stageOrder: 1,
                  isDark: isDark,
                ),
                const SizedBox(width: 6),
                _buildStageChip(
                  label: loc.get('ritual_tawaf'),
                  stageOrder: 2,
                  isDark: isDark,
                ),
                const SizedBox(width: 6),
                _buildStageChip(
                  label: loc.get('ritual_sai'),
                  stageOrder: 3,
                  isDark: isDark,
                ),
                const SizedBox(width: 6),
                _buildStageChip(
                  label: loc.get('ritual_halq'),
                  stageOrder: 4,
                  isDark: isDark,
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildStageChip({
    required String label,
    required int? stageOrder,
    required bool isDark,
  }) {
    final isSelected = _selectedStage == stageOrder;

    return ChoiceChip(
      label: Text(label, style: const TextStyle(fontSize: 11)),
      selected: isSelected,
      onSelected: (_) {
        setState(() => _selectedStage = stageOrder);
        _loadEvidenceQueue(page: 1, resetList: true);
      },
      selectedColor: AppTheme.primary,
      labelStyle: TextStyle(
        color: isSelected ? Colors.white : (isDark ? Colors.white70 : Colors.black87),
        fontWeight: isSelected ? FontWeight.bold : FontWeight.normal,
      ),
      backgroundColor: isDark ? const Color(0xFF0F2E22) : Colors.white,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
      side: BorderSide(
        color: isSelected ? AppTheme.primary : (isDark ? Colors.white12 : Colors.black12),
      ),
    );
  }

  Widget _buildEvidenceItemCard(
    SupervisorReviewEvidenceItem item,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    final statusColor = item.verificationStatus == 'verified'
        ? const Color(0xFF16A34A)
        : item.verificationStatus == 'rejected'
            ? const Color(0xFFDC2626)
            : AppTheme.accentGold;

    final statusText = item.verificationStatus == 'verified'
        ? loc.get('supervisor_status_verified')
        : item.verificationStatus == 'rejected'
            ? loc.get('supervisor_status_rejected')
            : loc.get('supervisor_status_pending');

    return Card(
      margin: const EdgeInsets.only(bottom: 12),
      elevation: 0,
      color: isDark ? AppTheme.darkBgCard : Colors.white,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: BorderSide(
          color: item.verificationStatus == 'pending'
              ? AppTheme.accentGold.withAlpha(60)
              : colorScheme.outlineVariant.withAlpha(50),
        ),
      ),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // Top Header: Request Reference + Stage Badge + Status Badge
            Row(
              children: [
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                    color: AppTheme.primary.withAlpha(isDark ? 45 : 20),
                    borderRadius: BorderRadius.circular(6),
                  ),
                  child: Text(
                    '#${item.requestNumber}',
                    style: const TextStyle(
                      fontFamily: 'monospace',
                      fontWeight: FontWeight.bold,
                      fontSize: 12,
                      color: AppTheme.primary,
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                    color: _getStageColor(item.stepOrder).withAlpha(25),
                    borderRadius: BorderRadius.circular(6),
                  ),
                  child: Text(
                    item.stageName,
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.bold,
                      color: _getStageColor(item.stepOrder),
                    ),
                  ),
                ),
                const Spacer(),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                    color: statusColor.withAlpha(30),
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Text(
                    statusText,
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.bold,
                      color: statusColor,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),

            // Performer & Beneficiary Details
            Row(
              children: [
                Container(
                  width: 36,
                  height: 36,
                  decoration: BoxDecoration(
                    color: AppTheme.primary.withAlpha(40),
                    shape: BoxShape.circle,
                  ),
                  child: ClipOval(
                    child: (item.performer.avatarUrl != null && item.performer.avatarUrl!.isNotEmpty)
                        ? Image.network(
                            item.performer.avatarUrl!,
                            width: 36,
                            height: 36,
                            fit: BoxFit.cover,
                            errorBuilder: (context, error, stackTrace) => Center(
                              child: Text(
                                item.performer.fullName.isNotEmpty
                                    ? item.performer.fullName.characters.first.toUpperCase()
                                    : 'P',
                                style: const TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.bold,
                                  color: AppTheme.primary,
                                ),
                              ),
                            ),
                          )
                        : Center(
                            child: Text(
                              item.performer.fullName.isNotEmpty
                                  ? item.performer.fullName.characters.first.toUpperCase()
                                  : 'P',
                              style: const TextStyle(
                                fontSize: 12,
                                fontWeight: FontWeight.bold,
                                color: AppTheme.primary,
                              ),
                            ),
                          ),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        item.performer.fullName,
                        style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        '${loc.get('beneficiary_name')}: ${item.beneficiaryName}',
                        style: TextStyle(
                          fontSize: 11,
                          color: isDark ? Colors.white60 : Colors.black54,
                        ),
                      ),
                    ],
                  ),
                ),
                // File Type Badge
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                  decoration: BoxDecoration(
                    color: isDark ? const Color(0xFF0F2E22) : const Color(0xFFF1F5F4),
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(
                        _getFileTypeIcon(item.fileType),
                        size: 14,
                        color: AppTheme.accentGold,
                      ),
                      const SizedBox(width: 4),
                      Text(
                        _getFileTypeLabel(loc, item.fileType),
                        style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.bold),
                      ),
                    ],
                  ),
                ),
              ],
            ),

            if (item.caption.isNotEmpty) ...[
              const SizedBox(height: 10),
              Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: isDark ? const Color(0xFF13201B) : const Color(0xFFF9FAFB),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Text(
                  item.caption,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontSize: 11.5),
                ),
              ),
            ],

            if (item.verificationStatus == 'rejected' && item.rejectionNotes.isNotEmpty) ...[
              const SizedBox(height: 8),
              Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: Colors.red.withAlpha(20),
                  borderRadius: BorderRadius.circular(8),
                  border: Border.all(color: Colors.red.withAlpha(60)),
                ),
                child: Row(
                  children: [
                    const Icon(Icons.info_outline_rounded, color: Colors.redAccent, size: 16),
                    const SizedBox(width: 6),
                    Expanded(
                      child: Text(
                        'سبب الرفض: ${item.rejectionNotes}',
                        style: const TextStyle(color: Colors.redAccent, fontSize: 11.5),
                      ),
                    ),
                  ],
                ),
              ),
            ],

            const SizedBox(height: 10),
            // Timestamp Footer
            Row(
              children: [
                Icon(Icons.schedule_rounded, size: 13, color: Colors.grey.shade500),
                const SizedBox(width: 4),
                Text(
                  SupervisorFormatters.formatDateTime(
                    loc,
                    item.capturedAt.isNotEmpty ? item.capturedAt : item.uploadedAt,
                  ),
                  style: TextStyle(fontSize: 10.5, color: Colors.grey.shade500),
                ),
                const Spacer(),
                // Actions: Preview Button
                OutlinedButton.icon(
                  style: OutlinedButton.styleFrom(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                    side: const BorderSide(color: AppTheme.accentGold),
                  ),
                  onPressed: () {
                    SupervisorEvidencePreviewDialog.show(
                      context,
                      item: item,
                      service: widget.service,
                      onDecisionSubmitted: (isVerified, notes) {
                        _loadEvidenceQueue(page: 1, resetList: true);
                      },
                    );
                  },
                  icon: const Icon(Icons.visibility_rounded, size: 14, color: AppTheme.accentGold),
                  label: Text(
                    loc.get('supervisor_review_btn'),
                    style: const TextStyle(fontSize: 11, color: AppTheme.accentGold, fontWeight: FontWeight.bold),
                  ),
                ),
                if (item.verificationStatus == 'pending') ...[
                  if (item.canVerify) ...[
                    const SizedBox(width: 6),
                    ElevatedButton(
                      style: ElevatedButton.styleFrom(
                        backgroundColor: AppTheme.primary,
                        foregroundColor: Colors.white,
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                      ),
                      onPressed: () => _quickApproveEvidence(item),
                      child: Text(
                        loc.get('supervisor_action_approve'),
                        style: const TextStyle(fontSize: 11, fontWeight: FontWeight.bold),
                      ),
                    ),
                  ],
                  if (item.canReject) ...[
                    const SizedBox(width: 6),
                    OutlinedButton(
                      style: OutlinedButton.styleFrom(
                        foregroundColor: const Color(0xFFDC2626),
                        side: const BorderSide(color: Color(0xFFDC2626)),
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                      ),
                      onPressed: () => _promptRejectEvidence(item),
                      child: Text(
                        loc.get('supervisor_action_reject'),
                        style: const TextStyle(fontSize: 11, fontWeight: FontWeight.bold),
                      ),
                    ),
                  ],
                ],
              ],
            ),
          ],
        ),
      ),
    );
  }

  // ===========================================================================
  // SECTION 1: FINAL REVIEW UI
  // ===========================================================================
  Widget _buildFinalReviewSection(
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    if (_isFinalLoading) {
      return const Center(
        child: CircularProgressIndicator(color: AppTheme.accentGold),
      );
    }

    if (_finalError != null && _finalList.isEmpty) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(Icons.error_outline_rounded, color: Colors.red, size: 48),
              const SizedBox(height: 12),
              Text(
                _finalError!,
                textAlign: TextAlign.center,
                style: const TextStyle(fontSize: 14),
              ),
              const SizedBox(height: 16),
              ElevatedButton.icon(
                style: ElevatedButton.styleFrom(
                  backgroundColor: AppTheme.primary,
                  foregroundColor: Colors.white,
                ),
                onPressed: () => _loadFinalReview(page: 1, resetList: true),
                icon: const Icon(Icons.refresh_rounded, size: 18),
                label: Text(loc.get('retry')),
              ),
            ],
          ),
        ),
      );
    }

    return RefreshIndicator(
      color: AppTheme.accentGold,
      onRefresh: () => _loadFinalReview(page: 1, resetList: true),
      child: _finalList.isEmpty
          ? Center(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Icon(
                    Icons.task_alt_rounded,
                    size: 56,
                    color: isDark ? Colors.white24 : Colors.grey.shade300,
                  ),
                  const SizedBox(height: 12),
                  Text(
                    loc.get('supervisor_no_final_reviews'),
                    style: TextStyle(
                      fontSize: 14,
                      color: isDark ? Colors.white60 : Colors.black54,
                    ),
                  ),
                ],
              ),
            )
          : ListView.builder(
              controller: _finalScrollController,
              padding: const EdgeInsets.all(16),
              itemCount: _finalList.length + (_finalHasMore ? 1 : 0),
              itemBuilder: (context, index) {
                if (index == _finalList.length) {
                  return _isFinalLoadingMore
                      ? const Padding(
                          padding: EdgeInsets.symmetric(vertical: 20),
                          child: Center(
                            child: CircularProgressIndicator(
                              color: AppTheme.accentGold,
                              strokeWidth: 2.5,
                            ),
                          ),
                        )
                      : const SizedBox(height: 20);
                }
                return _buildFinalReviewCard(
                  _finalList[index],
                  loc,
                  isDark,
                  colorScheme,
                );
              },
            ),
    );
  }

  Widget _buildFinalReviewCard(
    SupervisorFinalReviewItem item,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    final r = item.readiness;

    return Card(
      margin: const EdgeInsets.only(bottom: 16),
      elevation: 0,
      color: isDark ? AppTheme.darkBgCard : Colors.white,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(18),
        side: BorderSide(
          color: r.isReadyForCompletion
              ? AppTheme.accentGold
              : colorScheme.outlineVariant.withAlpha(50),
          width: r.isReadyForCompletion ? 1.5 : 1.0,
        ),
      ),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // Order Header
            Row(
              children: [
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                  decoration: BoxDecoration(
                    color: AppTheme.primary.withAlpha(isDark ? 50 : 25),
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Text(
                    '#${item.requestNumber}',
                    style: const TextStyle(
                      fontWeight: FontWeight.bold,
                      fontFamily: 'monospace',
                      color: AppTheme.primary,
                      fontSize: 13,
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                Text(
                  item.packageType.isNotEmpty ? item.packageType : 'عمرة إنابة',
                  style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
                ),
                const Spacer(),
                if (r.isAlreadyCompleted)
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                    decoration: BoxDecoration(
                      color: Colors.blue.withAlpha(30),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Text(
                      'مكتمل (#${item.certificateNumber ?? ''})',
                      style: const TextStyle(
                        fontSize: 11,
                        fontWeight: FontWeight.bold,
                        color: Colors.blue,
                      ),
                    ),
                  )
                else if (r.isReadyForCompletion)
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                    decoration: BoxDecoration(
                      color: AppTheme.accentGold.withAlpha(35),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Text(
                      loc.get('supervisor_ready_for_completion'),
                      style: const TextStyle(
                        fontSize: 11,
                        fontWeight: FontWeight.bold,
                        color: AppTheme.accentGold,
                      ),
                    ),
                  ),
              ],
            ),
            const SizedBox(height: 10),

            // Beneficiary & Performer info
            Row(
              children: [
                Expanded(
                  child: Text(
                    '${loc.get('beneficiary_name')}: ${item.beneficiaryName}',
                    style: const TextStyle(fontSize: 12.5),
                  ),
                ),
                Expanded(
                  child: Text(
                    '${loc.get('performer_name')}: ${item.performerName}',
                    style: const TextStyle(fontSize: 12.5),
                  ),
                ),
              ],
            ),
            const Divider(height: 20),

            // 4 Stages Checklist
            Text(
              loc.get('supervisor_canonical_stages_title'),
              style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 12.5),
            ),
            const SizedBox(height: 8),

            ...item.stages.map((stage) => _buildStageChecklistRow(stage, item.requestId, loc, isDark)),

            const SizedBox(height: 14),

            // Readiness or Blockers Banner
            if (r.isReadyForCompletion) ...[
              Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  gradient: LinearGradient(
                    colors: isDark
                        ? [const Color(0xFF0E4D34), const Color(0xFF07291B)]
                        : [const Color(0xFFF0FDF4), const Color(0xFFDCFCE7)],
                  ),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: AppTheme.primary.withAlpha(80)),
                ),
                child: Row(
                  children: [
                    const Icon(Icons.check_circle_rounded, color: AppTheme.accentGold, size: 24),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Text(
                        loc.get('supervisor_all_prerequisites_met'),
                        style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold),
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 12),
              ElevatedButton.icon(
                style: ElevatedButton.styleFrom(
                  backgroundColor: AppTheme.primary,
                  foregroundColor: Colors.white,
                  padding: const EdgeInsets.symmetric(vertical: 12),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                ),
                onPressed: _isFinalSubmitting
                    ? null
                    : () => _showFinalCompletionConfirmDialog(item),
                icon: const Icon(Icons.verified_rounded, color: AppTheme.accentGold),
                label: Text(
                  loc.get('supervisor_execute_final_completion'),
                  style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
                ),
              ),
            ] else if (r.blockers.isNotEmpty && !r.isAlreadyCompleted) ...[
              Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: Colors.amber.withAlpha(isDark ? 30 : 15),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: Colors.amber.withAlpha(80)),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        const Icon(Icons.warning_amber_rounded, color: Colors.amber, size: 20),
                        const SizedBox(width: 6),
                        Text(
                          loc.get('supervisor_completion_blockers_title'),
                          style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 12),
                        ),
                      ],
                    ),
                    const SizedBox(height: 6),
                    ...r.blockers.map((b) => Padding(
                          padding: const EdgeInsets.only(bottom: 2),
                          child: Row(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              const Text('• ', style: TextStyle(color: Colors.amber)),
                              Expanded(
                                child: Text(
                                  b,
                                  style: const TextStyle(fontSize: 11.5),
                                ),
                              ),
                            ],
                          ),
                        )),
                  ],
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  Widget _buildStageChecklistRow(
    SupervisorFinalStageItem stage,
    int requestId,
    AppLocalizations loc,
    bool isDark,
  ) {
    return Container(
      margin: const EdgeInsets.only(bottom: 6),
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF0F2E22) : const Color(0xFFF9FAFB),
        borderRadius: BorderRadius.circular(10),
      ),
      child: Row(
        children: [
          Icon(
            stage.isVerified
                ? Icons.check_circle_rounded
                : stage.isCompleted
                    ? Icons.pending_rounded
                    : Icons.radio_button_unchecked_rounded,
            size: 18,
            color: stage.isVerified
                ? const Color(0xFF16A34A)
                : stage.isCompleted
                    ? AppTheme.accentGold
                    : Colors.grey,
          ),
          const SizedBox(width: 8),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  '${stage.stepOrder}. ${stage.stepNameAr}',
                  style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 12),
                ),
                Text(
                  'الأدلة: ${stage.verifiedEvidences}/${stage.totalEvidences} معتمدة'
                  '${stage.pendingEvidences > 0 ? ' (${stage.pendingEvidences} معلق)' : ''}',
                  style: const TextStyle(fontSize: 10.5, color: Colors.grey),
                ),
              ],
            ),
          ),
          if (stage.isVerified)
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
              decoration: BoxDecoration(
                color: const Color(0xFF16A34A).withAlpha(25),
                borderRadius: BorderRadius.circular(6),
              ),
              child: Text(
                loc.get('supervisor_stage_verified_badge'),
                style: const TextStyle(fontSize: 10, color: Color(0xFF16A34A), fontWeight: FontWeight.bold),
              ),
            )
          else if (stage.canVerifyStage)
            ElevatedButton(
              style: ElevatedButton.styleFrom(
                backgroundColor: AppTheme.primary,
                foregroundColor: Colors.white,
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(6)),
                minimumSize: Size.zero,
                tapTargetSize: MaterialTapTargetSize.shrinkWrap,
              ),
              onPressed: () => _verifyStageStep(stage.stepProgressId, requestId, stage.stepId),
              child: Text(
                loc.get('supervisor_verify_stage_action'),
                style: const TextStyle(fontSize: 10.5),
              ),
            )
          else
            Text(
              stage.isCompleted ? 'بانتظار تدقيق الأدلة' : 'قيد التنفيذ',
              style: const TextStyle(fontSize: 10.5, color: Colors.grey),
            ),
        ],
      ),
    );
  }

  // ===========================================================================
  // SECTION 2: DECISION HISTORY UI
  // ===========================================================================
  Widget _buildDecisionHistorySection(
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    if (_isHistoryLoading) {
      return const Center(
        child: CircularProgressIndicator(color: AppTheme.accentGold),
      );
    }

    if (_historyError != null && _historyList.isEmpty) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(Icons.error_outline_rounded, color: Colors.red, size: 48),
              const SizedBox(height: 12),
              Text(
                _historyError!,
                textAlign: TextAlign.center,
                style: const TextStyle(fontSize: 14),
              ),
              const SizedBox(height: 16),
              ElevatedButton.icon(
                style: ElevatedButton.styleFrom(
                  backgroundColor: AppTheme.primary,
                  foregroundColor: Colors.white,
                ),
                onPressed: () => _loadHistory(page: 1, resetList: true),
                icon: const Icon(Icons.refresh_rounded, size: 18),
                label: Text(loc.get('retry')),
              ),
            ],
          ),
        ),
      );
    }

    return RefreshIndicator(
      color: AppTheme.accentGold,
      onRefresh: () => _loadHistory(page: 1, resetList: true),
      child: _historyList.isEmpty
          ? Center(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Icon(
                    Icons.history_rounded,
                    size: 56,
                    color: isDark ? Colors.white24 : Colors.grey.shade300,
                  ),
                  const SizedBox(height: 12),
                  Text(
                    loc.get('supervisor_no_recent_activity'),
                    style: TextStyle(
                      fontSize: 14,
                      color: isDark ? Colors.white60 : Colors.black54,
                    ),
                  ),
                ],
              ),
            )
          : ListView.builder(
              controller: _historyScrollController,
              padding: const EdgeInsets.all(16),
              itemCount: _historyList.length + (_historyHasMore ? 1 : 0),
              itemBuilder: (context, index) {
                if (index == _historyList.length) {
                  return _isHistoryLoadingMore
                      ? const Padding(
                          padding: EdgeInsets.symmetric(vertical: 16),
                          child: Center(
                            child: CircularProgressIndicator(
                              color: AppTheme.accentGold,
                              strokeWidth: 2.5,
                            ),
                          ),
                        )
                      : const SizedBox(height: 20);
                }
                return _buildHistoryItemCard(
                  _historyList[index],
                  loc,
                  isDark,
                  colorScheme,
                );
              },
            ),
    );
  }

  Widget _buildHistoryItemCard(
    SupervisorReviewHistoryItem item,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    Color badgeColor;
    String actionLabel;
    IconData actionIcon;

    switch (item.actionType) {
      case 'verify_evidence':
        badgeColor = const Color(0xFF16A34A);
        actionLabel = loc.get('supervisor_history_verify_evidence');
        actionIcon = Icons.check_circle_outline_rounded;
        break;
      case 'reject_evidence':
        badgeColor = const Color(0xFFDC2626);
        actionLabel = loc.get('supervisor_history_reject_evidence');
        actionIcon = Icons.cancel_outlined;
        break;
      case 'verify_step':
        badgeColor = const Color(0xFF0284C7);
        actionLabel = loc.get('supervisor_history_verify_step');
        actionIcon = Icons.task_alt_rounded;
        break;
      case 'final_completion':
      case 'approve_completion':
        badgeColor = AppTheme.accentGold;
        actionLabel = loc.get('supervisor_history_final_completion');
        actionIcon = Icons.verified_rounded;
        break;
      default:
        badgeColor = Colors.grey;
        actionLabel = item.actionType;
        actionIcon = Icons.history_rounded;
        break;
    }

    final notes = item.details['notes']?.toString() ??
        item.details['rejection_reason']?.toString() ??
        '';

    return Card(
      margin: const EdgeInsets.only(bottom: 10),
      elevation: 0,
      color: isDark ? AppTheme.darkBgCard : Colors.white,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(14),
        side: BorderSide(color: colorScheme.outlineVariant.withAlpha(50)),
      ),
      child: Padding(
        padding: const EdgeInsets.all(12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                    color: badgeColor.withAlpha(25),
                    borderRadius: BorderRadius.circular(6),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(actionIcon, size: 14, color: badgeColor),
                      const SizedBox(width: 4),
                      Text(
                        actionLabel,
                        style: TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.bold,
                          color: badgeColor,
                        ),
                      ),
                    ],
                  ),
                ),
                const Spacer(),
                Text(
                  item.createdAt,
                  style: TextStyle(fontSize: 10.5, color: Colors.grey.shade500),
                ),
              ],
            ),
            const SizedBox(height: 8),
            Row(
              children: [
                Text(
                  '${loc.get('supervisor_title')}: ${item.actorName}',
                  style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600),
                ),
                const Spacer(),
                Text(
                  '#${item.targetEntity}-${item.targetId}',
                  style: TextStyle(
                    fontSize: 11,
                    fontFamily: 'monospace',
                    color: Colors.grey.shade600,
                  ),
                ),
              ],
            ),
            if (notes.isNotEmpty) ...[
              const SizedBox(height: 6),
              Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: isDark ? const Color(0xFF13201B) : const Color(0xFFF9FAFB),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Text(
                  notes,
                  style: const TextStyle(fontSize: 11.5),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  // ===========================================================================
  // HELPERS
  // ===========================================================================
  Color _getStageColor(int stepOrder) {
    switch (stepOrder) {
      case 1:
        return AppTheme.primary;
      case 2:
        return const Color(0xFFD97706);
      case 3:
        return const Color(0xFF0284C7);
      case 4:
      default:
        return const Color(0xFF7C3AED);
    }
  }

  IconData _getFileTypeIcon(String fileType) {
    switch (fileType.toLowerCase()) {
      case 'video':
        return Icons.videocam_rounded;
      case 'audio':
        return Icons.mic_rounded;
      case 'location':
        return Icons.location_on_rounded;
      case 'image':
      default:
        return Icons.image_rounded;
    }
  }

  String _getFileTypeLabel(AppLocalizations loc, String fileType) {
    switch (fileType.toLowerCase()) {
      case 'video':
        return loc.get('supervisor_type_video');
      case 'audio':
        return loc.get('supervisor_type_audio');
      case 'location':
        return loc.get('supervisor_type_location');
      case 'image':
      default:
        return loc.get('supervisor_type_image');
    }
  }
}
