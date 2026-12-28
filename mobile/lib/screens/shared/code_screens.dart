import 'dart:async';

import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mobile_scanner/mobile_scanner.dart';
import 'package:qr_flutter/qr_flutter.dart';

import '../../core/api.dart';
import '../../core/format.dart';
import '../../core/models.dart';
import '../../core/theme.dart';
import '../../widgets/common.dart';
import '../../widgets/forms.dart';
import 'handover.dart';

/// The code this person holds, as a QR or as digits. Moves on when the other side confirms.
class ShowCodeScreen extends StatefulWidget {
  const ShowCodeScreen({super.key, required this.id, required this.asQr});

  final int id;
  final bool asQr;

  @override
  State<ShowCodeScreen> createState() => _ShowCodeScreenState();
}

class _ShowCodeScreenState extends State<ShowCodeScreen> {
  late bool _qr = widget.asQr;
  bool _left = false;

  Future<Allocation> _load() async {
    final a = await loadAllocation(context, widget.id);
    if (a.code == null && mounted && !_left) {
      _left = true;
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (!mounted) return;
        if (a.isDone) {
          context.pushReplacement('/handover/${a.id}/done');
        } else {
          toast(context, a.status == 'in_transit' ? 'Pickup confirmed. The food is on its way.' : 'This code is no longer active.');
          context.canPop() ? context.pop() : context.go('/handover/${a.id}');
        }
      });
    }
    return a;
  }

  @override
  Widget build(BuildContext context) => Loader<Allocation>(
    load: _load,
    poll: const Duration(seconds: 4),
    loading: const RpPage(
      title: 'Your code',
      children: [Center(child: CircularProgressIndicator(color: Rp.green))],
    ),
    builder: (context, a, reload) {
      final code = a.code;
      if (code == null) return const RpPage(title: 'Your code', children: [EmptyState('This code is no longer active')]);
      final show = switch (code['purpose']) {
        'self_pickup' => 'Show this to ${a.donor.name} when you collect the food.',
        'rider_pickup' => 'Show this to the volunteer who collects the food.',
        _ => 'Show this to the volunteer when the food arrives.',
      };
      return RpPage(
        title: _qr ? 'QR code' : '6-digit code',
        fallback: '/handover/${a.id}',
        children: [
          const SizedBox(height: 10),
          Center(
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 340),
              child: RpCard(
                color: Colors.white,
                padding: const EdgeInsets.all(20),
                child: Column(
                  children: [
                    Text(code['purpose'] == 'rider_delivery' ? 'Your delivery code' : 'Your pickup code', style: Rp.serif(18)),
                    const SizedBox(height: 4),
                    Text(show, textAlign: TextAlign.center, style: Rp.small),
                    const SizedBox(height: 14),
                    if (_qr)
                      QrImageView(data: code['qr'], size: 230, backgroundColor: Colors.white, semanticsLabel: 'QR code for this handover')
                    else
                      Semantics(
                        label: 'Code ${(code['code'] as String).split('').join(' ')}',
                        child: ExcludeSemantics(
                          child: Padding(
                            padding: const EdgeInsets.symmetric(vertical: 24),
                            child: OtpBoxes(code['code'], length: (code['code'] as String).length),
                          ),
                        ),
                      ),
                    const SizedBox(height: 10),
                    Countdown(DateTime.parse(code['expires_at']).toLocal(), prefix: 'Valid for ', expired: 'This code has expired', style: Rp.small),
                  ],
                ),
              ),
            ),
          ),
          const SizedBox(height: 8),
          PillButton(_qr ? 'Show 6-digit code instead' : 'Show QR code instead', onPressed: () => setState(() => _qr = !_qr)),
          const SizedBox(height: 18),
          const Text('Share it only when you hand over or receive the food.', textAlign: TextAlign.center, style: Rp.small),
        ],
      );
    },
  );
}

/// Typing the other side's code: donor for self-pickup, volunteer for pickup and delivery.
class EnterCodeScreen extends StatefulWidget {
  const EnterCodeScreen._(this.path, this.title, this.ask, this.action, {this.allocationId});

