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

echo ""
echo "[3/3] Esperant que NeusiiReads respongui a http://localhost:2626 ..."
READY=0
for _ in $(seq 1 15); do
    if curl -fsS --max-time 2 "http://127.0.0.1:2626/" >/dev/null 2>&1; then
        READY=1
        break
    fi
    sleep 1
done

if [ "$READY" -eq 1 ]; then
    echo "Servidor preparat! Obrint el navegador..."
    open "http://localhost:2626"
    echo ""
    echo "Fet! Ja pots utilitzar NeusiiReads."
else
    echo ""
    echo "AVÍS: El contenidor s'ha arrencat però http://localhost:2626 no respon."
    echo "Prova de reiniciar Docker Desktop i tornar-ho a intentar."
fi
