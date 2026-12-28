import 'package:flutter_svg/flutter_svg.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../core/api.dart';
import '../core/format.dart';
import '../core/models.dart';
import '../core/theme.dart';
import 'common.dart';

/// Listing photo, or the drawn bowl when the donor added none.
class FoodPhoto extends StatelessWidget {
  const FoodPhoto(this.listing, {super.key, required this.width, required this.height, this.radius = 10, this.index = 0});

  final Listing listing;
  final double width;
  final double height;
  final double radius;
  final int index;

  @override
  Widget build(BuildContext context) {
    final drawn = SvgPicture.asset('assets/images/food-placeholder.svg', width: width, height: height, fit: BoxFit.cover, excludeFromSemantics: true);
    return ClipRRect(
      borderRadius: BorderRadius.circular(radius),
      child: SizedBox(
        width: width,
        height: height,
        child: listing.images.length <= index
            ? drawn
            : Image.network(
                imageUrl(listing.images[index]),
                fit: BoxFit.cover,
                semanticLabel: 'Photo of ${listing.title}',
                errorBuilder: (_, _, _) => drawn,
                webHtmlElementStrategy: WebHtmlElementStrategy.fallback,
              ),
      ),
    );
  }
}

class ExpiryText extends StatelessWidget {
  const ExpiryText(this.listing, {super.key});

  final Listing listing;

  @override
  Widget build(BuildContext context) {
    final soon = listing.expiresAt.difference(DateTime.now()).inMinutes < 120;
    return Countdown(
      listing.expiresAt,
      prefix: 'Eat within ',
      expired: 'Expired',
      style: Rp.small.copyWith(color: soon ? Rp.red : Rp.muted, fontWeight: FontWeight.w600),
    );
  }
}

/// Donor's row: photo, title, quantity, status.
class DonorListingCard extends StatelessWidget {
  const DonorListingCard(this.listing, {super.key});

  final Listing listing;

  @override
  Widget build(BuildContext context) => RpCard(
    onTap: () => context.push('/listings/${listing.id}'),
    padding: const EdgeInsets.all(10),
    child: Row(
      children: [
        FoodPhoto(listing, width: 54, height: 54),
        const SizedBox(width: 12),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(listing.title, style: Rp.strong, maxLines: 2, overflow: TextOverflow.ellipsis),
              Text(
                listing.isClaimable
                    ? '${listing.remaining} of ${amount(listing.quantity, listing.unit)} left'
                    : '${amount(listing.quantity, listing.unit)} · ${ago(listing.createdAt)}',
                style: Rp.small,
              ),
              if (listing.isClaimable) ExpiryText(listing),
            ],
          ),
        ),
        const SizedBox(width: 8),
        ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 110),
          child: listing.pendingClaims > 0 && listing.isClaimable
              ? Pill(plural(listing.pendingClaims, 'request'))
              : StatusPill(listing.status, listing.statusLabel),
        ),
      ],
    ),
  );
}

/// Recipient's nearby card; every second one is sage, as in the reference.
class FoodCard extends StatelessWidget {
  const FoodCard(this.listing, {super.key, this.sage = false});

  final Listing listing;
  final bool sage;

  @override
  Widget build(BuildContext context) => RpCard(
    color: sage ? Rp.sage : Colors.white,
    border: sage ? const Color(0xFFCFD8C0) : Rp.lineSoft,
    onTap: () => context.push('/food/${listing.id}'),
    child: Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        FoodPhoto(listing, width: 60, height: 60),
        const SizedBox(width: 12),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(child: Text(listing.title, style: Rp.strong)),
                  const SizedBox(width: 6),
                  if (listing.distanceKm != null) Pill('${listing.distanceKm} km', bg: Rp.blueSoft, fg: Rp.blue),
                ],
              ),
              const SizedBox(height: 2),
              Text(listing.donorName, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600)),
              Text('${amount(listing.remaining, listing.unit)} left${listing.needsDelivery ? ' · volunteer brings it' : ''}', style: Rp.small),
              ExpiryText(listing),
            ],
          ),
        ),
      ],
    ),
  );
}

