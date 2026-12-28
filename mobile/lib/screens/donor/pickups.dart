import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../core/api.dart';
import '../../core/models.dart';
import '../../core/theme.dart';
import '../../widgets/cards.dart';
import '../../widgets/common.dart';

/// Open and past handovers. For supershops this is the "Reservations" tab.
class PickupsScreen extends StatelessWidget {
  const PickupsScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final shop = context.session.user.isSupershop;
    final title = shop ? 'Verified reservations' : 'Pickups';
    return Loader<Json>(
      load: () async => (await context.api.get('/donor/handovers'))['data'],
      poll: const Duration(seconds: 20),
      loading: RpPage(
        title: title,
        back: !shop,
        children: const [Center(child: CircularProgressIndicator(color: Rp.green))],
      ),
      builder: (context, d, reload) {
        final open = (d['open'] as List).map((j) => Allocation(j)).toList();
        final recent = (d['recent'] as List).map((j) => Allocation(j)).toList();
        return RpPage(
          title: title,
          back: !shop,
          trailing: const Bell(),
          onRefresh: reload,
          children: [
            if (open.isEmpty)
              const EmptyState('No pickups waiting', hint: 'When food is given to someone, it appears here.', icon: Icons.receipt_long_outlined),
            for (final a in open)
              HandoverCard(
                a,
                other: a.recipient.name,
                footer: Row(
                  children: [
                    Expanded(
                      child: RpButton('Details', compact: true, style: BtnStyle.outline, onPressed: () => context.push('/handover/${a.id}')),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: a.isDelivery
                          ? RpButton('Show code', compact: true, onPressed: a.status == 'rider_assigned' ? () => context.push('/handover/${a.id}/code') : null)
                          : RpButton('Verify', compact: true, onPressed: () => context.push('/handover/${a.id}/verify')),
                    ),
                  ],
                ),
              ),
            if (recent.isNotEmpty) const SectionTitle('Earlier'),
            for (final a in recent) HandoverCard(a, other: a.recipient.name),
          ],
        );
      },
    );
  }
}
