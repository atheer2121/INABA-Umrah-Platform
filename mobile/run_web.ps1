<#
.SYNOPSIS
    INABA Mobile - Web Development Runner Script
.DESCRIPTION
    Runs the INABA Flutter application on Google Chrome using localhost API endpoint.
#>

[CmdletBinding()]
param()

$ErrorActionPreference = "Stop"

Write-Host "========================================================" -ForegroundColor Cyan
Write-Host "  INABA Mobile - Chrome Web Runner" -ForegroundColor Cyan
Write-Host "========================================================" -ForegroundColor Cyan

$apiUrl = "http://localhost/INABA-PROJECT/api/v1"
Write-Host ""
Write-Host "Configured Web API Base URL: " -NoNewline
Write-Host $apiUrl -ForegroundColor Green

$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
Set-Location $scriptDir

$flutterArgs = @(
    "run",
    "-d", "chrome",
    "--dart-define=INABA_API_BASE_URL=$apiUrl"
)

$commandPreview = "flutter " + [string]::Join(" ", $flutterArgs)

Write-Host ""
Write-Host "Executing: $commandPreview" -ForegroundColor Cyan
Write-Host ""

& flutter @flutterArgs

$exitCode = $LASTEXITCODE
if ($exitCode -ne 0) {
    Write-Host ""
    Write-Host "Flutter exited with code $exitCode." -ForegroundColor Red
    exit $exitCode
}