/// Volunteer's view of donated food that has no delivery request yet.
class NearbyFoodCard extends StatelessWidget {
  const NearbyFoodCard(this.listing, {super.key});

  final Listing listing;

  @override
  Widget build(BuildContext context) => RpCard(
    child: Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        FoodPhoto(listing, width: 60, height: 60),
        const SizedBox(width: 12),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(child: Text(listing.title, style: Rp.strong)),
                  const SizedBox(width: 6),
                  if (listing.distanceKm != null) Pill('${listing.distanceKm} km', bg: Rp.blueSoft, fg: Rp.blue),
                ],
              ),
              const SizedBox(height: 2),
              Text(listing.donorName, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600)),
              Text(listing.address, style: Rp.small),
              Text('${listing.remaining} of ${amount(listing.quantity, listing.unit)} left · ${listing.statusLabel}', style: Rp.small),
              ExpiryText(listing),
              Text(
                listing.pendingClaims > 0 ? '${plural(listing.pendingClaims, 'request')} being decided' : 'Waiting for a recipient',
                style: Rp.small.copyWith(color: Rp.brown, fontWeight: FontWeight.w600),
              ),
            ],
          ),
        ),
      ],
    ),
  );
}

/// Open or past handover, for donors, recipients and administrators.
class HandoverCard extends StatelessWidget {
  const HandoverCard(this.a, {super.key, required this.other, this.footer});

  final Allocation a;

  /// Who is on the other side, from the viewer's position.
  final String other;
  final Widget? footer;

  @override
  Widget build(BuildContext context) => RpCard(
    onTap: () => context.push('/handover/${a.id}'),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Expanded(child: Text(other, style: Rp.strong)),
            const SizedBox(width: 8),
            StatusPill(a.status, a.statusLabel),
          ],
        ),
        const SizedBox(height: 2),
        Text('${a.listing.title} · ${amount(a.quantity, a.unit)}', style: const TextStyle(fontSize: 13.5)),
        if (a.isOpen && a.deadline != null && a.status != 'in_transit')
          Countdown(
            a.deadline!,
            prefix: 'Collect within ',
            expired: 'Collection is overdue',
            style: Rp.small.copyWith(fontWeight: FontWeight.w600),
          )
        else
          Text(dateTime(a.completedAt ?? a.updatedAt), style: Rp.small),
        if (footer != null) Padding(padding: const EdgeInsets.only(top: 10), child: footer),
      ],
    ),
  );
}

/// Pages of a Laravel paginated endpoint with a "Show more" button.
class PagedList extends StatefulWidget {
  const PagedList({super.key, required this.path, this.query = const {}, required this.itemBuilder, required this.empty});

  final String path;
  final Map<String, String?> query;
  final Widget Function(Json item, Future<void> Function() reload) itemBuilder;
  final Widget empty;

  @override
  State<PagedList> createState() => PagedListState();
}

class PagedListState extends State<PagedList> {
  final _items = <Json>[];
  int _page = 0;
  int _last = 1;
  Object? _error;
  bool _busy = true;
  int _run = 0;

  @override
  void initState() {
    super.initState();
    _fetch(1);
  }

