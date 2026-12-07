import 'package:flutter/material.dart';
import '../../../app/theme/app_theme.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../core/widgets/inaba_app_bar.dart';
import '../../../app/router/app_router.dart';

class ResetPasswordScreen extends StatefulWidget {
  const ResetPasswordScreen({super.key});

  @override
  State<ResetPasswordScreen> createState() => _ResetPasswordScreenState();
}

class _ResetPasswordScreenState extends State<ResetPasswordScreen> {
  final _formKey = GlobalKey<FormState>();
  final _tokenCtrl = TextEditingController();
  final _passwordCtrl = TextEditingController();
  final _passwordConfirmCtrl = TextEditingController();
  bool _obscurePassword = true;

  @override
  void dispose() {
    _tokenCtrl.dispose();
    _passwordCtrl.dispose();
    _passwordConfirmCtrl.dispose();
    super.dispose();
  }

  void _handleSubmit() {
    final loc = AppLocalizations.of(context);
    if (!_formKey.currentState!.validate()) return;

    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Row(
          children: [
            const Icon(Icons.info_outline, color: AppTheme.primary),
            const SizedBox(width: 8),
            Text(loc.get('auth_reset_title')),
          ],
        ),
        content: Text(
          loc.get('auth_reset_notice'),
          style: const TextStyle(fontSize: 13, height: 1.5),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(),
            child: Text(loc.get('btn_close')),
          ),
          ElevatedButton(
            onPressed: () {
              Navigator.of(ctx).pop();
              Navigator.of(context).pushReplacementNamed(AppRoutes.login);
            },
            child: Text(loc.get('nav_login')),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);

    return Scaffold(
      appBar: InabaAppBar(
        title: loc.get('auth_reset_title'),
        showBack: true,
      ),
      body: Center(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20.0),
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 420),
            child: Card(
              child: Padding(
                padding: const EdgeInsets.all(24.0),
                child: Form(
                  key: _formKey,
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Center(
                        child: Container(
                          padding: const EdgeInsets.all(12),
                          decoration: const BoxDecoration(
                            color: AppTheme.primarySubtle,
                            shape: BoxShape.circle,
                          ),
                          child: const Icon(
                            Icons.key_outlined,
                            size: 36,
                            color: AppTheme.primary,
                          ),
                        ),
                      ),
                      const SizedBox(height: 16),
                      Text(
                        loc.get('auth_reset_title'),
                        textAlign: TextAlign.center,
                        style: const TextStyle(
                          fontSize: 18,
                          fontWeight: FontWeight.bold,
                          color: AppTheme.primary,
                        ),
                      ),
                      const SizedBox(height: 6),
                      Text(
                        loc.get('auth_reset_subtitle'),
                        textAlign: TextAlign.center,
                        style: const TextStyle(fontSize: 12, color: AppTheme.textMuted),
                      ),
                      const SizedBox(height: 16),

                      // Informational status banner
                      Container(
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color: AppTheme.primaryLight,
                          borderRadius: BorderRadius.circular(8),
                          border: Border.all(color: AppTheme.primary.withValues(alpha: 0.2)),
                        ),
                        child: Text(
                          loc.get('auth_reset_notice'),
                          style: const TextStyle(
                            fontSize: 12,
                            color: AppTheme.primaryDark,
                            height: 1.4,
                          ),
                        ),
                      ),
                      const SizedBox(height: 20),

                      TextFormField(
                        controller: _tokenCtrl,
                        decoration: InputDecoration(
                          labelText: loc.isAr ? 'رمز الاستعادة (Token)' : 'Recovery Token',
                          prefixIcon: const Icon(Icons.confirmation_number_outlined, color: AppTheme.primary),
                        ),
                        validator: (v) => (v == null || v.trim().isEmpty) ? loc.get('auth_error_required') : null,
                      ),
                      const SizedBox(height: 14),

                      TextFormField(
                        controller: _passwordCtrl,
                        obscureText: _obscurePassword,
                        decoration: InputDecoration(
                          labelText: loc.get('auth_new_password_label'),
                          prefixIcon: const Icon(Icons.lock_outline, color: AppTheme.primary),
                          suffixIcon: IconButton(
                            icon: Icon(_obscurePassword ? Icons.visibility_outlined : Icons.visibility_off_outlined),
                            onPressed: () => setState(() => _obscurePassword = !_obscurePassword),
                          ),
                        ),
                        validator: (v) => (v == null || v.length < 8) ? (loc.isAr ? '8 خانات على الأقل' : 'At least 8 chars') : null,
                      ),
                      const SizedBox(height: 14),

                      TextFormField(
                        controller: _passwordConfirmCtrl,
                        obscureText: _obscurePassword,
                        decoration: InputDecoration(
                          labelText: loc.get('auth_password_confirm_label'),
                          prefixIcon: const Icon(Icons.lock_reset, color: AppTheme.primary),
                        ),
                        validator: (v) => (v != _passwordCtrl.text) ? (loc.isAr ? 'كلمتا المرور غير متطابقتين' : 'Passwords do not match') : null,
                      ),
                      const SizedBox(height: 24),

                      ElevatedButton(
                        onPressed: _handleSubmit,
                        child: Text(loc.get('auth_reset_btn')),
                      ),
                      const SizedBox(height: 14),

                      TextButton(
                        onPressed: () => Navigator.of(context).pushReplacementNamed(AppRoutes.login),
                        child: Text(
                          loc.get('auth_back_to_login'),
                          style: const TextStyle(color: AppTheme.primary, fontWeight: FontWeight.bold),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}
