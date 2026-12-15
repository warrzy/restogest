import type { Page } from '@playwright/test';
import { expect, test } from '@playwright/test';

import { demoAccount, expectNoHorizontalOverflow, login, trackErrors } from './support';

test('15 · navigation sur ordinateur, tablette et mobile', async ({ page }) => {
    const errors = trackErrors(page);
    const account = demoAccount('multi');
    await login(page, account.email, account.password);
    const isDesktop = (page.viewportSize()?.width ?? 0) >= 1024;
    // Organisation de départ fixée dans la session (le compte est partagé par les 3 projets).
    await page.request.get('/app');
    await switchOrganization(page, 'Groupe Saveurs', isDesktop);

    for (const path of ['/app', '/app/etablissements', '/app/collaborateurs', '/app/roles', '/app/profil']) {
        await page.goto(path);
        await expectNoHorizontalOverflow(page);
    }

    await page.goto('/app');
    if (isDesktop) {
        await expect(page.getByTestId('sidebar')).toBeVisible();
        await page.getByTestId('toggle-sidebar').click();
        await expect(page.getByTestId('sidebar')).toHaveAttribute('data-collapsed', 'true');
        await page.reload();
        await expect(page.getByTestId('sidebar')).toHaveAttribute('data-collapsed', 'true');
        await page.getByTestId('toggle-sidebar').click();
        await page.getByTestId('sidebar').getByTestId('nav-establishments').click();
    } else {
        await expect(page.getByTestId('sidebar')).toBeHidden();
        const box = await page.getByTestId('open-menu').boundingBox();
        expect(box?.height ?? 0).toBeGreaterThanOrEqual(40);
        await page.getByTestId('open-menu').click();
        const drawer = page.getByRole('dialog');
        await expect(drawer).toBeVisible();
        await expect(drawer.getByTestId('nav-pos')).toHaveAttribute('aria-disabled', 'true');
        await drawer.getByTestId('nav-establishments').click();
        await expect(drawer).toBeHidden();
    }
    await expect(page).toHaveURL(/\/app\/etablissements$/);
    // Responsable sur 2 sites dans Groupe Saveurs.
    await expect(page.getByTestId('establishment-list').locator('li')).toHaveCount(2);

    // Changement d'organisation : serveur chez Le Baobab, permissions réduites.
    await switchOrganization(page, 'Le Baobab', isDesktop);
    await expect(page.getByTestId('dashboard-organization')).toHaveText('Le Baobab');
    await expect(page.getByTestId('establishment-switcher')).toContainText('Le Baobab Zogona');
    expect((await page.goto('/app/collaborateurs'))?.status()).toBe(403);
    expect(errors).toEqual([]);
});

async function switchOrganization(page: Page, name: string, isDesktop: boolean): Promise<void> {
    await page.goto('/app');
    if (!isDesktop) {
        await page.getByTestId('open-menu').click();
    }
    await page.getByTestId('organization-switcher').filter({ visible: true }).first().click();
    await page.getByRole('menuitem', { name }).click();
    await expect(page.getByTestId('dashboard-organization')).toHaveText(name);
}
