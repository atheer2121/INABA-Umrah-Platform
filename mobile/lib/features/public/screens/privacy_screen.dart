import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../requester/widgets/requester_sub_page_header.dart';

/// Privacy Policy Screen (سياسة الخصوصية وسرية البيانات)
/// Sourced directly from website/privacy.php and backend/lang/{ar,en,id,ur}.php.
/// Displays all 6 canonical sections with numbered badges, reading time,
/// table of contents filter, and security guarantees across 4 languages.
class PrivacyScreen extends StatefulWidget {
  const PrivacyScreen({super.key});

  @override
  State<PrivacyScreen> createState() => _PrivacyScreenState();
}

class _PrivacyScreenState extends State<PrivacyScreen> {
  int? _selectedSection;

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

  static const List<Map<String, dynamic>> _sections = [
    {
      'id': 1,
      'badge': '01',
      'icon': Icons.folder_shared_outlined,
      'titleAr': 'البيانات التي نجمعها',
      'titleEn': 'Information We Collect',
      'titleId': 'Data yang Kami Kumpulkan',
      'titleUr': 'وہ معلومات جو ہم جمع کرتے ہیں',
      'descAr':
          'نقوم بجمع البيانات اللازمة لأداء وتوثيق العمرة بالإنابة بما في ذلك: الأسماء، أرقام الهواتف، البريد الإلكتروني، وثائق الهوية الوطنية أو الإقامة، والوثائق الثبوتية الرسمية (شهادات الوفاة، والتقارير الطبية المعتمدة).',
      'descEn':
          'We collect personal information necessary for performing and verifying proxy Umrah services, including names, contact numbers, email addresses, national IDs/Iqamas, and official supporting documents (death certificates, medical reports).',
      'descId':
          'Kami hanya mengumpulkan data yang diperlukan untuk memproses dan memverifikasi badal umrah, meliputi nama, nomor kontak, email, identitas resmi (KTP/Iqama), dan dokumen pendukung (akta kematian atau laporan medis).',
      'descUr':
          'ہم صرف وہی معلومات جمع کرتے ہیں جو نیابتی عمرہ کی شرعی ادائیگی اور تصدیق کے لیے درکار ہوں، جیسے نام، رابطہ نمبر، ای میل، قومی شناختی کارڈ/اقامہ اور سرکاری تائیدی دستاویزات (ڈیتھ سرٹیفکیٹ، میڈیکل رپورٹس)۔',
    },
    {
      'id': 2,
      'badge': '02',
      'icon': Icons.tune_rounded,
      'titleAr': 'أغراض معالجة البيانات',
      'titleEn': 'Purpose of Data Processing',
      'titleId': 'Tujuan Pengolahan Data',
      'titleUr': 'معلومات کے استعمال کا مقصد',
      'descAr':
          'تُعالج البيانات حصراً لأغراض: (1) التحقق الشرعي من أهلية المستفيد، (2) تزويد المؤدي بالاسم والأدعية المطلوبة للتلبية بها، (3) إصدار شهادات الإنجاز، و(4) حفظ سجلات التدقيق الأمني.',
      'descEn':
          'Collected data is processed strictly for: (1) verifying Sharia eligibility of beneficiaries, (2) communicating ritual supplications to performers, (3) issuing authenticated completion certificates, and (4) maintaining secure audit logs.',
      'descId':
          'Data yang dikumpulkan digunakan semata-mata untuk: (1) memverifikasi kelayakan syariat penerima manfaat, (2) menyampaikan titipan doa kepada pelaksana, (3) menerbitkan sertifikat resmi, dan (4) memelihara catatan audit sistem.',
      'descUr':
          'جمع شدہ ڈیٹا کا مقصد: (۱) مستفید کی شرعی اہلیت کی تصدیق، (۲) ادا کنندہ کو خصوصی دعائیں پہنچانا، (۳) مصدقہ اسناد کا اجراء، اور (۴) محفوظ آڈٹ لاگ برقرار رکھنا ہے۔',
    },
    {
      'id': 3,
      'badge': '03',
      'icon': Icons.lock_outline_rounded,
      'titleAr': 'أمن وتخزين الملفات والمستندات',
      'titleEn': 'Document Storage & Security',
      'titleId': 'Keamanan Penyimpanan Dokumen',
      'titleUr': 'دستاویزات کا محفوظ ذخیرہ',
      'descAr':
          'تُحفظ كافة المستندات والوثائق الطبية في وحدات تخزين محمية بنظام التحقق من المسار، ولا يمكن الوصول إليها إلا للمراجعين والمشرفين المصرح لهم بموجب الصلاحيات المقررة.',
      'descEn':
          'All uploaded identification and medical records are stored in restricted-access directories protected by path traversal prevention and strict role-based access controls.',
      'descId':
          'Seluruh berkas identitas dan laporan medis disimpan dalam direktori dengan keamanan tinggi, terenkripsi, dan hanya dapat diakses melalui otorisasi peran ketat.',
      'descUr':
          'اپلوڈ کردہ تمام شناختی اور میڈیکل دستاویزات کڑی نگرانی والے محفوظ فولڈرز میں انکرپشن اور کردار پر مبنی رسائی کے اصولوں کے تحت محفوظ رکھی جاتی ہیں۔',
    },
    {
      'id': 4,
      'badge': '04',
      'icon': Icons.do_not_disturb_on_outlined,
      'titleAr': 'عدم مشاركة البيانات مع جهات تجارية',
      'titleEn': 'Data Sharing & Third Parties',
      'titleId': 'Larangan Berbagi kepada Pihak Ketiga',
      'titleUr': 'ڈیٹا کا عدم اشتراک',
      'descAr':
          'نلتزم بعدم بيع أو تأجير أو مشاركة بيانات المستخدمين أو المستفيدين مع أي جهات تجارية خارجية، وتقتصر إتاحة البيانات على الكادر الإداري والمشرف الشرعي والمؤدي المكلف بالنسك.',
      'descEn':
          'We do not sell, rent, or share personal data with commercial third parties. Data is accessible solely to authorized platform administrators, Sharia supervisors, and the specifically assigned performer.',
      'descId':
          'Kami tidak menjual, menyewakan, atau membagikan data pribadi Anda kepada pihak komersial mana pun. Akses hanya diberikan kepada administrator, pengawas syariat, dan pelaksana yang ditugaskan.',
      'descUr':
          'ہم صارفین کا ذاتی ڈیٹا کسی تجارتی ادارے کو فروخت یا شیئر نہیں کرتے۔ یہ معلومات صرف مجاز ایڈمنسٹریٹرز، شرعی نگرانوں اور متعین کردہ ادا کنندہ کے لیے قابلِ رسائی ہوتی ہیں۔',
    },
    {
      'id': 5,
      'badge': '05',
      'icon': Icons.videocam_outlined,
      'titleAr': 'خصوصية التوثيقات المرئية',
      'titleEn': 'Requester Privacy in Evidence Sharing',
      'titleId': 'Privasi dalam Dokumentasi Manasik',
      'titleUr': 'ثبوتوں میں درخواست گزار کی رازداری',
      'descAr':
          'تقتصر التسجيلات المرئية المنشورة في لوحة تحكم المستخدم على المشاعر المقدسة ونطق اسم المستفيد، دون إظهار أي بيانات مالية أو معلومات حساسة.',
      'descEn':
          'Audiovisual proofs published in the requester dashboard display only ritual activities in holy sites and the beneficiary’s vocalized name; requester contact and payment details remain completely confidential.',
      'descId':
          'Video yang ditampilkan di dasbor hanya menampilkan prosesi ibadah dan pelafalan nama penerima manfaat; rincian kontak dan pembayaran pemohon tetap dirahasiakan sepenuhnya.',
      'descUr':
          'ڈیش بورڈ پر نظر آنے والی ویڈیوز میں صرف مناسک اور مستفید کا پکارا گیا نام ظاہر ہوتا ہے؛ درخواست گزار کے رابطے یا ادائیگی کی تفصیلات خفیہ رہتی ہیں۔',
    },
    {
      'id': 6,
      'badge': '06',
      'icon': Icons.admin_panel_settings_outlined,
      'titleAr': 'حقوق المستخدم وحفظ السجلات',
      'titleEn': 'User Rights & Data Retention',
      'titleId': 'Hak Pengguna & Retensi Data',
      'titleUr': 'صارف کے حقوق اور ڈیٹا کی برقراری',
      'descAr':
          'يحق للمستخدم طلب مراجعة أو تصحيح بياناته الشخصية، مع التزام المنصة بالاحتفاظ بسجلات العمليات المنفذة وفق متطلبات الأنظمة وسجلات التدقيق غير القابلة للتعديل.',
      'descEn':
          'Users may request updates to their profile information or deletion of unlinked records by contacting platform administration, subject to statutory retention requirements for completed audit logs.',
      'descId':
          'Pengguna berhak memperbarui data profil mereka atau meminta penghapusan berkas yang tidak terikat dengan audit manasik resmi yang wajib diarsipkan secara hukum.',
      'descUr':
          'صارفین اپنی پروفائل معلومات میں درستگی یا غیر متعلقہ ڈیٹا کو ہٹانے کی درخواست کر سکتے ہیں، ماسوائے ان لاگز کے جن کا قانونی و شرعی تقاضوں کے تحت برقرار رکھنا ضروری ہے۔',
    },
  ];

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;

