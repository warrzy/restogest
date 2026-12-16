# Passation

Point d'entrée pour tout agent qui reprend le projet (agent principal ou
automatisation de supervision).

## Ordre de lecture

1. `CLAUDE.md` — règles permanentes.
2. `docs/SESSION_STATE.md` — état technique détaillé et commandes de reprise.
3. `docs/ROADMAP.md`, `docs/PROGRESS.md` — périmètre, priorités et avancement.

## Organisation

Un seul agent de développement (conversation principale). La supervision
planifiée a été abandonnée le 2026-12-16 : plus de verrous documentaires ni
de statut d'agent. Seule protection conservée : les déploiements de
préproduction sont sérialisés (voir `docs/DEPLOYMENT.md`).
