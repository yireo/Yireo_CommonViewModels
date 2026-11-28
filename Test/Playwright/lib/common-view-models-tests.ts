import {
    test,
    expect,
    configureTheme,
    openPage,
    byTestId,
    getSearchResults,
    products,
    category,
    fixturePageUrl,
} from './common-view-models';

/**
 * Shared test cases for Luma and Hyva, so both themes are covered with the very same assertions
 */
export function defineCommonViewModelsTests(theme: string) {
    test.beforeEach(async function ({page}) {
        await configureTheme(page, theme);
    });

    test('shows the current product on the product page', async function ({page}) {
        await openPage(page, products.current.url);
        await expect(byTestId(page, 'cvm-current-product-name')).toHaveText(products.current.name);
        await expect(byTestId(page, 'cvm-current-product-sku')).toHaveText(products.current.sku);
    });

    test('shows the single category of the current product on the product page', async function ({page}) {
        await openPage(page, products.current.url);
        await expect(byTestId(page, 'cvm-current-category-name')).toHaveText(category.name);
    });

    test('keeps the product of the shared Product ViewModel on the product page', async function ({page}) {
        await openPage(page, products.current.url);
        await expect(byTestId(page, 'cvm-current-product-sku')).toHaveText(products.current.sku);
        await expect(byTestId(page, 'cvm-shared-product-sku')).toHaveText(products.other.sku);
    });

    test('does not show a disabled product', async function ({page}) {
        const response = await page.goto(products.disabled.url);
        expect(response?.status()).toBe(404);
        await expect(byTestId(page, 'cvm-current-product')).toHaveCount(0);
    });

    test('shows the current category on the category page', async function ({page}) {
        await openPage(page, category.url);
        await expect(byTestId(page, 'cvm-current-category-name')).toHaveText(category.name);
    });

    test('shows a product by SKU via the Product ViewModel', async function ({page}) {
        await openPage(page, fixturePageUrl);
        await expect(byTestId(page, 'cvm-product-name')).toHaveText(products.other.name);
        await expect(byTestId(page, 'cvm-product-sku')).toHaveText(products.other.sku);
    });

    test('shows the form key via the FormKey ViewModel', async function ({page}) {
        await openPage(page, fixturePageUrl);
        const formKey = (await byTestId(page, 'cvm-form-key').textContent())?.trim() ?? '';
        expect(formKey).toMatch(/^[a-zA-Z0-9]{16}$/);
    });

    test('creates a ViewModel via the $viewModelFactory template variable', async function ({page}) {
        await openPage(page, fixturePageUrl);
        const formKey = (await byTestId(page, 'cvm-form-key').textContent())?.trim();
        await expect(byTestId(page, 'cvm-factory-form-key')).toHaveText(formKey ?? '');
    });

    test('only finds enabled products when searching by name', async function ({page}) {
        expect(await getSearchResults(page, 'CVM')).toEqual([
            products.other.sku,
            products.current.sku,
            products.percent.sku,
            products.plain.sku,
        ].sort());
    });

    test('escapes LIKE wildcards when searching by name', async function ({page}) {
        expect(await getSearchResults(page, '%')).toEqual([products.percent.sku]);
        expect(await getSearchResults(page, 'CVM_plain')).toEqual([]);
    });
}
