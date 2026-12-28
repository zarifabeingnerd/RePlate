import 'package:flutter/foundation.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:geolocator/geolocator.dart';
import 'package:latlong2/latlong.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../core/config.dart';
import '../core/theme.dart';
import 'common.dart';

class MapPoint {
  const MapPoint(this.lat, this.lng, this.label, this.icon, this.color);

  MapPoint.pickup(double lat, double lng, [String label = 'Pickup']) : this(lat, lng, label, Icons.storefront, Rp.greenDark);
  MapPoint.dropoff(double lat, double lng, [String label = 'Drop-off']) : this(lat, lng, label, Icons.home, const Color(0xFFC9552B));
  MapPoint.me(double lat, double lng) : this(lat, lng, 'You', Icons.person_pin, Rp.blue);

  final double lat;
  final double lng;
  final String label;
  final IconData icon;
  final Color color;

  LatLng get at => LatLng(lat, lng);
}

/// Live OpenStreetMap with markers and, optionally, a dashed straight line between them.
class MapView extends StatelessWidget {
  const MapView({super.key, required this.points, this.height = 200, this.line = false, this.overlay, this.onTapPoint});

  final List<MapPoint> points;
  final double height;
  final bool line;
  final Widget? overlay;
  final void Function(MapPoint)? onTapPoint;

  @override
  Widget build(BuildContext context) {
    if (points.isEmpty) return const SizedBox.shrink();
    final spread = {for (final p in points) p.at}.length > 1;
    return Container(
      height: height,
      margin: const EdgeInsets.only(bottom: 14),
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: Rp.line),
      ),
      clipBehavior: Clip.antiAlias,
      child: Stack(
        children: [
          FlutterMap(
            key: ValueKey(points.map((p) => '${p.lat},${p.lng}').join('|')),
            options: MapOptions(
              initialCenter: points.first.at,
              initialZoom: 14,
              initialCameraFit: spread
                  ? CameraFit.coordinates(
                      coordinates: [for (final p in points) p.at],
                      padding: EdgeInsets.fromLTRB(44, overlay == null ? 44 : 104, 44, 36),
                      maxZoom: 15,
                    )
                  : null,
              interactionOptions: const InteractionOptions(flags: InteractiveFlag.all & ~InteractiveFlag.rotate),
            ),
            children: [
              const OsmTiles(),
              if (line && spread)
                PolylineLayer(
                  polylines: [
                    Polyline(
                      points: [for (final p in points.take(2)) p.at],
                      color: Rp.greenDark,
                      strokeWidth: 3.5,
                      pattern: StrokePattern.dashed(segments: const [10, 7]),
                    ),
                  ],
                ),
              MarkerLayer(
                markers: [
                  for (final p in points)
                    Marker(
                      point: p.at,
                      width: 40,
                      height: 40,
                      child: Tooltip(
                        message: p.label,
                        child: GestureDetector(onTap: onTapPoint == null ? null : () => onTapPoint!(p), child: MapPin(p.icon, p.color)),
                      ),
                    ),
                ],
              ),
              const OsmCredit(),
            ],
          ),
          if (overlay != null) Positioned(left: 10, right: 10, top: 10, child: overlay!),
        ],
      ),
    );
  }
}

class OsmTiles extends StatelessWidget {
  const OsmTiles({super.key});

  @override
  Widget build(BuildContext context) => TileLayer(urlTemplate: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', userAgentPackageName: AppConfig.packageName);
}

class OsmCredit extends StatelessWidget {
  const OsmCredit({super.key});

  @override
  Widget build(BuildContext context) => Align(
    alignment: Alignment.bottomRight,
    child: GestureDetector(
      onTap: () => launchUrl(Uri.parse('https://www.openstreetmap.org/copyright')),
      child: Container(
        color: const Color(0xCCFFFFFF),
        padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
        child: const Text('© OpenStreetMap contributors', style: TextStyle(fontSize: 10, color: Rp.ink)),
      ),
    ),
  );
}

class MapPin extends StatelessWidget {
  const MapPin(this.icon, this.color, {super.key});

  final IconData icon;
  final Color color;

  @override
  Widget build(BuildContext context) => Container(
    decoration: BoxDecoration(
      color: color,
      shape: BoxShape.circle,
      border: Border.all(color: Colors.white, width: 3),
      boxShadow: const [BoxShadow(color: Color(0x55000000), blurRadius: 4, offset: Offset(0, 2))],
    ),
    child: Icon(icon, color: Colors.white, size: 18),
  );
}

/// Dark rounded label over a map ("Awaiting pickup · 1h 20m").
class MapPill extends StatelessWidget {
  const MapPill({super.key, required this.child});

