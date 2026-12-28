import 'dart:async';

import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../core/format.dart';
import '../../core/models.dart';
import '../../core/theme.dart';
import '../../widgets/cards.dart';
import '../../widgets/common.dart';
import '../../widgets/forms.dart';
import '../../widgets/map_view.dart';
import '../shared/reports.dart';

/// Search, filter, list and map of food near the recipient.
class FoodScreen extends StatefulWidget {
  const FoodScreen({super.key, this.urgent = false});

  final bool urgent;

  @override
  State<FoodScreen> createState() => _FoodScreenState();
}

class _FoodScreenState extends State<FoodScreen> {
  final _search = TextEditingController();
  Timer? _debounce;
  late Map<String, String> _q = {'sort': widget.urgent ? 'expiry' : 'distance', if (widget.urgent) 'expires_within': '2'};
  bool _map = false;

  @override
  void didUpdateWidget(FoodScreen old) {
    super.didUpdateWidget(old);
    if (widget.urgent && !old.urgent) setState(() => _q = {'sort': 'expiry', 'expires_within': '2'});
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _search.dispose();
    super.dispose();
  }

  void _set(String key, String? value) => setState(() {
    _q = {..._q}..remove(key);
    if (value != null && value.isNotEmpty) _q[key] = value;
  });

  Future<void> _filters() async {
    final next = await showModalBottomSheet<Map<String, String>>(context: context, isScrollControlled: true, builder: (_) => _FilterSheet(_q));
    if (next != null && mounted) setState(() => _q = next);
  }

  Future<void> _nearMe() async {
    if (_q.containsKey('lat')) {
      setState(
        () => _q = {..._q}
          ..remove('lat')
          ..remove('lng'),
      );
      return;
    }
    final p = await currentPosition(context);
    if (p != null && mounted) setState(() => _q = {..._q, 'lat': '${p.latitude}', 'lng': '${p.longitude}'});
  }

  @override
  Widget build(BuildContext context) {
    final active = _q.keys.where((k) => !{'sort', 'q', 'lat', 'lng'}.contains(k)).length;
    return Loader<List<Listing>>(
      key: ValueKey(_q.toString()),
      load: () async => ((await context.api.get('/recipient/food', query: _q))['data'] as List).map((j) => Listing(j)).toList(),
      poll: const Duration(seconds: 25),
      loading: _page(context, active, null, null),
      builder: (context, items, reload) => _page(context, active, items, reload),
    );
  }

  Widget _page(BuildContext context, int active, List<Listing>? items, Future<void> Function()? reload) {
    final u = context.session.user;
    return RpPage(
      title: 'Food near you',
      back: false,
      trailing: const Bell(),
      onRefresh: reload,
      children: [
        TextField(
          controller: _search,
          textInputAction: TextInputAction.search,
          onChanged: (v) {
            _debounce?.cancel();
            _debounce = Timer(const Duration(milliseconds: 450), () => _set('q', v.trim()));
          },
          decoration: const InputDecoration(
            hintText: 'Search rice, bread, fruit',
            prefixIcon: Icon(Icons.search, color: Rp.greenDark),
          ),
        ),
        const SizedBox(height: 10),
        Wrap(
          spacing: 8,
          runSpacing: 4,
          children: [
            ActionChip(avatar: const Icon(Icons.tune, size: 18), label: Text(active == 0 ? 'Filters' : 'Filters ($active)'), onPressed: _filters),
            FilterChip(label: const Text('Around me now'), selected: _q.containsKey('lat'), onSelected: (_) => _nearMe()),
            FilterChip(label: const Text('Map'), selected: _map, onSelected: (v) => setState(() => _map = v)),
          ],
        ),
        const SizedBox(height: 12),
        if (_q['expires_within'] == '2') const Notice('Food to eat within 2 hours. It is given out instantly.', icon: Icons.bolt),
        if (items == null)
          const Padding(
            padding: EdgeInsets.all(40),
            child: Center(child: CircularProgressIndicator(color: Rp.green)),
          )
        else ...[
          if (_map && items.isNotEmpty)
            MapView(
              height: 300,
              points: [
                for (final l in items) MapPoint.pickup(l.lat, l.lng, '${l.title}, ${amount(l.remaining, l.unit)}'),
                if (u.lat != null) MapPoint.me(u.lat!, u.lng!),
              ],
              onTapPoint: (p) {
                final hit = items.where((l) => l.lat == p.lat && l.lng == p.lng && p.label.startsWith(l.title)).firstOrNull;
                if (hit != null) context.push('/food/${hit.id}');
              },
            ),
          if (items.isEmpty)
            EmptyState(
              'No food matches',
              hint: active > 0 || _q.containsKey('q') ? 'Try fewer filters or a larger distance.' : 'We will notify you when something is listed.',
              action: active > 0
                  ? PillButton(
                      'Clear filters',
                      onPressed: () {
                        _search.clear();
                        setState(() => _q = {'sort': 'distance'});
                      },
                    )
                  : null,
            )
          else
            Padding(
              padding: const EdgeInsets.only(bottom: 8),
              child: Text('${plural(items.length, 'listing')} found', style: Rp.small),
            ),
          for (final (i, l) in items.indexed) FoodCard(l, sage: i.isEven),
        ],
      ],
    );
  }
}

