import 'package:flutter_svg/flutter_svg.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../../core/session.dart';
import '../../core/theme.dart';
import '../../widgets/common.dart';

/// Shown while the saved session is checked, and when the server cannot be reached.
class SplashScreen extends StatelessWidget {
  const SplashScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final offline = context.select<Session, bool>((s) => s.phase == Phase.offline);
    return Scaffold(
      body: Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            SvgPicture.asset('assets/images/logo.svg', width: 84, semanticsLabel: 'RePlate'),
            const SizedBox(height: 10),
            Text('RePlate', style: Rp.serif(30, color: Rp.green)),
            const SizedBox(height: 28),
            if (offline)
              EmptyState(
                'Cannot reach RePlate',
                hint: 'Check your connection and try again.',
                icon: Icons.cloud_off_outlined,
                action: PillButton('Try again', icon: Icons.refresh, onPressed: () => context.session.start()),
              )
            else
              const CircularProgressIndicator(color: Rp.green, semanticsLabel: 'Loading'),
          ],
        ),
      ),
    );
  }
}

class MissingScreen extends StatelessWidget {
  const MissingScreen({super.key});

  @override
  Widget build(BuildContext context) => RpPage(
    title: 'Not found',
    children: [EmptyState('This screen does not exist', action: PillButton('Go home', onPressed: () => context.go('/home')))],
  );
}

/// The four introduction screens.
class WelcomeScreen extends StatefulWidget {
  const WelcomeScreen({super.key});

  @override
  State<WelcomeScreen> createState() => _WelcomeScreenState();
}

class _WelcomeScreenState extends State<WelcomeScreen> {
  late final _pages = PageController(initialPage: context.session.seenIntro ? 3 : 0);

  @override
  void dispose() {
    _pages.dispose();
    super.dispose();
  }

  void _next() => _pages.nextPage(duration: const Duration(milliseconds: 280), curve: Curves.easeOut);

  @override
  Widget build(BuildContext context) => Scaffold(
    body: PageView(
      controller: _pages,
      onPageChanged: (i) {
        if (i == 3) context.session.finishIntro();
      },
      children: [
        _Panel(
          art: 'onboarding-offering',
          cover: true,
          top: const Color(0xFFDCE6F2),
          sheet: Rp.cream,
          children: [
            SvgPicture.asset('assets/images/logo.svg', width: 60),
            const SizedBox(height: 4),
            Text('RePlate', style: Rp.serif(30, color: Rp.green)),
            const SizedBox(height: 8),
            const Text('Rescue good food. Feed people nearby.', textAlign: TextAlign.center),
            const SizedBox(height: 24),
            RpButton('Get started', compact: true, onPressed: _next),
          ],
        ),
        _Panel(
          art: 'onboarding-donate',
          top: Rp.green,
          sheet: Rp.cream,
          children: [
            Text(
              'Rescue surplus food',
              textAlign: TextAlign.center,
              style: Rp.serif(23, color: Rp.greenDark),
            ),
            const SizedBox(height: 10),
            const Text('List what is left at closing time. We tell verified shelters and families near you.', textAlign: TextAlign.center),
            const SizedBox(height: 28),
            RpButton('Next', onPressed: _next),
          ],
        ),
        _Panel(
          art: 'onboarding-hands',
          top: Rp.cream,
          sheet: Rp.green,
          children: [
            Text(
              'Feed the right people, fast',
              textAlign: TextAlign.center,
              style: Rp.serif(23, color: Colors.white),
            ),
            const SizedBox(height: 10),
            const Text(
              'Food is shared by need, distance and time left. A one-time code confirms every handover.',
              textAlign: TextAlign.center,
              style: TextStyle(color: Colors.white),
            ),
            const SizedBox(height: 28),
            RpButton('Next', style: BtnStyle.white, onPressed: _next),
          ],
        ),
        ColoredBox(
          color: Rp.green,
          child: SafeArea(
            child: Center(
              child: SingleChildScrollView(
                padding: const EdgeInsets.all(28),
                child: ConstrainedBox(
                  constraints: const BoxConstraints(maxWidth: 420),
                  child: Column(
                    children: [
                      Container(
                        padding: const EdgeInsets.all(18),
                        decoration: const BoxDecoration(color: Rp.cream, shape: BoxShape.circle),
                        child: const Icon(Icons.key_rounded, size: 40, color: Rp.amberDeep),
                      ),
                      const SizedBox(height: 20),
                      Text(
                        'Welcome to RePlate!',
                        textAlign: TextAlign.center,
                        style: Rp.serif(26, color: Colors.white),
                      ),
                      const SizedBox(height: 8),
                      const Text(
                        'Create an account, or log in to the one you have.',
                        textAlign: TextAlign.center,
                        style: TextStyle(color: Colors.white),
                      ),
                      const SizedBox(height: 32),
                      RpButton('Sign up', style: BtnStyle.white, onPressed: () => context.push('/roles')),
                      const SizedBox(height: 14),
                      RpButton('Log in', style: BtnStyle.amber, onPressed: () => context.push('/roles?for=login')),
                    ],
                  ),
                ),
              ),
            ),
          ),
        ),
      ],
    ),
  );
}

