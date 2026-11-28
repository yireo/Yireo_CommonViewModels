<?php declare(strict_types=1);

namespace Yireo\CommonViewModelsTestFixture\Setup\Patch\Data;

use Magento\Catalog\Api\Data\ProductInterfaceFactory;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\CategoryFactory;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Type;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\ResourceModel\Category as CategoryResource;
use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory as CategoryCollectionFactory;
use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Indexer\IndexerRegistry;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Store\Model\StoreManagerInterface;

class CreateTestCatalog implements DataPatchInterface
{
    private const CATEGORY_NAME = 'CVM Category';

    private const PRODUCTS = [
        ['sku' => 'cvm-pw-product', 'name' => 'CVM Playwright Product', 'status' => Status::STATUS_ENABLED],
        ['sku' => 'cvm-pw-other', 'name' => 'CVM Other Product', 'status' => Status::STATUS_ENABLED],
        ['sku' => 'cvm-pw-disabled', 'name' => 'CVM Disabled cotton', 'status' => Status::STATUS_DISABLED],
        ['sku' => 'cvm-pw-percent', 'name' => 'CVM 100% cotton', 'status' => Status::STATUS_ENABLED],
        ['sku' => 'cvm-pw-plain', 'name' => 'CVM plain cotton', 'status' => Status::STATUS_ENABLED],
    ];

    public function __construct(
        private readonly CategoryFactory $categoryFactory,
        private readonly CategoryResource $categoryResource,
        private readonly CategoryCollectionFactory $categoryCollectionFactory,
        private readonly ProductInterfaceFactory $productFactory,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly StoreManagerInterface $storeManager,
        private readonly State $appState,
        private readonly IndexerRegistry $indexerRegistry
    ) {
    }

    public static function getDependencies(): array
    {
        return [];
    }

    public function getAliases(): array
    {
        return [];
    }

    public function apply(): self
    {
        $this->appState->emulateAreaCode(Area::AREA_ADMINHTML, function () {
            $categoryId = $this->createCategory();
            $productIds = [];
            foreach (self::PRODUCTS as $productData) {
                $productIds[] = $this->createProduct($productData, $categoryId);
            }

            $this->indexerRegistry->get('cataloginventory_stock')->reindexList($productIds);
        });

        return $this;
    }

    private function createCategory(): int
    {
        $rootCategoryId = (int)$this->storeManager->getDefaultStoreView()->getRootCategoryId();
        $collection = $this->categoryCollectionFactory->create();
        $collection->addAttributeToFilter('name', self::CATEGORY_NAME);
        $collection->addFieldToFilter('parent_id', $rootCategoryId);
        if ($collection->getSize() > 0) {
            return (int)$collection->getFirstItem()->getId();
        }

        /** @var Category $parentCategory */
        $parentCategory = $this->categoryFactory->create();
        $this->categoryResource->load($parentCategory, $rootCategoryId);

        /** @var Category $category */
        $category = $this->categoryFactory->create();
        $category->setData([
            'name' => self::CATEGORY_NAME,
            'url_key' => 'cvm-category',
            'parent_id' => $rootCategoryId,
            'path' => $parentCategory->getPath(),
            'is_active' => 1,
            'include_in_menu' => 0,
            'is_anchor' => 1,
            'available_sort_by' => ['position'],
            'default_sort_by' => 'position',
            'store_id' => 0,
            'display_mode' => Category::DM_PRODUCT,
        ]);
        $this->categoryResource->save($category);

        return (int)$category->getId();
    }

    /**
     * @param array{sku: string, name: string, status: int} $productData
     */
    private function createProduct(array $productData, int $categoryId): int
    {
        try {
            return (int)$this->productRepository->get($productData['sku'])->getId();
        } catch (NoSuchEntityException) {
        }

        $product = $this->productFactory->create();
        $product->setSku($productData['sku']);
        $product->setName($productData['name']);
        $product->setStatus($productData['status']);
        $product->setTypeId(Type::TYPE_SIMPLE);
        $product->setAttributeSetId($product->getDefaultAttributeSetId());
        $product->setVisibility(Visibility::VISIBILITY_BOTH);
        $product->setPrice(10);
        $product->setCustomAttribute('url_key', $productData['sku']);
        $product->setData('website_ids', [(int)$this->storeManager->getDefaultStoreView()->getWebsiteId()]);
        $product->setData('category_ids', [$categoryId]);
        $product->setData('stock_data', ['qty' => 100, 'is_in_stock' => 1, 'use_config_manage_stock' => 1]);
        return (int)$this->productRepository->save($product)->getId();
    }
}
