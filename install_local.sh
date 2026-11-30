#!/usr/bin/env bash
set -e

echo "=== Installation locale des polices et compilation Tailwind CSS v4 ==="
mkdir -p assets/css assets/fonts assets/js

echo "1. Téléchargement des polices locales (DM Sans & Plus Jakarta Sans)..."
curl -fsSL "https://cdn.jsdelivr.net/npm/@fontsource-variable/dm-sans/files/dm-sans-latin-wght-normal.woff2" -o assets/fonts/dm-sans.woff2
curl -fsSL "https://cdn.jsdelivr.net/npm/@fontsource-variable/plus-jakarta-sans/files/plus-jakarta-sans-latin-wght-normal.woff2" -o assets/fonts/plus-jakarta-sans.woff2

echo "2. Compilation locale de Tailwind CSS..."
if command -v tailwindcss >/dev/null 2>&1; then
  tailwindcss -i assets/css/input.css -o assets/css/tailwind.css --minify
  echo "OK : assets/css/tailwind.css compilé localement !"
else
  echo "Attention : commande tailwindcss introuvable. Le fichier assets/css/tailwind.css précompilé reste utilisable tel quel."
fi

echo "=== Terminé ! Votre projet http://localhost/LocaF fonctionne 100 % en local. ==="