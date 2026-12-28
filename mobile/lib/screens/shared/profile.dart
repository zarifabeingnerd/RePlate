import 'package:go_router/go_router.dart';
import 'package:latlong2/latlong.dart';
import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../../core/api.dart';
import '../../core/format.dart';
import '../../core/models.dart';
import '../../core/session.dart';
import '../../core/theme.dart';
import '../../widgets/cards.dart';
import '../../widgets/common.dart';
import '../../widgets/forms.dart';
import '../../widgets/map_view.dart';

class ProfileScreen extends StatelessWidget {
  const ProfileScreen({super.key});

  /// Four numbers for this role, taken from the role's own statistics.
  Future<(List<(String, String)>, List<Json>)> _load(BuildContext context) async {
    final session = context.session;
    final api = session.api;
    final u = session.user;
    final rating = u.rating == null ? 'New' : '${u.rating} ★';
    final badges = u.isDonor || u.isRider ? ((await api.get('/badges'))['data'] as List).cast<Json>() : <Json>[];
    switch (u.role) {
      case 'donor':
        final s = (await api.get('/donor/home'))['data']['stats'];
        return ([(count(s['meals']), 'Meals saved'), (count(s['donations']), 'Donations'), ('${s['co2']} kg', 'CO₂e avoided'), (rating, 'Rating')], badges);
      case 'recipient':
        final s = (await api.get('/recipient/home'))['data']['stats'];
        return ([(count(s['meals']), 'Meals received'), (count(s['donations']), 'Donations'), ('${s['kg']} kg', 'Food rescued'), (rating, 'Rating')], badges);
      case 'rider':
        final s = (await api.get('/rider/home'))['data']['stats'];
        return (
          [(count(s['deliveries']), 'Deliveries'), (count(s['meals']), 'Meals delivered'), ('${s['km']} km', 'Travelled'), (count(s['points']), 'Points')],
          badges,
        );
      default:
        return (<(String, String)>[], badges);
    }
  }

  @override
  Widget build(BuildContext context) {
    final u = context.select<Session, AppUser?>((s) => s.userOrNull);
    if (u == null) return const Scaffold();
    final org = u.organization;
    return RpPage(
      title: 'Profile',
      back: false,
      trailing: const Bell(),
      onRefresh: () => context.session.refreshUser(),
      children: [
        Center(
          child: Container(
            width: 84,
            height: 84,
            decoration: BoxDecoration(
              color: Colors.white,
              shape: BoxShape.circle,
              border: Border.all(color: Rp.line),
            ),
            child: Icon(u.isRider ? Icons.pedal_bike_outlined : (org != null ? Icons.storefront_outlined : Icons.person_outline), size: 38, color: Rp.brown),
          ),
        ),
        const SizedBox(height: 10),
        Text(
          u.displayName,
          textAlign: TextAlign.center,
          style: Rp.serif(22, color: Rp.greenDark),
        ),
        const SizedBox(height: 8),
        Wrap(
          alignment: WrapAlignment.center,
          spacing: 8,
          children: [
            Pill(u.isSupershop ? 'Supershop' : u.roleLabel, bg: Rp.amber, fg: Rp.brown),
            const Pill('Verified', bg: Rp.mint, fg: Rp.greenDark, icon: Icons.verified_outlined),
          ],
        ),
        const SizedBox(height: 18),
        Loader<(List<(String, String)>, List<Json>)>(
          key: ValueKey(u.id),
          load: () => _load(context),
          builder: (context, d, _) => Column(
            children: [
              if (d.$1.isNotEmpty)
                RpCard(
                  color: Colors.white,
                  border: Rp.lineSoft,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text('Your RePlate impact', style: Rp.strong),
                      const SizedBox(height: 10),
                      Pair(_Mini(d.$1[0], Rp.greenDark), _Mini(d.$1[1], const Color(0xFF9A5F06))),
                      const SizedBox(height: 10),
                      Pair(_Mini(d.$1[2], Rp.greenDark), _Mini(d.$1[3], const Color(0xFF9A5F06))),
                    ],
                  ),
                ),
              if (d.$2.isNotEmpty) _Badges(d.$2),
            ],
          ),
        ),
        RpCard(
          color: Colors.white,
          border: Rp.lineSoft,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(org == null ? 'Your details' : 'Organization details', style: Rp.strong),
              const SizedBox(height: 6),
              if (org != null) ...[
                KeyValue('Name', org['name']),
                KeyValue('Type', org['type_label']),
                KeyValue('Registration no.', org['registration_number']),
                KeyValue('Contact', u.name),
              ] else
                KeyValue('Name', u.name),
              KeyValue('Phone', u.phone),
              KeyValue('Email', u.email),
              KeyValue('Address', u.address),
              if (u.recipient != null) ...[
                KeyValue('Meals per day', '${u.recipient!['daily_capacity']}'),
                KeyValue('People served', '${u.recipient!['people_served']}'),
                KeyValue('Collection', u.recipient!['can_self_pickup'] == true ? 'Can collect' : 'Needs delivery'),
              ],
              if (u.rider != null) ...[
                KeyValue('Vehicle', context.session.meta.options('vehicles')[u.rider!['vehicle_type']]),
                KeyValue('Range', '${u.rider!['service_radius_km']} km'),
              ],
              if (u.joinedAt != null) KeyValue('Joined', dateOnly(u.joinedAt!)),
            ],
          ),
        ),
        LinkCard(Icons.edit_outlined, 'Edit details', onTap: () => context.push('/profile/edit')),
        LinkCard(Icons.lock_outline, 'Password and account', onTap: () => context.push('/profile/password')),
        if (!u.isAdmin) LinkCard(Icons.flag_outlined, 'My reports', onTap: () => context.push('/reports')),
        const SizedBox(height: 4),
        RpButton('Log out', style: BtnStyle.danger, onPressed: () => context.session.logout()),
      ],
    );
  }
}

