import 'dart:typed_data';

/// Encapsulates a user-selected or captured field media evidence file
class SelectedEvidenceFile {
  final List<int> bytes;
  final String fileName;
  final String mimeType;
  final String fileType; // 'image' | 'video' | 'audio'
  final int sizeBytes;
  final DateTime capturedAt;

  SelectedEvidenceFile({
    required this.bytes,
    required this.fileName,
    required this.mimeType,
    required this.fileType,
    required this.sizeBytes,
    DateTime? capturedAt,
  }) : capturedAt = capturedAt ?? DateTime.now();

  Uint8List get uint8Bytes => bytes is Uint8List ? (bytes as Uint8List) : Uint8List.fromList(bytes);

  bool get isImage => fileType == 'image';
  bool get isVideo => fileType == 'video';
  bool get isAudio => fileType == 'audio';

  String get formattedSize {
    if (sizeBytes < 1024) return '$sizeBytes B';
    if (sizeBytes < 1024 * 1024) return '${(sizeBytes / 1024).toStringAsFixed(1)} KB';
    return '${(sizeBytes / (1024 * 1024)).toStringAsFixed(2)} MB';
  }
}
