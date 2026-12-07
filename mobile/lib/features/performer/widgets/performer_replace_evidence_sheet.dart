import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../core/errors/exceptions.dart';
import '../models/performer_evidence_model.dart';
import '../services/performer_service.dart';
import '../utils/evidence_picker_helper.dart';

/// Interactive Sheet for authorized replacement of rejected ritual evidence
class PerformerReplaceEvidenceSheet extends StatefulWidget {
  final PerformerEvidenceItemModel item;
  final VoidCallback onSuccess;

  const PerformerReplaceEvidenceSheet({
    super.key,
    required this.item,
    required this.onSuccess,
  });

  static Future<bool?> show(
    BuildContext context, {
    required PerformerEvidenceItemModel item,
    required VoidCallback onSuccess,
  }) {
    return showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => Padding(
        padding: EdgeInsets.only(bottom: MediaQuery.of(ctx).viewInsets.bottom),
        child: PerformerReplaceEvidenceSheet(
          item: item,
          onSuccess: onSuccess,
        ),
      ),
    );
  }

  @override
  State<PerformerReplaceEvidenceSheet> createState() => _PerformerReplaceEvidenceSheetState();
}

class _PerformerReplaceEvidenceSheetState extends State<PerformerReplaceEvidenceSheet> {
  final PerformerService _service = PerformerService();
  final TextEditingController _captionController = TextEditingController();

  SelectedEvidenceFile? _selectedFile;
  bool _isSubmitting = false;
  String? _errorMessage;

  @override
  void initState() {
    super.initState();
    _captionController.text = widget.item.caption ?? '';
  }

  @override
  void dispose() {
    _captionController.dispose();
    super.dispose();
  }

  Future<void> _pickReplacementMedia() async {
    final picked = await EvidencePickerHelper.showMediaSourceSheet(
      context: context,
      stepOrder: widget.item.stepOrder,
      customTitle: AppLocalizations.of(context).isAr
          ? 'اختيار بديل لدليل ${widget.item.stepNameAr}'
          : 'Select Replacement for ${widget.item.stepNameEn}',
    );

    if (picked != null && mounted) {
      setState(() {
        _selectedFile = picked;
        _errorMessage = null;
      });
    }
  }

  Future<void> _submitReplacement() async {
    if (_selectedFile == null) {
      setState(() {
        _errorMessage = AppLocalizations.of(context).isAr
            ? 'يرجى تحديد ملف بديل صالح أولاً'
            : 'Please select a replacement media file first';
      });
      return;
    }

    setState(() {
      _isSubmitting = true;
      _errorMessage = null;
    });

    try {
      final result = await _service.replaceRejectedEvidence(
        assignmentId: widget.item.assignmentId,
        evidenceId: widget.item.evidenceId,
        fileBytes: _selectedFile!.bytes,
        fileName: _selectedFile!.fileName,
        mimeType: _selectedFile!.mimeType,
        caption: _captionController.text.trim(),
        capturedAt: _selectedFile!.capturedAt.toIso8601String(),
      );

      if (mounted) {
        if (result['success'] == true) {
          widget.onSuccess();
          Navigator.of(context).pop(true);
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(
                AppLocalizations.of(context).isAr
                    ? 'تم استبدال الدليل بنجاح وإعادته لمراجعة المشرف'
                    : 'Replacement proof uploaded successfully for review',
              ),
              backgroundColor: const Color(0xFF0E4D34),
            ),
          );
        } else {
          setState(() {
            _isSubmitting = false;
            _errorMessage = result['message']?.toString() ?? 'Failed to replace evidence';
          });
        }
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _isSubmitting = false;
          _errorMessage = e is ApiException ? e.message : e.toString().replaceAll('Exception:', '').trim();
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

    final stageName = loc.isAr ? widget.item.stepNameAr : widget.item.stepNameEn;

    return Container(
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF0F1E17) : Colors.white,
        borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
      ),
      padding: const EdgeInsets.fromLTRB(20, 16, 20, 32),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          // Drag handle
          Center(
            child: Container(
              width: 44,
              height: 4,
              decoration: BoxDecoration(
                color: colorScheme.outlineVariant,
                borderRadius: BorderRadius.circular(2),
              ),
            ),
          ),
          const SizedBox(height: 16),

