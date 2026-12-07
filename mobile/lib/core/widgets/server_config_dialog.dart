import 'dart:async';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;

import '../../app/theme/app_theme.dart';
import '../config/api_config.dart';

/// Interactive Server Configuration & Network Diagnostics Dialog
/// Allows developers and testers to inspect, test, and persist the backend API endpoint
/// directly on physical Android devices without editing source code or recompiling.
class ServerConfigDialog extends StatefulWidget {
  const ServerConfigDialog({super.key});

  /// Helper to open the dialog
  static Future<bool?> show(BuildContext context) {
    if (kReleaseMode) {
      // In production release builds, server configuration is strictly disallowed
      return Future.value(null);
    }
    return showDialog<bool>(
      context: context,
      barrierDismissible: true,
      builder: (ctx) => const ServerConfigDialog(),
    );
  }

  @override
  State<ServerConfigDialog> createState() => _ServerConfigDialogState();
}

class _ServerConfigDialogState extends State<ServerConfigDialog> {
  late final TextEditingController _hostController;
  late final TextEditingController _portController;
  late final TextEditingController _customUrlController;

  bool _isAdvancedMode = false;
  bool _isTesting = false;
  String? _testResult;
  bool? _testSuccess;

  @override
  void initState() {
    super.initState();
    final currentUri = Uri.tryParse(ApiConfig.baseUrl);
    _hostController = TextEditingController(text: currentUri?.host ?? '192.168.1.7');
    _portController = TextEditingController(
      text: (currentUri != null && currentUri.hasPort) ? currentUri.port.toString() : '80',
    );
    _customUrlController = TextEditingController(text: ApiConfig.baseUrl);
  }

  @override
  void dispose() {
    _hostController.dispose();
    _portController.dispose();
    _customUrlController.dispose();
    super.dispose();
  }

  String _computeTargetUrl() {
    if (_isAdvancedMode) {
      return _customUrlController.text.trim();
    }
    final host = _hostController.text.trim();
    final portStr = _portController.text.trim();
    final port = int.tryParse(portStr) ?? 80;
    final portSuffix = (port == 80) ? '' : ':$port';
    return 'http://$host$portSuffix/INABA-PROJECT/api/v1';
  }

  Future<void> _testConnection() async {
    setState(() {
      _isTesting = true;
      _testResult = null;
      _testSuccess = null;
    });

    final targetUrl = _computeTargetUrl();
    final testEndpoint = '$targetUrl/auth/me.php';

    try {
      final uri = Uri.parse(testEndpoint);
      final response = await http
          .get(
            uri,
            headers: {
              'Accept': 'application/json',
              'X-Requested-With': 'XMLHttpRequest',
            },
          )
          .timeout(const Duration(seconds: 6));

      // Any HTTP response (including 401 Unauthorized) confirms backend reachability!
      if (response.statusCode == 200 || response.statusCode == 401) {
        setState(() {
          _testSuccess = true;
          _testResult = 'تم الاتصال بالخادم بنجاح! (استجابة HTTP ${response.statusCode})';
        });
      } else if (response.statusCode == 404) {
        setState(() {
          _testSuccess = false;
          _testResult = 'الخادم يعمل لكن المسار غير موجود (404 Not Found).\nتحقق من وجود مجلد INABA-PROJECT في htdocs.';
        });
      } else if (response.statusCode == 403) {
        setState(() {
          _testSuccess = false;
          _testResult = 'تم رفض الوصول (403 Forbidden). تحقق من صلاحيات مجلد XAMPP.';
        });
      } else {
        setState(() {
          _testSuccess = false;
          _testResult = 'استجاب الخادم برمز (${response.statusCode}). تحقق من إعدادات Apache.';
        });
      }
    } on TimeoutException {
      setState(() {
        _testSuccess = false;
        _testResult = 'انتهت مهلة الاتصال (6 ثوانٍ).\nتأكد أن الهاتف والكمبيوتر متصلان بنفس شبكة Wi-Fi، وأن جدار حماية Windows يسمح بـ Apache.';
      });
    } catch (e) {
      final errStr = e.toString().toLowerCase();
      setState(() {
        _testSuccess = false;
        if (errStr.contains('failed host lookup')) {
          _testResult = 'فشل التعرف على عنوان الخادم (DNS). تأكد من صحة رقم IP.';
        } else if (errStr.contains('connection refused')) {
          _testResult = 'تم رفض الاتصال (Connection Refused).\nتأكد من تشغيل Apache في XAMPP.';
        } else {
          _testResult = 'تعذر الاتصال بالخادم: $e';
        }
      });
    } finally {
      if (mounted) {
        setState(() {
          _isTesting = false;
        });
      }
    }
  }