  // ignore: prefer_const_constructors_in_immutables, the path is built from the id
  EnterCodeScreen.donor(int id)
    : this._('/donor/handovers/$id/confirm', 'Verify handover', 'Ask the recipient for their 6-digit pickup code.', 'Confirm handover', allocationId: id);
  // ignore: prefer_const_constructors_in_immutables, the path is built from the id
  EnterCodeScreen.pickup(int task) : this._('/rider/tasks/$task/pickup', 'Confirm pickup', 'Ask the donor for their 6-digit pickup code.', 'Confirm pickup');
  // ignore: prefer_const_constructors_in_immutables, the path is built from the id
  EnterCodeScreen.deliver(int task)
    : this._('/rider/tasks/$task/deliver', 'Confirm delivery', 'Ask the recipient for their 6-digit delivery code.', 'Confirm delivery');

  final String path;
  final String title;
  final String ask;
  final String action;
  final int? allocationId;

  @override
  State<EnterCodeScreen> createState() => _EnterCodeScreenState();
}

class _EnterCodeScreenState extends State<EnterCodeScreen> {
  final _code = TextEditingController();
  String? _error;
  bool _busy = false;

  @override
  void dispose() {
    _code.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (_busy) return;
    final length = context.session.meta.otpLength;
    if (_code.text.length != length) {
      if (_code.text.isNotEmpty || _error == null) setState(() => _error = 'Enter all $length digits.');
      return;
    }
    _busy = true;
    setState(() => _error = null);
    try {
      final r = await context.api.post(widget.path, {'code': _code.text});
      if (!mounted) return;
      final data = r['data'] as Json?;
      final done = data == null || data['status'] == 'delivered';
      if (done) {
        context.pushReplacement('/handover/${widget.allocationId ?? data!['allocation_id']}/done');
      } else {
        toast(context, r['message']);
        context.canPop() ? context.pop() : context.go('/tasks/${data['id']}');
      }
    } on ApiException catch (e) {
      if (mounted) {
        setState(() => _error = e.message);
        _code.clear();
      }
    } finally {
      _busy = false;
    }
  }

  @override
  Widget build(BuildContext context) => RpPage(
    title: widget.title,
    children: [
      const SizedBox(height: 14),
      RpCard(
        color: Colors.white,
        border: Rp.lineSoft,
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 24),
        child: Column(
          children: [
            Text('Enter verification code', style: Rp.serif(19)),
            const SizedBox(height: 6),
            Text(widget.ask, textAlign: TextAlign.center, style: Rp.small),
            const SizedBox(height: 18),
            OtpInput(controller: _code, length: context.session.meta.otpLength, onCompleted: _submit),
            if (_error != null)
              Padding(
                padding: const EdgeInsets.only(top: 14),
                child: Semantics(
                  liveRegion: true,
                  child: Text(
                    _error!,
                    textAlign: TextAlign.center,
                    style: const TextStyle(color: Rp.red, fontWeight: FontWeight.w600),
                  ),
                ),
              ),
          ],
        ),
      ),
      const SizedBox(height: 16),
      RpButton(widget.action, onPressed: _submit),
      const SizedBox(height: 12),
      PillButton('Scan QR code instead', icon: Icons.qr_code_scanner, onPressed: () => context.pushReplacement('/scan')),
    ],
  );
}

/// Camera scanner. Shows who and what before anything is confirmed.
class ScanScreen extends StatefulWidget {
  const ScanScreen({super.key});

  @override
  State<ScanScreen> createState() => _ScanScreenState();
}

class _ScanScreenState extends State<ScanScreen> {
  final _camera = MobileScannerController(formats: const [BarcodeFormat.qrCode]);
  bool _handling = false;

  @override
  void dispose() {
    unawaited(_camera.dispose());
    super.dispose();
  }

  Future<void> _found(BarcodeCapture capture) async {
    final raw = capture.barcodes.firstOrNull?.rawValue;
    if (_handling || raw == null) return;
    _handling = true;
    final token = handoverToken(raw);
    if (token == null) {
      toast(context, 'That is not a RePlate handover code.', error: true);
      await Future<void>.delayed(const Duration(seconds: 2));
      _handling = false;
      return;
    }
    await _camera.stop();
    if (!mounted) return;
    final Json? r = await guard(context, () => context.api.get('/handover/$token'));
    if (!mounted) return;
    if (r != null) {
      final d = r['data'] as Json;
      final yes =
          d['usable'] == true &&
          await confirmDialog(
            context,
            d['purpose'] == 'rider_delivery' ? 'Confirm delivery?' : 'Confirm pickup?',
            '${amount(d['quantity'], d['unit'])} of ${d['title']}\nCode shown by ${d['holder']}',
            yes: 'Confirm',
          );
      if (!mounted) return;
      if (d['usable'] != true) toast(context, 'This code has expired or was already used.', error: true);
      if (yes) {
        final Json? done = await guard(context, () => context.api.post('/handover/$token'));
        if (!mounted) return;
        if (done != null) {
          if (d['purpose'] == 'rider_pickup') {
            toast(context, 'Pickup confirmed. Deliver to the recipient next.');
            context.canPop() ? context.pop() : context.go('/requests');
          } else {
            context.pushReplacement('/handover/${done['allocation_id']}/done');
          }
          return;
        }
      }
    }
    _handling = false;
    if (mounted) await _camera.start();
  }