class _FilterSheet extends StatefulWidget {
  const _FilterSheet(this.current);

  final Map<String, String> current;

  @override
  State<_FilterSheet> createState() => _FilterSheetState();
}

class _FilterSheetState extends State<_FilterSheet> {
  late final Map<String, String> _q = {...widget.current};

  Widget _pick(String label, String key, Map<String, String> options, {String any = ''}) =>
      RpSelect<String>(label, value: _q[key] ?? any, options: options, onChanged: (v) => setState(() => v == null || v == any ? _q.remove(key) : _q[key] = v));

  @override
  Widget build(BuildContext context) {
    final meta = context.session.meta;
    final km = double.tryParse(_q['radius'] ?? '') ?? meta.radiusKm;
    return SafeArea(
      child: SingleChildScrollView(
        padding: EdgeInsets.fromLTRB(20, 0, 20, 20 + MediaQuery.viewInsetsOf(context).bottom),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text('Filters', style: Rp.serif(20)),
            const SizedBox(height: 14),
            _pick('Sort by', 'sort', const {'distance': 'Nearest', 'expiry': 'Ends soonest', 'quantity': 'Most food', 'newest': 'Newest'}, any: 'distance'),
            _pick('Category', 'category', {'': 'All categories', for (final c in meta.categories) '${c['id']}': c['name'] as String}),
            _pick('Eat within', 'expires_within', const {'': 'Any time', '2': '2 hours', '6': '6 hours', '12': '12 hours', '24': '24 hours'}),
            _pick('Dietary', 'dietary', {'': 'Any', ...meta.options('dietary_tags')}),
            _pick('Collection', 'delivery', const {'': 'Any', 'yes': 'A volunteer brings it', 'no': 'Can be collected'}),
            _pick('At least', 'min_qty', const {'': 'Any amount', '5': '5', '10': '10', '25': '25', '50': '50'}),
            Text('Within ${km.round()} km', style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13.5)),
            Slider(
              value: km.clamp(1, 50),
              min: 1,
              max: 50,
              divisions: 49,
              label: '${km.round()} km',
              onChanged: (v) => setState(() => _q['radius'] = '${v.round()}'),
            ),
            RpButton('Show food', onPressed: () => Navigator.pop(context, _q)),
          ],
        ),
      ),
    );
  }
}

Future<Listing> _loadFood(BuildContext context, int id) async => Listing((await context.api.get('/recipient/food/$id'))['data']);

/// Listing details with the claim button.
class FoodDetailScreen extends StatelessWidget {
  const FoodDetailScreen({super.key, required this.id});

  final int id;

