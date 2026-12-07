import 'performer_assignment_model.dart';

/// Workspace Data for Performer Ritual Execution Tab (Phase 3)
class PerformerExecutionWorkspaceModel {
  final bool hasEligible;
  final List<PerformerEligibleAssignmentModel> eligibleAssignments;
  final PerformerAssignmentDetailsModel? activeAssignment;
  final List<RitualStepProgressModel> stepProgress;

  const PerformerExecutionWorkspaceModel({
    required this.hasEligible,
    required this.eligibleAssignments,
    this.activeAssignment,
    this.stepProgress = const [],
  });

  const PerformerExecutionWorkspaceModel.empty()
      : hasEligible = false,
        eligibleAssignments = const [],
        activeAssignment = null,
        stepProgress = const [];

  factory PerformerExecutionWorkspaceModel.fromJson(Map<String, dynamic> json) {
    final hasEligible = json['has_eligible'] == true;

    final rawEligible = json['eligible_assignments'] is List ? json['eligible_assignments'] as List : [];
    final eligible = rawEligible
        .whereType<Map<String, dynamic>>()
        .map((e) => PerformerEligibleAssignmentModel.fromJson(e))
        .toList();

    PerformerAssignmentDetailsModel? activeAssignment;
    if (json['active_assignment'] is Map<String, dynamic>) {
      final activeMap = json['active_assignment'] as Map<String, dynamic>;
      // Attach step progress if provided separately in response
      final rawSteps = json['step_progress'] is List ? json['step_progress'] as List : [];
      final activeWithSteps = Map<String, dynamic>.from(activeMap);
      activeWithSteps['step_progress'] = rawSteps;
      activeAssignment = PerformerAssignmentDetailsModel.fromJson({
        'assignment': activeWithSteps,
        'step_progress': rawSteps,
      });
    }

    final rawSteps = json['step_progress'] is List ? json['step_progress'] as List : [];
    final steps = rawSteps
        .whereType<Map<String, dynamic>>()
        .map((s) => RitualStepProgressModel.fromJson(s))
        .toList();

    return PerformerExecutionWorkspaceModel(
      hasEligible: hasEligible,
      eligibleAssignments: eligible,
      activeAssignment: activeAssignment,
      stepProgress: steps,
    );
  }

  /// Calculates completed steps count across the 4 stages
  int get completedStepsCount =>
      stepProgress.where((s) => s.stepStatus.toLowerCase() == 'completed').length;

  /// Overall completion percentage (0 - 100%)
  int get progressPercent {
    if (stepProgress.isEmpty) return 0;
    return ((completedStepsCount / stepProgress.length) * 100).round();
  }

  /// Finds the currently active ritual step, or the next pending step
  RitualStepProgressModel? get currentStep {
    if (stepProgress.isEmpty) return null;
    for (final step in stepProgress) {
      final status = step.stepStatus.toLowerCase();
      if (status == 'active' || status == 'in_progress') {
        return step;
      }
    }
    for (final step in stepProgress) {
      if (step.stepStatus.toLowerCase() == 'pending') {
        return step;
      }
    }
    return stepProgress.last;
  }

  /// True if all 4 canonical steps are completed and ready for submission
  bool get allStepsCompleted =>
      stepProgress.isNotEmpty &&
      stepProgress.every((s) => s.stepStatus.toLowerCase() == 'completed');
}

/// Eligible Assignment Summary for Selector Dropdown / Pills
class PerformerEligibleAssignmentModel {
  final int assignmentId;
  final int requestId;
  final String requestNumber;
  final String assignmentStatus;
  final String? approvedExecutionDate;
  final String? preferredDate;
  final bool isExecutionUnlocked;
  final String? executionWaitingReason;
  final int? daysRemaining;
  final String beneficiaryName;
  final String? beneficiaryCondition;
  final String? beneficiaryCity;
  final DateTime? assignedAt;
  final int currentStepOrder;
  final String currentStepNameAr;
  final String currentStepNameEn;
  final int completedStepsCount;
  final int totalStepsCount;
  final int progressPercent;

