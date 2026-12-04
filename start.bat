@echo off
rem Start MyGateway in the background (no terminal windows):
rem GOWA engine, Laravel web, queue worker and scheduler.
rem Output goes to storage\logs\<name>.log and <name>-error.log. Stop everything with stop.bat.
setlocal
cd /d "%~dp0"
set "ROOT=%~dp0"
set "LOGS=%ROOT%storage\logs"

if not exist gowa\src\whatsapp.exe (
    echo Building GOWA engine...
    pushd gowa\src
    go build -tags purego -o whatsapp.exe .
    popd
)

powershell -NoProfile -Command "if (Get-NetTCPConnection -LocalPort 8000,3100 -State Listen -ErrorAction SilentlyContinue) { exit 1 }"
if errorlevel 1 (
    echo MyGateway sepertinya sudah berjalan ^(port 8000/3100 terpakai^). Jalankan stop.bat dulu.
    exit /b 1
)

call :run gowa      "%ROOT%gowa\src\whatsapp.exe" "rest"                                   "%ROOT%gowa\src"
call :run web       "php"                          "artisan serve --host=127.0.0.1 --port=8000" "%ROOT%."
call :run queue     "php"                          "artisan queue:work --tries=1 --sleep=1"     "%ROOT%."
call :run scheduler "php"                          "artisan schedule:work"                      "%ROOT%."

echo MyGateway berjalan di http://127.0.0.1:8000
echo Log: %LOGS%\gowa.log, web.log, queue.log, scheduler.log
echo Hentikan dengan stop.bat
exit /b 0

:run
powershell -NoProfile -Command "Start-Process -FilePath '%~2' -ArgumentList '%~3' -WorkingDirectory '%~4' -WindowStyle Hidden -RedirectStandardOutput '%LOGS%\%~1.log' -RedirectStandardError '%LOGS%\%~1-error.log'"
exit /b 0
