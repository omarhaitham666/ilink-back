@echo off
setlocal
cd /d "%~dp0"
set "PATH=%CD%\.local\php;%PATH%"
if /i "%~1"=="mail-start" goto mail
if /i "%~1"=="mail-stop" goto mail
if /i "%~1"=="mail-status" goto mail
if /i "%~1"=="db-start" (
 .local\mysql\bin\mysqladmin.exe --defaults-file=.local/admin.ini --connect-timeout=2 ping >nul 2>&1 && exit /b 0
 start "" /b ".local\mysql\bin\mysqld.exe" --defaults-file=".local\my.ini"
 exit /b
)
if /i "%~1"=="db-stop" (
 .local\mysql\bin\mysqladmin.exe --defaults-file=.local/admin.ini shutdown
 exit /b
)
php %*
exit /b %errorlevel%

:mail
powershell.exe -NoProfile -NonInteractive -File "%~dp0scripts\mailpit.ps1" "%~1"
exit /b %errorlevel%
