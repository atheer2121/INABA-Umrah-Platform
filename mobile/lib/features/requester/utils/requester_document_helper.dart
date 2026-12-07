import 'dart:convert';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../core/services/platform_channel_service.dart';

/// Supporting Document Representation for Requester Uploads (Phase M2.4)
class SelectedDocument {
  final String fileName;
  final int fileSize; // in bytes
  final String mimeType;
  final List<int> bytes;

  const SelectedDocument({
    required this.fileName,
    required this.fileSize,
    required this.mimeType,
    required this.bytes,
  });

  /// Canonical maximum file size (5 MB = 5,242,880 bytes) per backend RequestDocumentService
  static const int maxFileSizeBytes = 5242880;

  bool get isSizeValid => fileSize > 0 && fileSize <= maxFileSizeBytes;

  /// Returns friendly formatted size string
  String get formattedSize {
    if (fileSize < 1024) return '$fileSize B';
    if (fileSize < 1024 * 1024) {
      return '${(fileSize / 1024).toStringAsFixed(1)} KB';
    }
    return '${(fileSize / (1024 * 1024)).toStringAsFixed(1)} MB';
  }
}

/// Helper for document picking and pre-verified test sample document generation.
/// Guarantees that documents generated have valid magic headers recognized by backend finfo.
class RequesterDocumentHelper {
  RequesterDocumentHelper._();

  /// Generates a valid minimal PDF buffer with valid PDF-1.4 header and trailer
  static List<int> createSamplePdfBytes(String title) {
    final pdfContent = '%PDF-1.4\n'
        '1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n'
        '2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n'
        '3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R >> endobj\n'
        '4 0 obj << /Length 55 >> stream\n'
        'BT /F1 12 Tf 72 712 Td ($title - INABA Official Document) Tj ET\n'
        'endstream endobj\n'
        'xref\n'
        '0 5\n'
        '0000000000 65535 f \n'
        '0000000010 00000 n \n'
        '0000000060 00000 n \n'
        '0000000117 00000 n \n'
        '0000000210 00000 n \n'
        'trailer << /Size 5 /Root 1 0 R >>\n'
        'startxref\n'
        '315\n'
        '%%EOF\n';
    return utf8.encode(pdfContent);
  }

  /// Generates a valid minimal JPEG buffer with standard SOI/APP0/EOI markers
  static List<int> createSampleJpgBytes() {
    return <int>[
      0xFF, 0xD8, // SOI (Start of Image)
      0xFF, 0xE0, 0x00, 0x10, // APP0 marker length 16
      0x4A, 0x46, 0x49, 0x46, 0x00, // "JFIF\0"
      0x01, 0x01, 0x00, 0x00, 0x01, 0x00, 0x01, 0x00, 0x00,
      0xFF, 0xDB, 0x00, 0x43, 0x00, // DQT
      ...List.filled(64, 0x10),
      0xFF, 0xC0, 0x00, 0x0B, 0x08, 0x00, 0x01, 0x00, 0x01, 0x01, 0x01, 0x11, 0x00, // SOF0 (1x1 pixel)
      0xFF, 0xDA, 0x00, 0x08, 0x01, 0x01, 0x00, 0x00, 0x3F, 0x00, // SOS
      0x7F, // Dummy scan byte
      0xFF, 0xD9, // EOI (End of Image)
    ];
  }

