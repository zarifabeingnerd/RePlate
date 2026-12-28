import 'dart:async';

import 'package:go_router/go_router.dart';
import 'package:image_picker/image_picker.dart';
import 'package:latlong2/latlong.dart';
import 'package:material_ui/material_ui.dart';

import '../../core/api.dart';
import '../../core/format.dart';
import '../../core/models.dart';
import '../../core/theme.dart';
import '../../widgets/cards.dart';
import '../../widgets/common.dart';
import '../../widgets/forms.dart';
import '../../widgets/map_view.dart';

/// Fields every item has, shared by the single, bulk and repeating forms.
class ItemFields {
  ItemFields([Json? from])
    : title = TextEditingController(text: from?['title']),
      quantity = TextEditingController(text: '${from?['quantity'] ?? ''}'),
      category = from?['food_category_id'] ?? from?['category']?['id'],
      unit = from?['unit'] ?? 'servings',
      storage = from?['storage_condition'] ?? 'ambient';

  final TextEditingController title;
  final TextEditingController quantity;
  int? category;
  String unit;
  String storage;

  void dispose() {
    title.dispose();
    quantity.dispose();
  }

  Json toJson() => {'title': title.text.trim(), 'quantity': quantity.text.trim(), 'food_category_id': category, 'unit': unit, 'storage_condition': storage};
}

class ItemEditor extends StatelessWidget {
  const ItemEditor(this.f, {super.key, required this.changed, required this.errors, this.prefix = '', this.beside});

  final ItemFields f;
  final VoidCallback changed;
  final Map<String, String> errors;
  final String prefix;

  /// Placed next to the quantity, as in the reference.
  final Widget? beside;

  @override
  Widget build(BuildContext context) {
    final meta = context.session.meta;
    final hours = meta.categories.where((c) => c['id'] == f.category).firstOrNull?['max_shelf_hours'];
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        RpField('Food item', f.title, required: true, hint: 'Vegetable biryani', maxLength: 120, error: errors['${prefix}title']),
        RpSelect<int>(
          'Category',
          value: f.category,
          options: {for (final c in meta.categories) c['id'] as int: c['name'] as String},
          error: errors['${prefix}food_category_id'],
          onChanged: (v) {
            f.category = v;
            changed();
          },
        ),
        if (hours != null && hours <= 24) Notice('For food safety, this must be eaten within $hours hours of cooking.', icon: Icons.timer_outlined),
        Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Expanded(flex: 2, child: RpField('Quantity', f.quantity, required: true, digitsOnly: true, maxLength: 5, error: errors['${prefix}quantity'])),
            const SizedBox(width: 12),
            Expanded(
              flex: 3,
              child: RpSelect<String>(
                'Unit',
                value: f.unit,
                options: meta.options('units'),
                error: errors['${prefix}unit'],
                onChanged: (v) {
                  f.unit = v!;
                  changed();
                },
              ),
            ),
          ],
        ),
        RpSelect<String>(
          'Storage',
          value: f.storage,
          options: meta.options('storage'),
          error: errors['${prefix}storage_condition'],
          onChanged: (v) {
            f.storage = v!;
            changed();
          },
        ),
      ],
    );
  }
}

/// Create or edit one listing.
class ListingFormScreen extends StatefulWidget {
  const ListingFormScreen({super.key, this.existing, this.id});

  final Listing? existing;
  final int? id;

  @override
  State<ListingFormScreen> createState() => _ListingFormScreenState();
}

class _ListingFormScreenState extends State<ListingFormScreen> {
  Listing? _l;

  @override
  void initState() {
    super.initState();
    _l = widget.existing;
  }

  @override
  Widget build(BuildContext context) {
    if (widget.id == null || _l != null) return _ListingForm(_l);
    // Opened by address without the listing in memory: fetch it first.
    return Loader<Listing>(
      load: () async => Listing((await context.api.get('/donor/listings/${widget.id}'))['data']),
      loading: const RpPage(
        title: 'Edit listing',
        children: [Center(child: CircularProgressIndicator(color: Rp.green))],
      ),
      builder: (_, l, _) => _ListingForm(l),
    );
  }
}

class _ListingForm extends StatefulWidget {
  const _ListingForm(this.existing);

  final Listing? existing;

  @override
  State<_ListingForm> createState() => _ListingFormState();
}

