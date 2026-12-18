@echo off
rem Both entry points start here from the extracted project root.
set "ECO_REAL=%LOCALAPPDATA%\EcoCity"
if not exist "%ECO_REAL%\" mkdir "%ECO_REAL%" || exit /b 1
set "ECO_TARGET=%ECO_REAL%"
call tools\map-drive.bat || exit /b 1
set "ECO_HOME=%ECO_DRIVE%\."
set "ECO_TARGET=%CD%"
call tools\map-drive.bat || exit /b 1
cd /d "%ECO_DRIVE%\." || exit /b 1
if not exist "ecocity\artisan" exit /b 1
set "PHP_DIR=%ECO_HOME%\8.2.12-Win32-vs16"
set "PATH=%PHP_DIR%;%ECO_HOME%\mysql-8.0.44-winx64\bin;%PATH%"
set "PHPRC=%ECO_HOME%\config"
if not exist "%PHPRC%\" mkdir "%PHPRC%" || exit /b 1
copy /Y "tools\php.ini" "%PHPRC%\php.ini" >nul || exit /b 1
if not exist "%ECO_HOME%\tmp\" mkdir "%ECO_HOME%\tmp" || exit /b 1
set "TEMP=%ECO_HOME%\tmp"
set "TMP=%TEMP%"
exit /b 0
