import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:http/http.dart' as http;
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../../core/auth/auth_state.dart';
import '../../../core/config/api_config.dart';
import '../../requester/widgets/requester_sub_page_header.dart';
import 'faq_screen.dart';

/// Contact Us / Request Assistance Screen (تواصل معنا / طلب مساعدة)
/// Sourced directly from website/contact.php and backend/lang/{ar,en,id,ur}.php
class ContactScreen extends StatefulWidget {
  const ContactScreen({super.key});

  @override
  State<ContactScreen> createState() => _ContactScreenState();
}

class _ContactScreenState extends State<ContactScreen> {
  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _nameController;
  late final TextEditingController _emailController;
  late final TextEditingController _messageController;

  String? _selectedSubject;
  bool _isSubmitting = false;
  bool _submittedSuccess = false;
  String? _submittedMessageNumber;
  String? _feedbackMessage;

  final List<Map<String, String>> _subjects = const [
    {
      'value': 'general',
      'ar': 'استفسار عام',
      'en': 'General Inquiry',
      'id': 'Pertanyaan Umum',
      'ur': 'عمومی استفسار',
    },
    {
      'value': 'how_to_use',
      'ar': 'كيفية تقديم ومتابعة الطلب',
      'en': 'How to Submit & Track Requests',
      'id': 'Cara Mengajukan & Melacak Permohonan',
      'ur': 'درخواست دینے اور فالو اپ کا طریقہ',
    },
    {
      'value': 'lifecycle',
      'ar': 'استفسار حول مراحل تنفيذ النسك',
      'en': 'Umrah Ritual Stages Inquiry',
      'id': 'Pertanyaan Tahapan Pelaksanaan Ibadah',
      'ur': 'مناسک عمرہ کے مراحل سے متعلق سوال',
    },
    {
      'value': 'privacy',
      'ar': 'الخصوصية وحماية الوثائق',
      'en': 'Privacy & Document Security',
      'id': 'Privasi & Keamanan Dokumen',
      'ur': 'رازداری اور دستاویزات کا تحفظ',
    },
    {
      'value': 'support',
      'ar': 'دعم فني ومساعدة تقنية',
      'en': 'Technical Support & Assistance',
      'id': 'Dukungan Teknis & Bantuan',
      'ur': 'تکنیکی مدد اور سپورٹ',
    },
  ];

