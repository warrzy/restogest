import { expect, test } from '@playwright/test';

import {
    completeOnboarding,
    demoAccount,
    expectNoHorizontalOverflow,
    login,
    loginPlatformAdmin,
    register,
    trackErrors,
} from './support';

// Le compte administrateur est partagé : parcours exécutés en série (2FA activée une seule fois).
test.describe.configure({ mode: 'serial' });

let secret: string | undefined;

test('P3-01 · 2FA obligatoire, tableau de bord réel, recherche et état technique', async ({ page }) => {
    const errors = trackErrors(page);
    secret = await loginPlatformAdmin(page);

    await expect(page.getByTestId('page-title')).toHaveText('Tableau de bord');
    // D'autres parcours créent des organisations en parallèle : au moins les deux de démonstration.
    const organizations = Number((await page.getByTestId('kpi-organizations').locator('p').nth(1).innerText()).trim());
    expect(organizations).toBeGreaterThanOrEqual(2);
    await expect(page.getByTestId('system-status')).toContainText('Opérationnel');
    await expect(page.getByTestId('revenue-empty')).toBeVisible();

    // Graphique interactif : navigation clavier.
    await page.getByTestId('signup-chart').focus();
    await page.keyboard.press('ArrowLeft');
    await expect(page.getByTestId('chart-tooltip')).toBeVisible();

    // Filtre de période.
    await page.getByTestId('period-filter').getByRole('button', { name: '7 jours' }).click();
    await expect(page).toHaveURL(/periode=7/);

    // Recherche globale.
    await page.getByTestId('admin-search-trigger').click();
    await page.getByTestId('admin-search-input').fill('Baobab');
    await page.getByTestId('admin-search-result').first().click();
    await expect(page.getByTestId('page-title')).toHaveText('Le Baobab');
    await expectNoHorizontalOverflow(page);
    expect(errors).toEqual([]);
});

test("P3-02 · suspension et réactivation d'une entreprise, effet sur le restaurateur", async ({ page, browser }) => {
    // Organisation dédiée au test (créée par le parcours d'inscription réel) : aucune
    // interférence avec les comptes de démonstration utilisés par d'autres parcours.
    const ownerContext = await browser.newContext();
    const owner = await ownerContext.newPage();
    const name = `Maquis Suspension ${Date.now()}`;
    await register(owner, 'Ali');
    await completeOnboarding(owner, name, `${name} Centre`);

    await loginPlatformAdmin(page, secret);
    await page.goto(`/super-admin/entreprises?q=${encodeURIComponent(name)}`);
    await page.getByRole('link', { name }).first().click();
    await page.getByTestId('suspend-organization-trigger').click();
    await page.getByTestId('suspend-organization').locator('textarea').fill('Contrôle de démonstration');
    await page.getByTestId('suspend-organization').getByRole('button', { name: 'Suspendre' }).click();
    await expect(page.getByTestId('flash-success')).toContainText('suspendue');

    await owner.goto('/app');
    await expect(owner).toHaveURL(/\/organisation-suspendue$/);
    await expect(owner.getByTestId('suspended-organizations')).toContainText(name);

    await page.getByTestId('reactivate-organization').click();
    await expect(page.getByTestId('flash-success')).toContainText('réactivée');
    await owner.goto('/app');
    await expect(owner).toHaveURL(/\/app$/);
    await ownerContext.close();
});

test('P3-03 · offre versionnée et tarif repris sur le site public', async ({ page }) => {
    await loginPlatformAdmin(page, secret);
    await page.goto('/super-admin/offres');
    await page
        .getByTestId('plans')
        .locator('article', { hasText: 'Essentiel' })
        .getByRole('link', { name: 'Modifier' })
        .click();
    await page.locator('#price_monthly').fill('15000');
    await page.getByTestId('plan-submit').click();
    await expect(page.getByTestId('flash-success')).toContainText('version 2');
    await expect(
        page.getByTestId('plans').locator('article', { hasText: 'Essentiel' }).getByTestId('plan-price'),
    ).toContainText('15 000 F CFA');

    await page.goto('/');
    await expect(page.getByTestId('pricing')).toContainText('15 000 F CFA');
});

test("P3-04 · CMS : brouillon, aperçu, publication et répercussion sur la page d'accueil", async ({ page }) => {
    await loginPlatformAdmin(page, secret);
    await page.goto('/super-admin/site/accueil');
    await page.locator('#cta_title').fill("Ouvrez votre restaurant sur NABA RESTO dès aujourd'hui.");
    await page
        .locator('form', { has: page.locator('#cta_title') })
        .getByRole('button', { name: 'Enregistrer le brouillon' })
        .click();
    await expect(page.getByTestId('flash-success')).toContainText('Brouillon');

    await page.goto('/');
    await expect(page.locator('#cta-title')).not.toContainText("dès aujourd'hui");

    await page.goto('/super-admin/site/apercu');
    await expect(page.getByTestId('preview-banner')).toBeVisible();
    await expect(page.locator('#cta-title')).toContainText("dès aujourd'hui");

    await page.goto('/super-admin/site/accueil');
    await page.getByTestId('site-publish').click();
    await expect(page.getByTestId('flash-success')).toContainText('publié');
    await page.goto('/');
    await expect(page.locator('#cta-title')).toContainText("dès aujourd'hui");
});

test('P3-05 · SMTP en sandbox : envoi simulé journalisé, mot de passe jamais réaffiché', async ({ page }) => {
    await loginPlatformAdmin(page, secret);
    await page.goto('/super-admin/emails');
    await page.locator('#username').fill('contact@restogestpro.com');
    await page.locator('#password').fill('secret-de-test-e2e');
    await page.locator('#from_address').fill('contact@restogestpro.com');
    await page.getByTestId('smtp-save').click();
    await expect(page.getByTestId('flash-success')).toContainText('chiffré');
    await expect(page.locator('#password')).toHaveValue('');
    await expect(page.locator('body')).not.toContainText('secret-de-test-e2e');

    await page.getByTestId('smtp-test-send').locator('#to').fill('test@restogest.test');
    await page.getByTestId('smtp-test-send').getByRole('button').click();
    await expect(page.getByTestId('flash-success')).toContainText('simulé');
    await expect(page.getByTestId('mail-logs')).toContainText('test@restogest.test');
});

test("P3-06 · un propriétaire et un caissier n'accèdent pas au super admin", async ({ page }) => {
    const owner = demoAccount('proprietaire');
    await login(page, owner.email, owner.password);
    const response = await page.goto('/super-admin');
    expect(response?.status()).toBe(403);

    await page.context().clearCookies();
    const cashier = demoAccount('caissier.koulouba');
    await login(page, cashier.email, cashier.password);
    expect((await page.goto('/super-admin/entreprises'))?.status()).toBe(403);
});
