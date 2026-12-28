import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../core/api.dart';
import '../../core/format.dart';
import '../../core/models.dart';
import '../../core/theme.dart';
import '../../widgets/cards.dart';
import '../../widgets/common.dart';
import '../../widgets/map_view.dart';

/// One delivery through its stages: request, go to pickup, go to drop-off, done.
class TaskScreen extends StatelessWidget {
  const TaskScreen({super.key, required this.id});

  final int id;

  @override
  Widget build(BuildContext context) => Loader<DeliveryTask>(
    key: ValueKey(id),
    load: () async => DeliveryTask((await context.api.get('/rider/tasks/$id'))['data']),
    poll: const Duration(seconds: 12),
    loading: const RpPage(
      title: 'Delivery',
      children: [Center(child: CircularProgressIndicator(color: Rp.green))],
    ),
    builder: (context, t, reload) => _Body(t, reload),
  );
}

class _Body extends StatelessWidget {
  const _Body(this.t, this.reload);

  final DeliveryTask t;
  final Future<void> Function() reload;

  Future<void> _go(BuildContext context, String path) async {
    await context.push(path);
    await reload();
  }

  Future<void> _accept(BuildContext context) async {
    final Json? r = await guard(context, () => context.api.post('/rider/tasks/${t.id}/accept'));
    if (r != null && context.mounted) toast(context, r['message']);
    await reload();
  }

  Future<void> _reject(BuildContext context) async {
    final mine = t.mine;
    final reason = await askText(
      context,
      mine ? 'Hand this delivery back?' : 'Decline this request?',
      label: 'Reason (optional)',
      action: mine ? 'Hand back' : 'Decline',
      required: false,
      danger: true,
    );
    if (reason == null || !context.mounted) return;
    final r = await guard(context, () => context.api.post('/rider/tasks/${t.id}/reject', {if (reason.isNotEmpty) 'reason': reason}));
    if (r == null || !context.mounted) return;
    toast(context, mine ? 'Handed back. Another volunteer will be asked.' : 'Request declined.');
    context.canPop() ? context.pop() : context.go('/requests');
  }

