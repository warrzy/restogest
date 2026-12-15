import { defineConfig, devices } from '@playwright/test';

import { resolveChromiumExecutable } from './scripts/browser.mjs';

/**
 * Tests navigateur de bout en bout, sur une base DÉDIÉE (restogest_e2e_test),
 * réinitialisée et alimentée par tests/e2e/global-setup.ts.
 *
 * - E2E_BASE_URL : URL du serveur de test (défaut http://127.0.0.1:8001).
 *   Playwright démarre `php artisan serve` avec l'environnement ci-dessous ;
 *   un serveur existant n'est réutilisé que si E2E_REUSE_SERVER=1.
 * - Navigateur : PLAYWRIGHT_CHROMIUM_EXECUTABLE, sinon le navigateur Playwright,
 *   sinon Chrome/Chromium système (scripts/browser.mjs, vérifié par make doctor).
 */
const baseURL = process.env.E2E_BASE_URL ?? 'http://127.0.0.1:8001';
const { hostname, port } = new URL(baseURL);
const executablePath = resolveChromiumExecutable();
const launchOptions = executablePath ? { executablePath } : {};

export const e2eEnv: Record<string, string> = {
    APP_ENV: 'local',
    APP_URL: baseURL,
    DB_DATABASE: process.env.E2E_DB_DATABASE ?? 'restogest_e2e_test',
    QUEUE_CONNECTION: 'sync',
    MAIL_MAILER: 'devbox',
    CACHE_STORE: 'array',
    SESSION_DRIVER: 'file',
    RESTOGEST_AUTH_RATE_LIMIT: '1000',
    DEMO_CREDENTIALS_FILE: 'demo-credentials-e2e.json',
    PHP_CLI_SERVER_WORKERS: '4',
};

export default defineConfig({
    testDir: './tests/e2e',
    globalSetup: './tests/e2e/global-setup.ts',
    fullyParallel: true,
    workers: process.env.CI ? 2 : 2,
    forbidOnly: !!process.env.CI,
    retries: process.env.CI ? 1 : 0,
    timeout: 60_000,
    expect: { timeout: 10_000 },
    reporter: process.env.CI ? [['github'], ['html', { open: 'never' }]] : [['list']],
    use: {
        baseURL,
        locale: 'fr-FR',
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
    },
    projects: [
        { name: 'desktop', use: { ...devices['Desktop Chrome'], launchOptions } },
        {
            name: 'tablet',
            testMatch: /(home|responsive)\.spec\.ts/,
            use: { ...devices['Galaxy Tab S9'], launchOptions },
        },
        { name: 'mobile', testMatch: /(home|responsive)\.spec\.ts/, use: { ...devices['Pixel 7'], launchOptions } },
    ],
    webServer: {
        // Serveur PHP intégré lancé directement (routeur de Laravel) : ses workers
        // appartiennent au même groupe de processus et s'arrêtent avec lui.
        command: `php -S ${hostname}:${port || '80'} ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php`,
        cwd: 'public',
        url: `${baseURL}/up`,
        reuseExistingServer: process.env.E2E_REUSE_SERVER === '1',
        timeout: 60_000,
        env: { ...(process.env as Record<string, string>), ...e2eEnv },
    },
});
