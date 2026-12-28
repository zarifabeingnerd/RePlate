import 'package:flutter/services.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../core/api.dart';
import '../../core/theme.dart';
import '../../widgets/common.dart';
import '../../widgets/forms.dart';
import 'intro.dart';

class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key, this.role});

  final String? role;

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _form = GlobalKey<FormState>();
  final _email = TextEditingController();
  final _password = TextEditingController();
  Map<String, String> _errors = {};

  @override
  void dispose() {
    _email.dispose();
    _password.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_form.currentState!.validate()) return;
    setState(() => _errors = {});
    // On success the router moves to the right home screen by itself.
    await guard(context, () => context.session.login(_email.text.trim(), _password.text), onError: (e) => setState(() => _errors = e.fields));
    TextInput.finishAutofillContext();
  }

  @override
  Widget build(BuildContext context) {
    final role = widget.role == null ? null : RoleKind.of(widget.role);
    return RpPage(
      title: '',
      fallback: '/welcome',
      children: [
        Text('Welcome back!', style: Rp.serif(26, color: Rp.greenDark)),
        const SizedBox(height: 4),
        Text(
          context.session.expired
              ? 'Your session ended. Log in again to continue.'
              : (role == null ? 'Log in to your account.' : 'Log in to your ${role.title.toLowerCase()} account.'),
          style: Rp.small,
        ),
        const SizedBox(height: 24),
        Form(
          key: _form,
          child: AutofillGroup(
            child: Column(
              children: [
                RpField(
                  'Email address',
                  _email,
                  grey: true,
                  required: true,
                  hint: 'you@example.com',
                  keyboard: TextInputType.emailAddress,
                  autofill: const [AutofillHints.email],
                  action: TextInputAction.next,
                  error: _errors['email'],
                ),
                RpField(
                  'Password',
                  _password,
                  grey: true,
                  required: true,
                  secret: true,
                  autofill: const [AutofillHints.password],
                  action: TextInputAction.done,
                  onSubmitted: _submit,
                  error: _errors['password'],
                ),
              ],
            ),
          ),
        ),
        Align(
          alignment: Alignment.centerRight,
          child: TextButton(
            onPressed: () => context.push('/forgot'),
            style: TextButton.styleFrom(foregroundColor: Rp.greenDark),
            child: const Text('Forgot password?'),
          ),
        ),
        const SizedBox(height: 14),
        RpButton('Log in', onPressed: _submit),
        const SizedBox(height: 10),
        Center(
          child: TextButton(
            onPressed: () => context.push(role == null ? '/roles' : '/register?as=${role.key}'),
            style: TextButton.styleFrom(foregroundColor: Rp.greenDark),
            child: const Text('New here? Create an account'),
          ),
        ),
      ],
    );
  }
}

class ForgotScreen extends StatefulWidget {
  const ForgotScreen({super.key});

  @override
  State<ForgotScreen> createState() => _ForgotScreenState();
}

class _ForgotScreenState extends State<ForgotScreen> {
  final _form = GlobalKey<FormState>();
  final _email = TextEditingController();
  String? _sent;
  String? _error;

  @override
  void dispose() {
    _email.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_form.currentState!.validate()) return;
    setState(() => _error = null);
    final Json? r = await guard(
      context,
      () => context.api.post('/auth/forgot-password', {'email': _email.text.trim()}),
      onError: (e) => setState(() => _error = e.fields['email']),
    );
    if (r != null && mounted) setState(() => _sent = r['message']);
  }

  @override
  Widget build(BuildContext context) => RpPage(
    title: 'Reset password',
    fallback: '/login',
    children: [
      if (_sent != null) ...[
        Notice('$_sent Open the link in the email to choose a new password.', icon: Icons.mark_email_read_outlined),
        RpButton('Back to log in', onPressed: () => context.canPop() ? context.pop() : context.go('/login')),
      ] else ...[
        const Text('Enter your account email. We will send a link to choose a new password.'),
        const SizedBox(height: 18),
        Form(
          key: _form,
          child: RpField('Email address', _email, grey: true, required: true, keyboard: TextInputType.emailAddress, error: _error, onSubmitted: _submit),
        ),
        RpButton('Send reset link', onPressed: _submit),
      ],
    ],
  );
}
