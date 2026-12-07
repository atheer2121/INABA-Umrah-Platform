import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../core/api/api_client.dart';
import '../../../core/errors/exceptions.dart';
import '../models/requester_beneficiary_model.dart';
import '../services/requester_service.dart';
import '../utils/requester_document_helper.dart';
import '../utils/requester_formatters.dart';
import 'requester_request_details_screen.dart';

/// Comprehensive Multi-Step New Umrah Request Wizard (Phase M2.4)
///
/// Steps:
/// 1. Beneficiary (Existing selection or New entry)
/// 2. Relationship & Proxy Reason
/// 3. Preferred Period & Supplications
/// 4. Conditional Supporting Documents (Condition-aware: deceased -> death_certificate, unable -> medical_report)
/// 5. Review & Pledge
class RequesterNewRequestScreen extends StatefulWidget {
  const RequesterNewRequestScreen({super.key});

  @override
  State<RequesterNewRequestScreen> createState() => _RequesterNewRequestScreenState();
}

class _RequesterNewRequestScreenState extends State<RequesterNewRequestScreen> {
  late final RequesterService _service;

  int _currentStep = 0;
  bool _isLoadingBeneficiaries = false;
  bool _isSubmitting = false;
  String? _generalError;
  Map<String, List<String>> _fieldErrors = {};

  // Success state
  bool _isSuccess = false;
  int _createdRequestId = 0;
  String _createdRequestNumber = '';

  // Step 1: Beneficiary Mode & Fields
  String _beneficiaryMode = 'existing'; // 'existing' | 'new'
  List<RequesterBeneficiaryModel> _existingBeneficiaries = [];
  int? _selectedBeneficiaryId;
  RequesterBeneficiaryModel? _selectedBeneficiary;

  final _newNameController = TextEditingController();
  final _newCountryController = TextEditingController();
  final _newCityController = TextEditingController();
  String _newCondition = 'deceased'; // 'deceased' | 'unable'

  // Step 2: Relationship & Reason
  String _relationship = 'son_daughter';
  final _proxyReasonController = TextEditingController();

  // Step 3: Preferred Date & Supplications
  DateTime? _preferredDate;
  String _preferredPeriod = 'asap';
  final _supplicationsController = TextEditingController();

  String _formatYmd(DateTime dt) {
    final y = dt.year.toString().padLeft(4, '0');
    final m = dt.month.toString().padLeft(2, '0');
    final d = dt.day.toString().padLeft(2, '0');
    return '$y-$m-$d';
  }

  String _derivePeriodFromDate(DateTime dt) {
    final now = DateTime.now();
    final today = DateTime(now.year, now.month, now.day);
    final target = DateTime(dt.year, dt.month, dt.day);
    final diffDays = target.difference(today).inDays;

    if (diffDays <= 7) return 'asap';
    if (dt.year == now.year && dt.month == now.month) return 'this_month';
    if ((dt.year == now.year && dt.month == now.month + 1) ||
        (dt.year == now.year + 1 && now.month == 12 && dt.month == 1)) {
      return 'next_month';
    }
    return 'asap';
  }

  Future<void> _pickPreferredDate(BuildContext context) async {
    final now = DateTime.now();
    final initial = _preferredDate ?? now.add(const Duration(days: 3));
    final first = now;
    final last = now.add(const Duration(days: 365));

    final picked = await showDatePicker(
      context: context,
      initialDate: initial.isBefore(first) ? first : initial,
      firstDate: first,
      lastDate: last,
      locale: Localizations.localeOf(context),
      builder: (context, child) {
        return Theme(
          data: Theme.of(context).copyWith(
            colorScheme: Theme.of(context).colorScheme.copyWith(
              primary: const Color(0xFF0F5A47),
              onPrimary: Colors.white,
              secondary: const Color(0xFFC5A059),
            ),
          ),
          child: child!,
        );
      },
    );

    if (picked != null) {
      setState(() {
        _preferredDate = picked;
        _preferredPeriod = _derivePeriodFromDate(picked);
        _fieldErrors.remove('preferred_date');
      });
    }
  }

  // Step 4: Documents (Condition-aware slots)
  SelectedDocument? _docDeathCertificate;
  SelectedDocument? _docMedicalReport;
  SelectedDocument? _docBeneficiaryId;
  SelectedDocument? _docOther;

  // Step 5: Pledge
  bool _pledgeConfirmed = false;

  /// Active condition determined by mode and selection
  String get _activeCondition {
    if (_beneficiaryMode == 'existing') {
      return _selectedBeneficiary?.conditionType ?? 'deceased';
    }
    return _newCondition;
  }

  bool get _isDirty {
    return _selectedBeneficiaryId != null ||
        _newNameController.text.trim().isNotEmpty ||
        _proxyReasonController.text.trim().isNotEmpty ||
        _supplicationsController.text.trim().isNotEmpty ||
        _docDeathCertificate != null ||
        _docMedicalReport != null ||
        _docBeneficiaryId != null ||
        _docOther != null;
  }

  @override
  void initState() {
    super.initState();
    _service = RequesterService();
    _fetchExistingBeneficiaries();
  }

  @override
  void dispose() {
    _newNameController.dispose();
    _newCountryController.dispose();
    _newCityController.dispose();
    _proxyReasonController.dispose();
    _supplicationsController.dispose();
    super.dispose();
  }

