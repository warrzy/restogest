import type { APIRequestContext, ConsoleMessage, Page } from '@playwright/test';
import { expect } from '@playwright/test';
import { readFileSync } from 'node:fs';
import { join } from 'node:path';

export interface DemoAccount {
    email: string;
    password: string;
    name: string;
    roles: string[];
}

/** Accès générés par DemoSeeder lors du global-setup (fichier non versionné). */
export function demoAccount(prefix: string): DemoAccount {
    const file = join(process.cwd(), 'storage/app/private/demo-credentials-e2e.json');
    const accounts = JSON.parse(readFileSync(file, 'utf8')) as DemoAccount[];
    const account = accounts.find((a) => a.email === `${prefix}@restogest.test`);
    if (!account) {
        throw new Error(`Compte de démonstration introuvable : ${prefix}`);
    }
    return account;
}

export function uniqueEmail(prefix: string): string {
    return `${prefix}.${Date.now()}.${Math.floor(Math.random() * 1e6)}@restogest.test`;
}

/** Collecte les erreurs JavaScript et les erreurs console de la page. */
export function trackErrors(page: Page): string[] {
    const errors: string[] = [];
    page.on('console', (message: ConsoleMessage) => {
        // Les 4xx attendues (ex. 404 d'isolation) produisent un message console du navigateur.
        if (message.type() === 'error' && !/status of 4\d\d/.test(message.text())) {
            errors.push(message.text());
        }
    });
    page.on('pageerror', (error) => errors.push(error.message));
    return errors;
}

export async function login(page: Page, email: string, password: string): Promise<void> {
    await page.goto('/connexion');
    await page.locator('#email').fill(email);
    await page.locator('#password').fill(password);
    await page.getByTestId('login-submit').click();
    await expect(page).toHaveURL(/\/app/);
}

export async function logout(page: Page): Promise<void> {
    await page.getByTestId('user-menu').click();
    await page.getByTestId('menu-logout').click();
    await expect(page).toHaveURL(/\/connexion$/);
}

/** Attend un e-mail dans la boîte de développement et renvoie ses liens. */
export async function waitForMail(request: APIRequestContext, to: string, subject: RegExp): Promise<string[]> {
    for (let attempt = 0; attempt < 20; attempt++) {
        const response = await request.get(`/_dev/mailbox?to=${encodeURIComponent(to)}`);
        const { messages } = (await response.json()) as { messages: { subject: string; links: string[] }[] };
        const found = messages.find((m) => subject.test(m.subject));
        if (found) {
            return found.links;
        }
        await new Promise((resolve) => setTimeout(resolve, 250));
    }
    throw new Error(`Aucun e-mail « ${subject} » reçu pour ${to}`);
}

/** Chemin relatif (l'URL absolue de l'e-mail pointe sur APP_URL). */
export function relative(url: string): string {
    const parsed = new URL(url);
    return parsed.pathname + parsed.search;
}

export interface NewAccount {
    email: string;
    password: string;
}

/** Étape 1 : création du compte. */
export async function register(page: Page, firstName = 'Awa', email = uniqueEmail('inscrit')): Promise<NewAccount> {
    const password = 'MotDePasse2026';
    await page.goto('/inscription');
    await page.locator('#first_name').fill(firstName);
    await page.locator('#last_name').fill('Ouédraogo');
    await page.locator('#email').fill(email);
    await page.locator('#phone').fill('70 12 34 56');
    await page.locator('#password').fill(password);
    await page.locator('#password_confirmation').fill(password);
    await page.getByTestId('register-submit').click();
    await expect(page).toHaveURL(/\/onboarding/);
    return { email, password };
}

export async function fillOrganizationStep(page: Page, name: string): Promise<void> {
    await page.locator('#name').fill(name);
    await page.locator('#city').fill('Ouagadougou');
    await page.locator('#address').fill('Avenue Kwame Nkrumah');
    await page.locator('#phone').fill('25 30 00 00');
    await page.locator('#email').fill('contact@restogest.test');
    await page.getByTestId('step-next').click();
    await expect(page.getByTestId('page-title')).toBeVisible();
    await expect(page).toHaveURL(/etape=3/);
}

export async function fillEstablishmentStep(page: Page, name: string): Promise<void> {
    await page.locator('#est_name').fill(name);
    await page.locator('#type').selectOption('maquis');
    await page.getByTestId('step-next').click();
    await expect(page).toHaveURL(/etape=4/);
}

/** Étapes 2 à 5 ; renvoie sur le tableau de bord. */
export async function completeOnboarding(page: Page, organization: string, establishment: string): Promise<void> {
    await fillOrganizationStep(page, organization);
    await fillEstablishmentStep(page, establishment);
    await page.getByText('Vente à emporter').click();
    await page.getByTestId('step-next').click();
    await expect(page).toHaveURL(/etape=5/);
    await expect(page.getByTestId('onboarding-summary')).toContainText(organization);
    await page.getByTestId('onboarding-complete').click();
    await expect(page).toHaveURL(/\/app$/);
}

/** Aucun débordement horizontal. */
export async function expectNoHorizontalOverflow(page: Page): Promise<void> {
    const overflow = await page.evaluate(
        () => document.documentElement.scrollWidth - document.documentElement.clientWidth,
    );
    expect(overflow).toBeLessThanOrEqual(0);
}