    final pageTitle = _t(
      loc,
      ar: 'سياسة الخصوصية وحماية البيانات',
      en: 'Privacy Policy & Data Protection',
      id: 'Kebijakan Privasi & Perlindungan Data',
      ur: 'رازداری کی پالیسی و ڈیٹا کا تحفظ',
    );

    final displayedSections = _selectedSection == null
        ? _sections
        : _sections.where((s) => s['id'] == _selectedSection).toList();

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

            // 2. TABLE OF CONTENTS
            _buildTocFilter(isDark, loc),
            const SizedBox(height: 16),

            // 3. SECTIONS
            ...displayedSections.map((sec) => _buildSectionCard(sec, isDark, loc)),

            const SizedBox(height: 16),

            // 4. SECURITY & COMPLIANCE GUARANTEE
            _buildGuaranteeCard(isDark, loc),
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
          Row(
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
                    const Icon(Icons.shield_outlined, size: 14, color: AppTheme.primary),
                    const SizedBox(width: 6),
                    Text(
                      _t(
                        loc,
                        ar: 'الوثائق والسياسات الرسمية',
                        en: 'Official Privacy Policy',
                        id: 'Dokumen & Kebijakan Resmi',
                        ur: 'سرکاری دستاویزات اور پالیسیاں',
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
              const Spacer(),
              Row(
                children: [
                  const Icon(Icons.timer_outlined, size: 14, color: AppTheme.textMuted),
                  const SizedBox(width: 4),
                  Text(
                    _t(
                      loc,
                      ar: 'مدة القراءة: 4 دقائق',
                      en: '4 min read',
                      id: 'Estimasi baca: 4 menit',
                      ur: 'پڑھنے کا دورانیہ: 4 منٹ',
                    ),
                    style: TextStyle(
                      fontSize: 11,
                      color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted,
                    ),
                  ),
                ],
              ),
            ],
          ),
          const SizedBox(height: 12),
          Text(
            _t(
              loc,
              ar: 'سياسة الخصوصية وحماية البيانات',
              en: 'Privacy Policy & Data Protection',
              id: 'Kebijakan Privasi & Perlindungan Data',
              ur: 'رازداری کی پالیسی اور ڈیٹا کا تحفظ',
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
              ar: 'التزامنا الصارم بحماية سرية البيانات الشخصية، الهويات، والتقارير الطبية للمستخدمين والمستفيدين.',
              en: 'How we safeguard personal information, identity records, and supporting documents.',
              id: 'Komitmen kami dalam melindungi data pribadi, identitas, dan dokumen resmi Anda.',
              ur: 'ہم ذاتی معلومات، شناختی ریکارڈز اور تائیدی دستاویزات کی حفاظت کیسے کرتے ہیں۔',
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

  Widget _buildTocFilter(bool isDark, AppLocalizations loc) {
    final allLabel = _t(
      loc,
      ar: 'كافة البنود (6)',
      en: 'All Sections (6)',
      id: 'Semua Bagian (6)',
      ur: 'تمام دفعات (6)',
    );

    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      physics: const BouncingScrollPhysics(),
      child: Row(
        children: [
          ChoiceChip(
            selected: _selectedSection == null,
            onSelected: (val) {
              setState(() {
                _selectedSection = null;
              });
            },
            label: Text(
              allLabel,
              style: TextStyle(
                fontSize: 12,
                fontWeight: _selectedSection == null ? FontWeight.bold : FontWeight.w500,
                color: _selectedSection == null
                    ? Colors.white
                    : (isDark ? AppTheme.darkTextMain : AppTheme.textMain),
              ),
            ),
            selectedColor: AppTheme.primary,
            backgroundColor: isDark ? AppTheme.darkBgCard : Colors.white,
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(20),
              side: BorderSide(
                color: _selectedSection == null
                    ? AppTheme.primary
                    : (isDark ? AppTheme.darkBorder : AppTheme.borderColor),
              ),
            ),
          ),
          const SizedBox(width: 8),
          ..._sections.map((sec) {
            final isSelected = _selectedSection == sec['id'];
            final title = _getSectionTitle(sec, loc);
            return Padding(
              padding: const EdgeInsetsDirectional.only(end: 8.0),
              child: ChoiceChip(
                selected: isSelected,
                onSelected: (val) {
                  setState(() {
                    _selectedSection = isSelected ? null : sec['id'] as int;
                  });
                },
                label: Text(
                  '${sec['badge']} - $title',
                  style: TextStyle(
                    fontSize: 12,
                    fontWeight: isSelected ? FontWeight.bold : FontWeight.w500,
                    color: isSelected
                        ? Colors.white
                        : (isDark ? AppTheme.darkTextMain : AppTheme.textMain),
                  ),
                ),
                selectedColor: AppTheme.primary,
                backgroundColor: isDark ? AppTheme.darkBgCard : Colors.white,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(20),
                  side: BorderSide(
                    color: isSelected
                        ? AppTheme.primary
                        : (isDark ? AppTheme.darkBorder : AppTheme.borderColor),
                  ),
                ),
              ),
            );
          }),
        ],
      ),
    );
  }

