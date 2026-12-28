import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import 'core/api.dart';
import 'core/router.dart';
import 'core/session.dart';
import 'core/theme.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  final session = Session(ApiClient(), SecureTokenStore());
  runApp(RePlateApp(session: session));
  session.start();
}

class RePlateApp extends StatefulWidget {
  const RePlateApp({super.key, required this.session});

  final Session session;

  @override
  State<RePlateApp> createState() => _RePlateAppState();
}

class _RePlateAppState extends State<RePlateApp> {
  late final _router = buildRouter(widget.session);

  @override
  void dispose() {
    _router.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => ChangeNotifierProvider.value(
    value: widget.session,
    child: MaterialApp.router(title: 'RePlate', debugShowCheckedModeBanner: false, theme: buildTheme(), routerConfig: _router),
  );
}
