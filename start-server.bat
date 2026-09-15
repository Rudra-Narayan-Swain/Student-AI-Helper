@echo off
REM Quick helper to run PHP built-in server and open login page
REM Usage: double-click this file or run from cmd: start-server.bat

set PORT=8000
set HOST=127.0.0.1

echo Starting PHP built-in server at http://%HOST%:%PORT%
echo Document root: %~dp0
echo Make sure PHP is installed and on PATH and MySQL (XAMPP/WAMP) is running.

php -S %HOST%:%PORT% -t "%~dp0"
