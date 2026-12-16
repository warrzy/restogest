import { expect, test } from '@playwright/test';

import { expectNoHorizontalOverflow, trackErrors } from './support';

test.describe("Page d'accueil", () => {
    test('se charge sans erreur et présente NABA RESTO', async ({ page }) => {
        const errors = trackErrors(page);
        const failed: string[] = [];
        page.on('response', (r) => r.status() >= 400 && failed.push(`${r.status()} ${r.url()}`));

        const response = await page.goto('/');
        expect(response?.status()).toBe(200);
        await expect(page).toHaveTitle(/NABA RESTO/);
        await expect(page.locator('html')).toHaveAttribute('lang', 'fr');
        await expect(page.getByTestId('hero-title')).toContainText('tout votre service');
        await expect(page.getByTestId('features').locator('li')).toHaveCount(10);
        await expect(page.getByTestId('ticket-total')).toHaveText('11 000 F');
        await expectNoHorizontalOverflow(page);
        await page.reload();
        await expect(page.getByTestId('hero-title')).toBeVisible();
        expect(failed).toEqual([]);
        expect(errors).toEqual([]);
    });

    test("l'appel à l'action mène à l'inscription", async ({ page }) => {
        await page.goto('/');
        await page.getByTestId('cta-primary').click();
        await expect(page).toHaveURL(/\/inscription$/);
    });

    test("l'espace de gestion exige une connexion", async ({ page }) => {
        await page.goto('/app');
        await expect(page).toHaveURL(/\/connexion$/);
        await expect(page.getByTestId('page-title')).toHaveText('Connexion');
    });

    test('affiche une page 404 en français', async ({ page }) => {
        const response = await page.goto('/page-inexistante');
        expect(response?.status()).toBe(404);
        await expect(page.getByTestId('error-page')).toContainText('Page introuvable');
    });
});

test('le point de santé répond', async ({ request }) => {
    const response = await request.get('/health');
    expect(response.status()).toBe(200);
    expect(await response.json()).toEqual({ status: 'ok', services: { database: 'ok', redis: 'ok' } });
});
