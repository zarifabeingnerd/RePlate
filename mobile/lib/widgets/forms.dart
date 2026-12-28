import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';

import '../core/format.dart';
import '../core/theme.dart';

/// Label above a field, as in the reference.
class Labeled extends StatelessWidget {
  const Labeled(this.label, {super.key, required this.child, this.help, this.merge = false});

  final String label;

  /// True for a single control, which a screen reader then announces with its label.
  /// False for a group, whose controls must stay separate.
  final bool merge;
  final Widget child;
  final String? help;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.only(bottom: 14),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        ExcludeSemantics(
          child: Padding(
            padding: const EdgeInsets.only(left: 2, bottom: 6),
            child: Text(
              label,
              style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w600, color: Rp.brown),
            ),
          ),
        ),
        if (merge)
          MergeSemantics(
            child: Semantics(label: label, child: child),
          )
        else
          Semantics(container: true, explicitChildNodes: true, label: label, child: child),
        if (help != null)
          Padding(
            padding: const EdgeInsets.only(top: 4, left: 2),
            child: Text(help!, style: Rp.small),
          ),
      ],
    ),
  );
}

class RpField extends StatefulWidget {
  const RpField(
    this.label,
    this.controller, {
    super.key,
    this.error,
    this.hint,
    this.help,
    this.keyboard,
    this.lines = 1,
    this.secret = false,
    this.grey = false,
    this.required = false,
    this.maxLength,
    this.autofill,
    this.digitsOnly = false,
    this.action,
    this.onSubmitted,
  });

  final String label;
  final TextEditingController controller;
  final String? error;
  final String? hint;
  final String? help;
  final TextInputType? keyboard;
  final int lines;
  final bool secret;

  /// Greyish fill used on the sign-in and registration screens.
  final bool grey;
  final bool required;
  final int? maxLength;
  final Iterable<String>? autofill;
  final bool digitsOnly;
  final TextInputAction? action;
  final VoidCallback? onSubmitted;

  @override
  State<RpField> createState() => _RpFieldState();
}

class _RpFieldState extends State<RpField> {
  bool _hidden = true;

  @override
  Widget build(BuildContext context) {
    final field = TextFormField(
      autovalidateMode: AutovalidateMode.onUserInteractionIfError,
      controller: widget.controller,
      obscureText: widget.secret && _hidden,
      autocorrect: !widget.secret,
      keyboardType: widget.digitsOnly ? TextInputType.number : widget.keyboard,
      textInputAction: widget.action,
      minLines: widget.lines,
      maxLines: widget.lines,
      autofillHints: widget.autofill,
      inputFormatters: [
        if (widget.digitsOnly) FilteringTextInputFormatter.digitsOnly,
        if (widget.maxLength != null) LengthLimitingTextInputFormatter(widget.maxLength),
      ],
      onFieldSubmitted: widget.onSubmitted == null ? null : (_) => widget.onSubmitted!(),
      validator: (v) => widget.required && (v == null || v.trim().isEmpty) ? 'Fill in this field.' : null,
      decoration: InputDecoration(
        hintText: widget.hint,
        errorText: widget.error,
        fillColor: widget.grey ? Rp.input : null,
        suffixIcon: widget.secret ? const SizedBox(width: 48) : null,
      ),
    );
    if (!widget.secret) return Labeled(widget.label, help: widget.help, merge: true, child: field);

    // The show/hide button lies over the field, so that it stays a control of its own.
    return Labeled(
      widget.label,
      help: widget.help,
      child: Stack(
        children: [
          MergeSemantics(
            child: Semantics(label: widget.label, child: field),
          ),
          Positioned(
            top: 1,
            right: 2,
            child: IconButton(
              tooltip: _hidden ? 'Show password' : 'Hide password',
              icon: Icon(_hidden ? Icons.visibility_outlined : Icons.visibility_off_outlined, size: 20),
              onPressed: () => setState(() => _hidden = !_hidden),
            ),
          ),
        ],
      ),
    );
  }
}

class RpSelect<T> extends StatelessWidget {
  const RpSelect(this.label, {super.key, required this.value, required this.options, required this.onChanged, this.error, this.grey = false, this.hint});

  final String label;
  final T? value;
  final Map<T, String> options;
  final ValueChanged<T?> onChanged;
  final String? error;
  final bool grey;
  final String? hint;

  @override
  Widget build(BuildContext context) => Labeled(
    merge: true,
    label,
    child: DropdownButtonFormField<T>(
      autovalidateMode: AutovalidateMode.onUserInteractionIfError,
      initialValue: value,
      isExpanded: true,
      borderRadius: BorderRadius.circular(12),
      dropdownColor: Colors.white,
      hint: Text(hint ?? 'Choose'),
      validator: (v) => v == null ? 'Choose one.' : null,
      decoration: InputDecoration(errorText: error, fillColor: grey ? Rp.input : null),
      items: [
        for (final e in options.entries)
          DropdownMenuItem(
            value: e.key,
            child: Text(e.value, overflow: TextOverflow.ellipsis),
          ),
      ],
      onChanged: onChanged,
    ),
  );
}

/// Switch inside an outlined box ("Make recurring").
class SwitchBox extends StatelessWidget {
  const SwitchBox(this.title, {super.key, required this.value, required this.onChanged, this.hint});

