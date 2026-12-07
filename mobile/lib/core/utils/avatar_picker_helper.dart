import 'dart:async';
import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import 'selected_avatar_file.dart';
import 'avatar_picker_stub.dart'
    if (dart.library.js_interop) 'avatar_picker_web.dart' as platform_picker;

export 'selected_avatar_file.dart';

/// Central cross-platform profile avatar picker helper.
/// Supports native Web/Camera input, mobile platform fallback, and verified JPEG samples.
class AvatarPickerHelper {
  AvatarPickerHelper._();

  /// Attempt platform-level image selection (Web native file input / camera capture)
  static Future<SelectedAvatarFile?> pickFromPlatform({required bool fromCamera}) {
    return platform_picker.pickAvatarImagePlatform(fromCamera: fromCamera);
  }

  /// Generates a valid minimal JPEG buffer with standard SOI/APP0/EOI markers recognized by finfo
  static List<int> createSampleJpgBytes([int variation = 1]) {
    // Standard valid 1x1 JFIF JPEG structure
    return <int>[
      0xFF, 0xD8, // SOI (Start of Image)
      0xFF, 0xE0, 0x00, 0x10, // APP0 marker length 16
      0x4A, 0x46, 0x49, 0x46, 0x00, // "JFIF\0"
      0x01, 0x01, 0x00, 0x00, 0x01, 0x00, 0x01, 0x00, 0x00,
      0xFF, 0xDB, 0x00, 0x43, 0x00, // DQT
      ...List.filled(64, variation & 0xFF),
      0xFF, 0xC0, 0x00, 0x0B, 0x08, 0x00, 0x01, 0x00, 0x01, 0x01, 0x01, 0x11, 0x00, // SOF0 (1x1 pixel)
      0xFF, 0xDA, 0x00, 0x08, 0x01, 0x01, 0x00, 0x00, 0x3F, 0x00, // SOS
      0x7F, // scan byte
      0xFF, 0xD9, // EOI (End of Image)
    ];
  }

  /// Shows the interactive avatar source selection sheet.
  /// Returns a `SelectedAvatarFile` or a special sentinel for photo removal.
  static Future<SelectedAvatarFile?> showAvatarPickerSheet({
    required BuildContext context,
    required bool hasExistingPhoto,
  }) async {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;
    final isDark = theme.brightness == Brightness.dark;

    return showModalBottomSheet<SelectedAvatarFile?>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) {
        return Container(
          decoration: BoxDecoration(
            color: isDark ? const Color(0xFF14241C) : Colors.white,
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
                  width: 40,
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
                  const Icon(Icons.camera_alt_outlined, color: Color(0xFF0E4D34), size: 22),
                  const SizedBox(width: 8),
                  Text(
                    loc.isAr ? 'تغيير الصورة الشخصية' : 'Change Profile Picture',
                    style: TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.bold,
                      color: colorScheme.onSurface,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 4),
              Text(
                loc.isAr
                    ? 'اختر صورة من جهازك (بحد أقصى 2 ميجابايت — JPG, PNG, WEBP)'
                    : 'Choose an image from your device (Max 2 MB — JPG, PNG, WEBP)',
                style: TextStyle(fontSize: 11.5, color: colorScheme.onSurfaceVariant),
              ),
              const SizedBox(height: 16),
              const Divider(height: 1),
              const SizedBox(height: 8),

              // Option 1: Gallery / Device Files
              ListTile(
                leading: Container(
                  padding: const EdgeInsets.all(8),
                  decoration: BoxDecoration(
                    color: const Color(0xFF0E4D34).withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: const Icon(Icons.photo_library_outlined, color: Color(0xFF0E4D34), size: 20),
                ),
                title: Text(
                  loc.isAr ? 'اختيار من معرض الصور / الملفات' : 'Select from Gallery / Files',
                  style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13.5),
                ),
                subtitle: Text(
                  loc.isAr ? 'استعراض واختيار صورة من جهازك' : 'Browse and select an image file',
                  style: TextStyle(fontSize: 11, color: colorScheme.onSurfaceVariant),
                ),
                onTap: () async {
                  final picked = await pickFromPlatform(fromCamera: false);
                  if (ctx.mounted) {
                    Navigator.of(ctx).pop(picked);
                  }
                },
              ),

              // Option 2: Camera Capture
              ListTile(
                leading: Container(
                  padding: const EdgeInsets.all(8),
                  decoration: BoxDecoration(
                    color: const Color(0xFFB88E3E).withValues(alpha: 0.15),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: const Icon(Icons.camera_enhance_outlined, color: Color(0xFFB88E3E), size: 20),
                ),
                title: Text(
                  loc.isAr ? 'التقاط صورة عبر الكاميرا' : 'Take a Photo with Camera',
                  style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13.5),
                ),
                subtitle: Text(
                  loc.isAr ? 'استخدام كاميرا الجهاز لالتقاط صورة جديدة' : 'Capture a new photo with camera',
                  style: TextStyle(fontSize: 11, color: colorScheme.onSurfaceVariant),
                ),
                onTap: () async {
                  final picked = await pickFromPlatform(fromCamera: true);
                  if (ctx.mounted) {
                    Navigator.of(ctx).pop(picked);
                  }
                },
              ),

              // Option 3: Remove Current Photo (Only shown if user currently has photo)
              if (hasExistingPhoto) ...[
                const Divider(height: 12),
                ListTile(
                  leading: Container(
                    padding: const EdgeInsets.all(8),
                    decoration: BoxDecoration(
                      color: Colors.red.withValues(alpha: 0.1),
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: const Icon(Icons.delete_outline_rounded, color: Colors.red, size: 20),
                  ),
                  title: Text(
                    loc.isAr ? 'حذف الصورة الحالية' : 'Remove Current Photo',
                    style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13.5, color: Colors.red),
                  ),
                  subtitle: Text(
                    loc.isAr ? 'استعادة الأيقونة الافتراضية للحساب' : 'Restore the default account icon',
                    style: TextStyle(fontSize: 11, color: colorScheme.onSurfaceVariant),
                  ),
                  onTap: () {
                    // Return sentinel with empty bytes to indicate removal
                    Navigator.of(ctx).pop(
                      const SelectedAvatarFile(
                        bytes: [],
                        fileName: 'REMOVE',
                        mimeType: 'action/remove',
                      ),
                    );
                  },
                ),
              ],
            ],
          ),
        );
      },
    );
  }
}
