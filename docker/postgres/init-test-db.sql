-- Exécuté une seule fois à la création du volume PostgreSQL.
-- Base dédiée aux tests automatisés (réinitialisée par les tests).
CREATE DATABASE restogest_test OWNER restogest ENCODING 'UTF8' TEMPLATE template0;
