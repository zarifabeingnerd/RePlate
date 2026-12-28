import 'dart:async';

import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';

import '../../core/api.dart';
import '../../core/format.dart';
import '../../core/models.dart';
import '../../core/theme.dart';
import '../../widgets/common.dart';
import 'handover.dart';

/// Messages between the people in one handover. New ones are fetched every few seconds.
class ChatScreen extends StatefulWidget {
  const ChatScreen({super.key, required this.id});

  final int id;

  @override
  State<ChatScreen> createState() => _ChatScreenState();
}

class _ChatScreenState extends State<ChatScreen> {
  final _text = TextEditingController();
  final _scroll = ScrollController();
  final _messages = <Json>[];
  Allocation? _a;
  Object? _error;
  Timer? _timer;
  bool _sending = false;

  @override
  void initState() {
    super.initState();
    unawaited(_start());
  }

  @override
  void dispose() {
    _timer?.cancel();
    _text.dispose();
    _scroll.dispose();
    super.dispose();
  }

  Future<void> _start() async {
    setState(() => _error = null);
    try {
      final a = await loadAllocation(context, widget.id);
      if (!mounted) return;
      await _fetch();
      if (!mounted) return;
      setState(() => _a = a);
      _timer ??= Timer.periodic(const Duration(seconds: 4), (_) => _poll());
      _toEnd();
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e);
    }
  }

  Future<void> _poll() async {
    try {
      await _fetch();
    } on ApiException {
      // Quiet: the next poll tries again.
    }
  }

  Future<void> _fetch() async {
    final after = _messages.isEmpty ? 0 : _messages.last['id'];
    final r = await context.api.get('/allocations/${widget.id}/messages', query: {'after': '$after'});
    if (mounted) _add((r['data'] as List).cast<Json>());
  }

  void _add(List<Json> incoming) {
    final known = {for (final m in _messages) m['id']};
    final fresh = incoming.where((m) => !known.contains(m['id'])).toList();
    if (fresh.isEmpty) return;
    setState(() {
      _messages
        ..addAll(fresh)
        ..sort((a, b) => (a['id'] as int).compareTo(b['id'] as int));
    });
    _toEnd();
  }

  void _toEnd() => WidgetsBinding.instance.addPostFrameCallback((_) {
    if (_scroll.hasClients) _scroll.animateTo(_scroll.position.maxScrollExtent, duration: const Duration(milliseconds: 200), curve: Curves.easeOut);
  });

  Future<void> _send() async {
    final body = _text.text.trim();
    if (body.isEmpty || _sending) return;
    setState(() => _sending = true);
    final r = await guard(context, () => context.api.post('/allocations/${widget.id}/messages', {'body': body}));
    if (!mounted) return;
    setState(() => _sending = false);
    if (r != null) {
      _text.clear();
      _add([r['data']]);
    }
  }

  @override
  Widget build(BuildContext context) {
    final a = _a;
    return Scaffold(
      body: SafeArea(
        bottom: false,
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 560),
            child: Column(
              children: [
                Padding(
                  padding: const EdgeInsets.fromLTRB(20, 14, 20, 8),
                  child: Row(
                    children: [
                      BackBtn(fallback: '/handover/${widget.id}'),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text('Messages', style: Rp.serif(20)),
                            if (a != null) Text(a.listing.title, style: Rp.small, overflow: TextOverflow.ellipsis),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
                Expanded(
                  child: _error != null
                      ? ErrorState(_error!, onRetry: _start)
                      : a == null
                      ? const Center(child: CircularProgressIndicator(color: Rp.green))
                      : ListView(
                          controller: _scroll,
                          padding: const EdgeInsets.fromLTRB(20, 8, 20, 12),
                          children: [
                            _Header(a),
                            if (_messages.isEmpty) const EmptyState('No messages yet', hint: 'Agree on where to meet and when.', icon: Icons.chat_outlined),
                            for (final m in _messages) _Bubble(m),
                          ],
                        ),
                ),
                if (a != null && a.canMessage)
                  Padding(
                    padding: const EdgeInsets.fromLTRB(20, 4, 20, 10),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.end,
                      children: [
                        Expanded(
                          child: TextField(
                            controller: _text,
                            minLines: 1,
                            maxLines: 4,
                            textInputAction: TextInputAction.send,
                            onSubmitted: (_) => _send(),
                            inputFormatters: [LengthLimitingTextInputFormatter(2000)],
                            decoration: const InputDecoration(hintText: 'Write a message'),
                          ),
                        ),
                        const SizedBox(width: 8),
                        IconButton.filled(
                          tooltip: 'Send',
                          onPressed: _sending ? null : _send,
                          style: IconButton.styleFrom(backgroundColor: Rp.green, minimumSize: const Size(48, 48)),
                          icon: const Icon(Icons.send_rounded, color: Colors.white, size: 20),
                        ),
                      ],
                    ),
                  ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class _Header extends StatelessWidget {
  const _Header(this.a);

  final Allocation a;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.only(bottom: 18),
    child: Wrap(
      alignment: WrapAlignment.center,
      spacing: 22,
      runSpacing: 10,
      children: [
        for (final p in a.people)
          Column(
            children: [
              CircleAvatar(
                radius: 32,
                backgroundColor: Rp.night,
                foregroundColor: Colors.white,
                child: Text('${p['name']}'.characters.first.toUpperCase(), style: const TextStyle(fontSize: 24, fontWeight: FontWeight.w700)),
              ),
              const SizedBox(height: 6),
              Text(p['name'], style: Rp.strong),
              Text(p['role_label'], style: Rp.small.copyWith(color: Rp.greenDark)),
            ],
          ),
      ],
    ),
  );
}

class _Bubble extends StatelessWidget {
  const _Bubble(this.m);

  final Json m;

  @override
  Widget build(BuildContext context) {
    final mine = m['mine'] == true;
    return Align(
      alignment: mine ? Alignment.centerRight : Alignment.centerLeft,
      child: Container(
        margin: const EdgeInsets.only(bottom: 10),
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 9),
        constraints: const BoxConstraints(maxWidth: 290),
        decoration: BoxDecoration(
          color: mine ? Rp.greenDark : Colors.white,
          borderRadius: BorderRadius.circular(16),
          border: mine ? null : Border.all(color: Rp.lineSoft),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            if (!mine)
              Text(
                '${m['sender']}',
                style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Rp.greenDark),
              ),
            Text('${m['body']}', style: TextStyle(color: mine ? Colors.white : Rp.ink)),
            Text(dateTime(DateTime.parse(m['created_at']).toLocal()), style: TextStyle(fontSize: 11, color: mine ? Colors.white : Rp.muted)),
          ],
        ),
      ),
    );
  }
}