  @override
  Widget build(BuildContext context) => Loader<Listing>(
    key: ValueKey(id),
    load: () => _loadFood(context, id),
    poll: const Duration(seconds: 15),
    loading: const RpPage(
      title: 'Listing details',
      children: [Center(child: CircularProgressIndicator(color: Rp.green))],
    ),
    builder: (context, l, reload) {
      final u = context.session.user;
      return RpPage(
        title: 'Listing details',
        fallback: '/food',
        onRefresh: reload,
        children: [
          FoodPhoto(l, width: double.infinity, height: 180, radius: 14),
          const SizedBox(height: 14),
          RpCard(
            color: Rp.sage,
            border: const Color(0xFFCFD8C0),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(l.title, style: Rp.serif(19)),
                const SizedBox(height: 4),
                Wrap(
                  spacing: 10,
                  children: [
                    Text('${amount(l.remaining, l.unit)} left', style: const TextStyle(fontWeight: FontWeight.w600)),
                    ExpiryText(l),
                  ],
                ),
                if (l.description != null) Padding(padding: const EdgeInsets.only(top: 6), child: Text(l.description!)),
              ],
            ),
          ),
          RpCard(
            color: Colors.white,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    const Icon(Icons.storefront_outlined, color: Rp.brown),
                    const SizedBox(width: 10),
                    Expanded(child: Text(l.donorName, style: Rp.strong)),
                    Pill(l.donorRating == null ? 'New donor' : '${l.donorRating} ★', bg: Rp.mint, fg: Rp.greenDark),
                  ],
                ),
                const SizedBox(height: 8),
                Text(l.address),
                Text([if (l.distanceKm != null) '${l.distanceKm} km away', l.category].join(' · '), style: Rp.small),
              ],
            ),
          ),
          _ClaimState(l, reload),
          SafetyCard(l),
          MapView(height: 170, points: [MapPoint.pickup(l.lat, l.lng), if (u.lat != null) MapPoint.me(u.lat!, u.lng!)]),
          PillButton(
            'Report a problem',
            icon: Icons.flag_outlined,
            onPressed: () => context.push('/reports/new', extra: ReportAbout(listing: l)),
          ),
        ],
      );
    },
  );
}

/// What the recipient can do with this listing now.
class _ClaimState extends StatelessWidget {
  const _ClaimState(this.l, this.reload);

  final Listing l;
  final Future<void> Function() reload;

  @override
  Widget build(BuildContext context) {
    final claim = l.myClaim;
    if (claim != null) {
      final a = claim.allocation;
      return RpCard(
        color: Rp.amberSoft,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              children: [
                const Expanded(child: Text('Your request', style: Rp.strong)),
                StatusPill(a?['status'] ?? claim.status, a?['status_label'] ?? claim.statusLabel),
              ],
            ),
            Text(a == null ? 'You asked for ${amount(claim.quantity, l.unit)}.' : 'You were given ${amount(a['quantity'], l.unit)}.'),
            if (claim.isPending && l.windowEndsAt != null)
              Countdown(l.windowEndsAt!, prefix: 'Shared out in ', expired: 'Being shared out now', style: Rp.small),
            const SizedBox(height: 10),
            if (a != null) RpButton(a['is_open'] == true ? 'Open pickup' : 'View handover', onPressed: () => context.push('/handover/${a['id']}')),
            if (claim.canCancel) ...[const SizedBox(height: 8), CancelClaimButton(claim.id, onDone: reload)],
          ],
        ),
      );
    }
    if (!l.canClaim) {
      return Notice(
        l.isClaimable ? 'Your account cannot request this food.' : 'This food can no longer be requested: ${l.statusLabel.toLowerCase()}.',
        danger: true,
      );
    }
    if (l.capacityLeft <= 0) return const Notice('You have reached your meals for today. You can request more tomorrow.');
    return Column(
      children: [
        if (l.inWindow)
          RpCard(
            color: Rp.sage,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Countdown(l.windowEndsAt!, prefix: 'Requests close in ', expired: 'Sharing out now', style: Rp.strong),
                Text('Food is then shared by need, distance and fairness. ${plural(l.waitingRequests, 'request')} so far.', style: Rp.small),
              ],
            ),
          ),
        RpButton(
          l.inWindow ? 'Request food' : 'Claim listing',
          onPressed: () async {
            await context.push('/food/${l.id}/claim');
            await reload();
          },
        ),
        const SizedBox(height: 14),
      ],
    );
  }
}

class CancelClaimButton extends StatelessWidget {
  const CancelClaimButton(this.id, {super.key, required this.onDone});

  final int id;
  final Future<void> Function() onDone;

  @override
  Widget build(BuildContext context) => RpButton(
    'Cancel request',
    style: BtnStyle.danger,
    onPressed: () async {
      final yes = await confirmDialog(context, 'Cancel your request?', 'The food goes back to other recipients.', yes: 'Cancel request', danger: true);
      if (!yes || !context.mounted) return;
      final r = await guard(context, () => context.api.post('/recipient/claims/$id/cancel'));
      if (r != null && context.mounted) toast(context, r['message']);
      await onDone();
    },
  );
}

