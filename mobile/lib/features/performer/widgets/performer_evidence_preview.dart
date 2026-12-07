import 'dart:typed_data';
import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../models/performer_evidence_model.dart';
import '../services/performer_service.dart';

/// Securely renders protected ritual evidence media (Photo, Video, Audio)
/// Uses authenticated streaming with Bearer token protection.
class PerformerEvidencePreview extends StatefulWidget {
  final PerformerEvidenceItemModel item;
  final double height;
  final double? width;
  final BoxFit fit;
  final bool enableFullScreen;

  const PerformerEvidencePreview({
    super.key,
    required this.item,
    this.height = 160,
    this.width,
    this.fit = BoxFit.cover,
    this.enableFullScreen = true,
  });

  @override
  State<PerformerEvidencePreview> createState() => _PerformerEvidencePreviewState();
}

class _PerformerEvidencePreviewState extends State<PerformerEvidencePreview> {
  static final Map<int, Uint8List> _bytesCache = {};
  final PerformerService _service = PerformerService();

  Uint8List? _mediaBytes;
  bool _isLoading = false;
  bool _hasError = false;

  @override
  void initState() {
    super.initState();
    if (widget.item.isImage) {
      _loadMediaBytes();
    }
  }

  @override
  void didUpdateWidget(covariant PerformerEvidencePreview oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.item.evidenceId != widget.item.evidenceId) {
      _loadMediaBytes();
    }
  }

  Future<void> _loadMediaBytes() async {
    final evId = widget.item.evidenceId;
    if (_bytesCache.containsKey(evId)) {
      if (mounted) {
        setState(() {
          _mediaBytes = _bytesCache[evId];
          _isLoading = false;
          _hasError = false;
        });
      }
      return;
    }

    if (mounted) {
      setState(() {
        _isLoading = true;
        _hasError = false;
      });
    }

    try {
      final bytesList = await _service.getEvidenceMediaBinary(evId);
      final uint8 = bytesList is Uint8List ? bytesList : Uint8List.fromList(bytesList);
      _bytesCache[evId] = uint8;

      if (mounted) {
        setState(() {
          _mediaBytes = uint8;
          _isLoading = false;
          _hasError = false;
        });
      }
    } catch (_) {
      if (mounted) {
        setState(() {
          _isLoading = false;
          _hasError = true;
        });
      }
    }
  }

  void _openFullScreen(BuildContext context) {
    if (!widget.enableFullScreen) return;

    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;

    showDialog(
      context: context,
      barrierColor: Colors.black.withValues(alpha: 0.85),
      builder: (ctx) {
        return Dialog(
          backgroundColor: Colors.transparent,
          insetPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              // Top Bar with Close button
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Expanded(
                    child: Text(
                      widget.item.caption ??
                          (loc.isAr
                              ? 'إثبات: ${widget.item.stepNameAr}'
                              : 'Proof: ${widget.item.stepNameEn}'),
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: 16,
                        fontWeight: FontWeight.bold,
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                  IconButton(
                    icon: const Icon(Icons.close_rounded, color: Colors.white),
                    onPressed: () => Navigator.of(ctx).pop(),
                  ),
                ],
              ),
              const SizedBox(height: 8),

              // Media Display Container
              Flexible(
                child: ClipRRect(
                  borderRadius: BorderRadius.circular(16),
                  child: Container(
                    color: isDark ? const Color(0xFF14241C) : Colors.white,
                    child: _buildModalContent(loc),
                  ),
                ),
              ),
              const SizedBox(height: 12),

              // Bottom Details Bar
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
                decoration: BoxDecoration(
                  color: Colors.black.withValues(alpha: 0.6),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(
                      '${loc.get('perf_th_req_number')}: ${widget.item.requestNumber}',
                      style: const TextStyle(color: Colors.white70, fontSize: 12),
                    ),
                    Text(
                      widget.item.uploadedAt ?? '',
                      style: const TextStyle(color: Colors.white70, fontSize: 12),
                    ),
                  ],
                ),
              ),
            ],
          ),
        );
      },
    );
  }

  Widget _buildModalContent(AppLocalizations loc) {
    if (widget.item.isImage) {
      if (_mediaBytes != null && _mediaBytes!.isNotEmpty) {
        return InteractiveViewer(
          minScale: 0.8,
          maxScale: 3.5,
          child: Image.memory(
            _mediaBytes!,
            fit: BoxFit.contain,
          ),
        );
      }
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(32),
          child: _isLoading
              ? const CircularProgressIndicator()
              : Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Icon(Icons.image_not_supported_outlined, size: 48, color: Colors.grey),
                    const SizedBox(height: 8),
                    Text(loc.isAr ? 'تعذر تحميل الصورة' : 'Image unavailable'),
                    if (_hasError) ...[
                      const SizedBox(height: 12),
                      FilledButton.tonalIcon(
                        onPressed: _loadMediaBytes,
                        icon: const Icon(Icons.refresh_rounded, size: 16),
                        label: Text(loc.isAr ? 'إعادة المحاولة' : 'Retry'),
                      ),
                    ],
                  ],
                ),
        ),
      );
    } else if (widget.item.isVideo) {
      return Container(
        height: 260,
        alignment: Alignment.center,
        color: const Color(0xFF07291B),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: const Color(0xFFD4AF37).withValues(alpha: 0.2),
                shape: BoxShape.circle,
              ),
              child: const Icon(Icons.play_arrow_rounded, color: Color(0xFFD4AF37), size: 48),
            ),
            const SizedBox(height: 12),
            Text(
              loc.isAr ? 'مقطع مرئي موثق للمرحلة' : 'Verified Ritual Video Recording',
              style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 14),
            ),
            const SizedBox(height: 4),
            Text(
              loc.isAr ? 'مسجل ومحمي على خوادم إنابة الآمنة' : 'Encrypted & Stored on Secure INABA Servers',
              style: const TextStyle(color: Colors.white70, fontSize: 11),
            ),
          ],
        ),
      );
    } else {
      // Audio
      return Container(
        height: 200,
        padding: const EdgeInsets.all(24),
        alignment: Alignment.center,
        color: const Color(0xFF0E4D34),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Container(
              padding: const EdgeInsets.all(16),
              decoration: const BoxDecoration(
                color: Colors.white24,
                shape: BoxShape.circle,
              ),
              child: const Icon(Icons.mic_rounded, color: Colors.white, size: 40),
            ),
            const SizedBox(height: 14),
            Text(
              loc.isAr ? 'تسجيل صوتي للدعاء والتلبية' : 'Talbiyah & Supplication Voice Proof',
              style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 14),
            ),
            const SizedBox(height: 4),
            Text(
              loc.isAr ? 'توثيق صوتي شرعي معتمد' : 'Authorized Ritual Audio Recording',
              style: const TextStyle(color: Colors.white70, fontSize: 11.5),
            ),
          ],
        ),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;
    final isDark = theme.brightness == Brightness.dark;

    return GestureDetector(
      onTap: widget.enableFullScreen ? () => _openFullScreen(context) : null,
      child: ClipRRect(
        borderRadius: BorderRadius.circular(12),
        child: Container(
          height: widget.height,
          width: widget.width ?? double.infinity,
          decoration: BoxDecoration(
            color: isDark ? const Color(0xFF14241C) : const Color(0xFFF0F5F2),
            border: Border.all(
              color: colorScheme.outlineVariant.withValues(alpha: 0.5),
              width: 0.8,
            ),
          ),
          child: Stack(
            fit: StackFit.expand,
            children: [
              _buildThumbnail(context, colorScheme),

              // File Type Badge (Top Far Right in RTL)
              Positioned(
                top: 8,
                right: 8,
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                  decoration: BoxDecoration(
                    color: Colors.black.withValues(alpha: 0.65),
                    borderRadius: BorderRadius.circular(6),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(
                        widget.item.isImage
                            ? Icons.image_rounded
                            : widget.item.isVideo
                                ? Icons.videocam_rounded
                                : Icons.mic_rounded,
                        size: 13,
                        color: Colors.white,
                      ),
                      const SizedBox(width: 4),
                      Text(
                        widget.item.isImage
                            ? 'صورة'
                            : widget.item.isVideo
                                ? 'فيديو'
                                : 'صوت',
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 10.5,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                    ],
                  ),
                ),
              ),

              // Tap to inspect hint overlay
              if (widget.enableFullScreen)
                Positioned(
                  bottom: 6,
                  left: 6,
                  child: Container(
                    padding: const EdgeInsets.all(4),
                    decoration: BoxDecoration(
                      color: Colors.black.withValues(alpha: 0.5),
                      shape: BoxShape.circle,
                    ),
                    child: const Icon(Icons.fullscreen_rounded, size: 16, color: Colors.white),
                  ),
                ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildThumbnail(BuildContext context, ColorScheme colorScheme) {
    if (widget.item.isImage) {
      if (_mediaBytes != null && _mediaBytes!.isNotEmpty) {
        return Image.memory(
          _mediaBytes!,
          fit: widget.fit,
          errorBuilder: (_, _, _) => _buildFallback(context, Icons.broken_image_rounded),
        );
      }

      if (_isLoading) {
        return Center(
          child: SizedBox(
            width: 24,
            height: 24,
            child: CircularProgressIndicator(
              strokeWidth: 2.2,
              valueColor: AlwaysStoppedAnimation<Color>(colorScheme.primary),
            ),
          ),
        );
      }

      if (_hasError) {
        return _buildFallback(context, Icons.photo_outlined);
      }

      return _buildFallback(context, Icons.image_outlined);
    }

    if (widget.item.isVideo) {
      return Container(
        color: const Color(0xFF07291B),
        child: Center(
          child: Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: const Color(0xFFD4AF37).withValues(alpha: 0.25),
              shape: BoxShape.circle,
            ),
            child: const Icon(Icons.play_arrow_rounded, color: Color(0xFFD4AF37), size: 30),
          ),
        ),
      );
    }

    // Audio
    return Container(
      color: const Color(0xFF0E4D34).withValues(alpha: 0.9),
      child: Center(
        child: Container(
          padding: const EdgeInsets.all(12),
          decoration: BoxDecoration(
            color: Colors.white.withValues(alpha: 0.2),
            shape: BoxShape.circle,
          ),
          child: const Icon(Icons.graphic_eq_rounded, color: Colors.white, size: 28),
        ),
      ),
    );
  }

  Widget _buildFallback(BuildContext context, IconData icon) {
    return Center(
      child: Icon(
        icon,
        size: 36,
        color: Theme.of(context).colorScheme.onSurfaceVariant.withValues(alpha: 0.4),
      ),
    );
  }
}
