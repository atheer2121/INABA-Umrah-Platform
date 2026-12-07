import 'dart:developer' as developer;
import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../core/errors/exceptions.dart';
import '../models/performer_evidence_model.dart';
import '../services/performer_service.dart';
import '../utils/evidence_picker_helper.dart';
import 'performer_evidence_preview.dart';
import 'performer_execution_waiting_card.dart';
import 'performer_replace_evidence_sheet.dart';

/// Production-Grade Performer Evidence Tab (Tab 3: الأدلة)
/// 
/// Complete server-authoritative evidence workspace allowing an approved Performer
/// to securely capture, select, upload, inspect, and manage ritual evidence
/// across all four canonical Umrah stages (Ihram, Tawaf, Sa'i, Halq/Taqsir).
class PerformerEvidenceTab extends StatefulWidget {
  final ValueChanged<int>? onNavigateToTab;
  final int? initialAssignmentId;
  final int? initialStepOrder;

  const PerformerEvidenceTab({
    super.key,
    this.onNavigateToTab,
    this.initialAssignmentId,
    this.initialStepOrder,
  });

  @override
  State<PerformerEvidenceTab> createState() => _PerformerEvidenceTabState();
}

class _PerformerEvidenceTabState extends State<PerformerEvidenceTab> {
  final PerformerService _performerService = PerformerService();
  final TextEditingController _captionController = TextEditingController();

  // State Management
  bool _isLoading = true;
  bool _isUploading = false;
  String? _errorMessage;
  PerformerEvidenceBundleModel? _bundle;

  // Active Context & Filter State
  int _selectedAssignmentId = 0;
  int _selectedStepOrder = 0; // 0 = All Stages, 1..4 = Canonical Stages
  final String _selectedStatus = ''; // '' = All, 'pending', 'verified', 'rejected'
  final String _searchQuery = '';

  // Local Media Selection State (Upload Workspace)
  SelectedEvidenceFile? _pickedMedia;
  int _uploadTargetStepOrder = 1; // Stage context for new upload

  @override
  void initState() {
    super.initState();
    _selectedAssignmentId = widget.initialAssignmentId ?? 0;
    _selectedStepOrder = widget.initialStepOrder ?? 0;
    _uploadTargetStepOrder = (_selectedStepOrder >= 1 && _selectedStepOrder <= 4)
        ? _selectedStepOrder
        : 1;
    _fetchEvidenceBundle();
  }

  @override
  void didUpdateWidget(covariant PerformerEvidenceTab oldWidget) {
    super.didUpdateWidget(oldWidget);
    bool shouldReload = false;
    if (widget.initialAssignmentId != null &&
        widget.initialAssignmentId != _selectedAssignmentId) {
      _selectedAssignmentId = widget.initialAssignmentId!;
      shouldReload = true;
    }
    if (widget.initialStepOrder != null &&
        widget.initialStepOrder != _selectedStepOrder) {
      _selectedStepOrder = widget.initialStepOrder!;
      _uploadTargetStepOrder = (_selectedStepOrder >= 1 && _selectedStepOrder <= 4)
          ? _selectedStepOrder
          : 1;
      shouldReload = true;
    }
    if (shouldReload) {
      _fetchEvidenceBundle();
    }
  }

  @override
  void dispose() {
    _captionController.dispose();
    super.dispose();
  }