  Future<void> _fetchExistingBeneficiaries() async {
    setState(() => _isLoadingBeneficiaries = true);
    try {
      final list = await _service.getBeneficiaries();
      if (mounted) {
        setState(() {
          _existingBeneficiaries = list;
          _isLoadingBeneficiaries = false;
          if (list.isEmpty) {
            _beneficiaryMode = 'new';
          } else if (_selectedBeneficiaryId == null && list.isNotEmpty) {
            _selectedBeneficiaryId = list.first.id;
            _selectedBeneficiary = list.first;
          }
        });
      }
    } catch (_) {
      if (mounted) {
        setState(() {
          _isLoadingBeneficiaries = false;
          _beneficiaryMode = 'new';
        });
      }
    }
  }

  Future<bool> _onWillPop() async {
    if (_isSuccess || !_isDirty) return true;

    final loc = AppLocalizations.of(context);
    final discard = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(loc.get('dialog_discard_draft_title')),
        content: Text(loc.get('dialog_discard_draft_message')),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(false),
            child: Text(loc.get('btn_continue_editing')),
          ),
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(true),
            style: TextButton.styleFrom(foregroundColor: Theme.of(context).colorScheme.error),
            child: Text(loc.get('btn_discard_draft')),
          ),
        ],
      ),
    );

    return discard ?? false;
  }

  // ---------------------------------------------------------------------------
  // STEP VALIDATION
  // ---------------------------------------------------------------------------

  bool _validateStep(int step) {
    final loc = AppLocalizations.of(context);
    setState(() {
      _generalError = null;
      _fieldErrors = {};
    });

    switch (step) {
      case 0: // Step 1: Beneficiary
        if (_beneficiaryMode == 'existing') {
          if (_selectedBeneficiaryId == null || _selectedBeneficiary == null) {
            setState(() {
              _fieldErrors['beneficiary_id'] = [loc.get('choose_beneficiary')];
            });
            return false;
          }
        } else {
          final name = _newNameController.text.trim();
          if (name.length < 3 || name.length > 120) {
            setState(() {
              _fieldErrors['beneficiary_name'] = [loc.get('err_beneficiary_name_length')];
            });
            return false;
          }
          final country = _newCountryController.text.trim();
          if (country.isEmpty || country.length > 80) {
            setState(() {
              _fieldErrors['beneficiary_country'] = [loc.get('err_validation_failed')];
            });
            return false;
          }
        }
        return true;

      case 1: // Step 2: Relationship & Reason
        final reason = _proxyReasonController.text.trim();
        if (reason.length < 10) {
          setState(() {
            _fieldErrors['proxy_reason'] = [loc.get('err_proxy_reason_length')];
          });
          return false;
        }
        return true;

      case 2: // Step 3: Preferred Date & Supplications
        if (_preferredDate == null) {
          setState(() {
            _fieldErrors['preferred_date'] = [loc.get('req_err_select_preferred_date')];
          });
          return false;
        }
        final now = DateTime.now();
        final today = DateTime(now.year, now.month, now.day);
        final selected = DateTime(_preferredDate!.year, _preferredDate!.month, _preferredDate!.day);
        if (selected.isBefore(today)) {
          setState(() {
            _fieldErrors['preferred_date'] = [loc.get('req_err_select_preferred_date')];
          });
          return false;
        }
        return true;

      case 3: // Step 4: Documents
        if (_activeCondition == 'deceased') {
          if (_docDeathCertificate == null) {
            setState(() {
              _generalError = loc.get('err_required_document_missing');
            });
            return false;
          }
        } else {
          if (_docMedicalReport == null) {
            setState(() {
              _generalError = loc.get('err_required_document_missing');
            });
            return false;
          }
        }
        return true;

      case 4: // Step 5: Review & Pledge
        if (!_pledgeConfirmed) {
          setState(() {
            _fieldErrors['pledge_single_beneficiary'] = [loc.get('pledge_agreement_text')];
          });
          return false;
        }
        return true;

      default:
        return true;
    }
  }

  void _nextStep() {
    if (_validateStep(_currentStep)) {
      if (_currentStep < 4) {
        setState(() => _currentStep++);
      } else {
        _submitRequest();
      }
    }
  }

  void _previousStep() {
    if (_currentStep > 0) {
      setState(() => _currentStep--);
    }
  }

  // ---------------------------------------------------------------------------
  // SUBMISSION
  // ---------------------------------------------------------------------------

  Future<void> _submitRequest() async {
    if (!_validateStep(4)) return;

    setState(() {
      _isSubmitting = true;
      _generalError = null;
      _fieldErrors = {};
    });

    final fields = <String, String>{
      'beneficiary_mode': _beneficiaryMode,
      'relationship_to_beneficiary': _relationship,
      'proxy_reason': _proxyReasonController.text.trim(),
      'preferred_period': _preferredPeriod,
      'pledge_single_beneficiary': '1',
    };
    if (_preferredDate != null) {
      fields['preferred_date'] = _formatYmd(_preferredDate!);
    }

    if (_beneficiaryMode == 'existing') {
      fields['beneficiary_id'] = _selectedBeneficiaryId.toString();
    } else {
      fields['beneficiary_name'] = _newNameController.text.trim();
      fields['beneficiary_condition'] = _newCondition;
      fields['beneficiary_country'] = _newCountryController.text.trim();
      final city = _newCityController.text.trim();
      if (city.isNotEmpty) {
        fields['beneficiary_city'] = city;
      }
    }

    final supp = _supplicationsController.text.trim();
    if (supp.isNotEmpty) {
      fields['special_supplications'] = supp;
    }

    // Assemble files
    final files = <MultipartFileEntry>[];

    if (_activeCondition == 'deceased') {
      if (_docDeathCertificate != null) {
        files.add(
          MultipartFileEntry(
            fieldName: 'doc_death_certificate',
            fileName: _docDeathCertificate!.fileName,
            mimeType: _docDeathCertificate!.mimeType,
            bytes: _docDeathCertificate!.bytes,
          ),
        );
      }
    } else {
      if (_docMedicalReport != null) {
        files.add(
          MultipartFileEntry(
            fieldName: 'doc_medical_report',
            fileName: _docMedicalReport!.fileName,
            mimeType: _docMedicalReport!.mimeType,
            bytes: _docMedicalReport!.bytes,
          ),
        );
      }
    }

    if (_docBeneficiaryId != null) {
      files.add(
        MultipartFileEntry(
          fieldName: 'doc_beneficiary_id',
          fileName: _docBeneficiaryId!.fileName,
          mimeType: _docBeneficiaryId!.mimeType,
          bytes: _docBeneficiaryId!.bytes,
        ),
      );
    }

    if (_docOther != null) {
      files.add(
        MultipartFileEntry(
          fieldName: 'doc_other',
          fileName: _docOther!.fileName,
          mimeType: _docOther!.mimeType,
          bytes: _docOther!.bytes,
        ),
      );
    }

    try {
      final res = await _service.createUmrahRequest(fields: fields, files: files);

      if (mounted) {
        setState(() {
          _isSubmitting = false;
          _isSuccess = true;
          _createdRequestId = (res['request_id'] as num?)?.toInt() ?? 0;
          _createdRequestNumber = (res['request_number'] as String?) ?? '';
        });
      }
    } on ValidationException catch (e) {
      if (mounted) {
        setState(() {
          _isSubmitting = false;
          _generalError = e.message;
          if (e.errors != null) {
            _fieldErrors = e.errors!.map(
              (key, value) => MapEntry(
                key,
                value is List ? value.map((v) => v.toString()).toList() : [value.toString()],
              ),
            );
          }
          // Navigate to first step with errors
          if (_fieldErrors.containsKey('beneficiary_id') ||
              _fieldErrors.containsKey('beneficiary_name') ||
              _fieldErrors.containsKey('beneficiary_condition') ||
              _fieldErrors.containsKey('beneficiary_country')) {
            _currentStep = 0;
          } else if (_fieldErrors.containsKey('relationship_to_beneficiary') ||
              _fieldErrors.containsKey('proxy_reason')) {
            _currentStep = 1;
          } else if (_fieldErrors.containsKey('preferred_period') ||
              _fieldErrors.containsKey('special_supplications')) {
            _currentStep = 2;
          } else if (_fieldErrors.containsKey('doc_death_certificate') ||
              _fieldErrors.containsKey('doc_medical_report')) {
            _currentStep = 3;
          }
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _isSubmitting = false;
          _generalError = e.toString();
        });
      }
    }
  }

  // ---------------------------------------------------------------------------
  // UI BUILDERS
  // ---------------------------------------------------------------------------

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;

    return PopScope(
      canPop: _isSuccess || !_isDirty,
      onPopInvokedWithResult: (didPop, _) async {
        if (didPop) return;
        final shouldPop = await _onWillPop();
        if (shouldPop && context.mounted) {
          Navigator.of(context).pop();
        }
      },
      child: Scaffold(
        appBar: AppBar(
          title: Text(loc.get('req_new_request')),
          centerTitle: true,
        ),
        body: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 640),
            child: _isSuccess
                ? _buildSuccessView(context, loc, colorScheme)
                : Column(
                    children: [
                      _buildStepperHeader(context, loc, colorScheme),
                      Expanded(
                        child: ListView(
                          padding: const EdgeInsets.all(20),
                          children: [
                            if (_generalError != null) ...[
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
                                        _generalError!,
                                        style: TextStyle(color: colorScheme.error, fontSize: 13),
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                              const SizedBox(height: 16),
                            ],
                            _buildCurrentStep(context, loc, colorScheme),
                          ],
                        ),
                      ),
                      _buildNavigationControls(context, loc, colorScheme),
                    ],
                  ),
          ),
        ),
      ),
    );
  }

  Widget _buildStepperHeader(BuildContext context, AppLocalizations loc, ColorScheme colorScheme) {
    final stepTitles = [
      loc.get('step_beneficiary'),
      loc.get('step_relationship'),
      loc.get('step_period'),
      loc.get('step_documents'),
      loc.get('step_review'),
    ];

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      decoration: BoxDecoration(
        color: colorScheme.surface,
        border: Border(bottom: BorderSide(color: colorScheme.outlineVariant, width: 1)),
      ),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: List.generate(5, (index) {
          final isPast = index < _currentStep;
          final isCurrent = index == _currentStep;

          return Expanded(
            child: Row(
              children: [
                Expanded(
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Container(
                        width: 28,
                        height: 28,
                        decoration: BoxDecoration(
                          shape: BoxShape.circle,
                          color: isCurrent
                              ? colorScheme.primary
                              : (isPast
                                  ? colorScheme.primary.withValues(alpha: 0.2)
                                  : colorScheme.outlineVariant.withValues(alpha: 0.4)),
                        ),
                        child: Center(
                          child: isPast
                              ? Icon(Icons.check, size: 16, color: colorScheme.primary)
                              : Text(
                                  '${index + 1}',
                                  style: TextStyle(
                                    fontSize: 12,
                                    fontWeight: FontWeight.bold,
                                    color: isCurrent
                                        ? colorScheme.onPrimary
                                        : colorScheme.onSurfaceVariant,
                                  ),
                                ),
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        stepTitles[index],
                        style: TextStyle(
                          fontSize: 10,
                          fontWeight: isCurrent ? FontWeight.bold : FontWeight.normal,
                          color: isCurrent ? colorScheme.primary : colorScheme.onSurfaceVariant,
                        ),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        textAlign: TextAlign.center,
                      ),
                    ],
                  ),
                ),
                if (index < 4)
                  Container(
                    width: 12,
                    height: 2,
                    color: isPast ? colorScheme.primary : colorScheme.outlineVariant,
                  ),
              ],
            ),
          );
        }),
      ),
    );
  }

  Widget _buildCurrentStep(BuildContext context, AppLocalizations loc, ColorScheme colorScheme) {
    switch (_currentStep) {
      case 0:
        return _buildStep1Beneficiary(context, loc, colorScheme);
      case 1:
        return _buildStep2Relationship(context, loc, colorScheme);
      case 2:
        return _buildStep3Period(context, loc, colorScheme);
      case 3:
        return _buildStep4Documents(context, loc, colorScheme);
      case 4:
        return _buildStep5Review(context, loc, colorScheme);
      default:
        return const SizedBox.shrink();
    }
  }

  // ---------------------------------------------------------------------------
  // STEP 1: BENEFICIARY
  // ---------------------------------------------------------------------------

  Widget _buildStep1Beneficiary(BuildContext context, AppLocalizations loc, ColorScheme colorScheme) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        // Mode Selector: Existing vs New
        Row(
          children: [
            Expanded(
              child: _buildChoiceCard(
                title: loc.get('mode_existing_beneficiary'),
                isSelected: _beneficiaryMode == 'existing',
                icon: Icons.people_outline,
                colorScheme: colorScheme,
                onTap: () {
                  setState(() {
                    _beneficiaryMode = 'existing';
                    if (_existingBeneficiaries.isNotEmpty && _selectedBeneficiaryId == null) {
                      _selectedBeneficiaryId = _existingBeneficiaries.first.id;
                      _selectedBeneficiary = _existingBeneficiaries.first;
                    }
                  });
                },
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: _buildChoiceCard(
                title: loc.get('mode_new_beneficiary'),
                isSelected: _beneficiaryMode == 'new',
                icon: Icons.person_add_alt_1_outlined,
                colorScheme: colorScheme,
                onTap: () {
                  setState(() => _beneficiaryMode = 'new');
                },
              ),
            ),
          ],
        ),
        const SizedBox(height: 20),

        if (_beneficiaryMode == 'existing') ...[
          if (_isLoadingBeneficiaries)
            const Center(child: Padding(padding: EdgeInsets.all(20), child: CircularProgressIndicator()))
          else if (_existingBeneficiaries.isEmpty) ...[
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: colorScheme.surface,
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: colorScheme.outlineVariant),
              ),
              child: Column(
                children: [
                  Text(
                    loc.get('beneficiaries_empty_title'),
                    style: const TextStyle(fontWeight: FontWeight.bold),
                  ),
                  const SizedBox(height: 6),
                  Text(
                    loc.get('beneficiaries_empty_sub'),
                    style: TextStyle(fontSize: 12, color: colorScheme.onSurfaceVariant),
                    textAlign: TextAlign.center,
                  ),
                  const SizedBox(height: 12),
                  ElevatedButton(
                    onPressed: () => setState(() => _beneficiaryMode = 'new'),
                    child: Text(loc.get('mode_new_beneficiary')),
                  ),
                ],
              ),
            ),
          ] else ...[
            Text(
              loc.get('choose_beneficiary'),
              style: TextStyle(fontWeight: FontWeight.bold, color: colorScheme.onSurface),
            ),
            const SizedBox(height: 8),
            ..._existingBeneficiaries.map((b) {
              final isSelected = _selectedBeneficiaryId == b.id;
              final condLabel = RequesterFormatters.formatCondition(b.conditionType, loc);
              return Padding(
                padding: const EdgeInsets.only(bottom: 8),
                child: InkWell(
                  onTap: () {
                    setState(() {
                      final oldCond = _activeCondition;
                      _selectedBeneficiaryId = b.id;
                      _selectedBeneficiary = b;
                      // If condition changed, reset required document
                      if (oldCond != b.conditionType) {
                        _resetConditionalDocument(b.conditionType);
                      }
                    });
                  },
                  borderRadius: BorderRadius.circular(12),
                  child: Container(
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: isSelected ? colorScheme.primary.withValues(alpha: 0.08) : colorScheme.surface,
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(
                        color: isSelected ? colorScheme.primary : colorScheme.outlineVariant,
                        width: isSelected ? 1.8 : 1,
                      ),
                    ),
                    child: Row(
                      children: [
                        Icon(
                          isSelected ? Icons.radio_button_checked : Icons.radio_button_off,
                          color: isSelected ? colorScheme.primary : colorScheme.onSurfaceVariant,
                          size: 20,
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                b.fullName,
                                style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14),
                              ),
                              const SizedBox(height: 2),
                              Text(
                                '$condLabel • ${b.country}${b.city != null ? ' (${b.city})' : ''}',
                                style: TextStyle(fontSize: 12, color: colorScheme.onSurfaceVariant),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              );
            }),
          ],
        ] else ...[
          // New Beneficiary Form
          Text(
            loc.get('label_full_name'),
            style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13),
          ),
          const SizedBox(height: 6),
          TextFormField(
            controller: _newNameController,
            decoration: InputDecoration(
              hintText: loc.get('label_full_name'),
              prefixIcon: const Icon(Icons.person_outline),
              border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
              errorText: _fieldErrors['beneficiary_name']?.first,
            ),
          ),
          const SizedBox(height: 16),

          Text(
            loc.get('label_condition'),
            style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13),
          ),
          const SizedBox(height: 8),
          Row(
            children: [
              Expanded(
                child: _buildChoiceCard(
                  title: loc.get('condition_deceased'),
                  isSelected: _newCondition == 'deceased',
                  icon: Icons.person_outline,
                  colorScheme: colorScheme,
                  onTap: () {
                    setState(() {
                      if (_newCondition != 'deceased') {
                        _newCondition = 'deceased';
                        _resetConditionalDocument('deceased');
                      }
                    });
                  },
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: _buildChoiceCard(
                  title: loc.get('condition_unable'),
                  isSelected: _newCondition == 'unable',
                  icon: Icons.accessible_forward_outlined,
                  colorScheme: colorScheme,
                  onTap: () {
                    setState(() {
                      if (_newCondition != 'unable') {
                        _newCondition = 'unable';
                        _resetConditionalDocument('unable');
                      }
                    });
                  },
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),

          Text(
            loc.get('label_country'),
            style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13),
          ),
          const SizedBox(height: 6),
          TextFormField(
            controller: _newCountryController,
            decoration: InputDecoration(
              hintText: loc.get('label_country'),
              prefixIcon: const Icon(Icons.public_outlined),
              border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
              errorText: _fieldErrors['beneficiary_country']?.first,
            ),
          ),
          const SizedBox(height: 16),

          Text(
            '${loc.get('label_city')} (${loc.get('badge_optional')})',
            style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13),
          ),
          const SizedBox(height: 6),
          TextFormField(
            controller: _newCityController,
            decoration: InputDecoration(
              hintText: loc.get('label_city'),
              prefixIcon: const Icon(Icons.location_city_outlined),
              border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
              errorText: _fieldErrors['beneficiary_city']?.first,
            ),
          ),
        ],
      ],
    );
  }

  // ---------------------------------------------------------------------------
  // STEP 2: RELATIONSHIP & REASON
  // ---------------------------------------------------------------------------

  Widget _buildStep2Relationship(BuildContext context, AppLocalizations loc, ColorScheme colorScheme) {
    const relationships = [
      'son_daughter',
      'parent',
      'brother_sister',
      'spouse',
      'relative',
      'agent',
    ];

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          loc.get('label_relationship'),
          style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14),
        ),
        const SizedBox(height: 8),
        Wrap(
          spacing: 8,
          runSpacing: 8,
          children: relationships.map((rel) {
            final isSelected = _relationship == rel;
            final label = RequesterFormatters.formatRelationship(rel, loc);
            return ChoiceChip(
              label: Text(label),
              selected: isSelected,
              onSelected: (_) => setState(() => _relationship = rel),
              selectedColor: colorScheme.primary,
              labelStyle: TextStyle(
                color: isSelected ? colorScheme.onPrimary : colorScheme.onSurface,
                fontWeight: isSelected ? FontWeight.bold : FontWeight.normal,
              ),
            );
          }).toList(),
        ),
        const SizedBox(height: 24),

        Text(
          loc.get('label_proxy_reason'),
          style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14),
        ),
        const SizedBox(height: 4),
        Text(
          '${loc.get('err_proxy_reason_length')} (Min 10 chars)',
          style: TextStyle(fontSize: 12, color: colorScheme.onSurfaceVariant),
        ),
        const SizedBox(height: 8),
        TextFormField(
          controller: _proxyReasonController,
          maxLines: 4,
          decoration: InputDecoration(
            hintText: loc.get('label_proxy_reason'),
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
            errorText: _fieldErrors['proxy_reason']?.first,
          ),
        ),
      ],
    );
  }

  // ---------------------------------------------------------------------------
  // STEP 3: PREFERRED PERIOD & SUPPLICATIONS
  // ---------------------------------------------------------------------------

  Widget _buildStep3Period(BuildContext context, AppLocalizations loc, ColorScheme colorScheme) {
    final hasDateError = _fieldErrors.containsKey('preferred_date');
    final dateErrorMsg = hasDateError ? _fieldErrors['preferred_date']?.first : null;
    final now = DateTime.now();

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        // Title & Required Badge
        Row(
          children: [
            Expanded(
              child: Text(
                loc.get('req_label_preferred_date'),
                style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 15),
              ),
            ),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
              decoration: BoxDecoration(
                color: const Color(0xFF0F5A47).withValues(alpha: 0.1),
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: const Color(0xFF0F5A47).withValues(alpha: 0.3)),
              ),
              child: Text(
                loc.get('badge_required'),
                style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: Color(0xFF0F5A47)),
              ),
            ),
          ],
        ),
        const SizedBox(height: 6),
        Text(
          loc.get('req_desc_preferred_date'),
          style: TextStyle(fontSize: 12, color: colorScheme.onSurfaceVariant, height: 1.4),
        ),
        const SizedBox(height: 14),

        // Date Picker Selection Tile
        InkWell(
          onTap: () => _pickPreferredDate(context),
          borderRadius: BorderRadius.circular(14),
          child: Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: colorScheme.surface,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(
                color: hasDateError
                    ? colorScheme.error
                    : (_preferredDate != null ? const Color(0xFF0F5A47) : colorScheme.outlineVariant),
                width: (_preferredDate != null || hasDateError) ? 1.8 : 1,
              ),
              boxShadow: [
                BoxShadow(
                  color: Colors.black.withValues(alpha: 0.03),
                  blurRadius: 8,
                  offset: const Offset(0, 2),
                ),
              ],
            ),
            child: Row(
              children: [
                Container(
                  width: 44,
                  height: 44,
                  decoration: BoxDecoration(
                    color: const Color(0xFF0F5A47).withValues(alpha: 0.08),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: const Icon(Icons.calendar_month_outlined, color: Color(0xFF0F5A47), size: 24),
                ),
                const SizedBox(width: 14),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        loc.get('req_label_preferred_date'),
                        style: TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.w500,
                          color: colorScheme.onSurfaceVariant,
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        _preferredDate != null
                            ? _formatYmd(_preferredDate!)
                            : loc.get('btn_choose_date'),
                        style: TextStyle(
                          fontSize: 15,
                          fontWeight: FontWeight.bold,
                          color: _preferredDate != null ? colorScheme.onSurface : colorScheme.onSurfaceVariant,
                        ),
                      ),
                    ],
                  ),
                ),
                const Icon(
                  Icons.arrow_drop_down_circle_outlined,
                  color: Color(0xFF0F5A47),
                  size: 22,
                ),
              ],
            ),
          ),
        ),

        if (hasDateError && dateErrorMsg != null) ...[
          const SizedBox(height: 6),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 4),
            child: Row(
              children: [
                Icon(Icons.error_outline, size: 14, color: colorScheme.error),
                const SizedBox(width: 4),
                Text(
                  dateErrorMsg,
                  style: TextStyle(fontSize: 12, color: colorScheme.error),
                ),
              ],
            ),
          ),
        ],

        const SizedBox(height: 14),

        // Quick Preset Shortcuts
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          child: Row(
            children: [
              _buildPresetChip(
                label: loc.get('req_quick_asap'),
                targetDate: now.add(const Duration(days: 2)),
                colorScheme: colorScheme,
              ),
              const SizedBox(width: 8),
              _buildPresetChip(
                label: loc.get('req_quick_within_week'),
                targetDate: now.add(const Duration(days: 7)),
                colorScheme: colorScheme,
              ),
              const SizedBox(width: 8),
              _buildPresetChip(
                label: loc.get('req_quick_within_month'),
                targetDate: now.add(const Duration(days: 30)),
                colorScheme: colorScheme,
              ),
            ],
          ),
        ),

        const SizedBox(height: 24),

        Text(
          '${loc.get('label_special_supplications')} (${loc.get('badge_optional')})',
          style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14),
        ),
        const SizedBox(height: 4),
        Text(
          'أدعية خاصة يدعو بها المؤدي للمستفيد أثناء المناسك (اختياري)',
          style: TextStyle(fontSize: 12, color: colorScheme.onSurfaceVariant),
        ),
        const SizedBox(height: 8),
        TextFormField(
          controller: _supplicationsController,
          maxLines: 4,
          decoration: InputDecoration(
            hintText: loc.get('label_special_supplications'),
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
          ),
        ),
      ],
    );
  }

  Widget _buildPresetChip({
    required String label,
    required DateTime targetDate,
    required ColorScheme colorScheme,
  }) {
    final isSelected = _preferredDate != null &&
        _preferredDate!.year == targetDate.year &&
        _preferredDate!.month == targetDate.month &&
        _preferredDate!.day == targetDate.day;

    return ActionChip(
      avatar: Icon(
        Icons.bolt_outlined,
        size: 16,
        color: isSelected ? Colors.white : const Color(0xFF0F5A47),
      ),
      label: Text(label),
      labelStyle: TextStyle(
        fontSize: 12,
        fontWeight: isSelected ? FontWeight.bold : FontWeight.w500,
        color: isSelected ? Colors.white : colorScheme.onSurface,
      ),
      backgroundColor: isSelected ? const Color(0xFF0F5A47) : colorScheme.surface,
      side: BorderSide(
        color: isSelected ? const Color(0xFF0F5A47) : colorScheme.outlineVariant,
      ),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
      onPressed: () {
        setState(() {
          _preferredDate = targetDate;
          _preferredPeriod = _derivePeriodFromDate(targetDate);
          _fieldErrors.remove('preferred_date');
        });
      },
    );
  }

  // ---------------------------------------------------------------------------
  // STEP 4: CONDITIONAL DOCUMENTS
  // ---------------------------------------------------------------------------

  Widget _buildStep4Documents(BuildContext context, AppLocalizations loc, ColorScheme colorScheme) {
    final isDeceased = _activeCondition == 'deceased';

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          loc.get('supporting_documents_title'),
          style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 15),
        ),
        const SizedBox(height: 4),
        Text(
          loc.isAr
              ? 'المستندات المؤيدة للحالة (حد أقصى 5 ميجابايت لكل مستند)'
              : (loc.isUr
                  ? 'حالت کی تائیدی دستاویزات (زیادہ سے زیادہ 5 ایم بی فی دستاویز)'
                  : (loc.isId
                      ? 'Dokumen pendukung kondisi (Maks. 5 MB per dokumen)'
                      : 'Supporting condition documents (Max 5 MB per document)')),
          style: TextStyle(fontSize: 12, color: colorScheme.onSurfaceVariant),
        ),
        const SizedBox(height: 16),

        // Conditional Required Document Slot
        if (isDeceased)
          _buildDocumentSlot(
            title: loc.get('doc_death_certificate'),
            isRequired: true,
            docType: 'death_certificate',
            selectedDoc: _docDeathCertificate,
            onSelect: (doc) => setState(() => _docDeathCertificate = doc),
            onRemove: () => setState(() => _docDeathCertificate = null),
            loc: loc,
            colorScheme: colorScheme,
          )
        else
          _buildDocumentSlot(
            title: loc.get('doc_medical_report'),
            isRequired: true,
            docType: 'medical_report',
            selectedDoc: _docMedicalReport,
            onSelect: (doc) => setState(() => _docMedicalReport = doc),
            onRemove: () => setState(() => _docMedicalReport = null),
            loc: loc,
            colorScheme: colorScheme,
          ),

        const SizedBox(height: 16),

        // Optional Beneficiary ID
        _buildDocumentSlot(
          title: loc.get('doc_beneficiary_id'),
          isRequired: false,
          docType: 'beneficiary_id',
          selectedDoc: _docBeneficiaryId,
          onSelect: (doc) => setState(() => _docBeneficiaryId = doc),
          onRemove: () => setState(() => _docBeneficiaryId = null),
          loc: loc,
          colorScheme: colorScheme,
        ),

        const SizedBox(height: 16),

        // Optional Other Document
        _buildDocumentSlot(
          title: loc.get('doc_other'),
          isRequired: false,
          docType: 'other',
          selectedDoc: _docOther,
          onSelect: (doc) => setState(() => _docOther = doc),
          onRemove: () => setState(() => _docOther = null),
          loc: loc,
          colorScheme: colorScheme,
        ),
      ],
    );
  }

  Widget _buildDocumentSlot({
    required String title,
    required bool isRequired,
    required String docType,
    required SelectedDocument? selectedDoc,
    required ValueChanged<SelectedDocument> onSelect,
    required VoidCallback onRemove,
    required AppLocalizations loc,
    required ColorScheme colorScheme,
  }) {
    final hasFile = selectedDoc != null;

    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: colorScheme.surface,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: hasFile ? colorScheme.primary : colorScheme.outlineVariant,
          width: hasFile ? 1.5 : 1,
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                title,
                style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                decoration: BoxDecoration(
                  color: isRequired
                      ? Colors.red.withValues(alpha: 0.1)
                      : colorScheme.outlineVariant.withValues(alpha: 0.3),
                  borderRadius: BorderRadius.circular(6),
                ),
                child: Text(
                  isRequired ? loc.get('badge_required') : loc.get('badge_optional'),
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w600,
                    color: isRequired ? Colors.red : colorScheme.onSurfaceVariant,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          if (hasFile) ...[
            Row(
              children: [
                const Icon(Icons.check_circle_outline, color: Colors.green, size: 20),
                const SizedBox(width: 8),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        selectedDoc.fileName,
                        style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                      Text(
                        selectedDoc.formattedSize,
                        style: TextStyle(fontSize: 11, color: colorScheme.onSurfaceVariant),
                      ),
                    ],
                  ),
                ),
                IconButton(
                  icon: const Icon(Icons.close, size: 18),
                  tooltip: loc.get('btn_remove_file'),
                  onPressed: onRemove,
                ),
              ],
            ),
          ] else ...[
            OutlinedButton.icon(
              onPressed: () async {
                final doc = await RequesterDocumentHelper.showDocumentSelectorDialog(
                  context: context,
                  docSlotTitle: title,
                  defaultDocType: docType,
                );
                if (doc != null) {
                  onSelect(doc);
                }
              },
              icon: const Icon(Icons.upload_file_outlined, size: 18),
              label: Text(loc.get('btn_choose_file')),
              style: OutlinedButton.styleFrom(
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
              ),
            ),
          ],
        ],
      ),
    );
  }

  // ---------------------------------------------------------------------------
  // STEP 5: REVIEW & PLEDGE
  // ---------------------------------------------------------------------------

  Widget _buildStep5Review(BuildContext context, AppLocalizations loc, ColorScheme colorScheme) {
    final bName = _beneficiaryMode == 'existing'
        ? (_selectedBeneficiary?.fullName ?? '')
        : _newNameController.text.trim();
    final condLabel = RequesterFormatters.formatCondition(_activeCondition, loc);
    final relLabel = RequesterFormatters.formatRelationship(_relationship, loc);
    final periodLabel = RequesterFormatters.formatPeriod(_preferredPeriod, loc);
    final country = _beneficiaryMode == 'existing'
        ? (_selectedBeneficiary?.country ?? '')
        : _newCountryController.text.trim();

    final docsCount = [
      _docDeathCertificate,
      _docMedicalReport,
      _docBeneficiaryId,
      _docOther,
    ].where((d) => d != null).length;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          loc.get('step_review_request'),
          style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
        ),
        const SizedBox(height: 12),

        // Summary Card
        Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: colorScheme.surface,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: colorScheme.outlineVariant),
          ),
          child: Column(
            children: [
              _buildReviewRow(loc.get('label_full_name'), bName),
              const Divider(height: 16),
              _buildReviewRow(loc.get('label_condition'), condLabel),
              const Divider(height: 16),
              _buildReviewRow(loc.get('label_country'), country),
              const Divider(height: 16),
              _buildReviewRow(loc.get('label_relationship'), relLabel),
              const Divider(height: 16),
              _buildReviewRow(
                loc.get('req_label_preferred_date'),
                _preferredDate != null ? _formatYmd(_preferredDate!) : periodLabel,
              ),
              const Divider(height: 16),
              _buildReviewRow(
                loc.get('supporting_documents_title'),
                '$docsCount ${loc.get('badge_required')}',
              ),
            ],
          ),
        ),
        const SizedBox(height: 20),

        // Pledge Card
        Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: colorScheme.primary.withValues(alpha: 0.05),
            borderRadius: BorderRadius.circular(12),
            border: Border.all(color: colorScheme.primary.withValues(alpha: 0.2)),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Icon(Icons.verified_user_outlined, color: colorScheme.primary, size: 20),
                  const SizedBox(width: 8),
                  Text(
                    loc.get('pledge_title'),
                    style: TextStyle(
                      fontWeight: FontWeight.bold,
                      fontSize: 14,
                      color: colorScheme.primary,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 10),
              CheckboxListTile(
                value: _pledgeConfirmed,
                contentPadding: EdgeInsets.zero,
                controlAffinity: ListTileControlAffinity.leading,
                title: Text(
                  loc.get('pledge_agreement_text'),
                  style: const TextStyle(fontSize: 13, height: 1.4),
                ),
                onChanged: (val) {
                  setState(() => _pledgeConfirmed = val ?? false);
                },
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildReviewRow(String label, String value) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Text(label, style: const TextStyle(fontSize: 13, color: Colors.grey)),
        Text(value, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.bold)),
      ],
    );
  }

  // ---------------------------------------------------------------------------
  // NAVIGATION CONTROLS
  // ---------------------------------------------------------------------------

  Widget _buildNavigationControls(BuildContext context, AppLocalizations loc, ColorScheme colorScheme) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: colorScheme.surface,
        border: Border(top: BorderSide(color: colorScheme.outlineVariant)),
      ),
      child: Row(
        children: [
          if (_currentStep > 0) ...[
            OutlinedButton(
              onPressed: _isSubmitting ? null : _previousStep,
              style: OutlinedButton.styleFrom(
                padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 14),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
              ),
              child: const Text('السابق / Back'),
            ),
            const SizedBox(width: 12),
          ],
          Expanded(
            child: ElevatedButton(
              onPressed: _isSubmitting ? null : _nextStep,
              style: ElevatedButton.styleFrom(
                backgroundColor: colorScheme.primary,
                foregroundColor: colorScheme.onPrimary,
                padding: const EdgeInsets.symmetric(vertical: 14),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
              ),
              child: _isSubmitting
                  ? Row(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        const SizedBox(
                          height: 18,
                          width: 18,
                          child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                        ),
                        const SizedBox(width: 10),
                        Text(loc.get('btn_submitting')),
                      ],
                    )
                  : Text(
                      _currentStep == 4 ? loc.get('btn_submit_request') : 'التالي / Next',
                      style: const TextStyle(fontSize: 15, fontWeight: FontWeight.bold),
                    ),
            ),
          ),
        ],
      ),
    );
  }

  // ---------------------------------------------------------------------------
  // SUCCESS VIEW
  // ---------------------------------------------------------------------------

  Widget _buildSuccessView(BuildContext context, AppLocalizations loc, ColorScheme colorScheme) {
    return Padding(
      padding: const EdgeInsets.all(24),
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Container(
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(
              shape: BoxShape.circle,
              color: Colors.green.withValues(alpha: 0.1),
            ),
            child: const Icon(Icons.check_circle_rounded, size: 72, color: Colors.green),
          ),
          const SizedBox(height: 24),
          Text(
            loc.get('request_created_success_title'),
            style: const TextStyle(fontSize: 20, fontWeight: FontWeight.bold),
            textAlign: TextAlign.center,
          ),
          const SizedBox(height: 10),
          Text(
            loc.get('request_created_success_subtitle'),
            style: TextStyle(fontSize: 14, color: colorScheme.onSurfaceVariant),
            textAlign: TextAlign.center,
          ),
          const SizedBox(height: 20),
          if (_createdRequestNumber.isNotEmpty)
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
              decoration: BoxDecoration(
                color: colorScheme.primary.withValues(alpha: 0.1),
                borderRadius: BorderRadius.circular(8),
              ),
              child: Text(
                '${loc.get('label_request_number')}: $_createdRequestNumber',
                style: TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.bold,
                  color: colorScheme.primary,
                ),
              ),
            ),
          const SizedBox(height: 36),

          // Action 1: View Request Details
          SizedBox(
            width: double.infinity,
            child: ElevatedButton.icon(
              onPressed: () {
                Navigator.of(context).pushReplacement(
                  MaterialPageRoute(
                    builder: (_) => RequesterRequestDetailsScreen(requestId: _createdRequestId),
                  ),
                );
              },
              icon: const Icon(Icons.receipt_long_outlined),
              label: Text(loc.get('btn_view_request')),
              style: ElevatedButton.styleFrom(
                backgroundColor: colorScheme.primary,
                foregroundColor: colorScheme.onPrimary,
                padding: const EdgeInsets.symmetric(vertical: 14),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
              ),
            ),
          ),
          const SizedBox(height: 12),

          // Action 2: Go to My Requests
          SizedBox(
            width: double.infinity,
            child: OutlinedButton(
              onPressed: () => Navigator.of(context).pop(true),
              style: OutlinedButton.styleFrom(
                padding: const EdgeInsets.symmetric(vertical: 14),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
              ),
              child: Text(loc.get('btn_goto_my_requests')),
            ),
          ),
        ],
      ),
    );
  }

  // ---------------------------------------------------------------------------
  // HELPER WIDGETS
  // ---------------------------------------------------------------------------

  Widget _buildChoiceCard({
    required String title,
    required bool isSelected,
    required IconData icon,
    required ColorScheme colorScheme,
    required VoidCallback onTap,
  }) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(12),
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 14, horizontal: 10),
        decoration: BoxDecoration(
          color: isSelected ? colorScheme.primary.withValues(alpha: 0.08) : colorScheme.surface,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(
            color: isSelected ? colorScheme.primary : colorScheme.outlineVariant,
            width: isSelected ? 2 : 1,
          ),
        ),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(
              icon,
              size: 18,
              color: isSelected ? colorScheme.primary : colorScheme.onSurfaceVariant,
            ),
            const SizedBox(width: 8),
            Flexible(
              child: Text(
                title,
                style: TextStyle(
                  fontSize: 13,
                  fontWeight: isSelected ? FontWeight.bold : FontWeight.w500,
                  color: isSelected ? colorScheme.primary : colorScheme.onSurface,
                ),
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
            ),
          ],
        ),
      ),
    );
  }

  void _resetConditionalDocument(String newCondition) {
    if (newCondition == 'deceased') {
      _docMedicalReport = null;
    } else {
      _docDeathCertificate = null;
    }
  }
}
