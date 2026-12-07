import 'package:flutter/material.dart';
import 'app/app.dart';
import 'core/config/api_config.dart';

/// INABA Mobile Application Bootstrap Entry Point
/// Architecture: Flutter (Client) -> PHP REST API (api/v1/) -> MariaDB (inaba_db)
void main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await ApiConfig.init();
  runApp(const InabaApp());
}

