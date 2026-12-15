import { expect, test } from '@playwright/test';

import {
    completeOnboarding,
    login,
    logout,
    register,
    relative,
    trackErrors,
    uniqueEmail,
    waitForMail,
} from './support';

test('07-10 · invitation, acceptation, modification du rôle et désactivation', async ({ page, request }) => {
    const errors = trackErrors(page);
    const owner = await register(page, 'Propriétaire');

    // L'invitation exige une adresse confirmée : lien reçu dans la boîte de développement.
    const verify = await waitForMail(request, owner.email, /Confirmez votre adresse/);
    await completeOnboarding(page, 'Équipe E2E', 'Site Principal');
    await page.goto(relative(verify.find((l) => l.includes('/email/verification/'))!));
    await expect(page.getByTestId('flash-success')).toContainText('adresse e-mail est confirmée');

    // 07 · Invitation d'un collaborateur (caissier sur le site principal).
    const invitee = uniqueEmail('caissier');
    await page.getByTestId('nav-members').first().click();
    await page.getByTestId('invite-open').click();
    await page.locator('#email').fill(invitee);
    await page.getByTestId('role-cashier').check();
    await page.getByTestId('establishment-option-Site Principal').check();
    await page.getByTestId('invite-submit').click();
    await expect(page.getByTestId('flash-success')).toContainText(invitee);
    await expect(page.getByTestId(`invitation-${invitee}`)).toContainText('Caissier');

    // 08 · Acceptation : création de compte depuis le lien reçu.
    const links = await waitForMail(request, invitee, /Invitation à rejoindre Équipe E2E/);
    await logout(page);
    await page.goto(relative(links.find((l) => l.includes('/invitations/'))!));
    await expect(page.getByTestId('invitation-summary')).toContainText('Équipe E2E');
    await page.getByTestId('invitation-register').click();
    await expect(page.locator('#email')).toHaveValue(invitee);
    await page.locator('#first_name').fill('Moussa');
    await page.locator('#last_name').fill('Zongo');
    await page.locator('#phone').fill('70 00 00 01');
    await page.locator('#password').fill('MotDePasse2026');
    await page.locator('#password_confirmation').fill('MotDePasse2026');
    await page.getByTestId('register-submit').click();
    await page.getByTestId('invitation-accept').click();
    await expect(page.getByTestId('dashboard-organization')).toHaveText('Équipe E2E');
    // Le caissier n'a pas accès à l'administration de l'équipe.
    await expect(page.getByTestId('nav-members')).toHaveCount(0);
    expect((await page.goto('/app/collaborateurs'))?.status()).toBe(403);
    await page.goto('/app');
    await logout(page);

    // 09 · Modification du rôle par le propriétaire.
    await login(page, owner.email, owner.password);
    await page.goto('/app/collaborateurs');
    await page.getByTestId(`member-edit-${invitee}`).click();
    await page.getByTestId('role-waiter').check();
    await page.getByTestId('member-save').click();
    await expect(page.getByTestId(`member-role-${invitee}`)).toHaveText('Serveur');

    // 10 · Désactivation avec confirmation ; le collaborateur perd l'accès.
    await page.getByTestId(`member-deactivate-${invitee}`).click();
    await page.getByTestId('confirm-action').click();
    await expect(page.getByTestId(`member-${invitee}`)).toHaveAttribute('data-active', 'false');
    await logout(page);

    await login(page, invitee, 'MotDePasse2026').catch(() => undefined);
    await expect(page).toHaveURL(/\/onboarding/);
    expect((await page.goto('/app/etablissements'))?.url()).toContain('/onboarding');
    expect(errors).toEqual([]);
});
