import 'package:intl/intl.dart';

/// The year is shown only when it is not the current one.
String dateTime(DateTime d, [DateTime? now]) => DateFormat(d.year == (now ?? DateTime.now()).year ? 'MMM d, h:mm a' : 'MMM d, y, h:mm a').format(d);
String dateOnly(DateTime d) => DateFormat('MMM d, y').format(d);
String timeOnly(DateTime d) => DateFormat('h:mm a').format(d);
String isoDay(DateTime d) => DateFormat('yyyy-MM-dd').format(d);
String count(num n) => NumberFormat.decimalPattern().format(n);

/// "40 servings", "1 serving".
String amount(int n, String unit) => switch (unit) {
  'servings' => '$n ${n == 1 ? 'serving' : 'servings'}',
  'items' => '$n ${n == 1 ? 'item' : 'items'}',
  _ => '$n $unit',
};

String plural(int n, String one, [String? many]) => '$n ${n == 1 ? one : many ?? '${one}s'}';

/// "1h 20m", "9m 05s"; null when the time has passed.
String? timeLeft(DateTime to, [DateTime? now]) {
  final d = to.difference(now ?? DateTime.now());
  if (d.isNegative) return null;
  if (d.inHours >= 48) return '${d.inDays}d ${d.inHours % 24}h';
  if (d.inHours > 0) return '${d.inHours}h ${d.inMinutes % 60}m';
  return '${d.inMinutes}m ${(d.inSeconds % 60).toString().padLeft(2, '0')}s';
}

String ago(DateTime d, [DateTime? now]) {
  final diff = (now ?? DateTime.now()).difference(d);
  if (diff.inMinutes < 1) return 'just now';
  if (diff.inMinutes < 60) return '${diff.inMinutes} min ago';
  if (diff.inHours < 24) return '${diff.inHours}h ago';
  if (diff.inDays < 7) return '${diff.inDays}d ago';
  return dateOnly(d);
}

String greeting([DateTime? now]) {
  final h = (now ?? DateTime.now()).hour;
  return h < 12 ? 'Good morning' : (h < 17 ? 'Good afternoon' : 'Good evening');
}

/// The token inside a handover QR (`https://host/handover/{token}`), or null.
String? handoverToken(String scanned) {
  final uri = Uri.tryParse(scanned.trim());
  final s = uri?.pathSegments ?? const [];
  return s.length >= 2 && s[s.length - 2] == 'handover' && RegExp(r'^[A-Za-z0-9]{20,}$').hasMatch(s.last) ? s.last : null;
}
