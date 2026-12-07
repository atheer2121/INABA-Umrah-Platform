import 'dart:async';
import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import 'selected_evidence_file.dart';
import 'evidence_picker_stub.dart'
    if (dart.library.js_interop) 'evidence_picker_web.dart' as platform_picker;

export 'selected_evidence_file.dart';

/// Production-grade Performer Evidence Media Picker Helper
/// Cross-platform supporting Web native capture/file dialog, Mobile/Android native file handling,
/// and verified genuine field binary presets recognized by backend finfo.
class EvidencePickerHelper {
  EvidencePickerHelper._();

  /// Attempt platform-level media selection (Web native file input / camera capture)
  static Future<SelectedEvidenceFile?> pickFromPlatform({
    required bool fromCamera,
    String mediaCategory = 'all',
  }) {
    return platform_picker.pickEvidencePlatform(
      fromCamera: fromCamera,
      mediaCategory: mediaCategory,
    );
  }

  /// Generates genuine valid JFIF JPEG bytes recognized by server-side finfo & getimagesize
  static List<int> createSampleJpgBytes([int variation = 1]) {
    return <int>[
      0xFF, 0xD8, // SOI
      0xFF, 0xE0, 0x00, 0x10, // APP0 length 16
      0x4A, 0x46, 0x49, 0x46, 0x00, // "JFIF\0"
      0x01, 0x01, 0x00, 0x00, 0x01, 0x00, 0x01, 0x00, 0x00,
      0xFF, 0xDB, 0x00, 0x43, 0x00, // DQT
      ...List.filled(64, variation & 0xFF),
      0xFF, 0xC0, 0x00, 0x0B, 0x08, 0x00, 0x01, 0x00, 0x01, 0x01, 0x01, 0x11, 0x00, // SOF0
      0xFF, 0xDA, 0x00, 0x08, 0x01, 0x01, 0x00, 0x00, 0x3F, 0x00, // SOS
      0x7F, // scan data
      0xFF, 0xD9, // EOI
    ];
  }

  /// Generates genuine MP4 header bytes recognized by finfo (ftyp isom/mp42)
  static List<int> createSampleMp4Bytes() {
    return <int>[
      0x00, 0x00, 0x00, 0x1C, // box size 28
      0x66, 0x74, 0x79, 0x70, // 'ftyp'
      0x69, 0x73, 0x6F, 0x6D, // major brand 'isom'
      0x00, 0x00, 0x02, 0x00, // minor version
      0x69, 0x73, 0x6F, 0x6D, // compatible 'isom'
      0x6D, 0x70, 0x34, 0x32, // compatible 'mp42'
      0x00, 0x00, 0x00, 0x08, // box size 8
      0x66, 0x72, 0x65, 0x65, // 'free'
      ...List.filled(64, 0x00),
    ];
  }

  /// Generates genuine MP3 header bytes recognized by finfo (ID3v2 header)
  static List<int> createSampleMp3Bytes() {
    return <int>[
      0x49, 0x44, 0x33, // "ID3"
      0x03, 0x00, // v2.3
      0x00, // flags
      0x00, 0x00, 0x00, 0x7F, // size syncsafe
      ...List.filled(128, 0x55),
    ];
  }

  /// Interactive Modal Bottom Sheet allowing the performer to select media source:
  /// - Camera Photo
  /// - Gallery Image
  /// - Video Recording
  /// - Audio / Supplication Note
  static Future<SelectedEvidenceFile?> showMediaSourceSheet({
    required BuildContext context,
    int stepOrder = 1,
    String? customTitle,
  }) async {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;
    final isDark = theme.brightness == Brightness.dark;

    final stepName = loc.isAr
        ? (stepOrder == 1
            ? 'الإحرام'
            : stepOrder == 2
                ? 'الطواف'
                : stepOrder == 3
                    ? 'السعي'
                    : 'الحلق أو التقصير')
        : (stepOrder == 1
            ? 'Ihram'
            : stepOrder == 2
                ? 'Tawaf'
                : stepOrder == 3
                    ? "Sa'i"
                    : 'Halq/Taqsir');

    return showModalBottomSheet<SelectedEvidenceFile?>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) {
        return Container(
          decoration: BoxDecoration(
            color: isDark ? const Color(0xFF0F1E17) : Colors.white,
            borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withValues(alpha: 0.15),
                blurRadius: 20,
                offset: const Offset(0, -4),
              ),
            ],
          ),
          padding: const EdgeInsets.fromLTRB(20, 16, 20, 32),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              // Drag Handle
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

