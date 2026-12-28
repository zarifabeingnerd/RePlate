import 'package:latlong2/latlong.dart';
import 'package:material_ui/material_ui.dart';

import '../../core/theme.dart';
import '../../widgets/common.dart';
import '../../widgets/forms.dart';
import '../../widgets/map_view.dart';
import 'intro.dart';

/// Registration for all roles. The document upload follows on the next screen,
/// because the server stores documents only for signed-in accounts.
class RegisterScreen extends StatefulWidget {
  const RegisterScreen({super.key, required this.kind});

  /// donor, supershop, rider or recipient.
  final String kind;

  @override
  State<RegisterScreen> createState() => _RegisterScreenState();
}

class _RegisterScreenState extends State<RegisterScreen> {
  final _form = GlobalKey<FormState>();
  final _c = {
    for (final k in [
      'name',
      'email',
      'phone',
      'password',
      'password_confirmation',
      'organization_name',
      'registration_number',
      'address',
      'daily_capacity',
      'people_served',
    ])
      k: TextEditingController(),
  };
  String? _type;
  String? _vehicle;
  bool _selfPickup = true;
  LatLng? _at;
  Map<String, String> _errors = {};

  bool get _supershop => widget.kind == 'supershop';
  String get _role => _supershop ? 'donor' : widget.kind;

  @override
  void initState() {
    super.initState();
    if (_supershop) _type = 'grocery';
  }

  @override
  void dispose() {
    for (final c in _c.values) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _submit() async {
    setState(() => _errors = {});
    final ok = _form.currentState!.validate();
    if (_at == null) setState(() => _errors = {'latitude': 'Place the pin so we can match you with people nearby.'});
    if (!ok || _at == null) {
      toast(context, 'Some fields still need your attention.', error: true);
      return;
    }
    String? v(String k) => _c[k]!.text.trim().isEmpty ? null : _c[k]!.text.trim();
    final needsOrg = _type != null && context.session.meta.needsOrganization(_type!);
    await guard(
      context,
      () => context.session.register({
        'role': _role,
        'name': v('name'),
        'email': v('email')?.toLowerCase(),
        'phone': v('phone')?.replaceAll(RegExp(r'[\s-]'), ''),
        'password': _c['password']!.text,
        'password_confirmation': _c['password_confirmation']!.text,
        'address': v('address'),
        'latitude': _at!.latitude,
        'longitude': _at!.longitude,
        if (_role != 'rider') 'org_type': _type,
        if (needsOrg) 'organization_name': v('organization_name'),
        if (needsOrg) 'registration_number': v('registration_number'),
        if (_role == 'recipient') ...{
          'daily_capacity': v('daily_capacity'),
          'people_served': v('people_served') ?? v('daily_capacity'),
          'can_self_pickup': _selfPickup,
        },
        if (_role == 'rider') 'vehicle_type': _vehicle,
      }),
      onError: (e) => setState(() => _errors = e.fields),
    );
  }

  @override
  Widget build(BuildContext context) {
    final meta = context.session.meta;
    final types = meta.options(_role == 'recipient' ? 'recipient_types' : 'donor_types');
    final needsOrg = _type != null && meta.needsOrganization(_type!);
    return RpPage(
      title: 'Create account',
      fallback: '/roles',
      children: [
        Text(RoleKind.of(widget.kind).title, style: Rp.strong.copyWith(color: Rp.greenDark)),
        const SizedBox(height: 14),
        Form(
          key: _form,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              if (_role != 'rider' && !_supershop)
                RpSelect<String>(
                  'You are registering as',
                  value: _type,
                  options: types,
                  grey: true,
                  error: _errors['org_type'],
                  onChanged: (v) => setState(() => _type = v),
                ),
              if (needsOrg) ...[
                RpField(
                  _supershop ? 'Store name' : 'Organization name',
                  _c['organization_name']!,
                  grey: true,
                  required: true,
                  error: _errors['organization_name'],
                ),
                RpField('Registration number (optional)', _c['registration_number']!, grey: true, error: _errors['registration_number']),
              ],
              RpField(
                needsOrg ? 'Contact person' : 'Full name',
                _c['name']!,
                grey: true,
                required: true,
                autofill: const [AutofillHints.name],
                error: _errors['name'],
              ),
              RpField(
                'Phone number',
                _c['phone']!,
                grey: true,
                required: true,
                hint: '+8801XXXXXXXXX',
                keyboard: TextInputType.phone,
                autofill: const [AutofillHints.telephoneNumber],
                error: _errors['phone'],
              ),
              RpField(
                'Email address',
                _c['email']!,
                grey: true,
                required: true,
                keyboard: TextInputType.emailAddress,
                autofill: const [AutofillHints.email],
                error: _errors['email'],
              ),
              RpField(
                'Password',
                _c['password']!,
                grey: true,
                required: true,
                secret: true,
                help: 'At least 8 characters.',
                autofill: const [AutofillHints.newPassword],
                error: _errors['password'],
              ),
              RpField('Repeat password', _c['password_confirmation']!, grey: true, required: true, secret: true),
              if (_role == 'recipient') ...[
                RpField(
                  'Meals you can use per day',
                  _c['daily_capacity']!,
                  grey: true,
                  required: true,
                  digitsOnly: true,
                  help: 'We never send more than this, so food is not wasted twice.',
                  error: _errors['daily_capacity'],
                ),
                RpField('People you serve (optional)', _c['people_served']!, grey: true, digitsOnly: true, error: _errors['people_served']),
                SwitchBox(
                  'We can collect food ourselves',
                  hint: 'If not, a volunteer brings it.',
                  value: _selfPickup,
                  onChanged: (v) => setState(() => _selfPickup = v),
                ),
              ],
              if (_role == 'rider')
                RpSelect<String>(
                  'How you travel',
                  value: _vehicle,
                  options: meta.options('vehicles'),
                  grey: true,
                  error: _errors['vehicle_type'],
                  onChanged: (v) => setState(() => _vehicle = v),
                ),
              RpField('Address', _c['address']!, grey: true, required: true, hint: 'Road, area, city', error: _errors['address']),
              LocationPicker(
                value: _at,
                fallback: LatLng(meta.defaultLat, meta.defaultLng),
                error: _errors['latitude'],
                onChanged: (v) => setState(() => _at = v),
              ),
            ],
          ),
        ),
        const SizedBox(height: 4),
        RpButton('Register', onPressed: _submit),
      ],
    );
  }
}
