import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../core/format.dart';
import '../../core/models.dart';
import '../../core/theme.dart';
import '../../widgets/cards.dart';
import '../../widgets/common.dart';
import '../../widgets/map_view.dart';
import 'reports.dart';

Future<Allocation> loadAllocation(BuildContext context, int id) async => Allocation((await context.api.get('/allocations/$id'))['data']);

/// Pickup coordination (donor, recipient) and live tracking (deliveries).
class HandoverScreen extends StatelessWidget {
  const HandoverScreen({super.key, required this.id});

  final int id;

  @override
  Widget build(BuildContext context) => Loader<Allocation>(
    key: ValueKey(id),
    load: () => loadAllocation(context, id),
    poll: const Duration(seconds: 10),
    loading: const RpPage(
      title: 'Handover',
      children: [Center(child: CircularProgressIndicator(color: Rp.green))],
    ),
    builder: (context, a, reload) => _Body(a, reload),
  );
}

class _Body extends StatelessWidget {
  const _Body(this.a, this.reload);

  final Allocation a;
  final Future<void> Function() reload;

  @override
  Widget build(BuildContext context) {
    final me = context.session.user;
    final other = me.id == a.donor.id ? a.recipient : a.donor;
    final l = a.listing;
    return RpPage(
      title: a.isDone ? 'Handover complete' : (a.isDelivery ? 'Live tracking' : 'Pickup coordination'),
      onRefresh: reload,
      fab: a.canMessage
          ? FloatingActionButton(
              backgroundColor: Rp.green,
              foregroundColor: Colors.white,
              shape: const CircleBorder(),
              tooltip: 'Messages',
              onPressed: () => context.push('/handover/${a.id}/chat'),
              child: const Icon(Icons.chat_bubble_outline_rounded),
            )
          : null,
      children: [
        if (a.isDone)
          RpCard(
            color: Rp.sage,
            child: Column(
              children: [
                const Icon(Icons.check_circle, color: Rp.green, size: 40),
                const SizedBox(height: 6),
                Text('${a.donor.name} to ${a.recipient.name}', style: Rp.strong, textAlign: TextAlign.center),
                Text('Confirmed ${dateTime(a.completedAt ?? a.updatedAt)}', style: Rp.small),
              ],
            ),
          )
        else ...[
          MapView(
            line: true,
            height: 210,
            points: [
              MapPoint.pickup(l.lat, l.lng, 'Pickup: ${a.donor.name}'),
              if (a.recipient.lat != null)
                MapPoint.dropoff(a.recipient.lat!, a.recipient.lng!, '${a.isDelivery ? 'Drop-off' : 'Recipient'}: ${a.recipient.name}'),
            ],
            overlay: MapPill(
              child: a.isOpen && a.deadline != null && a.status != 'in_transit'
                  ? Countdown(a.deadline!, prefix: '${a.statusLabel} · ', expired: '${a.statusLabel} · overdue')
                  : Text(a.statusLabel),
            ),
          ),
          if (a.isDelivery && a.isOpen) _Steps(a),
          _ActionCard(a, other),
        ],
        if (a.isDone) ..._impact(),
        _People(a),
        SafetyCard(l),
        if (l.instructions != null && !a.isDone) Notice('Pickup note: ${l.instructions}', icon: Icons.sticky_note_2_outlined),
        for (final p in a.people)
          if (p['can_rate'] == true || p['rated'] == true) RateCard(a.id, p, onDone: reload),
        Timeline(a.events),
        if (a.people.isNotEmpty)
          PillButton(
            'Report a problem',
            icon: Icons.flag_outlined,
            onPressed: () => context.push('/reports/new', extra: ReportAbout(allocation: a)),
          ),
        const SizedBox(height: 60),
      ],
    );
  }

  List<Widget> _impact() => [Pair(StatTile(count(a.meals), 'meals saved'), StatTile('${a.co2} kg', 'CO₂e avoided', amber: true))];
}

/// The amber card with the two verification buttons.
class _ActionCard extends StatelessWidget {
  const _ActionCard(this.a, this.other);

  final Allocation a;
  final Party other;

  @override
  Widget build(BuildContext context) {
    final code = a.code;
    final rider = a.rider;
    final (who, line) = !a.isDelivery
        ? (other.name, code != null ? 'Show your code when you collect the food.' : 'Ask for their code when they arrive.')
        : switch (a.status) {
            'awaiting_rider' => ('Finding a volunteer', 'Nearby volunteers have been told. This updates by itself.'),
            'rider_assigned' => (rider?.name ?? 'Volunteer', 'On the way to collect the food from ${a.donor.name}.'),
            _ => (rider?.name ?? 'Volunteer', 'Has the food and is on the way to ${a.recipient.name}.'),
          };
    if (!a.isOpen) {
      return RpCard(child: Text('This handover is closed: ${a.statusLabel.toLowerCase()}.', style: Rp.strong));
    }
    return RpCard(
      color: Rp.amber,
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(who, style: Rp.serif(18)),
          const SizedBox(height: 8),
          Container(
            padding: const EdgeInsets.all(10),
            decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(10)),
            child: Text('${amount(a.quantity, a.unit)} of ${a.listing.title}. $line', style: const TextStyle(fontSize: 13.5)),
          ),
          const SizedBox(height: 14),
          if (code != null) ...[
            RpButton('Show QR code', icon: Icons.qr_code_2, onPressed: () => context.push('/handover/${a.id}/code?view=qr')),
            const _Or(),
            RpButton('Show 6-digit code', style: BtnStyle.white, onPressed: () => context.push('/handover/${a.id}/code?view=digits')),
          ] else if (a.canConfirmPickup) ...[
            RpButton('Scan QR code', icon: Icons.qr_code_scanner, onPressed: () => context.push('/scan')),
            const _Or(),
            RpButton('Enter 6-digit code', style: BtnStyle.white, onPressed: () => context.push('/handover/${a.id}/verify')),
          ] else if (a.task != null && context.session.user.isRider)
            RpButton('Open delivery steps', onPressed: () => context.push('/tasks/${a.task!['id']}'))
          else
            const Text(
              'Nothing to confirm right now.',
              textAlign: TextAlign.center,
              style: TextStyle(color: Rp.brown),
            ),
        ],
      ),
    );
  }
}

