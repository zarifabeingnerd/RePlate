import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../core/models.dart';
import '../../core/theme.dart';
import '../../widgets/cards.dart';
import '../../widgets/common.dart';

/// Every listing of this donor, filterable by status.
class ListingsScreen extends StatefulWidget {
  const ListingsScreen({super.key});

  @override
  State<ListingsScreen> createState() => _ListingsScreenState();
}

class _ListingsScreenState extends State<ListingsScreen> {
  static const _filters = {
    '': 'All',
    'available': 'Available',
    'partially_allocated': 'Partly given',
    'allocated': 'Given',
    'completed': 'Completed',
    'expired': 'Expired',
    'cancelled': 'Cancelled',
  };
  final _list = GlobalKey<PagedListState>();
  final _search = TextEditingController();
  String _status = '';
  String _q = '';

  @override
  void dispose() {
    _search.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => RpPage(
    title: 'Listings',
    back: context.session.user.isSupershop,
    trailing: const Bell(),
    onRefresh: () async => _list.currentState?.reload(),
    children: [
      RpButton('New food listing', style: BtnStyle.amber, icon: Icons.add, onPressed: () => context.push('/listings/new')),
      const SizedBox(height: 14),
      TextField(
        controller: _search,
        textInputAction: TextInputAction.search,
        onSubmitted: (v) => setState(() => _q = v.trim()),
        decoration: InputDecoration(
          hintText: 'Search your listings',
          prefixIcon: const Icon(Icons.search, color: Rp.greenDark),
          suffixIcon: _q.isEmpty
              ? null
              : IconButton(
                  tooltip: 'Clear',
                  icon: const Icon(Icons.close),
                  onPressed: () {
                    _search.clear();
                    setState(() => _q = '');
                  },
                ),
        ),
      ),
      SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        padding: const EdgeInsets.symmetric(vertical: 8),
        child: Row(
          children: [
            for (final f in _filters.entries)
              Padding(
                padding: const EdgeInsets.only(right: 8),
                child: ChoiceChip(label: Text(f.value), selected: _status == f.key, onSelected: (_) => setState(() => _status = f.key)),
              ),
          ],
        ),
      ),
      PagedList(
        key: _list,
        path: '/donor/listings',
        query: {'status': _status, 'q': _q},
        empty: EmptyState(_status.isEmpty && _q.isEmpty ? 'No listings yet' : 'No listings match', hint: 'Your donations and their status appear here.'),
        itemBuilder: (j, _) => DonorListingCard(Listing(j)),
      ),
    ],
  );
}