class _Mini extends StatelessWidget {
  const _Mini(this.stat, this.color);

  final (String, String) stat;
  final Color color;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.all(10),
    decoration: BoxDecoration(color: Rp.cream, borderRadius: BorderRadius.circular(10)),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          stat.$1,
          style: TextStyle(fontSize: 18, fontWeight: FontWeight.w700, color: color),
        ),
        Text(stat.$2, style: Rp.small),
      ],
    ),
  );
}

class _Badges extends StatelessWidget {
  const _Badges(this.badges);

  final List<Json> badges;

  @override
  Widget build(BuildContext context) => RpCard(
    color: Colors.white,
    border: Rp.lineSoft,
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const Text('Badges', style: Rp.strong),
        for (final b in badges)
          Padding(
            padding: const EdgeInsets.only(top: 12),
            child: Row(
              children: [
                Icon(Icons.emoji_events_rounded, color: b['earned'] == true ? Rp.amberDeep : Rp.lineSoft),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(b['name'], style: const TextStyle(fontWeight: FontWeight.w600)),
                      Text(b['description'], style: Rp.small),
                      if (b['earned'] != true) ...[
                        const SizedBox(height: 5),
                        LinearProgressIndicator(
                          value: (b['percent'] as num) / 100,
                          color: Rp.green,
                          backgroundColor: Rp.sage,
                          minHeight: 6,
                          borderRadius: BorderRadius.circular(4),
                          semanticsLabel: 'Progress',
                        ),
                      ],
                    ],
                  ),
                ),
                if (b['earned'] == true)
                  const Padding(
                    padding: EdgeInsets.only(left: 8),
                    child: Pill('Earned', bg: Rp.mint, fg: Rp.greenDark),
                  ),
              ],
            ),
          ),
      ],
    ),
  );
}

class EditProfileScreen extends StatefulWidget {
  const EditProfileScreen({super.key});

  @override
  State<EditProfileScreen> createState() => _EditProfileScreenState();
}