class _ListingFormState extends State<_ListingForm> {
  final _form = GlobalKey<FormState>();
  late final Listing? _l = widget.existing;
  late final _item = ItemFields(_l?.j);
  late final _address = TextEditingController(text: _l?.address ?? context.session.user.address);
  late final _instructions = TextEditingController(text: _l?.instructions);
  late final _description = TextEditingController(text: _l?.description);
  late final _allergens = TextEditingController(text: _l?.allergens);
  late DateTime? _expires = _l?.expiresAt;
  late DateTime? _prepared = _l?.preparedAt;
  late bool _delivery = _l?.needsDelivery ?? false;
  late final Set<String> _tags = {...?_l?.tags};
  late LatLng? _at = _l != null
      ? LatLng(_l!.lat, _l!.lng)
      : (context.session.user.lat == null ? null : LatLng(context.session.user.lat!, context.session.user.lng!));
  final _photos = <UploadFile>[];
  bool _more = false;
  bool _repeat = false;
  String _frequency = 'daily';
  Map<String, String> _errors = {};

  @override
  void dispose() {
    _item.dispose();
    for (final c in [_address, _instructions, _description, _allergens]) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _addPhoto(ImageSource source) async {
    final max = context.session.meta.maxImages - (_l?.images.length ?? 0);
    if (_photos.length >= max) {
      toast(context, 'A listing can have ${context.session.meta.maxImages} photos.', error: true);
      return;
    }
    try {
      // Resized on the phone so uploads stay small on slow connections.
      final file = await ImagePicker().pickImage(source: source, maxWidth: 1600, imageQuality: 82);
      if (file == null) return;
      final bytes = await file.readAsBytes();
      if (mounted) setState(() => _photos.add(UploadFile('images[]', file.name, bytes)));
    } on Exception {
      if (mounted) toast(context, 'The photo could not be opened. Check camera and photo access.', error: true);
    }
  }

  Future<void> _submit() async {
    final ok = _form.currentState!.validate();
    setState(() {
      _errors = {if (_expires == null) 'expires_at': 'Choose until when it is safe to eat.', if (_at == null) 'latitude': 'Place the pin on the pickup point.'};
    });
    if (!ok || _errors.isNotEmpty) {
      toast(context, 'Some fields still need your attention.', error: true);
      return;
    }
    final api = context.api;
    final fields = {
      ..._item.toJson(),
      'expires_at': _expires!.toUtc().toIso8601String(),
      if (_prepared != null) 'prepared_at': _prepared!.toUtc().toIso8601String(),
      'pickup_address': _address.text.trim(),
      'latitude': _at!.latitude,
      'longitude': _at!.longitude,
      'needs_delivery': _delivery,
      'pickup_instructions': _instructions.text.trim(),
      'description': _description.text.trim(),
      'allergens': _allergens.text.trim(),
      'dietary_tags': _tags.toList(),
    };
    final r = await guard(
      context,
      () => api.upload(_l == null ? '/donor/listings' : '/donor/listings/${_l!.id}', fields, _photos, override: _l == null ? null : 'PUT'),
      onError: (e) => setState(() {
        _errors = e.fields;
        if (e.fields.keys.any({'allergens', 'description', 'pickup_instructions', 'prepared_at', 'latitude'}.contains)) _more = true;
      }),
    );
    if (r == null || !mounted) return;
    final id = r['data']['id'];

    if (_l != null) {
      toast(context, r['message']);
      context.canPop() ? context.pop(true) : context.go('/listings/$id');
      return;
    }
    if (_repeat) {
      final now = DateTime.now();
      final hours = (_expires!.difference(now).inMinutes / 60).ceil().clamp(1, 72);
      final rec = await guard(
        context,
        () => api.post('/donor/recurring', {
          ..._item.toJson(),
          'description': fields['description'],
          'pickup_address': fields['pickup_address'],
          'latitude': _at!.latitude,
          'longitude': _at!.longitude,
          'needs_delivery': _delivery,
          'frequency': _frequency,
          if (_frequency == 'weekly') 'days_of_week': [now.weekday % 7],
          'publish_time': '${now.hour.toString().padLeft(2, '0')}:${now.minute.toString().padLeft(2, '0')}',
          'shelf_life_hours': hours,
        }),
      );
      if (!mounted) return;
      if (rec == null) toast(context, 'Listed once. The repeat could not be saved; set it under Repeating donations.', error: true);
    }
    context.pushReplacement('/listings/$id/matches');
  }

  @override
  Widget build(BuildContext context) {
    final meta = context.session.meta;
    final now = DateTime.now();
    return RpPage(
      title: _l == null ? 'New food listing' : 'Edit listing',
      children: [
        Form(
          key: _form,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              ItemEditor(_item, errors: _errors, changed: () => setState(() {})),
              DateTimeField(
                'Safe to eat until',
                value: _expires,
                first: now.add(const Duration(minutes: 35)),
                last: now.add(const Duration(hours: 71)),
                error: _errors['expires_at'],
                onChanged: (v) => setState(() => _expires = v),
              ),
              RpField('Pickup address', _address, required: true, error: _errors['pickup_address']),
              _Photos(
                saved: _l,
                photos: _photos,
                error: _errors.entries.where((e) => e.key.startsWith('images')).firstOrNull?.value,
                onAdd: _addPhoto,
                onRemove: (p) => setState(() => _photos.remove(p)),
              ),
              if (_l == null)
                SwitchBox(
                  'Make recurring',
                  hint: _repeat ? 'We list it again at ${timeOnly(now)}.' : 'Repeat this listing automatically',
                  value: _repeat,
                  onChanged: (v) => setState(() => _repeat = v),
                ),
              if (_repeat)
                Padding(
                  padding: const EdgeInsets.only(bottom: 14),
                  child: SegmentedButton<String>(
                    segments: const [
                      ButtonSegment(value: 'daily', label: Text('Every day')),
                      ButtonSegment(value: 'weekly', label: Text('Every week')),
                    ],
                    selected: {_frequency},
                    onSelectionChanged: (s) => setState(() => _frequency = s.first),
                  ),
                ),
              SwitchBox('Needs a volunteer', hint: 'A volunteer collects and delivers it', value: _delivery, onChanged: (v) => setState(() => _delivery = v)),
              TextButton.icon(
                onPressed: () => setState(() => _more = !_more),
                style: TextButton.styleFrom(foregroundColor: Rp.greenDark),
                icon: Icon(_more ? Icons.expand_less : Icons.expand_more),
                label: Text(_more ? 'Fewer details' : 'More details (map, allergens, notes)'),
              ),
              if (_more || _errors.containsKey('latitude')) ...[
                LocationPicker(
                  value: _at,
                  fallback: LatLng(meta.defaultLat, meta.defaultLng),
                  error: _errors['latitude'],
                  onChanged: (v) => setState(() => _at = v),
                ),
                DateTimeField(
                  'Prepared at (optional)',
                  value: _prepared,
                  first: now.subtract(const Duration(hours: 72)),
                  last: now,
                  error: _errors['prepared_at'],
                  onChanged: (v) => setState(() => _prepared = v.isAfter(DateTime.now()) ? DateTime.now() : v),
                ),
                Labeled(
                  'Dietary information',
                  child: Wrap(
                    spacing: 8,
                    children: [
                      for (final t in meta.options('dietary_tags').entries)
                        FilterChip(
                          label: Text(t.value),
                          selected: _tags.contains(t.key),
                          onSelected: (on) => setState(() => on ? _tags.add(t.key) : _tags.remove(t.key)),
                        ),
                    ],
                  ),
                ),
                RpField('Allergens', _allergens, hint: 'Nuts, milk, egg', maxLength: 500, error: _errors['allergens']),
                RpField('Pickup note', _instructions, hint: 'Use the back door', lines: 2, maxLength: 1000, error: _errors['pickup_instructions']),
                RpField('Description', _description, lines: 3, maxLength: 2000, error: _errors['description']),
              ],
            ],
          ),
        ),
        const SizedBox(height: 8),
        RpButton(_l == null ? 'List food' : 'Save changes', onPressed: _submit),
      ],
    );
  }
}

