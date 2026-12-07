import 'package:flutter/material.dart';
import '../../app/localization/app_localizations.dart';

/// Canonical Umrah Request Statuses
/// Directly matches MySQL ENUM in `umrah_requests.current_status` (schema.sql Table 7).
enum UmrahRequestStatus {
  newStatus('new'),
  underReview('under_review'),
  approved('approved'),
  performerAssigned('performer_assigned'),
  inProgress('in_progress'),
  documentationReview('documentation_review'),
  completed('completed'),
  needsUpdate('needs_update'),
  rejected('rejected'),
  cancelled('cancelled');

  final String code;
  const UmrahRequestStatus(this.code);

  static UmrahRequestStatus fromCode(String? code) {
    if (code == null) return UmrahRequestStatus.newStatus;
    final normalized = code.toLowerCase().trim();
    for (final status in UmrahRequestStatus.values) {
      if (status.code == normalized) {
        return status;
      }
    }
    return UmrahRequestStatus.newStatus;
  }

  /// Localized title via AppLocalizations
  String localizedName(AppLocalizations loc) {
    switch (this) {
      case UmrahRequestStatus.newStatus:
        return loc.get('status_new');
      case UmrahRequestStatus.underReview:
        return loc.get('status_under_review');
      case UmrahRequestStatus.needsUpdate:
        return loc.get('status_needs_update');
      case UmrahRequestStatus.approved:
        return loc.get('status_approved');
      case UmrahRequestStatus.performerAssigned:
        return loc.get('status_performer_assigned');
      case UmrahRequestStatus.inProgress:
        return loc.get('status_in_progress');
      case UmrahRequestStatus.documentationReview:
        return loc.get('status_documentation_review');
      case UmrahRequestStatus.completed:
        return loc.get('status_completed');
      case UmrahRequestStatus.rejected:
        return loc.get('status_rejected');
      case UmrahRequestStatus.cancelled:
        return loc.get('status_cancelled');
    }
  }

  /// Localized descriptive explanation
  String localizedDescription(AppLocalizations loc) {
    switch (this) {
      case UmrahRequestStatus.newStatus:
        return loc.get('req_status_desc_new');
      case UmrahRequestStatus.underReview:
        return loc.get('req_status_desc_under_review');
      case UmrahRequestStatus.needsUpdate:
        return loc.get('req_status_desc_needs_update');
      case UmrahRequestStatus.approved:
        return loc.get('req_status_desc_approved');
      case UmrahRequestStatus.performerAssigned:
        return loc.get('req_status_desc_performer_assigned');
      case UmrahRequestStatus.inProgress:
        return loc.get('req_status_desc_in_progress');
      case UmrahRequestStatus.documentationReview:
        return loc.get('req_status_desc_documentation_review');
      case UmrahRequestStatus.completed:
        return loc.get('req_status_desc_completed');
      case UmrahRequestStatus.rejected:
        return loc.get('req_status_desc_rejected');
      case UmrahRequestStatus.cancelled:
        return loc.get('req_status_desc_cancelled');
    }
  }

  /// Semantic badge color
  Color get badgeColor {
    switch (this) {
      case UmrahRequestStatus.completed:
        return const Color(0xFF0E4D34); // Deep Emerald
      case UmrahRequestStatus.inProgress:
      case UmrahRequestStatus.documentationReview:
        return const Color(0xFF1D4ED8); // Active Blue
      case UmrahRequestStatus.underReview:
      case UmrahRequestStatus.performerAssigned:
      case UmrahRequestStatus.approved:
        return const Color(0xFFB45309); // Amber
      case UmrahRequestStatus.needsUpdate:
        return const Color(0xFFD97706); // Orange
      case UmrahRequestStatus.rejected:
      case UmrahRequestStatus.cancelled:
        return const Color(0xFFB91C1C); // Red
      case UmrahRequestStatus.newStatus:
        return const Color(0xFF4A5B54); // Neutral Slate
    }
  }
}

/// Canonical Assignment Statuses
/// Directly matches MySQL ENUM in `request_assignments.assignment_status` (schema.sql Table 10).
enum AssignmentStatus {
  assigned('assigned'),
  accepted('accepted'),
  declined('declined'),
  inProgress('in_progress'),
  completed('completed'),
  reassigned('reassigned'),
  cancelled('cancelled');

  final String code;
  const AssignmentStatus(this.code);

  static AssignmentStatus fromCode(String? code) {
    if (code == null) return AssignmentStatus.assigned;
    final normalized = code.toLowerCase().trim();
    for (final status in AssignmentStatus.values) {
      if (status.code == normalized) {
        return status;
      }
    }
    return AssignmentStatus.assigned;
  }

