import type { ConsoleMessage, Page } from '@playwright/test';
import { expect, test } from '@playwright/test';

/** Collecte les erreurs console et les exceptions non gérées de la page. */
function trackErrors(page: Page): string[] {
    const errors: string[] = [];
    page.on('console', (message: ConsoleMessage) => {
        if (message.type() === 'error') {
            errors.push(message.text());
        }
    });
    page.on('pageerror', (error) => errors.push(error.message));

    return errors;
}

test.describe("Page d'accueil", () => {
    test('se charge sans erreur et présente RestoGest', async ({ page }) => {
        const errors = trackErrors(page);
        const failedRequests: string[] = [];
        page.on('response', (response) => {
            if (response.status() >= 400) {
                failedRequests.push(`${response.status()} ${response.url()}`);
            }
        });

        const response = await page.goto('/');
        expect(response?.status()).toBe(200);

        await expect(page).toHaveTitle(/RestoGest/);
        await expect(page.locator('html')).toHaveAttribute('lang', 'fr');
        await expect(page.getByTestId('hero-title')).toContainText('simple et fiable');
        await expect(page.getByTestId('features').locator('li')).toHaveCount(4);

        // Vue/Inertia a bien monté l'application (attribut data-page consommé).
        await expect(page.locator('#app')).toHaveCount(1);

        // Pas de débordement horizontal, quelle que soit la taille d'écran.
        const overflow = await page.evaluate(
            () => document.documentElement.scrollWidth - document.documentElement.clientWidth,
        );
        expect(overflow).toBeLessThanOrEqual(0);

        // Rechargement : la page reste fonctionnelle.
        await page.reload();
        await expect(page.getByTestId('hero-title')).toBeVisible();

        expect(failedRequests).toEqual([]);
        expect(errors).toEqual([]);
    });

    test("mène à l'espace de gestion via une navigation Inertia", async ({ page }) => {
        const errors = trackErrors(page);
        await page.goto('/');

        const inertiaRequest = page.waitForRequest(
            (request) => request.url().endsWith('/app') && request.headers()['x-inertia'] === 'true',
        );
        await page.getByTestId('cta-primary').click();
        await inertiaRequest;

        await expect(page).toHaveURL(/\/app$/);
        await expect(page.getByTestId('page-title')).toHaveText('Tableau de bord');
        expect(errors).toEqual([]);
    });
});

test.describe('Espace de gestion', () => {
    test("affiche l'état des services et l'état vide", async ({ page }) => {
        const errors = trackErrors(page);
        await page.goto('/app');

        await expect(page.getByTestId('service-database')).toHaveAttribute('data-healthy', 'true');
        await expect(page.getByTestId('service-redis')).toHaveAttribute('data-healthy', 'true');
        await expect(page.getByTestId('empty-establishments')).toContainText('Aucun établissement');
        expect(errors).toEqual([]);
    });

    test('propose une navigation adaptée à la taille d’écran', async ({ page, isMobile }) => {
        await page.goto('/app');
        const viewport = page.viewportSize();
        const isDesktop = (viewport?.width ?? 0) >= 1024;

        if (isDesktop) {
            await expect(page.getByTestId('sidebar')).toBeVisible();
            await expect(page.getByTestId('open-menu')).toBeHidden();
            await expect(page.getByTestId('sidebar').getByTestId('nav-dashboard')).toHaveAttribute(
                'aria-current',
                'page',
            );
        } else {
            await expect(page.getByTestId('sidebar')).toBeHidden();
            await page.getByTestId('open-menu').click();
            const dialog = page.getByRole('dialog');
            await expect(dialog).toBeVisible();
            await expect(dialog.getByTestId('nav-pos')).toHaveAttribute('aria-disabled', 'true');
            await dialog.getByTestId('nav-dashboard').click();
            await expect(dialog).toBeHidden();
        }

        // Cibles tactiles : le bouton d'ouverture du menu fait au moins 40px.
        if (isMobile) {
            const box = await page.getByTestId('open-menu').boundingBox();
            expect(box?.height ?? 0).toBeGreaterThanOrEqual(40);
        }
    });
});

test('le point de santé répond', async ({ request }) => {
    const response = await request.get('/health');
    expect(response.status()).toBe(200);
    expect(await response.json()).toEqual({ status: 'ok', services: { database: 'ok', redis: 'ok' } });
});