          // Header Row
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: Colors.red.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: const Icon(Icons.sync_problem_rounded, color: Colors.red, size: 22),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      loc.isAr ? 'استبدال دليل مرفوض' : 'Replace Rejected Evidence',
                      style: TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.bold,
                        color: colorScheme.onSurface,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      '$stageName — ${widget.item.requestNumber}',
                      style: TextStyle(fontSize: 12, color: colorScheme.onSurfaceVariant),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),

          // Supervisor Rejection Callout
          if (widget.item.rejectionNotes != null && widget.item.rejectionNotes!.isNotEmpty)
            Container(
              padding: const EdgeInsets.all(12),
              margin: const EdgeInsets.only(bottom: 16),
              decoration: BoxDecoration(
                color: const Color(0xFFFEF2F2),
                border: Border.all(color: const Color(0xFFFCA5A5)),
                borderRadius: BorderRadius.circular(12),
              ),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Icon(Icons.info_outline_rounded, color: Color(0xFFDC2626), size: 18),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          loc.isAr ? 'ملاحظة المشرف (سبب الرفض):' : 'Supervisor Rejection Reason:',
                          style: const TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.bold,
                            color: Color(0xFF991B1B),
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          widget.item.rejectionNotes!,
                          style: const TextStyle(fontSize: 12, color: Color(0xFF7F1D1D)),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),

          // Pick Media Action Area
          if (_selectedFile == null)
            InkWell(
              onTap: _isSubmitting ? null : _pickReplacementMedia,
              borderRadius: BorderRadius.circular(14),
              child: Container(
                padding: const EdgeInsets.all(20),
                decoration: BoxDecoration(
                  color: isDark ? const Color(0xFF14241C) : const Color(0xFFF4F8F6),
                  border: Border.all(
                    color: const Color(0xFF0E4D34).withValues(alpha: 0.3),
                    style: BorderStyle.solid,
                    width: 1.5,
                  ),
                  borderRadius: BorderRadius.circular(14),
                ),
                child: Column(
                  children: [
                    Container(
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: const Color(0xFF0E4D34).withValues(alpha: 0.1),
                        shape: BoxShape.circle,
                      ),
                      child: const Icon(Icons.cloud_upload_rounded, color: Color(0xFF0E4D34), size: 28),
                    ),
                    const SizedBox(height: 10),
                    Text(
                      loc.isAr ? 'اختر أو التقط ملف الإثبات البديل' : 'Select or Capture Replacement File',
                      style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13.5),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      loc.isAr
                          ? 'صورة عالية الوضوح أو فيديو أو تسجيل صوتي (JPG, MP4, MP3)'
                          : 'Clear photo, video, or audio (JPG, MP4, MP3)',
                      style: TextStyle(fontSize: 11, color: colorScheme.onSurfaceVariant),
                      textAlign: TextAlign.center,
                    ),
                  ],
                ),
              ),
            )
          else
            // Selected File Preview Card
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: isDark ? const Color(0xFF14241C) : const Color(0xFFF0F5F2),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: const Color(0xFF0E4D34).withValues(alpha: 0.3)),
              ),
              child: Row(
                children: [
                  ClipRRect(
                    borderRadius: BorderRadius.circular(8),
                    child: Container(
                      width: 50,
                      height: 50,
                      color: const Color(0xFF0E4D34).withValues(alpha: 0.15),
                      child: _selectedFile!.isImage
                          ? Image.memory(_selectedFile!.uint8Bytes, fit: BoxFit.cover)
                          : Icon(
                              _selectedFile!.isVideo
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
                          _selectedFile!.fileName,
                          style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                        const SizedBox(height: 2),
                        Text(
                          '${_selectedFile!.formattedSize} • ${_selectedFile!.fileType.toUpperCase()}',
                          style: TextStyle(fontSize: 11, color: colorScheme.onSurfaceVariant),
                        ),
                      ],
                    ),
                  ),
                  IconButton(
                    icon: const Icon(Icons.refresh_rounded, size: 20),
                    tooltip: loc.isAr ? 'تغيير الملف' : 'Change file',
                    onPressed: _isSubmitting ? null : _pickReplacementMedia,
                  ),
                ],
              ),
            ),

          const SizedBox(height: 14),

          // Caption Field
          TextField(
            controller: _captionController,
            enabled: !_isSubmitting,
            decoration: InputDecoration(
              labelText: loc.isAr ? 'وصف توضيحي للإثبات البديل (اختياري)' : 'Replacement Notes (Optional)',
              labelStyle: const TextStyle(fontSize: 12),
              hintText: loc.isAr ? 'اكتب ملاحظة توضح تصحيح الملاحظة...' : 'Explain how the issue was resolved...',
              hintStyle: const TextStyle(fontSize: 12),
              prefixIcon: const Icon(Icons.notes_rounded, size: 18),
              border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
              contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
            ),
            maxLines: 2,
          ),

          // Error Feedback
          if (_errorMessage != null)
            Padding(
              padding: const EdgeInsets.only(top: 8),
              child: Text(
                _errorMessage!,
                style: const TextStyle(color: Colors.red, fontSize: 12, fontWeight: FontWeight.bold),
              ),
            ),

          const SizedBox(height: 18),

          // Submit Action Button
          ElevatedButton(
            onPressed: (_isSubmitting || _selectedFile == null) ? null : _submitReplacement,
            style: ElevatedButton.styleFrom(
              backgroundColor: const Color(0xFF0E4D34),
              foregroundColor: Colors.white,
              padding: const EdgeInsets.symmetric(vertical: 14),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
              elevation: 0,
            ),
            child: _isSubmitting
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
                        loc.isAr ? 'رفع البديل وإرساله للمراجعة' : 'Upload Replacement for Review',
                        style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14),
                      ),
                    ],
                  ),
          ),
        ],
      ),
    );
  }
}
