#!/usr/bin/env bash
# Boucle rapide : ne vérifie que ce qui concerne les fichiers modifiés
# (par rapport à HEAD, fichiers non suivis inclus). Utilise les caches.
#   BASE=<ref> pour comparer à une autre référence (ex. BASE=origin/main).
set -euo pipefail

cd "$(dirname "$0")/.."
BASE="${BASE:-HEAD}"

mapfile -t changed < <( { git diff --name-only "$BASE" --diff-filter=ACMR; git ls-files --others --exclude-standard; } | sort -u)

if [ "${#changed[@]}" -eq 0 ]; then
    echo "Aucun fichier modifié par rapport à $BASE : rien à vérifier."
    exit 0
fi

php_files=(); fe_files=(); php_changed=0; fe_changed=0; config_changed=0
for f in "${changed[@]}"; do
    [ -f "$f" ] || continue
    case "$f" in
        *.php) php_files+=("$f"); php_changed=1 ;;
        resources/js/*|tests/e2e/*|*.ts|*.vue|*.js|*.mjs) fe_files+=("$f"); fe_changed=1 ;;
        resources/css/*) fe_changed=1 ;;
        composer.json|composer.lock|phpstan.neon|phpunit.xml|pint.json) php_changed=1; config_changed=1 ;;
        package.json|package-lock.json|tsconfig.json|.prettierrc.json) fe_changed=1; config_changed=1 ;;
    esac
done

echo "Fichiers modifiés : ${#changed[@]} (PHP : ${#php_files[@]}, frontend : ${#fe_files[@]})"

if [ "$php_changed" = 1 ]; then
    if [ ! -f vendor/autoload.php ]; then
        echo "✘ vendor/ absent : vérifications PHP impossibles (composer install)." >&2
        exit 1
    fi
    if [ "${#php_files[@]}" -gt 0 ]; then
        for f in "${php_files[@]}"; do php -l "$f" >/dev/null; done
        echo "✔ syntaxe PHP"
        vendor/bin/pint --test "${php_files[@]}"
    fi
    vendor/bin/phpstan analyse --memory-limit=1G --no-progress
    # Tests modifiés + tests liés par nom de classe ; toute la suite si la configuration change.
    if [ "$config_changed" = 1 ]; then
        vendor/bin/pest --parallel
    else
        filters=()
        for f in "${php_files[@]}"; do
            case "$f" in
                tests/*) ;;
                *) filters+=("$(basename "$f" .php)") ;;
            esac
        done
        mapfile -t tests < <(printf '%s\n' "${php_files[@]}" | grep '^tests/.*Test\.php$' || true)
        if [ "${#filters[@]}" -gt 0 ]; then
            pattern=$(IFS='|'; echo "${filters[*]}")
            mapfile -t related < <(grep -rlE "$pattern" tests --include='*Test.php' || true)
            tests+=("${related[@]}")
        fi
        if [ "${#tests[@]}" -gt 0 ]; then
            mapfile -t tests < <(printf '%s\n' "${tests[@]}" | sort -u)
            vendor/bin/pest "${tests[@]}"
        else
            echo "· aucun test PHP lié aux fichiers modifiés : suite complète"
            vendor/bin/pest --parallel
        fi
    fi
fi

if [ "$fe_changed" = 1 ]; then
    if [ "${#fe_files[@]}" -gt 0 ]; then
        npx eslint --max-warnings=0 --cache --cache-location storage/framework/cache/eslint --no-warn-ignored "${fe_files[@]}"
        npx prettier --check --ignore-unknown "${fe_files[@]}"
    fi
    npx vue-tsc --noEmit
    npx vitest run --changed "$BASE" --passWithNoTests
fi

echo "✔ verify-fast : vérifications ciblées réussies."