class _Or extends StatelessWidget {
  const _Or();

  @override
  Widget build(BuildContext context) => const Padding(
    padding: EdgeInsets.symmetric(vertical: 6),
    child: Text(
      'or',
      textAlign: TextAlign.center,
      style: TextStyle(color: Rp.brown, fontSize: 13),
    ),
  );
}

class _Steps extends StatelessWidget {
  const _Steps(this.a);

  final Allocation a;

  @override
  Widget build(BuildContext context) {
    final steps = [('Allocated', true), ('Volunteer', a.rider != null), ('Picked up', a.status == 'in_transit'), ('Delivered', a.isDone)];
    return Padding(
      padding: const EdgeInsets.only(bottom: 14),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          for (final (label, done) in steps)
            Expanded(
              child: Semantics(
                label: '$label, ${done ? 'done' : 'not yet'}',
                excludeSemantics: true,
                child: Column(
                  children: [
                    Icon(done ? Icons.check_circle : Icons.radio_button_unchecked, color: done ? Rp.green : Rp.line),
                    Text(
                      label,
                      style: TextStyle(fontSize: 12, fontWeight: done ? FontWeight.w700 : FontWeight.w400),
                      textAlign: TextAlign.center,
                    ),
                  ],
                ),
              ),
            ),
        ],
      ),
    );
  }
}

class _People extends StatelessWidget {
  const _People(this.a);

  final Allocation a;

  @override
  Widget build(BuildContext context) {
    final me = context.session.user.id;
    Widget row(String role, Party p, String? address) => Padding(
      padding: const EdgeInsets.symmetric(vertical: 6),
      child: Row(
        children: [
          CircleAvatar(backgroundColor: Rp.sage, foregroundColor: Rp.greenDark, child: Text(p.name.characters.first.toUpperCase())),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(p.id == me ? '${p.name} (you)' : p.name, style: Rp.strong),
                Text(address == null ? role : '$role · $address', style: Rp.small),
              ],
            ),
          ),
          if (p.phone != null && p.id != me)
            IconButton(
              tooltip: 'Call ${p.name}',
              icon: const Icon(Icons.call_outlined, color: Rp.greenDark),
              onPressed: () => launchUrl(Uri(scheme: 'tel', path: p.phone)),
            ),
        ],
      ),
    );
    return RpCard(
      child: Column(
        children: [
          row('Donor', a.donor, a.listing.address),
          row('Recipient', a.recipient, a.recipient.address),
          if (a.rider != null) row('Volunteer', a.rider!, null),
          if (a.isOpen && me == a.recipient.id && !a.isDelivery)
            Padding(
              padding: const EdgeInsets.only(top: 6),
              child: RpButton(
                'Directions to pickup',
                style: BtnStyle.outline,
                icon: Icons.directions_outlined,
                onPressed: () => openDirections(context, a.listing.lat, a.listing.lng),
              ),
            ),
        ],
      ),
    );
  }
}

/// One to five stars and an optional comment.
class RateCard extends StatefulWidget {
  const RateCard(this.allocationId, this.person, {super.key, required this.onDone});

  final int allocationId;
  final Map<String, dynamic> person;
  final Future<void> Function() onDone;

  @override
  State<RateCard> createState() => _RateCardState();
}

class _RateCardState extends State<RateCard> {
  int _score = 0;
  final _comment = TextEditingController();

  @override
  void dispose() {
    _comment.dispose();
    super.dispose();
  }

  Future<void> _send() async {
    final r = await guard(
      context,
      () => context.api.post('/allocations/${widget.allocationId}/ratings', {
        'ratee_id': widget.person['id'],
        'score': _score,
        if (_comment.text.trim().isNotEmpty) 'comment': _comment.text.trim(),
      }),
    );
    if (r == null || !mounted) return;
    toast(context, r['message']);
    await widget.onDone();
  }

  @override
  Widget build(BuildContext context) {
    final p = widget.person;
    if (p['rated'] == true) {
      return RpCard(
        child: Row(
          children: [
            const Icon(Icons.star_rounded, color: Rp.amberDeep),
            const SizedBox(width: 8),
            Expanded(child: Text('You rated ${p['name']}.')),
          ],
        ),
      );
    }
    return RpCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('How was ${p['name']}?', style: Rp.strong),
          Text(p['role_label'], style: Rp.small),
          Row(
            children: [
              for (var i = 1; i <= 5; i++)
                IconButton(
                  tooltip: plural(i, 'star'),
                  onPressed: () => setState(() => _score = i),
                  icon: Icon(i <= _score ? Icons.star_rounded : Icons.star_outline_rounded, color: Rp.amberDeep, size: 32),
                ),
            ],
          ),
          if (_score > 0) ...[
            TextField(
              controller: _comment,
              maxLength: 1000,
              minLines: 1,
              maxLines: 3,
              decoration: const InputDecoration(labelText: 'Comment (optional)', counterText: ''),
            ),
            const SizedBox(height: 10),
            RpButton('Send rating', onPressed: _send),
          ],
        ],
      ),
    );
  }
}