  @override
  void didUpdateWidget(PagedList oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.path != widget.path || oldWidget.query.toString() != widget.query.toString()) reload();
  }

  Future<void> reload() => _fetch(1);

  Future<void> _fetch(int page) async {
    final run = ++_run;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final r = await context.api.get(widget.path, query: {...widget.query, 'page': '$page'});
      if (!mounted || run != _run) return;
      setState(() {
        if (page == 1) _items.clear();
        _items.addAll((r['data'] as List).cast<Json>());
        _page = page;
        _last = r['meta']['last_page'];
        _busy = false;
      });
    } on ApiException catch (e) {
      if (!mounted || run != _run) return;
      setState(() {
        _error = e;
        _busy = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.stretch,
    children: [
      if (_items.isEmpty && !_busy && _error == null) widget.empty,
      for (final item in _items) widget.itemBuilder(item, reload),
      if (_error != null) ErrorState(_error!, onRetry: () => _fetch(_items.isEmpty ? 1 : _page + 1)),
      if (_busy)
        const Padding(
          padding: EdgeInsets.all(24),
          child: Center(child: CircularProgressIndicator(color: Rp.green)),
        )
      else if (_page < _last && _error == null)
        PillButton('Show more', onPressed: () => _fetch(_page + 1)),
    ],
  );
}

/// Simple bar chart with the value above each bar, as in the reference.
class BarChart extends StatelessWidget {
  const BarChart({super.key, required this.title, required this.labels, required this.values});

  final String title;
  final List<String> labels;
  final List<int> values;

  @override
  Widget build(BuildContext context) {
    final top = values.fold(0, (a, b) => a > b ? a : b);
    return RpCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(title, style: Rp.strong),
          const SizedBox(height: 12),
          Semantics(
            label: [for (var i = 0; i < labels.length; i++) '${labels[i]}: ${values[i]}'].join(', '),
            excludeSemantics: true,
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.end,
              children: [
                for (var i = 0; i < values.length; i++)
                  Expanded(
                    child: Column(
                      children: [
                        Text(values[i] == 0 ? '' : count(values[i]), style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600)),
                        const SizedBox(height: 3),
                        Container(
                          height: top == 0 ? 3 : 3 + 105 * values[i] / top,
                          width: 28,
                          decoration: BoxDecoration(
                            color: values[i] == 0 ? Rp.lineSoft : Rp.bar,
                            borderRadius: const BorderRadius.vertical(top: Radius.circular(5)),
                          ),
                        ),
                        const SizedBox(height: 6),
                        Text(labels[i].split(' ').first, style: const TextStyle(fontSize: 11, color: Rp.muted)),
                      ],
                    ),
                  ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

/// Icon, title, hint and chevron: opens another screen.
class LinkCard extends StatelessWidget {
  const LinkCard(this.icon, this.title, {super.key, this.hint, required this.onTap, this.badge});

  final IconData icon;
  final String title;
  final String? hint;
  final String? badge;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => RpCard(
    onTap: onTap,
    child: Row(
      children: [
        Icon(icon, color: Rp.brown),
        const SizedBox(width: 14),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(title, style: Rp.strong),
              if (hint != null) Text(hint!, style: Rp.small),
            ],
          ),
        ),
        if (badge != null) Pill(badge!),
        const Icon(Icons.chevron_right, color: Rp.muted),
      ],
    ),
  );
}

/// Food-safety facts shared by several screens.
class SafetyCard extends StatelessWidget {
  const SafetyCard(this.l, {super.key});

  final Listing l;

  @override
  Widget build(BuildContext context) {
    final tags = context.session.meta.options('dietary_tags');
    return RpCard(
      color: Colors.white,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text('Food safety', style: Rp.strong),
          const SizedBox(height: 4),
          KeyValue('Eat before', dateTime(l.expiresAt)),
          if (l.preparedAt != null) KeyValue('Prepared', dateTime(l.preparedAt!)),
          KeyValue('Storage', l.storageLabel),
          KeyValue('Allergens', l.allergens ?? 'None declared'),
          if (l.tags.isNotEmpty) KeyValue('Dietary', l.tags.map((t) => tags[t] ?? t).join(', ')),
        ],
      ),
    );
  }
}

class Timeline extends StatelessWidget {
  const Timeline(this.events, {super.key});

  final List<Json> events;

  @override
  Widget build(BuildContext context) => RpCard(
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const Text('What happened', style: Rp.strong),
        for (final e in events)
          Padding(
            padding: const EdgeInsets.only(top: 10),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Padding(
                  padding: EdgeInsets.only(top: 4),
                  child: Icon(Icons.circle, size: 9, color: Rp.green),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Text.rich(
                    TextSpan(
                      children: [
                        TextSpan(
                          text: '${e['label']}',
                          style: const TextStyle(fontWeight: FontWeight.w600),
                        ),
                        if (e['actor'] != null) TextSpan(text: ' by ${e['actor']}'),
                        TextSpan(text: '\n${dateTime(DateTime.parse(e['at']).toLocal())}', style: Rp.small),
                      ],
                    ),
                    style: const TextStyle(fontSize: 13.5),
                  ),
                ),
              ],
            ),
          ),
      ],
    ),
  );
}
