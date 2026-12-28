import 'package:go_router/go_router.dart';
import 'package:latlong2/latlong.dart';
import 'package:material_ui/material_ui.dart';

import '../../core/api.dart';
import '../../core/format.dart';
import '../../core/theme.dart';
import '../../widgets/common.dart';
import '../../widgets/forms.dart';
import '../../widgets/map_view.dart';
import 'listing_form.dart';

class RecurringScreen extends StatelessWidget {
  const RecurringScreen({super.key});

  @override
  Widget build(BuildContext context) => Loader<List<Json>>(
    load: () async => ((await context.api.get('/donor/recurring'))['data'] as List).cast<Json>(),
    loading: const RpPage(
      title: 'Repeating donations',
      children: [Center(child: CircularProgressIndicator(color: Rp.green))],
    ),
    builder: (context, items, reload) {
      Future<void> edit([Json? item]) async {
        await context.push('/recurring/edit', extra: item);
        await reload();
      }

      Future<void> act(Future<Json> Function() call) async {
        final r = await guard(context, call);
        if (r != null && context.mounted) toast(context, r['message']);
        await reload();
      }

      return RpPage(
        title: 'Repeating donations',
        onRefresh: reload,
        children: [
          RpButton('New repeating donation', style: BtnStyle.amber, icon: Icons.add, onPressed: edit),
          const SizedBox(height: 16),
          if (items.isEmpty)
            const EmptyState('Nothing repeats yet', hint: 'Set food you have every day or week. We list it for you.', icon: Icons.event_repeat_outlined),
          for (final i in items)
            RpCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Expanded(child: Text(i['title'], style: Rp.strong)),
                      Switch(value: i['is_active'], onChanged: (_) => act(() => context.api.post('/donor/recurring/${i['id']}/toggle'))),
                    ],
                  ),
                  Text('${amount(i['quantity'], i['unit'])} · ${i['schedule']}'),
                  Text(
                    i['is_active'] == true && i['next_run_at'] != null ? 'Next listing ${dateTime(DateTime.parse(i['next_run_at']).toLocal())}' : 'Paused',
                    style: Rp.small,
                  ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(
                        child: RpButton('Edit', compact: true, style: BtnStyle.outline, onPressed: () => edit(i)),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: RpButton(
                          'Delete',
                          compact: true,
                          style: BtnStyle.danger,
                          onPressed: () async {
                            final yes = await confirmDialog(context, 'Delete this schedule?', 'Food already listed stays.', yes: 'Delete', danger: true);
                            if (yes && context.mounted) await act(() => context.api.delete('/donor/recurring/${i['id']}'));
                          },
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
        ],
      );
    },
  );
}

class RecurringFormScreen extends StatefulWidget {
  const RecurringFormScreen({super.key, this.item});

  final Json? item;

  @override
  State<RecurringFormScreen> createState() => _RecurringFormScreenState();
}

class _RecurringFormScreenState extends State<RecurringFormScreen> {
  static const _days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
  final _form = GlobalKey<FormState>();
  late final Json? _i = widget.item;
  late final _item = ItemFields(_i);
  late final _hours = TextEditingController(text: '${_i?['shelf_life_hours'] ?? 4}');
  late final _address = TextEditingController(text: _i?['pickup_address'] ?? context.session.user.address);
  late String _frequency = _i?['frequency'] ?? 'daily';
  late final Set<int> _on = {...(_i?['days_of_week'] as List? ?? const []).cast<int>()};
  late TimeOfDay _time = _i == null
      ? const TimeOfDay(hour: 21, minute: 0)
      : TimeOfDay(hour: int.parse('${_i['publish_time']}'.split(':')[0]), minute: int.parse('${_i['publish_time']}'.split(':')[1]));
  late bool _delivery = _i?['needs_delivery'] ?? false;
  late LatLng? _at = _i != null
      ? LatLng((_i['latitude'] as num).toDouble(), (_i['longitude'] as num).toDouble())
      : (context.session.user.lat == null ? null : LatLng(context.session.user.lat!, context.session.user.lng!));
  Map<String, String> _errors = {};

  @override
  void dispose() {
    _item.dispose();
    _hours.dispose();
    _address.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    final ok = _form.currentState!.validate();
    setState(() {
      _errors = {
        if (_frequency == 'weekly' && _on.isEmpty) 'days_of_week': 'Choose at least one day.',
        if (_at == null) 'latitude': 'Place the pin on the pickup point.',
      };
    });
    if (!ok || _errors.isNotEmpty) return;
    final body = {
      ..._item.toJson(),
      'description': _i?['description'],
      'frequency': _frequency,
      if (_frequency == 'weekly') 'days_of_week': _on.toList()..sort(),
      'publish_time': '${_time.hour.toString().padLeft(2, '0')}:${_time.minute.toString().padLeft(2, '0')}',
      'shelf_life_hours': _hours.text,
      'pickup_address': _address.text.trim(),
      'latitude': _at!.latitude,
      'longitude': _at!.longitude,
      'needs_delivery': _delivery,
      'is_active': _i?['is_active'] ?? true,
    };
    final r = await guard(
      context,
      () => _i == null ? context.api.post('/donor/recurring', body) : context.api.put('/donor/recurring/${_i['id']}', body),
      onError: (e) => setState(() => _errors = e.fields),
    );
    if (r == null || !mounted) return;
    toast(context, r['message']);
    context.canPop() ? context.pop() : context.go('/recurring');
  }

  @override
  Widget build(BuildContext context) {
    final meta = context.session.meta;
    return RpPage(
      title: _i == null ? 'New repeating donation' : 'Edit repeating donation',
      fallback: '/recurring',
      children: [
        Form(
          key: _form,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              ItemEditor(_item, errors: _errors, changed: () => setState(() {})),
              Labeled(
                'Repeat',
                child: SegmentedButton<String>(
                  segments: const [
                    ButtonSegment(value: 'daily', label: Text('Every day')),
                    ButtonSegment(value: 'weekly', label: Text('Chosen days')),
                  ],
                  selected: {_frequency},
                  onSelectionChanged: (s) => setState(() => _frequency = s.first),
                ),
              ),
              if (_frequency == 'weekly')
                Labeled(
                  'Days',
                  help: _errors['days_of_week'],
                  child: Wrap(
                    spacing: 6,
                    children: [
                      for (var d = 0; d < 7; d++)
                        FilterChip(label: Text(_days[d]), selected: _on.contains(d), onSelected: (v) => setState(() => v ? _on.add(d) : _on.remove(d))),
                    ],
                  ),
                ),
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(
                    child: PickerField(
                      'List it at',
                      text: _time.format(context),
                      icon: Icons.schedule,
                      error: _errors['publish_time'],
                      onTap: () async {
                        final t = await showTimePicker(context: context, initialTime: _time);
                        if (t != null) setState(() => _time = t);
                      },
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(child: RpField('Safe for (hours)', _hours, required: true, digitsOnly: true, maxLength: 2, error: _errors['shelf_life_hours'])),
                ],
              ),
              RpField('Pickup address', _address, required: true, error: _errors['pickup_address']),
              LocationPicker(
                value: _at,
                fallback: LatLng(meta.defaultLat, meta.defaultLng),
                error: _errors['latitude'],
                onChanged: (v) => setState(() => _at = v),
              ),
              SwitchBox('Needs a volunteer', value: _delivery, onChanged: (v) => setState(() => _delivery = v)),
            ],
          ),
        ),
        RpButton('Save', onPressed: _submit),
      ],
    );
  }
}
