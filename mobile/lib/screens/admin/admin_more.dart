import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../core/format.dart';
import '../../core/models.dart';
import '../../core/theme.dart';
import '../../widgets/cards.dart';
import '../../widgets/common.dart';
import '../../widgets/forms.dart';

/// Handovers and listings across the platform.
class ActivityScreen extends StatefulWidget {
  const ActivityScreen({super.key});

  @override
  State<ActivityScreen> createState() => _ActivityScreenState();
}

class _ActivityScreenState extends State<ActivityScreen> {
  static const _views = {'open': 'In progress', 'completed': 'Completed', 'failed': 'Failed', 'listings': 'Available food'};
  final _list = GlobalKey<PagedListState>();
  String _view = 'open';

  Future<void> _cancel(String path, String title, Future<void> Function() reload) async {
    final reason = await askText(context, title, label: 'Reason', action: 'Cancel it', danger: true);
    if (reason == null || !mounted) return;
    final r = await guard(context, () => context.api.post(path, {'reason': reason}));
    if (r != null && mounted) toast(context, r['message']);
    await reload();
  }

  @override
  Widget build(BuildContext context) => RpPage(
    title: 'Donations',
    back: false,
    trailing: const Bell(),
    onRefresh: () async => _list.currentState?.reload(),
    children: [
      Wrap(
        spacing: 8,
        children: [
          for (final v in _views.entries) ChoiceChip(label: Text(v.value), selected: _view == v.key, onSelected: (_) => setState(() => _view = v.key)),
        ],
      ),
      const SizedBox(height: 12),
      if (_view == 'listings')
        PagedList(
          key: const ValueKey('listings'),
          path: '/admin/listings',
          query: const {'status': 'available'},
          empty: const EmptyState('No food available right now'),
          itemBuilder: (j, reload) {
            final l = Listing(j);
            return RpCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(l.title, style: Rp.strong),
                  Text('${l.donorName} · ${l.remaining} of ${amount(l.quantity, l.unit)} left'),
                  ExpiryText(l),
                  const SizedBox(height: 8),
                  RpButton(
                    'Remove listing',
                    compact: true,
                    style: BtnStyle.danger,
                    onPressed: () => _cancel('/admin/listings/${l.id}/cancel', 'Remove this listing?', reload),
                  ),
                ],
              ),
            );
          },
        )
      else
        PagedList(
          key: _list,
          path: '/admin/deliveries',
          query: {'scope': _view},
          empty: const EmptyState('Nothing here', icon: Icons.inventory_2_outlined),
          itemBuilder: (j, reload) {
            final a = Allocation(j);
            return HandoverCard(
              a,
              other: '${a.donor.name} → ${a.recipient.name}',
              footer: a.isOpen
                  ? RpButton(
                      'Cancel handover',
                      compact: true,
                      style: BtnStyle.danger,
                      onPressed: () => _cancel('/admin/deliveries/${a.id}/cancel', 'Cancel this handover?', reload),
                    )
                  : null,
            );
          },
        ),
    ],
  );
}

class AdminReportsScreen extends StatefulWidget {
  const AdminReportsScreen({super.key});

  @override
  State<AdminReportsScreen> createState() => _AdminReportsScreenState();
}

class _AdminReportsScreenState extends State<AdminReportsScreen> {
  final _list = GlobalKey<PagedListState>();
  String _status = 'active';

  Future<void> _update(int id, String status, Future<void> Function() reload) async {
    final body = {'status': status};
    if (status != 'investigating') {
      final notes = await askText(
        context,
        status == 'resolved' ? 'Resolve report' : 'Dismiss report',
        label: 'Answer to the person who reported',
        action: 'Send',
      );
      if (notes == null || !mounted) return;
      body['resolution_notes'] = notes;
    }
    final r = await guard(context, () => context.api.patch('/admin/reports/$id', body));
    if (r != null && mounted) toast(context, r['message']);
    await reload();
  }

