import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../core/errors/exceptions.dart';
import '../models/requester_beneficiary_model.dart';
import '../services/requester_service.dart';

/// Form screen for creating and editing a Beneficiary (Phase M2.4)
///
/// Enforces canonical historical immutability:
/// If the beneficiary has linked requests (`isLocked == true`),
/// `full_name` and `condition_type` are permanently read-only,
/// while `country` and `city` remain editable.
class RequesterBeneficiaryFormScreen extends StatefulWidget {
  final RequesterBeneficiaryModel? beneficiary;

  const RequesterBeneficiaryFormScreen({
    super.key,
    this.beneficiary,
  });

  @override
  State<RequesterBeneficiaryFormScreen> createState() => _RequesterBeneficiaryFormScreenState();
}

class _RequesterBeneficiaryFormScreenState extends State<RequesterBeneficiaryFormScreen> {
  final _formKey = GlobalKey<FormState>();
  late final RequesterService _service;

  late TextEditingController _nameController;
  late TextEditingController _countryController;
  late TextEditingController _cityController;
  String _selectedCondition = 'deceased';

  bool _isLocked = false;
  bool _isLoading = false;
  bool _isSubmitting = false;
  String? _errorMessage;
  Map<String, List<String>> _fieldErrors = {};

  bool get _isEditMode => widget.beneficiary != null;

  @override
  void initState() {
    super.initState();
    _service = RequesterService();

    final b = widget.beneficiary;
    _nameController = TextEditingController(text: b?.fullName ?? '');
    _countryController = TextEditingController(text: b?.country ?? '');
    _cityController = TextEditingController(text: b?.city ?? '');
    _selectedCondition = b?.conditionType ?? 'deceased';
    _isLocked = b?.isLocked ?? false;

    if (_isEditMode && widget.beneficiary != null) {
      _loadLatestDetails();
    }
  }

  @override
  void dispose() {
    _nameController.dispose();
    _countryController.dispose();
    _cityController.dispose();
    super.dispose();
  }

