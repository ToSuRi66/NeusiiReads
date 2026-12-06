#!/usr/bin/env sh
# Recompila public/assets/css/tailwind.css en local via Docker (sense necessitat de tenir Node instal·lat)
set -e
REPO_ROOT="$(cd "$(dirname "$0")/.." && pwd)"

echo "[NeusiiReads] Compilant Tailwind CSS des de ${REPO_ROOT}..."
docker run --rm -v "${REPO_ROOT}:/work" -w /work node:20-alpine sh -c "npx --yes tailwindcss@3.4.17 -i ./public/assets/css/tailwind-input.css -o ./public/assets/css/tailwind.css --minify"
echo "[NeusiiReads] public/assets/css/tailwind.css actualitzat correctament."
