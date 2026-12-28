import 'package:flutter_svg/flutter_svg.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../core/api.dart';
import '../../core/format.dart';
import '../../core/models.dart';
import '../../core/theme.dart';
import '../../widgets/cards.dart';
import '../../widgets/common.dart';
import '../../widgets/map_view.dart';

Future<Listing> _load(BuildContext context, int id) async => Listing((await context.api.get('/donor/listings/$id'))['data']);

/// The donor's view of one listing: requests, who received it, history.
class ListingDetailScreen extends StatelessWidget {
  const ListingDetailScreen({super.key, required this.id});

  final int id;

  @override
  Widget build(BuildContext context) => Loader<Listing>(
    key: ValueKey(id),
    load: () => _load(context, id),
    poll: const Duration(seconds: 15),
    loading: const RpPage(
      title: 'Listing',
      children: [Center(child: CircularProgressIndicator(color: Rp.green))],
    ),
    builder: (context, l, reload) {
      final waiting = l.claims.where((c) => c.isPending).toList();
      final given = l.claims.where((c) => c.allocation != null).toList();
      return RpPage(
        title: l.title,
        fallback: '/listings',
        onRefresh: reload,
        children: [
          _Photos(l),
          const SizedBox(height: 14),
          Row(
            children: [
              StatusPill(l.status, l.statusLabel),
              const SizedBox(width: 10),
              Expanded(child: l.isClaimable ? ExpiryText(l) : Text('Listed ${ago(l.createdAt)}', style: Rp.small)),
            ],
          ),
          const SizedBox(height: 14),
          Pair(
            StatTile('${l.remaining} / ${l.quantity}', '${l.unit} left'),
            StatTile('${waiting.length}', waiting.length == 1 ? 'request waiting' : 'requests waiting', amber: true),
          ),
          if (l.isClaimable && l.inWindow)
            RpCard(
              color: Rp.sage,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Countdown(l.windowEndsAt!, prefix: 'Requests are shared out in ', expired: 'Sharing out requests now', style: Rp.strong),
                  const Text('Then food goes to recipients by need, distance and what they received before.', style: Rp.small),
                  if (waiting.isNotEmpty) ...[
                    const SizedBox(height: 10),
                    RpButton(
                      'Share out now',
                      onPressed: () async {
                        final r = await guard(context, () => context.api.post('/donor/listings/${l.id}/allocate'));
                        if (r != null && context.mounted) toast(context, r['message']);
                        await reload();
                      },
                    ),
                  ],
                ],
              ),
            ),
          if (given.isNotEmpty) ...[
            const SectionTitle('Given to'),
            for (final c in given)
              RpCard(
                onTap: () => context.push('/handover/${c.allocation!['id']}'),
                child: Row(
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(c.recipient?['name'] ?? '', style: Rp.strong),
                          Text(amount(c.allocation!['quantity'], l.unit), style: Rp.small),
                        ],
                      ),
                    ),
                    StatusPill(c.allocation!['status'], c.allocation!['status_label']),
                    const Icon(Icons.chevron_right, color: Rp.muted),
                  ],
                ),
              ),
          ],
          if (waiting.isNotEmpty) ...[
            const SectionTitle('Waiting requests'),
            for (final c in waiting)
              RpCard(
                child: Row(
                  children: [
                    Expanded(child: Text(c.recipient?['name'] ?? '', style: Rp.strong)),
                    Text('${amount(c.quantity, l.unit)}${c.distanceKm == null ? '' : ' · ${c.distanceKm!.toStringAsFixed(1)} km'}', style: Rp.small),
                  ],
                ),
              ),
          ],
          if (l.isClaimable && l.matches.isNotEmpty)
            LinkCard(
              Icons.groups_outlined,
              'Best matches',
              hint: '${plural(l.matches.length, 'recipient')} nearby can use this',
              onTap: () => context.push('/listings/${l.id}/matches'),
            ),
          SafetyCard(l),
          RpCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text('Pickup', style: Rp.strong),
                Text(l.address),
                if (l.instructions != null) Text(l.instructions!, style: Rp.small),
                if (l.description != null) ...[const SizedBox(height: 8), const Text('Description', style: Rp.strong), Text(l.description!)],
              ],
            ),
          ),
          MapView(points: [MapPoint.pickup(l.lat, l.lng)], height: 150),
          Timeline(l.events),
          if (l.canEdit)
            RpButton(
              'Edit listing',
              style: BtnStyle.outline,
              onPressed: () async {
                await context.push('/listings/${l.id}/edit', extra: l);
                await reload();
              },
            ),
          if (l.isClaimable || l.status == 'allocated') ...[
            const SizedBox(height: 10),
            RpButton(
              'Cancel listing',
              style: BtnStyle.danger,
              onPressed: () async {
                final reason = await askText(
                  context,
                  'Cancel this listing?',
                  label: 'Reason (optional)',
                  action: 'Cancel listing',
                  required: false,
                  danger: true,
                );
                if (reason == null || !context.mounted) return;
                final r = await guard(context, () => context.api.post('/donor/listings/${l.id}/cancel', {if (reason.isNotEmpty) 'reason': reason}));
                if (r != null && context.mounted) toast(context, r['message']);
                await reload();
              },
            ),
          ],
        ],
      );
    },
  );
}

