# Run this file in a regular Windows PowerShell terminal, from any folder.
$ErrorActionPreference = 'Stop'
Set-Location (Resolve-Path (Join-Path $PSScriptRoot '..'))
$php = Join-Path $env:USERPROFILE '.config\herd-lite\bin\php.exe'
if (!(Test-Path $php)) {
    Write-Error "Laravel Herd PHP not found at $php. Update this script if your PHP path differs."
    exit 1
}
Write-Host 'Starting the Barangay Laravel application on http://127.0.0.1:8000' -ForegroundColor Cyan
& $php artisan serve --host=127.0.0.1 --port=8000