/// "How will this be collected?" with the amount.
class ClaimScreen extends StatelessWidget {
  const ClaimScreen({super.key, required this.id});

  final int id;

  @override
  Widget build(BuildContext context) => Loader<Listing>(
    load: () => _loadFood(context, id),
    loading: const RpPage(
      title: 'How will this be collected?',
      children: [Center(child: CircularProgressIndicator(color: Rp.green))],
    ),
    builder: (_, l, _) => _ClaimForm(l),
  );
}

class _ClaimForm extends StatefulWidget {
  const _ClaimForm(this.l);

  final Listing l;

  @override
  State<_ClaimForm> createState() => _ClaimFormState();
}

class _ClaimFormState extends State<_ClaimForm> {
  late String _method = widget.l.deliveryOnly ? 'rider_delivery' : 'self_pickup';
  late final int _max = _limit();
  late int _qty = _max;
  final _note = TextEditingController();

  int _limit() {
    final l = widget.l;
    final byCapacity = l.mealsPerUnit > 0 ? (l.capacityLeft / l.mealsPerUnit).floor() : l.remaining;
    return byCapacity.clamp(1, l.remaining < 1 ? 1 : l.remaining);
  }

  @override
  void dispose() {
    _note.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    final r = await guard(
      context,
      () => context.api.post('/recipient/food/${widget.l.id}/claim', {
        'quantity': _qty,
        'fulfillment_method': _method,
        if (_note.text.trim().isNotEmpty) 'note': _note.text.trim(),
      }),
    );
    if (r == null || !mounted) return;
    toast(context, r['message']);
    final a = r['data']['allocation'];
    if (a != null) {
      context.pushReplacement('/handover/${a['id']}');
    } else {
      context.canPop() ? context.pop() : context.go('/food/${widget.l.id}');
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = widget.l;
    return RpPage(
      title: 'How will this be collected?',
      fallback: '/food/${l.id}',
      children: [
        if (l.deliveryOnly)
          Notice(l.needsDelivery ? 'The donor asked for a volunteer to bring this food.' : 'Your profile says you need delivery, so a volunteer brings it.')
        else
          RadioGroup<String>(
            groupValue: _method,
            onChanged: (v) => setState(() => _method = v!),
            child: Column(
              children: [
                _option('self_pickup', Icons.directions_walk, 'We will collect it', 'Go to the donor and show your code.'),
                _option('rider_delivery', Icons.pedal_bike, 'Ask for a volunteer', 'A volunteer brings it to your address.'),
              ],
            ),
          ),
        const SectionTitle('How much?'),
        RpCard(
          child: Row(
            children: [
              IconButton.filledTonal(tooltip: 'Less', onPressed: _qty > 1 ? () => setState(() => _qty--) : null, icon: const Icon(Icons.remove)),
              Expanded(
                child: Column(
                  children: [
                    Text(amount(_qty, l.unit), style: Rp.serif(20)),
                    Text('Up to $_max for you today', style: Rp.small),
                  ],
                ),
              ),
              IconButton.filledTonal(tooltip: 'More', onPressed: _qty < _max ? () => setState(() => _qty++) : null, icon: const Icon(Icons.add)),
            ],
          ),
        ),
        if (_max > 10)
          Slider(value: _qty.toDouble(), min: 1, max: _max.toDouble(), divisions: _max - 1, label: '$_qty', onChanged: (v) => setState(() => _qty = v.round())),
        RpField('Note to the donor (optional)', _note, lines: 2, maxLength: 500),
        RpButton(l.inWindow ? 'Send request' : 'Claim now', onPressed: _submit),
      ],
    );
  }

  Widget _option(String value, IconData icon, String title, String hint) => RpCard(
    color: Colors.white,
    border: _method == value ? Rp.green : Rp.line,
    onTap: () => setState(() => _method = value),
    child: Row(
      children: [
        CircleAvatar(
          backgroundColor: Rp.sage,
          child: Icon(icon, color: Rp.greenDark),
        ),
        const SizedBox(width: 12),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(title, style: Rp.strong),
              Text(hint, style: Rp.small),
            ],
          ),
        ),
        Radio<String>(value: value, activeColor: Rp.greenDark),
      ],
    ),
  );
}
