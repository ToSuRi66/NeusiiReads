#!/bin/bash
set -e

cd "$(dirname "$0")"

echo "=============================================="
echo "  NeusiiReads - Diari personal de lectura"
echo "=============================================="
echo ""

echo "[1/3] Comprovant actualitzacions..."
CURRENT_BRANCH="$(git rev-parse --abbrev-ref HEAD 2>/dev/null || echo "")"
if [ "$CURRENT_BRANCH" = "main" ]; then
    git pull --ff-only origin main || echo "(Avís: no s'ha pogut actualitzar des de GitHub; continuant amb la versió local.)"
elif [ -n "$CURRENT_BRANCH" ]; then
    echo "(Mode desenvolupament: branca actual '$CURRENT_BRANCH'. No es canvia a main.)"
fi
echo ""

echo "[2/3] Arrencant el contenidor amb Docker..."
docker compose up -d --build

APP_BIND_IP="0.0.0.0"
APP_PORT="2626"
if [ -f ".env" ]; then
    ENV_BIND_IP="$(grep -E '^APP_BIND_IP=' .env | tail -n 1 | cut -d '=' -f2- | tr -d '\r' | xargs || true)"
    ENV_PORT="$(grep -E '^APP_PORT=' .env | tail -n 1 | cut -d '=' -f2- | tr -d '\r' | xargs || true)"
    [ -n "$ENV_BIND_IP" ] && APP_BIND_IP="$ENV_BIND_IP"
    [ -n "$ENV_PORT" ] && APP_PORT="$ENV_PORT"
fi

if [ "$APP_BIND_IP" = "0.0.0.0" ] || [ "$APP_BIND_IP" = "127.0.0.1" ]; then
    CHECK_HOST="127.0.0.1"
    OPEN_HOST="localhost"
else
    CHECK_HOST="$APP_BIND_IP"
    OPEN_HOST="$APP_BIND_IP"
fi

echo ""
echo "[3/3] Esperant que NeusiiReads respongui a http://${OPEN_HOST}:${APP_PORT} ..."
READY=0
for _ in $(seq 1 15); do
    if curl -fsS --max-time 2 "http://${CHECK_HOST}:${APP_PORT}/" >/dev/null 2>&1; then
        READY=1
        break
    fi
    sleep 1
done

if [ "$READY" -eq 1 ]; then
    echo "Servidor preparat! Obrint el navegador..."
    open "http://${OPEN_HOST}:${APP_PORT}"
    echo ""
    echo "Fet! Ja pots utilitzar NeusiiReads."
else
    echo ""
    echo "AVÍS: El contenidor s'ha arrencat però http://${OPEN_HOST}:${APP_PORT} no respon."
    echo "Prova de reiniciar Docker Desktop i tornar-ho a intentar."
fi
