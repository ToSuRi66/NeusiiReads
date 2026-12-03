@echo off
chcp 65001 >nul
cd /d "%~dp0"

echo ==============================================
echo   NeusiiReads - Diari personal de lectura
echo ==============================================
echo.

echo [1/3] Comprovant actualitzacions estables (branca main)...
git checkout main >nul 2>&1
git pull --ff-only origin main || echo (Avis: no s'ha pogut actualitzar des de GitHub; continuant amb la versio local.)
echo.

echo [2/3] Arrencant el contenidor amb Docker...
docker compose up -d --build
if errorlevel 1 (
    echo.
    echo ERROR: No s'ha pogut arrencar Docker. Assegura't que Docker Desktop estigui obert.
    pause
    exit /b 1
)

echo.
echo [3/3] Obrint NeusiiReads al navegador (http://localhost:2626)...
timeout /t 2 /nobreak >nul
start "" "http://localhost:2626"

echo.
echo Fet! Pots tancar aquesta finestra.
timeout /t 3 /nobreak >nul
