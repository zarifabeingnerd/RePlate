import 'dart:async';

import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../core/api.dart';
import '../core/config.dart';
import '../core/format.dart';
import '../core/session.dart';
import '../core/theme.dart';

extension SessionX on BuildContext {
  Session get session => read<Session>();
  ApiClient get api => read<Session>().api;
}

void toast(BuildContext context, String message, {bool error = false}) {
  ScaffoldMessenger.of(context)
    ..hideCurrentSnackBar()
    ..showSnackBar(SnackBar(content: Text(message), backgroundColor: error ? Rp.red : Rp.night));
}

/// Runs an API call for a button and shows any failure. Returns null on failure.
Future<T?> guard<T>(BuildContext context, Future<T> Function() run, {void Function(ApiException)? onError}) async {
  try {
    return await run();
  } on ApiException catch (e) {
    onError?.call(e);
    if (context.mounted) toast(context, e.message, error: true);
    return null;
  }
}

enum BtnStyle { green, amber, white, outline, danger }

/// Full-width button that shows progress and ignores double taps.
class RpButton extends StatefulWidget {
  const RpButton(this.label, {super.key, required this.onPressed, this.style = BtnStyle.green, this.icon, this.compact = false});

  final String label;
  final FutureOr<void> Function()? onPressed;
  final BtnStyle style;
  final IconData? icon;
  final bool compact;

  @override
  State<RpButton> createState() => _RpButtonState();
}

class _RpButtonState extends State<RpButton> {
  bool _busy = false;

  Future<void> _tap() async {
    final result = widget.onPressed!();
    if (result is! Future) return;
    setState(() => _busy = true);
    try {
      await result;
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final (bg, fg, side) = switch (widget.style) {
      BtnStyle.green => (Rp.green, Colors.white, null),
      BtnStyle.amber => (Rp.amber, Rp.brown, Rp.line),
      BtnStyle.white => (Colors.white, Rp.greenDark, null),
      BtnStyle.outline => (Rp.card, Rp.greenDark, Rp.line),
      BtnStyle.danger => (Colors.white, Rp.red, Rp.red),
    };
    final enabled = widget.onPressed != null && !_busy;
    return FilledButton(
      onPressed: enabled ? _tap : null,
      style: FilledButton.styleFrom(
        backgroundColor: bg,
        foregroundColor: fg,
        disabledBackgroundColor: bg.withValues(alpha: .55),
        disabledForegroundColor: fg.withValues(alpha: .8),
        minimumSize: Size(widget.compact ? 0 : double.infinity, widget.compact ? 44 : 50),
        padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 10),
        elevation: widget.style == BtnStyle.outline || widget.style == BtnStyle.danger ? 0 : 2,
        side: side == null ? null : BorderSide(color: side),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(widget.compact ? 10 : 12)),
        textStyle: const TextStyle(fontFamily: 'DM Sans', fontSize: 15, fontWeight: FontWeight.w700),
      ),
      child: _busy
          ? SizedBox(
              width: 20,
              height: 20,
              child: CircularProgressIndicator(strokeWidth: 2.4, color: fg, semanticsLabel: 'Working'),
            )
          : Row(
              mainAxisSize: MainAxisSize.min,
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                if (widget.icon != null) ...[Icon(widget.icon, size: 20), const SizedBox(width: 8)],
                Flexible(child: Text(widget.label, textAlign: TextAlign.center)),
              ],
            ),
    );
  }
}

/// Rounded outlined pill used for the secondary choice under a main button.
class PillButton extends StatelessWidget {
  const PillButton(this.label, {super.key, required this.onPressed, this.icon});

  final String label;
  final VoidCallback? onPressed;
  final IconData? icon;

  @override
  Widget build(BuildContext context) => Center(
    child: OutlinedButton.icon(
      onPressed: onPressed,
      icon: icon == null ? null : Icon(icon, size: 18),
      label: Text(label),
      style: OutlinedButton.styleFrom(
        foregroundColor: Rp.greenDark,
        backgroundColor: Rp.card,
        side: const BorderSide(color: Rp.lineSoft),
        shape: const StadiumBorder(),
        minimumSize: const Size(0, 44),
        padding: const EdgeInsets.symmetric(horizontal: 22),
      ),
    ),
  );
}

class RpCard extends StatelessWidget {
  const RpCard({super.key, required this.child, this.color = Rp.card, this.border = Rp.line, this.onTap, this.padding = const EdgeInsets.all(14)});

  final Widget child;
  final Color color;
  final Color border;
  final VoidCallback? onTap;
  final EdgeInsets padding;

