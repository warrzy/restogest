import { expect, test } from '@playwright/test';

import { demoAccount, login, logout, register, relative, trackErrors, waitForMail } from './support';

test('11 · refus d’accès à une organisation étrangère', async ({ page }) => {
    const baobab = demoAccount('proprietaire.baobab');
    const saveurs = demoAccount('proprietaire');

    await login(page, baobab.email, baobab.password);
    await page.goto('/app/etablissements');
    const foreignHref = await page.getByTestId('establishment-list').locator('a').first().getAttribute('href');
    expect(foreignHref).toMatch(/^\/app\/etablissements\/[0-9a-z]{26}$/);
    await logout(page);

    await login(page, saveurs.email, saveurs.password);
    const response = await page.goto(foreignHref!);
    expect(response?.status()).toBe(404);
    await expect(page.getByTestId('error-page')).toContainText('Page introuvable');

    await page.goto('/app/etablissements');
    await expect(page.getByTestId('establishment-list')).not.toContainText('Baobab');
    await page.getByTestId('organization-switcher').first().click();
    await expect(page.getByRole('menuitem', { name: 'Le Baobab' })).toHaveCount(0);
});

test('11 bis · un responsable ne voit que ses établissements', async ({ page }) => {
    const manager = demoAccount('gerant.ouaga');
    await login(page, manager.email, manager.password);
    await page.goto('/app/etablissements');
    await expect(page.getByTestId('establishment-list').locator('li')).toHaveCount(1);
    await expect(page.getByTestId('establishment-list')).toContainText('Saveurs Ouaga 2000');
    await expect(page.getByTestId('establishment-create')).toHaveCount(0);
});

test('13 · modification du profil', async ({ page }) => {
    const errors = trackErrors(page);
    const account = demoAccount('comptable');
    await login(page, account.email, account.password);
    await page.getByTestId('user-menu').click();
    await page.getByTestId('menu-profile').click();
    await page.locator('#first_name').fill('Salifou');
    await page.getByTestId('profile-save').click();
    await expect(page.getByTestId('flash-success')).toContainText('Profil mis à jour');
    await page.reload();
    await expect(page.locator('#first_name')).toHaveValue('Salifou');
    await page.getByTestId('user-menu').click();
    await expect(page.getByRole('menu')).toContainText('Salifou Compaoré');
    expect(errors).toEqual([]);
});

test('14 · réinitialisation du mot de passe', async ({ page, request }) => {
    const account = await register(page, 'Oubli');
    await page.context().clearCookies();

    await page.goto('/connexion');
    await page.getByText('Mot de passe oublié ?').click();
    await expect(page.getByTestId('page-title')).toHaveText('Mot de passe oublié');
    await page.locator('#email').fill(account.email);
    await page.getByTestId('forgot-submit').click();
    await expect(page.getByTestId('status')).toContainText('lien de réinitialisation');

    const links = await waitForMail(request, account.email, /Réinitialisation de votre mot de passe/);
    await page.goto(relative(links.find((l) => l.includes('/mot-de-passe/reinitialisation/'))!));
    await page.locator('#password').fill('NouveauSecret2027');
    await page.locator('#password_confirmation').fill('NouveauSecret2027');
    await page.getByTestId('reset-submit').click();
    await expect(page).toHaveURL(/\/connexion$/);
    await expect(page.getByTestId('status')).toContainText('réinitialisé');

    await page.locator('#email').fill(account.email);
    await page.locator('#password').fill(account.password);
    await page.getByTestId('login-submit').click();
    await expect(page.getByText('Adresse e-mail ou mot de passe incorrect.')).toBeVisible();

    await page.locator('#password').fill('NouveauSecret2027');
    await page.getByTestId('login-submit').click();
    await expect(page).toHaveURL(/\/onboarding/);
});
