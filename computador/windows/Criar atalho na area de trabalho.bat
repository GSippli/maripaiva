@echo off
chcp 65001 >nul
set "ALVO=%~dp0Abrir agenda.bat"
set "PASTA=%~dp0"
set "ICONE=%~dp0sistema\agenda.ico"
powershell -NoProfile -ExecutionPolicy Bypass -Command "$a = (New-Object -ComObject WScript.Shell).CreateShortcut((Join-Path ([Environment]::GetFolderPath('Desktop')) 'Agenda Dra. Marianna (teste).lnk')); $a.TargetPath = $env:ALVO; $a.WorkingDirectory = $env:PASTA; $a.IconLocation = $env:ICONE; $a.WindowStyle = 7; $a.Save()"
if errorlevel 1 (
  echo   Não foi possível criar o atalho.
) else (
  echo.
  echo   Atalho "Agenda Dra. Marianna (teste)" criado na área de trabalho.
)
echo.
pause
