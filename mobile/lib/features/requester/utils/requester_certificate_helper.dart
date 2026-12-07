import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../../core/config/api_config.dart';
import '../../../core/services/platform_channel_service.dart';
import '../models/requester_request_details_model.dart';
import '../services/requester_service.dart';
import 'requester_certificate_stub.dart'
    if (dart.library.js_interop) 'requester_certificate_web.dart' as cert_platform;

/// Helper for official completion certificate operations (View, Download, Print)
/// Strictly connects to existing backend certificate resources without fabricating mock certificates.
class RequesterCertificateHelper {
  RequesterCertificateHelper._();

  /// View official certificate served by the backend
  static Future<void> viewCertificate({
    required BuildContext context,
    required int requestId,
    required RequestCertificateSummaryModel certificate,
    required String beneficiaryName,
  }) async {
    final webUrl = ApiConfig.getCertificateWebUrl(requestId);

    if (kIsWeb) {
      cert_platform.platformOpenUrl(webUrl);
      return;
    }

    // On mobile / desktop platforms, present the official metadata sheet with the server link
    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (ctx) {
        final loc = AppLocalizations.of(ctx);
        final theme = Theme.of(ctx);
        final colorScheme = theme.colorScheme;
        final isDark = theme.brightness == Brightness.dark;

        return SafeArea(
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 16),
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
                const SizedBox(height: 18),

                // Header
                Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.all(10),
                      decoration: BoxDecoration(
                        color: isDark ? const Color(0xFF2E2714) : const Color(0xFFFAF6EB),
                        shape: BoxShape.circle,
                        border: Border.all(color: AppTheme.accentGold, width: 1.5),
                      ),
                      child: const Icon(Icons.card_membership_rounded, color: AppTheme.accentGold, size: 24),
                    ),
                    const SizedBox(width: 14),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            loc.isAr ? 'شهادة إتمام العمرة المعتمدة' : 'Official Completion Certificate',
                            style: TextStyle(
                              fontSize: 16,
                              fontWeight: FontWeight.bold,
                              color: isDark ? AppTheme.darkTextMain : AppTheme.primaryDark,
                            ),
                          ),
                          const SizedBox(height: 2),
                          Row(
                            children: [
                              Expanded(
                                child: Text(
                                  certificate.certificateNumber,
                                  style: const TextStyle(
                                    fontSize: 13,
                                    fontWeight: FontWeight.bold,
                                    fontFamily: 'monospace',
                                    color: AppTheme.accentGold,
                                  ),
                                ),
                              ),
                              IconButton(
                                icon: const Icon(Icons.copy_rounded, size: 16, color: AppTheme.accentGold),
                                padding: EdgeInsets.zero,
                                constraints: const BoxConstraints(),
                                tooltip: loc.isAr ? 'نسخ رقم الشهادة' : 'Copy Certificate Number',
                                onPressed: () {
                                  Clipboard.setData(ClipboardData(text: certificate.certificateNumber));
                                  ScaffoldMessenger.of(ctx).showSnackBar(
                                    SnackBar(
                                      content: Text(loc.isAr
                                          ? 'تم نسخ رقم الشهادة بنجاح'
                                          : 'Certificate number copied to clipboard'),
                                      duration: const Duration(seconds: 2),
                                    ),
                                  );
                                },
                              ),
                            ],
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 16),

