<?php
declare(strict_types=1);

namespace Yireo\CommonViewModels\Test\Unit\ViewModel;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product as ProductModel;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Yireo\CommonViewModels\ViewModel\Product;

class ProductTest extends TestCase
{
    /**
     * @return void
     */
    public function testIfProductIsSet(): void
    {
        $product = $this->createProduct(['name' => 'Foo', 'sku' => 'foo', 'description' => '<p>Bar</p>']);

        $viewModel = new Product(
            $this->createStub(ProductRepositoryInterface::class),
            $this->createStub(LoggerInterface::class)
        );
        $viewModel->setProduct($product);

        $this->assertSame($product, $viewModel->getProduct());
        $this->assertSame('Foo', $viewModel->getName());
        $this->assertSame('foo', $viewModel->getSku());
        $this->assertSame('<p>Bar</p>', $viewModel->getDescription());
        $this->assertSame('Foo', $viewModel->getProductData('name'));
    }

    /**
     * @return void
     */
    public function testIfProductIsSetById(): void
    {
        $product = $this->createProduct(['sku' => 'foo']);
        $productRepository = $this->createMock(ProductRepositoryInterface::class);
        $productRepository->expects($this->once())->method('getById')->with(42)->willReturn($product);

        $viewModel = new Product($productRepository, $this->createStub(LoggerInterface::class));
        $viewModel->setProductById(42);
        $this->assertSame($product, $viewModel->getProduct());
    }

    /**
     * @return void
     */
    public function testIfProductIsSetBySku(): void
    {
        $product = $this->createProduct(['sku' => 'foo']);
        $productRepository = $this->createMock(ProductRepositoryInterface::class);
        $productRepository->expects($this->once())->method('get')->with('foo')->willReturn($product);

        $viewModel = new Product($productRepository, $this->createStub(LoggerInterface::class));
        $viewModel->setProductBySku('foo');
        $this->assertSame($product, $viewModel->getProduct());
    }

    /**
     * @return void
     */
    public function testIfUnknownProductThrowsException(): void
    {
        $productRepository = $this->createStub(ProductRepositoryInterface::class);
        $productRepository->method('get')->willThrowException(new NoSuchEntityException(__('Not found')));

        $viewModel = new Product($productRepository, $this->createStub(LoggerInterface::class));

        $this->expectException(NoSuchEntityException::class);
        $viewModel->setProductBySku('unknown');
    }

    /**
     * @return void
     */
    public function testIfMissingProductThrowsException(): void
    {
        $viewModel = new Product(
            $this->createStub(ProductRepositoryInterface::class),
            $this->createStub(LoggerInterface::class)
        );

        $this->expectException(RuntimeException::class);
        $viewModel->getProduct();
    }

    /**
     * @return void
     */
    public function testIfMissingProductIsLoggedInsteadOfShown(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->exactly(4))->method('debug')
            ->with('Yireo_CommonViewModels: No valid product set');

        $viewModel = new Product($this->createStub(ProductRepositoryInterface::class), $logger);
        $this->assertNull($viewModel->getProductData('name'));
        $this->assertSame('', $viewModel->getName());
        $this->assertSame('', $viewModel->getSku());
        $this->assertSame('', $viewModel->getDescription());
    }

    /**
     * @param array<string, mixed> $data
     * @return ProductModel
     */
    private function createProduct(array $data): ProductModel
    {
        $product = $this->createStub(ProductModel::class);
        $product->method('getData')->willReturnCallback(fn (string $name) => $data[$name] ?? null);
        return $product;
    }
}
