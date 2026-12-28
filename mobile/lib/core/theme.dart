import 'package:material_ui/material_ui.dart';

/// Colours sampled from the mobile reference (docs/design/mobile-reference.png).
abstract final class Rp {
  static const green = Color(0xFF779D58);
  static const greenDark = Color(0xFF4C6B33);
  static const bar = Color(0xFF5B7340);
  static const cream = Color(0xFFFDF7EE);
  static const card = Color(0xFFFEF9EC);
  static const amber = Color(0xFFF4BE62);
  static const amberDeep = Color(0xFFD9AB4A);
  static const amberSoft = Color(0xFFFCE6BD);
  static const sage = Color(0xFFE8ECDE);
  static const mint = Color(0xFFE6F6E4);
  static const input = Color(0xFFECE9E1);
  static const line = Color(0xFFBFB2A6);
  static const lineSoft = Color(0xFFD4C8BE);
  static const brown = Color(0xFF4A3228);
  static const ink = Color(0xFF3B342E);
  static const muted = Color(0xFF70675E);
  static const red = Color(0xFFB83F39);
  static const redSoft = Color(0xFFFBE7E4);
  static const blueSoft = Color(0xFFE0EAF6);
  static const blue = Color(0xFF2B4F7A);
  static const night = Color(0xFF1F3A2A);

  static const shadow = [BoxShadow(color: Color(0x1F4A3228), blurRadius: 4, offset: Offset(0, 2))];

  static TextStyle serif(double size, {Color color = brown, FontWeight weight = FontWeight.w700}) =>
      TextStyle(fontFamily: 'Fraunces', fontSize: size, height: 1.2, color: color, fontWeight: weight);

  static const small = TextStyle(fontSize: 13, color: muted, height: 1.4);
  static const strong = TextStyle(fontSize: 15, fontWeight: FontWeight.w700, color: ink, height: 1.3);
}

ThemeData buildTheme() {
  OutlineInputBorder border(Color c, [double w = 1]) => OutlineInputBorder(
    borderRadius: BorderRadius.circular(12),
    borderSide: BorderSide(color: c, width: w),
  );
  final base = ThemeData(
    useMaterial3: true,
    fontFamily: 'DM Sans',
    scaffoldBackgroundColor: Rp.cream,
    colorScheme: ColorScheme.fromSeed(seedColor: Rp.green).copyWith(
      primary: Rp.green,
      onPrimary: Colors.white,
      surface: Rp.cream,
      onSurface: Rp.ink,
      error: Rp.red,
      secondaryContainer: Rp.mint,
      onSecondaryContainer: Rp.greenDark,
    ),
  );
  return base.copyWith(
    textTheme: base.textTheme.apply(bodyColor: Rp.ink, displayColor: Rp.brown),
    inputDecorationTheme: InputDecorationTheme(
      filled: true,
      fillColor: Colors.white,
      isDense: true,
      contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
      hintStyle: const TextStyle(color: Rp.muted, fontSize: 14),
      errorMaxLines: 3,
      border: border(Rp.line),
      enabledBorder: border(Rp.line),
      focusedBorder: border(Rp.green, 2),
      errorBorder: border(Rp.red),
      focusedErrorBorder: border(Rp.red, 2),
    ),
    snackBarTheme: const SnackBarThemeData(behavior: SnackBarBehavior.floating, backgroundColor: Rp.night),
    switchTheme: SwitchThemeData(
      thumbColor: const WidgetStatePropertyAll(Colors.white),
      trackColor: WidgetStateProperty.resolveWith((s) => s.contains(WidgetState.selected) ? Rp.green : Rp.line),
      trackOutlineColor: const WidgetStatePropertyAll(Colors.transparent),
    ),
    chipTheme: ChipThemeData(
      backgroundColor: Colors.white,
      selectedColor: Rp.mint,
      side: const BorderSide(color: Rp.lineSoft),
      shape: const StadiumBorder(),
      labelStyle: const TextStyle(fontFamily: 'DM Sans', fontSize: 13, color: Rp.ink),
    ),
    dialogTheme: DialogThemeData(backgroundColor: Rp.cream, titleTextStyle: Rp.serif(20)),
    bottomSheetTheme: const BottomSheetThemeData(backgroundColor: Rp.cream, showDragHandle: true),
  );
}
