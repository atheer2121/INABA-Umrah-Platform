/// INABA Application String Constants
/// Compliant with Week 4 Phase 3 Requirements & Neutral Academic Phrasing
class AppStrings {
  // Brand Textual Wordmark
  static const String appNameAr = 'إنابة';
  static const String appNameEn = 'INABA';
  static const String appTagline = 'المنصة الرقمية لإدارة وتوثيق طلبات العمرة بالإنابة';

  // Academic Prototype Notices
  static const String prototypeNoticeHeader = 'نموذج أولي للواجهة — الأسبوع الرابع';
  static const String trackingDisclaimer =
      'تنويه أكاديمي: هذا نموذج واجهة أمامية تجريبي للأسبوع الرابع. '
      'تحديد الموقع الجغرافي GPS، والاتصال المباشر بالخادم، '
      'والإشعارات الحية سيتم تفعيلها في المراحل اللاحقة.';

  // Screen Titles
  static const String homeTitle = 'الرئيسية';
  static const String trackingTitle = 'متابعة الطلب';
  static const String myRequestsTitle = 'طلباتي';
  static const String notificationsTitle = 'الإشعارات';
  static const String profileTitle = 'حسابي';

  // Home Screen Content
  static const String welcomeGreeting = 'مرحباً بك في منصة إنابة';
  static const String welcomeSubtext = 'تيسير وتوثيق طلبات العمرة بالإنابة بإجراءات منظمة ومتابعة مستمرة.';
  static const String primaryCtaTitle = 'طلب عمرة بالإنابة';
  static const String primaryCtaDesc = 'تقديم طلب جديد وتحديد المستفيد ومسوغات الإنابة لتدقيقها إدارياً.';
  static const String secondaryCta = 'متابعة طلباتي';
  static const String activeRequestHeader = 'طلب قيد المتابعة والتنفيذ';

  // Neutral Demo Data (Rule 4 & 5 Compliant)
  static const String demoRequestId = 'INB-2026-0001';
  static const String demoBeneficiaryName = 'مستفيد تجريبي';
  static const String demoBeneficiaryCondition = 'متوفى (بيانات افتراضية للعرض)';
  static const String demoPerformerName = 'مؤدي تجريبي';
  static const String demoPerformerStatus = 'حالة نموذجية للعرض التجريبي';
  static const String demoCurrentStage = 'طواف العمرة بالمسجد الحرام';

  // Timeline Stages
  static const String stage1Received = 'تم استلام الطلب';
  static const String stage2Review = 'تحت المراجعة الإدارية';
  static const String stage3Approved = 'تم اعتماد الطلب';
  static const String stage4Assigned = 'تم تعيين مؤدي العمرة';
  static const String stage5Executing = 'جاري تنفيذ العمرة';
  static const String stage6DocReview = 'مراجعة التوثيق';
  static const String stage7Completed = 'مكتمل وإصدار التقرير';

  // Actions
  static const String viewDetails = 'عرض تفاصيل المتابعة';
  static const String featureComingLater = 'سيتم تفعيل هذا القسم في المراحل القادمة المعتمدة.';
}
