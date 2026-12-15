#!/usr/bin/env bash
# Environnement restreint uniquement (Packagist et archives GitHub inaccessibles,
# git sur github.com autorisé — voir docs/ENVIRONMENT.md).
#
# Reconstitue le cache des archives Composer (« dist ») à partir des dépôts Git
# officiels de chaque paquet, au commit exact de composer.lock. `git archive`
# applique les exclusions .gitattributes (export-ignore), comme les archives
# GitHub. Ensuite : composer install --prefer-dist (identique à la CI).
#
# Ne modifie ni composer.json ni composer.lock. Sur un poste normal, inutile.
set -euo pipefail

cd "$(dirname "$0")/.."
cache="${COMPOSER_CACHE_DIR:-$(composer config cache-dir 2>/dev/null || echo "$HOME/.cache/composer")}"
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT

python3 - composer.lock >"$work/list" <<'EOF'
import json, sys
lock = json.load(open(sys.argv[1]))
for p in lock["packages"] + lock.get("packages-dev", []):
    dist = p.get("dist") or {}
    if dist.get("type") != "zip" or "github.com" not in dist.get("url", ""):
        continue
    parts = dist["url"].split("/")
    owner, repo = parts[4], parts[5]
    print(p["name"], owner, repo, dist["reference"], dist["url"])
EOF

seeded=0; skipped=0
while read -r name owner repo ref url; do
    key="$(printf '%s' "$url" | sha1sum | cut -d' ' -f1)"
    dest="$cache/files/$name/$key.zip"
    if [ -s "$dest" ]; then skipped=$((skipped + 1)); continue; fi
    mirror="$cache/vcs/https---github.com-$owner-$repo.git"
    if [ ! -d "$mirror" ]; then
        git clone -q --mirror --filter=blob:none "https://github.com/$owner/$repo.git" "$mirror"
    fi
    git -C "$mirror" cat-file -e "$ref^{commit}" 2>/dev/null || git -C "$mirror" fetch -q origin "$ref"
    mkdir -p "$(dirname "$dest")"
    git -C "$mirror" archive --format=zip --prefix="$owner-$repo-${ref:0:7}/" -o "$dest.tmp" "$ref"
    mv "$dest.tmp" "$dest"
    seeded=$((seeded + 1))
done <"$work/list"

echo "Cache Composer : $seeded archive(s) reconstituée(s), $skipped déjà présente(s)."
echo "Étape suivante : composer install --prefer-dist"