                // Official Details Card
                Container(
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    color: isDark ? const Color(0xFF14241C) : const Color(0xFFFCFBF7),
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(
                      color: isDark ? AppTheme.accentGold.withValues(alpha: 0.3) : const Color(0xFFE8E2D2),
                    ),
                  ),
                  child: Column(
                    children: [
                      _buildMetaRow(
                        loc.isAr ? 'المستفيد' : 'Beneficiary',
                        beneficiaryName,
                        colorScheme,
                        isBold: true,
                      ),
                      const Divider(height: 16),
                      _buildMetaRow(
                        loc.isAr ? 'تاريخ الإصدار' : 'Issued At',
                        certificate.issuedAt.isNotEmpty ? certificate.issuedAt : '—',
                        colorScheme,
                      ),
                      const Divider(height: 16),
                      _buildMetaRow(
                        loc.isAr ? 'حالة الاعتماد' : 'Verification',
                        loc.isAr ? 'معتمدة وموثقة نظامياً ✓' : 'Officially Verified ✓',
                        colorScheme,
                        valueColor: const Color(0xFF0E4D34),
                      ),
                      if (certificate.verificationHashQr.isNotEmpty) ...[
                        const Divider(height: 16),
                        Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Text(
                                  loc.isAr ? 'رمز التحقق الرقمي المشفر' : 'Digital Verification Hash',
                                  style: TextStyle(
                                    fontSize: 12.5,
                                    color: colorScheme.onSurfaceVariant,
                                  ),
                                ),
                                TextButton.icon(
                                  style: TextButton.styleFrom(
                                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                                    visualDensity: VisualDensity.compact,
                                  ),
                                  icon: const Icon(Icons.copy_rounded, size: 14),
                                  label: Text(
                                    loc.isAr ? 'نسخ الرمز' : 'Copy Hash',
                                    style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.bold),
                                  ),
                                  onPressed: () {
                                    Clipboard.setData(ClipboardData(text: certificate.verificationHashQr));
                                    ScaffoldMessenger.of(ctx).showSnackBar(
                                      SnackBar(
                                        content: Text(loc.isAr
                                            ? 'تم نسخ رمز التحقق الرقمي بنجاح'
                                            : 'Verification hash copied to clipboard'),
                                        duration: const Duration(seconds: 2),
                                      ),
                                    );
                                  },
                                ),
                              ],
                            ),
                            const SizedBox(height: 4),
                            Container(
                              width: double.infinity,
                              padding: const EdgeInsets.all(8),
                              decoration: BoxDecoration(
                                color: colorScheme.surfaceContainerHighest.withValues(alpha: 0.4),
                                borderRadius: BorderRadius.circular(8),
                                border: Border.all(color: colorScheme.outlineVariant.withValues(alpha: 0.4)),
                              ),
                              child: SelectableText(
                                certificate.verificationHashQr,
                                style: const TextStyle(
                                  fontSize: 10.5,
                                  fontFamily: 'monospace',
                                  height: 1.4,
                                ),
                              ),
                            ),
                          ],
                        ),
                      ],
                    ],
                  ),
                ),
                const SizedBox(height: 16),

                // Direct Server URL row
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: colorScheme.surfaceContainerHighest.withValues(alpha: 0.5),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Row(
                    children: [
                      const Icon(Icons.link, size: 18),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Text(
                          webUrl,
                          style: const TextStyle(fontSize: 11, fontFamily: 'monospace'),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                      IconButton(
                        icon: const Icon(Icons.copy, size: 16),
                        tooltip: loc.isAr ? 'نسخ الرابط' : 'Copy URL',
                        onPressed: () {
                          Clipboard.setData(ClipboardData(text: webUrl));
                          ScaffoldMessenger.of(ctx).showSnackBar(
                            SnackBar(
                              content: Text(loc.isAr ? 'تم نسخ رابط الشهادة' : 'Certificate URL copied'),
                              duration: const Duration(seconds: 2),
                            ),
                          );
                        },
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 20),

                // Actions
                Row(
                  children: [
                    Expanded(
                      child: OutlinedButton.icon(
                        icon: const Icon(Icons.download_rounded, size: 18),
                        label: Text(loc.isAr ? 'تنزيل PDF' : 'Download PDF'),
                        onPressed: () {
                          Navigator.of(ctx).pop();
                          downloadCertificate(
                            context: context,
                            requestId: requestId,
                            certificateNumber: certificate.certificateNumber,
                          );
                        },
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: ElevatedButton.icon(
                        icon: const Icon(Icons.print_rounded, size: 18),
                        label: Text(loc.isAr ? 'طباعة' : 'Print'),
                        onPressed: () {
                          Navigator.of(ctx).pop();
                          printCertificate(
                            context: context,
                            requestId: requestId,
                            certificateNumber: certificate.certificateNumber,
                          );
                        },
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  /// Download official binary PDF from backend
  static Future<void> downloadCertificate({
    required BuildContext context,
    required int requestId,
    required String certificateNumber,
  }) async {
    final loc = AppLocalizations.of(context);
    final messenger = ScaffoldMessenger.of(context);

    messenger.showSnackBar(
      SnackBar(
        content: Row(
          children: [
            const SizedBox(
              width: 18,
              height: 18,
              child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Text(
                loc.isAr ? 'جاري تنزيل ملف الشهادة الرقمي (PDF)...' : 'Downloading official certificate PDF...',
              ),
            ),
          ],
        ),
        duration: const Duration(seconds: 3),
      ),
    );

    try {
      final service = RequesterService();
      final Uint8List pdfBytes = await service.downloadCertificatePdfBytes(requestId);

      if (pdfBytes.isEmpty) {
        throw StateError(loc.isAr ? 'ملف الشهادة المسترجع فارغ' : 'Retrieved certificate file is empty');
      }

      final safeNumber = certificateNumber.replaceAll(RegExp(r'[^a-zA-Z0-9_\-]'), '_');
      final fileName = 'INABA-Certificate-$safeNumber.pdf';

      if (kIsWeb) {
        cert_platform.platformDownloadPdfBytes(pdfBytes, fileName);
      } else {
        await PlatformChannelService.openPdf(bytes: pdfBytes, fileName: fileName);
      }

      final sizeKb = (pdfBytes.length / 1024).toStringAsFixed(1);

      messenger.showSnackBar(
        SnackBar(
          backgroundColor: const Color(0xFF0E4D34),
          content: Row(
            children: [
              const Icon(Icons.check_circle_rounded, color: Colors.white),
              const SizedBox(width: 10),
              Expanded(
                child: Text(
                  loc.isAr
                      ? 'تم تنزيل ومعاينة الشهادة بنجاح ($fileName — $sizeKb KB)'
                      : 'Certificate downloaded & opened successfully ($fileName — $sizeKb KB)',
                ),
              ),
            ],
          ),
          duration: const Duration(seconds: 4),
        ),
      );
    } catch (e) {
      messenger.showSnackBar(
        SnackBar(
          backgroundColor: Colors.red.shade800,
          content: Text(
            loc.isAr ? 'تعذر تنزيل الشهادة: $e' : 'Failed to download certificate: $e',
          ),
          duration: const Duration(seconds: 4),
        ),
      );
    }
  }

  /// Print official certificate via system print spooler or web print
  static Future<void> printCertificate({
    required BuildContext context,
    required int requestId,
    required String certificateNumber,
  }) async {
    final loc = AppLocalizations.of(context);
    final messenger = ScaffoldMessenger.of(context);
    final webUrl = ApiConfig.getCertificateWebUrl(requestId);

    if (kIsWeb) {
      cert_platform.platformPrintUrl(webUrl);
      return;
    }

    messenger.showSnackBar(
      SnackBar(
        content: Row(
          children: [
            const SizedBox(
              width: 18,
              height: 18,
              child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Text(
                loc.isAr ? 'جاري تجهيز الشهادة لأمر الطباعة...' : 'Preparing certificate for printing...',
              ),
            ),
          ],
        ),
        duration: const Duration(seconds: 2),
      ),
    );

    try {
      final service = RequesterService();
      final Uint8List pdfBytes = await service.downloadCertificatePdfBytes(requestId);
      if (pdfBytes.isEmpty) {
        throw StateError(loc.isAr ? 'ملف الشهادة فارغ' : 'Certificate file is empty');
      }
      final safeNumber = certificateNumber.replaceAll(RegExp(r'[^a-zA-Z0-9_\-]'), '_');
      final printed = await PlatformChannelService.printPdf(
        bytes: pdfBytes,
        jobName: 'INABA-Certificate-$safeNumber',
      );
      if (!printed) {
        // Fallback to opening PDF viewer
        await PlatformChannelService.openPdf(
          bytes: pdfBytes,
          fileName: 'INABA-Certificate-$safeNumber.pdf',
        );
      }
    } catch (e) {
      messenger.showSnackBar(
        SnackBar(
          backgroundColor: Colors.red.shade800,
          content: Text(
            loc.isAr ? 'تعذر إرسال أمر الطباعة: $e' : 'Failed to dispatch print job: $e',
          ),
          action: SnackBarAction(
            label: loc.isAr ? 'نسخ الرابط' : 'Copy Link',
            textColor: Colors.white,
            onPressed: () {
              Clipboard.setData(ClipboardData(text: webUrl));
            },
          ),
          duration: const Duration(seconds: 4),
        ),
      );
    }
  }

  static Widget _buildMetaRow(
    String label,
    String value,
    ColorScheme colorScheme, {
    bool isBold = false,
    bool isMonospace = false,
    Color? valueColor,
  }) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: TextStyle(
            fontSize: 12.5,
            color: colorScheme.onSurfaceVariant,
          ),
        ),
        const SizedBox(width: 12),
        Flexible(
          child: Text(
            value,
            textAlign: TextAlign.end,
            style: TextStyle(
              fontSize: 13,
              fontWeight: isBold ? FontWeight.bold : FontWeight.w600,
              fontFamily: isMonospace ? 'monospace' : null,
              color: valueColor ?? colorScheme.onSurface,
            ),
          ),
        ),
      ],
    );
  }
}
