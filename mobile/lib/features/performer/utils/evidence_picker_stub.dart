import 'dart:async';
import 'package:flutter/foundation.dart';
import '../../../core/services/platform_channel_service.dart';
import 'selected_evidence_file.dart';

export 'selected_evidence_file.dart';

/// Platform media picker for Mobile / Android platforms using native platform channels
Future<SelectedEvidenceFile?> pickEvidencePlatform({
  required bool fromCamera,
  required String mediaCategory, // 'image', 'video', 'audio', 'all'
}) async {
  try {
    final result = fromCamera
        ? await PlatformChannelService.captureCamera()
        : (mediaCategory == 'image'
            ? await PlatformChannelService.pickImage()
            : (mediaCategory == 'video'
                ? await PlatformChannelService.pickVideo()
                : (mediaCategory == 'audio'
                    ? await PlatformChannelService.pickAudio()
                    : await PlatformChannelService.pickDocument())));

    if (result != null && result['bytes'] != null) {
      final rawBytes = result['bytes'];
      final Uint8List bytes = rawBytes is Uint8List
          ? rawBytes
          : Uint8List.fromList(List<int>.from(rawBytes as List));
      if (bytes.isEmpty) return null;

      final fileName = (result['fileName'] as String?) ??
          'evidence_${DateTime.now().millisecondsSinceEpoch}.jpg';
      final mimeType = (result['mimeType'] as String?) ?? 'image/jpeg';

      String fileType = 'image';
      if (mimeType.startsWith('video/')) {
        fileType = 'video';
      } else if (mimeType.startsWith('audio/')) {
        fileType = 'audio';
      }

      return SelectedEvidenceFile(
        bytes: bytes,
        fileName: fileName,
        mimeType: mimeType,
        fileType: fileType,
        sizeBytes: bytes.length,
        capturedAt: DateTime.now(),
      );
    }
  } catch (e) {
    debugPrint('pickEvidencePlatform error: $e');
  }
  return null;
}