  /// Shows a modal dialog for selecting or attaching a document
  static Future<SelectedDocument?> showDocumentSelectorDialog({
    required BuildContext context,
    required String docSlotTitle,
    required String defaultDocType, // 'death_certificate', 'medical_report', 'beneficiary_id', 'other'
  }) async {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;

    return showModalBottomSheet<SelectedDocument>(
      context: context,
      isScrollControlled: true,
      backgroundColor: colorScheme.surface,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) {
        return SafeArea(
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 16),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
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
                  docSlotTitle,
                  style: TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.bold,
                    color: colorScheme.onSurface,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  '${loc.get('label_file_size')}: ${loc.get('badge_required')} (Max 5 MB — PDF / JPG / PNG)',
                  style: TextStyle(
                    fontSize: 12,
                    color: colorScheme.onSurfaceVariant,
                  ),
                ),
                const SizedBox(height: 16),
                const Divider(height: 1),
                const SizedBox(height: 8),

                // Option 1: Genuine Device Document Picker (PDF / Image)
                ListTile(
                  leading: Container(
                    padding: const EdgeInsets.all(8),
                    decoration: BoxDecoration(
                      color: const Color(0xFF0E4D34).withValues(alpha: 0.1),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: const Icon(Icons.folder_open_rounded, color: Color(0xFF0E4D34), size: 22),
                  ),
                  title: Text(
                    loc.isAr
                        ? 'اختيار مستند من ملفات الجهاز (PDF / صور)'
                        : (loc.isUr
                            ? 'ڈیوائس کی فائلوں سے دستاویز منتخب کریں (PDF / تصاویر)'
                            : (loc.isId ? 'Pilih Dokumen dari Berkas Perangkat (PDF / Gambar)' : 'Pick Document from Device (PDF / Image)')),
                    style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13.5),
                  ),
                  subtitle: Text(
                    loc.isAr
                        ? 'تصفح ذاكرة الجهاز واختيار المستند المطلوب'
                        : (loc.isUr
                            ? 'ڈیوائس کی میموری براؤز کریں اور مطلوبہ فائل منتخب کریں'
                            : (loc.isId ? 'Jelajahi penyimpanan dan pilih berkas yang diperlukan' : 'Browse storage and select the required file')),
                    style: TextStyle(fontSize: 11, color: colorScheme.onSurfaceVariant),
                  ),
                  onTap: () async {
                    final result = await PlatformChannelService.pickDocument();
                    if (result != null && result['bytes'] != null) {
                      final rawBytes = result['bytes'];
                      final bytes = rawBytes is Uint8List
                          ? rawBytes
                          : Uint8List.fromList(List<int>.from(rawBytes as List));
                      final name = (result['fileName'] as String?) ?? '${defaultDocType}_doc.pdf';
                      final mime = (result['mimeType'] as String?) ?? 'application/pdf';
                      if (ctx.mounted) {
                        Navigator.of(ctx).pop(
                          SelectedDocument(
                            fileName: name,
                            fileSize: bytes.length,
                            mimeType: mime,
                            bytes: bytes,
                          ),
                        );
                      }
                    }
                  },
                ),

                // Option 2: Gallery Image Picker
                ListTile(
                  leading: Container(
                    padding: const EdgeInsets.all(8),
                    decoration: BoxDecoration(
                      color: Colors.blue.withValues(alpha: 0.1),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: const Icon(Icons.photo_library_outlined, color: Colors.blue, size: 22),
                  ),
                  title: Text(
                    loc.isAr
                        ? 'اختيار صورة من معرض الصور'
                        : (loc.isUr
                            ? 'تصاویر کی گیلری سے منتخب کریں'
                            : (loc.isId ? 'Pilih Gambar dari Galeri' : 'Select from Photo Gallery')),
                    style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13.5),
                  ),
                  subtitle: Text(
                    loc.isAr
                        ? 'استعراض واختيار صورة المستند من المعرض'
                        : (loc.isUr
                            ? 'گیلری سے مطلوبہ دستاویز کی تصویر منتخب کریں'
                            : (loc.isId ? 'Jelajahi dan pilih foto dokumen dari galeri' : 'Browse and select document image from gallery')),
                    style: TextStyle(fontSize: 11, color: colorScheme.onSurfaceVariant),
                  ),
                  onTap: () async {
                    final result = await PlatformChannelService.pickImage();
                    if (result != null && result['bytes'] != null) {
                      final rawBytes = result['bytes'];
                      final bytes = rawBytes is Uint8List
                          ? rawBytes
                          : Uint8List.fromList(List<int>.from(rawBytes as List));
                      final name = (result['fileName'] as String?) ?? '${defaultDocType}_image.jpg';
                      final mime = (result['mimeType'] as String?) ?? 'image/jpeg';
                      if (ctx.mounted) {
                        Navigator.of(ctx).pop(
                          SelectedDocument(
                            fileName: name,
                            fileSize: bytes.length,
                            mimeType: mime,
                            bytes: bytes,
                          ),
                        );
                      }
                    }
                  },
                ),

                // Option 3: Camera Capture
                ListTile(
                  leading: Container(
                    padding: const EdgeInsets.all(8),
                    decoration: BoxDecoration(
                      color: const Color(0xFFC59B27).withValues(alpha: 0.15),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: const Icon(Icons.camera_alt_outlined, color: Color(0xFF854D0E), size: 22),
                  ),
                  title: Text(
                    loc.isAr
                        ? 'التقاط صورة المستند عبر الكاميرا'
                        : (loc.isUr
                            ? 'کیمرے سے دستاویز کی تصویر لیں'
                            : (loc.isId ? 'Ambil Foto Dokumen dengan Kamera' : 'Capture Document with Camera')),
                    style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13.5),
                  ),
                  subtitle: Text(
                    loc.isAr
                        ? 'استخدام كاميرا الجهاز لتصوير المستند فورياً'
                        : (loc.isUr
                            ? 'دستاویز کی فوری تصویر لینے کے لیے کیمرہ استعمال کریں'
                            : (loc.isId ? 'Gunakan kamera perangkat untuk memotret dokumen' : 'Take a photo of the document using camera')),
                    style: TextStyle(fontSize: 11, color: colorScheme.onSurfaceVariant),
                  ),
                  onTap: () async {
                    final result = await PlatformChannelService.captureCamera();
                    if (result != null && result['bytes'] != null) {
                      final rawBytes = result['bytes'];
                      final bytes = rawBytes is Uint8List
                          ? rawBytes
                          : Uint8List.fromList(List<int>.from(rawBytes as List));
                      final name = (result['fileName'] as String?) ?? '${defaultDocType}_scan.jpg';
                      final mime = (result['mimeType'] as String?) ?? 'image/jpeg';
                      if (ctx.mounted) {
                        Navigator.of(ctx).pop(
                          SelectedDocument(
                            fileName: name,
                            fileSize: bytes.length,
                            mimeType: mime,
                            bytes: bytes,
                          ),
                        );
                      }
                    }
                  },
                ),

                const Divider(height: 12),

                // Option 4: Verified Test Sample Fallback (Testing Mode)
                Theme(
                  data: theme.copyWith(dividerColor: Colors.transparent),
                  child: ExpansionTile(
                    tilePadding: const EdgeInsets.symmetric(horizontal: 12),
                    leading: const Icon(Icons.science_outlined, size: 20),
                    title: Text(
                      loc.isAr ? 'استخدام نموذج اختباري سريع (بيئة الاختبار)' : 'Use Quick Test Sample (Test Mode)',
                      style: TextStyle(fontSize: 12, color: colorScheme.onSurfaceVariant),
                    ),
                    children: [
                      ListTile(
                        dense: true,
                        leading: const Icon(Icons.picture_as_pdf_outlined, color: Colors.red, size: 20),
                        title: Text(
                          loc.get('use_sample_pdf'),
                          style: const TextStyle(fontWeight: FontWeight.w500, fontSize: 13),
                        ),
                        subtitle: Text(
                          '${defaultDocType}_verified.pdf (PDF — 380 B)',
                          style: TextStyle(fontSize: 11, color: colorScheme.onSurfaceVariant),
                        ),
                        onTap: () {
                          final bytes = createSamplePdfBytes(docSlotTitle);
                          Navigator.of(ctx).pop(
                            SelectedDocument(
                              fileName: '${defaultDocType}_verified.pdf',
                              fileSize: bytes.length,
                              mimeType: 'application/pdf',
                              bytes: bytes,
                            ),
                          );
                        },
                      ),
                      ListTile(
                        dense: true,
                        leading: const Icon(Icons.image_outlined, color: Colors.blue, size: 20),
                        title: Text(
                          loc.get('use_sample_jpg'),
                          style: const TextStyle(fontWeight: FontWeight.w500, fontSize: 13),
                        ),
                        subtitle: Text(
                          '${defaultDocType}_scan.jpg (JPEG — 112 B)',
                          style: TextStyle(fontSize: 11, color: colorScheme.onSurfaceVariant),
                        ),
                        onTap: () {
                          final bytes = createSampleJpgBytes();
                          Navigator.of(ctx).pop(
                            SelectedDocument(
                              fileName: '${defaultDocType}_scan.jpg',
                              fileSize: bytes.length,
                              mimeType: 'image/jpeg',
                              bytes: bytes,
                            ),
                          );
                        },
                      ),
                    ],
                  ),
                ),

                const SizedBox(height: 8),
              ],
            ),
          ),
        );
      },
    );
  }
}