class _Photos extends StatelessWidget {
  const _Photos(this.l);

  final Listing l;

  @override
  Widget build(BuildContext context) => SizedBox(
    height: 180,
    child: l.images.length < 2
        ? FoodPhoto(l, width: double.infinity, height: 180, radius: 14)
        : PageView(
            children: [for (var i = 0; i < l.images.length; i++) FoodPhoto(l, width: double.infinity, height: 180, radius: 14, index: i)],
          ),
  );
}

/// Shown right after listing: the globe while matches load, then the ranked recipients.
class MatchesScreen extends StatefulWidget {
  const MatchesScreen({super.key, required this.id});

  final int id;

  @override
  State<MatchesScreen> createState() => _MatchesScreenState();
}

class _MatchesScreenState extends State<MatchesScreen> {
  String _q = '';

  @override
  Widget build(BuildContext context) => Loader<Listing>(
    load: () => _load(context, widget.id),
    loading: Scaffold(
      body: Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Text('Finding matches', style: Rp.serif(20, color: Rp.greenDark)),
            const SizedBox(height: 16),
            SvgPicture.asset('assets/images/globe.svg', width: 220, excludeFromSemantics: true),
          ],
        ),
      ),
    ),
    builder: (context, l, _) {
      final matches = l.matches.where((m) => (m['name'] as String).toLowerCase().contains(_q.toLowerCase())).toList();
      return RpPage(
        title: 'Best matches found',
        fallback: '/listings/${l.id}',
        children: [
          const Text(
            'Ranked by need, distance and what each received lately. The best matches have been notified.',
            style: TextStyle(color: Rp.greenDark, fontSize: 13.5),
          ),
          const SizedBox(height: 14),
          if (l.matches.length > 1)
            Padding(
              padding: const EdgeInsets.only(bottom: 14),
              child: TextField(
                onChanged: (v) => setState(() => _q = v),
                decoration: const InputDecoration(
                  hintText: 'Search matches',
                  prefixIcon: Icon(Icons.search, color: Rp.greenDark),
                ),
              ),
            ),
          if (matches.isEmpty)
            EmptyState(
              l.matches.isEmpty ? 'No recipients nearby yet' : 'No match with that name',
              hint: l.matches.isEmpty ? 'Your listing is live. Recipients can still find and request it.' : null,
              icon: Icons.groups_outlined,
            ),
          for (final m in matches) _MatchCard(m),
          const SizedBox(height: 8),
          RpButton('View listing', onPressed: () => context.pushReplacement('/listings/${l.id}')),
        ],
      );
    },
  );
}

class _MatchCard extends StatelessWidget {
  const _MatchCard(this.m);

  final Json m;

  @override
  Widget build(BuildContext context) => RpCard(
    color: Colors.white,
    child: Row(
      children: [
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text.rich(
                TextSpan(
                  text: '${m['name']} ',
                  children: const [
                    WidgetSpan(
                      alignment: PlaceholderAlignment.middle,
                      child: Icon(Icons.verified, size: 17, color: Rp.green, semanticLabel: 'Verified'),
                    ),
                  ],
                ),
                style: Rp.strong,
              ),
              Text('${m['type'] ?? 'Recipient'} · ${m['distance_km']} km away', style: Rp.small),
            ],
          ),
        ),
        const SizedBox(width: 8),
        Pill('Score ${(m['score'] as num).round()}', bg: Rp.mint, fg: Rp.greenDark),
      ],
    ),
  );
}
