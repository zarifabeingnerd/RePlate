import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../core/models.dart';
import '../core/session.dart';
import '../core/theme.dart';

class NavTab {
  const NavTab(this.path, this.label, this.icon, this.active);

  final String path;
  final String label;
  final IconData icon;
  final IconData active;
}

const _home = NavTab('/home', 'Home', Icons.home_outlined, Icons.home_rounded);
const _profile = NavTab('/profile', 'Profile', Icons.person_outline_rounded, Icons.person_rounded);

List<NavTab> tabsFor(AppUser u) => switch (u.role) {
  'donor' when u.isSupershop => const [
    _home,
    NavTab('/pickups', 'Reservations', Icons.receipt_long_outlined, Icons.receipt_long),
    NavTab('/impact', 'Reports', Icons.bar_chart_outlined, Icons.bar_chart),
    _profile,
  ],
  'donor' => const [
    _home,
    NavTab('/listings', 'Listings', Icons.list_alt_outlined, Icons.list_alt),
    NavTab('/impact', 'Impact', Icons.bar_chart_outlined, Icons.bar_chart),
    _profile,
  ],
  'recipient' => const [
    _home,
    NavTab('/food', 'Rescue', Icons.restaurant_outlined, Icons.restaurant),
    NavTab('/history', 'History', Icons.history, Icons.history),
    _profile,
  ],
  'rider' => const [
    _home,
    NavTab('/requests', 'Requests', Icons.delivery_dining_outlined, Icons.delivery_dining),
    NavTab('/history', 'History', Icons.history, Icons.history),
    _profile,
  ],
  _ => const [
    _home,
    NavTab('/people', 'People', Icons.groups_outlined, Icons.groups),
    NavTab('/activity', 'Donations', Icons.inventory_2_outlined, Icons.inventory_2),
    _profile,
  ],
};

/// Floating pill-shaped bottom bar shown on every signed-in screen.
class NavShell extends StatefulWidget {
  const NavShell({super.key, required this.location, required this.child});

  final String location;
  final Widget child;

  @override
  State<NavShell> createState() => _NavShellState();
}

class _NavShellState extends State<NavShell> {
  /// Pages opened from a tab keep that tab highlighted.
  int _last = 0;

  @override
  Widget build(BuildContext context) {
    final user = context.select<Session, AppUser?>((s) => s.userOrNull);
    if (user == null) return widget.child;
    final tabs = tabsFor(user);
    final match = tabs.indexWhere((t) => widget.location == t.path);
    if (match >= 0) _last = match;
    final current = _last;
    final typing = MediaQuery.viewInsetsOf(context).bottom > 0;
    return Scaffold(
      body: widget.child,
      bottomNavigationBar: typing
          ? null
          : SafeArea(
              top: false,
              child: Center(
                heightFactor: 1,
                child: Container(
                  constraints: const BoxConstraints(maxWidth: 520),
                  margin: const EdgeInsets.fromLTRB(16, 4, 16, 10),
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                  decoration: BoxDecoration(
                    color: Rp.card,
                    borderRadius: BorderRadius.circular(34),
                    border: Border.all(color: Rp.line, width: 1.4),
                    boxShadow: Rp.shadow,
                  ),
                  child: Row(children: [for (var i = 0; i < tabs.length; i++) Expanded(child: _Item(tabs[i], i == current, () => context.go(tabs[i].path)))]),
                ),
              ),
            ),
    );
  }
}

class _Item extends StatelessWidget {
  const _Item(this.tab, this.on, this.onTap);

  final NavTab tab;
  final bool on;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => Semantics(
    selected: on,
    button: true,
    child: InkWell(
      borderRadius: BorderRadius.circular(24),
      onTap: onTap,
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          AnimatedContainer(
            duration: const Duration(milliseconds: 200),
            padding: const EdgeInsets.all(5),
            decoration: BoxDecoration(color: on ? const Color(0xFFCFE8C4) : Colors.transparent, borderRadius: BorderRadius.circular(8)),
            child: Icon(on ? tab.active : tab.icon, size: 22, color: on ? Rp.greenDark : Rp.brown),
          ),
          Text(
            tab.label,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: TextStyle(fontSize: 11.5, fontWeight: on ? FontWeight.w700 : FontWeight.w500, color: on ? Rp.greenDark : Rp.muted),
          ),
        ],
      ),
    ),
  );
}