  @override
  Widget build(BuildContext context) {
    final content = SizedBox(
      width: double.infinity,
      child: Padding(padding: padding, child: child),
    );
    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      decoration: BoxDecoration(borderRadius: BorderRadius.circular(14), boxShadow: Rp.shadow),
      child: Material(
        color: color,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(14),
          side: BorderSide(color: border),
        ),
        clipBehavior: Clip.antiAlias,
        child: onTap == null ? content : InkWell(onTap: onTap, child: content),
      ),
    );
  }
}

/// Coloured status label for listings, claims, handovers, tasks, users and reports.
class StatusPill extends StatelessWidget {
  const StatusPill(this.status, this.label, {super.key});

  final String status;
  final String label;

  @override
  Widget build(BuildContext context) {
    final (bg, fg) = switch (status) {
      'available' || 'completed' || 'delivered' || 'active' || 'approved' || 'resolved' || 'allocated' => (const Color(0xFFD5E5C6), const Color(0xFF35501F)),
      'pending' || 'awaiting_pickup' || 'awaiting_rider' || 'open' || 'accepted' => (Rp.amberSoft, const Color(0xFF7A4B00)),
      'partially_allocated' || 'rider_assigned' || 'in_transit' || 'picked_up' || 'investigating' => (Rp.blueSoft, Rp.blue),
      'rejected' || 'failed' || 'suspended' || 'disputed' => (Rp.redSoft, Rp.red),
      _ => (Rp.input, Rp.muted),
    };
    return Pill(label, bg: bg, fg: fg);
  }
}

class Pill extends StatelessWidget {
  const Pill(this.label, {super.key, this.bg = Rp.amberSoft, this.fg = const Color(0xFF7A4B00), this.icon});

  final String label;
  final Color bg;
  final Color fg;
  final IconData? icon;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
    decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(20)),
    child: Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        if (icon != null) ...[Icon(icon, size: 14, color: fg), const SizedBox(width: 4)],
        Flexible(
          child: Text(
            label,
            style: TextStyle(color: fg, fontSize: 12, fontWeight: FontWeight.w600),
          ),
        ),
      ],
    ),
  );
}

/// Rebuilds every second so "time left" stays true.
class Countdown extends StatefulWidget {
  const Countdown(this.to, {super.key, this.prefix = '', this.expired = 'Time is up', this.style});

  final DateTime to;
  final String prefix;
  final String expired;
  final TextStyle? style;

  @override
  State<Countdown> createState() => _CountdownState();
}

class _CountdownState extends State<Countdown> {
  late final Timer _timer = Timer.periodic(const Duration(seconds: 1), (_) => setState(() {}));

  @override
  void initState() {
    super.initState();
    _timer;
  }

  @override
  void dispose() {
    _timer.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final left = timeLeft(widget.to);
    return Text(left == null ? widget.expired : '${widget.prefix}$left', style: widget.style);
  }
}

class EmptyState extends StatelessWidget {
  const EmptyState(this.title, {super.key, this.hint, this.icon = Icons.rice_bowl_outlined, this.action});

  final String title;
  final String? hint;
  final IconData icon;
  final Widget? action;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.symmetric(vertical: 28, horizontal: 12),
    child: Column(
      children: [
        CircleAvatar(
          radius: 30,
          backgroundColor: Rp.sage,
          child: Icon(icon, color: Rp.greenDark, size: 28),
        ),
        const SizedBox(height: 12),
        Text(title, style: Rp.strong, textAlign: TextAlign.center),
        if (hint != null)
          Padding(
            padding: const EdgeInsets.only(top: 4),
            child: Text(hint!, style: Rp.small, textAlign: TextAlign.center),
          ),
        if (action != null) Padding(padding: const EdgeInsets.only(top: 16), child: action),
      ],
    ),
  );
}

class ErrorState extends StatelessWidget {
  const ErrorState(this.error, {super.key, required this.onRetry});

  final Object error;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) => EmptyState(
    error is ApiException && (error as ApiException).isNetwork ? 'No connection' : 'This did not load',
    hint: error is ApiException ? (error as ApiException).message : 'Something unexpected happened.',
    icon: Icons.cloud_off_outlined,
    action: PillButton('Try again', onPressed: onRetry, icon: Icons.refresh),
  );
}

/// Loads data and handles waiting, failure, pull-to-refresh and quiet polling.
class Loader<T> extends StatefulWidget {
  const Loader({super.key, required this.load, required this.builder, this.poll, this.loading});

  final Future<T> Function() load;
  final Widget Function(BuildContext context, T data, Future<void> Function() reload) builder;
  final Duration? poll;
  final Widget? loading;

  @override
  State<Loader<T>> createState() => _LoaderState<T>();
}

