import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../screens/admin/admin_more.dart';
import '../screens/admin/admin_overview.dart';
import '../screens/admin/admin_people.dart';
import '../screens/auth/intro.dart';
import '../screens/auth/login.dart';
import '../screens/auth/register.dart';
import '../screens/auth/verification.dart';
import '../screens/donor/donor_home.dart';
import '../screens/donor/impact.dart';
import '../screens/donor/listing_detail.dart';
import '../screens/donor/listing_form.dart';
import '../screens/donor/listings.dart';
import '../screens/donor/pickups.dart';
import '../screens/donor/recurring.dart';
import '../screens/recipient/claims.dart';
import '../screens/recipient/food.dart';
import '../screens/recipient/recipient_home.dart';
import '../screens/rider/rider_home.dart';
import '../screens/rider/task_screen.dart';
import '../screens/shared/chat.dart';
import '../screens/shared/code_screens.dart';
import '../screens/shared/handover.dart';
import '../screens/shared/notifications.dart';
import '../screens/shared/profile.dart';
import '../screens/shared/reports.dart';
import '../widgets/nav_shell.dart';
import 'models.dart';
import 'session.dart';

const _public = {'/welcome', '/roles', '/login', '/register', '/forgot'};

GoRouter buildRouter(Session s) {
  int id(GoRouterState st) => int.tryParse(st.pathParameters['id'] ?? '') ?? 0;

  GoRoute page(String path, Widget Function(GoRouterState st) build) => GoRoute(
    path: path,
    pageBuilder: (context, st) => CustomTransitionPage(
      key: st.pageKey,
      child: build(st),
      transitionDuration: const Duration(milliseconds: 220),
      transitionsBuilder: (context, a, _, child) => MediaQuery.disableAnimationsOf(context)
          ? child
          : FadeTransition(
              opacity: a,
              child: SlideTransition(
                position: a.drive(Tween(begin: const Offset(.06, 0), end: Offset.zero)),
                child: child,
              ),
            ),
    ),
  );

  return GoRouter(
    initialLocation: '/splash',
    refreshListenable: s,
    redirect: (context, st) {
      final at = st.matchedLocation;
      switch (s.phase) {
        case Phase.loading || Phase.offline:
          return at == '/splash' ? null : '/splash';
        case Phase.signedOut:
          if (_public.contains(at)) return null;
          return s.expired ? '/login' : '/welcome';
        case Phase.signedIn:
          if (!s.user.isActive) return at == '/verification' ? null : '/verification';
          return at == '/splash' || at == '/verification' || at == '/' || _public.contains(at) ? '/home' : null;
      }
    },
    errorBuilder: (_, _) => const MissingScreen(),
    routes: [
      page('/splash', (_) => const SplashScreen()),
      page('/welcome', (_) => const WelcomeScreen()),
      page('/roles', (st) => RoleScreen(forLogin: st.uri.queryParameters['for'] == 'login')),
      page('/login', (st) => LoginScreen(role: st.uri.queryParameters['as'])),
      page('/forgot', (_) => const ForgotScreen()),
      page('/register', (st) => RegisterScreen(kind: st.uri.queryParameters['as'] ?? 'donor')),
      page('/verification', (_) => const VerificationScreen()),
      ShellRoute(
        builder: (_, st, child) => NavShell(location: st.uri.path, child: child),
        routes: [
          page(
            '/home',
            (_) => switch (s.userOrNull?.role) {
              'donor' => const DonorHome(),
              'recipient' => const RecipientHome(),
              'rider' => const RiderHome(),
              'admin' => const AdminOverview(),
              _ => const MissingScreen(),
            },
          ),
          page('/profile', (_) => const ProfileScreen()),
          page('/profile/edit', (_) => const EditProfileScreen()),
          page('/profile/password', (_) => const PasswordScreen()),
          page('/notifications', (_) => const NotificationsScreen()),
          page('/reports', (_) => const MyReportsScreen()),
          page('/reports/new', (st) => NewReportScreen(about: st.extra as ReportAbout?)),

          // One handover, every role.
          page('/handover/:id', (st) => HandoverScreen(id: id(st))),
          page('/handover/:id/chat', (st) => ChatScreen(id: id(st))),
          page('/handover/:id/code', (st) => ShowCodeScreen(id: id(st), asQr: st.uri.queryParameters['view'] != 'digits')),
          page('/handover/:id/verify', (st) => EnterCodeScreen.donor(id(st))),
          page('/handover/:id/done', (st) => DoneScreen(id: id(st))),
          page('/scan', (_) => const ScanScreen()),

          // Donor and supershop.
          page('/listings', (_) => const ListingsScreen()),
          page('/listings/new', (_) => const ListingFormScreen()),
          page('/listings/bulk', (_) => const BulkFormScreen()),
          page('/listings/:id', (st) => ListingDetailScreen(id: id(st))),
          page('/listings/:id/edit', (st) => ListingFormScreen(existing: st.extra as Listing?, id: id(st))),
          page('/listings/:id/matches', (st) => MatchesScreen(id: id(st))),
          page('/pickups', (_) => const PickupsScreen()),
          page('/recurring', (_) => const RecurringScreen()),
          page('/recurring/edit', (st) => RecurringFormScreen(item: st.extra as Map<String, dynamic>?)),
          page('/impact', (_) => const ImpactScreen()),

          // Recipient.
          page('/food', (st) => FoodScreen(urgent: st.uri.queryParameters['urgent'] == '1')),
          page('/food/:id', (st) => FoodDetailScreen(id: id(st))),
          page('/food/:id/claim', (st) => ClaimScreen(id: id(st))),

          // Rider.
          page('/requests', (_) => const RequestsScreen()),
          page('/tasks/:id', (st) => TaskScreen(id: id(st))),
          page('/tasks/:id/pickup', (st) => EnterCodeScreen.pickup(id(st))),
          page('/tasks/:id/deliver', (st) => EnterCodeScreen.deliver(id(st))),

          page('/history', (_) => s.userOrNull?.isRider ?? false ? const RiderHistory() : const ClaimsScreen()),

          // Administrator.
          page('/people', (st) => PeopleScreen(status: st.uri.queryParameters['status'])),
          page('/people/:id', (st) => PersonScreen(id: id(st))),
          page('/activity', (_) => const ActivityScreen()),
          page('/admin/reports', (_) => const AdminReportsScreen()),
          page('/admin/announcements', (_) => const AnnouncementsScreen()),
        ],
      ),
    ],
  );
}
