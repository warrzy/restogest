#!/usr/bin/env bash
# Boucle complète : exécute toutes les vérifications sans s'arrêter au premier
# échec et produit un rapport consolidé (storage/reports/verification-*.md).
# Code de sortie : 0 uniquement si toutes les vérifications ont réussi.
# Une vérification dont les prérequis manquent est « NON EXÉCUTÉE » (jamais « réussie »).
set -uo pipefail

cd "$(dirname "$0")/.."

stamp=$(date +%Y%m%d-%H%M%S)
dir=storage/reports
mkdir -p "$dir/logs-$stamp"
report="$dir/verification-$stamp.md"
rows=()
failed=0
skipped=0

run() {
    local name="$1" prereq="$2"; shift 2
    local log="$dir/logs-$stamp/$(echo "$name" | tr ' /' '__').log"
    if ! eval "$prereq" >/dev/null 2>&1; then
        rows+=("| $name | ⚠ NON EXÉCUTÉE | prérequis absent (\`$prereq\`) |")
        skipped=$((skipped + 1))
        printf '  ⚠ %-28s non exécutée\n' "$name"
        return
    fi
    local start=$SECONDS
    if "$@" >"$log" 2>&1; then
        rows+=("| $name | ✔ réussie | $((SECONDS - start)) s |")
        printf '  ✔ %-28s %ss\n' "$name" "$((SECONDS - start))"
    elif grep -qiE 'connect_rejected|HTTP 403|Could not resolve host|curl error (6|7|28|56)|network settings|repo\.packagist\.org' "$log"; then
        # Restriction réseau : la vérification n'a pas pu s'exécuter (jamais comptée comme réussie).
        rows+=("| $name | ⚠ NON EXÉCUTÉE | restriction réseau — voir \`$log\` |")
        skipped=$((skipped + 1))
        printf '  ⚠ %-28s non exécutée (restriction réseau)\n' "$name"
    else
        rows+=("| $name | ✘ ÉCHEC | voir \`$log\` |")
        failed=$((failed + 1))
        printf '  ✘ %-28s échec (log : %s)\n' "$name" "$log"
    fi
}

has_vendor='test -f vendor/autoload.php'
has_node='test -d node_modules'
has_app="$has_vendor && test -f .env"

echo "Vérification complète — $(date '+%Y-%m-%d %H:%M')"
run "Composer validate"        "command -v composer" composer validate --strict --no-check-publish --no-check-lock
run "Pint"                     "$has_vendor"  vendor/bin/pint --test
run "PHPStan / Larastan"       "$has_vendor"  vendor/bin/phpstan analyse --memory-limit=1G --no-progress
run "Migrations (base test)"   "$has_app"     ./scripts/check-migrations.sh
run "Pest"                     "$has_app"     vendor/bin/pest --parallel
run "ESLint"                   "$has_node"    npx eslint . --max-warnings=0
run "Prettier"                 "$has_node"    npm run -s format:check
run "TypeScript (vue-tsc)"     "$has_node"    npx vue-tsc --noEmit
run "Vitest"                   "$has_node"    npx vitest run
run "Build de production"      "$has_node"    npx vite build
run "Navigateur Playwright"    "$has_node"    node scripts/browser.mjs
run "Playwright E2E"           "$has_app && $has_node && test -f public/build/manifest.json" npx playwright test
run "Audit Composer"           "$has_vendor"  composer audit --no-interaction
run "Audit npm (production)"   "$has_node"    npm audit --omit=dev --audit-level=high

{
    echo "# Rapport de vérification — $(date '+%Y-%m-%d %H:%M')"
    echo
    echo "Commit : \`$(git rev-parse --short HEAD 2>/dev/null || echo aucun)\` · branche \`$(git branch --show-current 2>/dev/null)\` · fichiers modifiés non commités : $(git status --porcelain 2>/dev/null | wc -l)"
    echo
    echo "| Vérification | Résultat | Détail |"
    echo "| --- | --- | --- |"
    printf '%s\n' "${rows[@]}"
    echo
    echo "Échecs : $failed · Non exécutées : $skipped"
} >"$report"
cp "$report" "$dir/latest.md"

echo
echo "Rapport : $report (copie : $dir/latest.md)"
echo "Échecs : $failed · Non exécutées : $skipped"
[ "$failed" -eq 0 ] && [ "$skipped" -eq 0 ]
