<?php
declare(strict_types=1);

namespace Yireo\CommonViewModels\Test\Unit\ViewModel;

use InvalidArgumentException;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Api\Data\ProductSearchResultsInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Framework\Api\SearchCriteria;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SearchCriteriaBuilderFactory;
use Magento\Framework\DB\Helper as DbHelper;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yireo\CommonViewModels\ViewModel\Products;

class ProductsTest extends TestCase
{
    /**
     * @var array<int, array<int, mixed>>
     */
    private array $filters = [];

    /**
     * @var int[]
     */
    private array $pageSizes = [];

    /**
     * @return void
     */
    public function testIfSearchAddsStorefrontFilters(): void
    {
        $product = $this->createStub(ProductInterface::class);
        $products = $this->getProducts([$product]);

        $this->assertSame([$product], $products->getProductsByName('%foo%'));
        $this->assertSame([
            ['name', '%foo%', 'like'],
            ['status', Status::STATUS_ENABLED, 'eq'],
            ['visibility', [2, 3, 4], 'in'],
            ['store_id', 3, 'eq'],
        ], $this->filters);
        $this->assertSame([10], $this->pageSizes);
    }

    /**
     * @return void
     */
    public function testIfSkuSearchUsesSkuAttribute(): void
    {
        $this->getProducts()->getProductsSku('B01%');
        $this->assertSame(['sku', 'B01%', 'like'], $this->filters[0]);
    }

    /**
     * @param string $attribute
     * @return void
     */
    #[DataProvider('getNonSearchableAttributes')]
    public function testIfNonSearchableAttributeIsRejected(string $attribute): void
    {
        $productRepository = $this->createMock(ProductRepositoryInterface::class);
        $productRepository->expects($this->never())->method('getList');

        $products = new Products(
            $productRepository,
            $this->createStub(SearchCriteriaBuilderFactory::class),
            $this->createStub(StoreManagerInterface::class),
            $this->createStub(Visibility::class),
            $this->createStub(DbHelper::class)
        );

        $this->expectException(InvalidArgumentException::class);
        $products->getProductsBySearchAttribute($attribute, '%');
    }

    /**
     * @return array<string, array<int, string>>
     */
    public static function getNonSearchableAttributes(): array
    {
        return [
            'cost' => ['cost'],
            'uppercase name' => ['NAME'],
            'empty' => [''],
        ];
    }

    /**
     * @param int $pageSize
     * @param int $expectedPageSize
     * @return void
     */
    #[DataProvider('getPageSizes')]
    public function testIfPageSizeIsClamped(int $pageSize, int $expectedPageSize): void
    {
        $this->getProducts()->getProductsByName('foo', $pageSize);
        $this->assertSame([$expectedPageSize], $this->pageSizes);
    }

    /**
     * @return array<string, array<int, int>>
     */
    public static function getPageSizes(): array
    {
        return [
            'negative' => [-5, 1],
            'zero' => [0, 1],
            'regular' => [25, 25],
            'maximum' => [100, 100],
            'too large' => [1000, 100],
        ];
    }

    /**
     * @return void
     */
    public function testIfSearchIsEscapedOnRequest(): void
    {
        $dbHelper = $this->createMock(DbHelper::class);
        $dbHelper->expects($this->once())->method('escapeLikeValue')
            ->with('10%', ['position' => 'any'])
            ->willReturn('%10\\%%');

        $this->getProducts([], $dbHelper)->getProductsByName('10%', 10, true);
        $this->assertSame(['name', '%10\\%%', 'like'], $this->filters[0]);
    }

    /**
     * @return void
     */
    public function testIfSearchIsNotEscapedByDefault(): void
    {
        $dbHelper = $this->createMock(DbHelper::class);
        $dbHelper->expects($this->never())->method('escapeLikeValue');

        $this->getProducts([], $dbHelper)->getProductsByName('10%');
        $this->assertSame(['name', '10%', 'like'], $this->filters[0]);
    }

