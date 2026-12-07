import '../config/api_config.dart';

/// Approved INABA System Roles from database/schema.sql (Table 1: roles)
enum UserRole {
  requester('requester', 'طالب العمرة', 'Requester'),
  performer('performer', 'مؤدي العمرة', 'Performer'),
  supervisor('supervisor', 'المشرف الميداني', 'Supervisor'),
  admin('admin', 'مدير النظام', 'Administrator');

  final String code;
  final String titleAr;
  final String titleEn;

  const UserRole(this.code, this.titleAr, this.titleEn);

  /// Mobile-interactive roles with full mobile experiences
  bool get isMobileInteractive =>
      this == UserRole.requester ||
      this == UserRole.performer ||
      this == UserRole.admin ||
      this == UserRole.supervisor;

  /// Web-first supervisory role (now fully interactive on mobile in Phase 1)
  bool get isWebFirst => false;

  static UserRole? fromCode(String? code) {
    if (code == null) return null;
    for (final role in UserRole.values) {
      if (role.code.toLowerCase() == code.toLowerCase()) {
        return role;
      }
    }
    return null;
  }
}

/// Authenticated User Model mapping to backend users entity
/// Strictly safe: NEVER contains password hashes or server credentials.
class UserModel {
  final int id;
  final String identityType;
  final String identityIssuingCountryCode;
  final String identityNumber;
  final String fullName;
  final String email;
  final String phoneNumber;
  final String accountStatus;
  final String? profileImagePath;
  final String? avatarUrl;
  final List<UserRole> roles;

  const UserModel({
    required this.id,
    required this.identityType,
    required this.identityIssuingCountryCode,
    required this.identityNumber,
    required this.fullName,
    required this.email,
    required this.phoneNumber,
    required this.accountStatus,
    this.profileImagePath,
    this.avatarUrl,
    required this.roles,
  });

  factory UserModel.fromJson(Map<String, dynamic> rawJson) {
    // Handle nested 'user' wrapper if present
    final json = (rawJson['user'] is Map<String, dynamic>)
        ? rawJson['user'] as Map<String, dynamic>
        : rawJson;

    final rawRoles = json['roles'];
    final List<UserRole> parsedRoles = [];

    if (rawRoles is List) {
      for (final r in rawRoles) {
        if (r is String) {
          final role = UserRole.fromCode(r);
          if (role != null) parsedRoles.add(role);
        } else if (r is Map && r['role_name'] is String) {
          final role = UserRole.fromCode(r['role_name']);
          if (role != null) parsedRoles.add(role);
        }
      }
    }

    final rawPath = (json['profile_image_path'] ?? json['profile_photo'] ?? json['photo_path'])?.toString().trim();
    final rawAvatar = (json['avatar_url'] ?? json['avatar'] ?? json['photo_url'])?.toString().trim();

    final cleanPath = (rawPath != null && rawPath.isNotEmpty) ? rawPath : null;
    final cleanAvatar = (rawAvatar != null && rawAvatar.isNotEmpty) ? rawAvatar : cleanPath;

    return UserModel(
      id: json['id'] is int ? json['id'] : int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      identityType: json['identity_type']?.toString() ?? 'national_id',
      identityIssuingCountryCode: json['identity_issuing_country_code']?.toString() ?? 'SAU',
      identityNumber: json['identity_number']?.toString() ?? '',
      fullName: json['full_name']?.toString() ?? '',
      email: json['email']?.toString() ?? '',
      phoneNumber: json['phone_number']?.toString() ?? '',
      accountStatus: json['account_status']?.toString() ?? 'active',
      profileImagePath: cleanPath ?? cleanAvatar,
      avatarUrl: cleanAvatar,
      roles: parsedRoles,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'identity_type': identityType,
      'identity_issuing_country_code': identityIssuingCountryCode,
      'identity_number': identityNumber,
      'full_name': fullName,
      'email': email,
      'phone_number': phoneNumber,
      'account_status': accountStatus,
      'profile_image_path': profileImagePath,
      'avatar_url': avatarUrl,
      'roles': roles.map((r) => r.code).toList(),
    };
  }

  UserModel copyWith({
    String? fullName,
    String? email,
    String? phoneNumber,
    String? profileImagePath,
    String? avatarUrl,
    bool clearAvatar = false,
  }) {
    return UserModel(
      id: id,
      identityType: identityType,
      identityIssuingCountryCode: identityIssuingCountryCode,
      identityNumber: identityNumber,
      fullName: fullName ?? this.fullName,
      email: email ?? this.email,
      phoneNumber: phoneNumber ?? this.phoneNumber,
      accountStatus: accountStatus,
      profileImagePath: clearAvatar ? null : (profileImagePath ?? this.profileImagePath),
      avatarUrl: clearAvatar ? null : (avatarUrl ?? this.avatarUrl),
      roles: roles,
    );
  }

  bool hasRole(UserRole role) => roles.contains(role);
  bool get isMultiRole => roles.length > 1;

  /// Check if the user possesses at least one mobile-interactive role (Requester or Performer)
  bool get hasMobileRole => roles.any((r) => r.isMobileInteractive);

  /// Return all mobile-interactive roles owned by this user
  List<UserRole> get mobileRoles => roles.where((r) => r.isMobileInteractive).toList();

  /// Return all web-first roles owned by this user (Admin or Supervisor)
  List<UserRole> get webFirstRoles => roles.where((r) => r.isWebFirst).toList();

  /// Returns true if user only holds web-first roles (no mobile-interactive roles)
  bool get isPureWebFirst => roles.isNotEmpty && roles.every((r) => r.isWebFirst);

  /// Returns true if user has more than one mobile-interactive role to switch between
  bool get hasMultipleMobileRoles => mobileRoles.length > 1;

  /// Returns the resolved absolute URL for user's avatar image, if available
  String? get resolvedAvatarUrl => ApiConfig.resolveAssetUrl(avatarUrl ?? profileImagePath);
}