  String _getSectionTitle(Map<String, dynamic> sec, AppLocalizations loc) {
    switch (loc.locale.languageCode) {
      case 'ar':
        return sec['titleAr'] as String;
      case 'id':
        return (sec['titleId'] ?? sec['titleEn']) as String;
      case 'ur':
        return (sec['titleUr'] ?? sec['titleAr']) as String;
      case 'en':
      default:
        return sec['titleEn'] as String;
    }
  }

  String _getSectionDesc(Map<String, dynamic> sec, AppLocalizations loc) {
    switch (loc.locale.languageCode) {
      case 'ar':
        return sec['descAr'] as String;
      case 'id':
        return (sec['descId'] ?? sec['descEn']) as String;
      case 'ur':
        return (sec['descUr'] ?? sec['descAr']) as String;
      case 'en':
      default:
        return sec['descEn'] as String;
    }
  }

  Widget _buildSectionCard(Map<String, dynamic> sec, bool isDark, AppLocalizations loc) {
    final title = _getSectionTitle(sec, loc);
    final desc = _getSectionDesc(sec, loc);
    final icon = sec['icon'] as IconData;

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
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
              Container(
                width: 32,
                height: 32,
                alignment: Alignment.center,
                decoration: BoxDecoration(
                  color: isDark ? AppTheme.primaryDark : AppTheme.primaryLight,
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Text(
                  sec['badge'] as String,
                  style: const TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.bold,
                    color: AppTheme.primary,
                  ),
                ),
              ),
              const SizedBox(width: 10),
              Icon(icon, size: 18, color: AppTheme.accent),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  title,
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
          Text(
            desc,
            style: TextStyle(
              fontSize: 13,
              color: isDark ? AppTheme.darkTextSecondary : AppTheme.textSecondary,
              height: 1.6,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildGuaranteeCard(bool isDark, AppLocalizations loc) {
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
          const Icon(Icons.verified_user_rounded, color: AppTheme.primary, size: 24),
          const SizedBox(width: 12),
          Expanded(
            child: Text(
              _t(
                loc,
                ar: 'تلتزم منصة إنابة بالضوابط الوطنية لحماية البيانات الشخصية والسرية المصرفية والطبية المعمول بها في المملكة العربية السعودية.',
                en: 'Inaba adheres to national personal data protection, financial confidentiality, and medical privacy standards in the Kingdom of Saudi Arabia.',
                id: 'Inaba berkomitmen penuh mematuhi undang-undang pelindungan data pribadi nasional, kerahasiaan perbankan, dan privasi medis di Kerajaan Arab Saudi.',
                ur: 'منصۂ انابہ مملکت سعودی عرب کے ذاتی ڈیٹا کے تحفظ اور بینکاری و طبی رازداری کے ملکی ضوابط کی مکمل پابندی کرتا ہے۔',
              ),
              style: TextStyle(
                fontSize: 12,
                color: isDark ? AppTheme.darkTextSecondary : AppTheme.primaryDark,
                height: 1.4,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
