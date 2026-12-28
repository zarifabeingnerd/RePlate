import 'dart:typed_data';

import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:share_plus/share_plus.dart';

import '../../core/api.dart';
import '../../core/format.dart';
import '../../core/models.dart';
import '../../core/theme.dart';
import '../../widgets/cards.dart';
import '../../widgets/common.dart';

class PeopleScreen extends StatefulWidget {
  const PeopleScreen({super.key, this.status});

  final String? status;

  @override
  State<PeopleScreen> createState() => _PeopleScreenState();
}

class _PeopleScreenState extends State<PeopleScreen> {
  final _list = GlobalKey<PagedListState>();
  late String _status = widget.status ?? '';
  String _role = '';
  String _q = '';

  Widget _chips(Map<String, String> options, String value, ValueChanged<String> onPick) => SingleChildScrollView(
    scrollDirection: Axis.horizontal,
    padding: const EdgeInsets.symmetric(vertical: 4),
    child: Row(
      children: [
        for (final o in options.entries)
          Padding(
            padding: const EdgeInsets.only(right: 8),
            child: ChoiceChip(label: Text(o.value), selected: value == o.key, onSelected: (_) => onPick(o.key)),
          ),
      ],
    ),
  );

  @override
  Widget build(BuildContext context) => RpPage(
    title: 'People',
    back: false,
    trailing: const Bell(),
    onRefresh: () async => _list.currentState?.reload(),
    children: [
      TextField(
        textInputAction: TextInputAction.search,
        onSubmitted: (v) => setState(() => _q = v.trim()),
        decoration: const InputDecoration(
          hintText: 'Name, email, phone or organization',
          prefixIcon: Icon(Icons.search, color: Rp.greenDark),
        ),
      ),
      const SizedBox(height: 8),
      _chips(
        const {'': 'Any status', 'pending': 'Pending', 'active': 'Active', 'suspended': 'Suspended', 'rejected': 'Rejected'},
        _status,
        (v) => setState(() => _status = v),
      ),
      _chips(const {'': 'Any role', 'donor': 'Donors', 'recipient': 'Recipients', 'rider': 'Volunteers'}, _role, (v) => setState(() => _role = v)),
      const SizedBox(height: 8),
      PagedList(
        key: _list,
        path: '/admin/users',
        query: {'status': _status, 'role': _role, 'q': _q},
        empty: const EmptyState('No one matches', icon: Icons.groups_outlined),
        itemBuilder: (j, reload) {
          final u = AppUser(j);
          return RpCard(
            onTap: () async {
              await context.push('/people/${u.id}');
              await reload();
            },
            child: Row(
              children: [
                CircleAvatar(backgroundColor: Rp.sage, foregroundColor: Rp.greenDark, child: Text(u.displayName.characters.first.toUpperCase())),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(u.displayName, style: Rp.strong),
                      Text('${u.isSupershop ? 'Supershop' : u.roleLabel} · ${u.email}', style: Rp.small, overflow: TextOverflow.ellipsis),
                    ],
                  ),
                ),
                StatusPill(u.status, u.statusLabel),
              ],
            ),
          );
        },
      ),
    ],
  );
}

/// One account: details, documents, and approve / reject / suspend / reinstate.
class PersonScreen extends StatelessWidget {
  const PersonScreen({super.key, required this.id});

  final int id;