class _Photos extends StatelessWidget {
  const _Photos({required this.saved, required this.photos, required this.onAdd, required this.onRemove, this.error});

  final Listing? saved;
  final List<UploadFile> photos;
  final Future<void> Function(ImageSource) onAdd;
  final ValueChanged<UploadFile> onRemove;
  final String? error;

  @override
  Widget build(BuildContext context) => Labeled(
    'Photos (optional)',
    help: error,
    child: Wrap(
      spacing: 10,
      runSpacing: 10,
      children: [
        for (var i = 0; i < (saved?.images.length ?? 0); i++) FoodPhoto(saved!, width: 72, height: 72, index: i),
        for (final p in photos)
          Stack(
            children: [
              ClipRRect(
                borderRadius: BorderRadius.circular(10),
                child: Image.memory(p.bytes, width: 72, height: 72, fit: BoxFit.cover),
              ),
              Positioned(
                right: -6,
                top: -6,
                child: IconButton(
                  tooltip: 'Remove photo',
                  onPressed: () => onRemove(p),
                  icon: const Icon(Icons.cancel, color: Rp.red, size: 22),
                ),
              ),
            ],
          ),
        _Add(Icons.photo_camera_outlined, 'Camera', () => onAdd(ImageSource.camera)),
        _Add(Icons.photo_library_outlined, 'Gallery', () => onAdd(ImageSource.gallery)),
      ],
    ),
  );
}

