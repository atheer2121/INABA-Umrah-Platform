import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../requester/widgets/requester_sub_page_header.dart';
import 'contact_screen.dart';

/// General FAQ Screen (الأسئلة الشائعة العامة)
/// Contains all 14 canonical Q&As mapped to 4 official categories across 4 languages:
/// Arabic (ar), English (en), Indonesian (id), and Urdu (ur).
/// Real-time search filtering across questions & answers, category tabs, and contact CTA.
/// Sourced directly from website/faq.php and backend/lang/{ar,en,id,ur}.php.
class FaqScreen extends StatefulWidget {
  const FaqScreen({super.key});

  @override
  State<FaqScreen> createState() => _FaqScreenState();
}

class _FaqScreenState extends State<FaqScreen> {
  final TextEditingController _searchCtrl = TextEditingController();
  String _selectedCategory = 'all';
  String _searchQuery = '';

  static const List<Map<String, dynamic>> _allFaqs = [
    {
      'id': 1,
      'category': 'service',
      'categoryAr': 'الأحكام الشرعية والأهلية',
      'categoryEn': 'Sharia Rules & Eligibility',
      'categoryId': 'Hukum Syariat & Kelayakan',
      'categoryUr': 'شرعی احکام اور اہلیت',
      'qAr': 'هل تجوز العمرة بالإنابة في الشريعة الإسلامية؟',
      'qEn': 'Is Umrah by proxy permissible in Islamic jurisprudence?',
      'qId': 'Apakah badal umrah (menghajikan/mengumrahkan orang lain) diperbolehkan dalam Islam?',
      'qUr': 'کیا اسلامی شریعت میں نیابتی عمرہ (عمرہ بدل) جائز ہے؟',
      'aAr':
          'نعم، دلت الأحاديث الصحيحة وإجماع علماء الأمة (وفتاوى اللجنة الدائمة وهيئة كبار العلماء بالمملكة) على جواز العمرة والحج بالإنابة عن المتوفى، وكذلك عن الحي العاجز عجزاً بدنياً دائماً لا يُرجى زواله كالكبر والمرض المقعد، بشرط أن يكون المؤدي قد اعتمر عن نفسه أولاً.',
      'aEn':
          'Yes, authentic Hadiths and the consensus of Muslim scholars (including the Council of Senior Scholars in Saudi Arabia) confirm that proxy Umrah is permissible for a deceased person or someone with permanent physical incapacity, provided the performer has performed Umrah for themselves first.',
      'aId':
          'Ya, ijma’ mayoritas ulama (mazhab Hanbali, Syafi’i, dan Hanafi) menegaskan bahwa badal umrah sah bagi orang yang telah meninggal dunia dan orang yang sakit menahun atau lanjut usia yang tidak mampu bepergian secara fisik. Syarat utamanya adalah pelaksana telah menunaikan umrah wajib untuk dirinya sendiri terlebih dahulu.',
      'aUr':
          'جی ہاں، جمہور علمائے کرام کے اجماع کے مطابق مرحومین اور ایسے افراد کی جانب سے نیابتی عمرہ جائز ہے جو مستقل جسمانی معذوری یا شدید بڑھاپے کے باعث سفر سے عاجز ہوں۔ شرط یہ ہے کہ ادا کنندہ نے اپنا فرض عمرہ پہلے سے ادا کر رکھا ہو۔',
    },
    {
      'id': 2,
      'category': 'service',
      'categoryAr': 'الأحكام الشرعية والأهلية',
      'categoryEn': 'Sharia Rules & Eligibility',
      'categoryId': 'Hukum Syariat & Kelayakan',
      'categoryUr': 'شرعی احکام اور اہلیت',
      'qAr': 'من هم الأشخاص الذين تجوز عنهم العمرة بالإنابة؟',
      'qEn': 'Who are eligible to receive Umrah by proxy?',
      'qId': 'Siapa saja yang berhak dibadalkan umrahnya?',
      'qUr': 'کس شخص کی جانب سے عمرہ بدل کروایا جا سکتا ہے؟',
      'aAr':
          'تجوز العمرة بالإنابة عن صنفين:\n(1) المتوفى، سواء أكان قريباً أو غيره، وسواء أوصى بذلك أم تبرع عنه أهله وإخوانه.\n(2) الحي العاجز عجزاً بدنياً تاماً ومستمراً يمنعه من السفر وأداء النسك بنفسه كالمشلول والمريض بمرض عضال لا يُرجى برؤه والشيخ الفاني.',
      'aEn':
          'Proxy Umrah is permissible for two categories:\n(1) The deceased, whether a relative or not, whether by will or voluntarily by loved ones.\n(2) The living who suffers from permanent physical disability preventing travel and performing the rituals, such as chronic incurable illness or extreme old age.',
      'aId':
          'Ada dua kategori yang sah menurut syariat:\n(1) Muslim yang telah wafat sebelum berumrah atau yang dihadiahkan pahala umrah sunnah oleh keluarganya, dan\n(2) Orang hidup yang mengalami ketidakmampuan fisik permanen untuk melakukan perjalanan ke Tanah Suci karena usia senja atau penyakit berat menahun.',
      'aUr':
          'شرعی قواعد کے مطابق دو اقسام کے افراد کے لیے عمرہ بدل کروایا جا سکتا ہے:\n(۱) وہ مرحوم مسلمان جو عمرہ ادا کیے بغیر وفات پا گئے یا ان کے اہل خانہ انہیں نفلی عمرہ کا ثواب بخشنا چاہیں، اور\n(۲) وہ زندہ افراد جو مستقل بیماری یا معذوری کے باعث خود مکہ مکرمہ کا سفر کرنے سے عاجز ہوں۔',
    },
    {
      'id': 3,
      'category': 'service',
      'categoryAr': 'الأحكام الشرعية والأهلية',
      'categoryEn': 'Sharia Rules & Eligibility',
      'categoryId': 'Hukum Syariat & Kelayakan',
      'categoryUr': 'شرعی احکام اور اہلیت',
      'qAr': 'هل تجوز الإنابة عن الحي القادر أو المصاب بمرض مؤقت؟',
      'qEn': 'Is proxy Umrah permissible for healthy or temporarily ill persons?',
      'qId': 'Bolehkah membadalkan umrah orang yang sakit sementara atau berhalangan finansial?',
      'qUr': 'کیا عارضی بیمار یا سفری مشکلات کا شکار شخص کے لیے عمرہ بدل ہو سکتا ہے؟',
      'aAr':
          'لا تجوز الإنابة عن الحي القادر بدنياً ولو كان مشغولاً أو فقيراً، ولا عن المريض بمرض مؤقت يُرجى شفاؤه؛ بل يجب عليه الانتظار حتى يمن الله عليه بالشفاء ويؤديها بنفسه.',
      'aEn':
          'No, proxy Umrah is not valid for an able-bodied person regardless of being busy, nor for someone with a temporary illness expected to recover. They must wait until recovery and perform it themselves.',
      'aId':
          'Tidak boleh. Jika sakitnya bersifat sementara yang diharapkan kesembuhannya atau hanya karena kendala finansial/perjalanan, badal tidak sah menurut mayoritas ulama. Mereka wajib menunggu hingga mampu menunaikannya sendiri.',
      'aUr':
          'نہیں۔ اگر بیماری عارضی ہو جس سے شفاء کی امید ہو یا رکاوٹ صرف سفری یا وقتی ہو تو جمہور علماء کے نزدیک نیابتی عمرہ جائز نہیں ہے۔ انہیں خود قدرت پانے تک انتظار کرنا ہوگا۔',
    },
    {
      'id': 4,
      'category': 'service',
      'categoryAr': 'الأحكام الشرعية والأهلية',
      'categoryEn': 'Sharia Rules & Eligibility',
      'categoryId': 'Hukum Syariat & Kelayakan',
      'categoryUr': 'شرعی احکام اور اہلیت',
      'qAr': 'كيف تتحقق منصة إنابة من أهلية وأمانة المؤدين؟',
      'qEn': 'How does Inaba verify performer qualifications and integrity?',
      'qId': 'Bagaimana Inaba menyeleksi dan memverifikasi pelaksana umrah?',
      'qUr': 'انابہ عمرہ ادا کنندگان کی اہلیت کی تصدیق کیسے کرتا ہے؟',
      'aAr':
          'يخضع المؤدون في منصة إنابة لتدقيق صارم؛ حيث يُشترط أن يكون المؤدي مسلماً بالغاً عاقلاً مقيماً بالمملكة العربية السعودية، وقد أدى العمرة عن نفسه مسبقاً، ولديه إلمام فقهي بأركان وسنن العمرة، مع تقديم تعهد شرعي بالأداء المخلص والتلفظ بنية المستفيد عند الميقات.',
      'aEn':
          'Performers undergo rigorous administrative and religious screening. They must be trustworthy Muslims residing in Saudi Arabia, who have already completed Umrah for themselves, knowledgeable in ritual rules, and committed to vocalize the beneficiary’s intention at the Miqat.',
      'aId':
          'Pelaksana melalui verifikasi ketat: berdomisili sah di Arab Saudi, menyerahkan identitas resmi, bersumpah telah menunaikan umrah untuk dirinya sendiri, serta memahami rukun sunnah manasik dan pengucapan talbiyah badal.',
      'aUr':
          'ادا کنندگان کی کڑی جانچ کی جاتی ہے: وہ مملکتِ سعودی عرب کے باضابطہ مقیم ہوں، معتبر شناخت رکھتے ہوں، حلفیہ اقرار کریں کہ انہوں نے اپنا ذاتی عمرہ مکمل کر رکھا ہے اور سنت کے مطابق مناسک کا علم رکھتے ہوں۔',
    },
    {
      'id': 5,
      'category': 'lifecycle',
      'categoryAr': 'الطلبات ومراحل الأداء',
      'categoryEn': 'Requests & Ritual Stages',
      'categoryId': 'Permohonan & Manasik',
      'categoryUr': 'درخواستیں اور مناسک',
      'qAr': 'ما هو الإثبات والتوثيق الذي يحصل عليه طالب الخدمة؟',
      'qEn': 'What proof and evidence does the requester receive?',
      'qId': 'Bukti apa saja yang akan diterima oleh pemohon selama pelaksanaan?',
      'qUr': 'مناسک کی ادائیگی کے دوران درخواست گزار کو کیا ثبوت ملتے ہیں؟',
      'aAr':
          'يتم توثيق كل نسك بتسجيل مرئي ومسموع حي:\n(1) تسجيل التلبية الصريحة باسم المستفيد عند الميقات المكاني.\n(2) توثيق الطواف حول الكعبة المشرفة مع الدعاء.\n(3) توثيق السعي بين الصفا والمروة.\n(4) توثيق الحلق أو التقصير.\nوتتاح هذه الأدلة في لوحة تحكم المستخدم بعد اعتمادها من المشرف الشرعي.',
      'aEn':
          'Every ritual stage is documented with audiovisual evidence:\n(1) Miqat vocal Talbiyah mentioning beneficiary name.\n(2) Tawaf around the Holy Kaaba with supplication.\n(3) Sai between Safa and Marwah.\n(4) Shaving/Trimming.\nAll evidence is reviewed and verified by a supervisor before being released to your dashboard.',
      'aId':
          'Pelaksana mendokumentasikan setiap rukun penting:\n(1) Video pelafalan niat badal menyebut nama penerima manfaat di Miqat,\n(2) Video saat tawaf di sekitar Ka’bah,\n(3) Video saat sa’i antara Safa dan Marwah, dan\n(4) Bukti tahallul cukur rambut. Setelah disetujui pengawas, bukti tampil di dasbor pemohon.',
      'aUr':
          'ادا کنندہ ہر بڑے رکن پر ثبوت ریکارڈ کرتا ہے:\n(۱) میقات پر مستفید کا نام لے کر تلبیہ پڑھنے کی ویڈیو،\n(۲) بیت اللہ کے طواف کی ویڈیو،\n(۳) صفا و مروہ کی سعی کی ویڈیو، اور\n(۴) حلق یا تقصیر کا ثبوت۔ نگران کی توثیق کے بعد یہ ثبوت ڈیش بورڈ پر نظر آتے ہیں۔',
    },
    {
      'id': 6,
      'category': 'support',
      'categoryAr': 'السداد والضمان المالي',
      'categoryEn': 'Payment & Escrow Protection',
      'categoryId': 'Rekening Escrow & Pembayaran',
      'categoryUr': 'ضمانت اور ادائیگیاں',
      'qAr': 'كيف تضمن منصة إنابة حقوقي المالية وأموالي؟',
      'qEn': 'How does Inaba guarantee financial protection for my payment?',
      'qId': 'Bagaimana sistem keamanan rekening escrow bekerja?',
      'qUr': 'ایسکرو مالیاتی تحفظ کس طرح کام کرتا ہے؟',
      'aAr':
          'تُطبق المنصة نظام الضمان المالي الآمن (Escrow)؛ فعند سدادك لرسوم العمرة لا تذهب الأموال للمؤدي مباشرة، بل تُحتجز في حساب وسيط آمن، ولا يتم تحرير وصرف أي مبلغ للمؤدي إلا بعد إتمامه لكافة المناسك وتدقيق المشرف الشرعي للأدلة وصدور الشهادة الرسمية.',
      'aEn':
          'We implement an Escrow financial guarantee. Funds are held in a secure escrow account and are only disbursed to the performer after all rituals are completed, audited by the religious supervisor, and the official certificate is issued.',
      'aId':
          'Saat pemohon membayar, dana diamankan di rekening penampung (escrow). Pelaksana tidak menerima sepeser pun sebelum seluruh rukun manasik selesai dilaksanakan secara sah, diverifikasi pengawas syariat, dan sertifikat resmi diterbitkan.',
      'aUr':
          'جب درخواست گزار فیس ادا کرتا ہے تو رقم امانت (ایسکرو) اکاؤنٹ میں محفوظ کر دی جاتی ہے۔ جب تک تمام مناسک شرعی طور پر ادا نہ ہو جائیں اور نگران سند کی توثیق نہ کر دیں ادا کنندہ کو رقم جاری نہیں کی جاتی۔',
    },
    {
      'id': 7,
      'category': 'lifecycle',
      'categoryAr': 'الطلبات ومراحل الأداء',
      'categoryEn': 'Requests & Ritual Stages',
      'categoryId': 'Permohonan & Manasik',
      'categoryUr': 'درخواستیں اور مناسک',
      'qAr': 'ماذا يحدث إذا تعذر على المؤدي إكمال العمرة لظرف طارئ؟',
      'qEn': 'What happens if a performer cannot complete due to emergency?',
      'qId': 'Apa yang terjadi jika pelaksana berhalangan menyelesaikan umrah?',
      'qUr': 'اگر ادا کنندہ کسی ہنگامی وجہ سے عمرہ مکمل نہ کر سکے تو کیا ہوگا؟',
      'aAr':
          'في الحالات النادرة لتعذر الإكمال، يتم إما إعادة إسناد الطلب فوراً لمؤدٍ بديل معتمد ومؤهل لإتمام النسك من الميقات، أو إعادة كامل المبلغ المحتجز في الضمان إلى حساب طالب الخدمة وفق رغبته.',
      'aEn':
          'In rare emergency cases, the request is either immediately reassigned to another qualified performer from the Miqat, or the full escrowed amount is refunded to the requester based on their preference.',
      'aId':
          'Jika terjadi keadaan darurat di mana pelaksana tidak dapat melanjutkan manasik, tugas akan segera dialihkan kepada pelaksana terverifikasi lain, atau seluruh dana di escrow akan dikembalikan penuh kepada pemohon.',
      'aUr':
          'اگر کوئی ادا کنندہ ہنگامی عذر کی بنا پر مناسک جاری نہ رکھ سکے تو ذمہ داری فوری طور پر کسی دوسرے اہل ادا کنندہ کو سونپ دی جاتی ہے یا درخواست گزار کی پوری رقم واپس کر دی جاتی ہے۔',
    },
    {
      'id': 8,
      'category': 'lifecycle',
      'categoryAr': 'الطلبات ومراحل الأداء',
      'categoryEn': 'Requests & Ritual Stages',
      'categoryId': 'Permohonan & Manasik',
      'categoryUr': 'درخواستیں اور مناسک',
      'qAr': 'كيف يمكن التحقق من صحة شهادة إتمام العمرة؟',
      'qEn': 'How can an Umrah completion certificate be verified?',
      'qId': 'Bagaimana cara memverifikasi keaslian Sertifikat Penyelesaian Umrah?',
      'qUr': 'تکمیلِ عمرہ کی سند کی تصدیق کیسے کی جاتی ہے؟',
      'aAr':
          'تحمل كل شهادة تصدرها المنصة رمز تحقق رقمي مشفر فريد (مكون من 64 حرفاً). يمكن لأي شخص التحقق من صحة ومطابقة الشهادة عبر بوابة التحقق العامة بالمنصة دون الحاجة لمراجعة ورقية.',
      'aEn':
          'Every certificate carries a 64-character encrypted verification token. Anyone can verify its authenticity and metadata directly through the platform verification portal without paper inquiries.',
      'aId':
          'Setiap sertifikat dilengkapi token verifikasi unik sepanjang 64 karakter. Siapa saja dapat memasukkan kode ini di portal website/verify-certificate.php untuk memverifikasi keabsahannya secara langsung.',
      'aUr':
          'ہر جاری شدہ سند پر ۶۴ حرفی منفرد تصدیقی ٹوکن درج ہوتا ہے۔ کوئی بھی شخص website/verify-certificate.php پر جا کر یہ ٹوکن درج کر کے سند کی فوری توثیق کر سکتا ہے۔',
    },
    {
      'id': 9,
      'category': 'lifecycle',
      'categoryAr': 'الطلبات ومراحل الأداء',
      'categoryEn': 'Requests & Ritual Stages',
      'categoryId': 'Permohonan & Manasik',
      'categoryUr': 'درخواستیں اور مناسک',
      'qAr': 'ما هي المستندات المطلوبة عند تقديم الطلب؟',
      'qEn': 'What documents are required when submitting a request?',
      'qId': 'Dokumen apa yang wajib disiapkan saat mengajukan permohonan?',
      'qUr': 'درخواست جمع کرواتے وقت کون سے دستاویزات درکار ہوتے ہیں؟',
      'aAr':
          'للمتوفى: شهادة الوفاة الرسمية الصادرة من الجهات الحكومية أو تصريح الدفن.\nللعاجز جسدياً: تقرير طبي معتمد وصادر من مستشفى أو منشأة صحية مرخصة يوضح العجز الصحي الدائم عن السفر وأداء المناسك.',
      'aEn':
          'For the deceased: official death certificate or burial permit.\nFor the physically disabled: accredited medical report from a licensed hospital proving permanent inability to travel and perform rituals.',
      'aId':
          'Untuk almarhum: akta kematian resmi atau surat izin pemakaman dari pemerintah.\nUntuk orang yang berhalangan fisik: surat keterangan medis resmi dari rumah sakit yang menerangkan ketidakmampuan fisik permanen untuk bepergian.',
      'aUr':
          'مرحوم مستفید کے لیے: سرکاری ڈیتھ سرٹیفکیٹ یا تدفین کا اجازت نامہ۔\nمعذور مستفید کے لیے: کسی تسلیم شدہ ہسپتال کی مصدقہ میڈیکل رپورٹ جس میں مستقل معذوری کا ذکر ہو۔',
    },
    {
      'id': 10,
      'category': 'lifecycle',
      'categoryAr': 'الطلبات ومراحل الأداء',
      'categoryEn': 'Requests & Ritual Stages',
      'categoryId': 'Permohonan & Manasik',
      'categoryUr': 'درخواستیں اور مناسک',
      'qAr': 'هل يمكنني كتابة أدعية ووصايا خاصة ليدعو بها المؤدي؟',
      'qEn': 'Can I write customized supplications for the performer?',
      'qId': 'Bolehkah saya menitipkan doa-doa khusus?',
      'qUr': 'کیا میں مخصوص دعاؤں کی ادائیگی کی درخواست کر سکتا ہوں؟',
      'aAr':
          'نعم بكل تأكيد، تتيح لك المنصة أثناء تقديم الطلب كتابة كافة الأدعية الخاصة والوصايا التي ترغب في أن يلهج بها المؤدي في طوافه وسعيه وعند الملتزم والصفا والمروة.',
      'aEn':
          'Yes certainly. During request submission, you can enter personalized prayers and supplications for the performer to recite during Tawaf, Sai, and at blessed spots.',
      'aId':
          'Tentu saja. Saat mengisi formulir permohonan, Anda dapat menuliskan doa-doa khusus. Doa ini akan disampaikan langsung kepada pelaksana untuk dibacakan saat tawaf, di Multazam, dan di bukit Safa serta Marwah.',
      'aUr':
          'جی ہاں! درخواست جمع کرواتے وقت آپ خصوصی دعائیں درج کر سکتے ہیں۔ یہ دعائیں براہِ راست ادا کنندہ کو دی جاتی ہیں تاکہ وہ طواف، ملتزم اور صفا و مروہ پر انہیں تلاوت کرے۔',
    },
    {
      'id': 11,
      'category': 'privacy',
      'categoryAr': 'التوثيق المرئي والأدلة',
      'categoryEn': 'Visual Evidence & Privacy',
      'categoryId': 'Bukti Visual & Privasi',
      'categoryUr': 'ویڈیو ثبوت اور رازداری',
      'qAr': 'كم من الوقت تستغرق العملية من التقديم حتى الإنجاز؟',
      'qEn': 'How long does the entire process take from submission to completion?',
      'qId': 'Berapa lama proses badal umrah berlangsung?',
      'qUr': 'پورا عمل مکمل ہونے میں کتنا وقت لگتا ہے؟',
      'aAr':
          'يستغرق التدقيق الأولي للطلب من 24 إلى 48 ساعة. ويعتمد التنفيذ على الفترة المفضلة التي اخترتها (حيث تتوفر خيارات عاجلة خلال أيام قليلة، أو خيارات مجدولة في مواسم مباركة كشهر رمضان).',
      'aEn':
          'Initial administrative and medical audit takes 24 to 48 hours. Execution depends on your chosen preferred timeframe (immediate within days, or scheduled in holy seasons like Ramadan).',
      'aId':
          'Pemeriksaan berkas awal biasanya memerlukan 24 hingga 48 jam. Waktu pelaksanaan bergantung pada pilihan waktu yang Anda tentukan (permohonan mendesak dapat selesai dalam beberapa hari; permohonan musiman seperti Ramadan dijadwalkan sesuai waktunya).',
      'aUr':
          'ابتدائی جانچ عام طور پر ۲۴ سے ۴۸ گھنٹوں میں ہو جاتی ہے۔ ادائیگی کا وقت منتخب کردہ تاریخ پر منحصر ہے (فوری درخواستیں چند دنوں میں مکمل ہو جاتی ہیں جبکہ رمضان وغیرہ کی درخواستیں مقررہ وقت پر ادا ہوتی ہیں)۔',
    },
    {
      'id': 12,
      'category': 'lifecycle',
      'categoryAr': 'الطلبات ومراحل الأداء',
      'categoryEn': 'Requests & Ritual Stages',
      'categoryId': 'Permohonan & Manasik',
      'categoryUr': 'درخواستیں اور مناسک',
      'qAr': 'هل منصة إنابة منصة مرخصة ومعتمدة؟',
      'qEn': 'Is Inaba an officially compliant and governed platform?',
      'qId': 'Apakah Inaba merupakan platform yang resmi?',
      'qUr': 'کیا انابہ ایک باضابطہ اور معتبر پلیٹ فارم ہے؟',
      'aAr':
          'تعمل المنصة وفق الأنظمة واللوائح والضوابط المعتمدة في المملكة العربية السعودية وبحوكمة شرعية وقانونية كاملة تحفظ حقوق جميع الأطراف.',
      'aEn':
          'The platform operates in strict adherence to regulations and guidelines approved in the Kingdom of Saudi Arabia, under comprehensive Sharia and governance oversight.',
      'aId':
          'Inaba beroperasi dengan mematuhi ketentuan regulasi layanan digital dan bantuan ibadah di Arab Saudi dengan tata kelola yang transparan dan catatan audit yang sahih.',
      'aUr':
          'انابہ ڈیجیٹل سروسز اور عمرہ معاونت کے سعودی ضوابط کے عین مطابق کام کرتا ہے اور مکمل ادارہ جاتی شفافیت نافذ کرتا ہے۔',
    },
    {
      'id': 13,
      'category': 'lifecycle',
      'categoryAr': 'الطلبات ومراحل الأداء',
      'categoryEn': 'Requests & Ritual Stages',
      'categoryId': 'Permohonan & Manasik',
      'categoryUr': 'درخواستیں اور مناسک',
      'qAr': 'هل يمكن تقديم طلب عمرة لأكثر من شخص في وقت واحد؟',
      'qEn': 'Can I request Umrah for multiple beneficiaries at once?',
      'qId': 'Bisakah saya mengajukan permohonan untuk beberapa orang sekaligus?',
      'qUr': 'کیا میں ایک ہی وقت میں ایک سے زائد افراد کے لیے عمرہ کی درخواست دے سکتا ہوں؟',
      'aAr':
          'تقتضي الشريعة الإسلامية ألا يؤدي المؤدي الواحد العمرة إلا عن شخص واحد في السفرة الواحدة. ولذا يُخصص كل طلب لمستفيد مستقل، مع إمكانية حفظ عدة مستفيدين في دليل حسابك وتقديم طلب مستقل لكل منهم بكل يسر.',
      'aEn':
          'Islamic jurisprudence dictates that a single performer cannot perform Umrah for more than one person per trip. Each request is dedicated to one beneficiary, while you can save multiple beneficiaries in your address book.',
      'aId':
          'Satu permohonan badal umrah ditujukan untuk satu orang penerima manfaat, karena menurut syariat satu pelaksana tidak boleh membadalkan lebih dari satu orang dalam satu kali umrah. Namun, Anda dapat menyimpan banyak penerima manfaat di akun Anda dan mengajukan permohonan terpisah dengan mudah.',
      'aUr':
          'ہر درخواست ایک ہی مستفید کے لیے ہوتی ہے کیونکہ شرعی طور پر ایک ادا کنندہ بیک وقت دو افراد کی طرف سے عمرہ نہیں کر سکتا۔ البتہ آپ اپنی ڈائریکٹری میں متعدد مستفیدین محفوظ کر کے الگ الگ درخواستیں دے سکتے ہیں۔',
    },
    {
      'id': 14,
      'category': 'support',
      'categoryAr': 'السداد والضمان المالي',
      'categoryEn': 'Payment & Escrow Protection',
      'categoryId': 'Rekening Escrow & Pembayaran',
      'categoryUr': 'ضمانت اور ادائیگیاں',
      'qAr': 'هل يمكنني إلغاء الطلب بعد تقديمه؟',
      'qEn': 'Can I cancel my request after submission?',
      'qId': 'Apakah permohonan dapat dibatalkan setelah diajukan?',
      'qUr': 'کیا درخواست جمع کروانے کے بعد منسوخ کی جا سکتی ہے؟',
      'aAr':
          'نعم، يحق لك إلغاء الطلب واسترداد كامل المبلغ طالما أن الطلب لم يتم إسناده وبدء إحرامه من الميقات؛ فإذا أحرم المؤدي بالميقات امتنع الإلغاء وجوباً لقوله تعالى: {وَأَتِمُّوا الْحَجَّ وَالْعُمْرَةَ لِلَّهِ}.',
      'aEn':
          'Yes, you may cancel and receive a 100% refund as long as the performer has not entered Ihram at the Miqat. Once Ihram starts, cancellation is religiously forbidden according to the Quranic verse: {And complete the Hajj and Umrah for Allah}.',
      'aId':
          'Permohonan dapat dibatalkan selama belum dialokasikan ke pelaksana atau belum memasuki miqat. Jika pelaksana sudah berniat ihram di miqat, pembatalan tidak dapat dilakukan sesuai ketentuan fikih ihram.',
      'aUr':
          'جب تک درخواست کسی ادا کنندہ کو تفویض نہ ہوئی ہو یا میقات سے مناسک شروع نہ ہوئے ہوں تب تک منسوخ کر کے مکمل رقم واپس لی جا سکتی ہے۔ میقات سے احرام باندھنے کے بعد شرعی احکام کے تحت منسوخی ممکن نہیں رہتی۔',
    },
  ];