  @override
  Widget build(BuildContext context) => RpPage(
    title: 'Reports and disputes',
    onRefresh: () async => _list.currentState?.reload(),
    children: [
      Wrap(
        spacing: 8,
        children: [
          for (final s in const {'active': 'Active', 'resolved': 'Resolved', 'dismissed': 'Dismissed', 'all': 'All'}.entries)
            ChoiceChip(label: Text(s.value), selected: _status == s.key, onSelected: (_) => setState(() => _status = s.key)),
        ],
      ),
      const SizedBox(height: 12),
      PagedList(
        key: _list,
        path: '/admin/reports',
        query: {'status': _status},
        empty: const EmptyState('No reports here', icon: Icons.flag_outlined),
        itemBuilder: (r, reload) => RpCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Expanded(child: Text(r['reason_label'], style: Rp.strong)),
                  StatusPill(r['status'], r['status_label']),
                ],
              ),
              KeyValue('From', r['reporter']),
              if (r['reported_user'] != null) KeyValue('About', r['reported_user']['name']),
              if (r['listing'] != null) KeyValue('Listing', r['listing']['title']),
              const SizedBox(height: 4),
              Text(r['description']),
              Text(dateTime(DateTime.parse(r['created_at']).toLocal()), style: Rp.small),
              if (r['resolution_notes'] != null) Padding(padding: const EdgeInsets.only(top: 8), child: Notice('Answer: ${r['resolution_notes']}')),
              const SizedBox(height: 8),
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: [
                  if (r['reported_user'] != null)
                    RpButton('Open account', compact: true, style: BtnStyle.outline, onPressed: () => context.push('/people/${r['reported_user']['id']}')),
                  if (r['allocation_id'] != null)
                    RpButton('Open handover', compact: true, style: BtnStyle.outline, onPressed: () => context.push('/handover/${r['allocation_id']}')),
                  if (r['status'] == 'open')
                    RpButton('Investigate', compact: true, style: BtnStyle.amber, onPressed: () => _update(r['id'], 'investigating', reload)),
                  if (r['status'] == 'open' || r['status'] == 'investigating') ...[
                    RpButton('Resolve', compact: true, onPressed: () => _update(r['id'], 'resolved', reload)),
                    RpButton('Dismiss', compact: true, style: BtnStyle.danger, onPressed: () => _update(r['id'], 'dismissed', reload)),
                  ],
                ],
              ),
            ],
          ),
        ),
      ),
    ],
  );
}

class AnnouncementsScreen extends StatefulWidget {
  const AnnouncementsScreen({super.key});

  @override
  State<AnnouncementsScreen> createState() => _AnnouncementsScreenState();
}

class _AnnouncementsScreenState extends State<AnnouncementsScreen> {
  final _form = GlobalKey<FormState>();
  final _list = GlobalKey<PagedListState>();
  final _title = TextEditingController();
  final _body = TextEditingController();
  String _audience = 'all';
  Map<String, String> _errors = {};

  @override
  void dispose() {
    _title.dispose();
    _body.dispose();
    super.dispose();
  }

  Future<void> _send() async {
    if (!_form.currentState!.validate()) return;
    final who = context.session.meta.options('audiences')[_audience];
    if (!await confirmDialog(context, 'Send this announcement?', 'It goes to: $who. It cannot be taken back.', yes: 'Send') || !mounted) return;
    final r = await guard(
      context,
      () => context.api.post('/admin/announcements', {'title': _title.text.trim(), 'body': _body.text.trim(), 'audience': _audience}),
      onError: (e) => setState(() => _errors = e.fields),
    );
    if (r == null || !mounted) return;
    toast(context, r['message']);
    _title.clear();
    _body.clear();
    setState(() => _errors = {});
    await _list.currentState?.reload();
  }

  @override
  Widget build(BuildContext context) => RpPage(
    title: 'Announcements',
    onRefresh: () async => _list.currentState?.reload(),
    children: [
      Form(
        key: _form,
        child: Column(
          children: [
            RpSelect<String>('Send to', value: _audience, options: context.session.meta.options('audiences'), onChanged: (v) => setState(() => _audience = v!)),
            RpField('Title', _title, required: true, maxLength: 150, error: _errors['title']),
            RpField('Message', _body, required: true, lines: 4, maxLength: 3000, error: _errors['body']),
          ],
        ),
      ),
      RpButton('Send announcement', icon: Icons.campaign_outlined, onPressed: _send),
      const SectionTitle('Sent'),
      PagedList(
        key: _list,
        path: '/admin/announcements',
        empty: const EmptyState('Nothing sent yet', icon: Icons.campaign_outlined),
        itemBuilder: (a, _) => RpCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(a['title'], style: Rp.strong),
              Text(a['body']),
              Text(
                '${a['audience']} · ${plural(a['recipients'] ?? 0, 'person', 'people')}${a['sent_at'] == null ? '' : ' · ${dateTime(DateTime.parse(a['sent_at']).toLocal())}'}',
                style: Rp.small,
              ),
            ],
          ),
        ),
      ),
    ],
  );
}
