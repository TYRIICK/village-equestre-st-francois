@echo off
setlocal
set "KARUKERA_ENV=local"
set "PHP_DIR=C:\wamp64\bin\php\php8.4.28"
set "ADMIN_URL=http://127.0.0.1:8081/admin/connexion"
set "LOCAL_DIR=%~dp0.local"

if /i "%~1"=="--create-admin" goto createAdmin
if /i "%~1"=="--reset-admin" goto resetAdmin
if not "%~1"=="" exit /b 2

call :ready
if not errorlevel 1 goto openBrowser

if not exist "%PHP_DIR%\php.exe" (
    echo PHP WampServer introuvable dans "%PHP_DIR%".
    exit /b 1
)
if not exist "%LOCAL_DIR%\admin-auth.sqlite" (
    echo Compte absent. Executez ouvrir-admin.cmd --create-admin.
    exit /b 1
)
start "Karukera Horses - PHP local" /min "%PHP_DIR%\php.exe" -n -d "extension_dir=%PHP_DIR%\ext" -d extension=pdo_sqlite -d upload_max_filesize=16M -d post_max_size=18M -d display_errors=0 -d log_errors=1 -d "error_log=%LOCAL_DIR%\php-8081.log" -S 127.0.0.1:8081 -t "%~dp0public" "%~dp0public\index.php"
call :ready --retry 6 --retry-connrefused --retry-delay 1
if errorlevel 1 (
    echo Karukera ne repond pas sur le port 8081. Verifiez que le port est libre.
    exit /b 1
)

:openBrowser
echo %ADMIN_URL%
start "" "%ADMIN_URL%"
exit /b %errorlevel%

:ready
curl.exe --noproxy "*" --silent --fail --max-time 2 --head %* "%ADMIN_URL%" | findstr.exe /B /I /C:"X-Karukera-Local-Admin: 1" >nul
exit /b %errorlevel%

:createAdmin
"%PHP_DIR%\php.exe" -n -d "extension_dir=%PHP_DIR%\ext" -d extension=pdo_sqlite "%~dp0scripts\provision-admin.php"
exit /b %errorlevel%

:resetAdmin
"%PHP_DIR%\php.exe" -n -d "extension_dir=%PHP_DIR%\ext" -d extension=pdo_sqlite "%~dp0scripts\provision-admin.php" --reset
exit /b %errorlevel%
