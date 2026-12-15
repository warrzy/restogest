import { expect, test } from '@playwright/test';

import { completeOnboarding, register, trackErrors } from './support';

test('05-06 · création d’un second établissement et changement d’établissement actif', async ({ page }) => {
    const errors = trackErrors(page);
    await register(page, 'Rasmané');
    await completeOnboarding(page, 'Groupe Multi-sites', 'Site Ouaga');

    await page.getByTestId('nav-establishments').first().click();
    await expect(page.getByTestId('establishment-list').locator('li')).toHaveCount(1);
    await page.getByTestId('establishment-create').click();
    await page.locator('#name').fill('Site Bobo');
    await page.locator('#type').selectOption('grill');
    await page.locator('#address').fill('Secteur 22');
    await page.locator('#city').fill('Bobo-Dioulasso');
    await page.getByTestId('establishment-save').click();
    await expect(page.getByTestId('flash-success')).toContainText('Site Bobo');
    await expect(page.getByTestId('page-title')).toHaveText('Site Bobo');

    // Horaires d'ouverture.
    await page.getByTestId('hours-edit').click();
    await page.getByTestId('hours-add-1').click();
    await page.getByTestId('hours-save').click();
    await expect(page.getByTestId('opening-hours')).toContainText('08:00–22:00');

    // Recherche dans la liste.
    await page.getByTestId('nav-establishments').first().click();
    await page.getByTestId('establishment-search').fill('bobo');
    await expect(page.getByTestId('establishment-list').locator('li')).toHaveCount(1);
    await page.getByTestId('establishment-search').fill('');
    await expect(page.getByTestId('establishment-list').locator('li')).toHaveCount(2);

    // Changement d'établissement actif depuis la barre supérieure, conservé entre les navigations.
    await page.getByTestId('establishment-switcher').click();
    await page.getByRole('menuitem', { name: 'Site Bobo' }).click();
    await expect(page.getByTestId('establishment-switcher')).toContainText('Site Bobo');
    await page.getByTestId('nav-dashboard').first().click();
    await expect(page.getByTestId('current-establishment-name')).toHaveText('Site Bobo');
    await page.reload();
    await expect(page.getByTestId('establishment-switcher')).toContainText('Site Bobo');
    expect(errors).toEqual([]);
});
