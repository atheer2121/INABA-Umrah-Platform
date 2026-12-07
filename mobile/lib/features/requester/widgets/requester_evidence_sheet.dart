import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../models/requester_request_details_model.dart';
import '../services/requester_service.dart';
import '../utils/requester_formatters.dart';
import 'requester_media_lightbox.dart';
import '../utils/requester_certificate_stub.dart'
    if (dart.library.js_interop) '../utils/requester_certificate_web.dart' as platform_util;

/// Interactive Bottom Sheet / Modal for inspecting verified ritual evidence of an Umrah stage
class RequesterEvidenceSheet extends StatelessWidget {
  final int stageOrder;
  final String stageName;
  final RequestStepProgressModel? step;
  final List<RequestEvidenceModel> evidences;

  const RequesterEvidenceSheet({
    super.key,
    required this.stageOrder,
    required this.stageName,
    required this.step,
    required this.evidences,
  });

  /// Opens the evidence modal sheet
  static Future<void> show(
    BuildContext context, {
    required int stageOrder,
    required String stageName,
    required RequestStepProgressModel? step,
    required List<RequestEvidenceModel> evidences,
  }) {
    return showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (_) => RequesterEvidenceSheet(
        stageOrder: stageOrder,
        stageName: stageName,
        step: step,
        evidences: evidences,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;
    final isDark = theme.brightness == Brightness.dark;

    final isSupervisorApproved = step?.isSupervisorApproved ?? false;
    final isCompleted = step?.isCompleted ?? false;
    final completedAtStr = RequesterFormatters.formatDate(step?.completedAt, includeTime: true);

    // Only supervisor-approved evidences are accessible to the requester
    final verifiedEvidences = evidences
        .where((e) => e.verificationStatus == 'verified')
        .toList();

    return DraggableScrollableSheet(
      initialChildSize: 0.75,
      minChildSize: 0.45,
      maxChildSize: 0.95,
      expand: false,
      builder: (ctx, scrollController) {
        return Container(
          decoration: BoxDecoration(
            color: colorScheme.surface,
            borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withValues(alpha: 0.15),
                blurRadius: 20,
                offset: const Offset(0, -4),
              ),
            ],
          ),
          child: Column(
            children: [
              // Top Drag Handle & Title Bar
              Padding(
                padding: const EdgeInsets.fromLTRB(20, 12, 20, 10),
                child: Column(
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
                    const SizedBox(height: 14),
                    Row(
                      children: [
                        Container(
                          width: 36,
                          height: 36,
                          decoration: BoxDecoration(
                            color: isSupervisorApproved
                                ? const Color(0xFF0E4D34)
                                : colorScheme.primaryContainer,
                            shape: BoxShape.circle,
                          ),
                          child: Center(
                            child: Text(
                              '$stageOrder',
                              style: TextStyle(
                                fontSize: 16,
                                fontWeight: FontWeight.bold,
                                color: isSupervisorApproved
                                    ? Colors.white
                                    : colorScheme.onPrimaryContainer,
                              ),
                            ),
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                stageName,
                                style: TextStyle(
                                  fontSize: 15.5,
                                  fontWeight: FontWeight.bold,
                                  color: colorScheme.onSurface,
                                ),
                              ),
                              const SizedBox(height: 2),
                              Row(
                                children: [
                                  if (isSupervisorApproved)
                                    Container(
                                      padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                                      decoration: BoxDecoration(
                                        color: const Color(0xFF0E4D34).withValues(alpha: 0.12),
                                        borderRadius: BorderRadius.circular(6),
                                      ),
                                      child: Row(
                                        mainAxisSize: MainAxisSize.min,
                                        children: [
                                          const Icon(Icons.check_circle_rounded, color: Color(0xFF0E4D34), size: 12),
                                          const SizedBox(width: 4),
                                          Text(
                                            loc.isAr ? 'معتمدة من الإشراف' : 'Supervisor Approved',
                                            style: const TextStyle(
                                              fontSize: 10.5,
                                              fontWeight: FontWeight.bold,
                                              color: Color(0xFF0E4D34),
                                            ),
                                          ),
                                        ],
                                      ),
                                    )
                                  else if (isCompleted)
                                    Container(
                                      padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                                      decoration: BoxDecoration(
                                        color: const Color(0xFFD97706).withValues(alpha: 0.12),
                                        borderRadius: BorderRadius.circular(6),
                                      ),
                                      child: Text(
                                        loc.isAr ? 'مكتملة — قيد المراجعة' : 'Completed — Under Review',
                                        style: const TextStyle(
                                          fontSize: 10.5,
                                          fontWeight: FontWeight.bold,
                                          color: Color(0xFFD97706),
                                        ),
                                      ),
                                    ),
                                  if (completedAtStr.isNotEmpty) ...[
                                    const SizedBox(width: 8),
                                    Text(
                                      completedAtStr,
                                      style: TextStyle(fontSize: 11, color: colorScheme.onSurfaceVariant),
                                    ),
                                  ],
                                ],
                              ),
                            ],
                          ),
                        ),
                        IconButton(
                          icon: const Icon(Icons.close_rounded),
                          tooltip: loc.isAr ? 'إغلاق' : 'Close',
                          onPressed: () => Navigator.of(ctx).pop(),
                        ),
                      ],
                    ),
                  ],
                ),
              ),

              const Divider(height: 1),

              // Content List
              Expanded(
                child: ListView(
                  controller: scrollController,
                  padding: const EdgeInsets.all(20),
                  children: [
                    if (!isSupervisorApproved && isCompleted) ...[
                      // Waiting for supervisor review state
                      Container(
                        padding: const EdgeInsets.all(16),
                        decoration: BoxDecoration(
                          color: isDark ? const Color(0xFF261D0C) : const Color(0xFFFEF3C7),
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(color: const Color(0xFFF59E0B).withValues(alpha: 0.4)),
                        ),
                        child: Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Text('⏳', style: TextStyle(fontSize: 22)),
                            const SizedBox(width: 12),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    loc.isAr ? 'الأدلة قيد المراجعة الإشرافية' : 'Evidence Under Supervisory Review',
                                    style: TextStyle(
                                      fontSize: 13.5,
                                      fontWeight: FontWeight.bold,
                                      color: isDark ? const Color(0xFFFDE68A) : const Color(0xFF92400E),
                                    ),
                                  ),
                                  const SizedBox(height: 4),
                                  Text(
                                    loc.isAr
                                        ? 'تم تنفيذ هذه المرحلة ورفع أدلة التوثيق من قبل المؤدي الميداني. ستتاح الأدلة للمعاينة المباشرة فور اعتمادها رسمياً من مشرف المنصة.'
                                        : 'Ritual execution media has been submitted by the performer and is currently undergoing quality review. Verified items will appear immediately upon supervisor approval.',
                                    style: TextStyle(
                                      fontSize: 12,
                                      height: 1.5,
                                      color: isDark ? const Color(0xFFFDE68A).withValues(alpha: 0.9) : const Color(0xFF78350F),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),
                      ),
                    ] else if (isSupervisorApproved && verifiedEvidences.isEmpty) ...[
                      // Approved but no media state
                      Container(
                        padding: const EdgeInsets.all(24),
                        decoration: BoxDecoration(
                          color: colorScheme.surfaceContainerHighest.withValues(alpha: 0.3),
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(color: colorScheme.outlineVariant.withValues(alpha: 0.6)),
                        ),
                        child: Column(
                          children: [
                            const Text('ℹ️', style: TextStyle(fontSize: 28)),
                            const SizedBox(height: 10),
                            Text(
                              loc.isAr
                                  ? 'تم اعتماد هذه المرحلة من الإشراف الميداني، ولا توجد وسائط توثيق إضافية مرفقة للعرض.'
                                  : 'This stage has been approved by field supervisors. No additional media evidence is attached.',
                              textAlign: TextAlign.center,
                              style: TextStyle(
                                fontSize: 13,
                                color: colorScheme.onSurfaceVariant,
                                height: 1.5,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ] else if (verifiedEvidences.isNotEmpty) ...[
                      // Evidence Gallery
                      Row(
                        children: [
                          const Icon(Icons.camera_alt_rounded, size: 18, color: AppTheme.accentGold),
                          const SizedBox(width: 8),
                          Text(
                            loc.isAr
                                ? 'الوسائط الميدانية المعتمدة (${verifiedEvidences.length})'
                                : 'Verified Field Media (${verifiedEvidences.length})',
                            style: TextStyle(
                              fontSize: 14,
                              fontWeight: FontWeight.bold,
                              color: colorScheme.onSurface,
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 14),

                      for (int i = 0; i < verifiedEvidences.length; i++) ...[
                        _buildEvidenceCard(context, verifiedEvidences[i], loc, colorScheme, isDark),
                        if (i < verifiedEvidences.length - 1) const SizedBox(height: 12),
                      ],
                    ],
                  ],
                ),
              ),
            ],
          ),
        );
      },
    );
  }

  Widget _buildEvidenceCard(
    BuildContext context,
    RequestEvidenceModel ev,
    AppLocalizations loc,
    ColorScheme colorScheme,
    bool isDark,
  ) {
    final service = RequesterService();
    final streamUrl = service.getEvidenceMediaUrl(ev.id);
    final headers = service.getAuthenticatedMediaHeaders();
    final fileType = ev.fileType.toLowerCase();

    if (fileType == 'video') {
      return Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: colorScheme.surfaceContainerLowest,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: colorScheme.outlineVariant),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: Colors.red.shade50,
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Icon(Icons.videocam_rounded, color: Colors.red.shade700, size: 24),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Text(
                            loc.isAr ? 'فيديو توثيق النسك' : 'Ritual Video Evidence',
                            style: TextStyle(
                              fontSize: 13.5,
                              fontWeight: FontWeight.bold,
                              color: colorScheme.onSurface,
                            ),
                          ),
                          const SizedBox(width: 8),
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                            decoration: BoxDecoration(
                              color: const Color(0xFF0E4D34).withValues(alpha: 0.1),
                              borderRadius: BorderRadius.circular(4),
                            ),
                            child: Text(
                              loc.isAr ? 'معتمد' : 'Verified',
                              style: const TextStyle(
                                fontSize: 10,
                                fontWeight: FontWeight.bold,
                                color: Color(0xFF0E4D34),
                              ),
                            ),
                          ),
                        ],
                      ),
                      if (ev.capturedAt.isNotEmpty) ...[
                        const SizedBox(height: 2),
                        Text(
                          ev.capturedAt,
                          style: TextStyle(fontSize: 11, color: colorScheme.onSurfaceVariant),
                        ),
                      ],
                    ],
                  ),
                ),
              ],
            ),
            if (ev.caption != null && ev.caption!.trim().isNotEmpty) ...[
              const SizedBox(height: 10),
              Text(
                ev.caption!.trim(),
                style: TextStyle(fontSize: 12.5, color: colorScheme.onSurface),
              ),
            ],
            const SizedBox(height: 12),
            SizedBox(
              width: double.infinity,
              child: OutlinedButton.icon(
                icon: const Icon(Icons.play_circle_fill_rounded, size: 18),
                label: Text(loc.isAr ? 'تشغيل الفيديو' : 'Play Video'),
                onPressed: () {
                  if (kIsWeb) {
                    platform_util.platformOpenUrl(streamUrl);
                  } else {
                    ScaffoldMessenger.of(context).showSnackBar(
                      SnackBar(
                        content: Text(
                          loc.isAr
                              ? 'رابط تشغيل الفيديو المعتمد: $streamUrl'
                              : 'Video stream URL: $streamUrl',
                        ),
                      ),
                    );
                  }
                },
              ),
            ),
          ],
        ),
      );
    }

    if (fileType == 'audio') {
      return Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: colorScheme.surfaceContainerLowest,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: colorScheme.outlineVariant),
        ),
        child: Row(
          children: [
            Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: Colors.blue.shade50,
                borderRadius: BorderRadius.circular(10),
              ),
              child: Icon(Icons.mic_rounded, color: Colors.blue.shade700, size: 24),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    loc.isAr ? 'تسجيل صوتي معتمد' : 'Verified Audio Recording',
                    style: TextStyle(
                      fontSize: 13.5,
                      fontWeight: FontWeight.bold,
                      color: colorScheme.onSurface,
                    ),
                  ),
                  if (ev.capturedAt.isNotEmpty)
                    Text(
                      ev.capturedAt,
                      style: TextStyle(fontSize: 11, color: colorScheme.onSurfaceVariant),
                    ),
                ],
              ),
            ),
            IconButton(
              icon: const Icon(Icons.play_arrow_rounded),
              tooltip: loc.isAr ? 'استماع' : 'Listen',
              onPressed: () {
                if (kIsWeb) {
                  platform_util.platformOpenUrl(streamUrl);
                }
              },
            ),
          ],
        ),
      );
    }

    // Default: Image Evidence Card with interactive preview
    return InkWell(
      onTap: () => RequesterMediaLightbox.show(
        context,
        evidence: ev,
        stageName: stageName,
      ),
      borderRadius: BorderRadius.circular(14),
      child: Container(
        decoration: BoxDecoration(
          color: colorScheme.surfaceContainerLowest,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: colorScheme.outlineVariant),
        ),
        clipBehavior: Clip.antiAlias,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // Image Preview Header with zoom indicator
            Stack(
              children: [
                SizedBox(
                  height: 180,
                  width: double.infinity,
                  child: _AuthenticatedEvidencePreview(
                    evidenceId: ev.id,
                    streamUrl: streamUrl,
                    headers: headers,
                  ),
                ),
                Positioned(
                  top: 10,
                  right: 10,
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                    decoration: BoxDecoration(
                      color: Colors.black.withValues(alpha: 0.65),
                      borderRadius: BorderRadius.circular(20),
                    ),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        const Icon(Icons.zoom_in, color: Colors.white, size: 14),
                        const SizedBox(width: 4),
                        Text(
                          loc.isAr ? 'تكبير ومعاينة' : 'Full Preview',
                          style: const TextStyle(color: Colors.white, fontSize: 10.5, fontWeight: FontWeight.bold),
                        ),
                      ],
                    ),
                  ),
                ),
                Positioned(
                  bottom: 10,
                  left: 10,
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                    decoration: BoxDecoration(
                      color: const Color(0xFF0E4D34),
                      borderRadius: BorderRadius.circular(6),
                    ),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        const Icon(Icons.check_circle_rounded, color: Colors.white, size: 12),
                        const SizedBox(width: 4),
                        Text(
                          loc.isAr ? 'دليل موثق' : 'Verified',
                          style: const TextStyle(color: Colors.white, fontSize: 10.5, fontWeight: FontWeight.bold),
                        ),
                      ],
                    ),
                  ),
                ),
              ],
            ),

            // Metadata footer
            Padding(
              padding: const EdgeInsets.all(12),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  if (ev.caption != null && ev.caption!.trim().isNotEmpty) ...[
                    Text(
                      ev.caption!.trim(),
                      style: TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.bold,
                        color: colorScheme.onSurface,
                      ),
                    ),
                    const SizedBox(height: 4),
                  ],
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text(
                        '#${ev.id}',
                        style: TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.bold,
                          color: colorScheme.onSurfaceVariant,
                        ),
                      ),
                      if (ev.capturedAt.isNotEmpty)
                        Text(
                          ev.capturedAt,
                          style: TextStyle(
                            fontSize: 11,
                            color: colorScheme.onSurfaceVariant,
                            fontFamily: 'monospace',
                          ),
                        ),
                    ],
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

