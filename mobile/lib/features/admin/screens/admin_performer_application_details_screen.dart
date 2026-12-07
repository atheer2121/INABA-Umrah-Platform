import 'dart:developer' as developer;
import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../../core/errors/exceptions.dart';
import '../models/admin_review_model.dart';
import '../services/admin_service.dart';
import '../utils/admin_formatters.dart';
import '../widgets/admin_secure_document_dialog.dart';

/// Full-screen Performer Qualification Review & Decision Workspace
class AdminPerformerApplicationDetailsScreen extends StatefulWidget {
  final int profileId;
  final String? initialName;

  const AdminPerformerApplicationDetailsScreen({
    super.key,
    required this.profileId,
    this.initialName,
  });

  @override
  State<AdminPerformerApplicationDetailsScreen> createState() =>
      _AdminPerformerApplicationDetailsScreenState();
}

class _AdminPerformerApplicationDetailsScreenState
    extends State<AdminPerformerApplicationDetailsScreen> {
  final AdminService _adminService = AdminService();

  bool _isLoading = true;
  bool _isActionExecuting = false;
  String? _errorMessage;
  AdminPerformerApplicationDetailsModel? _details;

  @override
  void initState() {
    super.initState();
    _loadDetails();
  }

  Future<void> _loadDetails() async {
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final details = await _adminService.getPerformerApplicationDetails(widget.profileId);
      if (mounted) {
        setState(() {
          _details = details;
          _isLoading = false;
        });
      }
    } on ApiException catch (e) {
      if (mounted) {
        setState(() {
          _errorMessage = e.message;
          _isLoading = false;
        });
      }
    } catch (e) {
      developer.log('Unexpected error loading performer application details: $e',
          name: 'AdminPerformerDetails');
      if (mounted) {
        setState(() {
          _errorMessage = e.toString();
          _isLoading = false;
        });
      }
    }
  }

  Color _getStatusColor(String status) {
    switch (status.toLowerCase()) {
      case 'approved':
        return const Color(0xFF059669);
      case 'suspended':
        return const Color(0xFFDC2626);
      case 'rejected':
        return const Color(0xFFE11D48);
      case 'pending_review':
      default:
        return const Color(0xFFD97706);
    }
  }

  IconData _getStatusIcon(String status) {
    switch (status.toLowerCase()) {
      case 'approved':
        return Icons.verified_user_rounded;
      case 'suspended':
        return Icons.block_rounded;
      case 'rejected':
        return Icons.cancel_rounded;
      case 'pending_review':
      default:
        return Icons.hourglass_top_rounded;
    }
  }

  String _getDocumentTypeLabel(String docType, AppLocalizations loc) {
    switch (docType) {
      case 'national_id':
        return loc.get('admin_doc_national_id');
      case 'police_clearance':
        return loc.get('admin_doc_police_clearance');
      case 'medical_fitness':
        return loc.get('admin_doc_medical_fitness');
      case 'recommendation_letter':
        return loc.get('admin_doc_recommendation_letter');
      case 'qualification_certificate':
        return loc.get('admin_doc_qualification_certificate');
      default:
        return docType.replaceAll('_', ' ').toUpperCase();
    }
  }

  // -------------------------------------------------------------
  // Review Actions Handlers
  // -------------------------------------------------------------

  Future<void> _handleApprove() async {
    final loc = AppLocalizations.of(context);
    final notesController = TextEditingController();

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
        title: Row(
          children: [
            Container(
              padding: const EdgeInsets.all(8),
              decoration: BoxDecoration(
                color: const Color(0xFF059669).withValues(alpha: 0.12),
                shape: BoxShape.circle,
              ),
              child: const Icon(Icons.check_circle_rounded, color: Color(0xFF059669), size: 24),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Text(
                loc.get('admin_review_dialog_approve_title'),
                style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
              ),
            ),
          ],
        ),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
              loc.get('admin_review_dialog_approve_msg'),
              style: const TextStyle(fontSize: 13, height: 1.4),
            ),
            const SizedBox(height: 14),
            TextField(
              controller: notesController,
              maxLines: 3,
              decoration: InputDecoration(
                labelText: loc.get('admin_review_notes_optional'),
                hintText: loc.get('admin_review_notes_hint'),
                border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(false),
            child: Text(loc.get('btn_cancel')),
          ),
          FilledButton(
            style: FilledButton.styleFrom(
              backgroundColor: const Color(0xFF059669),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
            ),
            onPressed: () => Navigator.of(ctx).pop(true),
            child: Text(loc.get('admin_review_btn_approve')),
          ),
        ],
      ),
    );

    if (confirmed != true) return;

    setState(() => _isActionExecuting = true);

    try {
      await _adminService.executePerformerApplicationAction(
        profileId: widget.profileId,
        action: 'approve',
        notes: notesController.text.trim(),
      );

      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(loc.get('admin_review_success_approved')),
            backgroundColor: const Color(0xFF059669),
          ),
        );
        _loadDetails();
      }
    } on ApiException catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(e.message),
            backgroundColor: Colors.red.shade700,
          ),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(e.toString()),
            backgroundColor: Colors.red.shade700,
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _isActionExecuting = false);
    }
  }

  Future<void> _handleReject() async {
    final loc = AppLocalizations.of(context);
    final reasonController = TextEditingController();
    final formKey = GlobalKey<FormState>();

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
        title: Row(
          children: [
            Container(
              padding: const EdgeInsets.all(8),
              decoration: BoxDecoration(
                color: const Color(0xFFDC2626).withValues(alpha: 0.12),
                shape: BoxShape.circle,
              ),
              child: const Icon(Icons.cancel_rounded, color: Color(0xFFDC2626), size: 24),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Text(
                loc.get('admin_review_dialog_reject_title'),
                style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
              ),
            ),
          ],
        ),
        content: Form(
          key: formKey,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(
                loc.get('admin_review_dialog_reject_msg'),
                style: const TextStyle(fontSize: 13, height: 1.4),
              ),
              const SizedBox(height: 14),
              TextFormField(
                controller: reasonController,
                maxLines: 3,
                validator: (val) {
                  if (val == null || val.trim().length < 3) {
                    return loc.get('admin_review_reason_required');
                  }
                  return null;
                },
                decoration: InputDecoration(
                  labelText: loc.get('admin_review_reason_label'),
                  hintText: loc.get('admin_review_rejection_hint'),
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                ),
              ),
            ],
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(false),
            child: Text(loc.get('btn_cancel')),
          ),
          FilledButton(
            style: FilledButton.styleFrom(
              backgroundColor: const Color(0xFFDC2626),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
            ),
            onPressed: () {
              if (formKey.currentState?.validate() == true) {
                Navigator.of(ctx).pop(true);
              }
            },
            child: Text(loc.get('admin_review_btn_reject')),
          ),
        ],
      ),
    );

    if (confirmed != true) return;

    setState(() => _isActionExecuting = true);

    try {
      await _adminService.executePerformerApplicationAction(
        profileId: widget.profileId,
        action: 'reject',
        notes: reasonController.text.trim(),
      );

      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(loc.get('admin_review_success_rejected')),
            backgroundColor: const Color(0xFFDC2626),
          ),
        );
        _loadDetails();
      }
    } on ApiException catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(e.message),
            backgroundColor: Colors.red.shade700,
          ),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(e.toString()),
            backgroundColor: Colors.red.shade700,
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _isActionExecuting = false);
    }
  }

  Future<void> _handleSuspend() async {
    final loc = AppLocalizations.of(context);
    final reasonController = TextEditingController();
    final formKey = GlobalKey<FormState>();

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
        title: Row(
          children: [
            Container(
              padding: const EdgeInsets.all(8),
              decoration: BoxDecoration(
                color: const Color(0xFFDC2626).withValues(alpha: 0.12),
                shape: BoxShape.circle,
              ),
              child: const Icon(Icons.warning_amber_rounded, color: Color(0xFFDC2626), size: 24),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Text(
                loc.get('admin_review_dialog_suspend_title'),
                style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
              ),
            ),
          ],
        ),
        content: Form(
          key: formKey,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(
                loc.get('admin_review_dialog_suspend_msg'),
                style: const TextStyle(fontSize: 13, height: 1.4),
              ),
              const SizedBox(height: 14),
              TextFormField(
                controller: reasonController,
                maxLines: 3,
                validator: (val) {
                  if (val == null || val.trim().length < 3) {
                    return loc.get('admin_review_reason_required');
                  }
                  return null;
                },
                decoration: InputDecoration(
                  labelText: loc.get('admin_review_reason_label'),
                  hintText: loc.get('admin_review_suspension_hint'),
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                ),
              ),
            ],
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(false),
            child: Text(loc.get('btn_cancel')),
          ),
          FilledButton(
            style: FilledButton.styleFrom(
              backgroundColor: const Color(0xFFDC2626),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
            ),
            onPressed: () {
              if (formKey.currentState?.validate() == true) {
                Navigator.of(ctx).pop(true);
              }
            },
            child: Text(loc.get('admin_review_btn_suspend')),
          ),
        ],
      ),
    );

    if (confirmed != true) return;

    setState(() => _isActionExecuting = true);

    try {
      await _adminService.executePerformerApplicationAction(
        profileId: widget.profileId,
        action: 'suspend',
        notes: reasonController.text.trim(),
      );

      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(loc.get('admin_review_success_suspended')),
            backgroundColor: const Color(0xFFDC2626),
          ),
        );
        _loadDetails();
      }
    } on ApiException catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(e.message),
            backgroundColor: Colors.red.shade700,
          ),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(e.toString()),
            backgroundColor: Colors.red.shade700,
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _isActionExecuting = false);
    }
  }

  Future<void> _handleReactivate() async {
    final loc = AppLocalizations.of(context);
    final notesController = TextEditingController();

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
        title: Row(
          children: [
            Container(
              padding: const EdgeInsets.all(8),
              decoration: BoxDecoration(
                color: const Color(0xFF059669).withValues(alpha: 0.12),
                shape: BoxShape.circle,
              ),
              child: const Icon(Icons.restore_rounded, color: Color(0xFF059669), size: 24),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Text(
                loc.get('admin_review_dialog_reactivate_title'),
                style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
              ),
            ),
          ],
        ),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
              loc.get('admin_review_dialog_reactivate_msg'),
              style: const TextStyle(fontSize: 13, height: 1.4),
            ),
            const SizedBox(height: 14),
            TextField(
              controller: notesController,
              maxLines: 2,
              decoration: InputDecoration(
                labelText: loc.get('admin_review_notes_optional'),
                border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(false),
            child: Text(loc.get('btn_cancel')),
          ),
          FilledButton(
            style: FilledButton.styleFrom(
              backgroundColor: const Color(0xFF059669),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
            ),
            onPressed: () => Navigator.of(ctx).pop(true),
            child: Text(loc.get('admin_review_btn_reactivate')),
          ),
        ],
      ),
    );

    if (confirmed != true) return;

    setState(() => _isActionExecuting = true);

    try {
      await _adminService.executePerformerApplicationAction(
        profileId: widget.profileId,
        action: 'reactivate',
        notes: notesController.text.trim(),
      );

      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(loc.get('admin_review_success_reactivated')),
            backgroundColor: const Color(0xFF059669),
          ),
        );
        _loadDetails();
      }
    } on ApiException catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(e.message),
            backgroundColor: Colors.red.shade700,
          ),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(e.toString()),
            backgroundColor: Colors.red.shade700,
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _isActionExecuting = false);
    }
  }

  void _showDocumentPreview(AdminPerformerDocumentItem doc) {
    final loc = AppLocalizations.of(context);
    showDialog(
      context: context,
      builder: (ctx) => AdminSecureDocumentDialog(
        title: _getDocumentTypeLabel(doc.documentType, loc),
        fileName: doc.fileName,
        resolvedFileUrl: doc.resolvedFileUrl,
        isPdf: doc.isPdf,
        isImage: doc.isImage,
        fileSizeKb: doc.fileSizeKb,
        verificationStatus: doc.verificationStatus,
        adminService: _adminService,
      ),
    );
  }

  // -------------------------------------------------------------
  // UI Builder
  // -------------------------------------------------------------

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final colorScheme = theme.colorScheme;

    return Scaffold(
      backgroundColor: isDark ? const Color(0xFF071E15) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: isDark ? const Color(0xFF07291B) : AppTheme.primary,
        foregroundColor: Colors.white,
        elevation: 0,
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              loc.get('admin_review_details_title'),
              style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold, color: Colors.white),
            ),
            Text(
              _details?.application.fullName ?? widget.initialName ?? '#${widget.profileId}',
              style: TextStyle(fontSize: 12, color: Colors.white.withValues(alpha: 0.8)),
            ),
          ],
        ),
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh_rounded),
            onPressed: _isLoading || _isActionExecuting ? null : _loadDetails,
            tooltip: loc.get('btn_refresh'),
          ),
        ],
      ),
      body: _buildBody(loc, theme, isDark, colorScheme),
      bottomNavigationBar: _buildBottomActionBar(loc, isDark),
    );
  }

  Widget _buildBody(AppLocalizations loc, ThemeData theme, bool isDark, ColorScheme colorScheme) {
    if (_isLoading) {
      return Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const CircularProgressIndicator(color: AppTheme.accentGold),
            const SizedBox(height: 16),
            Text(
              loc.get('loading'),
              style: TextStyle(color: colorScheme.onSurfaceVariant),
            ),
          ],
        ),
      );
    }

    if (_errorMessage != null) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(Icons.error_outline_rounded, color: Colors.red, size: 48),
              const SizedBox(height: 16),
              Text(
                loc.get('admin_error_loading'),
                style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
              ),
              const SizedBox(height: 8),
              Text(
                _errorMessage!,
                textAlign: TextAlign.center,
                style: TextStyle(fontSize: 13, color: colorScheme.onSurfaceVariant),
              ),
              const SizedBox(height: 20),
              ElevatedButton.icon(
                onPressed: _loadDetails,
                icon: const Icon(Icons.refresh_rounded, size: 18),
                label: Text(loc.get('btn_retry')),
                style: ElevatedButton.styleFrom(backgroundColor: AppTheme.primary),
              ),
            ],
          ),
        ),
      );
    }

    final d = _details!;
    final app = d.application;

    return RefreshIndicator(
      onRefresh: _loadDetails,
      color: AppTheme.accentGold,
      child: SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // Hero Profile Card
            _buildHeroCard(app, loc, isDark, colorScheme),
            const SizedBox(height: 16),

            // Experience & Qualification Metrics
            _buildQualificationCard(app, d, loc, isDark, colorScheme),
            const SizedBox(height: 16),

            // Submitted Documents
            _buildDocumentsCard(d.documents, loc, isDark, colorScheme),
            const SizedBox(height: 16),

            // Review Notes Card
            if (app.reviewNotes.isNotEmpty || app.reviewedBy != null)
              _buildReviewNotesCard(app, loc, isDark, colorScheme),

            // Decision History & Audit Trail
            _buildAuditTrailCard(d.auditHistory, loc, isDark, colorScheme),
            const SizedBox(height: 80), // padding for bottom bar
          ],
        ),
      ),
    );
  }

  Widget _buildHeroCard(
    AdminPerformerApplicationItem app,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    final statusColor = _getStatusColor(app.applicationStatus);
    final statusIcon = _getStatusIcon(app.applicationStatus);

    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF0F2E22) : Colors.white,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(
          color: colorScheme.outlineVariant.withValues(alpha: 0.35),
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.3 : 0.05),
            blurRadius: 10,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Column(
        children: [
          Row(
            children: [
              // Avatar
              Container(
                width: 64,
                height: 64,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  color: AppTheme.primary.withValues(alpha: 0.15),
                  border: Border.all(color: AppTheme.accentGold.withValues(alpha: 0.5), width: 1.5),
                ),
                child: ClipOval(
                  child: app.avatarUrl != null && app.avatarUrl!.isNotEmpty
                      ? Image.network(
                          app.avatarUrl!,
                          width: 64,
                          height: 64,
                          fit: BoxFit.cover,
                          errorBuilder: (context, error, stackTrace) => Center(
                            child: Text(
                              app.fullName.isNotEmpty ? app.fullName[0].toUpperCase() : 'P',
                              style: const TextStyle(
                                fontSize: 24,
                                fontWeight: FontWeight.bold,
                                color: AppTheme.accentGold,
                              ),
                            ),
                          ),
                        )
                      : Center(
                          child: Text(
                            app.fullName.isNotEmpty ? app.fullName[0].toUpperCase() : 'P',
                            style: const TextStyle(
                              fontSize: 24,
                              fontWeight: FontWeight.bold,
                              color: AppTheme.accentGold,
                            ),
                          ),
                        ),
                ),
              ),
              const SizedBox(width: 16),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      app.fullName,
                      style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      app.email,
                      style: TextStyle(fontSize: 12.5, color: colorScheme.onSurfaceVariant),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      app.phoneNumber,
                      style: TextStyle(fontSize: 12.5, color: colorScheme.onSurfaceVariant),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          const Divider(height: 1),
          const SizedBox(height: 16),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              // Application Status Chip
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                decoration: BoxDecoration(
                  color: statusColor.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: statusColor.withValues(alpha: 0.3)),
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(statusIcon, size: 16, color: statusColor),
                    const SizedBox(width: 6),
                    Text(
                      _getApplicationStatusName(app.applicationStatus, loc),
                      style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: statusColor),
                    ),
                  ],
                ),
              ),
              // Submission Date
              Text(
                '${loc.get('admin_review_applied_at')}: ${app.createdAt.split('T')[0]}',
                style: TextStyle(fontSize: 11.5, color: colorScheme.onSurfaceVariant),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildQualificationCard(
    AdminPerformerApplicationItem app,
    AdminPerformerApplicationDetailsModel details,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF0F2E22) : Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: colorScheme.outlineVariant.withValues(alpha: 0.3)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(Icons.workspace_premium_rounded, color: AppTheme.accentGold, size: 20),
              const SizedBox(width: 8),
              Text(
                loc.get('admin_review_sec_qualification'),
                style: const TextStyle(fontSize: 15, fontWeight: FontWeight.bold),
              ),
            ],
          ),
          const SizedBox(height: 14),
          Row(
            children: [
              Expanded(
                child: _buildMetricTile(
                  title: loc.get('admin_review_exp_years'),
                  value: '${app.experienceYears} ${loc.get('years')}',
                  icon: Icons.history_edu_rounded,
                  color: const Color(0xFF0284C7),
                  isDark: isDark,
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: _buildMetricTile(
                  title: loc.get('admin_review_total_assignments'),
                  value: details.totalAssignments.toString(),
                  icon: Icons.assignment_turned_in_rounded,
                  color: const Color(0xFF059669),
                  isDark: isDark,
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          _buildInfoRow(loc.get('admin_review_identity_type'), app.identityType, colorScheme),
          _buildInfoRow(loc.get('admin_review_identity_number'), app.identityNumber, colorScheme),
          _buildInfoRow(loc.get('admin_review_country_code'), app.identityIssuingCountryCode, colorScheme),
          if (app.emergencyPhone.isNotEmpty)
            _buildInfoRow(loc.get('admin_review_emergency_phone'), app.emergencyPhone, colorScheme),
        ],
      ),
    );
  }

  Widget _buildMetricTile({
    required String title,
    required String value,
    required IconData icon,
    required Color color,
    required bool isDark,
  }) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
      decoration: BoxDecoration(
        color: color.withValues(alpha: isDark ? 0.15 : 0.08),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: color.withValues(alpha: 0.25)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, color: color, size: 18),
          const SizedBox(height: 6),
          Text(
            value,
            style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold, color: color),
          ),
          Text(
            title,
            style: TextStyle(fontSize: 11, color: Colors.grey.shade600),
          ),
        ],
      ),
    );
  }

  Widget _buildInfoRow(String label, String value, ColorScheme colorScheme) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(label, style: TextStyle(fontSize: 12.5, color: colorScheme.onSurfaceVariant)),
          Text(value.isNotEmpty ? value : '—',
              style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600)),
        ],
      ),
    );
  }

  Widget _buildDocumentsCard(
    List<AdminPerformerDocumentItem> docs,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF0F2E22) : Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: colorScheme.outlineVariant.withValues(alpha: 0.3)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(Icons.folder_shared_rounded, color: AppTheme.accentGold, size: 20),
              const SizedBox(width: 8),
              Text(
                '${loc.get('admin_review_sec_documents')} (${docs.length})',
                style: const TextStyle(fontSize: 15, fontWeight: FontWeight.bold),
              ),
            ],
          ),
          const SizedBox(height: 12),
          if (docs.isEmpty)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 12),
              child: Text(
                loc.get('admin_review_no_documents'),
                style: TextStyle(fontSize: 13, color: colorScheme.onSurfaceVariant),
              ),
            )
          else
            ...docs.map((doc) => _buildDocumentRow(doc, loc, isDark, colorScheme)),
        ],
      ),
    );
  }

  Widget _buildDocumentRow(
    AdminPerformerDocumentItem doc,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    return Container(
      margin: const EdgeInsets.only(bottom: 8),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF071E15) : const Color(0xFFF8FAFC),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: colorScheme.outlineVariant.withValues(alpha: 0.2)),
      ),
      child: Row(
        children: [
          Container(
            padding: const EdgeInsets.all(8),
            decoration: BoxDecoration(
              color: doc.isPdf
                  ? const Color(0xFFDC2626).withValues(alpha: 0.1)
                  : AppTheme.primary.withValues(alpha: 0.1),
              borderRadius: BorderRadius.circular(8),
            ),
            child: Icon(
              doc.isPdf
                  ? Icons.picture_as_pdf_rounded
                  : (doc.isImage ? Icons.image_rounded : Icons.description_rounded),
              color: doc.isPdf ? const Color(0xFFDC2626) : AppTheme.primary,
              size: 20,
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  _getDocumentTypeLabel(doc.documentType, loc),
                  style: const TextStyle(fontSize: 13, fontWeight: FontWeight.bold),
                ),
                Text(
                  '${doc.fileName} (${doc.fileSizeKb} KB)',
                  style: TextStyle(fontSize: 11, color: colorScheme.onSurfaceVariant),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ],
            ),
          ),
          IconButton(
            icon: const Icon(Icons.visibility_rounded, color: AppTheme.accentGold, size: 20),
            tooltip: loc.get('admin_review_btn_inspect_doc'),
            onPressed: () => _showDocumentPreview(doc),
          ),
        ],
      ),
    );
  }

  Widget _buildReviewNotesCard(
    AdminPerformerApplicationItem app,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    return Container(
      margin: const EdgeInsets.only(bottom: 16),
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF0F2E22) : Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: colorScheme.outlineVariant.withValues(alpha: 0.3)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(Icons.rate_review_rounded, color: Color(0xFF0284C7), size: 20),
              const SizedBox(width: 8),
              Text(
                loc.get('admin_review_sec_notes'),
                style: const TextStyle(fontSize: 15, fontWeight: FontWeight.bold),
              ),
            ],
          ),
          const SizedBox(height: 10),
          if (app.reviewNotes.isNotEmpty)
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: isDark ? const Color(0xFF071E15) : const Color(0xFFF1F5F9),
                borderRadius: BorderRadius.circular(10),
              ),
              child: Text(
                app.reviewNotes,
                style: const TextStyle(fontSize: 13, height: 1.4),
              ),
            ),
          if (app.reviewedAt.isNotEmpty) ...[
            const SizedBox(height: 8),
            Text(
              '${loc.get('admin_review_reviewed_at')}: ${app.reviewedAt.split('T')[0]}',
              style: TextStyle(fontSize: 11.5, color: colorScheme.onSurfaceVariant),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildAuditTrailCard(
    List<AdminReviewDecisionAuditItem> history,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF0F2E22) : Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: colorScheme.outlineVariant.withValues(alpha: 0.3)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(Icons.history_rounded, color: AppTheme.accentGold, size: 20),
              const SizedBox(width: 8),
              Text(
                '${loc.get('admin_review_sec_audit_trail')} (${history.length})',
                style: const TextStyle(fontSize: 15, fontWeight: FontWeight.bold),
              ),
            ],
          ),
          const SizedBox(height: 12),
          if (history.isEmpty)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 10),
              child: Text(
                loc.get('admin_review_no_audit_records'),
                style: TextStyle(fontSize: 12.5, color: colorScheme.onSurfaceVariant),
              ),
            )
          else
            ...history.map((h) => _buildAuditRow(h, loc, isDark, colorScheme)),
        ],
      ),
    );
  }

  Widget _buildAuditRow(
    AdminReviewDecisionAuditItem item,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 6),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            margin: const EdgeInsets.only(top: 4),
            width: 8,
            height: 8,
            decoration: const BoxDecoration(
              color: AppTheme.accentGold,
              shape: BoxShape.circle,
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  _formatActionTypeLabel(item.actionType, loc),
                  style: const TextStyle(fontSize: 13, fontWeight: FontWeight.bold),
                ),
                Text(
                  '${item.actorName} (${item.actorRole}) • ${item.createdAt.split('T')[0]}',
                  style: TextStyle(fontSize: 11, color: colorScheme.onSurfaceVariant),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  String _formatActionTypeLabel(String actionType, AppLocalizations loc) {
    return AdminFormatters.formatAuditEvent(loc, actionType);
  }

  String _getApplicationStatusName(String status, AppLocalizations loc) {
    switch (status.toLowerCase()) {
      case 'approved':
        return loc.get('admin_perf_status_approved');
      case 'pending_review':
        return loc.get('admin_perf_status_pending');
      case 'rejected':
        return loc.get('admin_perf_status_rejected');
      case 'suspended':
        return loc.get('admin_perf_status_suspended');
      default:
        return status;
    }
  }

  Widget? _buildBottomActionBar(AppLocalizations loc, bool isDark) {
    if (_isLoading || _details == null) return null;

    final permitted = _details!.permittedActions;
    if (permitted.isEmpty) return null;

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF07291B) : Colors.white,
        border: Border(
          top: BorderSide(color: isDark ? Colors.white12 : Colors.black12),
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.08),
            blurRadius: 8,
            offset: const Offset(0, -2),
          ),
        ],
      ),
      child: SafeArea(
        child: Row(
          children: [
            if (permitted.contains('approve')) ...[
              Expanded(
                child: FilledButton.icon(
                  style: FilledButton.styleFrom(
                    backgroundColor: const Color(0xFF059669),
                    padding: const EdgeInsets.symmetric(vertical: 14),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                  onPressed: _isActionExecuting ? null : _handleApprove,
                  icon: const Icon(Icons.check_circle_rounded, size: 18),
                  label: Text(loc.get('admin_review_btn_approve')),
                ),
              ),
              const SizedBox(width: 10),
            ],
            if (permitted.contains('reject')) ...[
              Expanded(
                child: OutlinedButton.icon(
                  style: OutlinedButton.styleFrom(
                    foregroundColor: const Color(0xFFDC2626),
                    side: const BorderSide(color: Color(0xFFDC2626)),
                    padding: const EdgeInsets.symmetric(vertical: 14),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                  onPressed: _isActionExecuting ? null : _handleReject,
                  icon: const Icon(Icons.cancel_rounded, size: 18),
                  label: Text(loc.get('admin_review_btn_reject')),
                ),
              ),
            ],
            if (permitted.contains('suspend')) ...[
              Expanded(
                child: FilledButton.icon(
                  style: FilledButton.styleFrom(
                    backgroundColor: const Color(0xFFDC2626),
                    padding: const EdgeInsets.symmetric(vertical: 14),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                  onPressed: _isActionExecuting ? null : _handleSuspend,
                  icon: const Icon(Icons.block_rounded, size: 18),
                  label: Text(loc.get('admin_review_btn_suspend')),
                ),
              ),
            ],
            if (permitted.contains('reactivate')) ...[
              Expanded(
                child: FilledButton.icon(
                  style: FilledButton.styleFrom(
                    backgroundColor: const Color(0xFF059669),
                    padding: const EdgeInsets.symmetric(vertical: 14),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                  onPressed: _isActionExecuting ? null : _handleReactivate,
                  icon: const Icon(Icons.restore_rounded, size: 18),
                  label: Text(loc.get('admin_review_btn_reactivate')),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}
