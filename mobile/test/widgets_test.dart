import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:replate/widgets/common.dart';
import 'package:replate/widgets/forms.dart';

void main() {
  testWidgets('a button inside a card can be tapped, by touch and by a screen reader', (tester) async {
    final semantics = tester.ensureSemantics();
    var taps = 0;
    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: RpCard(
            child: Row(
              children: [
                const Expanded(child: Text('Status')),
                SizedBox(width: 124, child: RpButton('Go', compact: true, onPressed: () => taps++)),
              ],
            ),
          ),
        ),
      ),
    );
    await tester.tap(find.text('Go'));
    await tester.pump();
    expect(taps, 1);
    tester.semantics.tap(find.semantics.byLabel('Go'));
    await tester.pump();
    expect(taps, 2);
    semantics.dispose();
  });

  testWidgets('a button ignores a second tap while it works', (tester) async {
    var runs = 0;
    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: RpButton(
            'Send',
            onPressed: () async {
              runs++;
              await Future<void>.delayed(const Duration(seconds: 1));
            },
          ),
        ),
      ),
    );
    await tester.tap(find.byType(RpButton));
    await tester.pump();
    await tester.tap(find.byType(RpButton));
    await tester.pump(const Duration(seconds: 2));
    expect(runs, 1);
  });

  testWidgets('a password field and its show button are separate for a screen reader', (tester) async {
    final semantics = tester.ensureSemantics();
    final password = TextEditingController(text: 'secret');
    addTearDown(password.dispose);
    await tester.pumpWidget(MaterialApp(home: Scaffold(body: RpField('Password', password, secret: true))));
    expect(tester.getSemantics(find.byType(EditableText)), isSemantics(isTextField: true, isObscured: true, isButton: false));
    await tester.tap(find.byTooltip('Show password'));
    await tester.pump();
    expect(find.byTooltip('Hide password'), findsOneWidget);
    semantics.dispose();
  });
}
