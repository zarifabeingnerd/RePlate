import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../core/api.dart';
import '../../core/format.dart';
import '../../core/theme.dart';
import '../../widgets/cards.dart';
import '../../widgets/common.dart';

/// Platform numbers and what needs an administrator today.
class AdminOverview extends StatelessWidget {
  const AdminOverview({super.key});

  @override
  Widget build(BuildContext context) => Loader<Json>(
    load: () async => (await context.api.get('/admin/overview'))['data'],
    poll: const Duration(seconds: 60),
    loading: const RpPage(
      title: 'Overview',
      back: false,
      children: [Center(child: CircularProgressIndicator(color: Rp.green))],
    ),
    builder: (context, d, reload) {
      final s = d['stats'] as Json;
      final users = s['users'] as Json;
      final series = d['series'] as Json;
      return RpPage(
        title: 'Overview',
        back: false,
        trailing: const Bell(),
        onRefresh: reload,
        children: [
          Pair(StatTile(count(s['meals']), 'meals saved'), StatTile('${s['co2']} kg', 'CO₂e avoided', amber: true)),
          const SectionTitle('Needs attention'),
          LinkCard(
            Icons.verified_user_outlined,
            'Accounts to verify',
            hint: '${plural(d['pending_verifications'], 'document')} waiting',
            badge: '${users['pending']}',
            onTap: () => context.go('/people?status=pending'),
          ),
          LinkCard(
            Icons.flag_outlined,
            'Reports and disputes',
            hint: 'Open and being investigated',
            badge: '${s['open_reports']}',
            onTap: () => context.push('/admin/reports'),
          ),
          LinkCard(Icons.delivery_dining_outlined, 'Active deliveries', badge: '${s['active_tasks']}', onTap: () => context.go('/activity')),
          LinkCard(
            Icons.campaign_outlined,
            'Announcements',
            hint: 'Send a message to everyone or one group',
            onTap: () => context.push('/admin/announcements'),
          ),
          const SizedBox(height: 4),
          BarChart(title: 'Meals saved per month', labels: (series['labels'] as List).cast<String>(), values: (series['meals'] as List).cast<int>()),
          RpCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text('Platform', style: Rp.strong),
                KeyValue('Donors', '${users['donor']}'),
                KeyValue('Recipients', '${users['recipient']}'),
                KeyValue('Volunteers', '${users['rider']}'),
                KeyValue('Completed donations', count(s['donations'])),
                KeyValue('Food rescued', '${s['kg']} kg'),
                KeyValue('Handovers completed', s['success_rate'] == null ? null : '${s['success_rate']}%'),
              ],
            ),
          ),
          if ((d['top_donors'] as List).isNotEmpty)
            RpCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text('Top donors', style: Rp.strong),
                  for (final t in d['top_donors'] as List) KeyValue(t['name'], '${count(t['meals'])} meals'),
                ],
              ),
            ),
        ],
      );
    },
  );
}