class _Panel extends StatelessWidget {
  const _Panel({required this.art, required this.top, required this.sheet, required this.children, this.cover = false});

  final String art;
  final Color top;
  final Color sheet;
  final bool cover;
  final List<Widget> children;

  @override
  Widget build(BuildContext context) => ColoredBox(
    color: top,
    child: Column(
      children: [
        Expanded(
          flex: 11,
          child: SafeArea(
            top: !cover,
            bottom: false,
            child: SizedBox.expand(
              child: Padding(
                padding: cover ? EdgeInsets.zero : const EdgeInsets.all(28),
                child: SvgPicture.asset('assets/images/$art.svg', fit: cover ? BoxFit.cover : BoxFit.contain, excludeFromSemantics: true),
              ),
            ),
          ),
        ),
        Expanded(
          flex: 10,
          child: Container(
            width: double.infinity,
            decoration: BoxDecoration(
              color: sheet,
              borderRadius: const BorderRadius.vertical(top: Radius.circular(30)),
            ),
            child: SafeArea(
              top: false,
              child: Center(
                child: SingleChildScrollView(
                  padding: const EdgeInsets.symmetric(horizontal: 30, vertical: 20),
                  child: ConstrainedBox(
                    constraints: const BoxConstraints(maxWidth: 420),
                    child: Column(children: children),
                  ),
                ),
              ),
            ),
          ),
        ),
      ],
    ),
  );
}

/// How people describe themselves; supershop is a donor of type "grocery".
class RoleKind {
  const RoleKind(this.key, this.title, this.hint, this.icon, this.color);

  final String key;
  final String title;
  final String hint;
  final IconData icon;
  final Color color;

  static const all = [
    RoleKind('donor', 'Food donor', 'Restaurants, caterers and households with food to share', Icons.lunch_dining_outlined, Color(0xFFC9552B)),
    RoleKind('supershop', 'Supershop', 'Grocery stores with regular surplus', Icons.shopping_basket_outlined, Rp.greenDark),
    RoleKind('rider', 'Volunteer', 'Collect food and bring it to people nearby', Icons.pedal_bike_outlined, Color(0xFF9A5F06)),
    RoleKind('recipient', 'Recipient', 'NGOs, shelters and families who need food', Icons.groups_outlined, Rp.blue),
  ];

  static RoleKind of(String? key) => all.firstWhere((r) => r.key == key, orElse: () => all.first);
}

class RoleScreen extends StatefulWidget {
  const RoleScreen({super.key, required this.forLogin});

  final bool forLogin;

  @override
  State<RoleScreen> createState() => _RoleScreenState();
}

class _RoleScreenState extends State<RoleScreen> {
  String _role = 'donor';

  @override
  Widget build(BuildContext context) => RpPage(
    title: 'Choose your role',
    fallback: '/welcome',
    children: [
      Text(widget.forLogin ? 'How do you use RePlate?' : 'You will be asked for a document to verify your account.', style: Rp.small),
      const SizedBox(height: 16),
      RadioGroup<String>(
        groupValue: _role,
        onChanged: (v) => setState(() => _role = v!),
        child: Column(
          children: [
            for (final r in RoleKind.all)
              RpCard(
                color: _role == r.key ? Rp.mint : Rp.card,
                border: _role == r.key ? Rp.green : Rp.line,
                onTap: () => setState(() => _role = r.key),
                padding: const EdgeInsets.fromLTRB(14, 12, 6, 12),
                child: Row(
                  children: [
                    CircleAvatar(
                      backgroundColor: Colors.white,
                      child: Icon(r.icon, color: r.color),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(r.title, style: Rp.strong),
                          Text(r.hint, style: Rp.small),
                        ],
                      ),
                    ),
                    Radio<String>(value: r.key, activeColor: Rp.greenDark),
                  ],
                ),
              ),
          ],
        ),
      ),
      const SizedBox(height: 16),
      RpButton('Continue', onPressed: () => context.push('${widget.forLogin ? '/login' : '/register'}?as=$_role')),
    ],
  );
}
