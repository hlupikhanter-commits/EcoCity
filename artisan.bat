@echo off
setlocal EnableExtensions DisableDelayedExpansion
pushd "%~dp0" || exit /b 1
call tools\runtime.bat || goto fail
cd ecocity || goto fail
"%PHP_DIR%\php.exe" artisan %*
set "RESULT=%errorlevel%"
popd
exit /b %RESULT%
:fail
popd
exit /b 1
