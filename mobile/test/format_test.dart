import 'package:flutter_test/flutter_test.dart';
import 'package:replate/core/format.dart';

void main() {
  final now = DateTime(2026, 12, 28, 12);

  test('time left reads naturally and is null once passed', () {
    expect(timeLeft(now.add(const Duration(hours: 1, minutes: 20)), now), '1h 20m');
    expect(timeLeft(now.add(const Duration(minutes: 9, seconds: 5)), now), '9m 05s');
    expect(timeLeft(now.add(const Duration(days: 3)), now), '3d 0h');
    expect(timeLeft(now.subtract(const Duration(seconds: 1)), now), isNull);
  });

  test('dates outside this year show the year', () {
    expect(dateTime(DateTime(2026, 9, 2, 13, 41), now), isNot(contains('2026')));
    expect(dateTime(DateTime(2025, 9, 2, 13, 41), now), contains('2025'));
  });

  test('amounts are singular and plural', () {
    expect(amount(1, 'servings'), '1 serving');
    expect(amount(40, 'servings'), '40 servings');
    expect(amount(3, 'kg'), '3 kg');
    expect(plural(2, 'person', 'people'), '2 people');
  });

  test('only a RePlate handover link gives a token', () {
    final token = 'a' * 40;
    expect(handoverToken('https://replate.example/handover/$token'), token);
    expect(handoverToken('https://replate.example/login'), isNull);
    expect(handoverToken('hello'), isNull);
    expect(handoverToken('https://x.example/handover/short'), isNull);
  });
}
