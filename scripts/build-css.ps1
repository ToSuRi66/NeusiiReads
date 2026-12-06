# Recompila public/assets/css/tailwind.css en local via Docker (sense necessitat de tenir Node instal·lat)
$ErrorActionPreference = 'Stop'
$RepoRoot = Split-Path -Parent $PSScriptRoot

Write-Host "[NeusiiReads] Compilant Tailwind CSS des de $RepoRoot..." -ForegroundColor Cyan
docker run --rm -v "${RepoRoot}:/work" -w /work node:20-alpine sh -c "npx --yes tailwindcss@3.4.17 -i ./public/assets/css/tailwind-input.css -o ./public/assets/css/tailwind.css --minify"
Write-Host "[NeusiiReads] public/assets/css/tailwind.css actualitzat correctament." -ForegroundColor Green
