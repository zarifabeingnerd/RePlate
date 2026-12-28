import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../core/api.dart';
import '../../core/format.dart';
import '../../core/models.dart';
import '../../core/theme.dart';
import '../../widgets/cards.dart';
import '../../widgets/common.dart';
import '../../widgets/map_view.dart';

Future<Json> _load(BuildContext context) async => (await context.api.get('/rider/home'))['data'];

List<Listing> _food(Json d) => (d['food'] as List? ?? const []).map((j) => Listing(j)).toList();

List<DeliveryTask> _tasks(Object? list) => (list as List).map((j) => DeliveryTask(j)).toList();

class RiderHome extends StatelessWidget {
  const RiderHome({super.key});

  @override
  Widget build(BuildContext context) {
    final first = context.session.user.name.split(' ').first;
    return Loader<Json>(
      load: () => _load(context),
      poll: const Duration(seconds: 15),
      loading: RpPage(
        title: 'Hi $first 👋',
        back: false,
        children: const [Center(child: CircularProgressIndicator(color: Rp.green))],
      ),
      builder: (context, d, reload) {
        final on = d['is_available'] == true;
        final active = _tasks(d['active']);
        final available = _tasks(d['available']);
        final food = _food(d);
        final s = d['stats'] as Json;
        return RpPage(
          title: 'Hi $first 👋',
          back: false,
          trailing: const Bell(),
          onRefresh: reload,
          children: [
            _Availability(on, reload),
            if (active.isNotEmpty) ...[const SectionTitle('Your deliveries'), for (final t in active) TaskCard(t)],
            SectionTitle('Nearby requests', action: available.length > 3 ? 'See all' : null, onAction: () => context.go('/requests')),
            if (available.isEmpty)
              EmptyState(
                'No requests nearby',
                hint: on ? 'We will notify you when food needs a ride.' : 'Go online to be notified of new requests.',
                icon: Icons.pedal_bike_outlined,
              ),
            for (final t in available.take(3)) TaskCard(t),
            ..._foodSection(food.take(3), action: food.length > 3 ? 'See all' : null, onAction: () => context.go('/requests')),
            const SectionTitle('So far'),
            Pair(StatTile(count(s['deliveries']), 'deliveries'), StatTile(count(s['points']), 'points', amber: true)),
          ],
        );
      },
    );
  }
}

/// Food donors offer nearby. It becomes a request once a recipient is given it.
List<Widget> _foodSection(Iterable<Listing> food, {String? action, VoidCallback? onAction}) => [
  SectionTitle('New food nearby', action: action, onAction: onAction),
  if (food.isEmpty)
    const EmptyState('No new food nearby', hint: 'Food appears here as soon as a donor lists it.', icon: Icons.lunch_dining_outlined)
  else
    const Padding(
      padding: EdgeInsets.only(bottom: 8),
      child: Text('You can accept a delivery once a recipient is given the food.', style: Rp.small),
    ),
  for (final l in food) NearbyFoodCard(l),
];

class _Availability extends StatelessWidget {
  const _Availability(this.on, this.reload);

  final bool on;
  final Future<void> Function() reload;

  Future<void> _toggle(BuildContext context) async {
    final body = <String, dynamic>{'is_available': !on};
    if (!on) {
      // Position is optional: without it, matching uses the profile address.
      final p = await currentPosition(context);
      if (p != null) body.addAll({'latitude': p.latitude, 'longitude': p.longitude});
    }
    if (!context.mounted) return;
    final r = await guard(context, () => context.api.post('/rider/availability', body));
    if (r != null && context.mounted) toast(context, r['message']);
    await reload();
  }