  final Widget child;

  @override
  Widget build(BuildContext context) => Align(
    alignment: Alignment.topLeft,
    child: Container(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
      decoration: BoxDecoration(color: Rp.night, borderRadius: BorderRadius.circular(20)),
      child: DefaultTextStyle.merge(
        style: const TextStyle(color: Colors.white, fontSize: 13, fontWeight: FontWeight.w600),
        child: child,
      ),
    ),
  );
}

/// Turn-by-turn directions in the phone's maps app.
Future<void> openDirections(BuildContext context, double lat, double lng) async {
  final google = Uri.parse('https://www.google.com/maps/dir/?api=1&destination=$lat,$lng');
  final apple = Uri.parse('https://maps.apple.com/?daddr=$lat,$lng');
  final ok = await launchUrl(!kIsWeb && defaultTargetPlatform == TargetPlatform.iOS ? apple : google, mode: LaunchMode.externalApplication);
  if (!ok && context.mounted) toast(context, 'No maps app could be opened.', error: true);
}

/// The phone's position, or a message explaining why it is unavailable.
Future<Position?> currentPosition(BuildContext context) async {
  void say(String m) {
    if (context.mounted) toast(context, m, error: true);
  }

  try {
    if (!await Geolocator.isLocationServiceEnabled()) {
      say('Turn on location on your phone, or tap the map instead.');
      return null;
    }
    var permission = await Geolocator.checkPermission();
    if (permission == LocationPermission.denied) permission = await Geolocator.requestPermission();
    if (permission == LocationPermission.denied || permission == LocationPermission.deniedForever) {
      say('Location is not allowed for RePlate. Tap the map instead.');
      return null;
    }
    return await Geolocator.getCurrentPosition(locationSettings: const LocationSettings(timeLimit: Duration(seconds: 12)));
  } on Exception {
    say('Your position could not be found. Tap the map instead.');
    return null;
  }
}

/// Tap the map or use the phone's position.
class LocationPicker extends StatefulWidget {
  const LocationPicker({super.key, required this.value, required this.fallback, required this.onChanged, this.error});

  final LatLng? value;
  final LatLng fallback;
  final ValueChanged<LatLng> onChanged;
  final String? error;

  @override
  State<LocationPicker> createState() => _LocationPickerState();
}

class _LocationPickerState extends State<LocationPicker> {
  final _map = MapController();

  @override
  void dispose() {
    _map.dispose();
    super.dispose();
  }

  Future<void> _locate() async {
    final p = await currentPosition(context);
    if (p == null || !mounted) return;
    final at = LatLng(p.latitude, p.longitude);
    widget.onChanged(at);
    _map.move(at, 15);
  }

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.only(bottom: 14),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Row(
          children: [
            const Expanded(
              child: Text(
                'Location on the map',
                style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w600, color: Rp.brown),
              ),
            ),
            TextButton.icon(
              onPressed: _locate,
              style: TextButton.styleFrom(foregroundColor: Rp.greenDark),
              icon: const Icon(Icons.my_location, size: 18),
              label: const Text('Use my location'),
            ),
          ],
        ),
        Container(
          height: 190,
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(12),
            border: Border.all(color: widget.error == null ? Rp.line : Rp.red),
          ),
          clipBehavior: Clip.antiAlias,
          child: FlutterMap(
            mapController: _map,
            options: MapOptions(
              initialCenter: widget.value ?? widget.fallback,
              initialZoom: widget.value == null ? 12 : 15,
              onTap: (_, at) => widget.onChanged(at),
              interactionOptions: const InteractionOptions(flags: InteractiveFlag.all & ~InteractiveFlag.rotate),
            ),
            children: [
              const OsmTiles(),
              if (widget.value != null)
                MarkerLayer(
                  markers: [Marker(point: widget.value!, width: 40, height: 40, child: const MapPin(Icons.place, Rp.greenDark))],
                ),
              const OsmCredit(),
            ],
          ),
        ),
        Padding(
          padding: const EdgeInsets.only(top: 4, left: 2),
          child: Text(
            widget.error ?? (widget.value == null ? 'Tap the map to place the pin.' : 'Tap the map to move the pin.'),
            style: Rp.small.copyWith(color: widget.error == null ? null : Rp.red),
          ),
        ),
      ],
    ),
  );
}