class _EditProfileScreenState extends State<EditProfileScreen> {
  final _form = GlobalKey<FormState>();
  late final AppUser _u = context.session.user;
  late final _c = {
    'name': TextEditingController(text: _u.name),
    'email': TextEditingController(text: _u.email),
    'phone': TextEditingController(text: _u.phone),
    'address': TextEditingController(text: _u.address),
    'organization_name': TextEditingController(text: _u.organization?['name']),
    'registration_number': TextEditingController(text: _u.organization?['registration_number']),
    'description': TextEditingController(text: _u.organization?['description']),
    'daily_capacity': TextEditingController(text: '${_u.recipient?['daily_capacity'] ?? ''}'),
    'people_served': TextEditingController(text: '${_u.recipient?['people_served'] ?? ''}'),
    'service_radius_km': TextEditingController(text: '${_u.rider?['service_radius_km'] ?? ''}'),
  };
  late LatLng? _at = _u.lat == null ? null : LatLng(_u.lat!, _u.lng!);
  late bool _sms = _u.notifySms;
  late bool _collect = _u.recipient?['can_self_pickup'] == true;
  late String? _vehicle = _u.rider?['vehicle_type'];
  late final Set<int> _preferred = {...(_u.recipient?['preferred_category_ids'] as List? ?? const []).cast<int>()};
  Map<String, String> _errors = {};

  @override
  void dispose() {
    for (final c in _c.values) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _save() async {
    if (!_form.currentState!.validate()) return;
    setState(() => _errors = {});
    String? v(String k) => _c[k]!.text.trim().isEmpty ? null : _c[k]!.text.trim();
    final session = context.session;
    final r = await guard(context, () async {
      Json last = await session.api.patch('/profile', {
        'name': v('name'),
        'email': v('email')?.toLowerCase(),
        'phone': v('phone'),
        'address': v('address'),
        'latitude': _at?.latitude,
        'longitude': _at?.longitude,
        'notify_sms': _sms,
      });
      if (_u.organization != null || _u.isRecipient || _u.isRider) {
        last = await session.api.patch('/profile/settings', {
          if (_u.organization != null) ...{
            'organization_name': v('organization_name'),
            'registration_number': v('registration_number'),
            'description': v('description'),
          },
          if (_u.isRecipient) ...{
            'daily_capacity': v('daily_capacity'),
            'people_served': v('people_served'),
            'can_self_pickup': _collect,
            'preferred_category_ids': _preferred.toList(),
          },
          if (_u.isRider) ...{'vehicle_type': _vehicle, 'service_radius_km': v('service_radius_km')},
        });
      }
      return last;
    }, onError: (e) => setState(() => _errors = e.fields));
    if (r == null || !mounted) return;
    session.setUser(r['data']);
    toast(context, 'Details saved.');
    context.canPop() ? context.pop() : context.go('/profile');
  }

  @override
  Widget build(BuildContext context) {
    final meta = context.session.meta;
    return RpPage(
      title: 'Edit details',
      fallback: '/profile',
      children: [
        Form(
          key: _form,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              if (_u.organization != null) ...[
                RpField('Organization name', _c['organization_name']!, required: true, error: _errors['organization_name']),
                RpField('Registration number', _c['registration_number']!, error: _errors['registration_number']),
                RpField('About', _c['description']!, lines: 3, error: _errors['description'], maxLength: 2000),
              ],
              RpField(_u.organization == null ? 'Full name' : 'Contact person', _c['name']!, required: true, error: _errors['name']),
              RpField('Phone number', _c['phone']!, required: true, keyboard: TextInputType.phone, error: _errors['phone']),
              RpField('Email address', _c['email']!, required: true, keyboard: TextInputType.emailAddress, error: _errors['email']),
              RpField('Address', _c['address']!, error: _errors['address']),
              LocationPicker(
                value: _at,
                fallback: LatLng(meta.defaultLat, meta.defaultLng),
                onChanged: (v) => setState(() => _at = v),
                error: _errors['latitude'],
              ),
              if (_u.isRecipient) ...[
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Expanded(child: RpField('Meals per day', _c['daily_capacity']!, required: true, digitsOnly: true, error: _errors['daily_capacity'])),
                    const SizedBox(width: 12),
                    Expanded(child: RpField('People served', _c['people_served']!, required: true, digitsOnly: true, error: _errors['people_served'])),
                  ],
                ),
                SwitchBox('We can collect food ourselves', value: _collect, onChanged: (v) => setState(() => _collect = v)),
                Labeled(
                  'Food you prefer (optional)',
                  child: Wrap(
                    spacing: 8,
                    children: [
                      for (final c in meta.categories)
                        FilterChip(
                          label: Text(c['name']),
                          selected: _preferred.contains(c['id']),
                          onSelected: (on) => setState(() => on ? _preferred.add(c['id']) : _preferred.remove(c['id'])),
                        ),
                    ],
                  ),
                ),
              ],
              if (_u.isRider) ...[
                RpSelect<String>('How you travel', value: _vehicle, options: meta.options('vehicles'), onChanged: (v) => setState(() => _vehicle = v)),
                RpField('How far you go (km)', _c['service_radius_km']!, required: true, digitsOnly: true, error: _errors['service_radius_km']),
              ],
              SwitchBox('Text messages', hint: 'Also send important updates by SMS.', value: _sms, onChanged: (v) => setState(() => _sms = v)),
            ],
          ),
        ),
        RpButton('Save', onPressed: _save),
      ],
    );
  }
}

