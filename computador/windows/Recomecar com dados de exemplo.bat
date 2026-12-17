@echo off
chcp 65001 >nul
title Agenda (cópia de teste) - recomeçar
echo.
echo   Isto APAGA tudo o que foi cadastrado nesta cópia de teste
echo   e cria de novo os dados de exemplo (com datas atualizadas).
echo.
choice /c SN /n /m "  Quer continuar? (S = sim, N = não) "
if errorlevel 2 goto fim

set "BASE=%~dp0sistema"
set "PHPRC=%BASE%\php"
set "PHP_EXT_DIR=%BASE%\php\ext"
"%BASE%\php\php.exe" "%BASE%\preparar.php" recomecar
if errorlevel 3 goto erro
echo.
echo   Pronto. Agora é só usar "Abrir agenda".
echo.
pause
goto fim

:erro
pause

:fim