  @override
  Widget build(BuildContext context) => RpPage(
    title: 'Scan QR code',
    children: [
      const Text('Point the camera at the code on the other phone.', textAlign: TextAlign.center),
      const SizedBox(height: 18),
      Center(
        child: Container(
          width: 300,
          height: 300,
          padding: const EdgeInsets.all(12),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(22),
            border: Border.all(color: Rp.greenDark, width: 2),
            boxShadow: Rp.shadow,
          ),
          child: ClipRRect(
            borderRadius: BorderRadius.circular(14),
            child: MobileScanner(
              controller: _camera,
              onDetect: _found,
              errorBuilder: (_, error) => ColoredBox(
                color: Rp.sage,
                child: Center(
                  child: EmptyState(
                    'The camera is not available',
                    hint: error.errorCode == MobileScannerErrorCode.permissionDenied
                        ? 'Allow camera access in your phone settings, or type the code.'
                        : 'Type the 6-digit code instead.',
                    icon: Icons.no_photography_outlined,
                  ),
                ),
              ),
            ),
          ),
        ),
      ),
      const SizedBox(height: 20),
      PillButton('Go back and type the code', onPressed: () => context.canPop() ? context.pop() : context.go('/home')),
    ],
  );
}

/// Delivery sent / received / complete.
class DoneScreen extends StatelessWidget {
  const DoneScreen({super.key, required this.id});

  final int id;

  @override
  Widget build(BuildContext context) => Loader<Allocation>(
    load: () => loadAllocation(context, id),
    loading: const Scaffold(
      body: Center(child: CircularProgressIndicator(color: Rp.green)),
    ),
    builder: (context, a, reload) {
      final me = context.session.user;
      final (title, text) = switch (me.role) {
        'recipient' => ('Food received', '${a.donor.name} shared ${amount(a.quantity, a.unit)} with you.'),
        'rider' => ('Delivery complete', 'You brought ${amount(a.quantity, a.unit)} to ${a.recipient.name}.'),
        _ => ('Food handed over', '${a.recipient.name} received ${amount(a.quantity, a.unit)}.'),
      };
      return RpPage(
        title: title,
        children: [
          const SizedBox(height: 26),
          Center(
            child: Container(
              width: 96,
              height: 96,
              alignment: Alignment.center,
              decoration: BoxDecoration(
                color: Rp.card,
                shape: BoxShape.circle,
                border: Border.all(color: Rp.amber, width: 1.5),
                boxShadow: Rp.shadow,
              ),
              child: Icon(me.isRider ? Icons.check_rounded : Icons.celebration_rounded, size: 46, color: me.isRider ? Rp.green : Rp.amberDeep),
            ),
          ),
          const SizedBox(height: 20),
          Text(title, textAlign: TextAlign.center, style: Rp.serif(26)),
          const SizedBox(height: 6),
          Text(text, textAlign: TextAlign.center),
          const SizedBox(height: 14),
          Center(
            child: Pill('${count(a.meals)} meals saved', icon: Icons.favorite, bg: Rp.card, fg: Rp.greenDark),
          ),
          const SizedBox(height: 26),
          for (final p in a.people)
            if (p['can_rate'] == true || p['rated'] == true) RateCard(a.id, p, onDone: reload),
          const SizedBox(height: 8),
          RpButton('View history', onPressed: () => context.go(me.isDonor ? '/pickups' : '/history')),
          const SizedBox(height: 10),
          RpButton('Back to home', style: BtnStyle.outline, onPressed: () => context.go('/home')),
        ],
      );
    },
  );
}
