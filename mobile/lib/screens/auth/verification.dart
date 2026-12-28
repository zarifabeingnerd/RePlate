import 'package:file_picker/file_picker.dart';
import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../../core/api.dart';
import '../../core/format.dart';
import '../../core/models.dart';
import '../../core/session.dart';
import '../../core/theme.dart';
import '../../widgets/common.dart';
import '../../widgets/forms.dart';

/// Accounts that are not active yet: upload a document, then wait for review.
class VerificationScreen extends StatefulWidget {
  const VerificationScreen({super.key});

  @override
  State<VerificationScreen> createState() => _VerificationScreenState();
}

class _VerificationScreenState extends State<VerificationScreen> {
  final _form = GlobalKey<FormState>();
  final _number = TextEditingController();
  String? _type;
  String? _fileName;
  Uint8List? _bytes;
  Map<String, String> _errors = {};

  @override
  void dispose() {
    _number.dispose();
    super.dispose();
  }

  Future<List<Json>> _load() async {
    final session = context.session;
    final docs = ((await session.api.get('/account/verification'))['data'] as List).cast<Json>();
    // Approval while waiting moves the person into the app.
    await session.refreshUser();
    return docs;
  }

  Future<void> _pick() async {
    final file = await FilePicker.pickFile(type: FileType.custom, allowedExtensions: const ['jpg', 'jpeg', 'png', 'pdf']);
    if (file == null) return;
    final bytes = await file.readAsBytes();
    if (mounted) {
      setState(() {
        _fileName = file.name;
        _bytes = bytes;
        _errors = {};
      });
    }
  }

  Future<void> _submit(Future<void> Function() reload) async {
    final ok = _form.currentState!.validate();
    if (_bytes == null) setState(() => _errors = {'document': 'Choose a photo or PDF of the document.'});
    if (!ok || _bytes == null) return;
    final r = await guard(
      context,
      () => context.api.upload(
        '/account/verification',
        {'document_type': _type, if (_number.text.trim().isNotEmpty) 'document_number': _number.text.trim()},
        [UploadFile('document', _fileName!, _bytes!)],
      ),
      onError: (e) => setState(() => _errors = e.fields),
    );
    if (r != null) await reload();
  }

  @override
  Widget build(BuildContext context) {
    final user = context.select<Session, AppUser?>((s) => s.userOrNull);
    if (user == null) return const Scaffold();
    return Loader<List<Json>>(
      load: _load,
      poll: const Duration(seconds: 20),
      loading: const Scaffold(
        body: Center(child: CircularProgressIndicator(color: Rp.green)),
      ),
      builder: (context, docs, reload) {
        final waiting = docs.any((d) => d['status'] == 'pending');
        final suspended = user.status == 'suspended';
        return Scaffold(
          body: SafeArea(
            child: RefreshIndicator(
              onRefresh: reload,
              child: Center(
                child: ConstrainedBox(
                  constraints: const BoxConstraints(maxWidth: 520),
                  child: ListView(
                    padding: const EdgeInsets.fromLTRB(24, 40, 24, 24),
                    children: [
                      Center(
                        child: CircleAvatar(
                          radius: 44,
                          backgroundColor: suspended ? Rp.redSoft : Rp.amberSoft,
                          child: Icon(
                            suspended ? Icons.block : (waiting ? Icons.hourglass_top_rounded : Icons.badge_outlined),
                            size: 40,
                            color: suspended ? Rp.red : const Color(0xFF9A5F06),
                          ),
                        ),
                      ),
                      const SizedBox(height: 18),
                      Text(
                        suspended ? 'Account suspended' : (waiting ? 'Verification in progress' : 'Verify your account'),
                        textAlign: TextAlign.center,
                        style: Rp.serif(23),
                      ),
                      const SizedBox(height: 8),
                      Text(
                        suspended
                            ? 'You cannot use RePlate right now.${user.statusReason == null ? '' : ' Reason: ${user.statusReason}'}'
                            : waiting
                            ? 'Our team is checking your document. This screen updates by itself when you are approved.'
                            : 'Upload one official document. It is only seen by our administrators.',
                        textAlign: TextAlign.center,
                        style: Rp.small.copyWith(fontSize: 14),
                      ),
                      const SizedBox(height: 24),
                      if (user.status == 'rejected' && user.statusReason != null)
                        Notice('Not approved: ${user.statusReason}. You can send another document.', danger: true),
                      if (!waiting && !suspended)
                        Form(
                          key: _form,
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.stretch,
                            children: [
                              RpSelect<String>(
                                'Document',
                                value: _type,
                                options: context.session.meta.options('document_types'),
                                grey: true,
                                error: _errors['document_type'],
                                onChanged: (v) => setState(() => _type = v),
                              ),
                              RpField('Document number (optional)', _number, grey: true, error: _errors['document_number'], maxLength: 64),
                              _DropBox(name: _fileName, error: _errors['document'], onTap: _pick),
                              const SizedBox(height: 18),
                              RpButton('Send for review', onPressed: () => _submit(reload)),
                            ],
                          ),
                        ),
                      if (docs.isNotEmpty) ...[
                        const SizedBox(height: 8),
                        const SectionTitle('Sent documents'),
                        for (final d in docs)
                          RpCard(
                            child: Row(
                              children: [
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text(d['type'], style: Rp.strong),
                                      Text(dateTime(DateTime.parse(d['created_at']).toLocal()), style: Rp.small),
                                    ],
                                  ),
                                ),
                                StatusPill(d['status'], d['status_label']),
                              ],
                            ),
                          ),
                      ],
                      const SizedBox(height: 12),
                      RpButton('Log out', style: BtnStyle.danger, onPressed: () => context.session.logout()),
                    ],
                  ),
                ),
              ),
            ),
          ),
        );
      },
    );
  }
}

class _DropBox extends StatelessWidget {
  const _DropBox({required this.name, required this.error, required this.onTap});

  final String? name;
  final String? error;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => Semantics(
    button: true,
    child: InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(12),
      child: Container(
        padding: const EdgeInsets.all(20),
        decoration: BoxDecoration(
          color: Rp.sage,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: error == null ? Rp.line : Rp.red),
        ),
        child: Column(
          children: [
            Icon(name == null ? Icons.cloud_upload_outlined : Icons.check_circle_outline, color: Rp.greenDark, size: 30),
            const SizedBox(height: 6),
            Text(name ?? 'Upload verification document', style: Rp.strong, textAlign: TextAlign.center),
            Text(
              error ?? (name == null ? 'JPG, PNG or PDF, up to 5 MB' : 'Tap to choose another file'),
              textAlign: TextAlign.center,
              style: Rp.small.copyWith(color: error == null ? null : Rp.red),
            ),
          ],
        ),
      ),
    ),
  );
}
