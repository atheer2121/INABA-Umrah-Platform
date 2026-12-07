/// Unified representation of a selected avatar image ready for multipart upload.
/// Pure Dart model without platform-specific dependencies.
class SelectedAvatarFile {
  final List<int> bytes;
  final String fileName;
  final String mimeType;

  const SelectedAvatarFile({
    required this.bytes,
    required this.fileName,
    required this.mimeType,
  });

  int get sizeInBytes => bytes.length;
  bool get isUnderLimit => bytes.length <= 2 * 1024 * 1024; // 2 MB limit per backend contract
}
