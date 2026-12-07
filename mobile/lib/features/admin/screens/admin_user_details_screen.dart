import 'dart:developer' as developer;
import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../../core/errors/exceptions.dart';
import '../models/admin_user_model.dart';
import '../services/admin_service.dart';
import '../utils/admin_formatters.dart';

/// Full-screen Admin User Details & Governance Workspace
class AdminUserDetailsScreen extends StatefulWidget {
  final int userId;
  final String? initialName;

  const AdminUserDetailsScreen({
    super.key,
    required this.userId,
    this.initialName,
  });

  @override
  State<AdminUserDetailsScreen> createState() => _AdminUserDetailsScreenState();
}

class _AdminUserDetailsScreenState extends State<AdminUserDetailsScreen> {
  final AdminService _adminService = AdminService();

  bool _isLoading = true;
  bool _isActionExecuting = false;
  String? _errorMessage;
  AdminUserDetailsModel? _details;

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
      final details = await _adminService.getUserDetails(widget.userId);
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
      developer.log('Unexpected error loading user details: $e', name: 'AdminUserDetails');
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
      case 'active':
        return const Color(0xFF059669);
      case 'suspended':
        return const Color(0xFFDC2626);
      case 'pending':
        return const Color(0xFFD97706);
      default:
        return const Color(0xFF64748B);
    }
  }

  Color _getRoleColor(String roleCode) {
    switch (roleCode.toLowerCase()) {
      case 'admin':
        return const Color(0xFF7C3AED);
      case 'supervisor':
        return const Color(0xFF0284C7);
      case 'performer':
        return const Color(0xFF059669);
      case 'requester':
      default:
        return AppTheme.primary;
    }
  }

  // -------------------------------------------------------------
  // Action Handlers
  // -------------------------------------------------------------

  Future<void> _handleStatusChange(String newStatus) async {
    final loc = AppLocalizations.of(context);
    final isSuspend = newStatus == 'suspended';

    final title = isSuspend
        ? loc.get('admin_confirm_suspend_title')
        : loc.get('admin_confirm_activate_title');
    final message = isSuspend
        ? loc.get('admin_confirm_suspend_msg')
        : loc.get('admin_confirm_activate_msg');

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogCtx) {
        final theme = Theme.of(dialogCtx);
        final isDark = theme.brightness == Brightness.dark;

        return AlertDialog(
          backgroundColor: isDark ? const Color(0xFF13201B) : Colors.white,
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
          title: Text(
            title,
            style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
          ),
          content: Text(
            message,
            style: TextStyle(
              fontSize: 13,
              color: isDark ? Colors.white70 : AppTheme.textSecondary,
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(dialogCtx, false),
              child: Text(loc.get('btn_cancel')),
            ),
            ElevatedButton(
              onPressed: () => Navigator.pop(dialogCtx, true),
              style: ElevatedButton.styleFrom(
                backgroundColor: isSuspend ? const Color(0xFFDC2626) : const Color(0xFF059669),
                foregroundColor: Colors.white,
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
              ),
              child: Text(loc.get('btn_confirm')),
            ),
          ],
        );
      },
    );

    if (confirmed == true) {
      setState(() => _isActionExecuting = true);
      try {
        await _adminService.updateUserStatus(widget.userId, newStatus);
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(loc.get('admin_action_user_success')),
              backgroundColor: const Color(0xFF059669),
            ),
          );
        }
        await _loadDetails();
      } on ApiException catch (e) {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(e.message),
              backgroundColor: const Color(0xFFDC2626),
            ),
          );
        }
      } finally {
        if (mounted) setState(() => _isActionExecuting = false);
      }
    }
  }

  Future<void> _handleAssignRole(String roleCode) async {
    final loc = AppLocalizations.of(context);
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogCtx) {
        final theme = Theme.of(dialogCtx);
        final isDark = theme.brightness == Brightness.dark;

        return AlertDialog(
          backgroundColor: isDark ? const Color(0xFF13201B) : Colors.white,
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
          title: Text(loc.get('admin_action_assign_role')),
          content: Text('هل أنت متأكد من منح دور ($roleCode) لهذا الحساب؟'),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(dialogCtx, false),
              child: Text(loc.get('btn_cancel')),
            ),
            ElevatedButton(
              onPressed: () => Navigator.pop(dialogCtx, true),
              style: ElevatedButton.styleFrom(
                backgroundColor: AppTheme.primary,
                foregroundColor: Colors.white,
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
              ),
              child: Text(loc.get('btn_confirm')),
            ),
          ],
        );
      },
    );

    if (confirmed == true) {
      setState(() => _isActionExecuting = true);
      try {
        await _adminService.assignUserRole(widget.userId, roleCode);
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(loc.get('admin_action_user_success')),
              backgroundColor: const Color(0xFF059669),
            ),
          );
        }
        await _loadDetails();
      } on ApiException catch (e) {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text(e.message), backgroundColor: const Color(0xFFDC2626)),
          );
        }
      } finally {
        if (mounted) setState(() => _isActionExecuting = false);
      }
    }
  }

  Future<void> _handleRemoveRole(String roleCode) async {
    final loc = AppLocalizations.of(context);
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogCtx) {
        final theme = Theme.of(dialogCtx);
        final isDark = theme.brightness == Brightness.dark;

        return AlertDialog(
          backgroundColor: isDark ? const Color(0xFF13201B) : Colors.white,
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
          title: Text(loc.get('admin_action_remove_role')),
          content: Text('هل أنت متأكد من سحب دور ($roleCode) من هذا الحساب؟'),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(dialogCtx, false),
              child: Text(loc.get('btn_cancel')),
            ),
            ElevatedButton(
              onPressed: () => Navigator.pop(dialogCtx, true),
              style: ElevatedButton.styleFrom(
                backgroundColor: const Color(0xFFDC2626),
                foregroundColor: Colors.white,
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
              ),
              child: Text(loc.get('btn_confirm')),
            ),
          ],
        );
      },
    );

    if (confirmed == true) {
      setState(() => _isActionExecuting = true);
      try {
        await _adminService.removeUserRole(widget.userId, roleCode);
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(loc.get('admin_action_user_success')),
              backgroundColor: const Color(0xFF059669),
            ),
          );
        }
        await _loadDetails();
      } on ApiException catch (e) {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text(e.message), backgroundColor: const Color(0xFFDC2626)),
          );
        }
      } finally {
        if (mounted) setState(() => _isActionExecuting = false);
      }
    }
  }

  Future<void> _handleDeleteUser() async {
    final loc = AppLocalizations.of(context);
    final phraseController = TextEditingController();
    final passwordController = TextEditingController();
    final formKey = GlobalKey<FormState>();

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogCtx) {
        final theme = Theme.of(dialogCtx);
        final isDark = theme.brightness == Brightness.dark;

        return AlertDialog(
          backgroundColor: isDark ? const Color(0xFF13201B) : Colors.white,
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
          title: Row(
            children: [
              const Icon(Icons.warning_rounded, color: Color(0xFFDC2626)),
              const SizedBox(width: 8),
              Expanded(child: Text(loc.get('admin_confirm_delete_title'))),
            ],
          ),
          content: Form(
            key: formKey,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text(
                  loc.get('admin_confirm_delete_msg'),
                  style: TextStyle(
                    fontSize: 12.5,
                    color: isDark ? Colors.white70 : AppTheme.textSecondary,
                  ),
                ),
                const SizedBox(height: 16),
                TextFormField(
                  controller: phraseController,
                  validator: (val) {
                    if (val?.trim() != 'DELETE') {
                      return 'يرجى كتابة كلمة DELETE للمتابعة';
                    }
                    return null;
                  },
                  decoration: const InputDecoration(
                    labelText: 'اكتب كلمة DELETE',
                    border: OutlineInputBorder(),
                  ),
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: passwordController,
                  obscureText: true,
                  validator: (val) {
                    if (val == null || val.isEmpty) {
                      return 'كلمة مرور الإدارة مطلوبة';
                    }
                    return null;
                  },
                  decoration: const InputDecoration(
                    labelText: 'كلمة مرور الإدارة',
                    border: OutlineInputBorder(),
                  ),
                ),
              ],
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(dialogCtx, false),
              child: Text(loc.get('btn_cancel')),
            ),
            ElevatedButton(
              onPressed: () {
                if (formKey.currentState?.validate() ?? false) {
                  Navigator.pop(dialogCtx, true);
                }
              },
              style: ElevatedButton.styleFrom(
                backgroundColor: const Color(0xFFDC2626),
                foregroundColor: Colors.white,
              ),
              child: Text(loc.get('btn_confirm')),
            ),
          ],
        );
      },
    );

    if (confirmed == true) {
      setState(() => _isActionExecuting = true);
      try {
        await _adminService.deleteUser(
          widget.userId,
          phraseController.text.trim(),
          passwordController.text,
        );
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(loc.get('admin_action_user_success')),
              backgroundColor: const Color(0xFF059669),
            ),
          );
          Navigator.pop(context, true); // Pop back to list
        }
      } on ApiException catch (e) {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text(e.message), backgroundColor: const Color(0xFFDC2626)),
          );
        }
      } finally {
        if (mounted) setState(() => _isActionExecuting = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;

    return Scaffold(
      backgroundColor: isDark ? AppTheme.darkBgMain : AppTheme.bgMain,
      appBar: AppBar(
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              loc.get('admin_user_details_title'),
              style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
            ),
            if (_details != null || widget.initialName != null)
              Text(
                _details?.user.fullName ?? widget.initialName!,
                style: TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.normal,
                  color: isDark ? Colors.white60 : Colors.black54,
                ),
              ),
          ],
        ),
        centerTitle: false,
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh_rounded),
            tooltip: loc.get('btn_retry'),
            onPressed: _isLoading ? null : _loadDetails,
          ),
        ],
      ),
      body: Stack(
        children: [
          if (_isLoading)
            const Center(child: CircularProgressIndicator())
          else if (_errorMessage != null)
            _buildErrorState(loc, isDark)
          else if (_details != null)
            _buildContent(loc, isDark),
          if (_isActionExecuting)
            Container(
              color: Colors.black45,
              child: Center(
                child: Card(
                  child: Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 20),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        const CircularProgressIndicator(),
                        const SizedBox(height: 16),
                        Text(loc.get('admin_user_action_executing')),
                      ],
                    ),
                  ),
                ),
              ),
            ),
        ],
      ),
      bottomNavigationBar: (_details != null)
          ? _buildBottomActionBar(loc, isDark)
          : null,
    );
  }

  Widget _buildErrorState(AppLocalizations loc, bool isDark) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: const Color(0xFFDC2626).withValues(alpha: 0.1),
                shape: BoxShape.circle,
              ),
              child: const Icon(Icons.error_outline_rounded, size: 48, color: Color(0xFFDC2626)),
            ),
            const SizedBox(height: 16),
            Text(
              loc.get('admin_error_loading'),
              style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: 8),
            Text(
              _errorMessage ?? '',
              style: TextStyle(fontSize: 13, color: isDark ? Colors.white60 : Colors.black54),
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: 20),
            ElevatedButton.icon(
              onPressed: _loadDetails,
              icon: const Icon(Icons.refresh_rounded),
              label: Text(loc.get('btn_retry')),
              style: ElevatedButton.styleFrom(
                backgroundColor: AppTheme.primary,
                foregroundColor: Colors.white,
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildContent(AppLocalizations loc, bool isDark) {
    final d = _details!;
    final u = d.user;
    final statusColor = _getStatusColor(u.accountStatus);

    return RefreshIndicator(
      onRefresh: _loadDetails,
      child: SingleChildScrollView(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // Hero Profile Banner
            _buildHeroProfileBanner(u, statusColor, isDark, loc),
            const SizedBox(height: 16),

            // Section 1: User Identity & Account
            _buildIdentityCard(loc, d, isDark),
            const SizedBox(height: 16),

            // Section 2: Assigned Roles & Management
            _buildRolesCard(loc, d, isDark),
            const SizedBox(height: 16),

            // Section 3: Domain Activity
            _buildActivityCard(loc, d, isDark),
            const SizedBox(height: 16),

            // Section 4: Audit Trail
            _buildAuditLogsCard(loc, d.auditLogs, isDark),
            const SizedBox(height: 32),
          ],
        ),
      ),
    );
  }

  Widget _buildHeroProfileBanner(
    AdminUserListItem u,
    Color statusColor,
    bool isDark,
    AppLocalizations loc,
  ) {
    final hasImg = u.profileImageUrl != null && u.profileImageUrl!.isNotEmpty;
    final isSelf = _details?.permittedActions.isSelf ?? false;
    final isLastAdmin = _details?.permittedActions.isLastAdmin ?? false;

    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF13201B) : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.2 : 0.04),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Column(
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.center,
            children: [
              // Avatar
              Container(
                width: 60,
                height: 60,
                decoration: BoxDecoration(
                  color: AppTheme.primary.withValues(alpha: 0.15),
                  shape: BoxShape.circle,
                ),
                child: ClipOval(
                  child: hasImg
                      ? Image.network(
                          u.profileImageUrl!,
                          width: 60,
                          height: 60,
                          fit: BoxFit.cover,
                          errorBuilder: (_, _, _) => Center(
                            child: Text(
                              u.initials,
                              style: const TextStyle(
                                fontSize: 20,
                                fontWeight: FontWeight.bold,
                                color: AppTheme.primary,
                              ),
                            ),
                          ),
                        )
                      : Center(
                          child: Text(
                            u.initials,
                            style: const TextStyle(
                              fontSize: 20,
                              fontWeight: FontWeight.bold,
                              color: AppTheme.primary,
                            ),
                          ),
                        ),
                ),
              ),
              const SizedBox(width: 14),
              // Name and Email
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      u.fullName,
                      style: const TextStyle(fontSize: 16.5, fontWeight: FontWeight.bold),
                    ),
                    const SizedBox(height: 3),
                    Text(
                      u.email,
                      style: TextStyle(
                        fontSize: 12,
                        color: isDark ? Colors.white60 : Colors.black54,
                      ),
                    ),
                  ],
                ),
              ),
              // Status Pill
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                decoration: BoxDecoration(
                  color: statusColor.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: statusColor.withValues(alpha: 0.3)),
                ),
                child: Text(
                  u.statusLabel,
                  style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.bold,
                    color: statusColor,
                  ),
                ),
              ),
            ],
          ),
          if (isSelf || isLastAdmin) ...[
            const SizedBox(height: 12),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
              decoration: BoxDecoration(
                color: Colors.amber.withValues(alpha: 0.12),
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: Colors.amber.withValues(alpha: 0.35)),
              ),
              child: Row(
                children: [
                  const Icon(Icons.shield_rounded, size: 16, color: Colors.amber),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      isSelf
                          ? loc.get('admin_self_protected_badge')
                          : loc.get('admin_last_admin_badge'),
                      style: const TextStyle(
                        fontSize: 11.5,
                        fontWeight: FontWeight.bold,
                        color: Colors.amber,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildSectionCard({
    required String title,
    required IconData icon,
    required Widget child,
    required bool isDark,
  }) {
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF13201B) : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.2 : 0.04),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(6),
                decoration: BoxDecoration(
                  color: AppTheme.primary.withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Icon(icon, size: 18, color: AppTheme.primary),
              ),
              const SizedBox(width: 10),
              Text(
                title,
                style: const TextStyle(fontSize: 15, fontWeight: FontWeight.bold),
              ),
            ],
          ),
          const SizedBox(height: 14),
          const Divider(height: 1),
          const SizedBox(height: 14),
          child,
        ],
      ),
    );
  }

  Widget _buildDataRow(String label, String value, bool isDark) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 125,
            child: Text(
              label,
              style: TextStyle(
                fontSize: 12.5,
                color: isDark ? Colors.white60 : Colors.black54,
              ),
            ),
          ),
          const SizedBox(width: 8),
          Expanded(
            child: Text(
              value.isNotEmpty ? value : '—',
              style: const TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildIdentityCard(AppLocalizations loc, AdminUserDetailsModel d, bool isDark) {
    final u = d.user;
    return _buildSectionCard(
      title: loc.get('admin_sec_user_identity'),
      icon: Icons.badge_rounded,
      isDark: isDark,
      child: Column(
        children: [
          _buildDataRow(loc.get('admin_user_id'), '#${u.id}', isDark),
          _buildDataRow(loc.get('admin_user_full_name'), u.fullName, isDark),
          _buildDataRow(loc.get('admin_user_email'), u.email, isDark),
          _buildDataRow(loc.get('admin_user_phone'), u.phoneNumber, isDark),
          _buildDataRow(loc.get('admin_user_id_type'), AdminFormatters.formatIdentityType(loc, u.identityType), isDark),
          if (d.identityNumber.isNotEmpty)
            _buildDataRow(loc.get('admin_user_id_number'), d.identityNumber, isDark),
          if (d.identityIssuingCountryCode.isNotEmpty)
            _buildDataRow(loc.get('admin_user_id_country'), d.identityIssuingCountryCode, isDark),
          _buildDataRow(loc.get('admin_user_status'), AdminFormatters.formatAccountStatus(loc, u.accountStatus), isDark),
          _buildDataRow(loc.get('admin_user_registered_at'), AdminFormatters.formatDateTime(loc, u.createdAt), isDark),
          _buildDataRow(loc.get('admin_user_updated_at'), AdminFormatters.formatDateTime(loc, u.updatedAt), isDark),
        ],
      ),
    );
  }

  Widget _buildRolesCard(AppLocalizations loc, AdminUserDetailsModel d, bool isDark) {
    final roles = d.user.roles;
    final assignable = d.permittedActions.assignableRoles;
    final removable = d.permittedActions.removableRoles;

    return _buildSectionCard(
      title: loc.get('admin_sec_assigned_roles'),
      icon: Icons.security_rounded,
      isDark: isDark,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: roles.map((r) {
              final color = _getRoleColor(r.roleName);
              final canRemove = removable.contains(r.roleName);

              return Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                decoration: BoxDecoration(
                  color: color.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(color: color.withValues(alpha: 0.3)),
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(Icons.shield_outlined, size: 14, color: color),
                    const SizedBox(width: 6),
                    Text(
                      AdminFormatters.formatRole(loc, r.roleName),
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.bold,
                        color: color,
                      ),
                    ),
                    if (canRemove) ...[
                      const SizedBox(width: 6),
                      InkWell(
                        onTap: () => _handleRemoveRole(r.roleName),
                        child: const Icon(Icons.close_rounded, size: 15, color: Colors.red),
                      ),
                    ],
                  ],
                ),
              );
            }).toList(),
          ),
          if (assignable.isNotEmpty) ...[
            const SizedBox(height: 16),
            const Divider(height: 1),
            const SizedBox(height: 12),
            Text(
              loc.get('admin_lbl_assignable_roles'),
              style: TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.bold,
                color: isDark ? Colors.white70 : AppTheme.textSecondary,
              ),
            ),
            const SizedBox(height: 8),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: assignable.map((aRole) {
                return OutlinedButton.icon(
                  onPressed: () => _handleAssignRole(aRole),
                  icon: const Icon(Icons.add_rounded, size: 14),
                  label: Text(aRole),
                  style: OutlinedButton.styleFrom(
                    visualDensity: VisualDensity.compact,
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                  ),
                );
              }).toList(),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildActivityCard(AppLocalizations loc, AdminUserDetailsModel d, bool isDark) {
    final reqAct = d.requesterActivity;
    final perfAct = d.performerActivity;
    final supAct = d.supervisorActivity;

    return _buildSectionCard(
      title: loc.get('admin_user_sec_activity'),
      icon: Icons.analytics_rounded,
      isDark: isDark,
      child: Column(
        children: [
          _buildDataRow(loc.get('admin_act_beneficiaries'), '${reqAct.beneficiariesCount}', isDark),
          _buildDataRow(loc.get('admin_act_requests'), '${reqAct.requestsCount}', isDark),
          _buildDataRow(
            loc.get('admin_act_performer_profile'),
            perfAct.hasProfile ? '${loc.get('admin_act_exists')} (${perfAct.applicationStatus})' : loc.get('admin_act_none'),
            isDark,
          ),
          if (perfAct.experienceYears != null)
            _buildDataRow(loc.get('admin_act_experience'), '${perfAct.experienceYears}', isDark),
          _buildDataRow(loc.get('admin_act_assignments'), '${perfAct.assignmentsCount}', isDark),
          _buildDataRow(loc.get('admin_act_supervisions'), '${supAct.assignedCount}', isDark),
        ],
      ),
    );
  }

  Widget _buildAuditLogsCard(
    AppLocalizations loc,
    List<AdminUserAuditLogItem> logs,
    bool isDark,
  ) {
    return _buildSectionCard(
      title: loc.get('admin_sec_audit_trail'),
      icon: Icons.history_edu_rounded,
      isDark: isDark,
      child: logs.isEmpty
          ? Text(
              loc.get('admin_no_security_logs'),
              style: TextStyle(fontSize: 13, color: isDark ? Colors.white60 : Colors.black54),
            )
          : Column(
              children: logs.map((l) {
                return Container(
                  margin: const EdgeInsets.only(bottom: 8),
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: isDark ? const Color(0xFF1E332B) : const Color(0xFFF8FAF8),
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(
                      color: isDark ? AppTheme.darkBorder : AppTheme.borderColor,
                    ),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text(
                            AdminFormatters.formatAuditEvent(loc, l.actionType),
                            style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 12.5),
                          ),
                          Text(
                            l.createdAt,
                            style: TextStyle(
                              fontSize: 11,
                              color: isDark ? Colors.white60 : Colors.black54,
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 3),
                      Text(
                        '${loc.get('responsible_officer')}: ${l.actorName} (${l.actorRole})',
                        style: TextStyle(
                          fontSize: 11,
                          color: isDark ? Colors.white38 : Colors.black38,
                        ),
                      ),
                    ],
                  ),
                );
              }).toList(),
            ),
    );
  }

  Widget _buildBottomActionBar(AppLocalizations loc, bool isDark) {
    final acts = _details?.permittedActions;
    if (acts == null) return const SizedBox.shrink();

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF13201B) : Colors.white,
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.3 : 0.08),
            blurRadius: 10,
            offset: const Offset(0, -3),
          ),
        ],
      ),
      child: SafeArea(
        child: Wrap(
          spacing: 10,
          runSpacing: 8,
          alignment: WrapAlignment.center,
          children: [
            if (acts.canSuspend)
              ElevatedButton.icon(
                onPressed: _isActionExecuting ? null : () => _handleStatusChange('suspended'),
                icon: const Icon(Icons.block_rounded, size: 16),
                label: Text(loc.get('admin_action_suspend_user')),
                style: ElevatedButton.styleFrom(
                  backgroundColor: const Color(0xFFDC2626),
                  foregroundColor: Colors.white,
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                ),
              ),
            if (acts.canActivate)
              ElevatedButton.icon(
                onPressed: _isActionExecuting ? null : () => _handleStatusChange('active'),
                icon: const Icon(Icons.check_circle_rounded, size: 16),
                label: Text(loc.get('admin_action_activate_user')),
                style: ElevatedButton.styleFrom(
                  backgroundColor: const Color(0xFF059669),
                  foregroundColor: Colors.white,
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                ),
              ),
            if (acts.canDelete)
              OutlinedButton.icon(
                onPressed: _isActionExecuting ? null : _handleDeleteUser,
                icon: const Icon(Icons.delete_forever_rounded, size: 16, color: Color(0xFFDC2626)),
                label: Text(
                  loc.get('admin_action_delete_user'),
                  style: const TextStyle(color: Color(0xFFDC2626)),
                ),
                style: OutlinedButton.styleFrom(
                  side: const BorderSide(color: Color(0xFFDC2626)),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                ),
              ),
          ],
        ),
      ),
    );
  }
}
