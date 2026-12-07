import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../requester/widgets/requester_sub_page_header.dart';

/// Terms & Conditions Screen (الشروط والأحكام والضوابط الشرعية)
/// Sourced directly from website/terms.php and backend/lang/{ar,en,id,ur}.php.
/// Displays all 7 canonical sections with numbered badges, clause bullets,
/// academic governance notice, and quick table of contents across 4 languages.
class TermsScreen extends StatefulWidget {
  const TermsScreen({super.key});

  @override
  State<TermsScreen> createState() => _TermsScreenState();
}

class _TermsScreenState extends State<TermsScreen> {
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
      'titleAr': 'نطاق الخدمة والامتثال الشرعي',
      'titleEn': 'Scope of Service & Sharia Compliance',
      'titleId': 'Ruang Lingkup Layanan & Kepatuhan Syariat',
      'titleUr': 'خدمات کا دائرہ کار اور شرعی مطابقت',
      'descAr':
          'تقدم منصة إنابة خدمات تيسير أداء العمرة بالإنابة حصراً عن المتوفين أو العاجزين جسدياً عجزاً دائماً وفق الضوابط الفقهية المقررة في الشريعة الإسلامية وما أقرته هيئة كبار العلماء واللجنة الدائمة للإفتاء بالمملكة العربية السعودية.',
      'descEn':
          'Inaba provides facilitation services for proxy Umrah strictly on behalf of the deceased or those with permanent physical disability, in accordance with Islamic jurisprudence and fatwas of the Council of Senior Scholars.',
      'descId':
          'Inaba memfasilitasi badal umrah khusus bagi umat Muslim yang telah meninggal dunia atau mengalami ketidakmampuan fisik permanen yang disahkan secara medis. Seluruh manasik wajib mengikuti sunnah Nabi ﷺ dan kesepakatan ulama.',
      'descUr':
          'انابہ صرف مرحومین یا مصدقہ مستقل معذور مسلمانوں کے لیے نیابتی عمرہ کی سہولت فراہم کرتا ہے۔ تمام مناسک سنتِ نبوی اور اجماعِ فقہاء کے مطابق ادا ہونا لازمی ہیں۔',
    },
    {
      'id': 2,
      'badge': '02',
      'titleAr': 'التزامات وإقرارات طالب الخدمة',
      'titleEn': 'Requester Obligations & Declarations',
      'titleId': 'Kewajiban & Pernyataan Pemohon',
      'titleUr': 'درخواست گزار کی شرعی و قانونی ذمہ داری',
      'descAr':
          'يقر طالب الخدمة بمسؤوليته الدينية والقانونية الكاملة عن صحة ودقة جميع البيانات والمعلومات والمستندات المرفوعة عن المستفيد، ويلتزم بالبنود التالية:',
      'descEn':
          'The requester declares full religious and legal responsibility for the accuracy of all submitted data, details, and documents regarding the beneficiary:',
      'descId':
          'Pemohon bertanggung jawab secara hukum dan agama bahwa seluruh data penerima manfaat, hubungan kekerabatan, dan dokumen yang diunggah adalah asli dan benar:',
      'descUr':
          'درخواست گزار حلفیہ اقرار کرتا ہے کہ مستفید کے تمام کوائف، رشتہ داری اور دستاویزات بالکل درست اور اصل ہیں:',
      'clausesAr': [
        'يلتزم طالب الخدمة بتقديم شهادة وفاة رسمية للمتوفى أو تقرير طبي صادر من جهة صحية معتمدة يثبت العجز الدائم للعاجز.',
        'يقر المستخدم بعلمه أن الإنابة لا تجوز عن القادر بدنياً ولا عن المريض بمرض مؤقت يُرجى شفاؤه.',
        'يُرفض أي طلب يثبت عدم صحة مستنداته دون أدنى مسؤولية على المنصة.',
      ],
      'clausesEn': [
        'The requester must provide an official death certificate for the deceased or an accredited medical report proving permanent disability for the living.',
        'The user acknowledges that proxy Umrah is impermissible for able-bodied persons or those with temporary curable illnesses.',
        'Any request with unverified or inaccurate documents will be rejected without platform liability.',
      ],
      'clausesId': [
        'Pemohon wajib menyertakan akta kematian resmi atau laporan medis yang sah yang menerangkan ketidakmampuan fisik.',
        'Pemohon mengakui bahwa badal umrah tidak boleh dilakukan untuk orang yang hanya sakit sementara atau mampu menunaikannya sendiri.',
        'Permohonan dengan dokumen palsu akan ditolak seketika tanpa pengembalian dana.',
      ],
      'clausesUr': [
        'درخواست گزار پر لازم ہے کہ وہ سرکاری ڈیتھ سرٹیفکیٹ یا مصدقہ معذوری کی میڈیکل رپورٹ فراہم کرے۔',
        'درخواست گزار اقرار کرتا ہے کہ عارضی بیمار یا خود عمرہ کرنے کے اہل شخص کے لیے نیابتی عمرہ جائز نہیں۔',
        'جعلی دستاویزات پر مبنی درخواستیں بغیر کسی رقم کی واپسی کے فوری مسترد کر دی جائیں گی۔',
      ],
    },
    {
      'id': 3,
      'badge': '03',
      'titleAr': 'مؤهلات المؤدين والأمانة الدينية',
      'titleEn': 'Performer Qualifications & Religious Trust',
      'titleId': 'Kualifikasi Pelaksana & Amanah Ibadah',
      'titleUr': 'ادا کنندگان کی شرائط اور مقدس فرائض',
      'descAr':
          'تضمن المنصة أن كافة المؤدين مسلمون عدول مقيمون بالمملكة العربية السعودية، سبق لهم أداء العمرة عن أنفسهم، ولديهم المعرفة التامة بسنن ومناسك العمرة والتلبية الصريحة باسم المستفيد عند الميقات المكاني المعتمد.',
      'descEn':
          'The platform ensures all performers are trustworthy Muslims residing in Saudi Arabia who have previously performed Umrah for themselves, knowledgeable in ritual rules, and committed to pronounce the beneficiary’s name at the Miqat.',
      'descId':
          'Pelaksana harus seorang Muslim dewasa, amanah, bertempat tinggal di Arab Saudi, dan telah menunaikan umrah untuk dirinya sendiri. Pelaksana wajib melafalkan talbiyah niat di miqat menyebut nama penerima manfaat dan menunaikan seluruh rukun dengan ikhlas.',
      'descUr':
          'ادا کنندگان کا سعودی عرب میں مقیم، بالغ، عاقل اور بااعتماد ہونا ضروری ہے جنہوں نے اپنا فرض عمرہ پہلے ادا کیا ہو۔ میقات پر نام لے کر نیت کی تلبیہ پڑھنا اور اخلاص سے مناسک ادا کرنا لازم ہے۔',
    },
    {
      'id': 4,
      'badge': '04',
      'titleAr': 'التوثيق المرئي الحي وحفظ الأدلة',
      'titleEn': 'Live Audiovisual Evidence & Archiving',
      'titleId': 'Dokumentasi Audiovisual Langsung',
      'titleUr': 'لائیو ویڈیو و آڈیو ثبوت کی فراہمی',
      'descAr':
          'يلتزم المؤدي بتوثيق أركان العمرة بالتسجيل المرئي والمسموع الحي، وتخضع التوثيقات للمراجعة الشرعية الصارمة من قِبل المشرفين قبل اعتمادها وإتاحتها للمستخدم في لوحة التحكم.',
      'descEn':
          'Performers are required to document all Umrah rituals via live audiovisual recordings. All media undergo strict Sharia auditing by supervisors before approval and release in the requester dashboard.',
      'descId':
          'Pelaksana berkewajiban merekam bukti video dan foto yang jelas di setiap rukun (Miqat, Tawaf, Sa’i, Tahallul). Bukti diverifikasi oleh pengawas independen sebelum ditampilkan kepada pemohon.',
      'descUr':
          'ادا کنندہ پر ہر مرحلے (میقات، طواف، سعی، حلق/تقصیر) پر واضح ثبوت ریکارڈ کرنا لازم ہے۔ یہ ثبوت نگران کی جانچ کے بعد ہی درخواست گزار کو جاری کیے جاتے ہیں۔',
    },
    {
      'id': 5,
      'badge': '05',
      'titleAr': 'الضمان المالي الآمن (Escrow) وسياسة الاسترداد',
      'titleEn': 'Secure Escrow & Refund Policy',
      'titleId': 'Keamanan Escrow & Kebijakan Pengembalian',
      'titleUr': 'ایسکرو مالی تحفظ اور فنڈز کی واپسی',
      'descAr':
          'تحفظ كافة المبالغ في حساب وسيط آمن ولا يتم تحريرها للمؤدي إلا بعد التدقيق الشرعي لجميع الأدلة وإصدار الشهادة، ويحق للمستخدم استرداد كامل المبلغ في حال إلغاء الطلب قبل إسناده وبدء إحرامه.',
      'descEn':
          'All funds are protected in a secure escrow intermediary account and are only disbursed to the performer following supervisor approval of all evidence and certificate issuance. Requesters are eligible for a 100% refund if cancelled before Ihram commences.',
      'descId':
          'Seluruh pembayaran disimpan di rekening penampung aman (escrow). Dana baru dicairkan setelah pengawas menyetujui seluruh bukti manasik. Pengembalian dana penuh diberikan jika permohonan dibatalkan sebelum penugasan pelaksana.',
      'descUr':
          'تمام ادائیگیاں محفوظ امانت اکاؤنٹ میں رکھی جاتی ہیں۔ ادا کنندہ کو رقم صرف تمام مناسک کی توثیق کے بعد ملتی ہے۔ ادا کنندہ کے تعین سے قبل منسوخی پر پوری رقم واپس کی جاتی ہے۔',
    },
    {
      'id': 6,
      'badge': '06',
      'titleAr': 'شهادات الإتمام الإلكترونية والتحقق الرقمي',
      'titleEn': 'Completion Certificates & Verification',
      'titleId': 'Sertifikat Resmi & Verifikasi Publik',
      'titleUr': 'تکمیلِ عمرہ کی سند اور ڈیجیٹل توثیق',
      'descAr':
          'تُصدر المنصة لكل عمرة مكتملة شهادة إنجاز رقمية معتمدة ومحمية بكود تحقق رقمي فريد يتيح التحقق العام الفوري من صحتها عبر بوابة التحقق الإلكترونية.',
      'descEn':
          'Every completed Umrah receives an officially accredited digital certificate protected by an unguessable 64-character verification hash allowing instant public verification.',
      'descId':
          'Setelah seluruh manasik selesai dan diverifikasi, Sertifikat Penyelesaian Umrah Elektronik diterbitkan lengkap dengan token verifikasi 64 karakter antipemalsuan.',
      'descUr':
          'مناسک کی کامیاب تکمیل پر ۶۴ حرفی تصدیقی ٹوکن کے ساتھ الیکٹرانک سند جاری ہوتی ہے جسے دنیا بھر میں باآسانی چیک کیا جا سکتا ہے۔',
    },
    {
      'id': 7,
      'badge': '07',
      'titleAr': 'التعديلات والتحديثات',
      'titleEn': 'Amendments & Policy Updates',
      'titleId': 'Perubahan Ketentuan',
      'titleUr': 'شرائط میں ترمیم',
      'descAr':
          'تحتفظ المنصة بحق تعديل أو تحديث هذه الشروط بما يتوافق مع الأنظمة واللوائح والقرارات الشرعية ذات الصلة، ويُعد استمرار استخدام المنصة موافقة ضمنية على التعديلات.',
      'descEn':
          'The platform reserves the right to amend or update these terms in accordance with governing laws and Sharia council resolutions. Continued use of the platform constitutes acceptance of revisions.',
      'descId':
          'Inaba berhak memperbarui ketentuan ini sesuai perkembangan hukum di Arab Saudi dan panduan dewan syariat.',
      'descUr':
          'انابہ کو نافذ العمل سعودی قوانین اور شرعی ہدایات کے مطابق ان شرائط میں ترمیم کا حق محفوظ ہے۔',
    },
  ];

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;

    final pageTitle = _t(
      loc,
      ar: 'الشروط والأحكام والضوابط الشرعية',
      en: 'Terms & Conditions',
      id: 'Syarat & Ketentuan',
      ur: 'شرائط و ضوابط',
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

            // 2. ACADEMIC GOVERNANCE NOTICE
            _buildAcademicNotice(isDark, loc),
            const SizedBox(height: 16),

            // 3. TABLE OF CONTENTS PILLS
            _buildTocFilter(isDark, loc),
            const SizedBox(height: 16),

            // 4. SECTIONS CARDS
            ...displayedSections.map((sec) => _buildSectionCard(sec, isDark, loc)),

            const SizedBox(height: 16),

            // 5. ACCEPTANCE FOOTER CARD
            _buildFooterCard(isDark, loc),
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
                    const Icon(Icons.gavel_rounded, size: 14, color: AppTheme.primary),
                    const SizedBox(width: 6),
                    Text(
                      _t(
                        loc,
                        ar: 'الوثائق والسياسات الرسمية',
                        en: 'Official Legal Policies',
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
              ar: 'الشروط والأحكام والضوابط الشرعية',
              en: 'Terms, Conditions & Sharia Standards',
              id: 'Syarat, Ketentuan & Regulasi Syariat',
              ur: 'شرائط، ضوابط اور شرعی رہنما اصول',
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
              ar: 'الميثاق التعاقدي والشرعي الحاكم لجميع خدمات العمرة بالإنابة والتعاملات عبر منصة إنابة.',
              en: 'The governance and contractual framework governing all proxy Umrah services via Inaba.',
              id: 'Piagam hukum dan keagamaan yang mengatur seluruh layanan di Platform Inaba.',
              ur: 'انابہ پلیٹ فارم پر فراہم کردہ تمام خدمات کو منظم کرنے والا قانونی و شرعی منشور۔',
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

  Widget _buildAcademicNotice(bool isDark, AppLocalizations loc) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: isDark ? AppTheme.darkBgSubtle : const Color(0xFFF0FDF4),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: const Color(0xFF86EFAC),
          width: 1,
        ),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Icon(Icons.school_outlined, size: 20, color: Color(0xFF16A34A)),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              _t(
                loc,
                ar: 'تنويه النموذج الأكاديمي: طُورت منصة إنابة كنموذج تقني عالي الحوكمة يلتزم بالمعايير الشرعية والأنظمة واللوائح المعمول بها في المملكة العربية السعودية.',
                en: 'Academic Notice: Inaba is developed as a high-governance technological model compliant with Sharia standards and regulations in Saudi Arabia.',
                id: 'Pemberitahuan Prototipe: Inaba dikembangkan sebagai platform percontohan berstandar teknologi dan syariat Kerajaan Arab Saudi.',
                ur: 'پروٹو ٹائپ نوٹس: انابہ سعودی تکنیکی و شرعی معیارات کے مطابق ایک جدید علمی پلیٹ فارم کے طور پر تیار کیا گیا ہے۔',
              ),
              style: TextStyle(
                fontSize: 12,
                color: isDark ? AppTheme.darkTextMain : const Color(0xFF166534),
                height: 1.45,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildTocFilter(bool isDark, AppLocalizations loc) {
    final allSectionsLabel = _t(
      loc,
      ar: 'كافة البنود (7)',
      en: 'All Sections (7)',
      id: 'Semua Bagian (7)',
      ur: 'تمام دفعات (7)',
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
              allSectionsLabel,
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

  List<String>? _getSectionClauses(Map<String, dynamic> sec, AppLocalizations loc) {
    switch (loc.locale.languageCode) {
      case 'ar':
        return sec['clausesAr'] as List<String>?;
      case 'id':
        return (sec['clausesId'] ?? sec['clausesEn']) as List<String>?;
      case 'ur':
        return (sec['clausesUr'] ?? sec['clausesAr']) as List<String>?;
      case 'en':
      default:
        return sec['clausesEn'] as List<String>?;
    }
  }

  Widget _buildSectionCard(Map<String, dynamic> sec, bool isDark, AppLocalizations loc) {
    final title = _getSectionTitle(sec, loc);
    final desc = _getSectionDesc(sec, loc);
    final clauses = _getSectionClauses(sec, loc);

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
              const SizedBox(width: 12),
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
          if (clauses != null && clauses.isNotEmpty) ...[
            const SizedBox(height: 12),
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: isDark ? AppTheme.darkBgSubtle : AppTheme.bgSubtle,
                borderRadius: BorderRadius.circular(10),
              ),
              child: Column(
                children: clauses.map((clause) {
                  return Padding(
                    padding: const EdgeInsets.symmetric(vertical: 4.0),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Icon(Icons.check_circle_outline_rounded,
                            size: 16, color: AppTheme.primary),
                        const SizedBox(width: 8),
                        Expanded(
                          child: Text(
                            clause,
                            style: TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.w600,
                              color: isDark
                                  ? AppTheme.darkTextMain
                                  : AppTheme.textMain,
                              height: 1.45,
                            ),
                          ),
                        ),
                      ],
                    ),
                  );
                }).toList(),
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildFooterCard(bool isDark, AppLocalizations loc) {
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
          const Icon(Icons.verified_outlined, color: AppTheme.primary, size: 24),
          const SizedBox(width: 12),
          Expanded(
            child: Text(
              _t(
                loc,
                ar: 'تخضع جميع الطلبات والمعاملات في المنصة لأحكام هذا الميثاق لضمان حقوق كافة الأطراف والامتثال الشرعي التام.',
                en: 'All transactions on the platform are governed by these provisions to guarantee Sharia compliance and protect rights.',
                id: 'Seluruh permohonan dan transaksi tunduk pada ketentuan ini untuk menjamin kepatuhan syariat dan melindungi hak para pihak.',
                ur: 'پلیٹ فارم پر تمام درخواستیں اور لین دین شرعی تعمیل اور حقوق کے تحفظ کو یقینی بنانے کے لیے ان ضوابط کے تابع ہیں۔',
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
