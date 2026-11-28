<?php
declare(strict_types=1);

namespace Yireo\CommonViewModels\Test\Integration\ViewModel;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Test\Fixture\Website as WebsiteFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Request;
use Magento\TestFramework\TestCase\AbstractController as AbstractControllerTestCase;
use RuntimeException;
use Yireo\CommonViewModels\ViewModel\CurrentProduct;
use Yireo\CommonViewModels\ViewModel\Product;

#[AppArea('frontend')]
class CurrentProductTest extends AbstractControllerTestCase
{
    /**
     * @return void
     */
    #[DataFixture(ProductFixture::class, as: 'product')]
    public function testIfCheckOfRightPageFails(): void
    {
        $this->expectException(RuntimeException::class);
        $this->getViewModel()->initialize();
    }

    /**
     * @return void
     */
    #[DataFixture(ProductFixture::class, as: 'product')]
    public function testIfTheRightPageWorks(): void
    {
        $product = $this->getFixtureProduct();
        $this->setRequest('catalog', (int)$product->getId());

        $viewModel = $this->getViewModel();
        $this->assertEquals($product->getId(), $viewModel->getProduct()->getId());
        $this->assertEquals($product->getName(), $viewModel->getName());
        $this->assertEquals($product->getSku(), $viewModel->getSku());
        $this->assertEquals($product->getSku(), $viewModel->getProductData('sku'));
    }

    /**
     * @return void
     */
    #[DataFixture(ProductFixture::class, as: 'product')]
    public function testIfOtherRouteWithSameControllerAndActionFails(): void
    {
        $this->setRequest('review', (int)$this->getFixtureProduct()->getId());

        $this->expectException(RuntimeException::class);
        $this->getViewModel()->initialize();
    }

    /**
     * @return void
     */
    #[DataFixture(ProductFixture::class, ['status' => Status::STATUS_DISABLED], 'product')]
    public function testIfDisabledProductFails(): void
    {
        $this->setRequest('catalog', (int)$this->getFixtureProduct()->getId());

        $this->expectException(NoSuchEntityException::class);
        $this->getViewModel()->getProduct();
    }

    /**
     * @return void
     */
    #[DataFixture(ProductFixture::class, ['visibility' => Visibility::VISIBILITY_NOT_VISIBLE], 'product')]
    public function testIfInvisibleProductFails(): void
    {
        $this->setRequest('catalog', (int)$this->getFixtureProduct()->getId());

        $this->expectException(NoSuchEntityException::class);
        $this->getViewModel()->getProduct();
    }

    /**
     * @return void
     */
    #[
        DataFixture(WebsiteFixture::class, as: 'website'),
        DataFixture(
            ProductFixture::class,
            ['extension_attributes' => ['website_ids' => ['$website.id$']]],
            'product'
        )
    ]
    public function testIfProductOfOtherWebsiteFails(): void
    {
        $this->setRequest('catalog', (int)$this->getFixtureProduct()->getId());

        $this->expectException(NoSuchEntityException::class);
        $this->getViewModel()->getProduct();
    }

    /**
     * @return void
     */
    #[DataFixture(ProductFixture::class, ['description' => '<p>Cvm description</p>'], 'product')]
    public function testIfDescriptionIsReturned(): void
    {
        $this->setRequest('catalog', (int)$this->getFixtureProduct()->getId());
        $this->assertSame('<p>Cvm description</p>', $this->getViewModel()->getDescription());
    }

    /**
     * @return void
     */
    public function testIfMissingProductIdFails(): void
    {
        $this->setRequest('catalog', 0);

        $this->expectException(RuntimeException::class);
        $this->getViewModel()->initialize();
    }

    /**
     * @return void
     */
    #[
        DataFixture(CategoryFixture::class, as: 'category'),
        DataFixture(ProductFixture::class, ['category_ids' => ['$category.id$']], 'product')
    ]
    public function testIfProductPageWithCategoryWorks(): void
    {
        $product = $this->getFixtureProduct();
        $category = DataFixtureStorageManager::getStorage()->get('category');
        $this->setRequest('catalog', (int)$product->getId());
        $this->getRequest()->setParam('category', $category->getId());

        $this->assertSame($product->getSku(), $this->getViewModel()->getSku());
    }

    /**
     * @return void
     */
    #[DataFixture(ProductFixture::class, as: 'product')]
    public function testIfInitializeReturnsItself(): void
    {
        $this->setRequest('catalog', (int)$this->getFixtureProduct()->getId());

        $viewModel = $this->getViewModel();
        $this->assertSame($viewModel, $viewModel->initialize());
    }

    /**
     * @return void
     */
    #[
        DataFixture(ProductFixture::class, as: 'product'),
        DataFixture(ProductFixture::class, as: 'other')
    ]
    public function testIfSharedProductViewModelIsNotOverwritten(): void
    {
        $product = $this->getFixtureProduct();
        $other = DataFixtureStorageManager::getStorage()->get('other');

        $sharedProductViewModel = $this->_objectManager->get(Product::class);
        $sharedProductViewModel->setProductBySku((string)$other->getSku());

        $this->setRequest('catalog', (int)$product->getId());
        $this->assertSame($product->getSku(), $this->_objectManager->get(CurrentProduct::class)->getSku());
        $this->assertSame($other->getSku(), $sharedProductViewModel->getSku());
    }

    /**
     * @param string $routeName
     * @param int $productId
     * @return void
     */
    private function setRequest(string $routeName, int $productId): void
    {
        /** @var Request $request */
        $request = $this->getRequest();
        $request->setRouteName($routeName);
        $request->setControllerName('product');
        $request->setActionName('view');
        $request->setParam('id', $productId);
    }

    /**
     * @return ProductInterface
     */
    private function getFixtureProduct(): ProductInterface
    {
        return DataFixtureStorageManager::getStorage()->get('product');
    }

    /**
     * @return CurrentProduct
     */
    private function getViewModel(): CurrentProduct
    {
        return $this->_objectManager->create(CurrentProduct::class);
    }
}
