import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../../core/errors/exceptions.dart';
import '../models/requester_request_details_model.dart';
import '../services/requester_service.dart';

/// Full-screen Lightbox & Interactive Media Viewer for Verified Ritual Evidence
class RequesterMediaLightbox extends StatefulWidget {
  final RequestEvidenceModel evidence;
  final String stageName;

  const RequesterMediaLightbox({
    super.key,
    required this.evidence,
    required this.stageName,
  });

  /// Opens the lightbox dialog
  static Future<void> show(
    BuildContext context, {
    required RequestEvidenceModel evidence,
    required String stageName,
  }) {
    return showDialog<void>(
      context: context,
      barrierColor: Colors.black.withValues(alpha: 0.92),
      builder: (_) => RequesterMediaLightbox(
        evidence: evidence,
        stageName: stageName,
      ),
    );
  }

  @override
  State<RequesterMediaLightbox> createState() => _RequesterMediaLightboxState();
}

class _RequesterMediaLightboxState extends State<RequesterMediaLightbox> {
  Uint8List? _bytes;
  bool _isLoading = true;
  String? _errorMessage;

  @override
  void initState() {
    super.initState();
    _loadEvidenceBytes();
  }

  Future<void> _loadEvidenceBytes() async {
    if (!mounted) return;
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final service = RequesterService();
      final bytes = await service.getEvidenceMediaBytes(widget.evidence.id);
      if (mounted && bytes.isNotEmpty) {
        setState(() {
          _bytes = bytes;
          _isLoading = false;
        });
        return;
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _errorMessage = e is ApiException ? e.message : null;
        });
      }
    }

    if (mounted) {
      setState(() {
        _isLoading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final service = RequesterService();
    final streamUrl = service.getEvidenceMediaUrl(widget.evidence.id);
    final headers = service.getAuthenticatedMediaHeaders();

    return Scaffold(
      backgroundColor: Colors.transparent,
      body: SafeArea(
        child: Stack(
          children: [
            // Centered Zoomable Image View
            Center(
              child: InteractiveViewer(
                minScale: 0.5,
                maxScale: 4.0,
                child: _isLoading
                    ? Center(
                        child: Column(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            const CircularProgressIndicator(
                              color: AppTheme.accentGold,
                              strokeWidth: 2.5,
                            ),
                            const SizedBox(height: 14),
                            Text(
                              loc.isAr ? 'جاري تحميل الدليل الميداني...' : 'Loading ritual evidence...',
                              style: const TextStyle(color: Colors.white70, fontSize: 12),
                            ),
                          ],
                        ),
                      )
                    : (_bytes != null && _bytes!.isNotEmpty)
                        ? Image.memory(
                            _bytes!,
                            fit: BoxFit.contain,
                            errorBuilder: (ctx, err, stack) => _buildErrorWidget(loc),
                          )
                        : Image.network(
                            streamUrl,
                            headers: headers,
                            fit: BoxFit.contain,
                            loadingBuilder: (context, child, progress) {
                              if (progress == null) return child;
                              final total = progress.expectedTotalBytes;
                              final loaded = progress.cumulativeBytesLoaded;
                              final value = total != null && total > 0 ? loaded / total : null;
                              return Center(
                                child: Column(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    CircularProgressIndicator(
                                      value: value,
                                      color: AppTheme.accentGold,
                                      strokeWidth: 2.5,
                                    ),
                                    const SizedBox(height: 14),
                                    Text(
                                      loc.isAr ? 'جاري تحميل الدليل الميداني...' : 'Loading ritual evidence...',
                                      style: const TextStyle(color: Colors.white70, fontSize: 12),
                                    ),
                                  ],
                                ),
                              );
                            },
                            errorBuilder: (context, error, stackTrace) => _buildErrorWidget(loc),
                          ),
              ),
            ),

            // Top Bar: Stage Name, Evidence ID & Close Button
            Positioned(
              top: 10,
              left: 10,
              right: 10,
              child: Row(
                children: [
                  Expanded(
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
                      decoration: BoxDecoration(
                        color: Colors.black.withValues(alpha: 0.6),
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Text(
                            widget.stageName,
                            style: const TextStyle(color: Colors.white, fontSize: 14, fontWeight: FontWeight.bold),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                          ),
                          const SizedBox(height: 2),
                          Text(
                            '${loc.isAr ? "دليل معتمد رقم" : "Evidence"} #${widget.evidence.id}',
                            style: const TextStyle(color: AppTheme.accentGold, fontSize: 11, fontFamily: 'monospace'),
                          ),
                        ],
                      ),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Container(
                    decoration: BoxDecoration(
                      color: Colors.black.withValues(alpha: 0.6),
                      shape: BoxShape.circle,
                    ),
                    child: IconButton(
                      icon: const Icon(Icons.close_rounded, color: Colors.white, size: 22),
                      tooltip: loc.isAr ? 'إغلاق' : 'Close',
                      onPressed: () => Navigator.of(context).pop(),
                    ),
                  ),
                ],
              ),
            ),

            // Bottom Bar: Metadata details
            Positioned(
              bottom: 16,
              left: 16,
              right: 16,
              child: Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: Colors.black.withValues(alpha: 0.75),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: Colors.white.withValues(alpha: 0.15)),
                ),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        const Icon(Icons.verified_rounded, color: Color(0xFF10B981), size: 16),
                        const SizedBox(width: 6),
                        Text(
                          loc.isAr ? 'موثق ومعتمد من الإشراف الميداني' : 'Verified by Field Supervision',
                          style: const TextStyle(color: Colors.white, fontSize: 12, fontWeight: FontWeight.bold),
                        ),
                        const Spacer(),
                        if (widget.evidence.capturedAt.isNotEmpty)
                          Text(
                            widget.evidence.capturedAt,
                            style: const TextStyle(color: Colors.white60, fontSize: 11),
                          ),
                      ],
                    ),
                    if (widget.evidence.caption != null && widget.evidence.caption!.isNotEmpty) ...[
                      const SizedBox(height: 6),
                      Text(
                        widget.evidence.caption!,
                        style: const TextStyle(color: Colors.white70, fontSize: 12),
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ],
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildErrorWidget(AppLocalizations loc) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24.0),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(Icons.broken_image_rounded, color: Colors.white54, size: 48),
            const SizedBox(height: 12),
            Text(
              loc.isAr ? 'تعذر عرض صورة الدليل الميداني' : 'Failed to display evidence image',
              style: const TextStyle(color: Colors.white, fontSize: 14, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 6),
            Text(
              _errorMessage ??
                  (loc.isAr
                      ? 'تأكد من الاتصال بالإنترنت أو أن ملف الوسائط متوفر على الخادم.'
                      : 'Ensure active connectivity or verify file existence on server.'),
              textAlign: TextAlign.center,
              style: const TextStyle(color: Colors.white60, fontSize: 11),
            ),
            const SizedBox(height: 16),
            ElevatedButton.icon(
              onPressed: _loadEvidenceBytes,
              icon: const Icon(Icons.refresh_rounded, size: 18),
              label: Text(loc.isAr ? 'إعادة المحاولة' : 'Retry'),
              style: ElevatedButton.styleFrom(
                backgroundColor: AppTheme.accentGold,
                foregroundColor: const Color(0xFF1E293B),
                padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 10),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(10),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
