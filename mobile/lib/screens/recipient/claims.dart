import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../core/format.dart';
import '../../core/models.dart';
import '../../core/theme.dart';
import '../../widgets/cards.dart';
import '../../widgets/common.dart';
import 'food.dart';

/// Every request and what came of it.
class ClaimsScreen extends StatefulWidget {
  const ClaimsScreen({super.key});

  @override
  State<ClaimsScreen> createState() => _ClaimsScreenState();
}

class _ClaimsScreenState extends State<ClaimsScreen> {
  final _list = GlobalKey<PagedListState>();

  @override
  Widget build(BuildContext context) => RpPage(
    title: 'Donation history',
    back: false,
    trailing: const Bell(),
    onRefresh: () async => _list.currentState?.reload(),
    children: [
      PagedList(
        key: _list,
        path: '/recipient/claims',
        empty: const EmptyState('No donations yet', hint: 'Food you request appears here.', icon: Icons.history),
        itemBuilder: (j, reload) {
          final c = Claim(j);
          final a = c.allocation;
          return RpCard(
            onTap: () => context.push(a == null ? '/food/${c.listing.id}' : '/handover/${a['id']}'),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Expanded(child: Text(c.listing.donorName, style: Rp.strong)),
                    StatusPill(a?['status'] ?? c.status, a?['status_label'] ?? c.statusLabel),
                  ],
                ),
                Text('${c.listing.title} · ${amount(a?['quantity'] ?? c.quantity, c.listing.unit)}'),
                Text(dateTime(c.createdAt), style: Rp.small),
                if (c.canCancel)
                  Padding(
                    padding: const EdgeInsets.only(top: 10),
                    child: CancelClaimButton(c.id, onDone: reload),
                  ),
              ],
            ),
          );
        },
      ),
    ],
  );
}
