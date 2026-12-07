import 'package:flutter/material.dart';
import '../core/theme/app_theme.dart';
import '../core/constants/app_strings.dart';
import '../widgets/timeline_step_tile.dart';

/// Screen 2: Request Tracking Screen
/// Preliminary Flutter Mobile Prototype — Week 4
class RequestTrackingScreen extends StatelessWidget {
  const RequestTrackingScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('${AppStrings.trackingTitle} — ${AppStrings.demoRequestId}'),
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Academic Prototype Disclaimer Banner (Rule 3 & 4 Compliant)
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: AppTheme.statusPendingBg,
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(color: const Color(0xFFF59E0B)),
                ),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Icon(
                      Icons.info_outline,
                      color: AppTheme.statusPending,
                      size: 20,
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        AppStrings.trackingDisclaimer,
                        style: const TextStyle(
                          color: Color(0xFF92400E),
                          fontSize: 12,
                          height: 1.5,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 16),

              // Request Summary Card (Neutral Demo Data per Rule 4 & 5)
              Card(
                child: Padding(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Wrap(
                        spacing: 8,
                        runSpacing: 6,
                        alignment: WrapAlignment.spaceBetween,
                        crossAxisAlignment: WrapCrossAlignment.center,
                        children: [
                          const Text(
                            'ملخص بيانات الطلب التجريبي',
                            style: TextStyle(
                              color: AppTheme.primary,
                              fontSize: 14,
                              fontWeight: FontWeight.bold,
                            ),
                          ),
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                            decoration: BoxDecoration(
                              color: AppTheme.statusProgressBg,
                              borderRadius: BorderRadius.circular(6),
                            ),
                            child: const Text(
                              'المرحلة 5: جاري التنفيذ',
                              style: TextStyle(
                                color: AppTheme.statusProgress,
                                fontSize: 11,
                                fontWeight: FontWeight.bold,
                              ),
                            ),
                          ),
                        ],
                      ),
                      const Divider(height: 20, color: AppTheme.borderLight),
                      _buildInfoRow('رقم المتابعة:', AppStrings.demoRequestId),
                      const SizedBox(height: 6),
                      _buildInfoRow('المستفيد:', AppStrings.demoBeneficiaryName),
                      const SizedBox(height: 6),
                      _buildInfoRow('حالة المستفيد:', AppStrings.demoBeneficiaryCondition),
                      const SizedBox(height: 6),
                      _buildInfoRow('مؤدي العمرة:', '${AppStrings.demoPerformerName} (${AppStrings.demoPerformerStatus})'),
                      const SizedBox(height: 6),
                      _buildInfoRow('المرحلة الراهنة:', AppStrings.demoCurrentStage, isHighlighted: true),
                    ],
                  ),
                ),
              ),
              const SizedBox(height: 20),

              // Visual Status Timeline Header
              const Text(
                'مسار ومراحل أداء العمرة والتوثيق',
                style: TextStyle(
                  color: AppTheme.primary,
                  fontSize: 16,
                  fontWeight: FontWeight.bold,
                ),
              ),
              const SizedBox(height: 4),
              const Text(
                'تسلسل مراحل الطلب من الاستلام وحتى إصدار التقرير النهائي.',
                style: TextStyle(
                  color: AppTheme.textSecondary,
                  fontSize: 12,
                ),
              ),
              const SizedBox(height: 16),

              // Visual Status Timeline (7 Steps)
              TimelineStepTile(
                stepNumber: 1,
                title: AppStrings.stage1Received,
                description: 'تم تسجيل الطلب وتوليد كود المتابعة الافتراضي.',
                timestamp: '10:00 ص',
                status: StepStatus.completed,
              ),
              TimelineStepTile(
                stepNumber: 2,
                title: AppStrings.stage2Review,
                description: 'تم فحص مسوغات التوكيل والمستندات الداعمة إدارياً.',
                timestamp: '11:30 ص',
                status: StepStatus.completed,
              ),
              TimelineStepTile(
                stepNumber: 3,
                title: AppStrings.stage3Approved,
                description: 'تم اعتماد أهلية الطلب وتأكيد استقلالية النسك.',
                timestamp: '01:15 م',
                status: StepStatus.completed,
              ),
              TimelineStepTile(
                stepNumber: 4,
                title: AppStrings.stage4Assigned,
                description: 'تم تكليف مؤدي العمرة (${AppStrings.demoPerformerName}) بأداء المناسك.',
                timestamp: '03:00 م',
                status: StepStatus.completed,
              ),
              TimelineStepTile(
                stepNumber: 5,
                title: AppStrings.stage5Executing,
                description: 'أداء مناسك العمرة (المرحلة النشطة: ${AppStrings.demoCurrentStage}).',
                timestamp: 'الآن (مباشر)',
                status: StepStatus.active,
                extraContent: Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(color: AppTheme.borderColor),
                  ),
                  child: const Row(
                    children: [
                      Icon(Icons.photo_camera_outlined, size: 18, color: AppTheme.primary),
                      SizedBox(width: 8),
                      Expanded(
                        child: Text(
                          'معاينة توثيق الطواف: صورة إثبات صحن المطاف (نموذج تجريبي)',
                          style: TextStyle(
                            fontSize: 11,
                            color: AppTheme.textSecondary,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
              TimelineStepTile(
                stepNumber: 6,
                title: AppStrings.stage6DocReview,
                description: 'تدقيق ومراجعة صور وأدلة المناسك من قِبل المشرف الإداري.',
                status: StepStatus.upcoming,
              ),
              TimelineStepTile(
                stepNumber: 7,
                title: AppStrings.stage7Completed,
                description: 'اعتماد اكتمال العمرة بالإنابة وإتاحة التقرير النهائي.',
                status: StepStatus.upcoming,
                isLast: true,
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildInfoRow(String label, String value, {bool isHighlighted = false}) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SizedBox(
          width: 95,
          child: Text(
            label,
            style: const TextStyle(
              color: AppTheme.textMuted,
              fontSize: 12,
            ),
          ),
        ),
        Expanded(
          child: Text(
            value,
            style: TextStyle(
              color: isHighlighted ? AppTheme.primary : AppTheme.textMain,
              fontSize: 12,
              fontWeight: isHighlighted ? FontWeight.bold : FontWeight.w600,
            ),
          ),
        ),
      ],
    );
  }
}
