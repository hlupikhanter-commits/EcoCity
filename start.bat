@echo off
setlocal
cd /d "%~dp0"
set "ECO_HOME=%LOCALAPPDATA%\EcoCity"
set "PHP_DIR=%ECO_HOME%\8.2.12-Win32-vs16"
set "PATH=%PHP_DIR%;%ECO_HOME%\mysql-8.0.44-winx64\bin;%PATH%"
if not exist "%PHP_DIR%\php.exe" (
  echo Downloading portable PHP...
  if not exist "%PHP_DIR%" mkdir "%PHP_DIR%"
  curl.exe -fsSL --retry 3 https://windows.php.net/downloads/releases/archives/php-8.2.12-Win32-vs16-x64.zip -o "%ECO_HOME%\php82.zip" || goto fail
  powershell.exe -NoProfile -Command "if ((Get-FileHash -LiteralPath ($env:ECO_HOME+'\php82.zip')).Hash -ne 'DB26EC72D352E7FE7F9B542A1E70D868EEC18332093BCA21EB74C2824B3D418F') {exit 1}" || goto fail
  tar.exe -xf "%ECO_HOME%\php82.zip" -C "%PHP_DIR%" || goto fail
)
if not exist "%ECO_HOME%\ca.pem" curl.exe -fsSL https://curl.se/ca/cacert.pem -o "%ECO_HOME%\ca.pem" || goto fail
if not exist "%PHP_DIR%\php.ini" (
  echo extension_dir="%PHP_DIR%\ext"
  echo extension=openssl
  echo extension=curl
  echo extension=mbstring
  echo extension=fileinfo
  echo extension=gd
  echo extension=zip
  echo extension=pdo_mysql
  echo memory_limit=512M
  echo post_max_size=16M
  echo upload_max_filesize=12M
  echo curl.cainfo="%ECO_HOME%\ca.pem"
  echo openssl.cafile="%ECO_HOME%\ca.pem"
) > "%PHP_DIR%\php.ini.new"
if not exist "%PHP_DIR%\php.ini" move /Y "%PHP_DIR%\php.ini.new" "%PHP_DIR%\php.ini" >nul
attrib -R ecocity\bootstrap\cache
php tools\local.php "%~1" || goto fail
exit /b 0
:fail
echo EcoCity could not start. See expert_readme.txt.
if "%~1"=="" pause
exit /b 1
