import { expect, test } from '@playwright/test';

import { completeOnboarding, expectNoHorizontalOverflow, register, trackErrors } from './support';

test('P4-01 · catalogue : catégorie, taxe, suppléments, produit à variantes', async ({ page }) => {
    const errors = trackErrors(page);
    await register(page, 'Mariam');
    await completeOnboarding(page, `Maquis Catalogue ${Date.now()}`, 'Maquis Catalogue Centre');

    await page.goto('/app/catalogue');
    await expect(page.getByText('Votre carte est vide')).toBeVisible();
    await page.getByRole('link', { name: 'Créer mes catégories' }).click();

    await page.locator('#category_name').fill('Grillades');
    await page.getByTestId('category-submit').click();
    await expect(page.getByTestId('categories')).toContainText('Grillades');

    await page.getByTestId('tab-taxes').click();
    await page.locator('#tax_name').fill('TVA restauration');
    await page.locator('#tax_rate').fill('18');
    await page.getByTestId('tax-submit').click();
    await expect(page.getByTestId('tax-rates')).toContainText('18 %');

    await page.getByTestId('tab-supplements').click();
    await page.getByTestId('group-new').click();
    await page.locator('#group_name').fill('Accompagnement');
    await page.getByLabel('Option 1', { exact: true }).fill('Alloco');
    await page.getByLabel("Supplément de l'option 1").fill('500');
    await page.getByTestId('group-submit').click();
    await expect(page.getByTestId('option-groups')).toContainText('Alloco');

    await page.goto('/app/catalogue/produits/nouveau');
    await page.locator('#name').fill('Poulet braisé');
    await page.locator('#price').fill('3500');
    await page.getByTestId('variant-add').click();
    await page.getByLabel('Nom de la variante 1').fill('Entier');
    await page.getByLabel('Prix de la variante 1').fill('6000');
    await page.getByLabel(/Accompagnement/).check();
    await page.getByTestId('product-submit').click();

    await expect(page).toHaveURL(/\/app\/catalogue$/);
    await expect(page.getByTestId('products')).toContainText('Poulet braisé');
    await expect(page.getByTestId('products')).toContainText('3 500 F CFA');
    await expect(page.getByTestId('products')).toContainText('1 variante(s)');
    await page.setViewportSize({ width: 390, height: 844 });
    await page.reload();
    await expect(page.getByTestId('products')).toContainText('Poulet braisé');
    await expectNoHorizontalOverflow(page);
    expect(errors).toEqual([]);
});
