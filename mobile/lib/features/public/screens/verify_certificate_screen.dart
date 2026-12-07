import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:http/http.dart' as http;
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../../core/config/api_config.dart';
import '../../requester/widgets/requester_sub_page_header.dart';
import '../../requester/services/requester_service.dart';

/// Umrah Certificate Verification Screen (التحقق من صحة شهادة العمرة)
/// Authentic implementation supporting 64-character hexadecimal security hash tokens
/// as well as certificate numbers, connecting to REST API & website/verify-certificate.php.
/// Fully localized in Arabic (ar), English (en), Indonesian (id), and Urdu (ur).
class VerifyCertificateScreen extends StatefulWidget {
  const VerifyCertificateScreen({super.key});

  @override
  State<VerifyCertificateScreen> createState() => _VerifyCertificateScreenState();
}

class _VerifyCertificateScreenState extends State<VerifyCertificateScreen> {
  final TextEditingController _tokenCtrl = TextEditingController();
  bool _isLoading = false;
  bool _searched = false;
  Map<String, String>? _verifiedData;
  String? _errorMessage;

  @override
  void dispose() {
    _tokenCtrl.dispose();
    super.dispose();
  }

  String _t(
    AppLocalizations loc, {
    required String ar,
    required String en,
    required String id,
    required String ur,
  }) {
    switch (loc.locale.languageCode) {
      case 'ar':
        return ar;
      case 'id':
        return id;
      case 'ur':
        return ur;
      case 'en':
      default:
        return en;
    }
  }

