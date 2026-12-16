# Passation

Point d'entrée pour tout agent qui reprend le projet (agent principal ou
automatisation de supervision).

## Ordre de lecture

1. `CLAUDE.md` — règles permanentes.
2. `docs/AUTONOMOUS_TASKS.md` — activité de l'agent principal, verrous, tâches disponibles.
3. `docs/SESSION_STATE.md` — état technique détaillé et commandes de reprise.
4. `docs/AUTOMATION_REPORT.md` — dernier rapport de supervision.
5. `docs/ROADMAP.md`, `docs/PROGRESS.md` — périmètre et avancement.

## Situation au 2026-12-16

- Phases 0 et 1 validées ; CI verte sur `a006ca5`.
- Aucune branche de travail active (hors `automation/composer-lock`, historique,
  conservée), aucune pull request ouverte.
- Aucune préproduction déployée ; le VPS n'est pas accessible depuis les
  environnements de l'agent (voir T-002).
- Nom du produit : **NABA RESTO** (décision du 2026-12-16) ; le code dit encore
  « RestoGest » jusqu'à la tâche T-007. Le dépôt reste `warrzy/restogest`.
- Feuille de route P0-P9 adoptée (docs/ROADMAP.md).
- Supervision planifiée toutes les 6 heures (tâche planifiée « Supervision NABA RESTO »).

## Contrôle d'une exécution de supervision

```bash
git fetch origin '+refs/heads/*:refs/remotes/origin/*'
git log --oneline -10 origin/main
gh api repos/warrzy/restogest/pulls --jq 'length'
./scripts/ci-status.sh origin/main
```
