import { defineConfig, devices } from '@playwright/test';

import { resolveChromiumExecutable } from './scripts/browser.mjs';

/**
 * Tests navigateur de bout en bout.
 *
 * - E2E_BASE_URL : URL d'une application déjà démarrée (défaut http://127.0.0.1:8000).
 *   Si aucune application ne répond, Playwright démarre `php artisan serve`.
 * - Navigateur : PLAYWRIGHT_CHROMIUM_EXECUTABLE, sinon le navigateur Playwright,
 *   sinon Chrome/Chromium système (scripts/browser.mjs, vérifié par make doctor).
 */
const baseURL = process.env.E2E_BASE_URL ?? 'http://127.0.0.1:8000';
const { hostname, port } = new URL(baseURL);
const executablePath = resolveChromiumExecutable();
const launchOptions = executablePath ? { executablePath } : {};

export default defineConfig({
    testDir: './tests/e2e',
    fullyParallel: true,
    forbidOnly: !!process.env.CI,
    retries: process.env.CI ? 1 : 0,
    reporter: process.env.CI ? [['github'], ['html', { open: 'never' }]] : [['list']],
    use: {
        baseURL,
        locale: 'fr-FR',
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
    },
    projects: [
        { name: 'desktop', use: { ...devices['Desktop Chrome'], launchOptions } },
        { name: 'tablet', use: { ...devices['Galaxy Tab S9'], launchOptions } },
        { name: 'mobile', use: { ...devices['Pixel 7'], launchOptions } },
    ],
    webServer: {
        command: `php artisan serve --host=${hostname} --port=${port || '80'}`,
        url: `${baseURL}/up`,
        reuseExistingServer: true,
        timeout: 60_000,
    },
});
