@echo off
chcp 65001 >nul
title Agenda (cópia de teste) - deixe esta janela aberta enquanto usa
set "BASE=%~dp0sistema"
set "PHPRC=%BASE%\php"
set "PHP_EXT_DIR=%BASE%\php\ext"
set "PHP=%BASE%\php\php.exe"

"%PHP%" "%BASE%\preparar.php"
if errorlevel 3 goto erro
if errorlevel 2 goto ja_aberta

start "" powershell -NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File "%BASE%\abrir-janela.ps1"
echo.
echo   A agenda está funcionando e vai abrir numa janela própria.
echo.
echo   Deixe ESTA janela preta aberta enquanto usa (pode minimizar).
echo   Para encerrar a agenda, feche esta janela.
echo.
cd /d "%BASE%\app\public"
"%PHP%" -S 127.0.0.1:8765 "%BASE%\app\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php" >nul 2>&1
goto fim

:ja_aberta
start "" powershell -NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File "%BASE%\abrir-janela.ps1"
goto fim

:erro
echo.
echo   Algo deu errado ao abrir a agenda. Tire uma foto desta tela e envie para o suporte.
echo.
pause

:fim