  Future<void> _loadLatestDetails() async {
    setState(() => _isLoading = true);
    try {
      final fresh = await _service.getBeneficiaryForEdit(widget.beneficiary!.id);
      if (mounted) {
        setState(() {
          _nameController.text = fresh.fullName;
          _countryController.text = fresh.country;
          _cityController.text = fresh.city ?? '';
          _selectedCondition = fresh.conditionType;
          _isLocked = fresh.isLocked;
          _isLoading = false;
        });
      }
    } catch (_) {
      if (mounted) {
        setState(() => _isLoading = false);
      }
    }
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;

    setState(() {
      _isSubmitting = true;
      _errorMessage = null;
      _fieldErrors = {};
    });

    final loc = AppLocalizations.of(context);

    try {
      if (_isEditMode) {
        final success = await _service.updateBeneficiary(
          id: widget.beneficiary!.id,
          fullName: _isLocked ? null : _nameController.text.trim(),
          conditionType: _isLocked ? null : _selectedCondition,
          country: _countryController.text.trim(),
          city: _cityController.text.trim(),
        );

        if (success && mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(loc.get('beneficiary_updated_success')),
              backgroundColor: Colors.green.shade700,
              behavior: SnackBarBehavior.floating,
            ),
          );
          Navigator.of(context).pop(true);
        }
      } else {
        final newId = await _service.createBeneficiary(
          fullName: _nameController.text.trim(),
          conditionType: _selectedCondition,
          country: _countryController.text.trim(),
          city: _cityController.text.trim(),
        );

        if (newId > 0 && mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(loc.get('beneficiary_created_success')),
              backgroundColor: Colors.green.shade700,
              behavior: SnackBarBehavior.floating,
            ),
          );
          Navigator.of(context).pop(true);
        }
      }
    } on ValidationException catch (e) {
      if (mounted) {
        setState(() {
          _isSubmitting = false;
          _errorMessage = e.message;
          if (e.errors != null) {
            _fieldErrors = e.errors!.map(
              (key, value) => MapEntry(
                key,
                value is List ? value.map((v) => v.toString()).toList() : [value.toString()],
              ),
            );
          }
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _isSubmitting = false;
          _errorMessage = e.toString();
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;

    final title = _isEditMode
        ? loc.get('btn_edit_beneficiary')
        : loc.get('btn_add_beneficiary');

    return Scaffold(
      appBar: AppBar(
        title: Text(title),
        centerTitle: true,
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : Center(
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 640),
                child: Form(
                  key: _formKey,
                  child: ListView(
                    padding: const EdgeInsets.all(20),
                    children: [
                      if (_isLocked) ...[
                        Container(
                          padding: const EdgeInsets.all(14),
                          decoration: BoxDecoration(
                            color: Colors.amber.shade900.withValues(alpha: 0.08),
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(
                              color: Colors.amber.shade900.withValues(alpha: 0.3),
                            ),
                          ),
                          child: Row(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Icon(Icons.lock_clock_outlined, color: Colors.amber.shade900, size: 22),
                              const SizedBox(width: 12),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      loc.get('label_historically_locked'),
                                      style: TextStyle(
                                        fontSize: 14,
                                        fontWeight: FontWeight.bold,
                                        color: Colors.amber.shade900,
                                      ),
                                    ),
                                    const SizedBox(height: 4),
                                    Text(
                                      loc.get('beneficiary_historically_locked_notice'),
                                      style: TextStyle(
                                        fontSize: 12.5,
                                        color: colorScheme.onSurface,
                                        height: 1.4,
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(height: 18),
                      ],

                      if (_errorMessage != null) ...[
                        Container(
                          padding: const EdgeInsets.all(12),
                          decoration: BoxDecoration(
                            color: colorScheme.error.withValues(alpha: 0.08),
                            borderRadius: BorderRadius.circular(10),
                            border: Border.all(color: colorScheme.error.withValues(alpha: 0.3)),
                          ),
                          child: Row(
                            children: [
                              Icon(Icons.error_outline, color: colorScheme.error, size: 20),
                              const SizedBox(width: 10),
                              Expanded(
                                child: Text(
                                  _errorMessage!,
                                  style: TextStyle(color: colorScheme.error, fontSize: 13),
                                ),
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(height: 18),
                      ],

                      // Full Name Field
                      Text(
                        loc.get('label_full_name'),
                        style: TextStyle(
                          fontSize: 14,
                          fontWeight: FontWeight.w600,
                          color: colorScheme.onSurface,
                        ),
                      ),
                      const SizedBox(height: 6),
                      TextFormField(
                        controller: _nameController,
                        enabled: !_isLocked && !_isSubmitting,
                        decoration: InputDecoration(
                          hintText: loc.get('label_full_name'),
                          prefixIcon: const Icon(Icons.person_outline),
                          suffixIcon: _isLocked ? const Icon(Icons.lock_outline, size: 18) : null,
                          border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                          errorText: _fieldErrors['full_name']?.first,
                        ),
                        validator: (val) {
                          if (_isLocked) return null;
                          final trimmed = val?.trim() ?? '';
                          if (trimmed.length < 3 || trimmed.length > 120) {
                            return loc.get('err_beneficiary_name_length');
                          }
                          return null;
                        },
                      ),
                      const SizedBox(height: 18),

                      // Condition Selector
                      Text(
                        loc.get('label_condition'),
                        style: TextStyle(
                          fontSize: 14,
                          fontWeight: FontWeight.w600,
                          color: colorScheme.onSurface,
                        ),
                      ),
                      const SizedBox(height: 8),
                      Row(
                        children: [
                          Expanded(
                            child: _buildConditionOption(
                              value: 'deceased',
                              title: loc.get('condition_deceased'),
                              icon: Icons.person_outline,
                              colorScheme: colorScheme,
                            ),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: _buildConditionOption(
                              value: 'unable',
                              title: loc.get('condition_unable'),
                              icon: Icons.accessible_forward_outlined,
                              colorScheme: colorScheme,
                            ),
                          ),
                        ],
                      ),
                      if (_fieldErrors['condition_type'] != null) ...[
                        const SizedBox(height: 4),
                        Text(
                          _fieldErrors['condition_type']!.first,
                          style: TextStyle(color: colorScheme.error, fontSize: 12),
                        ),
                      ],
                      const SizedBox(height: 18),

                      // Country Field
                      Text(
                        loc.get('label_country'),
                        style: TextStyle(
                          fontSize: 14,
                          fontWeight: FontWeight.w600,
                          color: colorScheme.onSurface,
                        ),
                      ),
                      const SizedBox(height: 6),
                      TextFormField(
                        controller: _countryController,
                        enabled: !_isSubmitting,
                        decoration: InputDecoration(
                          hintText: loc.get('label_country'),
                          prefixIcon: const Icon(Icons.public_outlined),
                          border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                          errorText: _fieldErrors['country']?.first,
                        ),
                        validator: (val) {
                          final trimmed = val?.trim() ?? '';
                          if (trimmed.isEmpty || trimmed.length > 80) {
                            return loc.get('err_validation_failed');
                          }
                          return null;
                        },
                      ),
                      const SizedBox(height: 18),

                      // City Field (Optional)
                      Text(
                        '${loc.get('label_city')} (${loc.get('badge_optional')})',
                        style: TextStyle(
                          fontSize: 14,
                          fontWeight: FontWeight.w600,
                          color: colorScheme.onSurface,
                        ),
                      ),
                      const SizedBox(height: 6),
                      TextFormField(
                        controller: _cityController,
                        enabled: !_isSubmitting,
                        decoration: InputDecoration(
                          hintText: loc.get('label_city'),
                          prefixIcon: const Icon(Icons.location_city_outlined),
                          border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                          errorText: _fieldErrors['city']?.first,
                        ),
                        validator: (val) {
                          final trimmed = val?.trim() ?? '';
                          if (trimmed.length > 80) {
                            return loc.get('err_validation_failed');
                          }
                          return null;
                        },
                      ),
                      const SizedBox(height: 28),

                      // Submit Button
                      ElevatedButton(
                        onPressed: _isSubmitting ? null : _submit,
                        style: ElevatedButton.styleFrom(
                          padding: const EdgeInsets.symmetric(vertical: 16),
                          backgroundColor: colorScheme.primary,
                          foregroundColor: colorScheme.onPrimary,
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        ),
                        child: _isSubmitting
                            ? const SizedBox(
                                height: 20,
                                width: 20,
                                child: CircularProgressIndicator(
                                  strokeWidth: 2,
                                  color: Colors.white,
                                ),
                              )
                            : Text(
                                loc.get('btn_save'),
                                style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
                              ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
    );
  }

  Widget _buildConditionOption({
    required String value,
    required String title,
    required IconData icon,
    required ColorScheme colorScheme,
  }) {
    final isSelected = _selectedCondition == value;
    final isDisabled = _isLocked || _isSubmitting;

    return InkWell(
      onTap: isDisabled
          ? null
          : () {
              setState(() => _selectedCondition = value);
            },
      borderRadius: BorderRadius.circular(12),
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 14, horizontal: 10),
        decoration: BoxDecoration(
          color: isSelected
              ? colorScheme.primary.withValues(alpha: 0.1)
              : colorScheme.surface,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(
            color: isSelected
                ? colorScheme.primary
                : colorScheme.outlineVariant,
            width: isSelected ? 2 : 1,
          ),
        ),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(
              icon,
              size: 20,
              color: isSelected ? colorScheme.primary : colorScheme.onSurfaceVariant,
            ),
            const SizedBox(width: 8),
            Text(
              title,
              style: TextStyle(
                fontSize: 13.5,
                fontWeight: isSelected ? FontWeight.bold : FontWeight.w500,
                color: isSelected ? colorScheme.primary : colorScheme.onSurface,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
