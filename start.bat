@echo off
setlocal EnableExtensions DisableDelayedExpansion
set "ECO_PUSHED="
if defined ECO_PICKED goto selected
if not exist "%~dp0tools\runtime.bat" goto locate
set "ECO_PICKED=%~dp0"
:selected
pushd "%ECO_PICKED%" || goto fail
set "ECO_PICKED="
set "ECO_PUSHED=1"
if not exist "ecocity\artisan" goto incomplete
call tools\runtime.bat || goto fail
set "NEED_PHP="
if not exist "%PHP_DIR%\php.exe" set "NEED_PHP=1"
for %%M in (openssl curl mbstring fileinfo gd zip pdo_mysql) do if not exist "%PHP_DIR%\ext\php_%%M.dll" set "NEED_PHP=1"
if defined NEED_PHP (
  echo Downloading portable PHP...
  if not exist "%PHP_DIR%" mkdir "%PHP_DIR%"
  curl.exe -fsSL --retry 3 https://windows.php.net/downloads/releases/archives/php-8.2.12-Win32-vs16-x64.zip -o "%ECO_HOME%\php82.zip" || goto fail
  powershell.exe -NoProfile -Command "if ((Get-FileHash -LiteralPath ($env:ECO_HOME+'\php82.zip')).Hash -ne 'DB26EC72D352E7FE7F9B542A1E70D868EEC18332093BCA21EB74C2824B3D418F') {exit 1}" || goto fail
  tar.exe -xf "%ECO_HOME%\php82.zip" -C "%PHP_DIR%" || goto fail
)
if not exist "%ECO_HOME%\ca.pem" curl.exe -fsSL https://curl.se/ca/cacert.pem -o "%ECO_HOME%\ca.pem" || goto fail
attrib -R ecocity\bootstrap\cache
"%PHP_DIR%\php.exe" tools\local.php "%~1" || goto fail
popd
exit /b 0

:locate
rem A standalone copy can launch an extracted project selected by the user.
set "ECO_LAUNCHER=%~f0"
set "ECO_MODE="
if /i "%~1"=="serve" set "ECO_MODE=serve"
if /i "%~1"=="check" set "ECO_MODE=check"
powershell.exe -NoProfile -STA -Command "$ErrorActionPreference='Stop'; Add-Type -AssemblyName System.Windows.Forms; $d=New-Object System.Windows.Forms.FolderBrowserDialog; $d.Description='Select the extracted EcoCity folder containing tools and ecocity'; $d.ShowNewFolderButton=$false; if ($d.ShowDialog() -ne 'OK') {exit 0}; Set-Location -LiteralPath $d.SelectedPath; foreach ($f in @('tools\runtime.bat','tools\local.php','ecocity\artisan')) {if (!(Test-Path -LiteralPath $f -PathType Leaf)) {throw 'Select the EcoCity project root.'}}; $env:ECO_PICKED=$d.SelectedPath; if ($env:ECO_MODE) {& $env:ECO_LAUNCHER $env:ECO_MODE} else {& $env:ECO_LAUNCHER}; exit $LASTEXITCODE"
if errorlevel 1 goto fail
exit /b 0

:incomplete
echo Extract the entire EcoCity ZIP before starting.
:fail
if defined ECO_PUSHED popd
echo EcoCity could not start. See expert_readme.txt.
if "%~1"=="" pause
exit /b 1