  @override
  Widget build(BuildContext context) {
    final toDrop = t.status == 'picked_up';
    final going = t.status == 'accepted' && t.mine;
    final target = toDrop ? t.dropoff : t.pickup;
    final title = switch (t.status) {
      'open' => 'Delivery request',
      'accepted' => 'Go to pickup',
      'picked_up' => 'Go to drop-off',
      'delivered' => 'Delivery complete',
      _ => 'Delivery',
    };
    return RpPage(
      title: title,
      fallback: '/requests',
      onRefresh: reload,
      fab: t.mine && (going || toDrop)
          ? FloatingActionButton(
              backgroundColor: Rp.green,
              foregroundColor: Colors.white,
              shape: const CircleBorder(),
              tooltip: 'Messages',
              onPressed: () => context.push('/handover/${t.allocationId}/chat'),
              child: const Icon(Icons.chat_bubble_outline_rounded),
            )
          : null,
      children: [
        MapView(
          line: true,
          height: 230,
          points: [
            MapPoint.pickup(t.listing.lat, t.listing.lng, 'Pickup: ${t.pickup.name}'),
            if (t.dropoff.lat != null) MapPoint.dropoff(t.dropoff.lat!, t.dropoff.lng!, 'Drop-off: ${t.dropoff.name}'),
          ],
          overlay: Container(
            padding: const EdgeInsets.all(10),
            decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(10), boxShadow: Rp.shadow),
            child: Row(
              children: [
                const Icon(Icons.place_outlined, color: Rp.greenDark, size: 20),
                const SizedBox(width: 8),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        target.address ?? target.name,
                        style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13.5),
                        overflow: TextOverflow.ellipsis,
                      ),
                      Text(
                        t.status == 'open' && t.pickupKm != null ? '${t.pickupKm} km to pickup, then ${t.tripKm ?? '?'} km' : 'Trip ${t.tripKm ?? '?'} km',
                        style: Rp.small,
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
        if (!toDrop && t.deadline != null && (going || t.status == 'open'))
          Center(
            child: Padding(
              padding: const EdgeInsets.only(bottom: 12),
              child: Countdown(
                t.deadline!,
                prefix: 'Collect within ',
                expired: 'Collection is overdue',
                style: Rp.strong.copyWith(color: Rp.red),
              ),
            ),
          ),
        _Stop('Pickup', t.pickup, t.j['pickup']['instructions'], amber: true, current: going),
        _Stop('Drop-off', t.dropoff, null, amber: false, current: toDrop),
        if (t.status == 'open') ...[
          Row(
            children: [
              Expanded(
                child: RpButton('Decline', style: BtnStyle.white, onPressed: () => _reject(context)),
              ),
              const SizedBox(width: 12),
              Expanded(child: RpButton('Accept', onPressed: () => _accept(context))),
            ],
          ),
          const SizedBox(height: 14),
        ],
        if (going || toDrop) ...[
          RpButton(
            'Open directions',
            style: BtnStyle.outline,
            icon: Icons.directions_outlined,
            onPressed: () => openDirections(context, toDrop ? t.dropoff.lat! : t.listing.lat, toDrop ? t.dropoff.lng! : t.listing.lng),
          ),
          const SizedBox(height: 10),
          RpButton('I have arrived: scan QR', icon: Icons.qr_code_scanner, onPressed: () => _go(context, '/scan')),
          const SizedBox(height: 10),
          PillButton('Enter 6-digit code', onPressed: () => _go(context, '/tasks/${t.id}/${toDrop ? 'deliver' : 'pickup'}')),
          const SizedBox(height: 14),
        ],
        if (t.status == 'delivered')
          RpCard(
            color: Rp.sage,
            child: Column(
              children: [
                const Icon(Icons.check_circle, color: Rp.green, size: 40),
                Text('Delivered ${t.deliveredAt == null ? '' : dateTime(t.deliveredAt!)}', style: Rp.strong),
                Text('+${t.points} points', style: Rp.small),
              ],
            ),
          ),
        if (t.status == 'cancelled') const Notice('This delivery was cancelled. There is nothing more to do.'),
        if (t.status == 'accepted' && !t.mine) const Notice('Another volunteer has taken this delivery.'),
        RpCard(
          child: Row(
            children: [
              FoodPhoto(t.listing, width: 52, height: 52),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(t.listing.title, style: Rp.strong),
                    Text(amount(t.quantity, t.unit), style: Rp.small),
                  ],
                ),
              ),
            ],
          ),
        ),
        SafetyCard(t.listing),
        if (going) RpButton('Hand back delivery', style: BtnStyle.danger, onPressed: () => _reject(context)),
        const SizedBox(height: 50),
      ],
    );
  }
}

class _Stop extends StatelessWidget {
  const _Stop(this.label, this.p, this.note, {required this.amber, required this.current});

  final String label;
  final Party p;
  final String? note;
  final bool amber;
  final bool current;

  @override
  Widget build(BuildContext context) => RpCard(
    border: current ? Rp.green : Rp.lineSoft,
    child: Row(
      children: [
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Pill(label, bg: amber ? Rp.amber : Rp.greenDark, fg: amber ? Rp.brown : Colors.white),
              const SizedBox(height: 6),
              Text(p.name, style: Rp.strong),
              if (p.address != null) Text(p.address!, style: Rp.small),
              if (note != null) Text('Note: $note', style: Rp.small),
            ],
          ),
        ),
        if (p.phone != null)
          IconButton(
            tooltip: 'Call ${p.name}',
            icon: const Icon(Icons.call_outlined, color: Rp.greenDark),
            onPressed: () => launchUrl(Uri(scheme: 'tel', path: p.phone)),
          ),
      ],
    ),
  );
}
