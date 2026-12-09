# Start the Cloudflare Quick Tunnel and AUTOMATICALLY save its URL in barangay_settings.
# Keep this PowerShell window running. Stop it with Ctrl+C after the demonstration.
# Requires cloudflared already installed and a separate Laravel server at 127.0.0.1:8000.
param([string]$CloudflaredPath = '')
$ErrorActionPreference = 'Stop'
Set-Location (Resolve-Path (Join-Path $PSScriptRoot '..'))
$php = Join-Path $env:USERPROFILE '.config\herd-lite\bin\php.exe'
if (!(Test-Path $php)) { Write-Error "Could not find PHP 8.4 at $php"; exit 1 }
if (-not $CloudflaredPath) {
    $tool = Get-Command cloudflared -ErrorAction SilentlyContinue
    if ($null -eq $tool) {
        Write-Error 'Cloudflared is not on PATH in this PowerShell window. Open a new regular PowerShell, or pass -CloudflaredPath "C:\path\to\cloudflared.exe".'
        exit 1
    }
    $CloudflaredPath = $tool.Source
}
try {
    $result = Invoke-WebRequest -Uri 'http://127.0.0.1:8000/up' -TimeoutSec 6 -UseBasicParsing
    if ($result.StatusCode -ne 200) { throw "Health route returned $($result.StatusCode)" }
} catch {
    Write-Error 'Laravel is not running at http://127.0.0.1:8000. Start it in a separate PowerShell with scripts\start-laravel.ps1.'
    exit 1
}
Write-Host 'Starting Cloudflare Tunnel. The detected HTTPS URL will be saved automatically.' -ForegroundColor Cyan
Write-Host 'Do not close this terminal until your classmate finishes the demo.' -ForegroundColor Yellow
$recorded = $false
# PowerShell 5.1 treats native stderr lines as errors; allow the log stream to be parsed.
$ErrorActionPreference = 'Continue'
# Cloudflared emits logging on stderr; combine streams for live processing.
& $CloudflaredPath tunnel --url http://127.0.0.1:8000 2>&1 | ForEach-Object {
    $line = $_.ToString()
    Write-Host $line
    if (-not $recorded -and $line -match 'https://[a-z0-9-]+\.trycloudflare\.com') {
        $currentUrl = $Matches[0]
        & $php artisan barangay:set-public-url $currentUrl
        if ($LASTEXITCODE -eq 0) {
            $recorded = $true
            Write-Host "QR destination saved automatically: $currentUrl/request/barangay-clearance" -ForegroundColor Green
            Write-Host 'Refresh the QR poster page. It will now show this current public URL.' -ForegroundColor Green
        } else {
            Write-Warning 'Unable to save the URL; check database migrations and .env configuration.'
        }
    }
}

if (-not $recorded) { Write-Warning 'Tunnel stopped before a public URL was stored; check cloudflared output above.' }
