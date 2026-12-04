@echo off
chcp 65001 >nul
setlocal EnableDelayedExpansion
cd /d "%~dp0"

echo ==============================================
echo   NeusiiReads - Diari personal de lectura
echo ==============================================
echo.

echo [1/3] Comprovant actualitzacions...
for /f "delims=" %%b in ('git rev-parse --abbrev-ref HEAD 2^>nul') do set "CURRENT_BRANCH=%%b"
if /i "!CURRENT_BRANCH!"=="main" (
    git pull --ff-only origin main || echo (Avis: no s'ha pogut actualitzar des de GitHub; continuant amb la versio local.)
) else (
    echo (Mode desenvolupament: branca actual "!CURRENT_BRANCH!". No es canvia a main.)
)
echo.

echo [2/3] Arrencant el contenidor amb Docker...
docker compose up -d --build
if errorlevel 1 (
    echo.
    echo ERROR: No s'ha pogut arrencar Docker. Assegura't que Docker Desktop estigui obert.
    pause
    exit /b 1
)

set "APP_BIND_IP=0.0.0.0"
set "APP_PORT=2626"
if exist ".env" (
    for /f "usebackq eol=# tokens=1,* delims==" %%k in (".env") do (
        if /i "%%k"=="APP_BIND_IP" if not "%%l"=="" set "APP_BIND_IP=%%l"
        if /i "%%k"=="APP_PORT" if not "%%l"=="" set "APP_PORT=%%l"
    )
)
if "!APP_BIND_IP!"=="0.0.0.0" (
    set "CHECK_HOST=127.0.0.1"
    set "OPEN_HOST=localhost"
) else if "!APP_BIND_IP!"=="127.0.0.1" (
    set "CHECK_HOST=127.0.0.1"
    set "OPEN_HOST=localhost"
) else (
    set "CHECK_HOST=!APP_BIND_IP!"
    set "OPEN_HOST=!APP_BIND_IP!"
)

echo.
echo [3/3] Esperant que NeusiiReads respongui a http://!OPEN_HOST!:!APP_PORT! ...
set "READY=0"
for /l %%i in (1,1,15) do (
    curl.exe -fsS --max-time 2 "http://!CHECK_HOST!:!APP_PORT!/" >nul 2>&1
    if !errorlevel! equ 0 (
        set "READY=1"
        goto :server_ready
    )
    timeout /t 1 /nobreak >nul
)

:server_ready
if "!READY!"=="1" (
    echo Servidor preparat! Obrint el navegador...
    start "" "http://!OPEN_HOST!:!APP_PORT!"
    echo.
    echo Fet! Pots tancar aquesta finestra.
    timeout /t 3 /nobreak >nul
) else (
    echo.
    echo AVIS: El contenidor s'ha arrencat pero http://!OPEN_HOST!:!APP_PORT! encara no respon.
    echo Si fas servir Docker Desktop a Windows, prova de reiniciar Docker Desktop
    echo ^(icona de la balena ^> Restart^) i torna a obrir aquest fitxer.
    pause
)
