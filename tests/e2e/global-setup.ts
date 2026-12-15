import { execFileSync } from 'node:child_process';

import { e2eEnv } from '../../playwright.config';

/**
 * Réinitialise la base E2E dédiée et charge les données de démonstration.
 * Garde-fou : refuse toute base dont le nom ne se termine pas par « _test ».
 */
export default function globalSetup(): void {
    const database = e2eEnv.DB_DATABASE ?? '';
    if (!database.endsWith('_test')) {
        throw new Error(`Base E2E refusée : ${database} (suffixe _test obligatoire).`);
    }
    const env = { ...process.env, ...e2eEnv, APP_ENV: 'local' };
    execFileSync('php', ['artisan', 'migrate:fresh', '--force', '--no-interaction'], { env, stdio: 'inherit' });
    execFileSync('php', ['artisan', 'db:seed', '--class=DemoSeeder', '--force', '--no-interaction'], {
        env,
        stdio: 'ignore',
    });
}
