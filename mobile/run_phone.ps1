$ErrorActionPreference = "Stop"

Write-Host ""
Write-Host "==============================================" -ForegroundColor Cyan
Write-Host " INABA - Android Runner" -ForegroundColor Cyan
Write-Host "==============================================" -ForegroundColor Cyan
Write-Host ""

# ------------------------------------------------------------
# 1. Locate ADB
# ------------------------------------------------------------

Write-Host "[1/5] Locating ADB..." -ForegroundColor Yellow

$adbPath = $null

$defaultAdbPath = Join-Path $env:LOCALAPPDATA "Android\Sdk\platform-tools\adb.exe"

if (Test-Path $defaultAdbPath) {
    $adbPath = $defaultAdbPath
}
else {
    $adbCommand = Get-Command adb -ErrorAction SilentlyContinue

    if ($adbCommand) {
        $adbPath = $adbCommand.Source
    }
}

if (-not $adbPath) {
    Write-Host ""
    Write-Host "ERROR: adb.exe was not found." -ForegroundColor Red
    Write-Host "Expected path:" -ForegroundColor Yellow
    Write-Host $defaultAdbPath -ForegroundColor DarkGray
    Write-Host ""
    exit 1
}

Write-Host "ADB: $adbPath" -ForegroundColor Green

# ------------------------------------------------------------
# 2. Detect Android Flutter devices
# ------------------------------------------------------------

Write-Host ""
Write-Host "[2/5] Detecting Android devices..." -ForegroundColor Yellow

try {
    $devicesJson = & flutter devices --machine 2>$null

    if (-not $devicesJson) {
        throw "Flutter returned no device information."
    }

    $allDevices = $devicesJson | ConvertFrom-Json
}
catch {
    Write-Host ""
    Write-Host "ERROR: Unable to read Flutter devices." -ForegroundColor Red
    Write-Host "Make sure Flutter is installed and available in PATH." -ForegroundColor Red
    exit 1
}

$androidDevices = @(
    $allDevices |
        Where-Object {
            $_.targetPlatform -like "android*" -and
            $_.isSupported -eq $true
        }
)

if ($androidDevices.Count -eq 0) {
    Write-Host ""
    Write-Host "ERROR: No supported Android device was detected." -ForegroundColor Red
    Write-Host ""
    Write-Host "Start the Android emulator or connect an Android phone" -ForegroundColor Yellow
    Write-Host "with USB debugging enabled, then try again." -ForegroundColor Yellow
    Write-Host ""

    & flutter devices
    exit 1
}

$selectedDevice = $null

if ($androidDevices.Count -eq 1) {

    $selectedDevice = $androidDevices[0]

    Write-Host "Detected Android device:" -ForegroundColor Green
    Write-Host "  Name: $($selectedDevice.name)"
    Write-Host "  ID:   $($selectedDevice.id)"
}
else {

    Write-Host ""
    Write-Host "Multiple Android devices detected:" -ForegroundColor Cyan
    Write-Host ""

    for ($i = 0; $i -lt $androidDevices.Count; $i++) {
        $device = $androidDevices[$i]

        Write-Host "[$($i + 1)] $($device.name)  ($($device.id))"
    }

    Write-Host ""

    do {
        $selection = Read-Host "Select device number"

        $selectionNumber = 0

        $validNumber = [int]::TryParse(
            $selection,
            [ref]$selectionNumber
        )

        $validSelection =
            $validNumber -and
            $selectionNumber -ge 1 -and
            $selectionNumber -le $androidDevices.Count

        if (-not $validSelection) {
            Write-Host "Invalid selection. Try again." -ForegroundColor Yellow
        }

    } until ($validSelection)

    $selectedDevice = $androidDevices[$selectionNumber - 1]
}

# ------------------------------------------------------------
# 3. Verify selected device through ADB
# ------------------------------------------------------------

Write-Host ""
Write-Host "[3/5] Verifying ADB connection..." -ForegroundColor Yellow

$adbDevicesOutput = & $adbPath devices

$devicePattern = [regex]::Escape($selectedDevice.id) + "\s+device"

if ($adbDevicesOutput -notmatch $devicePattern) {

    Write-Host ""
    Write-Host "ERROR: The selected Flutter device is not available through ADB." -ForegroundColor Red
    Write-Host ""
    Write-Host "Selected device ID: $($selectedDevice.id)" -ForegroundColor Yellow
    Write-Host ""

    & $adbPath devices

    exit 1
}

Write-Host "ADB device connection confirmed." -ForegroundColor Green

# ------------------------------------------------------------
# 4. Configure Backend Connectivity (Wi-Fi LAN or ADB Reverse)
# ------------------------------------------------------------

Write-Host ""
Write-Host "[4/5] Configuring API Connectivity..." -ForegroundColor Yellow

$windowsApachePort = 80
$androidPort = 8080

