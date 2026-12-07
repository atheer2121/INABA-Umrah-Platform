import 'dart:async';
import 'package:flutter/foundation.dart';
import '../services/platform_channel_service.dart';
import 'selected_avatar_file.dart';

export 'selected_avatar_file.dart';

/// Platform image picker for Mobile / Android platforms using native platform channels
Future<SelectedAvatarFile?> pickAvatarImagePlatform({required bool fromCamera}) async {
  try {
    final result = fromCamera
        ? await PlatformChannelService.captureCamera()
        : await PlatformChannelService.pickImage();

    if (result != null && result['bytes'] != null) {
      final rawBytes = result['bytes'];
      final Uint8List bytes = rawBytes is Uint8List
          ? rawBytes
          : Uint8List.fromList(List<int>.from(rawBytes as List));
      final fileName = (result['fileName'] as String?) ??
          'photo_${DateTime.now().millisecondsSinceEpoch}.jpg';
      final mimeType = (result['mimeType'] as String?) ?? 'image/jpeg';

      return SelectedAvatarFile(
        bytes: bytes,
        fileName: fileName,
        mimeType: mimeType,
      );
    }
  } catch (e) {
    debugPrint('pickAvatarImagePlatform error: $e');
  }
  return null;
}
