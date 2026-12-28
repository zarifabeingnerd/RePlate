import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../core/api.dart';
import '../../core/format.dart';
import '../../core/theme.dart';
import '../../widgets/cards.dart';
import '../../widgets/common.dart';

class NotificationsScreen extends StatefulWidget {
  const NotificationsScreen({super.key});

  @override
  State<NotificationsScreen> createState() => _NotificationsScreenState();
}

class _NotificationsScreenState extends State<NotificationsScreen> {
  final _list = GlobalKey<PagedListState>();

  Future<void> _reload() async {
    await _list.currentState?.reload();
    if (mounted) await context.session.refreshUnread();
  }

  Future<void> _readAll() async {
    if (await guard(context, () => context.api.post('/notifications/read-all')) != null) await _reload();
  }

  Future<void> _open(Json n) async {
    final path = notificationPath(n['target']);
    if (n['read'] != true && await guard(context, () => context.api.post('/notifications/${n['id']}/read')) == null) return;
    if (!mounted) return;
    if (path != null) await context.push(path);
    if (mounted) await _reload();
  }

  @override
  Widget build(BuildContext context) => RpPage(
    title: 'Notifications',
    onRefresh: _reload,
    trailing: ValueListenableBuilder(
      valueListenable: context.session.unread,
      builder: (_, n, _) => n == 0
          ? const SizedBox.shrink()
          : TextButton(
              onPressed: _readAll,
              style: TextButton.styleFrom(foregroundColor: Rp.greenDark),
              child: const Text('Mark all read'),
            ),
    ),
    children: [
      PagedList(
        key: _list,
        path: '/notifications',
        empty: const EmptyState('No notifications yet', hint: 'Updates about your food appear here.', icon: Icons.notifications_none),
        itemBuilder: (n, _) => RpCard(
          color: n['read'] == true ? Rp.card : Colors.white,
          border: n['read'] == true ? Rp.lineSoft : Rp.green,
          onTap: () => _open(n),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Icon(_icon(n['icon']), color: Rp.greenDark, size: 22),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(n['title'], style: Rp.strong),
                    Text(n['body'], style: const TextStyle(fontSize: 13.5)),
                    Text(ago(DateTime.parse(n['created_at']).toLocal()), style: Rp.small),
                  ],
                ),
              ),
              if (n['read'] != true) const Icon(Icons.circle, size: 10, color: Rp.green, semanticLabel: 'Unread'),
            ],
          ),
        ),
      ),
    ],
  );

  IconData _icon(String name) => switch (name) {
    final n when n.contains('bag') || n.contains('basket') || n.contains('box') => Icons.shopping_bag_outlined,
    final n when n.contains('bicycle') || n.contains('truck') || n.contains('person') => Icons.delivery_dining_outlined,
    final n when n.contains('chat') => Icons.chat_bubble_outline,
    final n when n.contains('megaphone') => Icons.campaign_outlined,
    final n when n.contains('award') || n.contains('trophy') => Icons.emoji_events_outlined,
    final n when n.contains('check') => Icons.check_circle_outline,
    final n when n.contains('x-') || n.contains('clock') || n.contains('hourglass') => Icons.timer_off_outlined,
    _ => Icons.notifications_none,
  };
}

/// Which screen a notification opens, or null when it is only text.
String? notificationPath(Object? target) {
  if (target is! Map) return null;
  final id = target['id'];
  return switch (target['type']) {
    'allocation' => '/handover/$id',
    'donor_listing' => '/listings/$id',
    'food' => '/food/$id',
    'task' => '/tasks/$id',
    'claims' => '/history',
    'reports' => '/reports',
    'profile' => '/profile',
    _ => null,
  };
}