  final String title;
  final String? hint;
  final bool value;
  final ValueChanged<bool> onChanged;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.only(bottom: 14),
    child: Material(
      color: Colors.white,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(12),
        side: const BorderSide(color: Rp.line),
      ),
      clipBehavior: Clip.antiAlias,
      child: SwitchListTile(
        value: value,
        onChanged: onChanged,
        title: Text(title, style: Rp.strong),
        subtitle: hint == null ? null : Text(hint!, style: Rp.small),
        contentPadding: const EdgeInsets.symmetric(horizontal: 14),
      ),
    ),
  );
}

/// Opens a date picker, then a time picker.
class DateTimeField extends StatelessWidget {
  const DateTimeField(this.label, {super.key, required this.value, required this.first, required this.last, required this.onChanged, this.error});

  final String label;
  final DateTime? value;
  final DateTime first;
  final DateTime last;
  final ValueChanged<DateTime> onChanged;
  final String? error;

  Future<void> _pick(BuildContext context) async {
    final start = value ?? first;
    final day = await showDatePicker(
      context: context,
      firstDate: DateUtils.dateOnly(first),
      lastDate: last,
      initialDate: start.isBefore(first) ? first : (start.isAfter(last) ? last : start),
    );
    if (day == null || !context.mounted) return;
    final time = await showTimePicker(context: context, initialTime: TimeOfDay.fromDateTime(start));
    if (time != null) onChanged(DateTime(day.year, day.month, day.day, time.hour, time.minute));
  }

  @override
  Widget build(BuildContext context) =>
      PickerField(label, text: value == null ? null : dateTime(value!), icon: Icons.schedule, error: error, onTap: () => _pick(context));
}

/// A read-only field that opens something when tapped.
class PickerField extends StatelessWidget {
  const PickerField(this.label, {super.key, required this.text, required this.onTap, this.icon = Icons.expand_more, this.error, this.hint = 'Choose'});

  final String label;
  final String? text;
  final String hint;
  final IconData icon;
  final String? error;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => Labeled(
    merge: true,
    label,
    child: Semantics(
      button: true,
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(12),
        child: InputDecorator(
          decoration: InputDecoration(
            errorText: error,
            suffixIcon: Icon(icon, size: 20, color: Rp.muted),
          ),
          child: Text(text ?? hint, style: TextStyle(fontSize: 15, color: text == null ? Rp.muted : Rp.ink)),
        ),
      ),
    ),
  );
}

/// One box per digit; a single real text field underneath handles typing and paste.
class OtpInput extends StatefulWidget {
  const OtpInput({super.key, required this.controller, required this.length, this.onCompleted});

  final TextEditingController controller;
  final int length;
  final VoidCallback? onCompleted;

  @override
  State<OtpInput> createState() => _OtpInputState();
}

class _OtpInputState extends State<OtpInput> {
  final _focus = FocusNode();

  @override
  void initState() {
    super.initState();
    widget.controller.addListener(_changed);
    _focus.addListener(_changed);
  }

  String _before = '';

  void _changed() {
    if (!mounted) return;
    // A rejected code is cleared: put the cursor back so the next one can be typed at once.
    final text = widget.controller.text;
    if (text.isEmpty && _before.length == widget.length) _focus.requestFocus();
    _before = text;
    setState(() {});
  }

  @override
  void dispose() {
    widget.controller.removeListener(_changed);
    _focus.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final text = widget.controller.text;
    return Stack(
      children: [
        ExcludeSemantics(
          child: OtpBoxes(text, length: widget.length, active: _focus.hasFocus ? text.length : -1),
        ),
        Positioned.fill(
          child: Semantics(
            label: '${widget.length}-digit code',
            child: TextField(
              controller: widget.controller,
              focusNode: _focus,
              autofocus: true,
              showCursor: false,
              enableInteractiveSelection: false,
              keyboardType: TextInputType.number,
              autofillHints: const [AutofillHints.oneTimeCode],
              inputFormatters: [FilteringTextInputFormatter.digitsOnly, LengthLimitingTextInputFormatter(widget.length)],
              style: const TextStyle(color: Colors.transparent),
              decoration: const InputDecoration(filled: false, border: InputBorder.none, enabledBorder: InputBorder.none, focusedBorder: InputBorder.none),
              onChanged: (v) {
                if (v.length == widget.length) widget.onCompleted?.call();
              },
            ),
          ),
        ),
      ],
    );
  }
}

class OtpBoxes extends StatelessWidget {
  const OtpBoxes(this.code, {super.key, required this.length, this.active = -1});

  final String code;
  final int length;
  final int active;

  @override
  Widget build(BuildContext context) => Row(
    mainAxisAlignment: MainAxisAlignment.center,
    children: [
      for (var i = 0; i < length; i++)
        Flexible(
          child: Container(
            constraints: const BoxConstraints(maxWidth: 46),
            height: 50,
            margin: const EdgeInsets.symmetric(horizontal: 4),
            alignment: Alignment.center,
            decoration: BoxDecoration(
              color: Rp.card,
              borderRadius: BorderRadius.circular(10),
              border: Border.all(color: i == active ? Rp.green : Rp.amber, width: i == active ? 2 : 1.4),
            ),
            child: Text(
              i < code.length ? code[i] : '',
              style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w700, color: Rp.ink),
            ),
          ),
        ),
    ],
  );
}