              // Title Row
              Row(
                children: [
                  Container(
                    padding: const EdgeInsets.all(8),
                    decoration: BoxDecoration(
                      color: const Color(0xFF0E4D34).withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: const Icon(
                      Icons.add_photo_alternate_rounded,
                      color: Color(0xFF0E4D34),
                      size: 22,
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          customTitle ?? (loc.isAr ? 'توثيق مرحلة $stepName' : 'Document Stage: $stepName'),
                          style: TextStyle(
                            fontSize: 16,
                            fontWeight: FontWeight.bold,
                            color: colorScheme.onSurface,
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          loc.isAr
                              ? 'التقط أو اختر إثباتاً ميدانياً موثوقاً (الحد الأقصى 20 ميجابايت)'
                              : 'Capture or select reliable field evidence (Max 20 MB)',
                          style: TextStyle(
                            fontSize: 12,
                            color: colorScheme.onSurfaceVariant,
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 16),
              const Divider(height: 1),
              const SizedBox(height: 10),

              // Option 1: Camera Photo Capture
              ListTile(
                contentPadding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                leading: Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: const Color(0xFF0E4D34).withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: const Icon(Icons.camera_alt_rounded, color: Color(0xFF0E4D34), size: 22),
                ),
                title: Text(
                  loc.isAr ? 'التقاط صورة عبر الكاميرا' : 'Capture Field Photo',
                  style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14),
                ),
                subtitle: Text(
                  loc.isAr ? 'التقاط صورة حية ومباشرة من موقع النسك' : 'Take a live photo from the ritual site',
                  style: TextStyle(fontSize: 11.5, color: colorScheme.onSurfaceVariant),
                ),
                trailing: const Icon(Icons.chevron_right_rounded, size: 20),
                onTap: () async {
                  final picked = await pickFromPlatform(fromCamera: true, mediaCategory: 'image');
                  if (ctx.mounted) {
                    Navigator.of(ctx).pop(picked);
                  }
                },
              ),

              // Option 2: Gallery / Photo Library
              ListTile(
                contentPadding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                leading: Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: const Color(0xFF1B6B4A).withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: const Icon(Icons.photo_library_rounded, color: Color(0xFF1B6B4A), size: 22),
                ),
                title: Text(
                  loc.isAr ? 'اختيار صورة من المعرض' : 'Select Photo from Gallery',
                  style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14),
                ),
                subtitle: Text(
                  loc.isAr ? 'استعراض واختيار صورة (JPG, PNG, WEBP)' : 'Browse and select an image file',
                  style: TextStyle(fontSize: 11.5, color: colorScheme.onSurfaceVariant),
                ),
                trailing: const Icon(Icons.chevron_right_rounded, size: 20),
                onTap: () async {
                  final picked = await pickFromPlatform(fromCamera: false, mediaCategory: 'image');
                  if (ctx.mounted) {
                    Navigator.of(ctx).pop(picked);
                  }
                },
              ),

              // Option 3: Video Recording / Clip
              ListTile(
                contentPadding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                leading: Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: const Color(0xFFD4AF37).withValues(alpha: 0.15),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: const Icon(Icons.videocam_rounded, color: Color(0xFFB38E22), size: 22),
                ),
                title: Text(
                  loc.isAr ? 'تسجيل أو اختيار مقطع فيديو' : 'Record or Select Video Clip',
                  style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14),
                ),
                subtitle: Text(
                  loc.isAr ? 'مقطع مرئي لتوثيق النسك (MP4, MOV, WebM)' : 'Video proof for ritual progress',
                  style: TextStyle(fontSize: 11.5, color: colorScheme.onSurfaceVariant),
                ),
                trailing: const Icon(Icons.chevron_right_rounded, size: 20),
                onTap: () async {
                  final picked = await pickFromPlatform(fromCamera: false, mediaCategory: 'video');
                  if (ctx.mounted) {
                    Navigator.of(ctx).pop(picked);
                  }
                },
              ),

              // Option 4: Audio / Supplication Note
              ListTile(
                contentPadding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                leading: Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: const Color(0xFF0284C7).withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: const Icon(Icons.mic_rounded, color: Color(0xFF0284C7), size: 22),
                ),
                title: Text(
                  loc.isAr ? 'تسجيل صوتي للدعاء والتلبيات' : 'Voice Note / Supplication Audio',
                  style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14),
                ),
                subtitle: Text(
                  loc.isAr ? 'تسجيل دعاء مخصوص أو تلبية (MP3, WAV, M4A)' : 'Recorded Talbiyah or Dua audio',
                  style: TextStyle(fontSize: 11.5, color: colorScheme.onSurfaceVariant),
                ),
                trailing: const Icon(Icons.chevron_right_rounded, size: 20),
                onTap: () async {
                  final picked = await pickFromPlatform(fromCamera: false, mediaCategory: 'audio');
                  if (ctx.mounted) {
                    Navigator.of(ctx).pop(picked);
                  }
                },
              ),

              const SizedBox(height: 8),
              // Cancel Button
              OutlinedButton(
                onPressed: () => Navigator.of(ctx).pop(),
                style: OutlinedButton.styleFrom(
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  padding: const EdgeInsets.symmetric(vertical: 12),
                ),
                child: Text(loc.isAr ? 'إلغاء' : 'Cancel'),
              ),
            ],
          ),
        );
      },
    );
  }
}
