import 'package:flutter/material.dart';
import '../../../app/theme/app_theme.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../core/widgets/inaba_app_bar.dart';

class HowItWorksScreen extends StatelessWidget {
  const HowItWorksScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);

    final steps = [
      {'num': '1', 'title': 'تقديم طلب الإنابة', 'desc': 'تسجيل بيانات المستفيد وحالته ومسوغات النيابة.'},
      {'num': '2', 'title': 'التدقيق الإداري والشرعي', 'desc': 'مراجعة أسباب النيابة والتأكد من أهلية المستفيد.'},
      {'num': '3', 'title': 'إسناد المهمة لمؤدي معتمد', 'desc': 'تكليف مؤدي مؤهل ومتفرغ للمهمة بإشراف المنصة.'},
      {'num': '4', 'title': 'تنفيذ المناسك وتوثيقها', 'desc': 'أداء الإحرام، الطواف، السعي، والحلق مع التوثيق الميداني.'},
      {'num': '5', 'title': 'المراجعة وإصدار الشهادة', 'desc': 'تدقيق الإثباتات واعتماد اكتمال النسك وإصدار الشهادة الرقمية.'},
    ];

    return Scaffold(
      appBar: InabaAppBar(
        title: loc.get('how_title'),
        showBack: true,
      ),
      body: ListView.builder(
        padding: const EdgeInsets.all(16),
        itemCount: steps.length,
        itemBuilder: (context, idx) {
          final s = steps[idx];
          return Card(
            margin: const EdgeInsets.only(bottom: 12),
            child: Padding(
              padding: const EdgeInsets.all(16.0),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  CircleAvatar(
                    backgroundColor: AppTheme.primary,
                    foregroundColor: Colors.white,
                    radius: 16,
                    child: Text(s['num']!, style: const TextStyle(fontWeight: FontWeight.bold)),
                  ),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          s['title']!,
                          style: const TextStyle(
                            fontWeight: FontWeight.bold,
                            fontSize: 15,
                            color: AppTheme.textMain,
                          ),
                        ),
                        const SizedBox(height: 4),
                        Text(
                          s['desc']!,
                          style: const TextStyle(
                            fontSize: 13,
                            color: AppTheme.textSecondary,
                            height: 1.4,
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          );
        },
      ),
    );
  }
}
