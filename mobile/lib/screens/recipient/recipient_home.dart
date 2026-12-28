import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../core/api.dart';
import '../../core/format.dart';
import '../../core/models.dart';
import '../../core/theme.dart';
import '../../widgets/cards.dart';
import '../../widgets/common.dart';
import '../../widgets/forms.dart';

class RecipientHome extends StatefulWidget {
  const RecipientHome({super.key});

  @override
  State<RecipientHome> createState() => _RecipientHomeState();
}

class _RecipientHomeState extends State<RecipientHome> {
  @override
  Widget build(BuildContext context) {
    final u = context.session.user;
    return Loader<Json>(
      load: () async => (await context.api.get('/recipient/home'))['data'],
      poll: const Duration(seconds: 20),
      loading: RpPage(
        title: u.displayName,
        back: false,
        children: const [Center(child: CircularProgressIndicator(color: Rp.green))],
      ),
      builder: (context, d, reload) {
        final nearby = (d['nearby'] as List).map((j) => Listing(j)).toList();
        final open = (d['open'] as List).map((j) => Allocation(j)).toList();
        final pending = (d['pending'] as List).map((j) => Claim(j)).toList();
        return RpPage(
          title: u.displayName,
          back: false,
          trailing: const Bell(),
          onRefresh: reload,
          children: [
            _Urgent(onTap: () => context.go('/food?urgent=1')),
            if (open.isNotEmpty) ...[const SectionTitle('Your food'), for (final a in open) HandoverCard(a, other: a.donor.name)],
            if (pending.isNotEmpty) ...[
              const SectionTitle('Waiting for an answer'),
              for (final c in pending)
                RpCard(
                  onTap: () => context.push('/food/${c.listing.id}'),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(c.listing.title, style: Rp.strong),
                      if (c.listing.windowEndsAt != null)
                        Countdown(c.listing.windowEndsAt!, prefix: 'Shared out in ', expired: 'Being shared out now', style: Rp.small),
                    ],
                  ),
                ),
            ],
            SectionTitle('Nearby listings', action: 'See all', onAction: () => context.go('/food')),
            Text('You can take ${count(d['capacity_left'])} more meals today.', style: Rp.small),
            const SizedBox(height: 10),
            if (nearby.isEmpty) const EmptyState('No food nearby right now', hint: 'We will notify you when something is listed.'),
            for (final (i, l) in nearby.indexed) FoodCard(l, sage: i.isEven),
            const SizedBox(height: 6),
            PickerField('Looking for something?', text: null, hint: 'Search food near you', icon: Icons.search, onTap: () => context.go('/food')),
          ],
        );
      },
    );
  }
}

/// The reference shows an emergency request here. The server has no such request,
/// so this opens food that is allocated instantly because its time is short.
class _Urgent extends StatelessWidget {
  const _Urgent({required this.onTap});

  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => RpCard(
    color: Rp.green,
    border: Rp.green,
    onTap: onTap,
    child: Row(
      children: [
        const Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                'Need food right now?',
                style: TextStyle(color: Colors.white, fontWeight: FontWeight.w700, fontSize: 16),
              ),
              Text('See food that must go soon. It is given out instantly.', style: TextStyle(color: Colors.white, fontSize: 13)),
            ],
          ),
        ),
        const SizedBox(width: 10),
        Container(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
          decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(10)),
          child: const Text(
            'Show food',
            style: TextStyle(color: Rp.red, fontWeight: FontWeight.w700),
          ),
        ),
      ],
    ),
  );
}
