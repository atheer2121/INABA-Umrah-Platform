import 'dart:async';
import 'dart:js_interop';
import 'package:web/web.dart' as web;
import 'selected_evidence_file.dart';

export 'selected_evidence_file.dart';

/// Web implementation using package:web and HTML file input
Future<SelectedEvidenceFile?> pickEvidencePlatform({
  required bool fromCamera,
  required String mediaCategory, // 'image', 'video', 'audio', 'all'
}) async {
  final completer = Completer<SelectedEvidenceFile?>();
  final input = web.document.createElement('input') as web.HTMLInputElement;
  input.type = 'file';

  if (mediaCategory == 'image') {
    input.accept = 'image/jpeg,image/png,image/webp';
  } else if (mediaCategory == 'video') {
    input.accept = 'video/mp4,video/webm,video/quicktime';
  } else if (mediaCategory == 'audio') {
    input.accept = 'audio/mpeg,audio/mp3,audio/wav,audio/mp4,audio/ogg';
  } else {
    input.accept = 'image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime,audio/mpeg,audio/mp3,audio/wav,audio/mp4,audio/ogg';
  }

  if (fromCamera) {
    // Rear environment camera for field ritual documentation
    input.setAttribute('capture', 'environment');
  }

  input.onchange = (web.Event event) {
    final files = input.files;
    if (files == null || files.length == 0) {
      if (!completer.isCompleted) completer.complete(null);
      return;
    }

    final file = files.item(0);
    if (file == null) {
      if (!completer.isCompleted) completer.complete(null);
      return;
    }

    final reader = web.FileReader();
    reader.onloadend = (web.ProgressEvent event) {
      final result = reader.result;
      if (result != null && result.isA<JSArrayBuffer>() && !completer.isCompleted) {
        final jsBuffer = result as JSArrayBuffer;
        final uint8list = jsBuffer.toDart.asUint8List();
        final name = file.name.isNotEmpty ? file.name : 'evidence_${DateTime.now().millisecondsSinceEpoch}.jpg';
        final type = file.type.isNotEmpty ? file.type.toLowerCase() : 'image/jpeg';

        String category = 'image';
        if (type.startsWith('video/') || name.endsWith('.mp4') || name.endsWith('.mov') || name.endsWith('.webm')) {
          category = 'video';
        } else if (type.startsWith('audio/') || name.endsWith('.mp3') || name.endsWith('.wav') || name.endsWith('.m4a') || name.endsWith('.ogg')) {
          category = 'audio';
        }

        completer.complete(SelectedEvidenceFile(
          bytes: uint8list,
          fileName: name,
          mimeType: type,
          fileType: category,
          sizeBytes: uint8list.length,
          capturedAt: DateTime.now(),
        ));
      } else if (!completer.isCompleted) {
        completer.complete(null);
      }
    }.toJS;

    reader.onerror = (web.ProgressEvent event) {
      if (!completer.isCompleted) completer.complete(null);
    }.toJS;

    reader.readAsArrayBuffer(file);
  }.toJS;

  input.click();
  return completer.future;
}
