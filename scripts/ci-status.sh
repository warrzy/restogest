#!/usr/bin/env bash
# Affiche l'état de la CI GitHub Actions d'un commit (défaut : HEAD) et, pour
# chaque job en échec, la fin de son journal.
#   scripts/ci-status.sh [commit] [--wait]
# Nécessite le CLI gh authentifié avec accès en lecture au dépôt.
# Code de sortie : 0 succès, 1 échec, 2 en cours (sans --wait), 3 aucune exécution.
set -euo pipefail

cd "$(dirname "$0")/.."
sha="$(git rev-parse "${1:-HEAD}")"
wait=0
for arg in "$@"; do [ "$arg" = "--wait" ] && wait=1; done
repo="$(git remote get-url origin | sed -E 's#(git@github.com:|https://github.com/)##; s#\.git$##')"

runs() {
    gh api "repos/$repo/commits/$sha/check-runs?per_page=100" \
        --jq '.check_runs[] | [.id, .name, .status, (.conclusion // "-")] | @tsv'
}

deadline=$((SECONDS + 1800))
while :; do
    out="$(runs)"
    if [ -z "$out" ]; then
        if [ "$wait" = 1 ] && [ "$SECONDS" -lt "$deadline" ]; then sleep 20; continue; fi
        echo "Aucune exécution CI pour ${sha:0:7}."; exit 3
    fi
    if echo "$out" | awk -F'\t' '$3 != "completed"' | grep -q . && [ "$wait" = 1 ] && [ "$SECONDS" -lt "$deadline" ]; then
        sleep 30; continue
    fi
    break
done

echo "CI du commit ${sha:0:7} ($repo)"
echo "$out" | awk -F'\t' '{ printf "  %-12s %-10s %s\n", $4, $3, $2 }'

if echo "$out" | awk -F'\t' '$3 != "completed"' | grep -q .; then
    exit 2
fi

failed="$(echo "$out" | awk -F'\t' '$4 == "failure" || $4 == "cancelled" || $4 == "timed_out" { print $1 "\t" $2 }')"
if [ -z "$failed" ]; then
    echo "✔ CI réussie."
    exit 0
fi

while IFS=$'\t' read -r id name; do
    echo
    echo "── Échec : $name (job $id) ──"
    gh api "repos/$repo/actions/jobs/$id/logs" 2>/dev/null \
        | sed -E 's/^[0-9T:.-]+Z //' \
        | grep -vE '^\[command\]|git config|safe.directory|Post job|Cleaning up' \
        | grep -iE -B2 -A30 '##\[error\]|FAIL|Error|✘|failed' | tail -80 \
        || echo "(journal illisible : consulter l'onglet Actions)"
done <<<"$failed"
exit 1
