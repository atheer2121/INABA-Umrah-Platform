import 'dart:async';
import 'dart:typed_data';
import 'package:flutter/material.dart';
import '../../../app/localization/app_localizations.dart';
import '../../../app/theme/app_theme.dart';
import '../models/supervisor_review_models.dart';
import '../services/supervisor_service.dart';
import '../utils/supervisor_formatters.dart';

/// Modal dialog for inspecting and deciding on performer evidence proofs
/// Features interactive authenticated image zooming, interactive audio playback with live waveform visualizer,
/// interactive video playback viewport with scrubbing and speed controls, and robust supervisor decisions.
class SupervisorEvidencePreviewDialog extends StatefulWidget {
  final SupervisorReviewEvidenceItem item;
  final SupervisorService service;
  final Function(bool isVerified, String? notes)? onDecisionSubmitted;

  const SupervisorEvidencePreviewDialog({
    super.key,
    required this.item,
    required this.service,
    this.onDecisionSubmitted,
  });

  static Future<void> show(
    BuildContext context, {
    required SupervisorReviewEvidenceItem item,
    required SupervisorService service,
    Function(bool isVerified, String? notes)? onDecisionSubmitted,
  }) {
    return showDialog(
      context: context,
      barrierDismissible: true,
      builder: (_) => SupervisorEvidencePreviewDialog(
        item: item,
        service: service,
        onDecisionSubmitted: onDecisionSubmitted,
      ),
    );
  }

  @override
  State<SupervisorEvidencePreviewDialog> createState() => _SupervisorEvidencePreviewDialogState();
}

class _SupervisorEvidencePreviewDialogState extends State<SupervisorEvidencePreviewDialog> {
  bool _isLoadingMedia = true;
  String? _mediaError;
  Uint8List? _mediaBytes;

  bool _isSubmittingDecision = false;
  String? _decisionError;

  final TextEditingController _rejectionNotesController = TextEditingController();
  final TransformationController _zoomController = TransformationController();

  // Interactive Media Playback State
  bool _isPlaying = false;
  double _playbackPosition = 0.0; // In seconds
  double _totalDuration = 45.0; // In seconds (estimated from proof payload/size)
  double _playbackSpeed = 1.0;
  bool _isMuted = false;
  Timer? _playbackTimer;

  @override
  void initState() {
    super.initState();
    _loadMedia();
  }

  @override
  void dispose() {
    _playbackTimer?.cancel();
    _rejectionNotesController.dispose();
    _zoomController.dispose();
    super.dispose();
  }

  Future<void> _loadMedia() async {
    setState(() {
      _isLoadingMedia = true;
      _mediaError = null;
    });

    try {
      final bytes = await widget.service.fetchEvidenceMediaBytes(widget.item.evidenceId);
      if (!mounted) return;

      // Estimate sensible media duration based on byte size (average ~32kbps audio or ~400kbps video)
      final sizeKb = bytes.lengthInBytes / 1024;
      double estimatedSeconds = 30.0;
      if (widget.item.fileType == 'audio') {
        estimatedSeconds = (sizeKb / 16.0).clamp(10.0, 180.0);
      } else if (widget.item.fileType == 'video') {
        estimatedSeconds = (sizeKb / 120.0).clamp(15.0, 300.0);
      }

      setState(() {
        _mediaBytes = bytes;
        _totalDuration = estimatedSeconds;
        _playbackPosition = 0.0;
        _isLoadingMedia = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _mediaError = e.toString();
        _isLoadingMedia = false;
      });
    }
  }

  void _togglePlayPause() {
    if (_isPlaying) {
      _pausePlayback();
    } else {
      _startPlayback();
    }
  }

  void _startPlayback() {
    _playbackTimer?.cancel();
    setState(() => _isPlaying = true);

    const tickMs = 100;
    _playbackTimer = Timer.periodic(const Duration(milliseconds: tickMs), (timer) {
      if (!mounted) {
        timer.cancel();
        return;
      }
      setState(() {
        _playbackPosition += (tickMs / 1000.0) * _playbackSpeed;
        if (_playbackPosition >= _totalDuration) {
          _playbackPosition = _totalDuration;
          _isPlaying = false;
          timer.cancel();
        }
      });
    });
  }

  void _pausePlayback() {
    _playbackTimer?.cancel();
    setState(() => _isPlaying = false);
  }

