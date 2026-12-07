import 'package:flutter_test/flutter_test.dart';
import 'package:inaba_mobile/core/config/api_config.dart';
import 'package:inaba_mobile/core/models/user_model.dart';

void main() {
  group('ApiConfig.resolveAssetUrl Unit Tests', () {
    test('Resolves relative avatar path against production host cleanly', () {
      const prodUrl = 'https://novacore.blog/api/v1';
      final resolved = ApiConfig.resolveAssetUrl(
        'uploads/avatars/avatar_15_123456.jpg',
        overrideBaseUrl: prodUrl,
      );
      expect(resolved, equals('https://novacore.blog/uploads/avatars/avatar_15_123456.jpg'));
    });

    test('Strips legacy /INABA-PROJECT/website prefix if present in database path on production', () {
      const prodUrl = 'https://novacore.blog/api/v1';
      final resolved = ApiConfig.resolveAssetUrl(
        '/INABA-PROJECT/website/uploads/avatars/avatar_15_123456.jpg',
        overrideBaseUrl: prodUrl,
      );
      expect(resolved, equals('https://novacore.blog/uploads/avatars/avatar_15_123456.jpg'));
    });

    test('Preserves absolute HTTPS URL untouched when matching host', () {
      const prodUrl = 'https://novacore.blog/api/v1';
      const absUrl = 'https://novacore.blog/uploads/avatars/avatar_15_123456.jpg';
      final resolved = ApiConfig.resolveAssetUrl(
        absUrl,
        overrideBaseUrl: prodUrl,
      );
      expect(resolved, equals(absUrl));
    });

    test('Rewrites localhost / 127.0.0.1 avatar URL from database to match active host', () {
      const prodUrl = 'https://novacore.blog/api/v1';
      const localUrl = 'http://localhost/INABA-PROJECT/website/uploads/avatars/avatar_15_123456.jpg';
      final resolved = ApiConfig.resolveAssetUrl(
        localUrl,
        overrideBaseUrl: prodUrl,
      );
      expect(resolved, equals('https://novacore.blog/uploads/avatars/avatar_15_123456.jpg'));
    });

    test('Returns null for null or empty input', () {
      expect(ApiConfig.resolveAssetUrl(null), isNull);
      expect(ApiConfig.resolveAssetUrl(''), isNull);
      expect(ApiConfig.resolveAssetUrl('   '), isNull);
    });
  });

  group('UserModel Avatar Serialization & CopyWith Tests', () {
    test('Parses avatar_url and profile_image_path interchangeably', () {
      final json1 = {
        'id': 15,
        'full_name': 'Ahmad Tester',
        'email': 'ahmad@example.com',
        'phone_number': '+966500000000',
        'roles': ['requester'],
        'avatar_url': 'uploads/avatars/avatar_15.jpg',
      };
      final user1 = UserModel.fromJson(json1);
      expect(user1.avatarUrl, equals('uploads/avatars/avatar_15.jpg'));

      final json2 = {
        'id': 15,
        'full_name': 'Ahmad Tester',
        'email': 'ahmad@example.com',
        'phone_number': '+966500000000',
        'roles': ['requester'],
        'profile_image_path': 'uploads/avatars/avatar_15_profile.jpg',
      };
      final user2 = UserModel.fromJson(json2);
      expect(user2.avatarUrl, equals('uploads/avatars/avatar_15_profile.jpg'));
    });

    test('copyWith allows clearing avatar state cleanly', () {
      final user = UserModel(
        id: 15,
        identityType: 'national_id',
        identityIssuingCountryCode: 'SA',
        identityNumber: '1000000000',
        fullName: 'Ahmad Tester',
        email: 'ahmad@example.com',
        phoneNumber: '+966500000000',
        accountStatus: 'active',
        roles: const [UserRole.requester],
        avatarUrl: 'uploads/avatars/avatar_15.jpg',
      );
      expect(user.avatarUrl, isNotNull);

      final clearedUser = user.copyWith(clearAvatar: true);
      expect(clearedUser.avatarUrl, isNull);
      expect(clearedUser.id, equals(15));
      expect(clearedUser.fullName, equals('Ahmad Tester'));
    });
  });
}
