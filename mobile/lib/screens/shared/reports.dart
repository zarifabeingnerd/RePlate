import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../core/format.dart';
import '../../core/models.dart';
import '../../core/theme.dart';
import '../../widgets/cards.dart';
import '../../widgets/common.dart';
import '../../widgets/forms.dart';

/// What a report concerns, passed to the form.
class ReportAbout {
  const ReportAbout({this.allocation, this.listing});

  final Allocation? allocation;
  final Listing? listing;
}

class MyReportsScreen extends StatefulWidget {
  const MyReportsScreen({super.key});

  @override
  State<MyReportsScreen> createState() => _MyReportsScreenState();
}

class _MyReportsScreenState extends State<MyReportsScreen> {
  final _list = GlobalKey<PagedListState>();

  @override
  Widget build(BuildContext context) => RpPage(
    title: 'My reports',
    onRefresh: () async => _list.currentState?.reload(),
    children: [
      PagedList(
        key: _list,
        path: '/reports',
        empty: const EmptyState('No reports', hint: 'You can report a problem from any handover or listing.', icon: Icons.flag_outlined),
        itemBuilder: (r, _) => RpCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Expanded(child: Text(r['reason_label'], style: Rp.strong)),
                  StatusPill(r['status'], r['status_label']),
                ],
              ),
              if (r['listing'] != null) Text(r['listing']['title'], style: const TextStyle(fontWeight: FontWeight.w600)),
              Text(r['description']),
              Text(dateTime(DateTime.parse(r['created_at']).toLocal()), style: Rp.small),
              if (r['resolution_notes'] != null) Padding(padding: const EdgeInsets.only(top: 8), child: Notice('Our answer: ${r['resolution_notes']}')),
            ],
          ),
        ),
      ),
      const SizedBox(height: 12),
      RpButton(
        'Report a problem',
        icon: Icons.flag_outlined,
        style: BtnStyle.outline,
        onPressed: () async {
          await context.push('/reports/new');
          await _list.currentState?.reload();
        },
      ),
    ],
  );
}

class NewReportScreen extends StatefulWidget {
  const NewReportScreen({super.key, this.about});

  final ReportAbout? about;

  @override
  State<NewReportScreen> createState() => _NewReportScreenState();
}

class _NewReportScreenState extends State<NewReportScreen> {
  final _form = GlobalKey<FormState>();
  final _text = TextEditingController();
  String? _reason;
  int _person = 0;
  Map<String, String> _errors = {};

  @override
  void dispose() {
    _text.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_form.currentState!.validate()) return;
    final a = widget.about?.allocation;
    final l = widget.about?.listing;
    final r = await guard(
      context,
      () => context.api.post('/reports', {
        'reason': _reason,
        'description': _text.text.trim(),
        if (_person != 0) 'reported_user_id': _person,
        if (a != null) 'allocation_id': a.id,
        if (a != null || l != null) 'food_listing_id': a?.listing.id ?? l!.id,
      }),
      onError: (e) => setState(() => _errors = e.fields),
    );
    if (r == null || !mounted) return;
    toast(context, r['message']);
    context.canPop() ? context.pop() : context.go('/reports');
  }

  @override
  Widget build(BuildContext context) {
    final a = widget.about?.allocation;
    final l = a?.listing ?? widget.about?.listing;
    final people = {
      0: 'No one in particular',
      if (a != null)
        for (final p in a.people) p['id'] as int: '${p['name']} (${p['role_label']})'
      else if (l != null && l.donorId != context.session.user.id)
        l.donorId: '${l.donorName} (Donor)',
    };
    return RpPage(
      title: 'Report a problem',
      children: [
        if (l != null) Notice('About: ${l.title}'),
        Form(
          key: _form,
          child: Column(
            children: [
              RpSelect<String>(
                'What went wrong?',
                value: _reason,
                options: context.session.meta.options('report_reasons'),
                error: _errors['reason'],
                onChanged: (v) => setState(() => _reason = v),
              ),
              if (people.length > 1) RpSelect<int>('Who is this about?', value: _person, options: people, onChanged: (v) => setState(() => _person = v ?? 0)),
              RpField(
                'Tell us what happened',
                _text,
                lines: 5,
                required: true,
                maxLength: 3000,
                help: 'At least 10 characters. Only our team sees this.',
                error: _errors['description'],
              ),
            ],
          ),
        ),
        RpButton('Send report', onPressed: _submit),
      ],
    );
  }
}