class PasswordScreen extends StatefulWidget {
  const PasswordScreen({super.key});

  @override
  State<PasswordScreen> createState() => _PasswordScreenState();
}

class _PasswordScreenState extends State<PasswordScreen> {
  final _form = GlobalKey<FormState>();
  final _current = TextEditingController();
  final _new = TextEditingController();
  final _again = TextEditingController();
  final _delete = TextEditingController();
  Map<String, String> _errors = {};

  @override
  void dispose() {
    for (final c in [_current, _new, _again, _delete]) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _change() async {
    if (!_form.currentState!.validate()) return;
    setState(() => _errors = {});
    final ok = await guard(context, () async {
      await context.session.changePassword({'current_password': _current.text, 'password': _new.text, 'password_confirmation': _again.text});
      return true;
    }, onError: (e) => setState(() => _errors = e.fields));
    if (ok == null || !mounted) return;
    toast(context, 'Password changed. Other phones were logged out.');
    context.canPop() ? context.pop() : context.go('/profile');
  }

  Future<void> _remove() async {
    if (_delete.text.isEmpty) {
      toast(context, 'Type your password to delete the account.', error: true);
      return;
    }
    if (!await confirmDialog(
      context,
      'Delete your account?',
      'Your account and its data are removed. This cannot be undone.',
      yes: 'Delete account',
      danger: true,
    )) {
      return;
    }
    if (!mounted) return;
    final r = await guard(context, () => context.api.delete('/profile', {'password': _delete.text}));
    if (r != null && mounted) await context.session.forgetAccount();
  }

  @override
  Widget build(BuildContext context) => RpPage(
    title: 'Password and account',
    fallback: '/profile',
    children: [
      Form(
        key: _form,
        child: Column(
          children: [
            RpField('Current password', _current, secret: true, required: true, error: _errors['current_password']),
            RpField('New password', _new, secret: true, required: true, help: 'At least 8 characters.', error: _errors['password']),
            RpField('Repeat new password', _again, secret: true, required: true),
          ],
        ),
      ),
      RpButton('Change password', onPressed: _change),
      if (!context.session.user.isAdmin) ...[
        const SizedBox(height: 28),
        RpCard(
          border: const Color(0xFFE3B4AF),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              const Text('Delete account', style: Rp.strong),
              const SizedBox(height: 8),
              RpField('Your password', _delete, secret: true),
              RpButton('Delete account', style: BtnStyle.danger, onPressed: _remove),
            ],
          ),
        ),
      ],
    ],
  );
}
