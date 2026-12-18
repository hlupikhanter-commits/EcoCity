@echo off
setlocal
cd /d "%~dp0ecocity"
set "PATH=%LOCALAPPDATA%\EcoCity\8.2.12-Win32-vs16;%LOCALAPPDATA%\EcoCity\mysql-8.0.44-winx64\bin;%PATH%"
php artisan %*
exit /b %errorlevel%
