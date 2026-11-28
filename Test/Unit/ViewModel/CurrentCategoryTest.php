<?php
declare(strict_types=1);

namespace Yireo\CommonViewModels\Test\Unit\ViewModel;

use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Catalog\Api\Data\CategoryInterface;
use Magento\Catalog\Model\Product as ProductModel;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Api\Data\GroupInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Yireo\CommonViewModels\ViewModel\CurrentCategory;
use Yireo\CommonViewModels\ViewModel\CurrentProduct;

class CurrentCategoryTest extends TestCase
{
    private const CATEGORIES = [
        42 => ['name' => 'foobar', 'is_active' => true, 'path' => '1/2/42'],
        43 => ['name' => 'inactive', 'is_active' => false, 'path' => '1/2/43'],
        44 => ['name' => 'foreign', 'is_active' => true, 'path' => '1/22/44'],
        45 => ['name' => 'other', 'is_active' => true, 'path' => '1/2/45'],
    ];

    /**
     * @return void
     */
    public function testIfValidCategoryNameIsReturned(): void
    {
        $this->assertSame('foobar', $this->getCurrentCategory(['category' => 42])->getCategoryName());
    }

    /**
     * @return void
     */
    public function testIfInactiveCategoryIsIgnored(): void
    {
        $this->assertSame('Unknown category', $this->getCurrentCategory(['category' => 43])->getCategoryName());
    }

    /**
     * @return void
     */
    public function testIfCategoryOfOtherRootIsIgnored(): void
    {
        $this->assertSame('Unknown category', $this->getCurrentCategory(['category' => 44])->getCategoryName());
    }

    /**
     * @return void
     */
    public function testIfMissingCategoryIdIsIgnored(): void
    {
        $this->assertSame('Unknown category', $this->getCurrentCategory([])->getCategoryName());
        $this->assertSame('Unknown category', $this->getCurrentCategory(['category' => 0])->getCategoryName());
    }

    /**
     * @return void
     */
    public function testIfUnknownCategoryIsIgnored(): void
    {
        $this->assertSame('Unknown category', $this->getCurrentCategory(['category' => 99])->getCategoryName());
    }

    /**
     * @return void
     */
    public function testIfCategoryPageUsesIdParameter(): void
    {
        $currentCategory = $this->getCurrentCategory(['id' => 42], 'catalog_category_view');
        $this->assertSame('foobar', $currentCategory->getCategoryName());
    }

    /**
     * @return void
     */
    public function testIfIdParameterIsIgnoredOnOtherPages(): void
    {
        $currentCategory = $this->getCurrentCategory(['id' => 42], 'catalog_product_view');
        $this->assertSame('Unknown category', $currentCategory->getCategoryName());
    }

    /**
     * @return void
     */
    public function testIfProductPageUsesCategoryParameter(): void
    {
        $currentCategory = $this->getCurrentCategory(['id' => 1, 'category' => 42], 'catalog_product_view');
        $this->assertSame('foobar', $currentCategory->getCategoryName());
    }

    /**
     * @return void
     */
    public function testIfCategoryOfCurrentProductIsUsed(): void
    {
        $product = $this->createProduct(45, [42, 45]);
        $this->assertSame('other', $this->getCurrentCategory([], '', $product)->getCategoryName());
    }

    /**
     * @return void
     */
    public function testIfSingleCategoryOfCurrentProductIsUsed(): void
    {
        $product = $this->createProduct(null, [42]);
        $this->assertSame('foobar', $this->getCurrentCategory([], '', $product)->getCategoryName());
    }

    /**
     * @return void
     */
    public function testIfMultipleCategoriesOfCurrentProductAreIgnored(): void
    {
        $product = $this->createProduct(null, [42, 45]);
        $this->assertSame('Unknown category', $this->getCurrentCategory([], '', $product)->getCategoryName());
    }

    /**
     * @return void
     */
    public function testIfInactiveCategoryOfCurrentProductIsIgnored(): void
    {
        $product = $this->createProduct(null, [43]);
        $this->assertSame('Unknown category', $this->getCurrentCategory([], '', $product)->getCategoryName());
    }

    /**
     * @param int|null $categoryId
     * @param int[] $categoryIds
     * @return ProductModel
     */
    private function createProduct(?int $categoryId, array $categoryIds): ProductModel
    {
        $product = $this->createStub(ProductModel::class);
        $product->method('getCategoryId')->willReturn($categoryId);
        $product->method('getCategoryIds')->willReturn($categoryIds);
        return $product;
    }

    /**
     * @param array<string, int> $params
     * @param string $fullActionName
     * @param ProductModel|null $product
     * @return CurrentCategory
     */
    private function getCurrentCategory(
        array $params,
        string $fullActionName = '',
        ?ProductModel $product = null
    ): CurrentCategory {
        $request = $this->createStub(HttpRequest::class);
        $request->method('getParam')->willReturnCallback(
            fn (string $name, $default = null) => $params[$name] ?? $default
        );
        $request->method('getFullActionName')->willReturn($fullActionName);

        $categoryRepository = $this->createStub(CategoryRepositoryInterface::class);
        $categoryRepository->method('get')->willReturnCallback(function (int $categoryId) {
            if (!isset(self::CATEGORIES[$categoryId])) {
                throw new NoSuchEntityException(__('No such category'));
            }

            $data = self::CATEGORIES[$categoryId];
            $category = $this->createStub(CategoryInterface::class);
            $category->method('getName')->willReturn($data['name']);
            $category->method('getIsActive')->willReturn($data['is_active']);
            $category->method('getPath')->willReturn($data['path']);
            return $category;
        });

        $currentProduct = $this->createStub(CurrentProduct::class);
        if ($product instanceof ProductModel) {
            $currentProduct->method('getProduct')->willReturn($product);
        } else {
            $currentProduct->method('getProduct')->willThrowException(new RuntimeException('Wrong page'));
        }

        $store = $this->createStub(StoreInterface::class);
        $store->method('getId')->willReturn(1);
        $store->method('getStoreGroupId')->willReturn(1);

        $group = $this->createStub(GroupInterface::class);
        $group->method('getRootCategoryId')->willReturn(2);

        $storeManager = $this->createStub(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);
        $storeManager->method('getGroup')->willReturn($group);

        return new CurrentCategory($request, $categoryRepository, $currentProduct, $storeManager);
    }
}