  /// Authoritative data fetch from backend REST API
  Future<void> _fetchEvidenceBundle() async {
    if (!mounted) return;
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final bundle = await _performerService.getEvidenceCenterData(
        assignmentId: _selectedAssignmentId > 0 ? _selectedAssignmentId : null,
        stepOrder: _selectedStepOrder > 0 ? _selectedStepOrder : null,
        status: _selectedStatus.isNotEmpty ? _selectedStatus : null,
        query: _searchQuery.isNotEmpty ? _searchQuery : null,
      );

      if (mounted) {
        setState(() {
          _bundle = bundle;
          _isLoading = false;

          // If no specific assignment was selected yet, default to the first available if present
          if (_selectedAssignmentId <= 0 && bundle.assignments.isNotEmpty) {
            _selectedAssignmentId = bundle.assignments.first.assignmentId;
          }
        });
      }
    } on ApiException catch (e) {
      if (mounted) {
        setState(() {
          _isLoading = false;
          _errorMessage = e.message;
        });
      }
    } catch (e) {
      developer.log('Evidence bundle fetch error: $e', name: 'PerformerEvidenceTab');
      if (mounted) {
        setState(() {
          _isLoading = false;
          _errorMessage = e.toString().replaceAll('Exception:', '').trim();
        });
      }
    }
  }

  /// Launch media source picker directly based on selection:
  /// - Camera -> directly opens Camera capture
  /// - Gallery -> directly opens photo/image picker
  Future<void> _pickMediaForUpload({required bool fromCamera}) async {
    SelectedEvidenceFile? picked;
    try {
      picked = await EvidencePickerHelper.pickFromPlatform(
        fromCamera: fromCamera,
        mediaCategory: 'image',
      );
    } catch (e) {
      developer.log('pickFromPlatform error: $e');
    }

    if (picked != null && mounted) {
      setState(() {
        _pickedMedia = picked;
      });
    }
  }

  /// Launch media source picker sheet (Camera, Gallery, Video, Audio) for more options
  Future<void> _showMediaSourceSheet() async {
    final picked = await EvidencePickerHelper.showMediaSourceSheet(
      context: context,
      stepOrder: _uploadTargetStepOrder,
    );

    if (picked != null && mounted) {
      setState(() {
        _pickedMedia = picked;
      });
    }
  }

  /// Clear the currently selected upload media buffer
  void _clearSelectedMedia() {
    setState(() {
      _pickedMedia = null;
    });
  }

  /// Execute authenticated upload against backend REST API
  Future<void> _submitUpload() async {
    final loc = AppLocalizations.of(context);

    if (_selectedAssignmentId <= 0) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(loc.get('perf_select_assignment_hint')),
          backgroundColor: Colors.orange.shade800,
        ),
      );
      return;
    }

    // Strict Date-Gating guard: check if selected assignment is locked
    final currentAsg = _bundle?.assignments.cast<PerformerEvidenceAssignmentItemModel?>().firstWhere(
      (a) => a?.assignmentId == _selectedAssignmentId,
      orElse: () => _bundle?.assignments.isNotEmpty == true ? _bundle!.assignments.first : null,
    );
    if (currentAsg != null && !currentAsg.isExecutionUnlocked) {
      final msg = currentAsg.approvedExecutionDate != null
          ? loc.get('perf_err_execution_date_not_reached').replaceAll(':date', currentAsg.approvedExecutionDate!)
          : loc.get('perf_err_awaiting_admin_date_confirmation');
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(msg),
          backgroundColor: Colors.amber.shade900,
        ),
      );
      return;
    }

    if (_pickedMedia == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(loc.get('perf_err_no_file_selected')),
          backgroundColor: Colors.orange.shade800,
        ),
      );
      return;
    }

    setState(() {
      _isUploading = true;
    });

    try {
      final response = await _performerService.uploadEvidence(
        assignmentId: _selectedAssignmentId,
        stepOrder: _uploadTargetStepOrder,
        fileBytes: _pickedMedia!.bytes,
        fileName: _pickedMedia!.fileName,
        mimeType: _pickedMedia!.mimeType,
        caption: _captionController.text.trim(),
        capturedAt: _pickedMedia!.capturedAt.toIso8601String(),
      );

      if (mounted) {
        if (response['success'] == true) {
          _captionController.clear();
          _clearSelectedMedia();

          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(loc.get('perf_evidence_upload_success')),
              backgroundColor: const Color(0xFF0E4D34),
            ),
          );

          // Refresh fresh authoritative data from server
          await _fetchEvidenceBundle();
        } else {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(response['message'] ?? loc.get('perf_evidence_upload_failed')),
              backgroundColor: Theme.of(context).colorScheme.error,
            ),
          );
        }
      }
    } catch (e) {
      if (mounted) {
        final errorMsg = e is ApiException ? e.message : e.toString().replaceAll('Exception:', '').trim();
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(errorMsg),
            backgroundColor: Theme.of(context).colorScheme.error,
          ),
        );
      }
    } finally {
      if (mounted) {
        setState(() {
          _isUploading = false;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;
    final isDark = theme.brightness == Brightness.dark;

    return RefreshIndicator(
      onRefresh: _fetchEvidenceBundle,
      color: const Color(0xFF0E4D34),
      child: _isLoading
          ? _buildLoadingState(colorScheme)
          : _errorMessage != null
              ? _buildErrorState(loc, colorScheme)
              : _buildContent(loc, theme, colorScheme, isDark),
    );
  }

  Widget _buildLoadingState(ColorScheme colorScheme) {
    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          SizedBox(
            width: 38,
            height: 38,
            child: CircularProgressIndicator(
              strokeWidth: 3,
              valueColor: AlwaysStoppedAnimation<Color>(colorScheme.primary),
            ),
          ),
          const SizedBox(height: 16),
          Text(
            'جاري تحميل ملفات وأدلة التوثيق...',
            style: TextStyle(
              fontSize: 13,
              fontWeight: FontWeight.w600,
              color: colorScheme.onSurfaceVariant,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildErrorState(AppLocalizations loc, ColorScheme colorScheme) {
    return Center(
      child: SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: Colors.red.withValues(alpha: 0.1),
                shape: BoxShape.circle,
              ),
              child: const Icon(Icons.cloud_off_rounded, size: 48, color: Colors.red),
            ),
            const SizedBox(height: 16),
            Text(
              loc.isAr ? 'تعذر الاتصال بمركز الأدلة' : 'Failed to connect to Evidence Center',
              style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 8),
            Text(
              _errorMessage ?? '',
              style: TextStyle(fontSize: 12.5, color: colorScheme.onSurfaceVariant),
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: 20),
            ElevatedButton.icon(
              onPressed: _fetchEvidenceBundle,
              icon: const Icon(Icons.refresh_rounded, size: 18),
              label: Text(loc.isAr ? 'إعادة المحاولة' : 'Retry'),
              style: ElevatedButton.styleFrom(
                backgroundColor: const Color(0xFF0E4D34),
                foregroundColor: Colors.white,
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildContent(
    AppLocalizations loc,
    ThemeData theme,
    ColorScheme colorScheme,
    bool isDark,
  ) {
    final bundle = _bundle ?? const PerformerEvidenceBundleModel.empty();

    return SingleChildScrollView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 32),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          // 1. Hero & Real Aggregate Counters
          _buildHeroStatsCard(bundle.stats, loc, isDark),
          const SizedBox(height: 14),

          // 2. Compact Assignment Selector
          _buildAssignmentSelector(bundle.assignments, loc, colorScheme, isDark),
          const SizedBox(height: 14),

          // 3. Four Canonical Ritual Stage Filter Bar
          _buildStageFilterBar(loc, colorScheme, isDark),
          const SizedBox(height: 14),

          // 4. Premium Upload Workspace Panel
          _buildUploadWorkspace(loc, colorScheme, isDark),
          const SizedBox(height: 20),

          // 5. Evidence Gallery Header
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Row(
                children: [
                  const Icon(Icons.photo_library_outlined, size: 18, color: Color(0xFF0E4D34)),
                  const SizedBox(width: 6),
                  Text(
                    loc.get('perf_evidence_list_title'),
                    style: TextStyle(
                      fontSize: 15,
                      fontWeight: FontWeight.bold,
                      color: colorScheme.onSurface,
                    ),
                  ),
                ],
              ),
              if (bundle.items.isNotEmpty)
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                    color: const Color(0xFF0E4D34).withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Text(
                    '${bundle.items.length} ${loc.get('perf_evidences_count')}',
                    style: const TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.bold,
                      color: Color(0xFF0E4D34),
                    ),
                  ),
                ),
            ],
          ),
          const SizedBox(height: 10),

          // 6. Evidence Gallery List or Empty State
          if (bundle.items.isEmpty)
            _buildEmptyGalleryState(loc, colorScheme, isDark)
          else
            ListView.separated(
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              itemCount: bundle.items.length,
              separatorBuilder: (_, _) => const SizedBox(height: 12),
              itemBuilder: (ctx, index) {
                final item = bundle.items[index];
                return _buildEvidenceCard(item, loc, colorScheme, isDark);
              },
            ),
        ],
      ),
    );
  }

  /// 1. Hero & Real Aggregate Statistics Card
  Widget _buildHeroStatsCard(
    PerformerEvidenceStatsModel stats,
    AppLocalizations loc,
    bool isDark,
  ) {
    return Container(
      decoration: BoxDecoration(
        gradient: LinearGradient(
          begin: Alignment.topRight,
          end: Alignment.bottomLeft,
          colors: isDark
              ? [const Color(0xFF07291B), const Color(0xFF0A3A27)]
              : [const Color(0xFF0E4D34), const Color(0xFF136142)],
        ),
        borderRadius: BorderRadius.circular(18),
        boxShadow: [
          BoxShadow(
            color: const Color(0xFF0E4D34).withValues(alpha: 0.22),
            blurRadius: 16,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      padding: const EdgeInsets.all(18),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          // Title & Icon Row
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      loc.get('perf_evidence_center_title'),
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: 16,
                        fontWeight: FontWeight.bold,
                        letterSpacing: -0.2,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      loc.get('perf_evidence_center_desc'),
                      style: const TextStyle(
                        color: Colors.white70,
                        fontSize: 11.5,
                        height: 1.4,
                      ),
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 12),
              Container(
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  color: const Color(0xFFD4AF37).withValues(alpha: 0.2),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: const Color(0xFFD4AF37).withValues(alpha: 0.4)),
                ),
                child: const Icon(Icons.shield_outlined, color: Color(0xFFD4AF37), size: 24),
              ),
            ],
          ),
          const SizedBox(height: 16),

          // Total Evidences Banner
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
            decoration: BoxDecoration(
              color: Colors.white.withValues(alpha: 0.1),
              borderRadius: BorderRadius.circular(12),
            ),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Row(
                  children: [
                    const Icon(Icons.collections_bookmark_rounded, size: 16, color: Color(0xFFD4AF37)),
                    const SizedBox(width: 8),
                    Text(
                      loc.get('perf_stat_total_evidences'),
                      style: const TextStyle(color: Colors.white, fontSize: 13, fontWeight: FontWeight.w600),
                    ),
                  ],
                ),
                Text(
                  '${stats.total}',
                  style: const TextStyle(
                    color: Color(0xFFD4AF37),
                    fontSize: 18,
                    fontWeight: FontWeight.bold,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 10),

          // Sub Stats Row (Pending, Verified, Rejected)
          Row(
            children: [
              // Pending
              Expanded(
                child: _buildSubStatPill(
                  label: loc.get('perf_stat_pending_review'),
                  count: stats.pending,
                  icon: Icons.hourglass_top_rounded,
                  color: const Color(0xFFF59E0B),
                  bgColor: Colors.white.withValues(alpha: 0.08),
                ),
              ),
              const SizedBox(width: 8),

              // Verified
              Expanded(
                child: _buildSubStatPill(
                  label: loc.get('perf_stat_accepted'),
                  count: stats.verified,
                  icon: Icons.check_circle_outline_rounded,
                  color: const Color(0xFF10B981),
                  bgColor: Colors.white.withValues(alpha: 0.08),
                ),
              ),
              const SizedBox(width: 8),

              // Rejected
              Expanded(
                child: _buildSubStatPill(
                  label: loc.get('perf_stat_rejected'),
                  count: stats.rejected,
                  icon: Icons.cancel_outlined,
                  color: const Color(0xFFEF4444),
                  bgColor: Colors.white.withValues(alpha: 0.08),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildSubStatPill({
    required String label,
    required int count,
    required IconData icon,
    required Color color,
    required Color bgColor,
  }) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 8),
      decoration: BoxDecoration(
        color: bgColor,
        borderRadius: BorderRadius.circular(10),
      ),
      child: Column(
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(icon, size: 12, color: color),
              const SizedBox(width: 4),
              Flexible(
                child: Text(
                  label,
                  style: TextStyle(color: color, fontSize: 10.5, fontWeight: FontWeight.bold),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
            ],
          ),
          const SizedBox(height: 2),
          Text(
            '$count',
            style: const TextStyle(
              color: Colors.white,
              fontSize: 15,
              fontWeight: FontWeight.bold,
            ),
          ),
        ],
      ),
    );
  }

  /// 2. Compact Assignment Selector
  Widget _buildAssignmentSelector(
    List<PerformerEvidenceAssignmentItemModel> assignments,
    AppLocalizations loc,
    ColorScheme colorScheme,
    bool isDark,
  ) {
    if (assignments.isEmpty) {
      return Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: isDark ? const Color(0xFF14241C) : const Color(0xFFF9FAFB),
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: colorScheme.outlineVariant.withValues(alpha: 0.4)),
        ),
        child: Row(
          children: [
            const Icon(Icons.info_outline_rounded, size: 18, color: Colors.grey),
            const SizedBox(width: 8),
            Expanded(
              child: Text(
                loc.isAr
                    ? 'لا توجد إسنادات نشطة حالياً مخصصة لرفع الأدلة'
                    : 'No active assignments eligible for evidence upload',
                style: TextStyle(fontSize: 12, color: colorScheme.onSurfaceVariant),
              ),
            ),
          ],
        ),
      );
    }

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 6),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF14241C) : Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: colorScheme.outlineVariant.withValues(alpha: 0.4)),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.03),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: DropdownButtonHideUnderline(
        child: DropdownButton<int>(
          isExpanded: true,
          value: _selectedAssignmentId > 0 &&
                  assignments.any((a) => a.assignmentId == _selectedAssignmentId)
              ? _selectedAssignmentId
              : assignments.first.assignmentId,
          icon: const Icon(Icons.keyboard_arrow_down_rounded, color: Color(0xFF0E4D34)),
          items: assignments.map((asg) {
            return DropdownMenuItem<int>(
              value: asg.assignmentId,
              child: Row(
                children: [
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                    decoration: BoxDecoration(
                      color: const Color(0xFF0E4D34).withValues(alpha: 0.1),
                      borderRadius: BorderRadius.circular(6),
                    ),
                    child: Text(
                      asg.requestNumber,
                      style: const TextStyle(
                        fontSize: 11,
                        fontWeight: FontWeight.bold,
                        color: Color(0xFF0E4D34),
                      ),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      asg.beneficiaryName,
                      style: TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w600,
                        color: colorScheme.onSurface,
                      ),
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                ],
              ),
            );
          }).toList(),
          onChanged: (newId) {
            if (newId != null && newId != _selectedAssignmentId) {
              setState(() {
                _selectedAssignmentId = newId;
              });
              _fetchEvidenceBundle();
            }
          },
        ),
      ),
    );
  }

  /// 3. Canonical Ritual Stage Filter Chips
  Widget _buildStageFilterBar(
    AppLocalizations loc,
    ColorScheme colorScheme,
    bool isDark,
  ) {
    final stages = [
      {'order': 0, 'name': loc.get('perf_filter_all_stages')},
      {'order': 1, 'name': loc.get('perf_evidence_stage_ihram')},
      {'order': 2, 'name': loc.get('perf_evidence_stage_tawaf')},
      {'order': 3, 'name': loc.get('perf_evidence_stage_sai')},
      {'order': 4, 'name': loc.get('perf_evidence_stage_halq')},
    ];

    return SizedBox(
      height: 38,
      child: ListView.separated(
        scrollDirection: Axis.horizontal,
        itemCount: stages.length,
        separatorBuilder: (_, _) => const SizedBox(width: 8),
        itemBuilder: (ctx, idx) {
          final s = stages[idx];
          final order = s['order'] as int;
          final isSelected = _selectedStepOrder == order;

          return ChoiceChip(
            label: Text(
              order == 0 ? s['name'] as String : '$order. ${s['name']}',
              style: TextStyle(
                fontSize: 11.5,
                fontWeight: isSelected ? FontWeight.bold : FontWeight.w500,
                color: isSelected ? Colors.white : colorScheme.onSurface,
              ),
            ),
            selected: isSelected,
            selectedColor: const Color(0xFF0E4D34),
            backgroundColor: isDark ? const Color(0xFF14241C) : const Color(0xFFF3F4F6),
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
            side: BorderSide(
              color: isSelected
                  ? const Color(0xFF0E4D34)
                  : colorScheme.outlineVariant.withValues(alpha: 0.4),
            ),
            showCheckmark: false,
            onSelected: (selected) {
              if (selected) {
                setState(() {
                  _selectedStepOrder = order;
                  if (order >= 1 && order <= 4) {
                    _uploadTargetStepOrder = order;
                  }
                });
                _fetchEvidenceBundle();
              }
            },
          );
        },
      ),
    );
  }

  /// 4. Premium Upload Workspace Panel
  Widget _buildUploadWorkspace(
    AppLocalizations loc,
    ColorScheme colorScheme,
    bool isDark,
  ) {
    // Check if the target assignment is date-locked
    final currentAsg = _bundle?.assignments.cast<PerformerEvidenceAssignmentItemModel?>().firstWhere(
      (a) => a?.assignmentId == _selectedAssignmentId,
      orElse: () => _bundle?.assignments.isNotEmpty == true ? _bundle!.assignments.first : null,
    );
    final isLocked = currentAsg != null && !currentAsg.isExecutionUnlocked;

    if (isLocked) {
      return Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          PerformerExecutionWaitingCard(
            approvedExecutionDate: currentAsg.approvedExecutionDate,
            daysRemaining: currentAsg.daysRemaining,
            executionWaitingReason: currentAsg.executionWaitingReason,
            margin: const EdgeInsets.only(bottom: 16),
          ),
        ],
      );
    }

    final targetStageName = _uploadTargetStepOrder == 1
        ? loc.get('perf_evidence_stage_ihram')
        : _uploadTargetStepOrder == 2
            ? loc.get('perf_evidence_stage_tawaf')
            : _uploadTargetStepOrder == 3
                ? loc.get('perf_evidence_stage_sai')
                : loc.get('perf_evidence_stage_halq');

    return Container(
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF14241C) : Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: colorScheme.outlineVariant.withValues(alpha: 0.4)),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.03),
            blurRadius: 10,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          // Header: Upload Workspace with Active Stage Selector
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Row(
                children: [
                  Container(
                    padding: const EdgeInsets.all(7),
                    decoration: BoxDecoration(
                      color: const Color(0xFF0E4D34).withValues(alpha: 0.1),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: const Icon(Icons.add_a_photo_rounded, size: 16, color: Color(0xFF0E4D34)),
                  ),
                  const SizedBox(width: 8),
                  Text(
                    loc.get('perf_evidence_upload_title'),
                    style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14),
                  ),
                ],
              ),
              // Target Stage Badge / Selector
              PopupMenuButton<int>(
                initialValue: _uploadTargetStepOrder,
                tooltip: loc.get('perf_select_stage_hint'),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                  decoration: BoxDecoration(
                    color: const Color(0xFFD4AF37).withValues(alpha: 0.15),
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: const Color(0xFFD4AF37).withValues(alpha: 0.4)),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Text(
                        '$_uploadTargetStepOrder. $targetStageName',
                        style: const TextStyle(
                          fontSize: 11.5,
                          fontWeight: FontWeight.bold,
                          color: Color(0xFF9E7C10),
                        ),
                      ),
                      const SizedBox(width: 4),
                      const Icon(Icons.arrow_drop_down, size: 16, color: Color(0xFF9E7C10)),
                    ],
                  ),
                ),
                onSelected: (order) {
                  setState(() {
                    _uploadTargetStepOrder = order;
                  });
                },
                itemBuilder: (ctx) => [
                  PopupMenuItem(value: 1, child: Text('1. ${loc.get('perf_evidence_stage_ihram')}')),
                  PopupMenuItem(value: 2, child: Text('2. ${loc.get('perf_evidence_stage_tawaf')}')),
                  PopupMenuItem(value: 3, child: Text('3. ${loc.get('perf_evidence_stage_sai')}')),
                  PopupMenuItem(value: 4, child: Text('4. ${loc.get('perf_evidence_stage_halq')}')),
                ],
              ),
            ],
          ),
          const SizedBox(height: 12),

          // File Pick Action Buttons or Media Preview
          if (_pickedMedia == null) ...[
            Row(
              children: [
                // Camera Capture Action
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: _isUploading ? null : () => _pickMediaForUpload(fromCamera: true),
                    icon: const Icon(Icons.camera_alt_outlined, size: 18),
                    label: Text(loc.get('perf_evidence_camera'), style: const TextStyle(fontSize: 12)),
                    style: OutlinedButton.styleFrom(
                      foregroundColor: const Color(0xFF0E4D34),
                      side: const BorderSide(color: Color(0xFF0E4D34)),
                      padding: const EdgeInsets.symmetric(vertical: 11),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    ),
                  ),
                ),
                const SizedBox(width: 10),

                // Gallery / File Library Action
                Expanded(
                  child: ElevatedButton.icon(
                    onPressed: _isUploading ? null : () => _pickMediaForUpload(fromCamera: false),
                    icon: const Icon(Icons.photo_library_outlined, size: 18),
                    label: Text(loc.get('perf_evidence_gallery'), style: const TextStyle(fontSize: 12)),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF0E4D34),
                      foregroundColor: Colors.white,
                      elevation: 0,
                      padding: const EdgeInsets.symmetric(vertical: 11),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 6),
            Align(
              alignment: Alignment.center,
              child: TextButton.icon(
                onPressed: _isUploading ? null : _showMediaSourceSheet,
                icon: const Icon(Icons.more_horiz_rounded, size: 16),
                label: Text(
                  loc.isAr ? 'خيارات وسائط إضافية (فيديو، صوت)' : 'More Media Options (Video, Audio)',
                  style: TextStyle(fontSize: 11.5, color: colorScheme.secondary),
                ),
              ),
            ),
          ] else
            // Selected File Preview Card
            Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: const Color(0xFF0E4D34).withValues(alpha: 0.08),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: const Color(0xFF0E4D34).withValues(alpha: 0.25)),
              ),
              child: Row(
                children: [
                  ClipRRect(
                    borderRadius: BorderRadius.circular(8),
                    child: Container(
                      width: 48,
                      height: 48,
                      color: const Color(0xFF0E4D34).withValues(alpha: 0.15),
                      child: _pickedMedia!.isImage
                          ? Image.memory(_pickedMedia!.uint8Bytes, fit: BoxFit.cover)
                          : Icon(
                              _pickedMedia!.isVideo
                                  ? Icons.videocam_rounded
                                  : Icons.mic_rounded,
                              color: const Color(0xFF0E4D34),
                            ),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          _pickedMedia!.fileName,
                          style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 12.5),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                        const SizedBox(height: 2),
                        Text(
                          '${_pickedMedia!.formattedSize} • ${_pickedMedia!.fileType.toUpperCase()}',
                          style: TextStyle(fontSize: 11, color: colorScheme.onSurfaceVariant),
                        ),
                      ],
                    ),
                  ),
                  IconButton(
                    icon: const Icon(Icons.close_rounded, size: 18, color: Colors.grey),
                    tooltip: loc.get('perf_clear_selection'),
                    onPressed: _isUploading ? null : _clearSelectedMedia,
                  ),
                ],
              ),
            ),

          const SizedBox(height: 6),
          // Supported specs hint
          Text(
            loc.get('perf_evidence_file_specs'),
            style: TextStyle(fontSize: 10.5, color: colorScheme.onSurfaceVariant.withValues(alpha: 0.7)),
            textAlign: TextAlign.center,
          ),
          const SizedBox(height: 10),

          // Optional Description / Supplication Notes
          TextField(
            controller: _captionController,
            enabled: !_isUploading,
            decoration: InputDecoration(
              hintText: loc.get('perf_evidence_notes_hint'),
              hintStyle: const TextStyle(fontSize: 12),
              border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
              contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
            ),
            maxLines: 1,
          ),

          // Upload Action Button (Enabled only if file is picked)
          if (_pickedMedia != null) ...[
            const SizedBox(height: 12),
            ElevatedButton(
              onPressed: _isUploading ? null : _submitUpload,
              style: ElevatedButton.styleFrom(
                backgroundColor: const Color(0xFF0E4D34),
                foregroundColor: Colors.white,
                padding: const EdgeInsets.symmetric(vertical: 13),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                elevation: 0,
              ),
              child: _isUploading
                  ? const SizedBox(
                      width: 20,
                      height: 20,
                      child: CircularProgressIndicator(
                        strokeWidth: 2.2,
                        valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                      ),
                    )
                  : Row(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        const Icon(Icons.cloud_upload_rounded, size: 18),
                        const SizedBox(width: 8),
                        Text(
                          loc.get('perf_evidence_upload_action'),
                          style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13.5),
                        ),
                      ],
                    ),
            ),
          ],
        ],
      ),
    );
  }

  /// 5. Individual Saved Evidence Card
  Widget _buildEvidenceCard(
    PerformerEvidenceItemModel item,
    AppLocalizations loc,
    ColorScheme colorScheme,
    bool isDark,
  ) {
    final stageName = loc.isAr ? item.stepNameAr : item.stepNameEn;

    return Container(
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF14241C) : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: item.isRejected
              ? const Color(0xFFFCA5A5)
              : colorScheme.outlineVariant.withValues(alpha: 0.35),
          width: item.isRejected ? 1.4 : 0.8,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.03),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      padding: const EdgeInsets.all(14),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          // Row 1: Header (Stage + Status Badge)
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Row(
                children: [
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                    decoration: BoxDecoration(
                      color: const Color(0xFF0E4D34).withValues(alpha: 0.1),
                      borderRadius: BorderRadius.circular(6),
                    ),
                    child: Text(
                      '${item.stepOrder}. $stageName',
                      style: const TextStyle(
                        fontSize: 11.5,
                        fontWeight: FontWeight.bold,
                        color: Color(0xFF0E4D34),
                      ),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Text(
                    item.requestNumber,
                    style: TextStyle(
                      fontSize: 11,
                      color: colorScheme.onSurfaceVariant,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ],
              ),
              _buildStatusBadge(item, loc),
            ],
          ),
          const SizedBox(height: 10),

          // Row 2: Protected Media Preview
          PerformerEvidencePreview(
            item: item,
            height: 150,
          ),
          const SizedBox(height: 10),

          // Row 3: Caption / Description
          if (item.caption != null && item.caption!.isNotEmpty) ...[
            Text(
              item.caption!,
              style: TextStyle(
                fontSize: 12.5,
                fontWeight: FontWeight.w600,
                color: colorScheme.onSurface,
              ),
            ),
            const SizedBox(height: 4),
          ],

          // Row 4: Meta Information (Beneficiary + Uploaded timestamp)
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Expanded(
                child: Text(
                  item.beneficiaryName,
                  style: TextStyle(fontSize: 11, color: colorScheme.onSurfaceVariant),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
              if (item.uploadedAt != null)
                Text(
                  item.uploadedAt!,
                  style: TextStyle(fontSize: 10.5, color: colorScheme.onSurfaceVariant),
                ),
            ],
          ),

          // Rejection Reason Callout & Replace Action
          if (item.isRejected) ...[
            const SizedBox(height: 10),
            Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: const Color(0xFFFEF2F2),
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: const Color(0xFFFCA5A5)),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Row(
                    children: [
                      const Icon(Icons.error_outline_rounded, size: 15, color: Color(0xFFDC2626)),
                      const SizedBox(width: 6),
                      Text(
                        '${loc.get('perf_evidence_rejection_reason')}:',
                        style: const TextStyle(
                          fontSize: 11.5,
                          fontWeight: FontWeight.bold,
                          color: Color(0xFF991B1B),
                        ),
                      ),
                    ],
                  ),
                  if (item.rejectionNotes != null && item.rejectionNotes!.isNotEmpty) ...[
                    const SizedBox(height: 4),
                    Text(
                      item.rejectionNotes!,
                      style: const TextStyle(fontSize: 11.5, color: Color(0xFF7F1D1D)),
                    ),
                  ],
                  const SizedBox(height: 8),
                  // Replace Button
                  OutlinedButton.icon(
                    onPressed: () {
                      PerformerReplaceEvidenceSheet.show(
                        context,
                        item: item,
                        onSuccess: _fetchEvidenceBundle,
                      );
                    },
                    icon: const Icon(Icons.sync_rounded, size: 16),
                    label: Text(
                      loc.get('perf_evidence_replace_btn'),
                      style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold),
                    ),
                    style: OutlinedButton.styleFrom(
                      foregroundColor: const Color(0xFFDC2626),
                      side: const BorderSide(color: Color(0xFFDC2626)),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                      padding: const EdgeInsets.symmetric(vertical: 8),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildStatusBadge(PerformerEvidenceItemModel item, AppLocalizations loc) {
    if (item.isVerified) {
      return Container(
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
        decoration: BoxDecoration(
          color: const Color(0xFF10B981).withValues(alpha: 0.12),
          borderRadius: BorderRadius.circular(6),
          border: Border.all(color: const Color(0xFF10B981).withValues(alpha: 0.3)),
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(Icons.check_circle_rounded, size: 12, color: Color(0xFF059669)),
            const SizedBox(width: 4),
            Text(
              loc.get('perf_stat_accepted'),
              style: const TextStyle(
                fontSize: 10.5,
                fontWeight: FontWeight.bold,
                color: Color(0xFF059669),
              ),
            ),
          ],
        ),
      );
    } else if (item.isRejected) {
      return Container(
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
        decoration: BoxDecoration(
          color: const Color(0xFFEF4444).withValues(alpha: 0.12),
          borderRadius: BorderRadius.circular(6),
          border: Border.all(color: const Color(0xFFEF4444).withValues(alpha: 0.3)),
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(Icons.cancel_rounded, size: 12, color: Color(0xFFDC2626)),
            const SizedBox(width: 4),
            Text(
              loc.get('perf_stat_rejected'),
              style: const TextStyle(
                fontSize: 10.5,
                fontWeight: FontWeight.bold,
                color: Color(0xFFDC2626),
              ),
            ),
          ],
        ),
      );
    } else {
      // Pending
      return Container(
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
        decoration: BoxDecoration(
          color: const Color(0xFFF59E0B).withValues(alpha: 0.12),
          borderRadius: BorderRadius.circular(6),
          border: Border.all(color: const Color(0xFFF59E0B).withValues(alpha: 0.3)),
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(Icons.schedule_rounded, size: 12, color: Color(0xFFD97706)),
            const SizedBox(width: 4),
            Text(
              loc.get('perf_stat_pending_review'),
              style: const TextStyle(
                fontSize: 10.5,
                fontWeight: FontWeight.bold,
                color: Color(0xFFD97706),
              ),
            ),
          ],
        ),
      );
    }
  }

  /// 6. Empty Gallery State
  Widget _buildEmptyGalleryState(
    AppLocalizations loc,
    ColorScheme colorScheme,
    bool isDark,
  ) {
    return Container(
      padding: const EdgeInsets.all(32),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF14241C) : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: colorScheme.outlineVariant.withValues(alpha: 0.3)),
      ),
      child: Column(
        children: [
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: const Color(0xFF0E4D34).withValues(alpha: 0.08),
              shape: BoxShape.circle,
            ),
            child: const Icon(
              Icons.photo_library_outlined,
              size: 36,
              color: Color(0xFF0E4D34),
            ),
          ),
          const SizedBox(height: 14),
          Text(
            loc.get('perf_evidence_empty_title'),
            style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.bold),
          ),
          const SizedBox(height: 6),
          Text(
            loc.get('perf_evidence_empty_desc'),
            style: TextStyle(fontSize: 12, color: colorScheme.onSurfaceVariant),
            textAlign: TextAlign.center,
          ),
        ],
      ),
    );
  }
}