  final List<Map<String, dynamic>> _inquiryTopics = const [
    {
      'icon': Icons.description_outlined,
      'titleAr': 'الاستفسارات العامة',
      'titleEn': 'General Inquiries',
      'titleId': 'Pertanyaan Umum',
      'titleUr': 'عمومی استفسارات',
      'descAr': 'معلومات حول المنصة ورسالتها ونطاق خدمات العمرة بالإنابة والضوابط المعتمدة.',
      'descEn': 'Overview of the platform, its mission, and proxy Umrah scope under Sharia guidelines.',
      'descId': 'Informasi tentang platform, misi, dan ruang lingkup layanan badal umrah sesuai syariat.',
      'descUr': 'پلیٹ فارم، اس کے مشن، اور شرعی رہنما خطوط کے تحت نیابت عمرہ کی تفصیلات۔',
      'color': Color(0xFF0E4D34),
      'bgColor': Color(0xFFE8F7F0),
    },
    {
      'icon': Icons.assignment_turned_in_outlined,
      'titleAr': 'المساعدة في تقديم الطلبات',
      'titleEn': 'Request Assistance',
      'titleId': 'Bantuan Pengajuan',
      'titleUr': 'درخواست میں مدد',
      'descAr': 'إرشادات رفع تقارير العجز وشهادات الوفاة والمستندات المطلوبة شرعاً للتدقيق.',
      'descEn': 'Guidance on uploading death certificates, medical reports, and eligibility documents.',
      'descId': 'Panduan mengunggah akta kematian, laporan medis, dan berkas persyaratan syariat.',
      'descUr': 'وفات سرٹیفکیٹ، میڈیکل رپورٹس، اور شرعی دستاویزات اپ لوڈ کرنے کی رہنمائی۔',
      'color': Color(0xFFC5A059),
      'bgColor': Color(0xFFFAF5EB),
    },
    {
      'icon': Icons.support_agent_outlined,
      'titleAr': 'الدعم الفني والتقني',
      'titleEn': 'Technical Support',
      'titleId': 'Dukungan Teknis',
      'titleUr': 'تکنیکی سپورٹ',
      'descAr': 'حل المشكلات التقنية المتعلقة بالحساب وكلمة المرور وتصفح المنصة وإشعاراتها.',
      'descEn': 'Resolving technical issues related to login, passwords, notifications, and navigation.',
      'descId': 'Menyelesaikan masalah teknis seputar akun, kata sandi, notifikasi, dan navigasi.',
      'descUr': 'اکاؤنٹ، پاس ورڈ، اطلاعات، اور پلیٹ فارم کے استعمال سے متعلق مسائل کا حل۔',
      'color': Color(0xFF1976D2),
      'bgColor': Color(0xFFE3F2FD),
    },
    {
      'icon': Icons.security_outlined,
      'titleAr': 'الامتثال وحماية البيانات',
      'titleEn': 'Privacy & Security',
      'titleId': 'Privasi & Kepatuhan',
      'titleUr': 'رازداری اور تعمیل',
      'descAr': 'معلومات حول معايير الأمان والسرية المتبعة لحماية خصوصية وسجلات المستفيدين.',
      'descEn': 'Details on cryptographic security and strict privacy protocols safeguarding user data.',
      'descId': 'Standar keamanan kriptografis dan protokol privasi ketat yang melindungi data pengguna.',
      'descUr': 'صارفین کے ڈیٹا اور رازداری کے تحفظ کے لیے سیکیورٹی پروٹوکول کی معلومات۔',
      'color': Color(0xFF7B1FA2),
      'bgColor': Color(0xFFF3E5F5),
    },
  ];

  @override
  void initState() {
    super.initState();
    final user = AuthState().currentUser;
    _nameController = TextEditingController(text: user?.fullName ?? '');
    _emailController = TextEditingController(text: user?.email ?? '');
    _messageController = TextEditingController();
  }

  @override
  void dispose() {
    _nameController.dispose();
    _emailController.dispose();
    _messageController.dispose();
    super.dispose();
  }

  String _t(AppLocalizations loc, {required String ar, required String en, required String id, required String ur}) {
    if (loc.isAr) return ar;
    if (loc.isUr) return ur;
    if (loc.isId) return id;
    return en;
  }