  const PerformerEligibleAssignmentModel({
    required this.assignmentId,
    required this.requestId,
    required this.requestNumber,
    required this.assignmentStatus,
    this.approvedExecutionDate,
    this.preferredDate,
    this.isExecutionUnlocked = true,
    this.executionWaitingReason,
    this.daysRemaining,
    required this.beneficiaryName,
    this.beneficiaryCondition,
    this.beneficiaryCity,
    this.assignedAt,
    required this.currentStepOrder,
    required this.currentStepNameAr,
    required this.currentStepNameEn,
    required this.completedStepsCount,
    required this.totalStepsCount,
    required this.progressPercent,
  });

  factory PerformerEligibleAssignmentModel.fromJson(Map<String, dynamic> json) {
    DateTime? parseDate(dynamic val) {
      if (val == null) return null;
      try {
        return DateTime.tryParse(val.toString());
      } catch (_) {
        return null;
      }
    }

    final status = json['assignment_status']?.toString().toLowerCase().trim() ?? 'accepted';
    final isUnlocked = json['is_execution_unlocked'] == true ||
        status == 'in_progress' ||
        status == 'completed';

    return PerformerEligibleAssignmentModel(
      assignmentId: int.tryParse(json['assignment_id']?.toString() ?? '0') ?? 0,
      requestId: int.tryParse(json['request_id']?.toString() ?? '0') ?? 0,
      requestNumber: json['request_number']?.toString() ?? '',
      assignmentStatus: status,
      approvedExecutionDate: json['approved_execution_date']?.toString(),
      preferredDate: json['preferred_date']?.toString(),
      isExecutionUnlocked: isUnlocked,
      executionWaitingReason: json['execution_waiting_reason']?.toString(),
      daysRemaining: json['days_remaining'] != null
          ? int.tryParse(json['days_remaining'].toString())
          : null,
      beneficiaryName: json['beneficiary_name']?.toString() ?? '—',
      beneficiaryCondition: json['beneficiary_condition']?.toString(),
      beneficiaryCity: json['beneficiary_city']?.toString(),
      assignedAt: parseDate(json['assigned_at']),
      currentStepOrder: int.tryParse(json['current_step_order']?.toString() ?? '1') ?? 1,
      currentStepNameAr: json['current_step_name_ar']?.toString() ?? '',
      currentStepNameEn: json['current_step_name_en']?.toString() ?? '',
      completedStepsCount: int.tryParse(json['completed_steps_count']?.toString() ?? '0') ?? 0,
      totalStepsCount: int.tryParse(json['total_steps_count']?.toString() ?? '4') ?? 4,
      progressPercent: int.tryParse(json['progress_percent']?.toString() ?? '0') ?? 0,
    );
  }

  bool get isInProgress => assignmentStatus == 'in_progress';
  bool get isAccepted => assignmentStatus == 'accepted';
}

/// Single Evidence Attached to a Ritual Step
class PerformerStepEvidenceModel {
  final int id;
  final String fileType;
  final String filePath;
  final String? caption;
  final DateTime? capturedAt;
  final DateTime? uploadedAt;
  final String verificationStatus;

  const PerformerStepEvidenceModel({
    required this.id,
    required this.fileType,
    required this.filePath,
    this.caption,
    this.capturedAt,
    this.uploadedAt,
    required this.verificationStatus,
  });

  factory PerformerStepEvidenceModel.fromJson(Map<String, dynamic> json) {
    DateTime? parseDate(dynamic val) {
      if (val == null) return null;
      try {
        return DateTime.tryParse(val.toString());
      } catch (_) {
        return null;
      }
    }

    return PerformerStepEvidenceModel(
      id: int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      fileType: json['file_type']?.toString().toLowerCase().trim() ?? 'image',
      filePath: json['file_path']?.toString() ?? '',
      caption: json['caption']?.toString(),
      capturedAt: parseDate(json['captured_at']),
      uploadedAt: parseDate(json['uploaded_at']),
      verificationStatus: json['verification_status']?.toString().toLowerCase().trim() ?? 'pending',
    );
  }

  bool get isApproved => verificationStatus == 'approved';
  bool get isPending => verificationStatus == 'pending';
  bool get isRejected => verificationStatus == 'rejected';
}