  @override
  void dispose() {
    _searchCtrl.dispose();
    super.dispose();
  }

  String _t(AppLocalizations loc, {required String ar, required String en, required String id, required String ur}) {
    if (loc.isAr) return ar;
    if (loc.isUr) return ur;
    if (loc.isId) return id;
    return en;
  }

  List<Map<String, dynamic>> _getFilteredFaqs(AppLocalizations loc) {
    return _allFaqs.where((faq) {
      if (_selectedCategory != 'all' && faq['category'] != _selectedCategory) {
        return false;
      }
      if (_searchQuery.trim().isEmpty) return true;

      final q = loc.isAr
          ? faq['qAr'] as String
          : (loc.isUr
              ? faq['qUr'] as String
              : (loc.isId ? faq['qId'] as String : faq['qEn'] as String));
      final a = loc.isAr
          ? faq['aAr'] as String
          : (loc.isUr
              ? faq['aUr'] as String
              : (loc.isId ? faq['aId'] as String : faq['aEn'] as String));

      final qLower = q.toLowerCase();
      final aLower = a.toLowerCase();
      final sLower = _searchQuery.toLowerCase().trim();
      return qLower.contains(sLower) || aLower.contains(sLower);
    }).toList();
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final filteredFaqs = _getFilteredFaqs(loc);

    final pageTitle = _t(
      loc,
      ar: 'الأسئلة الشائعة والأحكام',
      en: 'FAQ & Sharia Jurisprudence',
      id: 'Pertanyaan Umum & Hukum Syariat',
      ur: 'عمومی سوالات اور شرعی احکام',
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

            // 2. SEARCH BAR
            _buildSearchBar(isDark, loc),
            const SizedBox(height: 16),

            // 3. CATEGORY FILTER TABS
            _buildCategoryTabs(isDark, loc),
            const SizedBox(height: 16),

            // 4. FAQS LIST OR EMPTY STATE
            if (filteredFaqs.isEmpty)
              _buildEmptyState(isDark, loc)
            else
              ListView.separated(
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                itemCount: filteredFaqs.length,
                separatorBuilder: (context, index) => const SizedBox(height: 10),
                itemBuilder: (context, index) {
                  return _buildFaqTile(filteredFaqs[index], isDark, loc);
                },
              ),

            const SizedBox(height: 24),

            // 5. CONTACT CTA CARD
            _buildContactCta(isDark, loc),
            const SizedBox(height: 20),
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
                const Icon(Icons.help_outline_rounded, size: 14, color: AppTheme.primary),
                const SizedBox(width: 6),
                Text(
                  _t(
                    loc,
                    ar: 'المرجع الفقهي والتقني الشامل',
                    en: 'Comprehensive Jurisprudential & Technical Reference',
                    id: 'Referensi Syariat & Teknis Lengkap',
                    ur: 'جامع فقہی اور تکنیکی حوالہ',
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
              ar: 'الأسئلة الشائعة حول خدمات إنابة',
              en: 'Frequently Asked Questions & Answers',
              id: 'Tanya Jawab Umum Layanan Platform Inaba',
              ur: 'انابہ سروسز کے متعلق عمومی سوالات و جوابات',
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
              ar: 'دليلك الشامل لمعرفة الأحكام الفقهية للإنابة في العمرة، المستندات المطلوبة، خطوات التوثيق المرئي، الضمان المالي، والتحقق من الشهادات.',
              en: 'Your comprehensive reference for Sharia rulings, required medical documents, ritual documentation, financial escrow, and certificate verification.',
              id: 'Panduan lengkap mengenai hukum fiqih badal umrah, berkas medis yang diperlukan, dokumentasi manasik, jaminan escrow, dan verifikasi sertifikat.',
              ur: 'نیابت عمرہ کے فقہی احکام، مطلوبہ میڈیکل دستاویزات، مناسک کی ویڈیو دستاویزی ثبوت، مالی ضمانت (Escrow)، اور اسناد کی تصدیق کا جامع رہنما۔',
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

  Widget _buildSearchBar(bool isDark, AppLocalizations loc) {
    return Container(
      decoration: BoxDecoration(
        color: isDark ? AppTheme.darkBgCard : Colors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
          width: 1,
        ),
      ),
      child: TextField(
        controller: _searchCtrl,
        onChanged: (val) {
          setState(() {
            _searchQuery = val;
          });
        },
        decoration: InputDecoration(
          hintText: _t(
            loc,
            ar: 'ابحث في الأسئلة الشائعة والأحكام الشرعية...',
            en: 'Search FAQ & Sharia jurisprudence...',
            id: 'Cari pertanyaan umum & hukum syariat...',
            ur: 'عمومی سوالات اور شرعی احکام میں تلاش کریں...',
          ),
          prefixIcon: const Icon(Icons.search_rounded, size: 20, color: AppTheme.primary),
          suffixIcon: _searchQuery.isNotEmpty
              ? IconButton(
                  icon: const Icon(Icons.clear_rounded, size: 18),
                  onPressed: () {
                    _searchCtrl.clear();
                    setState(() {
                      _searchQuery = '';
                    });
                  },
                )
              : null,
          border: InputBorder.none,
          enabledBorder: InputBorder.none,
          focusedBorder: InputBorder.none,
          contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
        ),
      ),
    );
  }

  Widget _buildCategoryTabs(bool isDark, AppLocalizations loc) {
    final categories = [
      {
        'key': 'all',
        'label': _t(loc, ar: 'جميع الأسئلة', en: 'All Questions', id: 'Semua Pertanyaan', ur: 'تمام سوالات'),
      },
      {
        'key': 'service',
        'label': _t(loc, ar: 'الأحكام والأهلية', en: 'Sharia & Eligibility', id: 'Hukum Syariat & Kelayakan', ur: 'شرعی احکام اور اہلیت'),
      },
      {
        'key': 'lifecycle',
        'label': _t(loc, ar: 'الطلبات ومراحل الأداء', en: 'Requests & Rituals', id: 'Permohonan & Manasik', ur: 'درخواستیں اور مناسک'),
      },
      {
        'key': 'support',
        'label': _t(loc, ar: 'الضمان والاسترداد', en: 'Escrow & Payment', id: 'Rekening Escrow & Pembayaran', ur: 'ضمانت اور ادائیگیاں'),
      },
      {
        'key': 'privacy',
        'label': _t(loc, ar: 'الخصوصية والشهادات', en: 'Privacy & Certificates', id: 'Privasi & Sertifikat', ur: 'رازداری اور اسناد'),
      },
    ];

    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      physics: const BouncingScrollPhysics(),
      child: Row(
        children: categories.map((cat) {
          final isSelected = _selectedCategory == cat['key'];
          return Padding(
            padding: const EdgeInsetsDirectional.only(end: 8.0),
            child: ChoiceChip(
              label: Text(
                cat['label']!,
                style: TextStyle(
                  fontSize: 12,
                  fontWeight: isSelected ? FontWeight.bold : FontWeight.w500,
                  color: isSelected
                      ? Colors.white
                      : (isDark ? AppTheme.darkTextSecondary : AppTheme.textSecondary),
                ),
              ),
              selected: isSelected,
              selectedColor: AppTheme.primary,
              backgroundColor: isDark ? AppTheme.darkBgCard : Colors.white,
              side: BorderSide(
                color: isSelected
                    ? AppTheme.primary
                    : (isDark ? AppTheme.darkBorder : AppTheme.borderColor),
                width: 1,
              ),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
              onSelected: (selected) {
                if (selected) {
                  setState(() {
                    _selectedCategory = cat['key']!;
                  });
                }
              },
            ),
          );
        }).toList(),
      ),
    );
  }

  Widget _buildFaqTile(Map<String, dynamic> faq, bool isDark, AppLocalizations loc) {
    final q = loc.isAr
        ? faq['qAr'] as String
        : (loc.isUr
            ? faq['qUr'] as String
            : (loc.isId ? faq['qId'] as String : faq['qEn'] as String));
    final a = loc.isAr
        ? faq['aAr'] as String
        : (loc.isUr
            ? faq['aUr'] as String
            : (loc.isId ? faq['aId'] as String : faq['aEn'] as String));
    final catLabel = loc.isAr
        ? faq['categoryAr'] as String
        : (loc.isUr
            ? faq['categoryUr'] as String
            : (loc.isId ? faq['categoryId'] as String : faq['categoryEn'] as String));

    return Container(
      decoration: BoxDecoration(
        color: isDark ? AppTheme.darkBgCard : Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
          width: 1,
        ),
      ),
      child: Theme(
        data: Theme.of(context).copyWith(dividerColor: Colors.transparent),
        child: ExpansionTile(
          tilePadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
          childrenPadding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
          leading: Container(
            padding: const EdgeInsets.all(8),
            decoration: BoxDecoration(
              color: isDark ? AppTheme.primaryDark : AppTheme.primaryLight,
              shape: BoxShape.circle,
            ),
            child: const Icon(Icons.question_answer_outlined, size: 16, color: AppTheme.primary),
          ),
          title: Text(
            q,
            style: TextStyle(
              fontSize: 13.5,
              fontWeight: FontWeight.bold,
              color: isDark ? AppTheme.darkTextMain : AppTheme.textMain,
              height: 1.3,
            ),
          ),
          subtitle: Padding(
            padding: const EdgeInsets.only(top: 4.0),
            child: Text(
              catLabel,
              style: TextStyle(
                fontSize: 11,
                color: isDark ? AppTheme.accentGold : AppTheme.accent,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
          children: [
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: isDark ? AppTheme.darkBgSubtle : const Color(0xFFF9FBF9),
                borderRadius: BorderRadius.circular(10),
                border: Border.all(
                  color: isDark ? AppTheme.darkBorder.withValues(alpha: 0.5) : const Color(0xFFE8F1EC),
                ),
              ),
              child: Text(
                a,
                style: TextStyle(
                  fontSize: 12.5,
                  color: isDark ? AppTheme.darkTextSecondary : AppTheme.textSecondary,
                  height: 1.6,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildEmptyState(bool isDark, AppLocalizations loc) {
    return Container(
      padding: const EdgeInsets.all(32),
      decoration: BoxDecoration(
        color: isDark ? AppTheme.darkBgCard : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
        ),
      ),
      child: Column(
        children: [
          Icon(Icons.search_off_rounded, size: 48, color: isDark ? AppTheme.darkTextMuted : AppTheme.textMuted),
          const SizedBox(height: 14),
          Text(
            _t(
              loc,
              ar: 'لم يتم العثور على نتائج تطابق بحثك',
              en: 'No Results Matching Your Search',
              id: 'Tidak ada hasil yang cocok dengan pencarian Anda',
              ur: 'آپ کی تلاش کے مطابق کوئی نتیجہ نہیں ملا',
            ),
            style: TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.bold,
              color: isDark ? AppTheme.darkTextMain : AppTheme.textMain,
            ),
            textAlign: TextAlign.center,
          ),
          const SizedBox(height: 6),
          Text(
            _t(
              loc,
              ar: 'جرب البحث بكلمات أخرى أو اختر فئة مختلفة من الأقسام أعلاه.',
              en: 'Try searching with different terms or select another category above.',
              id: 'Coba gunakan kata kunci lain atau pilih kategori yang berbeda di atas.',
              ur: 'مختلف الفاظ کے ساتھ تلاش کریں یا اوپر سے دوسرا زمرہ منتخب کریں۔',
            ),
            style: TextStyle(
              fontSize: 12,
              color: isDark ? AppTheme.darkTextSecondary : AppTheme.textSecondary,
            ),
            textAlign: TextAlign.center,
          ),
          const SizedBox(height: 16),
          OutlinedButton(
            onPressed: () {
              _searchCtrl.clear();
              setState(() {
                _searchQuery = '';
                _selectedCategory = 'all';
              });
            },
            style: OutlinedButton.styleFrom(
              foregroundColor: AppTheme.primary,
              side: const BorderSide(color: AppTheme.primary),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
            ),
            child: Text(
              _t(
                loc,
                ar: 'إعادة ضبط البحث',
                en: 'Reset Search',
                id: 'Atur Ulang Pencarian',
                ur: 'تلاش دوبارہ ترتیب دیں',
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildContactCta(bool isDark, AppLocalizations loc) {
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
              Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: isDark ? AppTheme.primaryDark : AppTheme.primaryLight,
                  shape: BoxShape.circle,
                ),
                child: const Icon(Icons.support_agent_rounded, size: 20, color: AppTheme.primary),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      _t(
                        loc,
                        ar: 'لم تجد إجابة لاستفسارك؟',
                        en: 'Did Not Find an Answer?',
                        id: 'Belum menemukan jawaban?',
                        ur: 'کیا آپ کو اپنے سوال کا جواب نہیں ملا؟',
                      ),
                      style: TextStyle(
                        fontSize: 11,
                        fontWeight: FontWeight.w600,
                        color: isDark ? AppTheme.accentGold : AppTheme.accent,
                      ),
                    ),
                    Text(
                      _t(
                        loc,
                        ar: 'تواصل مع فريق الدعم والمساندة',
                        en: 'Contact Support & Assistance',
                        id: 'Hubungi Tim Dukungan & Bantuan',
                        ur: 'سپورٹ اور مدد کی ٹیم سے رابطہ کریں',
                      ),
                      style: TextStyle(
                        fontSize: 14,
                        fontWeight: FontWeight.bold,
                        color: isDark ? AppTheme.darkTextMain : AppTheme.textMain,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Text(
            _t(
              loc,
              ar: 'فريقنا متاح للإجابة عن كافة التساؤلات الفقهية والتقنية المتعلقة بخدمات المنصة.',
              en: 'Our team is ready to answer all your jurisprudential and technical inquiries regarding platform services.',
              id: 'Tim kami siap menjawab segala pertanyaan fiqih maupun teknis terkait layanan platform.',
              ur: 'ہماری ٹیم پلیٹ فارم سے متعلق تمام فقہی اور تکنیکی سوالات کے جوابات دینے کے لیے دستیاب ہے۔',
            ),
            style: TextStyle(
              fontSize: 12,
              color: isDark ? AppTheme.darkTextSecondary : AppTheme.textSecondary,
              height: 1.4,
            ),
          ),
          const SizedBox(height: 14),
          SizedBox(
            width: double.infinity,
            child: ElevatedButton.icon(
              onPressed: () {
                Navigator.of(context).push(
                  MaterialPageRoute(builder: (_) => const ContactScreen()),
                );
              },
              icon: const Icon(Icons.mail_outline_rounded, size: 16),
              label: Text(
                _t(
                  loc,
                  ar: 'الانتقال لنموذج التواصل ←',
                  en: 'Go to Contact Form →',
                  id: 'Menuju Formulir Kontak →',
                  ur: 'رابطہ فارم پر جائیں ←',
                ),
                style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
              ),
              style: ElevatedButton.styleFrom(
                backgroundColor: AppTheme.primary,
                foregroundColor: Colors.white,
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