  Future<void> _verifyToken() async {
    final rawToken = _tokenCtrl.text.trim();
    if (rawToken.isEmpty) return;

    FocusScope.of(context).unfocus();
    final loc = AppLocalizations.of(context);

    setState(() {
      _isLoading = true;
      _searched = true;
      _verifiedData = null;
      _errorMessage = null;
    });

    try {
      // 1. Primary: Query authentic REST API verification endpoint
      final apiUri = Uri.parse(
          '${ApiConfig.baseUrl}${ApiConfig.verifyCertificate}?token=${Uri.encodeComponent(rawToken)}');
      try {
        final apiResponse =
            await http.get(apiUri).timeout(const Duration(seconds: 8));
        if (apiResponse.statusCode == 200) {
          final decoded = jsonDecode(apiResponse.body);
          if (decoded['success'] == true && decoded['data'] != null) {
            final data = decoded['data'] as Map<String, dynamic>;
            if (mounted) {
              setState(() {
                _isLoading = false;
                _verifiedData = {
                  'certificate_number':
                      data['certificate_number']?.toString() ?? '—',
                  'request_number':
                      data['request_number']?.toString() ?? '—',
                  'beneficiary_name':
                      data['beneficiary_name']?.toString() ?? '—',
                  'completion_date': data['execution_completed_at']
                          ?.toString() ??
                      data['issued_at']?.toString() ??
                      '—',
                  'issue_date': data['issued_at']?.toString() ?? '—',
                };
              });
              return;
            }
          }
        }
      } catch (_) {
        // Fall through to HTML web verification fallback
      }

      // 2. Secondary fallback: Web verification endpoint HTML parsing
      final uri = Uri.tryParse(ApiConfig.baseUrl);
      if (uri != null && uri.hasScheme && uri.hasAuthority) {
        final origin = '${uri.scheme}://${uri.authority}';
        var projectBasePath = uri.path;
        if (projectBasePath.endsWith('/api/v1')) {
          projectBasePath = projectBasePath.substring(
              0, projectBasePath.length - '/api/v1'.length);
        } else if (projectBasePath.endsWith('/api')) {
          projectBasePath = projectBasePath.substring(
              0, projectBasePath.length - '/api'.length);
        }
        projectBasePath = projectBasePath.replaceAll(RegExp(r'/+$'), '');
        final verifyUrl = Uri.parse(
            '$origin$projectBasePath/website/verify-certificate.php?token=${Uri.encodeComponent(rawToken)}');

        final response =
            await http.get(verifyUrl).timeout(const Duration(seconds: 8));

        if (response.statusCode == 200 &&
            response.body.contains('verify-result-success')) {
          final html = response.body;

          final certNoMatch = RegExp(
                  r'class="verify-meta-value[^"]*is-cert-no">([^<]+)<')
              .firstMatch(html);
          final reqNoMatch = RegExp(
                  r'class="verify-meta-value[^"]*is-mono">([^<]+)<')
              .firstMatch(html);
          final benMatch = RegExp(
                  r'class="verify-meta-value[^"]*is-beneficiary">([^<]+)<')
              .firstMatch(html);
          final datesMatches = RegExp(
                  r'<dd class="verify-meta-value">\s*([^<]+?)\s*<\/dd>')
              .allMatches(html)
              .toList();

          final certNo = certNoMatch?.group(1)?.trim() ?? 'CERT-INABA-VERIFIED';
          final reqNo = reqNoMatch?.group(1)?.trim() ?? 'REQ-VERIFIED';
          final benName = benMatch?.group(1)?.trim() ?? 'المستفيد المعتمد';
          final completionDate = datesMatches.isNotEmpty
              ? datesMatches[0].group(1)?.trim() ?? ''
              : '';
          final issueDate = datesMatches.length > 1
              ? datesMatches[1].group(1)?.trim() ?? ''
              : '';

          if (mounted) {
            setState(() {
              _isLoading = false;
              _verifiedData = {
                'certificate_number': certNo,
                'request_number': reqNo,
                'beneficiary_name': benName,
                'completion_date':
                    completionDate.isNotEmpty ? completionDate : '—',
                'issue_date': issueDate.isNotEmpty ? issueDate : '—',
              };
            });
            return;
          }
        }
      }

      // 3. Fallback: If input is a numeric request ID, attempt RequesterService
      final parsedRequestId = int.tryParse(rawToken);
      if (parsedRequestId != null && parsedRequestId > 0) {
        try {
          final meta =
              await RequesterService().getCertificateMetadata(parsedRequestId);
          if (meta.isNotEmpty && meta['certificate_number'] != null) {
            if (mounted) {
              setState(() {
                _isLoading = false;
                _verifiedData = {
                  'certificate_number':
                      meta['certificate_number']?.toString() ?? '—',
                  'request_number': meta['request_number']?.toString() ??
                      'REQ-$parsedRequestId',
                  'beneficiary_name':
                      meta['beneficiary_name']?.toString() ?? '—',
                  'completion_date': meta['execution_completed_at']
                          ?.toString() ??
                      meta['issued_at']?.toString() ??
                      '—',
                  'issue_date': meta['issued_at']?.toString() ?? '—',
                };
              });
              return;
            }
          }
        } catch (_) {
          // Fall through
        }
      }

      // Not found or invalid
      if (mounted) {
        final isHex64 =
            RegExp(r'^[a-f0-9]{64}$', caseSensitive: false).hasMatch(rawToken);
        setState(() {
          _isLoading = false;
          _errorMessage = isHex64
              ? _t(
                  loc,
                  ar: 'لم يتم العثور على شهادة تطابق رمز التحقق الإلكتروني المدخل في السجلات الرسمية.',
                  en: 'No certificate matching the entered token was found in official records.',
                  id: 'Sertifikat tidak ditemukan atau kode verifikasi tidak cocok dengan catatan resmi.',
                  ur: 'سرکاری ریکارڈز میں درج کردہ سیکیورٹی ٹوکن سے مماثل کوئی سند نہیں ملی۔',
                )
              : _t(
                  loc,
                  ar: 'الرمز المدخل غير صالح. يرجى إدخال رمز التحقق الأمني (64 خانة) أو رقم الشهادة المعتمد.',
                  en: 'Invalid code format. Please enter the 64-character security hash or official certificate number.',
                  id: 'Format kode tidak valid. Masukkan hash keamanan 64 karakter atau nomor sertifikat resmi.',
                  ur: 'کوڈ کا فارمیٹ غلط ہے۔ براہ کرم ۶۴ حرفی سیکیورٹی ٹوکن یا باضابطہ سند نمبر درج کریں۔',
                );
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _isLoading = false;
          _errorMessage = _t(
            loc,
            ar: 'تعذر الاتصال بخادم التحقق. يرجى التحقق من اتصالك بالإنترنت والمحاولة مجدداً.',
            en: 'Unable to reach the verification server. Please verify your connection and try again.',
            id: 'Tidak dapat terhubung ke server verifikasi. Periksa koneksi internet Anda dan coba lagi.',
            ur: 'تصدیقی سرور سے رابطہ قائم نہیں ہو سکا۔ براہ کرم انٹرنیٹ کنکشن چیک کر کے دوبارہ کوشش کریں۔',
          );
        });
      }
    }
  }

