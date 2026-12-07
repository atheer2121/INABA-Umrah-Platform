import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../../../core/config/api_config.dart';
import '../../../core/models/user_model.dart';

/// Premium Profile Summary Card matching the approved visual specification (Section 5)
///
/// Layout in Arabic RTL:
/// - RIGHT: Large circular user avatar with actual photo support & camera badge
/// - CENTER: User full name, active role, email address with email icon
/// - LEFT: Rounded action button "تعديل الملف الشخصي" with edit icon
///
/// Features:
/// - Ivory / off-white elevated surface with 24px curved corners
/// - Subtle gold accent border and soft restrained shadow
/// - Overlaps the bottom of the Kaaba hero header
/// - Supports both RTL and LTR directionality properly
class RequesterSettingsProfileCard extends StatelessWidget {
  final UserModel user;
  final VoidCallback onEditProfile;
  final VoidCallback? onChangeAvatar;
  final bool isUploadingAvatar;

  const RequesterSettingsProfileCard({
    super.key,
    required this.user,
    required this.onEditProfile,
    this.onChangeAvatar,
    this.isUploadingAvatar = false,
  });

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final colorScheme = theme.colorScheme;
    final isRtl = Directionality.of(context) == TextDirection.rtl;

    // Background color: Premium ivory/off-white in light mode, dark sanctuary card in dark mode
    final cardBgColor = isDark ? const Color(0xFF14241C) : const Color(0xFFFCFBF7);
    final borderColor = isDark
        ? AppTheme.accentGold.withValues(alpha: 0.25)
        : const Color(0xFFE8E2D2);

    final resolvedAvatarUrl = ApiConfig.resolveAssetUrl(user.avatarUrl ?? user.profileImagePath);