  Future<void> _applySettings() async {
    final finalUrl = _computeTargetUrl();
    await ApiConfig.setBaseUrl(finalUrl, persist: true);
    if (mounted) {
      Navigator.of(context).pop(true);
    }
  }

  Future<void> _resetDefault() async {
    await ApiConfig.resetToDefault();
    if (mounted) {
      Navigator.of(context).pop(true);
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;
    final isDark = theme.brightness == Brightness.dark;

    return Dialog(
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
      backgroundColor: isDark ? AppTheme.darkBgSurface : Colors.white,
      insetPadding: const EdgeInsets.symmetric(horizontal: 18, vertical: 24),
      child: SingleChildScrollView(
        padding: const EdgeInsets.all(20),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // Header
            Row(
              children: [
                Container(
                  padding: const EdgeInsets.all(8),
                  decoration: BoxDecoration(
                    color: colorScheme.primary.withValues(alpha: 0.12),
                    shape: BoxShape.circle,
                  ),
                  child: Icon(
                    Icons.settings_ethernet_rounded,
                    color: colorScheme.primary,
                    size: 22,
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'إعدادات الاتصال بالخادم',
                        style: TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.bold,
                          color: colorScheme.onSurface,
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        'تهيئة عنوان IP لخادم XAMPP على الشبكة المحلية',
                        style: TextStyle(
                          fontSize: 11.5,
                          color: colorScheme.onSurfaceVariant,
                        ),
                      ),
                    ],
                  ),
                ),
                IconButton(
                  icon: const Icon(Icons.close, size: 20),
                  onPressed: () => Navigator.of(context).pop(false),
                ),
              ],
            ),
            const Divider(height: 24),

            // Active Endpoint Indicator
            Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: isDark ? Colors.black26 : const Color(0xFFF5F6F8),
                borderRadius: BorderRadius.circular(10),
                border: Border.all(
                  color: isDark ? Colors.white12 : Colors.black12,
                ),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Icon(
                        ApiConfig.isEmulatorLoopback
                            ? Icons.developer_mode_rounded
                            : Icons.wifi_tethering_rounded,
                        size: 14,
                        color: ApiConfig.isEmulatorLoopback
                            ? Colors.orange
                            : AppTheme.statusSuccess,
                      ),
                      const SizedBox(width: 6),
                      Text(
                        ApiConfig.isEmulatorLoopback
                            ? 'العنوان النشط (افتراضي المحاكي 10.0.2.2):'
                            : 'العنوان النشط حالياً:',
                        style: TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.w600,
                          color: colorScheme.onSurfaceVariant,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 4),
                  SelectableText(
                    ApiConfig.baseUrl,
                    style: TextStyle(
                      fontFamily: 'monospace',
                      fontSize: 12,
                      fontWeight: FontWeight.bold,
                      color: colorScheme.primary,
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 16),

            // Fast Presets
            Text(
              'الإعدادات المسبقة السريعة:',
              style: TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.bold,
                color: colorScheme.onSurface,
              ),
            ),
            const SizedBox(height: 8),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: [
                _buildPresetChip(
                  label: 'شبكة Wi-Fi (LAN)',
                  icon: Icons.wifi,
                  onTap: () {
                    setState(() {
                      _isAdvancedMode = false;
                      _portController.text = '80';
                    });
                  },
                ),
                _buildPresetChip(
                  label: 'محاكي أندرويد (10.0.2.2)',
                  icon: Icons.phone_android,
                  onTap: () {
                    setState(() {
                      _isAdvancedMode = false;
                      _hostController.text = '10.0.2.2';
                      _portController.text = '80';
                    });
                  },
                ),
                _buildPresetChip(
                  label: 'ADB Reverse (127.0.0.1:8080)',
                  icon: Icons.cable,
                  onTap: () {
                    setState(() {
                      _isAdvancedMode = false;
                      _hostController.text = '127.0.0.1';
                      _portController.text = '8080';
                    });
                  },
                ),
              ],
            ),
            const SizedBox(height: 16),

            // Mode Toggle
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(
                  _isAdvancedMode ? 'إدخال الرابط الكامل' : 'إدخال عنوان IP والمنفذ',
                  style: TextStyle(
                    fontSize: 12.5,
                    fontWeight: FontWeight.bold,
                    color: colorScheme.onSurface,
                  ),
                ),
                TextButton(
                  onPressed: () {
                    setState(() {
                      if (!_isAdvancedMode) {
                        _customUrlController.text = _computeTargetUrl();
                      }
                      _isAdvancedMode = !_isAdvancedMode;
                    });
                  },
                  child: Text(
                    _isAdvancedMode ? 'الوضع البسيط' : 'الوضع المتقدم (رابط كامل)',
                    style: const TextStyle(fontSize: 11.5),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 6),

            if (!_isAdvancedMode) ...[
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(
                    flex: 3,
                    child: TextField(
                      controller: _hostController,
                      decoration: InputDecoration(
                        labelText: 'عنوان IP للكمبيوتر (Host / LAN IP)',
                        hintText: '192.168.1.7',
                        prefixIcon: const Icon(Icons.computer_rounded, size: 18),
                        border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                        contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
                      ),
                      keyboardType: TextInputType.text,
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    flex: 1,
                    child: TextField(
                      controller: _portController,
                      decoration: InputDecoration(
                        labelText: 'المنفذ',
                        hintText: '80',
                        border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                        contentPadding: const EdgeInsets.symmetric(horizontal: 10, vertical: 12),
                      ),
                      keyboardType: TextInputType.number,
                    ),
                  ),
                ],
              ),
            ] else ...[
              TextField(
                controller: _customUrlController,
                decoration: InputDecoration(
                  labelText: 'رابط API الأساسي الكامل',
                  hintText: 'http://192.168.1.7/INABA-PROJECT/api/v1',
                  prefixIcon: const Icon(Icons.link_rounded, size: 18),
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                  contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
                ),
                keyboardType: TextInputType.url,
              ),
            ],
            const SizedBox(height: 8),

            // Computed preview
            Text(
              'الرابط الناتج: ${_computeTargetUrl()}',
              style: TextStyle(
                fontSize: 11,
                fontFamily: 'monospace',
                color: colorScheme.onSurfaceVariant,
              ),
            ),
            const SizedBox(height: 14),

            // Test Result Banner
            if (_testResult != null) ...[
              Container(
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  color: (_testSuccess == true)
                      ? Colors.green.withValues(alpha: 0.12)
                      : colorScheme.error.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(
                    color: (_testSuccess == true)
                        ? Colors.green.withValues(alpha: 0.4)
                        : colorScheme.error.withValues(alpha: 0.4),
                  ),
                ),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Icon(
                      (_testSuccess == true) ? Icons.check_circle_rounded : Icons.error_outline_rounded,
                      color: (_testSuccess == true) ? Colors.green : colorScheme.error,
                      size: 18,
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        _testResult!,
                        style: TextStyle(
                          fontSize: 11.5,
                          fontWeight: FontWeight.w600,
                          color: (_testSuccess == true) ? Colors.green.shade800 : colorScheme.error,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 12),
            ],

            // Action Buttons
            Row(
              children: [
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: _isTesting ? null : _testConnection,
                    icon: _isTesting
                        ? const SizedBox(
                            width: 14,
                            height: 14,
                            child: CircularProgressIndicator(strokeWidth: 2),
                          )
                        : const Icon(Icons.network_check_rounded, size: 16),
                    label: Text(_isTesting ? 'جاري الفحص...' : 'فحص الاتصال'),
                    style: OutlinedButton.styleFrom(
                      padding: const EdgeInsets.symmetric(vertical: 11),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: ElevatedButton.icon(
                    onPressed: _applySettings,
                    icon: const Icon(Icons.save_rounded, size: 16),
                    label: const Text('حفظ وتطبيق'),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: colorScheme.primary,
                      foregroundColor: colorScheme.onPrimary,
                      padding: const EdgeInsets.symmetric(vertical: 11),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 8),

            // Reset
            Center(
              child: TextButton.icon(
                onPressed: _resetDefault,
                icon: const Icon(Icons.restore_rounded, size: 14),
                label: const Text(
                  'استعادة الإعدادات الافتراضية للنظام',
                  style: TextStyle(fontSize: 11.5),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildPresetChip({
    required String label,
    required IconData icon,
    required VoidCallback onTap,
  }) {
    final theme = Theme.of(context);
    return ActionChip(
      avatar: Icon(icon, size: 14, color: theme.colorScheme.primary),
      label: Text(label, style: const TextStyle(fontSize: 11)),
      onPressed: onTap,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
      padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 0),
    );
  }
}