  @override
  Widget build(BuildContext context) => Loader<AppUser>(
    key: ValueKey(id),
    load: () async => AppUser((await context.api.get('/admin/users/$id'))['data']),
    loading: const RpPage(
      title: 'Account',
      children: [Center(child: CircularProgressIndicator(color: Rp.green))],
    ),
    builder: (context, u, reload) {
      Future<void> act(String verb, [Json body = const {}]) async {
        final r = await guard(context, () => context.api.post('/admin/users/$id/$verb', body));
        if (r != null && context.mounted) toast(context, r['message']);
        await reload();
      }

      Future<void> withReason(String verb, String title, String action) async {
        final reason = await askText(context, title, label: 'Reason (the person sees this)', action: action, danger: true);
        if (reason != null && context.mounted) await act(verb, {'reason': reason});
      }

      final org = u.organization;
      return RpPage(
        title: u.displayName,
        fallback: '/people',
        onRefresh: reload,
        children: [
          Wrap(
            spacing: 8,
            children: [
              Pill(u.isSupershop ? 'Supershop' : u.roleLabel, bg: Rp.amber, fg: Rp.brown),
              StatusPill(u.status, u.statusLabel),
            ],
          ),
          const SizedBox(height: 12),
          if (u.statusReason != null) Notice('Reason: ${u.statusReason}', danger: true),
          RpCard(
            color: Colors.white,
            child: Column(
              children: [
                KeyValue('Contact', u.name),
                KeyValue('Email', u.email),
                KeyValue('Phone', u.phone),
                KeyValue('Address', u.address),
                if (org != null) KeyValue('Organization', '${org['name']} (${org['type_label']})'),
                if (org != null) KeyValue('Registration no.', org['registration_number']),
                if (u.recipient != null) KeyValue('Meals per day', '${u.recipient!['daily_capacity']}'),
                if (u.recipient != null) KeyValue('Priority', '${u.recipient!['priority_level']} of 5'),
                KeyValue('Rating', u.rating == null ? 'None yet' : '${u.rating} ★'),
                if (u.joinedAt != null) KeyValue('Joined', dateOnly(u.joinedAt!)),
              ],
            ),
          ),
          const SectionTitle('Documents'),
          if (u.documents.isEmpty) const EmptyState('No documents sent', icon: Icons.description_outlined),
          for (final d in u.documents)
            RpCard(
              onTap: () => _openDocument(context, d),
              child: Row(
                children: [
                  Icon(d['is_pdf'] == true ? Icons.picture_as_pdf_outlined : Icons.image_outlined, color: Rp.brown),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(d['type'], style: Rp.strong),
                        Text('No. ${d['number'] ?? '—'} · tap to open', style: Rp.small),
                      ],
                    ),
                  ),
                  StatusPill(d['status'], d['status_label']),
                ],
              ),
            ),
          const SizedBox(height: 10),
          if (!u.isAdmin && (u.status == 'pending' || u.status == 'rejected')) RpButton('Approve account', onPressed: () => act('approve')),
          if (!u.isAdmin && u.status == 'pending') ...[
            const SizedBox(height: 10),
            RpButton('Reject', style: BtnStyle.danger, onPressed: () => withReason('reject', 'Reject this account?', 'Reject')),
          ],
          if (!u.isAdmin && u.isActive)
            RpButton('Suspend account', style: BtnStyle.danger, onPressed: () => withReason('suspend', 'Suspend this account?', 'Suspend')),
          if (u.status == 'suspended') RpButton('Reinstate account', onPressed: () => act('reinstate')),
        ],
      );
    },
  );

  Future<void> _openDocument(BuildContext context, Json d) async {
    final Uint8List? bytes = await guard(context, () => context.api.bytes('/admin/verifications/${d['id']}/document'));
    if (bytes == null || !context.mounted) return;
    if (d['is_pdf'] == true) {
      final name = 'document-${d['id']}.pdf';
      await SharePlus.instance.share(
        ShareParams(
          files: [XFile.fromData(bytes, mimeType: 'application/pdf', name: name)],
          fileNameOverrides: [name],
        ),
      );
      return;
    }
    await showDialog<void>(
      context: context,
      builder: (c) => Dialog(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Flexible(
              child: InteractiveViewer(
                child: Image.memory(
                  bytes,
                  semanticLabel: d['type'],
                  errorBuilder: (_, _, _) => const Padding(padding: EdgeInsets.all(24), child: Text('This image cannot be shown.')),
                ),
              ),
            ),
            TextButton(onPressed: () => Navigator.pop(c), child: const Text('Close')),
          ],
        ),
      ),
    );
  }
}