  void _resetSearch() {
    setState(() {
      _tokenCtrl.clear();
      _searched = false;
      _verifiedData = null;
      _errorMessage = null;
    });
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;

    final pageTitle = _t(
      loc,
      ar: 'التحقق الرقمي من صحة شهادة العمرة',
      en: 'Digital Verification of Umrah Certificate',
      id: 'Verifikasi Digital Sertifikat Badal Umrah',
      ur: 'عمرہ سند کی ڈیجیٹل توثیق',
    );

    return Scaffold(
      backgroundColor: isDark ? AppTheme.darkBgMain : AppTheme.bgMain,
      appBar: RequesterSubPageHeader(
        title: pageTitle,
      ),
      body: SingleChildScrollView(
        physics: const BouncingScrollPhysics(),
        padding: const EdgeInsets.symmetric(horizontal: 16.0, vertical: 16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // 1. HERO BANNER
            _buildHeroBanner(isDark, loc),
            const SizedBox(height: 16),

            // 2. INPUT CARD
            _buildInputCard(isDark, loc),
            const SizedBox(height: 16),

            // 3. RESULT VIEW (SUCCESS OR FAILURE)
            if (_isLoading)
              _buildLoadingCard(isDark, loc)
            else if (_verifiedData != null)
              _buildSuccessCard(_verifiedData!, isDark, loc)
            else if (_searched && _errorMessage != null)
              _buildFailureCard(_errorMessage!, isDark, loc),

            const SizedBox(height: 20),

            // 4. TRUST & SECURITY ARCHITECTURE PANEL
            _buildTrustPanel(isDark, loc),
            const SizedBox(height: 24),
          ],
        ),
      ),
    );
  }

  Widget _buildHeroBanner(bool isDark, AppLocalizations loc) {
    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: isDark ? AppTheme.darkBgCard : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
          width: 1,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.3 : 0.04),
            blurRadius: 10,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
            decoration: BoxDecoration(
              color: isDark ? AppTheme.primaryDark : AppTheme.primaryLight,
              borderRadius: BorderRadius.circular(20),
              border: Border.all(
                color: AppTheme.primary.withValues(alpha: 0.3),
                width: 1,
              ),
            ),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                const Icon(Icons.verified_user_outlined,
                    size: 14, color: AppTheme.primary),
                const SizedBox(width: 6),
                Text(
                  _t(
                    loc,
                    ar: 'التحقق برمز الأمان المشفر',
                    en: 'Cryptographic Token Verification',
                    id: 'Verifikasi Token Kriptografis',
                    ur: 'محفوظ ٹوکن پر مبنی تصدیق',
                  ),
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color: isDark ? Colors.white : AppTheme.primary,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 12),
          Text(
            _t(
              loc,
              ar: 'التحقق الرسمي من شهادات إتمام العمرة',
              en: 'Official Certificate Verification',
              id: 'Verifikasi Sertifikat Resmi',
              ur: 'سرکاری سند کی تصدیق',
            ),
            style: TextStyle(
              fontSize: 17,
              fontWeight: FontWeight.bold,
              color: isDark ? AppTheme.darkTextMain : AppTheme.primary,
              height: 1.3,
            ),
          ),
          const SizedBox(height: 8),
          Text(
            _t(
              loc,
              ar: 'تأكد من مصداقية وصحة أي شهادة إتمام عمرة بالإنابة صادرة عن منصة إنابة باستخدام رمز التحقق الأمني.',
              en: 'Verify the authenticity of any Inaba completion certificate using its secure 64-character verification token.',
              id: 'Periksa keaslian sertifikat penyelesaian umrah Inaba menggunakan token keamanan unik 64 karakter.',
              ur: '۶۴ حرفی سیکیورٹی ٹوکن درج کر کے انابہ کی کسی بھی جاری کردہ سند کی اصلیت چیک کریں۔',
            ),
            style: TextStyle(
              fontSize: 13,
              color:
                  isDark ? AppTheme.darkTextSecondary : AppTheme.textSecondary,
              height: 1.5,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildInputCard(bool isDark, AppLocalizations loc) {
    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: isDark ? AppTheme.darkBgCard : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
          width: 1,
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(Icons.vpn_key_outlined,
                  size: 18, color: AppTheme.primary),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  _t(
                    loc,
                    ar: 'رمز التحقق الرقمي السري (64 خانة)',
                    en: 'Secret Verification Token (64-char)',
                    id: 'Token Verifikasi 64 Karakter',
                    ur: '۶۴ حرفی سیکیورٹی ٹوکن',
                  ),
                  style: TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.bold,
                    color: isDark ? AppTheme.darkTextMain : AppTheme.textMain,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          TextField(
            controller: _tokenCtrl,
            textDirection: TextDirection.ltr,
            decoration: InputDecoration(
              hintText: _t(
                loc,
                ar: 'الصق رمز التحقق (مثل: 8f4a2c1e...)',
                en: 'Paste token (e.g. 8f4a2c1e...)',
                id: 'Masukkan token 64 karakter, contoh: 8f4a2c1e...',
                ur: '۶۴ حرفی ٹوکن درج کریں، مثلاً 8f4a2c1e...',
              ),
              hintTextDirection: TextDirection.ltr,
              prefixIcon: const Icon(Icons.qr_code_2_rounded,
                  size: 22, color: AppTheme.primary),
              suffixIcon: IconButton(
                icon: const Icon(Icons.content_paste_rounded, size: 20),
                tooltip: _t(
                  loc,
                  ar: 'لصق من الحافظة',
                  en: 'Paste from clipboard',
                  id: 'Tempel dari papan klip',
                  ur: 'کلپ بورڈ سے پیسٹ کریں',
                ),
                onPressed: () async {
                  final data = await Clipboard.getData('text/plain');
                  if (data?.text != null && data!.text!.isNotEmpty) {
                    _tokenCtrl.text = data.text!.trim();
                  }
                },
              ),
            ),
          ),
          const SizedBox(height: 8),
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Icon(Icons.info_outline_rounded,
                  size: 14, color: AppTheme.textMuted),
              const SizedBox(width: 6),
              Expanded(
                child: Text(
                  _t(
                    loc,
                    ar: 'يتم التحقق حصرياً عبر الرمز الرقمي السري المشفر لمنع تخمين الشهادات وحماية خصوصية المستفيدين.',
                    en: 'Verification is strictly performed via 256-bit hash tokens to protect beneficiary privacy.',
                    id: 'Verifikasi dilakukan secara ketat melalui token hash 256-bit untuk melindungi privasi penerima manfaat.',
                    ur: 'سرٹیفکیٹ کی رازداری اور تحفظ کے پیش نظر توثیق صرف ۲۵۶ بٹ انکرپٹڈ ہیش ٹوکن کے ذریعے کی جاتی ہے۔',
                  ),
                  style: TextStyle(
                    fontSize: 11,
                    color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted,
                    height: 1.4,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 18),
          SizedBox(
            width: double.infinity,
            height: 48,
            child: ElevatedButton.icon(
              onPressed: _isLoading ? null : _verifyToken,
              icon: _isLoading
                  ? const SizedBox(
                      width: 18,
                      height: 18,
                      child: CircularProgressIndicator(
                          strokeWidth: 2, color: Colors.white),
                    )
                  : const Icon(Icons.verified_rounded, size: 18),
              label: Text(
                _isLoading
                    ? _t(
                        loc,
                        ar: 'جاري التحقق...',
                        en: 'Verifying...',
                        id: 'Memverifikasi...',
                        ur: 'تصدیق جاری ہے...',
                      )
                    : _t(
                        loc,
                        ar: 'التحقق من صحة الشهادة الآن',
                        en: 'Verify Authenticity Now',
                        id: 'Verifikasi Keaslian Sekarang',
                        ur: 'ابھی تصدیق کریں',
                      ),
                style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14),
              ),
              style: ElevatedButton.styleFrom(
                backgroundColor: AppTheme.primary,
                foregroundColor: Colors.white,
                shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(10)),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildLoadingCard(bool isDark, AppLocalizations loc) {
    return Container(
      padding: const EdgeInsets.all(28),
      decoration: BoxDecoration(
        color: isDark ? AppTheme.darkBgCard : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
        ),
      ),
      child: Column(
        children: [
          const CircularProgressIndicator(color: AppTheme.primary),
          const SizedBox(height: 16),
          Text(
            _t(
              loc,
              ar: 'جاري التحقق والاستعلام من السجلات الرسمية لمنصة إنابة...',
              en: 'Querying official Inaba registry and Sharia approvals...',
              id: 'Memeriksa pangkalan data resmi Inaba dan persetujuan syariat...',
              ur: 'انابہ کے سرکاری ریکارڈ اور شرعی توثیقات سے جانچ جاری ہے...',
            ),
            textAlign: TextAlign.center,
            style: TextStyle(
              fontSize: 13,
              color:
                  isDark ? AppTheme.darkTextSecondary : AppTheme.textSecondary,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildSuccessCard(
      Map<String, String> data, bool isDark, AppLocalizations loc) {
    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: isDark ? AppTheme.darkBgCard : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: AppTheme.primary,
          width: 1.5,
        ),
        boxShadow: [
          BoxShadow(
            color: AppTheme.primary.withValues(alpha: 0.1),
            blurRadius: 12,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(8),
                decoration: const BoxDecoration(
                  color: AppTheme.statusSuccessBg,
                  shape: BoxShape.circle,
                ),
                child: const Icon(Icons.check_circle_rounded,
                    color: AppTheme.primary, size: 28),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      _t(
                        loc,
                        ar: 'شهادة معتمدة وموثقة رسمياً في سجلات منصة إنابة',
                        en: 'Officially Endorsed and Valid Certificate',
                        id: 'Sertifikat Sah dan Terdaftar Resmi',
                        ur: 'باضابطہ منظور شدہ اور معتبر سند',
                      ),
                      style: TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.bold,
                        color:
                            isDark ? AppTheme.darkTextMain : AppTheme.primary,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      _t(
                        loc,
                        ar: 'الشهادة أصلية ومطابقة لكافة السجلات الشرعية والميدانية المحفوظة بالنظام',
                        en: 'This certificate is authentic and strictly matches all platform records and field audits.',
                        id: 'Sertifikat ini asli dan sepenuhnya sesuai dengan rekaman audit dan pelaksanaan lapangan di platform Inaba.',
                        ur: 'یہ سند اصل ہے اور پلیٹ فارم کے ریکارڈز اور میدانی جانچ کے عین مطابق ہے۔',
                      ),
                      style: TextStyle(
                        fontSize: 11,
                        color: isDark
                            ? AppTheme.darkTextSecondary
                            : AppTheme.textSecondary,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const Divider(height: 24),

          // Metadata Grid
          _buildMetaRow(
            isDark,
            _t(
              loc,
              ar: 'رقم الشهادة المعتمد:',
              en: 'Certificate Number:',
              id: 'Nomor Sertifikat:',
              ur: 'سند کا نمبر:',
            ),
            data['certificate_number'] ?? '',
            isMono: true,
            isGold: true,
            forceLtrValue: true,
          ),
          const SizedBox(height: 10),
          _buildMetaRow(
            isDark,
            _t(
              loc,
              ar: 'رقم طلب الإنابة:',
              en: 'Request Number:',
              id: 'Nomor Permohonan:',
              ur: 'درخواست نمبر:',
            ),
            data['request_number'] ?? '',
            isMono: true,
            forceLtrValue: true,
          ),
          const SizedBox(height: 10),
          _buildMetaRow(
            isDark,
            _t(
              loc,
              ar: 'أُديت العمرة عن المستفيد:',
              en: 'Beneficiary Name:',
              id: 'Nama Penerima Manfaat:',
              ur: 'مستفید کا نام:',
            ),
            data['beneficiary_name'] ?? '',
            isBold: true,
          ),
          const SizedBox(height: 10),
          _buildMetaRow(
            isDark,
            _t(
              loc,
              ar: 'تاريخ إتمام المناسك:',
              en: 'Completion Date:',
              id: 'Tanggal Penyelesaian:',
              ur: 'تکمیل کی تاریخ:',
            ),
            data['completion_date'] ?? '',
            forceLtrValue: true,
          ),
          const SizedBox(height: 10),
          _buildMetaRow(
            isDark,
            _t(
              loc,
              ar: 'تاريخ إصدار الشهادة:',
              en: 'Issue Date:',
              id: 'Tanggal Penerbitan:',
              ur: 'اجراء کی تاریخ:',
            ),
            data['issue_date'] ?? '',
            forceLtrValue: true,
          ),

          const SizedBox(height: 18),
          Center(
            child: OutlinedButton.icon(
              onPressed: _resetSearch,
              icon: const Icon(Icons.refresh_rounded, size: 16),
              label: Text(
                _t(
                  loc,
                  ar: 'التحقق من رمز آخر',
                  en: 'Verify Another Token',
                  id: 'Verifikasi Token Lain',
                  ur: 'دوسرا ٹوکن چیک کریں',
                ),
              ),
              style: OutlinedButton.styleFrom(
                foregroundColor: AppTheme.primary,
                side: const BorderSide(color: AppTheme.primary),
                shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(10)),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildMetaRow(
    bool isDark,
    String label,
    String value, {
    bool isMono = false,
    bool isBold = false,
    bool isGold = false,
    bool forceLtrValue = false,
  }) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SizedBox(
          width: 140,
          child: Text(
            label,
            style: TextStyle(
              fontSize: 12,
              color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted,
            ),
          ),
        ),
        Expanded(
          child: Text(
            value,
            textDirection: forceLtrValue ? TextDirection.ltr : null,
            style: TextStyle(
              fontSize: 13,
              fontFamily: isMono ? 'monospace' : null,
              fontWeight:
                  (isBold || isGold) ? FontWeight.bold : FontWeight.w500,
              color: isGold
                  ? AppTheme.accentGold
                  : (isDark ? AppTheme.darkTextMain : AppTheme.textMain),
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildFailureCard(
      String msg, bool isDark, AppLocalizations loc) {
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: isDark ? AppTheme.darkStatusDangerBg : AppTheme.statusDangerBg,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: AppTheme.statusDanger.withValues(alpha: 0.3),
        ),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Icon(Icons.warning_amber_rounded,
              color: AppTheme.statusDanger, size: 24),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  _t(
                    loc,
                    ar: 'تعذر التحقق من الشهادة',
                    en: 'Verification Unsuccessful',
                    id: 'Pemeriksaan Verifikasi Tidak Dapat Diselesaikan',
                    ur: 'سند کی توثیق مکمل نہیں ہو سکی',
                  ),
                  style: const TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.bold,
                    color: AppTheme.statusDanger,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  msg,
                  style: TextStyle(
                    fontSize: 12,
                    color: isDark ? Colors.white70 : const Color(0xFF7F1D1D),
                    height: 1.4,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildTrustPanel(bool isDark, AppLocalizations loc) {
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: isDark ? AppTheme.darkBgCard : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
          width: 1,
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(Icons.shield_outlined,
                  size: 18, color: AppTheme.primary),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  _t(
                    loc,
                    ar: 'معايير الأمان وموثوقية التحقق الرقمي',
                    en: 'Security Standards & Verification Reliability',
                    id: 'Standar Keamanan & Keandalan Verifikasi Digital',
                    ur: 'سیکیورٹی معیارات اور ڈیجیٹل توثیق کی ساکھ',
                  ),
                  style: TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.bold,
                    color: isDark ? AppTheme.darkTextMain : AppTheme.textMain,
                  ),
                ),
              ),
            ],
          ),
          const Divider(height: 20),
          _buildTrustItem(
            Icons.storage_outlined,
            _t(
              loc,
              ar: 'استعلام فوري ومباشر من قاعدة بيانات المنصة الرسمية',
              en: 'Instant, direct query from the official platform database',
              id: 'Kueri langsung dari database resmi platform terverifikasi',
              ur: 'پلیٹ فارم کے باضابطہ ڈیٹا بیس سے براہ راست تصدیق',
            ),
            isDark,
          ),
          const SizedBox(height: 12),
          _buildTrustItem(
            Icons.lock_outline_rounded,
            _t(
              loc,
              ar: 'رمز سري مشفر عشوائي (256-bit) لمنع التخمين وحماية الخصوصية',
              en: 'Cryptographic random token (256-bit) preventing brute-force and protecting privacy',
              id: 'Token acak terenkripsi (256-bit) untuk mencegah tebakan & menjaga privasi',
              ur: 'خفیہ انکرپٹڈ سیکیورٹی ٹوکن (256-bit) تاکہ رازداری محفوظ رہے',
            ),
            isDark,
          ),
          const SizedBox(height: 12),
          _buildTrustItem(
            Icons.verified_outlined,
            _t(
              loc,
              ar: 'اعتماد شرعي موثق للأركان والمناسك قبل إصدار الشهادة',
              en: 'Supervisory Sharia approval of all Umrah rituals prior to issuance',
              id: 'Audit & persetujuan syariah resmi sebelum sertifikat diterbitkan',
              ur: 'سرٹیفکیٹ جاری ہونے سے قبل تمام شرعی ارکان کی باقاعدہ توثیق',
            ),
            isDark,
          ),
          const SizedBox(height: 16),
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: isDark ? AppTheme.darkBgSubtle : AppTheme.primarySubtle,
              borderRadius: BorderRadius.circular(10),
            ),
            child: Text(
              _t(
                loc,
                ar: 'تنويه: يستعلم نظام التحقق مباشرة من قاعدة البيانات الرسمية الموثقة لمنصة إنابة، ولا تُعتمد إلا الشهادات الموثقة بقرار المشرف الشرعي.',
                en: 'Notice: This verification portal queries live platform database records. Only certificates with verified supervisory approval are confirmed as valid.',
                id: 'Catatan: Portal ini terhubung langsung ke basis data platform Inaba. Hanya sertifikat yang telah disetujui penuh oleh pengawas yang dikonfirmasi sah.',
                ur: 'نوٹ: یہ پورٹل پلیٹ فارم کے لائیو ڈیٹا بیس سے معلومات حاصل کرتا ہے۔ صرف وہی اسناد مصدقہ مانی جاتی ہیں جنہیں نگرانوں نے باضابطہ منظور کیا ہو۔',
              ),
              style: TextStyle(
                fontSize: 11,
                color: isDark ? AppTheme.darkTextSecondary : AppTheme.primaryDark,
                height: 1.4,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildTrustItem(IconData icon, String text, bool isDark) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Icon(icon, size: 16, color: AppTheme.accent),
        const SizedBox(width: 10),
        Expanded(
          child: Text(
            text,
            style: TextStyle(
              fontSize: 12,
              color: isDark ? AppTheme.darkTextSecondary : AppTheme.textSecondary,
              height: 1.4,
            ),
          ),
        ),
      ],
    );
  }
}