class _LoaderState<T> extends State<Loader<T>> with WidgetsBindingObserver {
  T? _data;
  bool _has = false;
  Object? _error;
  Timer? _timer;
  int _run = 0;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    unawaited(_load());
    if (widget.poll != null) {
      _timer = Timer.periodic(widget.poll!, (_) {
        final state = WidgetsBinding.instance.lifecycleState;
        final visible = ModalRoute.of(context)?.isCurrent ?? true;
        if (visible && (state == null || state == AppLifecycleState.resumed)) unawaited(_load());
      });
    }
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) unawaited(_load());
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _timer?.cancel();
    super.dispose();
  }

  Future<void> _load() async {
    final run = ++_run; // ignore answers that arrive out of order
    try {
      final data = await widget.load();
      if (!mounted || run != _run) return;
      setState(() {
        _data = data;
        _has = true;
        _error = null;
      });
    } on ApiException catch (e) {
      if (!mounted || run != _run) return;
      // Keep showing what we have when a background refresh fails.
      if (!_has) setState(() => _error = e);
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_has) return widget.builder(context, _data as T, _load);
    if (_error != null) {
      final failed = ErrorState(
        _error!,
        onRetry: () {
          setState(() => _error = null);
          unawaited(_load());
        },
      );
      // Keep the page's title and back button, so a failure is never a dead end.
      return switch (widget.loading) {
        final RpPage page => RpPage(title: page.title, back: page.back, fallback: page.fallback, children: [failed]),
        _ => failed,
      };
    }
    return widget.loading ??
        const Padding(
          padding: EdgeInsets.all(48),
          child: Center(
            child: CircularProgressIndicator(color: Rp.green, semanticsLabel: 'Loading'),
          ),
        );
  }
}

class BackBtn extends StatelessWidget {
  const BackBtn({super.key, this.fallback = '/home'});

  final String fallback;

  @override
  Widget build(BuildContext context) => IconButton(
    tooltip: 'Back',
    onPressed: () => context.canPop() ? context.pop() : context.go(fallback),
    style: IconButton.styleFrom(
      backgroundColor: Rp.mint,
      foregroundColor: Rp.greenDark,
      side: const BorderSide(color: Color(0xFFB9D9B4)),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
      minimumSize: const Size(44, 44),
    ),
    icon: const Icon(Icons.arrow_back, size: 20),
  );
}

/// Bell with the unread count.
class Bell extends StatelessWidget {
  const Bell({super.key});

  @override
  Widget build(BuildContext context) => ValueListenableBuilder(
    valueListenable: context.session.unread,
    builder: (context, n, _) => IconButton(
      tooltip: n == 0 ? 'Notifications' : 'Notifications, $n unread',
      onPressed: () => context.push('/notifications'),
      icon: Badge(
        isLabelVisible: n > 0,
        label: Text(n > 99 ? '99+' : '$n'),
        backgroundColor: Rp.red,
        child: const Icon(Icons.notifications_none_rounded, color: Rp.brown),
      ),
    ),
  );
}

/// Standard screen: optional mint back button, serif title, scrolling content.
class RpPage extends StatelessWidget {
  const RpPage({
    super.key,
    required this.title,
    required this.children,
    this.back = true,
    this.trailing,
    this.onRefresh,
    this.fab,
    this.titleColor = Rp.brown,
    this.fallback = '/home',
  });

  final String title;
  final List<Widget> children;
  final bool back;
  final Widget? trailing;
  final Future<void> Function()? onRefresh;
  final Widget? fab;
  final Color titleColor;
  final String fallback;

  @override
  Widget build(BuildContext context) {
    final list = ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.fromLTRB(20, 14, 20, 28),
      keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
      children: [
        Row(
          children: [
            if (back) ...[BackBtn(fallback: fallback), const SizedBox(width: 12)],
            Expanded(
              child: Semantics(
                container: true,
                header: true,
                child: Text(title, style: Rp.serif(back ? 20 : 23, color: titleColor)),
              ),
            ),
            ?trailing,
          ],
        ),
        const SizedBox(height: 18),
        ...children,
      ],
    );
    return Scaffold(
      floatingActionButton: fab,
      body: SafeArea(
        bottom: false,
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 560),
            child: onRefresh == null ? list : RefreshIndicator(color: Rp.green, onRefresh: onRefresh!, child: list),
          ),
        ),
      ),
    );
  }
}

class SectionTitle extends StatelessWidget {
  const SectionTitle(this.text, {super.key, this.action, this.onAction});

  final String text;
  final String? action;
  final VoidCallback? onAction;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.only(top: 12, bottom: 8),
    child: Row(
      children: [
        Expanded(
          child: Semantics(container: true, header: true, child: Text(text, style: Rp.serif(17))),
        ),
        if (action != null)
          TextButton(
            onPressed: onAction,
            style: TextButton.styleFrom(foregroundColor: Rp.greenDark),
            child: Text(action!),
          ),
      ],
    ),
  );
}

