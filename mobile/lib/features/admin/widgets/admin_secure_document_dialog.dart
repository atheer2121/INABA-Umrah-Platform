import 'dart:typed_data';
import 'package:flutter/material.dart';
import '../../../../app/localization/app_localizations.dart';
import '../../../../core/errors/exceptions.dart';
import '../../../../core/services/platform_channel_service.dart';
import '../../../../core/theme/app_theme.dart';
import '../services/admin_service.dart';
import '../utils/admin_formatters.dart';

/// Secure document inspection dialog for General Admin workspace.
/// Authenticates via Bearer token, streams raw bytes from api/v1/admin/document.php,
/// and securely renders either an interactive pinch-to-zoom image viewer or opens official PDFs
/// via native Android FileProvider.
class AdminSecureDocumentDialog extends StatefulWidget {
  final String title;
  final String fileName;
  final String? resolvedFileUrl;
  final bool isPdf;
  final bool isImage;
  final int fileSizeKb;
  final String verificationStatus;
  final AdminService adminService;

  const AdminSecureDocumentDialog({
    super.key,
    required this.title,
    required this.fileName,
    required this.resolvedFileUrl,
    required this.isPdf,
    required this.isImage,
    required this.fileSizeKb,
    required this.verificationStatus,
    required this.adminService,
  });

  @override
  State<AdminSecureDocumentDialog> createState() => _AdminSecureDocumentDialogState();
}

class _AdminSecureDocumentDialogState extends State<AdminSecureDocumentDialog> {
  Uint8List? _imageBytes;
  bool _isLoadingImage = false;
  bool _isOpenPdfLoading = false;
  String? _errorMessage;

  String _resolveErrorMessage(Object error, AppLocalizations loc) {
    if (error is ApiException) {
      if (error.statusCode == 404) {
        return loc.get('admin_doc_not_found');
      }
      return error.message;
    }
    return loc.get('admin_error_loading');
  }

  @override
  void initState() {
    super.initState();
    if (widget.isImage && widget.resolvedFileUrl != null && widget.resolvedFileUrl!.isNotEmpty) {
      _fetchImageBytes();
    }
  }

  Future<void> _fetchImageBytes() async {
    setState(() {
      _isLoadingImage = true;
      _errorMessage = null;
    });

    try {
      final bytes = await widget.adminService.getDocumentBinary(widget.resolvedFileUrl!);
      if (mounted) {
        setState(() {
          _imageBytes = bytes;
          _isLoadingImage = false;
        });
      }
    } catch (e) {
      if (mounted) {
        final loc = AppLocalizations.of(context);
        setState(() {
          _errorMessage = _resolveErrorMessage(e, loc);
          _isLoadingImage = false;
        });
      }
    }
  }

