import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../core/api.dart';
import '../../core/format.dart';
import '../../core/models.dart';
import '../../core/theme.dart';
import '../../widgets/cards.dart';
import '../../widgets/common.dart';

/// Donor home; grocery donors get the supershop layout.
class DonorHome extends StatelessWidget {
  const DonorHome({super.key});

  @override
  Widget build(BuildContext context) {
    final u = context.session.user;
    return Loader<Json>(
      load: () async => (await context.api.get('/donor/home'))['data'],
      poll: const Duration(seconds: 30),
      loading: RpPage(
        title: '${greeting()}, ${u.displayName}',
        back: false,
        children: const [Center(child: CircularProgressIndicator(color: Rp.green))],
      ),
      builder: (context, d, reload) {
        final stats = d['stats'] as Json;
        final active = (d['active'] as List).map((j) => Listing(j)).toList();
        final handovers = (d['handovers'] as List).map((j) => Allocation(j)).toList();
        return RpPage(
          title: u.isSupershop ? 'Welcome back, ${u.displayName}' : '${greeting()}, ${u.displayName}',
          back: false,
          trailing: const Bell(),
          onRefresh: reload,
          children: [
            if (u.isSupershop)
              Pair(
                StatTile(count(stats['listings_active']), 'items listed', onTap: () => context.push('/listings')),
                StatTile(count(stats['pending_handovers']), 'waiting for pickup', amber: true, onTap: () => context.go('/pickups')),
              )
            else
              Pair(
                StatTile(count(stats['meals']), 'meals saved', onTap: () => context.go('/impact')),
                StatTile(count(stats['listings_active']), 'active listings', amber: true, onTap: () => context.go('/listings')),
              ),
            RpButton('New food listing', style: BtnStyle.amber, icon: Icons.add, onPressed: () => context.push('/listings/new')),
            const SizedBox(height: 16),
            if (u.isSupershop) ...[
              LinkCard(
                Icons.receipt_long_outlined,
                'Verified reservations',
                hint: 'Confirm pickups with a QR or 6-digit code',
                badge: handovers.isEmpty ? null : '${handovers.length}',
                onTap: () => context.go('/pickups'),
              ),
              LinkCard(Icons.list_alt_outlined, 'All listings', hint: 'Track, edit or cancel surplus items', onTap: () => context.push('/listings')),
              LinkCard(Icons.bar_chart, 'CSR and sustainability report', hint: 'Meals, CO₂e and certificates', onTap: () => context.go('/impact')),
            ] else if (handovers.isNotEmpty) ...[
              SectionTitle('Upcoming pickups', action: 'See all', onAction: () => context.push('/pickups')),
              for (final a in handovers.take(3)) HandoverCard(a, other: a.recipient.name),
            ],
            SectionTitle('Active listings', action: 'See all', onAction: () => u.isSupershop ? context.push('/listings') : context.go('/listings')),
            if (active.isEmpty)
              const EmptyState('Nothing listed right now', hint: 'List surplus food and we will tell recipients near you.')
            else
              for (final l in active) DonorListingCard(l),
            Row(
              children: [
                Expanded(
                  child: RpButton('List several', style: BtnStyle.outline, onPressed: () => context.push('/listings/bulk')),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: RpButton('Repeating', style: BtnStyle.outline, onPressed: () => context.push('/recurring')),
                ),
              ],
            ),
          ],
        );
      },
    );
  }
}
