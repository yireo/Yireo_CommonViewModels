import {test, expect, Page, Locator} from '@playwright/test';

export const HYVA_THEME = 'Hyva/default-csp';
export const LUMA_THEME = 'Magento/luma';

export const products = {
    current: {sku: 'cvm-pw-product', name: 'CVM Playwright Product', url: '/cvm-pw-product.html'},
    other: {sku: 'cvm-pw-other', name: 'CVM Other Product'},
    disabled: {sku: 'cvm-pw-disabled', url: '/cvm-pw-disabled.html'},
    percent: {sku: 'cvm-pw-percent'},
    plain: {sku: 'cvm-pw-plain'},
};

export const category = {name: 'CVM Category', url: '/cvm-category.html'};
export const fixturePageUrl = '/';

const token = () => process.env.TEST_TOKEN;

/**
 * The Loki_FunctionalTests configure endpoint resets the theme to Magento/luma when `theme` is missing,
 * so the theme is passed with every call.
 */
export async function configureTheme(page: Page, theme: string) {
    const response = await page.request.post('/loki_functional_tests/index/configure?token=' + token(), {
        form: {
            config: JSON.stringify({theme, config: {}}),
        },
    });

    const body = await response.text();
    let data: any;
    try {
        data = JSON.parse(body);
    } catch (error) {
        throw new Error(`Configure endpoint returned no JSON (status ${response.status()}): ${body.slice(0, 500)}`);
    }

    if (data.error) {
        throw new Error('Configure error: ' + data.error);
    }

    const themeErrors: string[] = data.result?.theme?.errors ?? [];
    test.skip(themeErrors.some(error => error.includes('not found')), `Theme "${theme}" is not installed`);
    expect(themeErrors, 'Configure theme errors').toEqual([]);
}

export async function openPage(page: Page, url: string) {
    const response = await page.goto(url, {waitUntil: 'load'});
    expect(response, `Response of ${url}`).not.toBeNull();
    expect(response!.status(), `Status of ${url} (is Yireo_CommonViewModelsTestFixture enabled?)`).toBe(200);
}

export function byTestId(page: Page, testId: string): Locator {
    return page.locator(`[data-testid="${testId}"]`);
}

export async function getSearchResults(page: Page, search: string): Promise<string[]> {
    await openPage(page, fixturePageUrl + '?q=' + encodeURIComponent(search));
    await expect(byTestId(page, 'cvm-search-results')).toBeAttached();
    const skus = await byTestId(page, 'cvm-search-result').allTextContents();
    return skus.map(sku => sku.trim()).sort();
}

export {test, expect};
