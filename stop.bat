@echo off
rem Stop all MyGateway processes started by start.bat (also closes leftover terminal windows from the old start.bat).
setlocal
set "ROOT=%~dp0"

powershell -NoProfile -Command "$p = Get-CimInstance Win32_Process | Where-Object { ($_.Name -eq 'whatsapp.exe' -and $_.ExecutablePath -like '%ROOT%*') -or ($_.Name -eq 'php.exe' -and $_.CommandLine -match 'artisan (serve|queue:work|schedule:work)|-S 127\.0\.0\.1:8000') -or ($_.Name -eq 'cmd.exe' -and $_.CommandLine -match 'artisan (serve|queue:work|schedule:work)|whatsapp\.exe rest') }; if (-not $p) { 'Tidak ada proses MyGateway yang berjalan.'; exit }; $p | ForEach-Object { Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue; 'Dihentikan: ' + $_.Name + ' (PID ' + $_.ProcessId + ')' }"

echo MyGateway dihentikan.