  @override
  Widget build(BuildContext context) => RpCard(
    color: on ? Rp.green : Rp.input,
    border: on ? Rp.green : Rp.line,
    child: Row(
      children: [
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(on ? 'You are available' : 'You are offline', style: Rp.strong.copyWith(color: on ? Colors.white : Rp.ink, fontSize: 16)),
              Text(
                on ? 'You are told about new requests.' : 'Go online when you can deliver.',
                style: TextStyle(fontSize: 13, color: on ? Colors.white : Rp.muted),
              ),
            ],
          ),
        ),
        const SizedBox(width: 10),
        SizedBox(
          width: 124,
          child: RpButton(on ? 'Go offline' : 'Go online', compact: true, style: BtnStyle.amber, onPressed: () => _toggle(context)),
        ),
      ],
    ),
  );
}

class TaskCard extends StatelessWidget {
  const TaskCard(this.t, {super.key});

  final DeliveryTask t;

  @override
  Widget build(BuildContext context) => RpCard(
    onTap: () => context.push('/tasks/${t.id}'),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Expanded(child: Text('${t.pickup.name} → ${t.dropoff.name}', style: Rp.strong)),
            const SizedBox(width: 8),
            t.status == 'open' && t.pickupKm != null ? Pill('${t.pickupKm} km', bg: Rp.amber, fg: Rp.brown) : StatusPill(t.status, t.statusLabel),
          ],
        ),
        const SizedBox(height: 4),
        Text('${t.listing.title} · ${amount(t.quantity, t.unit)}'),
        if (t.status == 'delivered' || t.status == 'cancelled')
          Text('${dateTime(t.deliveredAt ?? t.updatedAt)}${t.points > 0 ? ' · +${t.points} points' : ''}', style: Rp.small)
        else if (t.deadline != null && t.status != 'picked_up')
          Countdown(
            t.deadline!,
            prefix: 'Collect within ',
            expired: 'Collection is overdue',
            style: Rp.small.copyWith(fontWeight: FontWeight.w600),
          ),
      ],
    ),
  );
}

/// All open requests in range, plus the volunteer's own deliveries.
class RequestsScreen extends StatelessWidget {
  const RequestsScreen({super.key});

  @override
  Widget build(BuildContext context) => Loader<Json>(
    load: () => _load(context),
    poll: const Duration(seconds: 15),
    loading: const RpPage(
      title: 'Requests',
      back: false,
      children: [Center(child: CircularProgressIndicator(color: Rp.green))],
    ),
    builder: (context, d, reload) {
      final active = _tasks(d['active']);
      final available = _tasks(d['available']);
      final food = _food(d);
      return RpPage(
        title: 'Requests',
        back: false,
        trailing: const Bell(),
        onRefresh: reload,
        children: [
          Text('${active.length} of ${d['max_active']} deliveries in progress', style: Rp.small),
          const SizedBox(height: 10),
          for (final t in active) TaskCard(t),
          const SectionTitle('Available'),
          if (available.isEmpty) const EmptyState('No requests nearby', hint: 'New ones appear here by themselves.', icon: Icons.pedal_bike_outlined),
          if (available.isNotEmpty)
            MapView(
              height: 200,
              points: [for (final t in available) MapPoint.pickup(t.listing.lat, t.listing.lng, t.pickup.name)],
              onTapPoint: (p) {
                final hit = available.where((t) => t.listing.lat == p.lat && t.listing.lng == p.lng).firstOrNull;
                if (hit != null) context.push('/tasks/${hit.id}');
              },
            ),
          for (final t in available) TaskCard(t),
          ..._foodSection(food),
        ],
      );
    },
  );
}

class RiderHistory extends StatefulWidget {
  const RiderHistory({super.key});

  @override
  State<RiderHistory> createState() => _RiderHistoryState();
}

class _RiderHistoryState extends State<RiderHistory> {
  final _list = GlobalKey<PagedListState>();

  @override
  Widget build(BuildContext context) => RpPage(
    title: 'Delivery history',
    back: false,
    trailing: const Bell(),
    onRefresh: () async => _list.currentState?.reload(),
    children: [
      PagedList(
        key: _list,
        path: '/rider/tasks/history',
        empty: const EmptyState('No deliveries yet', hint: 'Finished deliveries appear here.', icon: Icons.history),
        itemBuilder: (j, _) => TaskCard(DeliveryTask(j)),
      ),
    ],
  );
}
