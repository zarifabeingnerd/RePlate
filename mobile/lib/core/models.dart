import 'api.dart';

/// Typed views over the API's JSON (see app/Http/Resources in the Laravel project).

DateTime? _date(Object? v) => v == null ? null : DateTime.parse(v as String).toLocal();
double? _dbl(Object? v) => (v as num?)?.toDouble();
List<Json> _list(Object? v) => (v as List? ?? const []).cast<Json>();

extension type AppUser(Json j) {
  int get id => j['id'];
  String get name => j['name'];
  String get displayName => j['display_name'];
  String get email => j['email'];
  String? get phone => j['phone'];
  String? get address => j['address'];
  double? get lat => _dbl(j['latitude']);
  double? get lng => _dbl(j['longitude']);
  bool get notifySms => j['notify_sms'] == true;
  String get role => j['role'];
  String get roleLabel => j['role_label'];
  String get status => j['status'];
  String get statusLabel => j['status_label'];
  String? get statusReason => j['status_reason'];
  double? get rating => _dbl(j['rating']);
  DateTime? get joinedAt => _date(j['joined_at']);
  Json? get organization => j['organization'];
  Json? get recipient => j['recipient'];
  Json? get rider => j['rider'];
  List<Json> get documents => _list(j['documents']);

  bool get isActive => status == 'active';
  bool get isDonor => role == 'donor';
  bool get isRecipient => role == 'recipient';
  bool get isRider => role == 'rider';
  bool get isAdmin => role == 'admin';

  /// Grocery donors get the supershop variant of the donor screens.
  bool get isSupershop => isDonor && organization?['type'] == 'grocery';
}

extension type Listing(Json j) {
  int get id => j['id'];
  String get title => j['title'];
  String? get description => j['description'];
  int get categoryId => j['category']['id'];
  String get category => j['category']['name'] ?? '';
  int get quantity => j['quantity'];
  int get remaining => j['quantity_remaining'];
  String get unit => j['unit'];
  double get mealsPerUnit => _dbl(j['meals_per_unit']) ?? 0;
  String get status => j['status'];
  String get statusLabel => j['status_label'];
  String get storage => j['storage_condition'];
  String get storageLabel => j['storage_label'];
  List<String> get tags => (j['dietary_tags'] as List).cast<String>();
  String? get allergens => j['allergens'];
  DateTime? get preparedAt => _date(j['prepared_at']);
  DateTime get expiresAt => _date(j['expires_at'])!;
  DateTime? get windowEndsAt => _date(j['claim_window_ends_at']);
  bool get inWindow => j['in_claim_window'] == true;
  bool get isClaimable => j['is_claimable'] == true;
  bool get needsDelivery => j['needs_delivery'] == true;
  String get address => j['pickup_address'];
  String? get instructions => j['pickup_instructions'];
  double get lat => _dbl(j['latitude'])!;
  double get lng => _dbl(j['longitude'])!;
  List<String> get images => (j['images'] as List).cast<String>();
  double? get distanceKm => _dbl(j['distance_km']);
  int get donorId => j['donor']['id'];
  String get donorName => j['donor']['name'] ?? '';
  int get pendingClaims => j['pending_claims'] ?? 0;
  int get mealsSaved => j['meals_saved'] ?? 0;
  DateTime get createdAt => _date(j['created_at'])!;

  // Detail only.
  List<Claim> get claims => _list(j['claims']).map(Claim.new).toList();
  List<Json> get matches => _list(j['matches']);
  List<Json> get events => _list(j['events']);
  Claim? get myClaim => j['my_claim'] == null ? null : Claim(j['my_claim']);
  bool get canClaim => j['can_claim'] == true;
  int get capacityLeft => j['capacity_left'] ?? 0;
  bool get deliveryOnly => j['delivery_only'] == true;
  int get waitingRequests => j['waiting_requests'] ?? 0;
  double? get donorRating => _dbl(j['donor_rating']);

  /// Editable while open and nobody has been given food from it yet.
  bool get canEdit => isClaimable && remaining == quantity;
}

extension type Claim(Json j) {
  int get id => j['id'];
  String get status => j['status'];
  String get statusLabel => j['status_label'];
  int get quantity => j['quantity'];
  String? get methodLabel => j['method_label'];
  DateTime get createdAt => _date(j['created_at'])!;
  Json? get recipient => j['recipient'];
  Listing get listing => Listing(j['listing']);
  Json? get allocation => j['allocation'];
  bool get canCancel => j['can_cancel'] == true;
  bool get isPending => status == 'pending';
  double? get distanceKm => _dbl(j['distance_km']);
}

extension type Party(Json j) {
  int get id => j['id'];
  String get name => j['name'];
  String? get address => j['address'];
  double? get lat => _dbl(j['latitude']);
  double? get lng => _dbl(j['longitude']);
  String? get phone => j['phone'];
}

extension type Allocation(Json j) {
  int get id => j['id'];
  String get status => j['status'];
  String get statusLabel => j['status_label'];
  bool get isOpen => j['is_open'] == true;
  bool get isDone => status == 'completed';
  bool get isDelivery => j['method'] == 'rider_delivery';
  String get methodLabel => j['method_label'];
  int get quantity => j['quantity'];
  String get unit => j['unit'];
  DateTime? get deadline => _date(j['pickup_deadline']);
  DateTime? get completedAt => _date(j['completed_at']);
  DateTime get updatedAt => _date(j['updated_at'])!;
  int get meals => j['meals_saved'];
  double get kg => _dbl(j['weight_kg'])!;
  double get co2 => _dbl(j['co2_kg'])!;
  Listing get listing => Listing(j['listing']);
  Party get donor => Party(j['donor']);
  Party get recipient => Party(j['recipient']);
  Party? get rider => j['rider'] == null ? null : Party(j['rider']);
  Json? get task => j['task'];

  // Detail only.
  Json? get code => j['code'];
  bool get canConfirmPickup => j['can_confirm_pickup'] == true;
  bool get canMessage => j['can_message'] == true;
  List<Json> get events => _list(j['events']);
  List<Json> get people => _list(j['people']);
}

extension type DeliveryTask(Json j) {
  int get id => j['id'];
  int get allocationId => j['allocation_id'];
  String get status => j['status'];
  String get statusLabel => j['status_label'];
  bool get mine => j['mine'] == true;
  double? get tripKm => _dbl(j['trip_km']);
  double? get pickupKm => _dbl(j['pickup_distance_km']);
  int get points => j['points'];
  int get quantity => j['quantity'];
  String get unit => j['unit'];
  DateTime? get deadline => _date(j['pickup_deadline']);
  DateTime? get deliveredAt => _date(j['delivered_at']);
  DateTime get updatedAt => _date(j['updated_at'])!;
  Listing get listing => Listing(j['listing']);
  Party get pickup => Party(j['pickup']);
  Party get dropoff => Party(j['dropoff']);
}

/// Form options served by GET /meta.
extension type Meta(Json j) {
  List<Json> get categories => _list(j['categories']);
  Map<String, String> options(String key) => (j[key] as Map).map((k, v) => MapEntry('$k', '$v'));
  int get otpLength => j['otp_length'];
  int get maxImages => j['max_images'];
  double get radiusKm => _dbl(j['match_radius_km'])!;
  double get defaultLat => _dbl(j['map']['default_lat'])!;
  double get defaultLng => _dbl(j['map']['default_lng'])!;
  bool needsOrganization(String type) => (j['types_with_organization'] as List).contains(type);
}
