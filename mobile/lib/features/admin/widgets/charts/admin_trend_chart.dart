import 'dart:math' as math;
import 'package:flutter/material.dart';
import '../../../../app/localization/app_localizations.dart';
import '../../../../app/theme/app_theme.dart';
import '../../models/admin_dashboard_model.dart';

/// Premium Canvas Trend Area/Line Chart for 30-Day Umrah Requests Registration
class AdminTrendChart extends StatelessWidget {
  final List<AdminTrendPoint> timeline;
  final int maxCount;

  const AdminTrendChart({
    super.key,
    required this.timeline,
    required this.maxCount,
  });

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final colorScheme = theme.colorScheme;

    // Calculate total requests in 30 days
    final sum30Days = timeline.fold<int>(0, (sum, p) => sum + p.count);

    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: isDark ? colorScheme.surface : Colors.white,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(
          color: colorScheme.outlineVariant.withValues(alpha: 0.35),
          width: 1,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.2 : 0.04),
            blurRadius: 10,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Section Title & 30-Day Total Pill
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: colorScheme.primary.withValues(alpha: 0.12),
                  shape: BoxShape.circle,
                ),
                child: Icon(
                  Icons.trending_up_rounded,
                  size: 20,
                  color: colorScheme.primary,
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      loc.get('admin_chart_trend_30d'),
                      style: TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.bold,
                        color: colorScheme.onSurface,
                      ),
                    ),
                    const SizedBox(height: 1),
                    Text(
                      loc.get('admin_chart_trend_30d_sub'),
                      style: TextStyle(
                        fontSize: 11.5,
                        color: colorScheme.onSurfaceVariant,
                      ),
                    ),
                  ],
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
                decoration: BoxDecoration(
                  color: AppTheme.accentGold.withValues(alpha: 0.15),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(
                    color: AppTheme.accentGold.withValues(alpha: 0.35),
                  ),
                ),
                child: Text(
                  '$sum30Days ${loc.get("admin_chart_30d_requests")}',
                  style: const TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color: AppTheme.accentGold,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 24),

          // Custom Paint Area Chart
          SizedBox(
            height: 140,
            width: double.infinity,
            child: timeline.isEmpty
                ? Center(
                    child: Text(
                      loc.get('admin_chart_no_data'),
                      style: TextStyle(
                        fontSize: 12,
                        color: colorScheme.onSurfaceVariant,
                      ),
                    ),
                  )
                : CustomPaint(
                    size: const Size(double.infinity, 140),
                    painter: _TrendChartPainter(
                      points: timeline,
                      maxCount: math.max(1, maxCount),
                      lineColor: AppTheme.accentGold,
                      gridColor: colorScheme.outlineVariant.withValues(alpha: 0.25),
                      isDark: isDark,
                    ),
                  ),
          ),
          const SizedBox(height: 10),

          // Date Labels across 30 days
          if (timeline.isNotEmpty)
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(
                  timeline.first.label,
                  style: TextStyle(
                    fontSize: 10.5,
                    color: colorScheme.onSurfaceVariant,
                  ),
                ),
                if (timeline.length > 15)
                  Text(
                    timeline[timeline.length ~/ 2].label,
                    style: TextStyle(
                      fontSize: 10.5,
                      color: colorScheme.onSurfaceVariant,
                    ),
                  ),
                Text(
                  timeline.last.label,
                  style: TextStyle(
                    fontSize: 10.5,
                    fontWeight: FontWeight.bold,
                    color: colorScheme.onSurface,
                  ),
                ),
              ],
            ),
        ],
      ),
    );
  }
}

class _TrendChartPainter extends CustomPainter {
  final List<AdminTrendPoint> points;
  final int maxCount;
  final Color lineColor;
  final Color gridColor;
  final bool isDark;

  _TrendChartPainter({
    required this.points,
    required this.maxCount,
    required this.lineColor,
    required this.gridColor,
    required this.isDark,
  });

  @override
  void paint(Canvas canvas, Size size) {
    if (points.isEmpty) return;

    final width = size.width;
    final height = size.height;

    // Grid lines (Top, Middle, Bottom)
    final gridPaint = Paint()
      ..color = gridColor
      ..strokeWidth = 1.0
      ..style = PaintingStyle.stroke;

    canvas.drawLine(Offset(0, height), Offset(width, height), gridPaint);
    canvas.drawLine(Offset(0, height / 2), Offset(width, height / 2), gridPaint);
    canvas.drawLine(Offset(0, 4), Offset(width, 4), gridPaint);

    final n = points.length;
    final stepX = width / math.max(1, n - 1);

    final List<Offset> coordinates = [];
    for (int i = 0; i < n; i++) {
      final x = i * stepX;
      // Normalization: invert Y since 0 is top
      final ratio = (points[i].count / maxCount).clamp(0.0, 1.0);
      final y = height - (ratio * (height - 8));
      coordinates.add(Offset(x, y));
    }

    if (coordinates.isEmpty) return;

    // Build smooth cubic bezier curve
    final path = Path();
    path.moveTo(coordinates.first.dx, coordinates.first.dy);

    for (int i = 0; i < coordinates.length - 1; i++) {
      final p0 = coordinates[i];
      final p1 = coordinates[i + 1];
      final controlX = (p0.dx + p1.dx) / 2;
      path.cubicTo(controlX, p0.dy, controlX, p1.dy, p1.dx, p1.dy);
    }

    // Gradient Area under the line
    final areaPath = Path.from(path);
    areaPath.lineTo(width, height);
    areaPath.lineTo(0, height);
    areaPath.close();

    final areaPaint = Paint()
      ..shader = LinearGradient(
        begin: Alignment.topCenter,
        end: Alignment.bottomCenter,
        colors: [
          lineColor.withValues(alpha: isDark ? 0.35 : 0.28),
          lineColor.withValues(alpha: 0.0),
        ],
      ).createShader(Rect.fromLTWH(0, 0, width, height));

    canvas.drawPath(areaPath, areaPaint);

    // Line Path
    final linePaint = Paint()
      ..color = lineColor
      ..style = PaintingStyle.stroke
      ..strokeWidth = 2.6
      ..strokeCap = StrokeCap.round
      ..strokeJoin = StrokeJoin.round;

    canvas.drawPath(path, linePaint);

    // Draw small dot on the latest point (today)
    final lastPoint = coordinates.last;
    final dotBgPaint = Paint()
      ..color = isDark ? const Color(0xFF07291B) : Colors.white
      ..style = PaintingStyle.fill;
    final dotBorderPaint = Paint()
      ..color = lineColor
      ..style = PaintingStyle.fill;

    canvas.drawCircle(lastPoint, 5.0, dotBgPaint);
    canvas.drawCircle(lastPoint, 3.5, dotBorderPaint);
  }

  @override
  bool shouldRepaint(covariant _TrendChartPainter oldDelegate) {
    return oldDelegate.points != points ||
        oldDelegate.maxCount != maxCount ||
        oldDelegate.isDark != isDark;
  }
}
