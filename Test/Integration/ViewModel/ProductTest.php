<?php
declare(strict_types=1);

namespace Yireo\CommonViewModels\Test\Integration\ViewModel;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\CommonViewModels\ViewModel\Product;

class ProductTest extends TestCase
{
    /**
     * @return void
     */
    #[DataFixture(ProductFixture::class, as: 'product')]
    public function testSetProduct(): void
    {
        /** @var ProductInterface $product */
        $product = DataFixtureStorageManager::getStorage()->get('product');

        $viewModel = $this->getViewModel();
        $viewModel->setProduct($product);
        $this->assertEquals($product->getId(), $viewModel->getProduct()->getId());
        $this->assertEquals($product->getSku(), $viewModel->getSku());
    }

    /**
     * @return void
     */
    #[DataFixture(ProductFixture::class, ['sku' => 'cvm-by-id', 'name' => 'Cvm by ID'], 'product')]
    public function testSetProductById(): void
    {
        $product = DataFixtureStorageManager::getStorage()->get('product');

        $viewModel = $this->getViewModel();
        $viewModel->setProductById((int)$product->getId());
        $this->assertSame('cvm-by-id', $viewModel->getSku());
        $this->assertSame('Cvm by ID', $viewModel->getName());
    }

    /**
     * @return void
     */
    #[DataFixture(ProductFixture::class, ['sku' => 'cvm-by-sku', 'description' => '<p>Cvm</p>'], 'product')]
    public function testSetProductBySku(): void
    {
        $product = DataFixtureStorageManager::getStorage()->get('product');

        $viewModel = $this->getViewModel();
        $viewModel->setProductBySku('cvm-by-sku');
        $this->assertEquals($product->getId(), $viewModel->getProduct()->getId());
        $this->assertSame('<p>Cvm</p>', $viewModel->getDescription());
    }

    /**
     * @return void
     */
    public function testIfUnknownSkuFails(): void
    {
        $this->expectException(NoSuchEntityException::class);
        $this->getViewModel()->setProductBySku('cvm-does-not-exist');
    }

    /**
     * @return void
     */
    public function testIfUnknownIdFails(): void
    {
        $this->expectException(NoSuchEntityException::class);
        $this->getViewModel()->setProductById(999999999);
    }

    /**
     * @return void
     */
    public function testIfMissingProductReturnsNoMarkup(): void
    {
        $viewModel = $this->getViewModel();
        $this->assertNull($viewModel->getProductData('name'));
        $this->assertSame('', $viewModel->getName());
        $this->assertSame('', $viewModel->getSku());
        $this->assertSame('', $viewModel->getDescription());
    }

    /**
     * @return Product
     */
    private function getViewModel(): Product
    {
        return Bootstrap::getObjectManager()->create(Product::class);
    }
}