    // 1. Avatar Widget (Start in RTL = Physical Right, Start in LTR = Physical Left)
    final avatarWidget = Stack(
      clipBehavior: Clip.none,
      children: [
        GestureDetector(
          onTap: isUploadingAvatar ? null : onChangeAvatar,
          child: Container(
            width: 62,
            height: 62,
            decoration: BoxDecoration(
              shape: BoxShape.circle,
              color: isDark ? const Color(0xFF1E3529) : const Color(0xFFE7ECE9),
              border: Border.all(
                color: AppTheme.accentGold.withValues(alpha: 0.6),
                width: 2,
              ),
              boxShadow: [
                BoxShadow(
                  color: Colors.black.withValues(alpha: 0.08),
                  blurRadius: 8,
                  offset: const Offset(0, 3),
                ),
              ],
            ),
            child: ClipOval(
              child: isUploadingAvatar
                  ? Container(
                      color: isDark ? const Color(0xFF1E3529) : const Color(0xFFE7ECE9),
                      child: const Center(
                        child: SizedBox(
                          width: 20,
                          height: 20,
                          child: CircularProgressIndicator(
                            strokeWidth: 2,
                            color: AppTheme.accentGold,
                          ),
                        ),
                      ),
                    )
                  : resolvedAvatarUrl != null
                      ? Image.network(
                          resolvedAvatarUrl,
                          fit: BoxFit.cover,
                          width: 62,
                          height: 62,
                          errorBuilder: (context, error, stackTrace) => _buildFallbackAvatar(isDark),
                        )
                      : _buildFallbackAvatar(isDark),
            ),
          ),
        ),

        // Interactive Camera Badge at bottom corner
        PositionedDirectional(
          bottom: -1,
          end: -1,
          child: Material(
            color: Colors.transparent,
            shape: const CircleBorder(),
            child: InkWell(
              onTap: isUploadingAvatar ? null : onChangeAvatar,
              customBorder: const CircleBorder(),
              child: Container(
                width: 22,
                height: 22,
                decoration: BoxDecoration(
                  color: const Color(0xFFB88E3E), // Radiant Gold badge
                  shape: BoxShape.circle,
                  border: Border.all(color: cardBgColor, width: 1.5),
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withValues(alpha: 0.15),
                      blurRadius: 4,
                      offset: const Offset(0, 1),
                    ),
                  ],
                ),
                child: Center(
                  child: isUploadingAvatar
                      ? const SizedBox(
                          width: 10,
                          height: 10,
                          child: CircularProgressIndicator(
                            strokeWidth: 1.5,
                            color: Colors.white,
                          ),
                        )
                      : const Icon(
                          Icons.camera_alt,
                          size: 11,
                          color: Colors.white,
                        ),
                ),
              ),
            ),
          ),
        ),
      ],
    );

    // 2. Center User Info Widget
    final userInfoWidget = Expanded(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisSize: MainAxisSize.min,
        children: [
          // Full Name
          Text(
            user.fullName.isNotEmpty ? user.fullName : loc.get('settings_role_requester'),
            textAlign: TextAlign.start,
            style: TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.bold,
              color: colorScheme.onSurface,
              letterSpacing: -0.2,
            ),
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
          ),
          const SizedBox(height: 3),

          // Role: "طالب خدمة"
          Text(
            loc.get('settings_role_requester'),
            textAlign: TextAlign.start,
            style: TextStyle(
              fontSize: 11.5,
              fontWeight: FontWeight.w500,
              color: colorScheme.onSurfaceVariant,
            ),
          ),
          const SizedBox(height: 4),

          // Email Row with small outline icon
          Row(
            mainAxisAlignment: MainAxisAlignment.start,
            mainAxisSize: MainAxisSize.min,
            children: [
              Icon(
                Icons.mail_outline_rounded,
                size: 13,
                color: colorScheme.onSurfaceVariant,
              ),
              const SizedBox(width: 5),
              Flexible(
                child: Text(
                  user.email,
                  textAlign: TextAlign.start,
                  style: TextStyle(
                    fontSize: 11,
                    color: colorScheme.onSurfaceVariant.withValues(alpha: 0.85),
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
            ],
          ),
        ],
      ),
    );

    // 3. Edit Profile Action Button
    final editButtonWidget = Material(
      color: Colors.transparent,
      child: InkWell(
        onTap: onEditProfile,
        borderRadius: BorderRadius.circular(20),
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 7),
          decoration: BoxDecoration(
            color: isDark
                ? AppTheme.accentGold.withValues(alpha: 0.15)
                : const Color(0xFFF3ECE0),
            borderRadius: BorderRadius.circular(20),
            border: Border.all(
              color: AppTheme.accentGold.withValues(alpha: 0.4),
              width: 0.9,
            ),
          ),
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              Icon(
                isRtl ? Icons.chevron_left_rounded : Icons.chevron_right_rounded,
                size: 16,
                color: const Color(0xFF8A6D28),
              ),
              const SizedBox(width: 4),
              Text(
                loc.get('settings_edit_profile'),
                style: const TextStyle(
                  fontSize: 11,
                  fontWeight: FontWeight.bold,
                  color: Color(0xFF6B4E12),
                ),
              ),
              const SizedBox(width: 4),
              const Icon(
                Icons.edit_outlined,
                size: 13,
                color: Color(0xFF8A6D28),
              ),
            ],
          ),
        ),
      ),
    );

    return Container(
      width: double.infinity,
      decoration: BoxDecoration(
        color: cardBgColor,
        borderRadius: BorderRadius.circular(24),
        border: Border.all(color: borderColor, width: 1.2),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.35 : 0.08),
            blurRadius: 18,
            offset: const Offset(0, 6),
          ),
        ],
      ),
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          avatarWidget,
          const SizedBox(width: 12),
          userInfoWidget,
          const SizedBox(width: 10),
          editButtonWidget,
        ],
      ),
    );
  }

  Widget _buildFallbackAvatar(bool isDark) {
    return Center(
      child: Icon(
        Icons.person_rounded,
        size: 38,
        color: isDark ? const Color(0xFF8BA597) : const Color(0xFF98A69F),
      ),
    );
  }
}
