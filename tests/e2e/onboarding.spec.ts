import { expect, test } from '@playwright/test';

import {
    completeOnboarding,
    fillEstablishmentStep,
    fillOrganizationStep,
    login,
    logout,
    register,
    trackErrors,
} from './support';

test('01-04 · inscription complète, organisation, premier établissement, déconnexion et reconnexion', async ({
    page,
}) => {
    const errors = trackErrors(page);
    const account = await register(page, 'Aminata');
    await completeOnboarding(page, 'Saveurs E2E', 'Saveurs Ouaga 2000');

    await expect(page.getByTestId('flash-success')).toContainText('Votre organisation est prête');
    await expect(page.getByTestId('dashboard-organization')).toHaveText('Saveurs E2E');
    await expect(page.getByTestId('current-establishment-name')).toHaveText('Saveurs Ouaga 2000');
    await expect(page.getByTestId('establishment-switcher')).toContainText('Saveurs Ouaga 2000');

    // Persistance : rechargement de la page.
    await page.reload();
    await expect(page.getByTestId('dashboard-organization')).toHaveText('Saveurs E2E');

    await logout(page);
    await page.goto('/app');
    await expect(page).toHaveURL(/\/connexion$/);

    await login(page, account.email, account.password);
    await expect(page.getByTestId('dashboard-organization')).toHaveText('Saveurs E2E');
    expect(errors).toEqual([]);
});

test('12 · reprise d’un onboarding interrompu', async ({ page }) => {
    const account = await register(page, 'Issa');
    await fillOrganizationStep(page, 'Maquis Repris');
    await fillEstablishmentStep(page, 'Maquis Repris Centre');

    // Interruption : déconnexion en plein parcours.
    await page.context().clearCookies();
    await login(page, account.email, account.password).catch(() => undefined);
    await expect(page).toHaveURL(/\/onboarding/);
    await expect(page.getByTestId('page-title')).toHaveText('Configurons votre restaurant');
    await expect(page.getByText('Étape 4 sur 5')).toBeVisible();

    // Les données saisies sont conservées et modifiables.
    await page.goto('/onboarding?etape=2');
    await expect(page.locator('#name')).toHaveValue('Maquis Repris');
    await page.goto('/onboarding?etape=4');
    await page.getByTestId('step-next').click();
    await expect(page.getByTestId('onboarding-summary')).toContainText('Maquis Repris Centre');

    // Double clic sur la validation : une seule organisation créée.
    await page.getByTestId('onboarding-complete').dblclick();
    await expect(page).toHaveURL(/\/app$/);
    await expect(page.getByTestId('dashboard-organization')).toHaveText('Maquis Repris');
    await page.getByTestId('organization-switcher').first().click();
    await expect(page.getByRole('menuitem', { name: 'Maquis Repris' })).toHaveCount(1);
});
