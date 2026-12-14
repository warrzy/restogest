// Sélection et vérification du navigateur Chromium utilisé par Playwright.
//
// Ordre de priorité :
//   1. PLAYWRIGHT_CHROMIUM_EXECUTABLE (si défini) ;
//   2. navigateur fourni par Playwright (version attendue par @playwright/test) ;
//   3. Chrome/Chromium système.
//
// Usage :
//   node scripts/browser.mjs          → vrai test de lancement, code 0 si un navigateur fonctionne
//   import { resolveChromiumExecutable } from './scripts/browser.mjs'
import { chromium } from '@playwright/test';
import { existsSync } from 'node:fs';
import { pathToFileURL } from 'node:url';

const SYSTEM_CANDIDATES = [
    '/usr/bin/google-chrome',
    '/usr/bin/google-chrome-stable',
    '/usr/bin/chromium',
    '/usr/bin/chromium-browser',
    '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
];

/** Chemin du navigateur attendu par la version installée de Playwright. */
export function expectedBundledExecutable() {
    try {
        return chromium.executablePath();
    } catch {
        return undefined;
    }
}

/**
 * Renvoie le chemin à passer en `executablePath`, ou undefined pour utiliser
 * le navigateur fourni par Playwright.
 */
export function resolveChromiumExecutable() {
    const fromEnv = process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE;
    if (fromEnv) {
        return fromEnv;
    }
    const bundled = expectedBundledExecutable();
    if (bundled && existsSync(bundled)) {
        return undefined;
    }

    return SYSTEM_CANDIDATES.find((candidate) => existsSync(candidate));
}

async function tryLaunch(label, executablePath) {
    try {
        const browser = await chromium.launch(executablePath ? { executablePath } : {});
        const page = await browser.newPage();
        await page.setContent('<p id="ok">ok</p>');
        const text = await page.textContent('#ok');
        const version = browser.version();
        await browser.close();
        if (text !== 'ok') {
            throw new Error('rendu de page incorrect');
        }
        console.log(`  ✔ ${label} : lancement réussi (Chromium ${version})`);

        return true;
    } catch (error) {
        console.log(`  ✘ ${label} : ${String(error.message).split('\n')[0]}`);

        return false;
    }
}

async function main() {
    const expected = expectedBundledExecutable();
    console.log(`  · Navigateur attendu par Playwright : ${expected ?? 'inconnu'}`);
    console.log(`  · Présent : ${expected && existsSync(expected) ? 'oui' : 'non'}`);
    const fromEnv = process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE;
    console.log(`  · PLAYWRIGHT_CHROMIUM_EXECUTABLE : ${fromEnv ?? '(non défini)'}`);
    const system = SYSTEM_CANDIDATES.find((candidate) => existsSync(candidate));
    console.log(`  · Navigateur système : ${system ?? 'aucun'}`);

    const selected = resolveChromiumExecutable();
    const label = selected ? `navigateur retenu ${selected}` : 'navigateur Playwright';
    const ok = await tryLaunch(label, selected);
    if (!ok) {
        console.log('  → Installer le navigateur : npx playwright install chromium');
        process.exitCode = 1;
    }
}

if (import.meta.url === pathToFileURL(process.argv[1] ?? '').href) {
    await main();
}
