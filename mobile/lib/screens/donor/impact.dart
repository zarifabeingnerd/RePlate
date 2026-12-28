import 'package:material_ui/material_ui.dart';
import 'package:share_plus/share_plus.dart';

import '../../core/api.dart';
import '../../core/format.dart';
import '../../core/theme.dart';
import '../../widgets/cards.dart';
import '../../widgets/common.dart';
import '../../widgets/forms.dart';

/// Impact numbers and CSR certificates ("Reports" for supershops).
class ImpactScreen extends StatelessWidget {
  const ImpactScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final shop = context.session.user.isSupershop;
    final title = shop ? 'CSR and sustainability report' : 'Your impact';
    return Loader<Json>(
      load: () async => (await context.api.get('/donor/impact'))['data'],
      loading: RpPage(
        title: title,
        back: false,
        children: const [Center(child: CircularProgressIndicator(color: Rp.green))],
      ),
      builder: (context, d, reload) {
        final s = d['stats'] as Json;
        final series = d['series'] as Json;
        final categories = (d['categories'] as List).cast<Json>();
        final certificates = (d['certificates'] as List).cast<Json>();
        return RpPage(
          title: title,
          back: false,
          trailing: const Bell(),
          onRefresh: reload,
          children: [
            Pair(StatTile(count(s['meals']), 'meals saved'), StatTile('${s['co2']} kg', 'CO₂e avoided', amber: true)),
            BarChart(title: 'Meals saved per month', labels: (series['labels'] as List).cast<String>(), values: (series['meals'] as List).cast<int>()),
            RpCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text('All time', style: Rp.strong),
                  KeyValue('Food rescued', '${s['kg']} kg'),
                  KeyValue('Completed donations', count(s['donations'])),
                  KeyValue('Recipients served', count(s['recipients_served'])),
                  for (final c in categories) KeyValue(c['name'], '${count(c['meals'])} meals'),
                ],
              ),
            ),
            const SectionTitle('Certificates'),
            const Text('A PDF for your CSR report. Anyone can check its code on the website.', style: Rp.small),
            const SizedBox(height: 10),
            _Issue(onIssued: reload),
            if (certificates.isEmpty) const EmptyState('No certificates yet', icon: Icons.workspace_premium_outlined),
            for (final c in certificates) _Certificate(c),
          ],
        );
      },
    );
  }
}

class _Issue extends StatefulWidget {
  const _Issue({required this.onIssued});

  final Future<void> Function() onIssued;

  @override
  State<_Issue> createState() => _IssueState();
}

class _IssueState extends State<_Issue> {
  DateTimeRange? _range;

  Future<void> _pick() async {
    final now = DateTime.now();
    final r = await showDateRangePicker(context: context, firstDate: DateTime(now.year - 5), lastDate: now, initialDateRange: _range);
    if (r != null) setState(() => _range = r);
  }

  Future<void> _issue() async {
    final range = _range ?? DateTimeRange(start: DateTime(DateTime.now().year), end: DateTime.now());
    final r = await guard(context, () => context.api.post('/donor/certificates', {'period_start': isoDay(range.start), 'period_end': isoDay(range.end)}));
    if (r == null || !mounted) return;
    toast(context, r['message']);
    await widget.onIssued();
  }

  @override
  Widget build(BuildContext context) => Column(
    children: [
      PickerField(
        'Period',
        text: _range == null ? 'This year so far' : '${dateOnly(_range!.start)} to ${dateOnly(_range!.end)}',
        icon: Icons.date_range,
        onTap: _pick,
      ),
      RpButton('Create certificate', icon: Icons.workspace_premium_outlined, onPressed: _issue),
      const SizedBox(height: 16),
    ],
  );
}

class _Certificate extends StatelessWidget {
  const _Certificate(this.c);

  final Json c;

  Future<void> _download(BuildContext context) async {
    final bytes = await guard(context, () => context.api.bytes('/donor/certificates/${c['id']}/download'));
    if (bytes == null) return;
    final name = 'replate-certificate-${c['code']}.pdf';
    await SharePlus.instance.share(
      ShareParams(
        files: [XFile.fromData(bytes, mimeType: 'application/pdf', name: name)],
        fileNameOverrides: [name],
        subject: 'RePlate impact certificate ${c['code']}',
      ),
    );
  }

  @override
  Widget build(BuildContext context) => RpCard(
    color: Colors.white,
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            const Icon(Icons.workspace_premium, color: Rp.amberDeep),
            const SizedBox(width: 8),
            Expanded(child: Text(c['code'], style: Rp.strong)),
          ],
        ),
        const SizedBox(height: 4),
        KeyValue('Period', '${dateOnly(DateTime.parse(c['period_start']))} to ${dateOnly(DateTime.parse(c['period_end']))}'),
        KeyValue('Meals saved', count(c['meals_saved'])),
        KeyValue('Food rescued', '${c['weight_kg']} kg'),
        KeyValue('CO₂e avoided', '${c['co2_kg']} kg'),
        const SizedBox(height: 10),
        RpButton('Download PDF', icon: Icons.download_outlined, onPressed: () => _download(context)),
      ],
    ),
  );
}
