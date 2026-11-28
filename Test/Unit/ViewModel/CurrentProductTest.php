<?php
declare(strict_types=1);

namespace Yireo\CommonViewModels\Test\Unit\ViewModel;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product as ProductModel;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Yireo\CommonViewModels\ViewModel\CurrentProduct;
use Yireo\CommonViewModels\ViewModel\Product;

class CurrentProductTest extends TestCase
{
    /**
     * @return void
     */
    public function testIfAvailableProductIsReturned(): void
    {
        $product = $this->createProduct();
        $currentProduct = $this->getCurrentProduct($this->createRequest(), $product);

        $this->assertSame($currentProduct, $currentProduct->initialize());
        $this->assertSame($product, $currentProduct->getProduct());
        $this->assertSame('Foo', $currentProduct->getName());
        $this->assertSame('foo', $currentProduct->getSku());
        $this->assertSame('<p>Bar</p>', $currentProduct->getDescription());
        $this->assertSame('foo', $currentProduct->getProductData('sku'));
    }

    /**
     * @return void
     */
    public function testIfProductIsLoadedForCurrentStore(): void
    {
        $productRepository = $this->createMock(ProductRepositoryInterface::class);
        $productRepository->expects($this->once())->method('getById')->with(42, false, 3)
            ->willReturn($this->createProduct());

        $currentProduct = new CurrentProduct(
            $this->createRequest(),
            $this->createProductViewModel(),
            $productRepository,
            $this->createStoreManager(),
            $this->createVisibility()
        );
        $currentProduct->initialize();
    }

    /**
     * @return void
     */
    public function testIfOtherPageFails(): void
    {
        $currentProduct = $this->getCurrentProduct($this->createRequest('catalog_category_view'), $this->createProduct());

        $this->expectException(RuntimeException::class);
        $currentProduct->initialize();
    }

    /**
     * @return void
     */
    public function testIfNonHttpRequestFails(): void
    {
        $currentProduct = $this->getCurrentProduct(
            $this->createStub(RequestInterface::class),
            $this->createProduct()
        );

        $this->expectException(RuntimeException::class);
        $currentProduct->initialize();
    }

    /**
     * @return void
     */
    public function testIfMissingProductIdFails(): void
    {
        $currentProduct = $this->getCurrentProduct($this->createRequest('catalog_product_view', 0), $this->createProduct());

        $this->expectException(RuntimeException::class);
        $currentProduct->initialize();
    }

    /**
     * @return void
     */
    public function testIfDisabledProductFails(): void
    {
        $product = $this->createProduct(Status::STATUS_DISABLED);
        $currentProduct = $this->getCurrentProduct($this->createRequest(), $product);

        $this->expectException(NoSuchEntityException::class);
        $currentProduct->initialize();
    }

    /**
     * @return void
     */
    public function testIfInvisibleProductFails(): void
    {
        $product = $this->createProduct(Status::STATUS_ENABLED, Visibility::VISIBILITY_NOT_VISIBLE);
        $currentProduct = $this->getCurrentProduct($this->createRequest(), $product);

        $this->expectException(NoSuchEntityException::class);
        $currentProduct->initialize();
    }

    /**
     * @return void
     */
    public function testIfProductOfOtherWebsiteFails(): void
    {
        $product = $this->createProduct(Status::STATUS_ENABLED, Visibility::VISIBILITY_BOTH, ['1']);
        $currentProduct = $this->getCurrentProduct($this->createRequest(), $product);

        $this->expectException(NoSuchEntityException::class);
        $currentProduct->initialize();
    }

    /**
     * @return void
     */
    public function testIfNonProductModelFails(): void
    {
        $currentProduct = $this->getCurrentProduct(
            $this->createRequest(),
            $this->createStub(ProductInterface::class)
        );

        $this->expectException(NoSuchEntityException::class);
        $currentProduct->initialize();
    }

    /**
     * @param RequestInterface $request
     * @param ProductInterface $product
     * @return CurrentProduct
     */
    private function getCurrentProduct(RequestInterface $request, ProductInterface $product): CurrentProduct
    {
        $productRepository = $this->createStub(ProductRepositoryInterface::class);
        $productRepository->method('getById')->willReturn($product);

        return new CurrentProduct(
            $request,
            $this->createProductViewModel(),
            $productRepository,
            $this->createStoreManager(),
            $this->createVisibility()
        );
    }

    /**
     * @param string $fullActionName
     * @param int $productId
     * @return HttpRequest
     */
    private function createRequest(string $fullActionName = 'catalog_product_view', int $productId = 42): HttpRequest
    {
        $request = $this->createStub(HttpRequest::class);
        $request->method('getFullActionName')->willReturn($fullActionName);
        $request->method('getParam')->willReturnMap([['id', null, $productId]]);
        return $request;
    }

    /**
     * @param int $status
     * @param int $visibility
     * @param string[] $websiteIds
     * @return ProductModel
     */
    private function createProduct(
        int $status = Status::STATUS_ENABLED,
        int $visibility = Visibility::VISIBILITY_BOTH,
        array $websiteIds = ['1', '2']
    ): ProductModel {
        $data = ['name' => 'Foo', 'sku' => 'foo', 'description' => '<p>Bar</p>'];
        $product = $this->createStub(ProductModel::class);
        $product->method('getStatus')->willReturn((string)$status);
        $product->method('getVisibility')->willReturn((string)$visibility);
        $product->method('getWebsiteIds')->willReturn($websiteIds);
        $product->method('getData')->willReturnCallback(fn (string $name) => $data[$name] ?? null);
        return $product;
    }

    /**
     * @return Product
     */
    private function createProductViewModel(): Product
    {
        return new Product(
            $this->createStub(ProductRepositoryInterface::class),
            $this->createStub(LoggerInterface::class)
        );
    }

    /**
     * @return StoreManagerInterface
     */
    private function createStoreManager(): StoreManagerInterface
    {
        $store = $this->createStub(StoreInterface::class);
        $store->method('getId')->willReturn(3);
        $store->method('getWebsiteId')->willReturn(2);

        $storeManager = $this->createStub(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);
        return $storeManager;
    }

    /**
     * @return Visibility
     */
    private function createVisibility(): Visibility
    {
        $visibility = $this->createStub(Visibility::class);
        $visibility->method('getVisibleInSiteIds')->willReturn([
            Visibility::VISIBILITY_IN_SEARCH,
            Visibility::VISIBILITY_IN_CATALOG,
            Visibility::VISIBILITY_BOTH,
        ]);
        return $visibility;
    }
}