class _Add extends StatelessWidget {
  const _Add(this.icon, this.label, this.onTap);

  final IconData icon;
  final String label;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => Semantics(
    button: true,
    child: InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(10),
      child: Container(
        width: 72,
        height: 72,
        decoration: BoxDecoration(
          color: Rp.sage,
          borderRadius: BorderRadius.circular(10),
          border: Border.all(color: Rp.line),
        ),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(icon, color: Rp.greenDark),
            Text(label, style: const TextStyle(fontSize: 11.5)),
          ],
        ),
      ),
    ),
  );
}

/// Several items that share a pickup point and time.
class BulkFormScreen extends StatefulWidget {
  const BulkFormScreen({super.key});

  @override
  State<BulkFormScreen> createState() => _BulkFormScreenState();
}

class _BulkFormScreenState extends State<BulkFormScreen> {
  final _form = GlobalKey<FormState>();
  final _items = [ItemFields(), ItemFields()];
  late final _address = TextEditingController(text: context.session.user.address);
  late LatLng? _at = context.session.user.lat == null ? null : LatLng(context.session.user.lat!, context.session.user.lng!);
  DateTime? _expires;
  bool _delivery = false;
  Map<String, String> _errors = {};

  @override
  void dispose() {
    for (final i in _items) {
      i.dispose();
    }
    _address.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    final ok = _form.currentState!.validate();
    setState(() {
      _errors = {
        if (_expires == null) 'expires_at': 'Choose until when the food is safe to eat.',
        if (_at == null) 'latitude': 'Place the pin on the pickup point.',
      };
    });
    if (!ok || _errors.isNotEmpty) return;
    final r = await guard(
      context,
      () => context.api.post('/donor/listings/bulk', {
        'items': [for (final i in _items) i.toJson()],
        'expires_at': _expires!.toUtc().toIso8601String(),
        'pickup_address': _address.text.trim(),
        'latitude': _at!.latitude,
        'longitude': _at!.longitude,
        'needs_delivery': _delivery,
      }),
      onError: (e) => setState(() => _errors = e.fields),
    );
    if (r == null || !mounted) return;
    toast(context, r['message']);
    context.pushReplacement('/listings');
  }

  @override
  Widget build(BuildContext context) {
    final meta = context.session.meta;
    final now = DateTime.now();
    return RpPage(
      title: 'List several items',
      children: [
        Form(
          key: _form,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              for (var i = 0; i < _items.length; i++)
                RpCard(
                  key: ObjectKey(_items[i]),
                  child: Column(
                    children: [
                      Row(
                        children: [
                          Expanded(child: Text('Item ${i + 1}', style: Rp.serif(16))),
                          if (_items.length > 2)
                            IconButton(
                              tooltip: 'Remove item ${i + 1}',
                              icon: const Icon(Icons.delete_outline, color: Rp.red),
                              onPressed: () => setState(() => _items.removeAt(i).dispose()),
                            ),
                        ],
                      ),
                      ItemEditor(_items[i], errors: _errors, prefix: 'items.$i.', changed: () => setState(() {})),
                    ],
                  ),
                ),
              if (_items.length < 20) PillButton('Add another item', icon: Icons.add, onPressed: () => setState(() => _items.add(ItemFields()))),
              const SizedBox(height: 16),
              DateTimeField(
                'All safe to eat until',
                value: _expires,
                first: now.add(const Duration(minutes: 35)),
                last: now.add(const Duration(hours: 71)),
                error: _errors['expires_at'],
                onChanged: (v) => setState(() => _expires = v),
              ),
              RpField('Pickup address', _address, required: true, error: _errors['pickup_address']),
              LocationPicker(
                value: _at,
                fallback: LatLng(meta.defaultLat, meta.defaultLng),
                error: _errors['latitude'],
                onChanged: (v) => setState(() => _at = v),
              ),
              SwitchBox('Needs a volunteer', hint: 'Volunteers collect and deliver it', value: _delivery, onChanged: (v) => setState(() => _delivery = v)),
            ],
          ),
        ),
        RpButton('List ${_items.length} items', onPressed: _submit),
      ],
    );
  }
}
