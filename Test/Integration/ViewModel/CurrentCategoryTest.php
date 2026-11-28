<?php
declare(strict_types=1);

namespace Yireo\CommonViewModels\Test\Integration\ViewModel;

use Magento\Catalog\Api\Data\CategoryInterface;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Request;
use Magento\TestFramework\TestCase\AbstractController as AbstractControllerTestCase;
use Yireo\CommonViewModels\ViewModel\CurrentCategory;

#[AppArea('frontend')]
class CurrentCategoryTest extends AbstractControllerTestCase
{
    /**
     * @return void
     */
    #[DataFixture('Magento/Catalog/_files/category.php')]
    public function testIfCategoryPageWorks(): void
    {
        $this->dispatch('catalog/category/view/id/333');
        $this->assertEquals('Category 1', $this->getViewModel()->getCategoryName());
    }

    /**
     * @return void
     */
    #[DataFixture(CategoryFixture::class, ['name' => 'Fixture category page'], 'category')]
    public function testIfCategoryPageOfFixtureCategoryWorks(): void
    {
        $this->dispatch('catalog/category/view/id/' . $this->getFixtureCategory()->getId());
        $this->assertEquals('Fixture category page', $this->getViewModel()->getCategoryName());
    }

    /**
     * @return void
     */
    #[DataFixture(CategoryFixture::class, ['name' => 'Valid category'], 'category')]
    public function testIfActiveCategoryOfCurrentStoreWorks(): void
    {
        $this->getRequest()->setParam('category', $this->getFixtureCategory()->getId());
        $this->assertEquals('Valid category', $this->getViewModel()->getCategoryName());
    }

    /**
     * @return void
     */
    #[DataFixture(CategoryFixture::class, ['name' => 'Inactive category', 'is_active' => false], 'category')]
    public function testIfInactiveCategoryIsNotReturned(): void
    {
        $this->getRequest()->setParam('category', $this->getFixtureCategory()->getId());
        $this->assertEquals('Unknown category', $this->getViewModel()->getCategoryName());
    }

    /**
     * @return void
     */
    #[
        DataFixture(CategoryFixture::class, ['name' => 'Other root', 'parent_id' => 1], 'root'),
        DataFixture(CategoryFixture::class, ['name' => 'Foreign category', 'parent_id' => '$root.id$'], 'category')
    ]
    public function testIfCategoryOfOtherRootIsNotReturned(): void
    {
        $this->getRequest()->setParam('category', $this->getFixtureCategory()->getId());
        $this->assertEquals('Unknown category', $this->getViewModel()->getCategoryName());
    }

    /**
     * @return void
     */
    #[
        DataFixture(CategoryFixture::class, ['name' => 'Product category'], 'category'),
        DataFixture(CategoryFixture::class, ['name' => 'Second category'], 'second'),
        DataFixture(
            ProductFixture::class,
            ['category_ids' => ['$category.id$', '$second.id$']],
            'product'
        )
    ]
    public function testIfCategoryOfProductPageIsReturned(): void
    {
        $this->setProductRequest((int)$this->getFixtureProduct()->getId());
        $this->getRequest()->setParam('category', $this->getFixtureCategory()->getId());
        $this->assertEquals('Product category', $this->getViewModel()->getCategoryName());
    }

    /**
     * @return void
     */
    #[
        DataFixture(CategoryFixture::class, ['name' => 'Single product category'], 'category'),
        DataFixture(ProductFixture::class, ['category_ids' => ['$category.id$']], 'product')
    ]
    public function testIfSingleCategoryOfCurrentProductIsReturned(): void
    {
        $this->setProductRequest((int)$this->getFixtureProduct()->getId());
        $this->assertEquals('Single product category', $this->getViewModel()->getCategoryName());
    }

    /**
     * @return void
     */
    #[
        DataFixture(CategoryFixture::class, as: 'category'),
        DataFixture(CategoryFixture::class, as: 'second'),
        DataFixture(
            ProductFixture::class,
            ['category_ids' => ['$category.id$', '$second.id$']],
            'product'
        )
    ]
    public function testIfMultipleCategoriesOfCurrentProductAreIgnored(): void
    {
        $this->setProductRequest((int)$this->getFixtureProduct()->getId());
        $this->assertEquals('Unknown category', $this->getViewModel()->getCategoryName());
    }

    /**
     * @param int $productId
     * @return void
     */
    private function setProductRequest(int $productId): void
    {
        /** @var Request $request */
        $request = $this->getRequest();
        $request->setRouteName('catalog');
        $request->setControllerName('product');
        $request->setActionName('view');
        $request->setParam('id', $productId);
    }

    /**
     * @return CategoryInterface
     */
    private function getFixtureCategory(): CategoryInterface
    {
        return DataFixtureStorageManager::getStorage()->get('category');
    }

    /**
     * @return ProductInterface
     */
    private function getFixtureProduct(): ProductInterface
    {
        return DataFixtureStorageManager::getStorage()->get('product');
    }

    /**
     * @return CurrentCategory
     */
    private function getViewModel(): CurrentCategory
    {
        return $this->_objectManager->create(CurrentCategory::class);
    }
}