/// Internal Authenticated Evidence Preview Widget
/// Fetches image bytes through RequesterService authenticated binary client,
/// rendering with Image.memory to prevent Android OS bearer header stripping.
class _AuthenticatedEvidencePreview extends StatefulWidget {
  final int evidenceId;
  final String streamUrl;
  final Map<String, String> headers;

  const _AuthenticatedEvidencePreview({
    required this.evidenceId,
    required this.streamUrl,
    required this.headers,
  });

  @override
  State<_AuthenticatedEvidencePreview> createState() => _AuthenticatedEvidencePreviewState();
}

class _AuthenticatedEvidencePreviewState extends State<_AuthenticatedEvidencePreview> {
  Uint8List? _bytes;
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    _loadImage();
  }

  Future<void> _loadImage() async {
    try {
      final bytes = await RequesterService().getEvidenceMediaBytes(widget.evidenceId);
      if (mounted && bytes.isNotEmpty) {
        setState(() {
          _bytes = bytes;
          _isLoading = false;
        });
        return;
      }
    } catch (_) {
      // Fallback to Image.network
    }

    if (mounted) {
      setState(() {
        _isLoading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;
    final loc = AppLocalizations.of(context);

    if (_isLoading) {
      return Container(
        color: colorScheme.surfaceContainerHighest.withValues(alpha: 0.4),
        child: const Center(
          child: CircularProgressIndicator(strokeWidth: 2, color: AppTheme.accentGold),
        ),
      );
    }

    if (_bytes != null && _bytes!.isNotEmpty) {
      return Image.memory(
        _bytes!,
        fit: BoxFit.cover,
        errorBuilder: (ctx, err, stack) => _buildPlaceholder(colorScheme, loc),
      );
    }

    return Image.network(
      widget.streamUrl,
      headers: widget.headers,
      fit: BoxFit.cover,
      loadingBuilder: (ctx, child, progress) {
        if (progress == null) return child;
        return Container(
          color: colorScheme.surfaceContainerHighest.withValues(alpha: 0.4),
          child: const Center(
            child: CircularProgressIndicator(strokeWidth: 2, color: AppTheme.accentGold),
          ),
        );
      },
      errorBuilder: (ctx, err, stack) => _buildPlaceholder(colorScheme, loc),
    );
  }

  Widget _buildPlaceholder(ColorScheme colorScheme, AppLocalizations loc) {
    return Container(
      color: colorScheme.surfaceContainerHighest.withValues(alpha: 0.4),
      child: Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(Icons.photo_outlined, size: 36, color: colorScheme.outline),
            const SizedBox(height: 6),
            Text(
              loc.isAr ? 'صورة دليل النسك' : 'Ritual Photo Evidence',
              style: TextStyle(fontSize: 12, color: colorScheme.onSurfaceVariant),
            ),
          ],
        ),
      ),
    );
  }
}
