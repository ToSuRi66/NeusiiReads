#!/bin/bash
set -e

cd "$(dirname "$0")"

echo "=============================================="
echo "  NeusiiReads - Diari personal de lectura"
echo "=============================================="
echo ""

echo "[1/3] Comprovant actualitzacions estables (branca main)..."
git checkout main >/dev/null 2>&1 || true
git pull --ff-only origin main || echo "(Avís: no s'ha pogut actualitzar des de GitHub; continuant amb la versió local.)"
echo ""

echo "[2/3] Arrencant el contenidor amb Docker..."
docker compose up -d --build

echo ""
echo "[3/3] Obrint NeusiiReads al navegador (http://localhost:2626)..."
sleep 2
open "http://localhost:2626"

echo ""
echo "Fet! Ja pots utilitzar NeusiiReads."