  Future<void> _handleOpenPdf(AppLocalizations loc) async {
    if (widget.resolvedFileUrl == null || widget.resolvedFileUrl!.isEmpty) return;

    setState(() => _isOpenPdfLoading = true);
    try {
      final bytes = await widget.adminService.getDocumentBinary(widget.resolvedFileUrl!);
      final success = await PlatformChannelService.openPdf(
        bytes: bytes,
        fileName: widget.fileName,
      );
      if (!success && mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(loc.get('admin_error_loading')),
            backgroundColor: const Color(0xFFDC2626),
          ),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(_resolveErrorMessage(e, loc)),
            backgroundColor: const Color(0xFFDC2626),
          ),
        );
      }
    } finally {
      if (mounted) {
        setState(() => _isOpenPdfLoading = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;

    final localizedStatus = AdminFormatters.formatVerificationStatus(loc, widget.verificationStatus);

    return Dialog(
      backgroundColor: isDark ? const Color(0xFF13201B) : Colors.white,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
      child: Padding(
        padding: const EdgeInsets.all(20),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // Header
            Row(
              children: [
                Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: widget.isPdf
                        ? const Color(0xFFDC2626).withValues(alpha: 0.12)
                        : AppTheme.primary.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Icon(
                    widget.isPdf
                        ? Icons.picture_as_pdf_rounded
                        : (widget.isImage ? Icons.image_rounded : Icons.description_rounded),
                    color: widget.isPdf ? const Color(0xFFDC2626) : AppTheme.primary,
                    size: 22,
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        widget.title,
                        style: const TextStyle(fontSize: 15, fontWeight: FontWeight.bold),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                      const SizedBox(height: 2),
                      Text(
                        '${widget.fileName} • ${widget.fileSizeKb} KB',
                        style: TextStyle(
                          fontSize: 11.5,
                          color: isDark ? Colors.white60 : Colors.black54,
                        ),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ],
                  ),
                ),
                IconButton(
                  icon: const Icon(Icons.close_rounded),
                  onPressed: () => Navigator.of(context).pop(),
                  padding: EdgeInsets.zero,
                  constraints: const BoxConstraints(),
                ),
              ],
            ),
            const SizedBox(height: 16),

            // Status Badge
            Row(
              children: [
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                  decoration: BoxDecoration(
                    color: AppTheme.accentGold.withValues(alpha: 0.15),
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(color: AppTheme.accentGold.withValues(alpha: 0.35)),
                  ),
                  child: Text(
                    localizedStatus,
                    style: const TextStyle(
                      fontSize: 11.5,
                      fontWeight: FontWeight.bold,
                      color: AppTheme.accentGold,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 16),

            // Content Area
            if (widget.isImage) ...[
              Container(
                constraints: const BoxConstraints(maxHeight: 340),
                decoration: BoxDecoration(
                  color: isDark ? Colors.black26 : const Color(0xFFF1E9DB).withValues(alpha: 0.5),
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(color: isDark ? theme.colorScheme.outlineVariant : AppTheme.borderColor),
                ),
                child: ClipRRect(
                  borderRadius: BorderRadius.circular(14),
                  child: _isLoadingImage
                      ? const SizedBox(
                          height: 220,
                          child: Center(
                            child: CircularProgressIndicator(strokeWidth: 2.5),
                          ),
                        )
                      : (_imageBytes != null
                          ? InteractiveViewer(
                              minScale: 1.0,
                              maxScale: 4.0,
                              child: Center(
                                child: Image.memory(
                                  _imageBytes!,
                                  fit: BoxFit.contain,
                                ),
                              ),
                            )
                          : SizedBox(
                              height: 180,
                              child: Center(
                                child: Column(
                                  mainAxisAlignment: MainAxisAlignment.center,
                                  children: [
                                    const Icon(Icons.broken_image_rounded, size: 40, color: Colors.grey),
                                    const SizedBox(height: 8),
                                    Text(
                                      _errorMessage ?? loc.get('admin_error_loading'),
                                      style: const TextStyle(fontSize: 12, color: Colors.grey),
                                      textAlign: TextAlign.center,
                                    ),
                                    const SizedBox(height: 8),
                                    TextButton.icon(
                                      onPressed: _fetchImageBytes,
                                      icon: const Icon(Icons.refresh_rounded, size: 16),
                                      label: Text(loc.get('btn_retry')),
                                    ),
                                  ],
                                ),
                              ),
                            )),
                ),
              ),
            ] else ...[
              Container(
                padding: const EdgeInsets.all(20),
                decoration: BoxDecoration(
                  color: isDark ? const Color(0xFF1E332B) : const Color(0xFFF8FAF8),
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(color: isDark ? theme.colorScheme.outlineVariant : AppTheme.borderColor),
                ),
                child: Column(
                  children: [
                    Icon(
                      widget.isPdf ? Icons.picture_as_pdf_rounded : Icons.insert_drive_file_rounded,
                      size: 54,
                      color: widget.isPdf ? const Color(0xFFDC2626) : AppTheme.primary,
                    ),
                    const SizedBox(height: 12),
                    Text(
                      widget.fileName,
                      style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.bold),
                      textAlign: TextAlign.center,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                    ),
                    const SizedBox(height: 4),
                    Text(
                      '${widget.fileSizeKb} KB',
                      style: TextStyle(
                        fontSize: 12,
                        color: isDark ? Colors.white60 : Colors.black54,
                      ),
                    ),
                    const SizedBox(height: 16),
                    if (widget.isPdf)
                      SizedBox(
                        width: double.infinity,
                        child: ElevatedButton.icon(
                          style: ElevatedButton.styleFrom(
                            backgroundColor: const Color(0xFFDC2626),
                            foregroundColor: Colors.white,
                            padding: const EdgeInsets.symmetric(vertical: 12),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                          ),
                          onPressed: _isOpenPdfLoading ? null : () => _handleOpenPdf(loc),
                          icon: _isOpenPdfLoading
                              ? const SizedBox(
                                  width: 18,
                                  height: 18,
                                  child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2),
                                )
                              : const Icon(Icons.open_in_new_rounded, size: 18),
                          label: Text(
                            _isOpenPdfLoading
                                ? loc.get('admin_btn_loading_pdf')
                                : loc.get('admin_btn_open_pdf'),
                            style: const TextStyle(fontSize: 13, fontWeight: FontWeight.bold),
                          ),
                        ),
                      ),
                  ],
                ),
              ),
            ],
            const SizedBox(height: 16),

            // Close button
            OutlinedButton(
              style: OutlinedButton.styleFrom(
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                padding: const EdgeInsets.symmetric(vertical: 12),
              ),
              onPressed: () => Navigator.of(context).pop(),
              child: Text(loc.get('btn_close')),
            ),
          ],
        ),
      ),
    );
  }
}

