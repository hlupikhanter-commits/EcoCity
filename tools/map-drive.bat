@echo off
set "ECO_DRIVE="
rem Compare by file identity without parsing localized paths from SUBST.
set "PROBE=.ecocity-%RANDOM%-%RANDOM%-%RANDOM%.tmp"
type nul > "%ECO_TARGET%\%PROBE%" || exit /b 1
for /f "tokens=1 delims=\" %%D in ('subst.exe') do if exist "%%D\%PROBE%" set "ECO_DRIVE=%%D"
if defined ECO_DRIVE goto ready
for %%D in (Z Y X W V U T S R Q P O N M L K J I H G F E D) do (
  if not exist "%%D:\" (
    subst.exe %%D: "%ECO_TARGET%" >nul 2>&1
    if not errorlevel 1 if exist "%%D:\%PROBE%" (
      set "ECO_DRIVE=%%D:"
      goto ready
    )
  )
)
:ready
del "%ECO_TARGET%\%PROBE%" >nul
if not defined ECO_DRIVE (
  rem Some systems disable SUBST. Use the short path if one is available.
  for %%I in ("%ECO_TARGET%") do set "ECO_DRIVE=%%~fsI"
  echo SUBST unavailable. Using local folder path.
)
exit /b 0