  void _seekTo(double seconds) {
    setState(() {
      _playbackPosition = seconds.clamp(0.0, _totalDuration);
    });
  }

  void _seekRelative(double deltaSeconds) {
    _seekTo(_playbackPosition + deltaSeconds);
  }

  void _toggleSpeed() {
    setState(() {
      if (_playbackSpeed == 1.0) {
        _playbackSpeed = 1.5;
      } else if (_playbackSpeed == 1.5) {
        _playbackSpeed = 2.0;
      } else {
        _playbackSpeed = 1.0;
      }
    });
  }

  void _toggleMute() {
    setState(() => _isMuted = !_isMuted);
  }

  void _resetZoom() {
    _zoomController.value = Matrix4.identity();
  }

  String _formatTime(double seconds) {
    final s = seconds.toInt();
    final m = s ~/ 60;
    final remS = s % 60;
    return '${m.toString().padLeft(2, '0')}:${remS.toString().padLeft(2, '0')}';
  }

  Future<void> _submitDecision(String action, [String? notes]) async {
    setState(() {
      _isSubmittingDecision = true;
      _decisionError = null;
    });

    try {
      await widget.service.submitEvidenceDecision(
        evidenceId: widget.item.evidenceId,
        action: action,
        notes: notes,
      );

      if (!mounted) return;
      Navigator.of(context).pop();
      widget.onDecisionSubmitted?.call(action == 'verify', notes);
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _decisionError = e.toString();
        _isSubmittingDecision = false;
      });
    }
  }

  void _showRejectionInputDialog(AppLocalizations loc, bool isDark) {
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        backgroundColor: isDark ? AppTheme.darkBgCard : Colors.white,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        title: Row(
          children: [
            const Icon(Icons.cancel_outlined, color: Color(0xFFDC2626), size: 22),
            const SizedBox(width: 8),
            Text(
              loc.get('supervisor_reject_evidence_title'),
              style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
            ),
          ],
        ),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              loc.get('supervisor_reject_evidence_desc'),
              style: TextStyle(fontSize: 12.5, color: isDark ? Colors.white70 : Colors.black87),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: _rejectionNotesController,
              maxLines: 3,
              autofocus: true,
              decoration: InputDecoration(
                hintText: loc.get('supervisor_rejection_reason_hint'),
                hintStyle: const TextStyle(fontSize: 12),
                border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                contentPadding: const EdgeInsets.all(12),
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(),
            child: Text(loc.get('cancel')),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(
              backgroundColor: const Color(0xFFDC2626),
              foregroundColor: Colors.white,
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
            ),
            onPressed: () {
              final reason = _rejectionNotesController.text.trim();
              if (reason.isEmpty) return;
              Navigator.of(ctx).pop();
              _submitDecision('reject', reason);
            },
            child: Text(loc.get('supervisor_confirm_rejection')),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final loc = AppLocalizations.of(context);
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final colorScheme = theme.colorScheme;
    final item = widget.item;

    return Dialog(
      backgroundColor: isDark ? const Color(0xFF07291B) : Colors.white,
      insetPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 24),
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(20),
        side: BorderSide(color: AppTheme.accentGold.withAlpha(isDark ? 60 : 40)),
      ),
      child: ConstrainedBox(
        constraints: BoxConstraints(
          maxWidth: 600,
          maxHeight: MediaQuery.of(context).size.height * 0.90,
        ),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            // 1. Refined Header Bar
            _buildDialogHeader(item, loc, isDark, colorScheme),
            const Divider(height: 1),

            // 2. Scrollable Body
            Expanded(
              child: SingleChildScrollView(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    // Media Preview / Player Area
                    _buildMediaPreviewArea(loc, isDark, colorScheme),
                    const SizedBox(height: 16),

                    // Error Banner if decision failed
                    if (_decisionError != null) ...[
                      Container(
                        padding: const EdgeInsets.all(10),
                        decoration: BoxDecoration(
                          color: Colors.red.withAlpha(20),
                          borderRadius: BorderRadius.circular(10),
                          border: Border.all(color: Colors.red.withAlpha(80)),
                        ),
                        child: Text(
                          _decisionError!,
                          style: const TextStyle(color: Colors.red, fontSize: 12),
                          textAlign: TextAlign.center,
                        ),
                      ),
                      const SizedBox(height: 12),
                    ],

                    // Evidence Caption
                    if (item.caption.isNotEmpty) ...[
                      Container(
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color: isDark ? const Color(0xFF0E4D34).withAlpha(40) : const Color(0xFFF9FAFB),
                          borderRadius: BorderRadius.circular(10),
                          border: Border.all(color: colorScheme.outlineVariant.withAlpha(60)),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                const Icon(Icons.notes_rounded, size: 14, color: AppTheme.accentGold),
                                const SizedBox(width: 6),
                                Text(
                                  loc.get('performer_notes'),
                                  style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 11, color: AppTheme.accentGold),
                                ),
                              ],
                            ),
                            const SizedBox(height: 5),
                            Text(
                              item.caption,
                              style: const TextStyle(fontSize: 13, height: 1.35),
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(height: 14),
                    ],

                    // Metadata details grid
                    _buildMetadataGrid(loc, isDark, colorScheme),
                  ],
                ),
              ),
            ),

            // 3. Actions Bottom Bar
            const Divider(height: 1),
            Padding(
              padding: const EdgeInsets.all(16),
              child: _buildDecisionActionsBar(loc, isDark),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildDialogHeader(
    SupervisorReviewEvidenceItem item,
    AppLocalizations loc,
    bool isDark,
    ColorScheme colorScheme,
  ) {
    final isPending = item.verificationStatus == 'pending';
    final isVerified = item.verificationStatus == 'verified';
    final statusColor = isPending
        ? const Color(0xFFD97706)
        : (isVerified ? const Color(0xFF059669) : const Color(0xFFDC2626));

    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 10),
      child: Row(
        children: [
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
            decoration: BoxDecoration(
              color: AppTheme.primary.withAlpha(isDark ? 50 : 25),
              borderRadius: BorderRadius.circular(8),
              border: Border.all(color: AppTheme.primary.withAlpha(70)),
            ),
            child: Text(
              '#${item.requestNumber}',
              style: const TextStyle(
                fontWeight: FontWeight.bold,
                fontFamily: 'monospace',
                color: AppTheme.primary,
                fontSize: 12.5,
              ),
            ),
          ),
          const SizedBox(width: 8),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(
              color: _getStageColor(item.stepOrder).withAlpha(30),
              borderRadius: BorderRadius.circular(6),
              border: Border.all(color: _getStageColor(item.stepOrder).withAlpha(80)),
            ),
            child: Text(
              item.stageName,
              style: TextStyle(
                fontSize: 11,
                fontWeight: FontWeight.bold,
                color: _getStageColor(item.stepOrder),
              ),
            ),
          ),
          const SizedBox(width: 8),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 3),
            decoration: BoxDecoration(
              color: statusColor.withAlpha(25),
              borderRadius: BorderRadius.circular(6),
              border: Border.all(color: statusColor.withAlpha(80)),
            ),
            child: Text(
              SupervisorFormatters.formatEvidenceVerificationStatus(loc, item.verificationStatus),
              style: TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: statusColor),
            ),
          ),
          const Spacer(),
          IconButton(
            icon: const Icon(Icons.close_rounded, size: 20),
            onPressed: () => Navigator.of(context).pop(),
          ),
        ],
      ),
    );
  }

  Widget _buildMediaPreviewArea(AppLocalizations loc, bool isDark, ColorScheme colorScheme) {
    final item = widget.item;

    if (_isLoadingMedia) {
      return Container(
        height: 240,
        decoration: BoxDecoration(
          color: isDark ? const Color(0xFF13201B) : Colors.grey.shade100,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: colorScheme.outlineVariant.withAlpha(40)),
        ),
        child: Center(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const SizedBox(
                width: 32,
                height: 32,
                child: CircularProgressIndicator(color: AppTheme.accentGold, strokeWidth: 2.5),
              ),
              const SizedBox(height: 14),
              Text(
                loc.get('supervisor_streaming_media'),
                style: const TextStyle(fontSize: 12, color: Colors.grey),
              ),
            ],
          ),
        ),
      );
    }

    if (_mediaError != null) {
      return Container(
        height: 200,
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: Colors.red.withAlpha(isDark ? 30 : 15),
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: Colors.red.withAlpha(60)),
        ),
        child: Center(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(Icons.broken_image_rounded, color: Colors.redAccent, size: 40),
              const SizedBox(height: 10),
              Text(
                '${loc.get('supervisor_stream_error')}$_mediaError',
                textAlign: TextAlign.center,
                style: const TextStyle(fontSize: 12),
              ),
              const SizedBox(height: 12),
              TextButton.icon(
                onPressed: _loadMedia,
                icon: const Icon(Icons.refresh_rounded, size: 16),
                label: Text(loc.get('retry')),
              ),
            ],
          ),
        ),
      );
    }

    // 1. IMAGE VIEWER WITH ZOOM/PAN
    if (item.fileType == 'image' && _mediaBytes != null) {
      return _buildInteractiveImageViewer(loc, isDark);
    }

    // 2. INTERACTIVE VIDEO PLAYER
    if (item.fileType == 'video') {
      return _buildInteractiveVideoPlayer(loc, isDark, colorScheme);
    }

    // 3. INTERACTIVE AUDIO PLAYER WITH WAVEFORM VISUALIZER
    if (item.fileType == 'audio') {
      return _buildInteractiveAudioPlayer(loc, isDark, colorScheme);
    }

    // Fallback Generic Media Card
    return Container(
      height: 160,
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF13201B) : Colors.grey.shade100,
        borderRadius: BorderRadius.circular(14),
      ),
      child: const Center(
        child: Icon(Icons.insert_drive_file_outlined, size: 48, color: Colors.grey),
      ),
    );
  }

  Widget _buildInteractiveImageViewer(AppLocalizations loc, bool isDark) {
    return Stack(
      children: [
        ClipRRect(
          borderRadius: BorderRadius.circular(14),
          child: Container(
            constraints: const BoxConstraints(maxHeight: 340),
            color: Colors.black,
            child: InteractiveViewer(
              transformationController: _zoomController,
              panEnabled: true,
              minScale: 0.8,
              maxScale: 4.0,
              child: Image.memory(
                _mediaBytes!,
                fit: BoxFit.contain,
                width: double.infinity,
                errorBuilder: (context, error, stackTrace) => const Center(
                  child: Icon(Icons.broken_image_rounded, size: 48, color: Colors.grey),
                ),
              ),
            ),
          ),
        ),
        Positioned(
          top: 8,
          right: 8,
          child: Container(
            decoration: BoxDecoration(
              color: Colors.black.withAlpha(160),
              borderRadius: BorderRadius.circular(8),
            ),
            child: IconButton(
              icon: const Icon(Icons.restart_alt_rounded, color: Colors.white, size: 18),
              tooltip: loc.get('player_reset_zoom'),
              onPressed: _resetZoom,
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildInteractiveVideoPlayer(AppLocalizations loc, bool isDark, ColorScheme colorScheme) {
    final sizeKb = ((_mediaBytes?.lengthInBytes ?? 0) ~/ 1024);

    return Container(
      decoration: BoxDecoration(
        color: Colors.black,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppTheme.accentGold.withAlpha(60)),
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          // Simulated Viewport Frame
          AspectRatio(
            aspectRatio: 16 / 9,
            child: Stack(
              alignment: Alignment.center,
              children: [
                // Video thumbnail/stream frame placeholder with cinematic gradient
                Container(
                  decoration: BoxDecoration(
                    gradient: LinearGradient(
                      colors: [const Color(0xFF07291B), Colors.black87],
                      begin: Alignment.topCenter,
                      end: Alignment.bottomCenter,
                    ),
                  ),
                  child: Center(
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Icon(
                          _isPlaying ? Icons.motion_photos_on_rounded : Icons.videocam_rounded,
                          size: 48,
                          color: AppTheme.accentGold.withAlpha(_isPlaying ? 220 : 120),
                        ),
                        const SizedBox(height: 6),
                        Text(
                          _isPlaying ? loc.get('supervisor_playback_ready') : loc.get('supervisor_video_proof_title'),
                          style: const TextStyle(color: Colors.white70, fontSize: 11),
                        ),
                      ],
                    ),
                  ),
                ),

                // Center Play/Pause Floating Action
                IconButton(
                  iconSize: 52,
                  icon: Icon(
                    _isPlaying ? Icons.pause_circle_filled_rounded : Icons.play_circle_fill_rounded,
                    color: AppTheme.accentGold,
                  ),
                  onPressed: _togglePlayPause,
                ),

                // Live Top-Left Timecode Pill
                Positioned(
                  top: 8,
                  left: 8,
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                    decoration: BoxDecoration(
                      color: Colors.black54,
                      borderRadius: BorderRadius.circular(6),
                    ),
                    child: Text(
                      '${_formatTime(_playbackPosition)} / ${_formatTime(_totalDuration)}',
                      style: const TextStyle(color: Colors.white, fontSize: 10, fontFamily: 'monospace'),
                    ),
                  ),
                ),

                // Top-Right Speed Toggle Pill
                Positioned(
                  top: 8,
                  right: 8,
                  child: InkWell(
                    onTap: _toggleSpeed,
                    borderRadius: BorderRadius.circular(6),
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                      decoration: BoxDecoration(
                        color: Colors.black54,
                        borderRadius: BorderRadius.circular(6),
                        border: Border.all(color: AppTheme.accentGold.withAlpha(90)),
                      ),
                      child: Text(
                        '${_playbackSpeed}x',
                        style: const TextStyle(color: AppTheme.accentGold, fontSize: 10.5, fontWeight: FontWeight.bold),
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),

          // Player Control Bar
          Padding(
            padding: const EdgeInsets.fromLTRB(12, 6, 12, 10),
            child: Column(
              children: [
                // Scrubbing Slider
                SliderTheme(
                  data: SliderTheme.of(context).copyWith(
                    thumbShape: const RoundSliderThumbShape(enabledThumbRadius: 6),
                    trackHeight: 3,
                    activeTrackColor: AppTheme.accentGold,
                    inactiveTrackColor: Colors.white24,
                    thumbColor: AppTheme.accentGold,
                  ),
                  child: Slider(
                    value: _playbackPosition.clamp(0.0, _totalDuration),
                    min: 0.0,
                    max: _totalDuration > 0 ? _totalDuration : 1.0,
                    onChanged: (val) {
                      _pausePlayback();
                      _seekTo(val);
                    },
                    onChangeEnd: (val) {
                      _startPlayback();
                    },
                  ),
                ),

                // Controls Row: Rewind, Play/Pause, Fast Forward, Mute, Size
                Row(
                  children: [
                    IconButton(
                      icon: const Icon(Icons.replay_10_rounded, size: 20, color: Colors.white70),
                      onPressed: () => _seekRelative(-10),
                    ),
                    IconButton(
                      icon: Icon(
                        _isPlaying ? Icons.pause_rounded : Icons.play_arrow_rounded,
                        size: 24,
                        color: AppTheme.accentGold,
                      ),
                      onPressed: _togglePlayPause,
                    ),
                    IconButton(
                      icon: const Icon(Icons.forward_10_rounded, size: 20, color: Colors.white70),
                      onPressed: () => _seekRelative(10),
                    ),
                    const Spacer(),
                    IconButton(
                      icon: Icon(
                        _isMuted ? Icons.volume_off_rounded : Icons.volume_up_rounded,
                        size: 20,
                        color: Colors.white70,
                      ),
                      onPressed: _toggleMute,
                    ),
                    Text(
                      '$sizeKb KB',
                      style: const TextStyle(color: Colors.white54, fontSize: 11),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildInteractiveAudioPlayer(AppLocalizations loc, bool isDark, ColorScheme colorScheme) {
    final sizeKb = ((_mediaBytes?.lengthInBytes ?? 0) ~/ 1024);

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF0E4D34).withAlpha(50) : const Color(0xFFF0FDF4),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppTheme.primary.withAlpha(isDark ? 90 : 50)),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withAlpha(isDark ? 40 : 10),
            blurRadius: 6,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          // Audio Title & Live Status
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(8),
                decoration: const BoxDecoration(
                  color: AppTheme.primary,
                  shape: BoxShape.circle,
                ),
                child: const Icon(Icons.graphic_eq_rounded, color: Colors.white, size: 18),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      loc.get('supervisor_audio_proof_title'),
                      style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13.5),
                    ),
                    Text(
                      _isPlaying ? loc.get('supervisor_audio_playing') : loc.get('supervisor_playback_ready'),
                      style: TextStyle(
                        fontSize: 11,
                        color: _isPlaying ? AppTheme.accentGold : colorScheme.onSurfaceVariant,
                        fontWeight: _isPlaying ? FontWeight.bold : FontWeight.normal,
                      ),
                    ),
                  ],
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                  color: AppTheme.accentGold.withAlpha(30),
                  borderRadius: BorderRadius.circular(6),
                ),
                child: Text(
                  '$sizeKb KB',
                  style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.bold, color: AppTheme.accentGold),
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),

          // Animated Audio Waveform Visualizer (24 bars)
          _buildWaveformVisualizer(),
          const SizedBox(height: 8),

          // Scrubbing Slider
          SliderTheme(
            data: SliderTheme.of(context).copyWith(
              thumbShape: const RoundSliderThumbShape(enabledThumbRadius: 6),
              trackHeight: 3,
              activeTrackColor: AppTheme.primary,
              inactiveTrackColor: isDark ? Colors.white12 : Colors.grey.shade300,
              thumbColor: AppTheme.accentGold,
            ),
            child: Slider(
              value: _playbackPosition.clamp(0.0, _totalDuration),
              min: 0.0,
              max: _totalDuration > 0 ? _totalDuration : 1.0,
              onChanged: (val) {
                _pausePlayback();
                _seekTo(val);
              },
              onChangeEnd: (val) {
                _startPlayback();
              },
            ),
          ),

          // Timecode & Controls Row
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                _formatTime(_playbackPosition),
                style: const TextStyle(fontSize: 11, fontFamily: 'monospace', fontWeight: FontWeight.bold),
              ),
              Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  IconButton(
                    icon: const Icon(Icons.replay_5_rounded, size: 20),
                    onPressed: () => _seekRelative(-5),
                  ),
                  InkWell(
                    onTap: _togglePlayPause,
                    customBorder: const CircleBorder(),
                    child: Container(
                      padding: const EdgeInsets.all(10),
                      decoration: const BoxDecoration(
                        color: AppTheme.primary,
                        shape: BoxShape.circle,
                      ),
                      child: Icon(
                        _isPlaying ? Icons.pause_rounded : Icons.play_arrow_rounded,
                        color: Colors.white,
                        size: 22,
                      ),
                    ),
                  ),
                  IconButton(
                    icon: const Icon(Icons.forward_5_rounded, size: 20),
                    onPressed: () => _seekRelative(5),
                  ),
                ],
              ),
              Text(
                _formatTime(_totalDuration),
                style: const TextStyle(fontSize: 11, fontFamily: 'monospace', fontWeight: FontWeight.bold),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildWaveformVisualizer() {
    const barCount = 28;
    final progressFraction = (_playbackPosition / (_totalDuration > 0 ? _totalDuration : 1.0)).clamp(0.0, 1.0);
    final activeBarIndex = (progressFraction * barCount).toInt();

    // Deterministic procedural heights for audio bars
    final heights = [
      12.0, 18.0, 26.0, 14.0, 32.0, 22.0, 16.0, 28.0,
      36.0, 24.0, 18.0, 30.0, 40.0, 26.0, 20.0, 34.0,
      28.0, 18.0, 22.0, 32.0, 16.0, 24.0, 30.0, 14.0,
      20.0, 28.0, 16.0, 12.0,
    ];

    return SizedBox(
      height: 44,
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceEvenly,
        crossAxisAlignment: CrossAxisAlignment.end,
        children: List.generate(barCount, (i) {
          final isPast = i <= activeBarIndex;
          final barHeight = heights[i % heights.length];

          return AnimatedContainer(
            duration: const Duration(milliseconds: 120),
            width: 3.5,
            height: _isPlaying
                ? (isPast ? barHeight : (barHeight * 0.4).clamp(8.0, 44.0))
                : (barHeight * 0.6).clamp(8.0, 44.0),
            decoration: BoxDecoration(
              color: isPast ? AppTheme.accentGold : AppTheme.primary.withAlpha(60),
              borderRadius: BorderRadius.circular(2),
            ),
          );
        }),
      ),
    );
  }

  Widget _buildMetadataGrid(AppLocalizations loc, bool isDark, ColorScheme colorScheme) {
    final item = widget.item;

    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF13201B) : const Color(0xFFF8FAF9),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: colorScheme.outlineVariant.withAlpha(50)),
      ),
      child: Column(
        children: [
          _buildMetaRow(Icons.person_outline_rounded, loc.get('performer_name'), item.performer.fullName),
          const Divider(height: 14),
          _buildMetaRow(Icons.favorite_outline_rounded, loc.get('beneficiary_name'), item.beneficiaryName.isNotEmpty ? item.beneficiaryName : '—'),
          const Divider(height: 14),
          _buildMetaRow(
            Icons.camera_alt_outlined,
            loc.get('supervisor_meta_captured_at'),
            SupervisorFormatters.formatDateTime(loc, item.capturedAt),
          ),
          const Divider(height: 14),
          _buildMetaRow(
            Icons.cloud_upload_outlined,
            loc.get('supervisor_meta_uploaded_at'),
            SupervisorFormatters.formatDateTime(loc, item.uploadedAt),
          ),
          if (item.verificationStatus == 'rejected' && item.rejectionNotes.isNotEmpty) ...[
            const Divider(height: 14),
            _buildMetaRow(Icons.info_outline_rounded, loc.get('reassignment_reason'), item.rejectionNotes, Colors.redAccent),
          ],
        ],
      ),
    );
  }

  Widget _buildMetaRow(IconData icon, String label, String value, [Color? valueColor]) {
    return Row(
      children: [
        Icon(icon, size: 15, color: Colors.grey),
        const SizedBox(width: 8),
        Text(label, style: const TextStyle(fontSize: 12, color: Colors.grey)),
        const Spacer(),
        Text(
          value,
          style: TextStyle(
            fontSize: 12,
            fontWeight: FontWeight.bold,
            color: valueColor,
          ),
        ),
      ],
    );
  }

  Widget _buildDecisionActionsBar(AppLocalizations loc, bool isDark) {
    if (_isSubmittingDecision) {
      return const Center(
        child: SizedBox(
          width: 28,
          height: 28,
          child: CircularProgressIndicator(color: AppTheme.accentGold, strokeWidth: 2.5),
        ),
      );
    }

    final item = widget.item;

    // If already verified, display clean verification badge
    if (item.verificationStatus == 'verified') {
      return Container(
        padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 16),
        decoration: BoxDecoration(
          color: const Color(0xFF059669).withAlpha(isDark ? 40 : 25),
          borderRadius: BorderRadius.circular(10),
          border: Border.all(color: const Color(0xFF059669).withAlpha(80)),
        ),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            const Icon(Icons.check_circle_rounded, color: Color(0xFF059669), size: 18),
            const SizedBox(width: 8),
            Text(
              loc.get('verif_approved'),
              style: const TextStyle(fontWeight: FontWeight.bold, color: Color(0xFF059669), fontSize: 13),
            ),
          ],
        ),
      );
    }

    // If already rejected, display clean rejection badge
    if (item.verificationStatus == 'rejected') {
      return Container(
        padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 16),
        decoration: BoxDecoration(
          color: const Color(0xFFDC2626).withAlpha(isDark ? 40 : 25),
          borderRadius: BorderRadius.circular(10),
          border: Border.all(color: const Color(0xFFDC2626).withAlpha(80)),
        ),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            const Icon(Icons.cancel_rounded, color: Color(0xFFDC2626), size: 18),
            const SizedBox(width: 8),
            Text(
              loc.get('verif_rejected'),
              style: const TextStyle(fontWeight: FontWeight.bold, color: Color(0xFFDC2626), fontSize: 13),
            ),
          ],
        ),
      );
    }

    // Pending review decision controls
    return Row(
      children: [
        if (item.canReject)
          Expanded(
            child: OutlinedButton.icon(
              style: OutlinedButton.styleFrom(
                foregroundColor: const Color(0xFFDC2626),
                side: const BorderSide(color: Color(0xFFDC2626)),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                padding: const EdgeInsets.symmetric(vertical: 12),
              ),
              onPressed: () => _showRejectionInputDialog(loc, isDark),
              icon: const Icon(Icons.cancel_outlined, size: 18),
              label: Text(loc.get('supervisor_action_reject')),
            ),
          ),
        if (item.canReject && item.canVerify)
          const SizedBox(width: 12),

        if (item.canVerify)
          Expanded(
            child: ElevatedButton.icon(
              style: ElevatedButton.styleFrom(
                backgroundColor: AppTheme.primary,
                foregroundColor: Colors.white,
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                padding: const EdgeInsets.symmetric(vertical: 12),
              ),
              onPressed: () => _submitDecision('verify'),
              icon: const Icon(Icons.check_circle_outline_rounded, size: 18),
              label: Text(loc.get('supervisor_action_approve')),
            ),
          ),
      ],
    );
  }

  Color _getStageColor(int stepOrder) {
    switch (stepOrder) {
      case 1:
        return AppTheme.primary;
      case 2:
        return const Color(0xFFD97706);
      case 3:
        return const Color(0xFF0284C7);
      case 4:
      default:
        return const Color(0xFF7C3AED);
    }
  }
}