/// Green / amber number tile.
class StatTile extends StatelessWidget {
  const StatTile(this.value, this.label, {super.key, this.amber = false, this.onTap});

  final String value;
  final String label;
  final bool amber;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final fg = amber ? Rp.brown : Colors.white;
    return RpCard(
      color: amber ? Rp.amber : Rp.green,
      border: amber ? Rp.line : Rp.green,
      onTap: onTap,
      child: Column(
        children: [
          FittedBox(
            child: Text(
              value,
              style: TextStyle(fontSize: 24, fontWeight: FontWeight.w700, color: fg),
            ),
          ),
          Text(
            label,
            textAlign: TextAlign.center,
            style: TextStyle(fontSize: 13, color: fg, fontWeight: FontWeight.w500),
          ),
        ],
      ),
    );
  }
}

/// Two widgets side by side at equal height.
class Pair extends StatelessWidget {
  const Pair(this.a, this.b, {super.key});

  final Widget a;
  final Widget b;

  @override
  Widget build(BuildContext context) => IntrinsicHeight(
    child: Row(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Expanded(child: a),
        const SizedBox(width: 12),
        Expanded(child: b),
      ],
    ),
  );
}

/// Label left, value right.
class KeyValue extends StatelessWidget {
  const KeyValue(this.label, this.value, {super.key});

  final String label;
  final String? value;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.symmetric(vertical: 4),
    child: Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 160),
          child: Text(label, style: Rp.small),
        ),
        const SizedBox(width: 8),
        Expanded(
          child: Text(
            value == null || value!.isEmpty ? '—' : value!,
            textAlign: TextAlign.right,
            style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600),
          ),
        ),
      ],
    ),
  );
}

/// Cream notice line, red when [danger].
class Notice extends StatelessWidget {
  const Notice(this.text, {super.key, this.danger = false, this.icon = Icons.info_outline});

  final String text;
  final bool danger;
  final IconData icon;

  @override
  Widget build(BuildContext context) {
    final fg = danger ? Rp.red : Rp.greenDark;
    return Container(
      margin: const EdgeInsets.only(bottom: 14),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: danger ? Rp.redSoft : Rp.sage,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: danger ? const Color(0xFFEFC5C0) : const Color(0xFFCFD8C0)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, size: 18, color: fg),
          const SizedBox(width: 8),
          Expanded(
            child: Text(text, style: TextStyle(fontSize: 13, color: fg, height: 1.4)),
          ),
        ],
      ),
    );
  }
}

String imageUrl(String path) => path.startsWith('http') ? path : '${AppConfig.host}$path';

Future<bool> confirmDialog(BuildContext context, String title, String body, {required String yes, bool danger = false}) async =>
    await showDialog<bool>(
      context: context,
      builder: (c) => AlertDialog(
        title: Text(title),
        content: Text(body),
        actions: [
          TextButton(onPressed: () => Navigator.pop(c, false), child: const Text('Go back')),
          FilledButton(
            onPressed: () => Navigator.pop(c, true),
            style: FilledButton.styleFrom(backgroundColor: danger ? Rp.red : Rp.green),
            child: Text(yes),
          ),
        ],
      ),
    ) ??
    false;

/// Asks for a short text. Returns null when dismissed.
Future<String?> askText(BuildContext context, String title, {required String label, required String action, bool required = true, bool danger = false}) =>
    showDialog<String>(context: context, builder: (_) => _AskDialog(title, label, action, required, danger));

class _AskDialog extends StatefulWidget {
  const _AskDialog(this.title, this.label, this.action, this.required, this.danger);

  final String title;
  final String label;
  final String action;
  final bool required;
  final bool danger;

  @override
  State<_AskDialog> createState() => _AskDialogState();
}

class _AskDialogState extends State<_AskDialog> {
  final _text = TextEditingController();
  String? _error;

  @override
  void dispose() {
    _text.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => AlertDialog(
    title: Text(widget.title),
    content: TextField(
      controller: _text,
      autofocus: true,
      maxLength: 255,
      minLines: 1,
      maxLines: 4,
      decoration: InputDecoration(labelText: widget.label, errorText: _error),
    ),
    actions: [
      TextButton(onPressed: () => Navigator.pop(context), child: const Text('Go back')),
      FilledButton(
        style: FilledButton.styleFrom(backgroundColor: widget.danger ? Rp.red : Rp.green),
        onPressed: () {
          final t = _text.text.trim();
          if (widget.required && t.isEmpty) {
            setState(() => _error = 'Write a short reason.');
          } else {
            Navigator.pop(context, t);
          }
        },
        child: Text(widget.action),
      ),
    ],
  );
}