  String localizedName(AppLocalizations loc) {
    switch (this) {
      case AssignmentStatus.assigned:
        return loc.get('assignment_status_assigned');
      case AssignmentStatus.accepted:
        return loc.get('assignment_status_accepted');
      case AssignmentStatus.declined:
        return loc.get('assignment_status_declined');
      case AssignmentStatus.inProgress:
        return loc.get('assignment_status_in_progress');
      case AssignmentStatus.completed:
        return loc.get('assignment_status_completed');
      case AssignmentStatus.reassigned:
        return loc.get('assignment_status_reassigned');
      case AssignmentStatus.cancelled:
        return loc.get('assignment_status_cancelled');
    }
  }
}

/// Canonical Evidence Verification Status
/// Directly matches MySQL ENUM in `step_evidences.verification_status` (schema.sql Table 13).
enum EvidenceStatus {
  pending('pending'),
  verified('verified'),
  rejected('rejected');

  final String code;
  const EvidenceStatus(this.code);

  static EvidenceStatus fromCode(String? code) {
    if (code == null) return EvidenceStatus.pending;
    final normalized = code.toLowerCase().trim();
    for (final status in EvidenceStatus.values) {
      if (status.code == normalized) {
        return status;
      }
    }
    return EvidenceStatus.pending;
  }

  String localizedName(AppLocalizations loc) {
    switch (this) {
      case EvidenceStatus.verified:
        return loc.get('evidence_status_verified');
      case EvidenceStatus.rejected:
        return loc.get('evidence_status_rejected');
      case EvidenceStatus.pending:
        return loc.get('evidence_status_pending');
    }
  }
}

/// Canonical Payment Escrow Status
/// Directly matches MySQL ENUM in `payments.payment_status` (schema.sql Table 15).
enum PaymentStatus {
  pending('pending'),
  paidHeldInEscrow('paid_held_in_escrow'),
  releasedToPerformer('released_to_performer'),
  refunded('refunded');

  final String code;
  const PaymentStatus(this.code);

  static PaymentStatus fromCode(String? code) {
    if (code == null) return PaymentStatus.pending;
    final normalized = code.toLowerCase().trim();
    for (final status in PaymentStatus.values) {
      if (status.code == normalized) {
        return status;
      }
    }
    return PaymentStatus.pending;
  }

  String localizedName(AppLocalizations loc) {
    switch (this) {
      case PaymentStatus.paidHeldInEscrow:
        return loc.get('payment_status_paid_held_in_escrow');
      case PaymentStatus.releasedToPerformer:
        return loc.get('payment_status_released_to_performer');
      case PaymentStatus.refunded:
        return loc.get('payment_status_refunded');
      case PaymentStatus.pending:
        return loc.get('payment_status_pending');
    }
  }
}

/// Exactly 4 Canonical Umrah Ritual Stages
/// Directly matches MySQL catalog in `umrah_steps` (schema.sql Table 11).
enum UmrahExecutionStage {
  ihram(1, 'ihram'),
  tawaf(2, 'tawaf'),
  sai(3, 'sai'),
  halqTaqsir(4, 'halq_taqsir');

  final int order;
  final String code;
  const UmrahExecutionStage(this.order, this.code);

  static UmrahExecutionStage fromOrder(int order) {
    for (final stage in UmrahExecutionStage.values) {
      if (stage.order == order) {
        return stage;
      }
    }
    return UmrahExecutionStage.ihram;
  }

  static UmrahExecutionStage fromCode(String? code) {
    if (code == null) return UmrahExecutionStage.ihram;
    final normalized = code.toLowerCase().trim();
    for (final stage in UmrahExecutionStage.values) {
      if (stage.code == normalized) {
        return stage;
      }
    }
    return UmrahExecutionStage.ihram;
  }

  String localizedName(AppLocalizations loc) {
    switch (this) {
      case UmrahExecutionStage.ihram:
        return loc.get('step_1_name');
      case UmrahExecutionStage.tawaf:
        return loc.get('step_2_name');
      case UmrahExecutionStage.sai:
        return loc.get('step_3_name');
      case UmrahExecutionStage.halqTaqsir:
        return loc.get('step_4_name');
    }
  }

  String localizedDescription(AppLocalizations loc) {
    switch (this) {
      case UmrahExecutionStage.ihram:
        return loc.get('step_1_desc');
      case UmrahExecutionStage.tawaf:
        return loc.get('step_2_desc');
      case UmrahExecutionStage.sai:
        return loc.get('step_3_desc');
      case UmrahExecutionStage.halqTaqsir:
        return loc.get('step_4_desc');
    }
  }
}