  Future<void> _handleSubmit() async {
    if (_isSubmitting) return;

    if (!_formKey.currentState!.validate()) {
      return;
    }

    setState(() {
      _isSubmitting = true;
    });

    final loc = AppLocalizations.of(context);
    final authState = AuthState();
    final token = authState.token;
    final url = Uri.parse('${ApiConfig.baseUrl}${ApiConfig.contact}');

    try {
      final response = await http.post(
        url,
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'Accept-Language': loc.languageCode,
          if (token != null && token.isNotEmpty) 'Authorization': 'Bearer $token',
        },
        body: jsonEncode({
          'full_name': _nameController.text.trim(),
          'email': _emailController.text.trim(),
          'subject': _selectedSubject ?? 'general',
          'message': _messageController.text.trim(),
        }),
      ).timeout(const Duration(seconds: 10));

      final decoded = jsonDecode(response.body);
      if (response.statusCode == 200 || response.statusCode == 201) {
        if (decoded['success'] == true) {
          final data = decoded['data'] as Map<String, dynamic>?;
          final msgNum = data?['message_number'] as String?;
          final msg = decoded['message'] as String?;

          if (!mounted) return;
          setState(() {
            _isSubmitting = false;
            _submittedSuccess = true;
            _submittedMessageNumber = msgNum;
            _feedbackMessage = msg ??
                _t(
                  loc,
                  ar: 'تم تسجيل رسالتك بنجاح وسيقوم فريق الدعم بمراجعتها والرد عليك.',
                  en: 'Your message has been submitted successfully and will be processed shortly.',
                  id: 'Pesan Anda telah berhasil dikirim dan tim dukungan kami akan segera menindaklanjutinya.',
                  ur: 'آپ کا پیغام کامیابی سے موصول ہو گیا ہے اور ہماری سپورٹ ٹیم جلد رابطہ کرے گی۔',
                );
          });
          return;
        }
      }

      final errorMsg = decoded['message'] as String? ??
          _t(
            loc,
            ar: 'تعذر إرسال الرسالة، يرجى المحاولة مرة أخرى.',
            en: 'Failed to send message, please try again.',
            id: 'Gagal mengirim pesan, silakan coba lagi.',
            ur: 'پیغام بھیجنے میں ناکامی، براہ کرم دوبارہ کوشش کریں۔',
          );
      if (!mounted) return;
      setState(() {
        _isSubmitting = false;
      });
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(errorMsg),
          backgroundColor: Colors.red.shade800,
        ),
      );
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _isSubmitting = false;
      });
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(_t(
            loc,
            ar: 'حدث خطأ في الاتصال: $e',
            en: 'Connection error: $e',
            id: 'Terjadi kesalahan koneksi: $e',
            ur: 'کنکشن کی خرابی: $e',
          )),
          backgroundColor: Colors.red.shade800,
        ),
      );
    }
  }

  void _resetForm() {
    setState(() {
      _submittedSuccess = false;
      _submittedMessageNumber = null;
      _messageController.clear();
      _selectedSubject = null;
    });
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;

    final pageTitle = _t(
      loc,
      ar: 'تواصل معنا / طلب مساعدة',
      en: 'Contact Us / Request Assistance',
      id: 'Hubungi Kami / Bantuan',
      ur: 'ہم سے رابطہ کریں / مدد کی درخواست',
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
            // 1. HERO HEADER BANNER
            _buildHeroBanner(isDark, loc),
            const SizedBox(height: 16),

            // 2. CONTACT FORM / FEEDBACK CARD
            _buildFormCard(isDark, loc),
            const SizedBox(height: 20),

            // 3. COMMON INQUIRY TOPICS (4 CARDS)
            _buildTopicsSection(isDark, loc),
            const SizedBox(height: 20),

            // 4. OFFICIAL CONTACT CHANNELS & ACADEMIC NOTICE
            _buildOfficialChannelsCard(isDark, loc),
            const SizedBox(height: 16),

            // 5. FAQ CTA BANNER
            _buildFaqCtaCard(isDark, loc),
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
          // Eyebrow badge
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
                const Icon(Icons.support_agent_rounded, size: 14, color: AppTheme.primary),
                const SizedBox(width: 6),
                Text(
                  _t(
                    loc,
                    ar: 'خدمة ومساندة على مدار الساعة',
                    en: '24/7 Dedicated Support',
                    id: 'Bantuan 24/7',
                    ur: '24/7 وقف مدد',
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
              ar: 'تواصل مع فريق الدعم الفني والاستشارات الشرعية',
              en: 'Connect with Inaba Support & Sharia Advisory',
              id: 'Hubungi Tim Dukungan & Konsultasi Syariat Inaba',
              ur: 'انابہ سپورٹ اور شرعی مشاورتی ٹیم سے رابطہ کریں',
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
              ar: 'يسعدنا الرد على استفساراتكم المتعلقة بطلبات العمرة بالإنابة، الضوابط الشرعية، الوثائق المطلوبة، أو تقديم الدعم الفني لكافة مستخدمي المنصة.',
              en: 'We are pleased to assist you regarding Umrah proxy requests, Sharia compliance, required medical documents, and technical inquiries.',
              id: 'Kami siap membantu Anda seputar permohonan badal umrah, ketentuan syariat, dokumen yang diperlukan, serta dukungan teknis platform.',
              ur: 'ہمیں نیابت عمرہ کی درخواستوں، شرعی ضوابط، مطلوبہ دستاویزات، اور تکنیکی رہنمائی کے بارے میں آپ کے سوالات کا جواب دینے میں خوشی ہے۔',
            ),
            style: TextStyle(
              fontSize: 13,
              color: isDark ? AppTheme.darkTextSecondary : AppTheme.textSecondary,
              height: 1.5,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildFormCard(bool isDark, AppLocalizations loc) {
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
      child: _submittedSuccess
          ? Column(
              crossAxisAlignment: CrossAxisAlignment.center,
              children: [
                Container(
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    color: isDark ? AppTheme.darkStatusSuccessBg : AppTheme.statusSuccessBg,
                    shape: BoxShape.circle,
                  ),
                  child: const Icon(
                    Icons.check_circle_outline_rounded,
                    size: 48,
                    color: AppTheme.primary,
                  ),
                ),
                const SizedBox(height: 16),
                Text(
                  _t(
                    loc,
                    ar: 'تم استلام رسالتك بنجاح',
                    en: 'Message Received Successfully',
                    id: 'Pesan Berhasil Diterima',
                    ur: 'آپ کا پیغام کامیابی سے موصول ہو گیا ہے',
                  ),
                  style: TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.bold,
                    color: isDark ? AppTheme.darkTextMain : AppTheme.textMain,
                  ),
                ),
                if (_submittedMessageNumber != null && _submittedMessageNumber!.isNotEmpty) ...[
                  const SizedBox(height: 8),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
                    decoration: BoxDecoration(
                      color: isDark ? const Color(0xFF162D22) : const Color(0xFFE8F7F0),
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(color: AppTheme.primary.withValues(alpha: 0.3)),
                    ),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(
                          _t(
                            loc,
                            ar: 'الرقم المرجعي: ',
                            en: 'Reference No: ',
                            id: 'Nomor Referensi: ',
                            ur: 'حوالہ نمبر: ',
                          ),
                          style: TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w600,
                            color: isDark ? AppTheme.darkTextSecondary : AppTheme.textSecondary,
                          ),
                        ),
                        Directionality(
                          textDirection: TextDirection.ltr,
                          child: SelectableText(
                            _submittedMessageNumber!,
                            style: const TextStyle(
                              fontSize: 13.5,
                              fontWeight: FontWeight.bold,
                              fontFamily: 'monospace',
                              color: AppTheme.primary,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
                const SizedBox(height: 8),
                Text(
                  _feedbackMessage ?? '',
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontSize: 13,
                    color: isDark ? AppTheme.darkTextSecondary : AppTheme.textSecondary,
                    height: 1.5,
                  ),
                ),
                const SizedBox(height: 20),
                OutlinedButton.icon(
                  onPressed: _resetForm,
                  icon: const Icon(Icons.refresh_rounded, size: 16),
                  label: Text(
                    _t(
                      loc,
                      ar: 'إرسال رسالة أخرى',
                      en: 'Send Another Message',
                      id: 'Kirim Pesan Lain',
                      ur: 'دوسرا پیغام بھیجیں',
                    ),
                  ),
                  style: OutlinedButton.styleFrom(
                    foregroundColor: AppTheme.primary,
                    side: const BorderSide(color: AppTheme.primary),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                ),
              ],
            )
          : Form(
              key: _formKey,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      const Icon(Icons.mail_outline_rounded, size: 20, color: AppTheme.primary),
                      const SizedBox(width: 8),
                      Text(
                        _t(
                          loc,
                          ar: 'أرسل لنا رسالة مباشرة',
                          en: 'Send Us a Direct Message',
                          id: 'Kirimkan Pesan Langsung kepada Kami',
                          ur: 'ہمیں براہ راست پیغام بھیجیں',
                        ),
                        style: TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.bold,
                          color: isDark ? AppTheme.darkTextMain : AppTheme.textMain,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 6),
                  Text(
                    _t(
                      loc,
                      ar: 'يرجى تعبئة الحقول التالية وسيقوم المختصون بالرد عليك في أقرب وقت ممكن.',
                      en: 'Please complete the fields below and our specialists will respond promptly.',
                      id: 'Silakan isi formulir di bawah ini dan tim spesialis kami akan segera menindaklanjuti.',
                      ur: 'براہ کرم نیچے دیے گئے خانے پُر کریں اور ہمارے ماہرین جلد از جلد آپ کو جواب دیں گے۔',
                    ),
                    style: TextStyle(
                      fontSize: 12,
                      color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted,
                    ),
                  ),
                  const SizedBox(height: 18),

                  // Full Name
                  Text(
                    _t(
                      loc,
                      ar: 'الاسم الكامل *',
                      en: 'Full Name *',
                      id: 'Nama Lengkap *',
                      ur: 'مکمل نام *',
                    ),
                    style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w600,
                      color: isDark ? AppTheme.darkTextMain : AppTheme.textMain,
                    ),
                  ),
                  const SizedBox(height: 6),
                  TextFormField(
                    controller: _nameController,
                    decoration: InputDecoration(
                      hintText: _t(
                        loc,
                        ar: 'أدخل اسمك الكامل',
                        en: 'Enter your full name',
                        id: 'Masukkan nama lengkap Anda',
                        ur: 'اپنا مکمل نام درج کریں',
                      ),
                      prefixIcon: const Icon(Icons.person_outline_rounded, size: 20, color: AppTheme.primary),
                    ),
                    validator: (val) {
                      if (val == null || val.trim().isEmpty) {
                        return _t(
                          loc,
                          ar: 'يرجى إدخال الاسم الكامل',
                          en: 'Please enter your full name',
                          id: 'Silakan masukkan nama lengkap Anda',
                          ur: 'براہ کرم اپنا مکمل نام درج کریں',
                        );
                      }
                      return null;
                    },
                  ),
                  const SizedBox(height: 14),

                  // Email
                  Text(
                    _t(
                      loc,
                      ar: 'البريد الإلكتروني *',
                      en: 'Email Address *',
                      id: 'Alamat Email *',
                      ur: 'ای میل ایڈریس *',
                    ),
                    style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w600,
                      color: isDark ? AppTheme.darkTextMain : AppTheme.textMain,
                    ),
                  ),
                  const SizedBox(height: 6),
                  TextFormField(
                    controller: _emailController,
                    keyboardType: TextInputType.emailAddress,
                    textDirection: TextDirection.ltr,
                    decoration: const InputDecoration(
                      hintText: 'example@domain.com',
                      prefixIcon: Icon(Icons.email_outlined, size: 20, color: AppTheme.primary),
                    ),
                    validator: (val) {
                      if (val == null || val.trim().isEmpty) {
                        return _t(
                          loc,
                          ar: 'يرجى إدخال البريد الإلكتروني',
                          en: 'Please enter your email',
                          id: 'Silakan masukkan email Anda',
                          ur: 'براہ کرم اپنا ای میل درج کریں',
                        );
                      }
                      if (!val.contains('@') || !val.contains('.')) {
                        return _t(
                          loc,
                          ar: 'صيغة البريد الإلكتروني غير صحيحة',
                          en: 'Invalid email format',
                          id: 'Format email tidak valid',
                          ur: 'ای میل کا فارمیٹ درست نہیں ہے',
                        );
                      }
                      return null;
                    },
                  ),
                  const SizedBox(height: 14),

                  // Subject Dropdown
                  Text(
                    _t(
                      loc,
                      ar: 'موضوع الرسالة *',
                      en: 'Inquiry Subject *',
                      id: 'Subjek Pesan *',
                      ur: 'پیغام کا عنوان *',
                    ),
                    style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w600,
                      color: isDark ? AppTheme.darkTextMain : AppTheme.textMain,
                    ),
                  ),
                  const SizedBox(height: 6),
                  DropdownButtonFormField<String>(
                    initialValue: _selectedSubject,
                    decoration: InputDecoration(
                      prefixIcon: const Icon(Icons.list_alt_rounded, size: 20, color: AppTheme.primary),
                      hintText: _t(
                        loc,
                        ar: 'اختر موضوع الاستفسار',
                        en: 'Select inquiry subject',
                        id: 'Pilih subjek pertanyaan',
                        ur: 'استفسار کا عنوان منتخب کریں',
                      ),
                    ),
                    dropdownColor: isDark ? AppTheme.darkBgCard : Colors.white,
                    items: _subjects.map((sub) {
                      final label = loc.isAr
                          ? sub['ar']!
                          : (loc.isUr
                              ? sub['ur']!
                              : (loc.isId ? sub['id']! : sub['en']!));
                      return DropdownMenuItem<String>(
                        value: sub['value'],
                        child: Text(
                          label,
                          style: TextStyle(
                            fontSize: 13,
                            color: isDark ? AppTheme.darkTextMain : AppTheme.textMain,
                          ),
                        ),
                      );
                    }).toList(),
                    onChanged: (val) {
                      setState(() {
                        _selectedSubject = val;
                      });
                    },
                    validator: (val) {
                      if (val == null || val.isEmpty) {
                        return _t(
                          loc,
                          ar: 'يرجى اختيار موضوع الرسالة',
                          en: 'Please select a subject',
                          id: 'Silakan pilih subjek pesan',
                          ur: 'براہ کرم پیغام کا عنوان منتخب کریں',
                        );
                      }
                      return null;
                    },
                  ),
                  const SizedBox(height: 14),

                  // Message Field
                  Text(
                    _t(
                      loc,
                      ar: 'نص الرسالة أو الاستفسار *',
                      en: 'Message or Inquiry *',
                      id: 'Isi Pesan atau Pertanyaan *',
                      ur: 'پیغام یا استفسار کی تفصیل *',
                    ),
                    style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w600,
                      color: isDark ? AppTheme.darkTextMain : AppTheme.textMain,
                    ),
                  ),
                  const SizedBox(height: 6),
                  TextFormField(
                    controller: _messageController,
                    maxLines: 4,
                    decoration: InputDecoration(
                      hintText: _t(
                        loc,
                        ar: 'اكتب استفسارك بالتفصيل (10 أحرف كحد أدنى)...',
                        en: 'Write your inquiry details (minimum 10 characters)...',
                        id: 'Tuliskan pertanyaan Anda secara rinci (minimal 10 karakter)...',
                        ur: 'اپنے استفسار کی تفصیل لکھیں (کم از کم 10 حروف)...',
                      ),
                      alignLabelWithHint: true,
                    ),
                    validator: (val) {
                      if (val == null || val.trim().length < 10) {
                        return _t(
                          loc,
                          ar: 'نص الرسالة يجب ألا يقل عن 10 أحرف',
                          en: 'Message must be at least 10 characters',
                          id: 'Pesan harus minimal 10 karakter',
                          ur: 'پیغام کم از کم 10 حروف کا ہونا چاہیے',
                        );
                      }
                      return null;
                    },
                  ),
                  const SizedBox(height: 20),

                  // Submit Button
                  SizedBox(
                    width: double.infinity,
                    height: 48,
                    child: ElevatedButton.icon(
                      onPressed: _isSubmitting ? null : _handleSubmit,
                      icon: _isSubmitting
                          ? const SizedBox(
                              width: 18,
                              height: 18,
                              child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                            )
                          : const Icon(Icons.send_rounded, size: 18),
                      label: Text(
                        _isSubmitting
                            ? _t(
                                loc,
                                ar: 'جاري الإرسال...',
                                en: 'Sending...',
                                id: 'Sedang mengirim...',
                                ur: 'ارسال کیا جا رہا ہے...',
                              )
                            : _t(
                                loc,
                                ar: 'إرسال الرسالة الآن',
                                en: 'Send Message Now',
                                id: 'Kirim Pesan Sekarang',
                                ur: 'ابھی پیغام بھیجیں',
                              ),
                        style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14),
                      ),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: AppTheme.primary,
                        foregroundColor: Colors.white,
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(10),
                        ),
                      ),
                    ),
                  ),
                ],
              ),
            ),
    );
  }

  Widget _buildTopicsSection(bool isDark, AppLocalizations loc) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            const Icon(Icons.category_outlined, size: 18, color: AppTheme.accent),
            const SizedBox(width: 8),
            Text(
              _t(
                loc,
                ar: 'مجالات الاستفسار الشائعة',
                en: 'Common Inquiry Topics',
                id: 'Topik Pertanyaan Umum',
                ur: 'عام استفسارات کے موضوعات',
              ),
              style: TextStyle(
                fontSize: 15,
                fontWeight: FontWeight.bold,
                color: isDark ? AppTheme.darkTextMain : AppTheme.textMain,
              ),
            ),
          ],
        ),
        const SizedBox(height: 12),
        GridView.builder(
          shrinkWrap: true,
          physics: const NeverScrollableScrollPhysics(),
          itemCount: _inquiryTopics.length,
          gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
            crossAxisCount: 2,
            crossAxisSpacing: 10,
            mainAxisSpacing: 10,
            childAspectRatio: 0.88,
          ),
          itemBuilder: (context, index) {
            final topic = _inquiryTopics[index];
            final title = loc.isAr
                ? topic['titleAr'] as String
                : (loc.isUr
                    ? topic['titleUr'] as String
                    : (loc.isId ? topic['titleId'] as String : topic['titleEn'] as String));
            final desc = loc.isAr
                ? topic['descAr'] as String
                : (loc.isUr
                    ? topic['descUr'] as String
                    : (loc.isId ? topic['descId'] as String : topic['descEn'] as String));

            return Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: isDark ? AppTheme.darkBgCard : Colors.white,
                borderRadius: BorderRadius.circular(14),
                border: Border.all(
                  color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
                  width: 1,
                ),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Container(
                    padding: const EdgeInsets.all(8),
                    decoration: BoxDecoration(
                      color: isDark
                          ? (topic['color'] as Color).withValues(alpha: 0.15)
                          : (topic['bgColor'] as Color),
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: Icon(topic['icon'] as IconData, size: 20, color: topic['color'] as Color),
                  ),
                  const SizedBox(height: 10),
                  Text(
                    title,
                    style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.bold,
                      color: isDark ? AppTheme.darkTextMain : AppTheme.textMain,
                    ),
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                  ),
                  const SizedBox(height: 6),
                  Expanded(
                    child: Text(
                      desc,
                      style: TextStyle(
                        fontSize: 11,
                        color: isDark ? AppTheme.darkTextSecondary : AppTheme.textSecondary,
                        height: 1.4,
                      ),
                      overflow: TextOverflow.fade,
                    ),
                  ),
                ],
              ),
            );
          },
        ),
      ],
    );
  }

  Widget _buildOfficialChannelsCard(bool isDark, AppLocalizations loc) {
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
          Text(
            _t(
              loc,
              ar: 'قنوات التواصل الرسمية',
              en: 'Official Channels',
              id: 'Saluran Resmi',
              ur: 'سرکاری رابطے کے ذرائع',
            ),
            style: TextStyle(
              fontSize: 14,
              fontWeight: FontWeight.bold,
              color: isDark ? AppTheme.darkTextMain : AppTheme.textMain,
            ),
          ),
          const Divider(height: 20),
          ListTile(
            contentPadding: EdgeInsets.zero,
            dense: true,
            leading: Container(
              padding: const EdgeInsets.all(8),
              decoration: BoxDecoration(
                color: isDark ? AppTheme.primaryDark : AppTheme.primaryLight,
                borderRadius: BorderRadius.circular(8),
              ),
              child: const Icon(Icons.alternate_email_rounded, size: 18, color: AppTheme.primary),
            ),
            title: const Directionality(
              textDirection: TextDirection.ltr,
              child: Text(
                'info@inaba.sa',
                style: TextStyle(fontWeight: FontWeight.w600, fontSize: 13),
              ),
            ),
            subtitle: Text(
              _t(
                loc,
                ar: 'البريد الإلكتروني المعتمد للمنصة',
                en: 'Official Platform Email',
                id: 'Email Resmi Platform',
                ur: 'پلیٹ فارم کا سرکاری ای میل',
              ),
              style: const TextStyle(fontSize: 11),
            ),
            trailing: IconButton(
              icon: const Icon(Icons.copy_rounded, size: 16),
              tooltip: _t(
                loc,
                ar: 'نسخ البريد',
                en: 'Copy Email',
                id: 'Salin Email',
                ur: 'ای میل کاپی کریں',
              ),
              onPressed: () {
                Clipboard.setData(const ClipboardData(text: 'info@inaba.sa'));
                ScaffoldMessenger.of(context).showSnackBar(
                  SnackBar(
                    content: Text(
                      _t(
                        loc,
                        ar: 'تم نسخ البريد الإلكتروني',
                        en: 'Email copied to clipboard',
                        id: 'Email disalin ke papan klip',
                        ur: 'ای میل کلپ بورڈ پر کاپی ہو گیا ہے',
                      ),
                    ),
                    duration: const Duration(seconds: 2),
                  ),
                );
              },
            ),
          ),
          const SizedBox(height: 6),
          ListTile(
            contentPadding: EdgeInsets.zero,
            dense: true,
            leading: Container(
              padding: const EdgeInsets.all(8),
              decoration: BoxDecoration(
                color: isDark ? AppTheme.primaryDark : AppTheme.primaryLight,
                borderRadius: BorderRadius.circular(8),
              ),
              child: const Icon(Icons.school_outlined, size: 18, color: AppTheme.primary),
            ),
            title: Text(
              _t(
                loc,
                ar: 'مشروع تخرج أكاديمي — 2026',
                en: 'Academic Graduation Project — 2026',
                id: 'Proyek Kelulusan Akademik — 2026',
                ur: 'تعلیمی گریجویشن پروجیکٹ — 2026',
              ),
              style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13),
            ),
            subtitle: Text(
              _t(
                loc,
                ar: 'كلية علوم الحاسب وتقنية المعلومات',
                en: 'College of Computer Science & IT',
                id: 'Fakultas Ilmu Komputer & TI',
                ur: 'فیکلٹی آف کمپیوٹر سائنس اینڈ آئی ٹی',
              ),
              style: const TextStyle(fontSize: 11),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildFaqCtaCard(bool isDark, AppLocalizations loc) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: isDark ? AppTheme.darkBgSubtle : AppTheme.primarySubtle,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: AppTheme.primary.withValues(alpha: 0.2),
          width: 1,
        ),
      ),
      child: Row(
        children: [
          const Icon(Icons.help_outline_rounded, color: AppTheme.primary, size: 28),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  _t(
                    loc,
                    ar: 'هل تبحث عن إجابة سريعة؟',
                    en: 'Looking for Quick Answers?',
                    id: 'Mencari Jawaban Cepat?',
                    ur: 'کیا آپ فوری جواب تلاش کر رہے ہیں؟',
                  ),
                  style: TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.bold,
                    color: isDark ? AppTheme.darkTextMain : AppTheme.primaryDark,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  _t(
                    loc,
                    ar: 'قد تجد إجابة فورية لسؤالك في قسم الأسئلة الشائعة.',
                    en: 'You might find an instant answer in our comprehensive FAQ.',
                    id: 'Anda dapat menemukan jawaban langsung di bagian Tanya Jawab Umum.',
                    ur: 'آپ کو ہمارے عمومی سوالات کے سیکشن میں فوری جواب مل سکتا ہے۔',
                  ),
                  style: TextStyle(
                    fontSize: 11,
                    color: isDark ? AppTheme.darkTextSecondary : AppTheme.textSecondary,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(width: 8),
          TextButton(
            onPressed: () {
              Navigator.of(context).push(
                MaterialPageRoute(builder: (_) => const FaqScreen()),
              );
            },
            style: TextButton.styleFrom(
              foregroundColor: AppTheme.primary,
              textStyle: const TextStyle(fontWeight: FontWeight.bold, fontSize: 12),
            ),
            child: Text(
              _t(
                loc,
                ar: 'تصفح الآن ←',
                en: 'Browse →',
                id: 'Jelajahi Sekarang →',
                ur: 'ابھی دیکھیں ←',
              ),
            ),
          ),
        ],
      ),
    );
  }
}