# Check local Apache status
$apacheRunning = $false
try {
    $tcpClient = New-Object System.Net.Sockets.TcpClient
    $asyncResult = $tcpClient.BeginConnect("127.0.0.1", $windowsApachePort, $null, $null)
    $success = $asyncResult.AsyncWaitHandle.WaitOne(1500, $false)
    if ($success -and $tcpClient.Connected) {
        $apacheRunning = $true
        $tcpClient.EndConnect($asyncResult)
    }
    $tcpClient.Close()
} catch {
    $apacheRunning = $false
}

if ($apacheRunning) {
    Write-Host "Apache Web Server: RUNNING on port $windowsApachePort" -ForegroundColor Green
} else {
    Write-Host "WARNING: Apache does not appear to be running on port $windowsApachePort." -ForegroundColor Red
    Write-Host "Please start Apache in the XAMPP Control Panel before logging in." -ForegroundColor Yellow
}

# Auto-detect Windows Host Wi-Fi / Ethernet IPv4
$lanIps = @(
    Get-NetIPAddress -AddressFamily IPv4 -ErrorAction SilentlyContinue |
        Where-Object {
            $_.InterfaceAlias -notlike "*Loopback*" -and
            $_.InterfaceAlias -notlike "*vEthernet*" -and
            $_.InterfaceAlias -notlike "*Virtual*" -and
            $_.IPAddress -notlike "127.*" -and
            $_.IPAddress -notlike "169.254.*"
        } |
        Select-Object -ExpandProperty IPAddress
)

$detectedLanIp = if ($lanIps.Count -gt 0) { $lanIps[0] } else { $null }

Write-Host ""
Write-Host "Select Connectivity Architecture:" -ForegroundColor Cyan
Write-Host "  [1] Direct Wi-Fi LAN (Recommended: Phone connects over same Wi-Fi network)"
if ($detectedLanIp) {
    Write-Host "      Detected PC IP: $detectedLanIp" -ForegroundColor DarkGray
}
Write-Host "  [2] USB Tethered Port Forwarding (ADB reverse tcp:$androidPort -> tcp:$windowsApachePort)"
Write-Host "  [3] Custom IP / Hostname"
Write-Host ""

$connChoice = Read-Host "Enter option (default: 1)"
if (-not $connChoice -or $connChoice -eq "1") {
    $targetHost = $detectedLanIp
    if (-not $targetHost) {
        $targetHost = Read-Host "Could not auto-detect IP. Enter Windows PC IP (e.g. 192.168.1.7)"
    }
    $apiUrl = "http://$targetHost/INABA-PROJECT/api/v1"
    Write-Host "Configured for Wi-Fi LAN API: $apiUrl" -ForegroundColor Green
    Write-Host "NOTE: Ensure Windows Firewall permits incoming TCP port 80 for Apache on Private Networks." -ForegroundColor DarkYellow
}
elseif ($connChoice -eq "2") {
    # Remove old mapping if exists
    try { & $adbPath -s $selectedDevice.id reverse --remove "tcp:$androidPort" 2>$null } catch {}

    try {
        & $adbPath -s $selectedDevice.id reverse "tcp:$androidPort" "tcp:$windowsApachePort"
        if ($LASTEXITCODE -ne 0) { throw "ADB reverse failed." }
        $apiUrl = "http://127.0.0.1:$androidPort/INABA-PROJECT/api/v1"
        Write-Host "ADB Reverse established successfully: $apiUrl" -ForegroundColor Green
    }
    catch {
        Write-Host "ERROR: ADB reverse failed. Falling back to LAN mode." -ForegroundColor Red
        $targetHost = if ($detectedLanIp) { $detectedLanIp } else { "127.0.0.1" }
        $apiUrl = "http://$targetHost/INABA-PROJECT/api/v1"
    }
}
else {
    $customHost = Read-Host "Enter IP or Hostname (e.g. 192.168.1.7 or myhost:80)"
    $apiUrl = "http://$customHost/INABA-PROJECT/api/v1"
    Write-Host "Configured custom API: $apiUrl" -ForegroundColor Green
}

# ------------------------------------------------------------
# 5. Run Flutter
# ------------------------------------------------------------

Write-Host ""
Write-Host "[5/5] Starting INABA Flutter application..." -ForegroundColor Yellow
Write-Host ""

Write-Host "Device:  $($selectedDevice.name)" -ForegroundColor Green
Write-Host "ID:      $($selectedDevice.id)" -ForegroundColor Green
Write-Host "API URL: $apiUrl" -ForegroundColor Green
Write-Host ""

$flutterArgs = @(
    "run",
    "-d",
    $selectedDevice.id,
    "--dart-define=INABA_API_BASE_URL=$apiUrl"
)

$commandPreview = "flutter " + [string]::Join(" ", $flutterArgs)

Write-Host "Running:" -ForegroundColor Cyan
Write-Host $commandPreview -ForegroundColor DarkGray
Write-Host ""

& flutter @flutterArgs

$exitCode = $LASTEXITCODE

if ($exitCode -ne 0) {
    Write-Host ""
    Write-Host "Flutter exited with code $exitCode." -ForegroundColor Red
    exit $exitCode
}