    /**
     * @return void
     */
    public function testIfGetProductsAddsNoFilters(): void
    {
        $product = $this->createStub(ProductInterface::class);
        $searchCriteria = $this->createStub(SearchCriteria::class);

        $searchResults = $this->createStub(ProductSearchResultsInterface::class);
        $searchResults->method('getItems')->willReturn([$product]);

        $productRepository = $this->createMock(ProductRepositoryInterface::class);
        $productRepository->expects($this->once())->method('getList')->with($searchCriteria)
            ->willReturn($searchResults);

        $searchCriteriaBuilderFactory = $this->createMock(SearchCriteriaBuilderFactory::class);
        $searchCriteriaBuilderFactory->expects($this->never())->method('create');

        $products = new Products(
            $productRepository,
            $searchCriteriaBuilderFactory,
            $this->createStub(StoreManagerInterface::class),
            $this->createStub(Visibility::class),
            $this->createStub(DbHelper::class)
        );

        $this->assertSame([$product], $products->getProducts($searchCriteria));
    }

    /**
     * @return void
     */
    public function testIfNewSearchCriteriaBuilderIsReturned(): void
    {
        $first = $this->createStub(SearchCriteriaBuilder::class);
        $second = $this->createStub(SearchCriteriaBuilder::class);
        $searchCriteriaBuilderFactory = $this->createStub(SearchCriteriaBuilderFactory::class);
        $searchCriteriaBuilderFactory->method('create')->willReturnOnConsecutiveCalls($first, $second);

        $products = new Products(
            $this->createStub(ProductRepositoryInterface::class),
            $searchCriteriaBuilderFactory,
            $this->createStub(StoreManagerInterface::class),
            $this->createStub(Visibility::class),
            $this->createStub(DbHelper::class)
        );

        $this->assertSame($first, $products->getSearchCriteriaBuilder());
        $this->assertSame($second, $products->getSearchCriteriaBuilder());
    }

    /**
     * @param ProductInterface[] $items
     * @param DbHelper|null $dbHelper
     * @return Products
     */
    private function getProducts(array $items = [], ?DbHelper $dbHelper = null): Products
    {
        $searchCriteria = $this->createStub(SearchCriteria::class);
        $searchCriteriaBuilder = $this->createStub(SearchCriteriaBuilder::class);
        $searchCriteriaBuilder->method('create')->willReturn($searchCriteria);
        $searchCriteriaBuilder->method('setPageSize')->willReturnCallback(
            function (int $pageSize) use ($searchCriteriaBuilder) {
                $this->pageSizes[] = $pageSize;
                return $searchCriteriaBuilder;
            }
        );
        $searchCriteriaBuilder->method('addFilter')->willReturnCallback(
            function (string $field, $value, string $conditionType = 'eq') use ($searchCriteriaBuilder) {
                $this->filters[] = [$field, $value, $conditionType];
                return $searchCriteriaBuilder;
            }
        );

        $searchCriteriaBuilderFactory = $this->createStub(SearchCriteriaBuilderFactory::class);
        $searchCriteriaBuilderFactory->method('create')->willReturn($searchCriteriaBuilder);

        $searchResults = $this->createStub(ProductSearchResultsInterface::class);
        $searchResults->method('getItems')->willReturn($items);

        $productRepository = $this->createMock(ProductRepositoryInterface::class);
        $productRepository->expects($this->once())->method('getList')->with($searchCriteria)
            ->willReturn($searchResults);

        $store = $this->createStub(StoreInterface::class);
        $store->method('getId')->willReturn('3');

        $storeManager = $this->createStub(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);

        $visibility = $this->createStub(Visibility::class);
        $visibility->method('getVisibleInSiteIds')->willReturn([2, 3, 4]);

        return new Products(
            $productRepository,
            $searchCriteriaBuilderFactory,
            $storeManager,
            $visibility,
            $dbHelper ?? $this->createStub(DbHelper::class)
        );
    }
}
