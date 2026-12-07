import 'dart:async';
import 'dart:js_interop';
import 'package:web/web.dart' as web;
import 'selected_avatar_file.dart';

export 'selected_avatar_file.dart';

/// Web implementation using supported package:web and dart:js_interop APIs
Future<SelectedAvatarFile?> pickAvatarImagePlatform({required bool fromCamera}) async {
  final completer = Completer<SelectedAvatarFile?>();
  final input = web.document.createElement('input') as web.HTMLInputElement;
  input.type = 'file';
  input.accept = 'image/jpeg,image/png,image/webp';

  if (fromCamera) {
    input.setAttribute('capture', 'user');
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
        final name = file.name.isNotEmpty ? file.name : 'avatar.jpg';
        final type = file.type.isNotEmpty ? file.type : 'image/jpeg';
        completer.complete(SelectedAvatarFile(
          bytes: uint8list,
          fileName: name,
          mimeType: type,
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
