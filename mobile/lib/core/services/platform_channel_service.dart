import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';

/// Platform Native Channel Service for Android/Mobile Native Capabilities
/// Connects Flutter directly to Android Intents & Platform Services without external plugins.
class PlatformChannelService {
  PlatformChannelService._();

  static const MethodChannel _channel = MethodChannel('com.inaba.mobile/platform_channel');

  /// Pick a document (PDF or image) from the device
  static Future<Map<String, dynamic>?> pickDocument() async {
    if (kIsWeb) return null;
    try {
      final result = await _channel.invokeMethod<Map<dynamic, dynamic>>('pickDocument');
      if (result == null) return null;
      return Map<String, dynamic>.from(result);
    } on PlatformException catch (e) {
      debugPrint('PlatformChannelService.pickDocument error: ${e.message}');
      return null;
    } catch (e) {
      debugPrint('PlatformChannelService.pickDocument unexpected: $e');
      return null;
    }
  }

  /// Pick an image from device gallery
  static Future<Map<String, dynamic>?> pickImage() async {
    if (kIsWeb) return null;
    try {
      final result = await _channel.invokeMethod<Map<dynamic, dynamic>>('pickImage');
      if (result == null) return null;
      return Map<String, dynamic>.from(result);
    } on PlatformException catch (e) {
      debugPrint('PlatformChannelService.pickImage error: ${e.message}');
      return null;
    } catch (e) {
      debugPrint('PlatformChannelService.pickImage unexpected: $e');
      return null;
    }
  }

  /// Capture a new photo using device camera
  static Future<Map<String, dynamic>?> captureCamera() async {
    if (kIsWeb) return null;
    try {
      final result = await _channel.invokeMethod<Map<dynamic, dynamic>>('captureCamera');
      if (result == null) return null;
      return Map<String, dynamic>.from(result);
    } on PlatformException catch (e) {
      debugPrint('PlatformChannelService.captureCamera error: ${e.message}');
      return null;
    } catch (e) {
      debugPrint('PlatformChannelService.captureCamera unexpected: $e');
      return null;
    }
  }

  /// Pick a video file from device
  static Future<Map<String, dynamic>?> pickVideo() async {
    if (kIsWeb) return null;
    try {
      final result = await _channel.invokeMethod<Map<dynamic, dynamic>>('pickVideo');
      if (result == null) return null;
      return Map<String, dynamic>.from(result);
    } on PlatformException catch (e) {
      debugPrint('PlatformChannelService.pickVideo error: ${e.message}');
      return null;
    } catch (e) {
      debugPrint('PlatformChannelService.pickVideo unexpected: $e');
      return null;
    }
  }

  /// Pick an audio recording from device
  static Future<Map<String, dynamic>?> pickAudio() async {
    if (kIsWeb) return null;
    try {
      final result = await _channel.invokeMethod<Map<dynamic, dynamic>>('pickAudio');
      if (result == null) return null;
      return Map<String, dynamic>.from(result);
    } on PlatformException catch (e) {
      debugPrint('PlatformChannelService.pickAudio error: ${e.message}');
      return null;
    } catch (e) {
      debugPrint('PlatformChannelService.pickAudio unexpected: $e');
      return null;
    }
  }

  /// Open a PDF binary file in native system PDF viewer
  static Future<bool> openPdf({
    required Uint8List bytes,
    required String fileName,
  }) async {
    if (kIsWeb) return false;
    try {
      final success = await _channel.invokeMethod<bool>('openPdf', {
        'bytes': bytes,
        'fileName': fileName,
      });
      return success ?? false;
    } on PlatformException catch (e) {
      debugPrint('PlatformChannelService.openPdf error: ${e.message}');
      return false;
    } catch (e) {
      debugPrint('PlatformChannelService.openPdf unexpected: $e');
      return false;
    }
  }

  /// Send PDF binary to system printing service
  static Future<bool> printPdf({
    required Uint8List bytes,
    required String jobName,
  }) async {
    if (kIsWeb) return false;
    try {
      final success = await _channel.invokeMethod<bool>('printPdf', {
        'bytes': bytes,
        'jobName': jobName,
      });
      return success ?? false;
    } on PlatformException catch (e) {
      debugPrint('PlatformChannelService.printPdf error: ${e.message}');
      return false;
    } catch (e) {
      debugPrint('PlatformChannelService.printPdf unexpected: $e');
      return false;
    }
  }
}

